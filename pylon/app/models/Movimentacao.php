<?php
declare(strict_types=1);

/**
 * Entradas e saídas. A presença do dia NÃO é gravada: ela sai destes registros.
 *
 * Estado de um aluno no dia (pelo último registro do dia):
 *   ausente  = nenhum registro      -> próxima ação: entrada
 *   presente = último é entrada     -> próxima ação: saída
 *   saiu     = último é saída       -> próxima ação: entrada (voltou)
 *
 * Datas/horas são sempre geradas pelo PHP (America/Sao_Paulo), nunca por NOW() do MySQL,
 * porque o fuso do MySQL na hospedagem pode ser outro.
 */
class Movimentacao
{
    /** @return array{0: string, 1: string} início (inclusive) e fim (exclusive) do dia */
    public static function limitesDoDia(string $dia): array
    {
        $ini = new DateTimeImmutable($dia . ' 00:00:00');
        return [$ini->format('Y-m-d H:i:s'), $ini->modify('+1 day')->format('Y-m-d H:i:s')];
    }

    /** Aceita só AAAA-MM-DD válido e nunca no futuro; senão, hoje. */
    public static function diaValido(?string $dia): string
    {
        $hoje = date('Y-m-d');
        if (!$dia || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $dia, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return $hoje;
        }
        return $dia > $hoje ? $hoje : $dia;
    }

    /**
     * @param  int[] $alunoIds
     * @return array<int, array{estado: string, entrada: ?string, saida: ?string, sem_entrada: bool, ultima_em: ?string}>
     */
    public static function estadoDoDia(array $alunoIds, string $dia): array
    {
        $res = [];
        foreach ($alunoIds as $id) {
            $res[(int) $id] = ['estado' => 'ausente', 'entrada' => null, 'saida' => null, 'sem_entrada' => false, 'ultima_em' => null];
        }
        if (!$res) {
            return [];
        }

        [$ini, $fim] = self::limitesDoDia($dia);
        $ids = array_keys($res);
        $st = Database::pdo()->prepare(
            'SELECT aluno_id, tipo, data_hora FROM movimentacoes
              WHERE aluno_id IN (' . Database::placeholders($ids) . ') AND data_hora >= ? AND data_hora < ?
              ORDER BY data_hora, id'
        );
        $st->execute([...$ids, $ini, $fim]);

        foreach ($st->fetchAll() as $m) {
            $r = &$res[(int) $m['aluno_id']];
            $hora = date('H:i', strtotime($m['data_hora']));
            $r['ultima_em'] = $m['data_hora'];
            if ($m['tipo'] === 'entrada') {
                $r['entrada'] ??= $hora;      // mostra a primeira entrada do dia
                $r['saida'] = null;           // voltou: a saída anterior deixa de valer
                $r['estado'] = 'presente';
            } else {
                $r['saida'] = $hora;          // mostra a última saída
                $r['estado'] = 'saiu';
                if ($r['entrada'] === null) {
                    $r['sem_entrada'] = true;
                }
            }
            unset($r);
        }
        return $res;
    }

    /** O QR lido quer dizer "entrada" se o aluno não está na creche, e "saída" se está. */
    public static function acaoSugerida(array $estado): string
    {
        return $estado['estado'] === 'presente' ? 'saida' : 'entrada';
    }

    /** Crianças que esta pessoa pode trazer/retirar (vínculo com pode_buscar, aluno ativo). */
    public static function criancasAutorizadas(int $pessoaId): array
    {
        $st = Database::pdo()->prepare(
            'SELECT a.id, a.nome, a.foto, t.nome AS turma
               FROM aluno_pessoa ap
               JOIN alunos a ON a.id = ap.aluno_id
               JOIN turmas t ON t.id = a.turma_id
              WHERE ap.pessoa_id = ? AND ap.pode_buscar = 1 AND a.ativo = 1
              ORDER BY a.nome'
        );
        $st->execute([$pessoaId]);
        return $st->fetchAll();
    }

    public static function registrar(
        int $alunoId, int $pessoaId, string $tipo, int $operadorId, bool $forcado = false, ?string $motivo = null
    ): int {
        $pdo = Database::pdo();
        $pdo->prepare(
            'INSERT INTO movimentacoes (aluno_id, pessoa_id, tipo, forcado, motivo, data_hora, usuario_registro_id, dispositivo)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $alunoId, $pessoaId, $tipo, (int) $forcado, $motivo, date('Y-m-d H:i:s'), $operadorId,
            mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 80) ?: null,
        ]);
        return (int) $pdo->lastInsertId();
    }

    /** Registros de um aluno no dia, com quem trouxe/retirou e quem operou. */
    public static function doDia(int $alunoId, string $dia): array
    {
        [$ini, $fim] = self::limitesDoDia($dia);
        $st = Database::pdo()->prepare(
            'SELECT m.tipo, m.data_hora, m.forcado, m.motivo, p.nome AS pessoa, u.nome AS operador
               FROM movimentacoes m
               JOIN pessoas p ON p.id = m.pessoa_id
               LEFT JOIN usuarios u ON u.id = m.usuario_registro_id
              WHERE m.aluno_id = ? AND m.data_hora >= ? AND m.data_hora < ?
              ORDER BY m.data_hora, m.id'
        );
        $st->execute([$alunoId, $ini, $fim]);
        return $st->fetchAll();
    }

    /** Últimos registros do dia (tela da portaria). */
    public static function recentes(string $dia, int $limite = 8): array
    {
        [$ini, $fim] = self::limitesDoDia($dia);
        $st = Database::pdo()->prepare(
            'SELECT m.tipo, m.data_hora, m.forcado, a.nome AS aluno, p.nome AS pessoa
               FROM movimentacoes m
               JOIN alunos a ON a.id = m.aluno_id
               JOIN pessoas p ON p.id = m.pessoa_id
              WHERE m.data_hora >= ? AND m.data_hora < ?
              ORDER BY m.data_hora DESC, m.id DESC
              LIMIT ' . max(1, $limite)
        );
        $st->execute([$ini, $fim]);
        return $st->fetchAll();
    }
}
