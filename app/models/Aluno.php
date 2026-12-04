<?php
declare(strict_types=1);

class Aluno
{
    /** @param int[] $ids IDs já filtrados por AccessControl */
    public static function listar(array $ids): array
    {
        if (!$ids) {
            return [];
        }
        $sql = 'SELECT a.id, a.nome, a.data_nascimento, t.nome AS turma
                FROM alunos a JOIN turmas t ON t.id = a.turma_id
                WHERE a.id IN (' . Database::placeholders($ids) . ')
                ORDER BY a.nome';
        $st = Database::pdo()->prepare($sql);
        $st->execute($ids);
        return $st->fetchAll();
    }

    public static function buscar(int $id): ?array
    {
        $st = Database::pdo()->prepare(
            'SELECT a.*, t.nome AS turma FROM alunos a JOIN turmas t ON t.id = a.turma_id WHERE a.id = ?'
        );
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }
}
