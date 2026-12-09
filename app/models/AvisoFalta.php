<?php
declare(strict_types=1);

/**
 * Aviso de falta enviado pelo responsável ("hoje não vai, está com febre").
 * NÃO altera a chamada (que continua vindo da portaria + ajuste manual): o aviso só aparece
 * ao lado do aluno, para o professor saber que a ausência é esperada e por quê.
 * Pode cobrir um dia ou um período. Cancelar não apaga (fica cancelado_em).
 */
class AvisoFalta
{
    public const MOTIVOS = [
        'doente'   => ['🤒', 'Está doente'],
        'consulta' => ['🩺', 'Consulta ou exame'],
        'viagem'   => ['🧳', 'Viagem'],
        'familia'  => ['🏠', 'Assunto de família'],
        'outro'    => ['💬', 'Outro motivo'],
    ];

    /** Até quantos dias à frente dá para avisar, e o período máximo de um aviso. */
    public const DIAS_A_FRENTE = 60;
    public const MAX_DIAS = 31;

    public static function criar(int $alunoId, string $inicio, string $fim, string $motivo, ?string $mensagem, int $usuarioId): int
    {
        $pdo = Database::pdo();
        $pdo->prepare(
            'INSERT INTO avisos_falta (aluno_id, dia_inicio, dia_fim, motivo, mensagem, usuario_id, criado_em)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([$alunoId, $inicio, $fim, $motivo, $mensagem, $usuarioId, date('Y-m-d H:i:s')]);
        return (int) $pdo->lastInsertId();
    }

    /** Já existe aviso ativo que cruza o período? Devolve o primeiro, ou null. */
    public static function sobreposto(int $alunoId, string $inicio, string $fim): ?array
    {
        $st = Database::pdo()->prepare(
            'SELECT id, dia_inicio, dia_fim FROM avisos_falta
              WHERE aluno_id = ? AND cancelado_em IS NULL AND dia_inicio <= ? AND dia_fim >= ?
              ORDER BY dia_inicio LIMIT 1'
        );
        $st->execute([$alunoId, $fim, $inicio]);
        return $st->fetch() ?: null;
    }

    /**
     * Avisos ativos que cobrem o dia, por aluno (o mais recente vence).
     * @param  int[] $alunoIds já filtrados por AccessControl
     * @return array<int, array>
     */
    public static function doDia(array $alunoIds, string $dia): array
    {
        if (!$alunoIds) {
            return [];
        }
        $st = Database::pdo()->prepare(
            'SELECT f.*, u.nome AS autor
               FROM avisos_falta f JOIN usuarios u ON u.id = f.usuario_id
              WHERE f.aluno_id IN (' . Database::placeholders($alunoIds) . ')
                AND f.cancelado_em IS NULL AND f.dia_inicio <= ? AND f.dia_fim >= ?
              ORDER BY f.criado_em, f.id'
        );
        $st->execute([...array_values($alunoIds), $dia, $dia]);
        $res = [];
        foreach ($st->fetchAll() as $f) {
            $res[(int) $f['aluno_id']] = $f;
        }
        return $res;
    }

    /**
     * Para a tela do responsável: avisos de hoje em diante + os dos últimos 30 dias (inclui cancelados).
     * @param int[] $alunoIds permitidos
     */
    public static function recentes(array $alunoIds): array
    {
        if (!$alunoIds) {
            return [];
        }
        $st = Database::pdo()->prepare(
            'SELECT f.*, a.nome AS aluno, u.nome AS autor
               FROM avisos_falta f
               JOIN alunos a ON a.id = f.aluno_id
               JOIN usuarios u ON u.id = f.usuario_id
              WHERE f.aluno_id IN (' . Database::placeholders($alunoIds) . ') AND f.dia_fim >= ?
              ORDER BY f.dia_inicio DESC, f.id DESC
              LIMIT 40'
        );
        $st->execute([...array_values($alunoIds), date('Y-m-d', strtotime('-30 days'))]);
        return $st->fetchAll();
    }

    /** Busca UM aviso, só se for de aluno permitido. */
    public static function buscar(int $id, array $alunoIds): ?array
    {
        if (!$alunoIds) {
            return null;
        }
        $st = Database::pdo()->prepare(
            'SELECT f.*, a.nome AS aluno FROM avisos_falta f JOIN alunos a ON a.id = f.aluno_id
              WHERE f.id = ? AND f.aluno_id IN (' . Database::placeholders($alunoIds) . ')'
        );
        $st->execute([$id, ...array_values($alunoIds)]);
        return $st->fetch() ?: null;
    }

    public static function cancelar(int $id, int $usuarioId): void
    {
        Database::pdo()->prepare('UPDATE avisos_falta SET cancelado_em = ?, cancelado_por = ? WHERE id = ? AND cancelado_em IS NULL')
            ->execute([date('Y-m-d H:i:s'), $usuarioId, $id]);
    }

    /** "Está doente · está com febre" */
    public static function texto(array $f): string
    {
        $t = self::MOTIVOS[$f['motivo']][1] ?? 'Falta avisada';
        return $f['mensagem'] ? $t . ' · ' . $f['mensagem'] : $t;
    }

    /** "hoje" / "12/12" / "12/12 a 15/12" */
    public static function periodo(array $f): string
    {
        $fmt = fn (string $d): string => $d === date('Y-m-d') ? 'hoje' : date('d/m', strtotime($d));
        return $f['dia_inicio'] === $f['dia_fim'] ? $fmt($f['dia_inicio']) : $fmt($f['dia_inicio']) . ' a ' . $fmt($f['dia_fim']);
    }
}
