<?php
declare(strict_types=1);

/**
 * Central de notificações dentro do app (feed do responsável).
 * Todo filtro por criança passa pela lista de AccessControl: se o vínculo com o aluno
 * for removido, as notificações antigas daquele aluno somem da tela do responsável.
 *
 * Preferências: o responsável pode silenciar entrada, saída, alimentação e sono
 * (notificacao_silenciadas). Ocorrência e medicamento SEMPRE chegam. Silenciar só impede
 * de criar o aviso; o dado continua nas telas da criança.
 */
class Notificacao
{
    /** Rótulos dos tipos (filtro da central e tela de preferências). */
    public const TIPOS = [
        'entrada'     => 'Entradas',
        'saida'       => 'Saídas',
        'rotina'      => 'Alimentação',
        'sono'        => 'Sono',
        'ocorrencia'  => 'Ocorrências',
        'medicamento' => 'Medicamentos',
        'aviso'       => 'Avisos da creche',
    ];

    /** Únicos tipos que o responsável pode desligar (saúde nunca). */
    public const SILENCIAVEIS = ['entrada', 'saida', 'rotina', 'sono'];

    /** Fragmento SQL: o destinatário `u` não silenciou o tipo (1 placeholder: o tipo). */
    private const NAO_SILENCIADO =
        'NOT EXISTS (SELECT 1 FROM notificacao_silenciadas s WHERE s.usuario_id = u.id AND s.tipo = ?)';

    /**
     * Avisa os responsáveis COM LOGIN do aluno (pessoa ativa, usuário ativo) que não silenciaram o tipo.
     * $link: destino ao tocar (ex.: "ocorrencias/12"); sem ele abre o perfil do aluno.
     */
    public static function criarParaResponsaveis(int $alunoId, string $tipo, string $titulo, string $mensagem, ?string $link = null): void
    {
        $st = Database::pdo()->prepare(
            "INSERT INTO notificacoes (usuario_id, aluno_id, tipo, titulo, mensagem, link, created_at)
             SELECT DISTINCT u.id, ?, ?, ?, ?, ?, ?
               FROM aluno_pessoa ap
               JOIN pessoas p  ON p.id = ap.pessoa_id
               JOIN usuarios u ON u.id = p.usuario_id
              WHERE ap.aluno_id = ? AND ap.is_responsavel = 1
                AND p.ativo = 1 AND u.ativo = 1 AND u.tipo = 'responsavel'
                AND " . self::NAO_SILENCIADO
        );
        $st->execute([$alunoId, $tipo, $titulo, mb_substr($mensagem, 0, 255), $link, date('Y-m-d H:i:s'), $alunoId, $tipo]);
        if ($st->rowCount() === 0) {
            Push::log("aviso '$tipo' do aluno $alunoId: ninguém recebeu (tipo desligado nas preferências ou responsável sem login)");
        }
        Push::agendar(); // push no celular, no fim da requisição (depois do COMMIT)
    }

    /**
     * Uma notificação por (responsável, aluno, tipo, título) por DIA. Se o professor corrigir o
     * registro, a MESMA notificação é atualizada (e volta a "nova") em vez de criar outra: sem spam.
     */
    public static function publicarDoDia(int $alunoId, string $tipo, string $titulo, string $mensagem): void
    {
        $pdo = Database::pdo();
        $msg = mb_substr($mensagem, 0, 255);
        $agora = date('Y-m-d H:i:s');
        [$ini, $fim] = Movimentacao::limitesDoDia(date('Y-m-d'));

        // 1) quem já tem a de hoje (e não silenciou o tipo): só mexe se o texto mudou
        $pdo->prepare(
            'UPDATE notificacoes SET mensagem = ?, created_at = ?, lida = 0, push_em = NULL
              WHERE aluno_id = ? AND tipo = ? AND titulo = ? AND created_at >= ? AND created_at < ? AND mensagem <> ?
                AND usuario_id NOT IN (SELECT usuario_id FROM notificacao_silenciadas WHERE tipo = ?)'
        )->execute([$msg, $agora, $alunoId, $tipo, $titulo, $ini, $fim, $msg, $tipo]);

        // 2) quem ainda não tem: cria (mesmos destinatários de criarParaResponsaveis)
        $pdo->prepare(
            "INSERT INTO notificacoes (usuario_id, aluno_id, tipo, titulo, mensagem, created_at)
             SELECT DISTINCT u.id, ?, ?, ?, ?, ?
               FROM aluno_pessoa ap
               JOIN pessoas p  ON p.id = ap.pessoa_id
               JOIN usuarios u ON u.id = p.usuario_id
              WHERE ap.aluno_id = ? AND ap.is_responsavel = 1
                AND p.ativo = 1 AND u.ativo = 1 AND u.tipo = 'responsavel'
                AND " . self::NAO_SILENCIADO . "
                AND NOT EXISTS (
                    SELECT 1 FROM notificacoes n
                     WHERE n.usuario_id = u.id AND n.aluno_id = ? AND n.tipo = ? AND n.titulo = ?
                       AND n.created_at >= ? AND n.created_at < ?)"
        )->execute([$alunoId, $tipo, $titulo, $msg, $agora, $alunoId, $tipo, $alunoId, $tipo, $titulo, $ini, $fim]);
        Push::agendar();
    }

    /** O professor limpou o registro: some com o aviso de hoje que o responsável ainda não leu. */
    public static function retirarDoDia(int $alunoId, string $tipo, string $titulo): void
    {
        [$ini, $fim] = Movimentacao::limitesDoDia(date('Y-m-d'));
        Database::pdo()->prepare(
            'DELETE FROM notificacoes WHERE aluno_id = ? AND tipo = ? AND titulo = ? AND lida = 0 AND created_at >= ? AND created_at < ?'
        )->execute([$alunoId, $tipo, $titulo, $ini, $fim]);
    }

    /** @param int[] $alunoIds permitidos para o usuário */
    public static function naoLidas(int $usuarioId, array $alunoIds): int
    {
        [$filtro, $args] = self::filtro($alunoIds);
        $st = Database::pdo()->prepare("SELECT COUNT(*) FROM notificacoes WHERE usuario_id = ? AND lida = 0 AND $filtro");
        $st->execute([$usuarioId, ...$args]);
        return (int) $st->fetchColumn();
    }

    /**
     * Página da central. Filtros (todos opcionais): aluno (int), tipo (string de TIPOS), so_novas (bool).
     * O chamador valida $f['aluno'] contra AccessControl; o filtro de alunos permitidos vale sempre.
     *
     * @param  int[] $alunoIds permitidos para o usuário
     * @return array{itens: array, tem_mais: bool}
     */
    public static function listar(int $usuarioId, array $alunoIds, array $f = [], int $pagina = 1, int $porPagina = 30): array
    {
        [$filtro, $args] = self::filtro($alunoIds);
        $where = "n.usuario_id = ? AND $filtro";
        $params = [$usuarioId, ...$args];

        if (!empty($f['aluno'])) {
            $where .= ' AND n.aluno_id = ?';
            $params[] = (int) $f['aluno'];
        }
        if (!empty($f['tipo']) && isset(self::TIPOS[$f['tipo']])) {
            $where .= ' AND n.tipo = ?';
            $params[] = $f['tipo'];
        }
        if (!empty($f['so_novas'])) {
            $where .= ' AND n.lida = 0';
        }

        $porPagina = max(1, $porPagina);
        $offset = (max(1, $pagina) - 1) * $porPagina;
        $st = Database::pdo()->prepare(
            "SELECT n.id, n.aluno_id, n.tipo, n.titulo, n.mensagem, n.link, n.lida, n.created_at, a.nome AS aluno
               FROM notificacoes n LEFT JOIN alunos a ON a.id = n.aluno_id
              WHERE $where
              ORDER BY n.created_at DESC, n.id DESC
              LIMIT " . ($porPagina + 1) . " OFFSET $offset"
        );
        $st->execute($params);
        $itens = $st->fetchAll();

        $temMais = count($itens) > $porPagina;
        return ['itens' => array_slice($itens, 0, $porPagina), 'tem_mais' => $temMais];
    }

    /**
     * Marca UMA como lida (só se for do usuário e de aluno permitido) e devolve o destino
     * (caminho interno, sem barra inicial). null = não encontrada / sem permissão.
     *
     * @param int[] $alunoIds permitidos para o usuário
     */
    public static function abrir(int $usuarioId, int $id, array $alunoIds): ?string
    {
        [$filtro, $args] = self::filtro($alunoIds);
        $pdo = Database::pdo();
        $st = $pdo->prepare("SELECT id, aluno_id, link FROM notificacoes WHERE id = ? AND usuario_id = ? AND $filtro");
        $st->execute([$id, $usuarioId, ...$args]);
        $n = $st->fetch();
        if (!$n) {
            return null;
        }
        $pdo->prepare('UPDATE notificacoes SET lida = 1 WHERE id = ? AND usuario_id = ?')->execute([$id, $usuarioId]);
        return self::destino($n);
    }

    /** Para onde o toque leva: o link gravado (se for um caminho interno simples) ou o perfil do aluno. */
    public static function destino(array $n): string
    {
        $link = (string) ($n['link'] ?? '');
        if ($link !== '' && preg_match('#^[a-z0-9][a-z0-9/_-]*$#i', $link)) {
            return $link;
        }
        return !empty($n['aluno_id']) ? 'alunos/' . (int) $n['aluno_id'] : 'notificacoes';
    }

    public static function marcarLidas(int $usuarioId): void
    {
        Database::pdo()->prepare('UPDATE notificacoes SET lida = 1 WHERE usuario_id = ? AND lida = 0')->execute([$usuarioId]);
    }

    /** Apaga o que já foi lido há mais de $dias (a central não cresce para sempre). Não toca nas não lidas. */
    public static function limparAntigas(int $usuarioId, int $dias = 90): void
    {
        $corte = date('Y-m-d H:i:s', strtotime("-$dias days"));
        Database::pdo()->prepare('DELETE FROM notificacoes WHERE usuario_id = ? AND lida = 1 AND created_at < ?')
            ->execute([$usuarioId, $corte]);
    }

    /** @return string[] tipos que o usuário silenciou */
    public static function silenciadas(int $usuarioId): array
    {
        $st = Database::pdo()->prepare('SELECT tipo FROM notificacao_silenciadas WHERE usuario_id = ?');
        $st->execute([$usuarioId]);
        return $st->fetchAll(PDO::FETCH_COLUMN);
    }

    /** Substitui a lista de silenciados. Só valem os tipos de SILENCIAVEIS (saúde nunca). */
    public static function definirSilenciadas(int $usuarioId, array $tipos): void
    {
        $validos = array_values(array_unique(array_filter($tipos, fn ($t) => is_string($t) && in_array($t, self::SILENCIAVEIS, true))));
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM notificacao_silenciadas WHERE usuario_id = ?')->execute([$usuarioId]);
            $ins = $pdo->prepare('INSERT INTO notificacao_silenciadas (usuario_id, tipo) VALUES (?, ?)');
            foreach ($validos as $t) {
                $ins->execute([$usuarioId, $t]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    private static function filtro(array $alunoIds): array
    {
        if (!$alunoIds) {
            return ['aluno_id IS NULL', []];
        }
        return ['(aluno_id IS NULL OR aluno_id IN (' . Database::placeholders($alunoIds) . '))', array_values($alunoIds)];
    }
}
