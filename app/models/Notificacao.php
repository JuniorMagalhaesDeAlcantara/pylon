<?php
declare(strict_types=1);

/**
 * Notificações dentro do app (feed do responsável).
 * Todo filtro por criança passa pela lista de AccessControl: se o vínculo com o aluno
 * for removido, as notificações antigas daquele aluno somem da tela do responsável.
 */
class Notificacao
{
    /** Avisa os responsáveis COM LOGIN do aluno (pessoa ativa, usuário ativo). */
    public static function criarParaResponsaveis(int $alunoId, string $tipo, string $titulo, string $mensagem): void
    {
        Database::pdo()->prepare(
            "INSERT INTO notificacoes (usuario_id, aluno_id, tipo, titulo, mensagem, created_at)
             SELECT DISTINCT u.id, ?, ?, ?, ?, ?
               FROM aluno_pessoa ap
               JOIN pessoas p  ON p.id = ap.pessoa_id
               JOIN usuarios u ON u.id = p.usuario_id
              WHERE ap.aluno_id = ? AND ap.is_responsavel = 1
                AND p.ativo = 1 AND u.ativo = 1 AND u.tipo = 'responsavel'"
        )->execute([$alunoId, $tipo, $titulo, mb_substr($mensagem, 0, 255), date('Y-m-d H:i:s'), $alunoId]);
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

        // 1) quem já tem a de hoje: só mexe se o texto mudou
        $pdo->prepare(
            'UPDATE notificacoes SET mensagem = ?, created_at = ?, lida = 0
              WHERE aluno_id = ? AND tipo = ? AND titulo = ? AND created_at >= ? AND created_at < ? AND mensagem <> ?'
        )->execute([$msg, $agora, $alunoId, $tipo, $titulo, $ini, $fim, $msg]);

        // 2) quem ainda não tem: cria (mesmos destinatários de criarParaResponsaveis)
        $pdo->prepare(
            "INSERT INTO notificacoes (usuario_id, aluno_id, tipo, titulo, mensagem, created_at)
             SELECT DISTINCT u.id, ?, ?, ?, ?, ?
               FROM aluno_pessoa ap
               JOIN pessoas p  ON p.id = ap.pessoa_id
               JOIN usuarios u ON u.id = p.usuario_id
              WHERE ap.aluno_id = ? AND ap.is_responsavel = 1
                AND p.ativo = 1 AND u.ativo = 1 AND u.tipo = 'responsavel'
                AND NOT EXISTS (
                    SELECT 1 FROM notificacoes n
                     WHERE n.usuario_id = u.id AND n.aluno_id = ? AND n.tipo = ? AND n.titulo = ?
                       AND n.created_at >= ? AND n.created_at < ?)"
        )->execute([$alunoId, $tipo, $titulo, $msg, $agora, $alunoId, $alunoId, $tipo, $titulo, $ini, $fim]);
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

    /** @param int[] $alunoIds permitidos para o usuário */
    public static function listar(int $usuarioId, array $alunoIds, int $limite = 50): array
    {
        [$filtro, $args] = self::filtro($alunoIds);
        $st = Database::pdo()->prepare(
            "SELECT n.id, n.tipo, n.titulo, n.mensagem, n.lida, n.created_at, a.nome AS aluno
               FROM notificacoes n LEFT JOIN alunos a ON a.id = n.aluno_id
              WHERE n.usuario_id = ? AND $filtro
              ORDER BY n.created_at DESC, n.id DESC
              LIMIT " . max(1, $limite)
        );
        $st->execute([$usuarioId, ...$args]);
        return $st->fetchAll();
    }

    public static function marcarLidas(int $usuarioId): void
    {
        Database::pdo()->prepare('UPDATE notificacoes SET lida = 1 WHERE usuario_id = ? AND lida = 0')->execute([$usuarioId]);
    }

    private static function filtro(array $alunoIds): array
    {
        if (!$alunoIds) {
            return ['aluno_id IS NULL', []];
        }
        return ['(aluno_id IS NULL OR aluno_id IN (' . Database::placeholders($alunoIds) . '))', array_values($alunoIds)];
    }
}
