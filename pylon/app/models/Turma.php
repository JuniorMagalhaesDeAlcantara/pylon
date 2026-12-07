<?php
declare(strict_types=1);

class Turma
{
    public const TURNOS = ['manha' => 'Manhã', 'tarde' => 'Tarde', 'integral' => 'Integral'];

    public static function listar(bool $inativas = false): array
    {
        $st = Database::pdo()->prepare(
            "SELECT t.*,
                    (SELECT COUNT(*) FROM alunos a WHERE a.turma_id = t.id AND a.ativo = 1) AS total_alunos,
                    (SELECT GROUP_CONCAT(u.nome ORDER BY u.nome SEPARATOR ', ')
                       FROM professor_turma pt JOIN usuarios u ON u.id = pt.usuario_id
                      WHERE pt.turma_id = t.id) AS professores
               FROM turmas t
              WHERE t.ativo = ?
              ORDER BY t.nome"
        );
        $st->execute([$inativas ? 0 : 1]);
        return $st->fetchAll();
    }

    /** Para <select>: só turmas ativas (+ a atual, caso o aluno esteja numa turma já desativada). */
    public static function ativas(?int $incluir = null): array
    {
        $st = Database::pdo()->prepare('SELECT id, nome, turno FROM turmas WHERE ativo = 1 OR id = ? ORDER BY nome');
        $st->execute([(int) $incluir]);
        return $st->fetchAll();
    }

    public static function buscar(int $id): ?array
    {
        $st = Database::pdo()->prepare('SELECT * FROM turmas WHERE id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    /** @return int[] */
    public static function professoresIds(int $id): array
    {
        $st = Database::pdo()->prepare('SELECT usuario_id FROM professor_turma WHERE turma_id = ?');
        $st->execute([$id]);
        return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    }

    public static function nomeEmUso(string $nome, ?int $ignorarId): bool
    {
        $st = Database::pdo()->prepare('SELECT COUNT(*) FROM turmas WHERE nome = ? AND ativo = 1 AND id <> ?');
        $st->execute([$nome, (int) $ignorarId]);
        return (int) $st->fetchColumn() > 0;
    }

    public static function totalAlunosAtivos(int $id): int
    {
        $st = Database::pdo()->prepare('SELECT COUNT(*) FROM alunos WHERE turma_id = ? AND ativo = 1');
        $st->execute([$id]);
        return (int) $st->fetchColumn();
    }

    /** Cria (id null) ou atualiza a turma e troca a lista de professores numa transação. */
    public static function salvar(?int $id, string $nome, string $turno, array $professores): int
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            if ($id === null) {
                $pdo->prepare('INSERT INTO turmas (nome, turno) VALUES (?, ?)')->execute([$nome, $turno]);
                $id = (int) $pdo->lastInsertId();
            } else {
                $pdo->prepare('UPDATE turmas SET nome = ?, turno = ? WHERE id = ?')->execute([$nome, $turno, $id]);
            }
            $pdo->prepare('DELETE FROM professor_turma WHERE turma_id = ?')->execute([$id]);
            $ins = $pdo->prepare('INSERT INTO professor_turma (usuario_id, turma_id) VALUES (?, ?)');
            foreach (array_unique($professores) as $uid) {
                $ins->execute([$uid, $id]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        return $id;
    }

    public static function setAtivo(int $id, bool $ativo): void
    {
        Database::pdo()->prepare('UPDATE turmas SET ativo = ? WHERE id = ?')->execute([(int) $ativo, $id]);
    }
}
