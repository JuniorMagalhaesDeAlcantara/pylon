<?php
declare(strict_types=1);

/**
 * ÚNICA fonte de verdade sobre "quem vê qual aluno".
 *  - admin       : todos os alunos ativos
 *  - professor   : alunos das turmas em professor_turma
 *  - responsavel : alunos vinculados via pessoas + aluno_pessoa (is_responsavel = 1)
 * Toda query que toca dado de aluno DEVE filtrar por alunosPermitidos().
 */
class AccessControl
{
    /** @return int[] */
    public static function alunosPermitidos(array $user): array
    {
        $sql = match ($user['tipo']) {
            'admin' => 'SELECT id FROM alunos WHERE ativo = 1',
            'professor' => 'SELECT a.id FROM alunos a
                            JOIN professor_turma pt ON pt.turma_id = a.turma_id
                            WHERE pt.usuario_id = :uid AND a.ativo = 1',
            'responsavel' => 'SELECT a.id FROM alunos a
                              JOIN aluno_pessoa ap ON ap.aluno_id = a.id
                              JOIN pessoas p ON p.id = ap.pessoa_id
                              WHERE p.usuario_id = :uid AND ap.is_responsavel = 1 AND a.ativo = 1',
            default => null,
        };
        if ($sql === null) {
            return [];
        }

        $st = Database::pdo()->prepare($sql);
        $user['tipo'] === 'admin' ? $st->execute() : $st->execute(['uid' => $user['id']]);
        return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * Alunos cujo HISTÓRICO de ocorrências o usuário pode consultar. O admin também vê alunos
     * inativos: a creche precisa guardar e reimprimir as ocorrências por 5 anos, mesmo depois da saída.
     * @return int[]
     */
    public static function alunosDoHistorico(array $user): array
    {
        if ($user['tipo'] !== 'admin') {
            return self::alunosPermitidos($user);
        }
        return array_map('intval', Database::pdo()->query('SELECT id FROM alunos')->fetchAll(PDO::FETCH_COLUMN));
    }

    /** Use antes de abrir QUALQUER registro de um aluno vindo da URL/formulário. */
    public static function podeVerAluno(array $user, int $alunoId): bool
    {
        return in_array($alunoId, self::alunosPermitidos($user), true);
    }
}
