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

    // ---------- Administração (cadastro) ----------

    /** Lista para o admin, com busca e filtros. Inclui inativos conforme $status. */
    public static function listarAdmin(string $q = '', int $turmaId = 0, string $status = 'ativos'): array
    {
        $sql = 'SELECT a.id, a.nome, a.data_nascimento, a.foto, a.ativo, t.nome AS turma
                  FROM alunos a JOIN turmas t ON t.id = a.turma_id WHERE 1 = 1';
        $args = [];
        if ($status === 'ativos') {
            $sql .= ' AND a.ativo = 1';
        } elseif ($status === 'inativos') {
            $sql .= ' AND a.ativo = 0';
        }
        if ($turmaId > 0) {
            $sql .= ' AND a.turma_id = ?';
            $args[] = $turmaId;
        }
        if ($q !== '') {
            $sql .= ' AND a.nome LIKE ?';
            $args[] = '%' . addcslashes($q, '%_\\') . '%';
        }
        $st = Database::pdo()->prepare($sql . ' ORDER BY a.nome');
        $st->execute($args);
        return $st->fetchAll();
    }

    public static function criar(array $d): int
    {
        $pdo = Database::pdo();
        $pdo->prepare('INSERT INTO alunos (nome, data_nascimento, turma_id, foto, observacoes) VALUES (?, ?, ?, ?, ?)')
            ->execute([$d['nome'], $d['data_nascimento'], $d['turma_id'], $d['foto'], $d['observacoes']]);
        return (int) $pdo->lastInsertId();
    }

    public static function atualizar(int $id, array $d): void
    {
        Database::pdo()->prepare('UPDATE alunos SET nome = ?, data_nascimento = ?, turma_id = ?, foto = ?, observacoes = ? WHERE id = ?')
            ->execute([$d['nome'], $d['data_nascimento'], $d['turma_id'], $d['foto'], $d['observacoes'], $id]);
    }

    public static function setAtivo(int $id, bool $ativo): void
    {
        Database::pdo()->prepare('UPDATE alunos SET ativo = ? WHERE id = ?')->execute([(int) $ativo, $id]);
    }

    /** Pessoas ligadas ao aluno (responsáveis e autorizados). */
    public static function vinculos(int $alunoId): array
    {
        $st = Database::pdo()->prepare(
            'SELECT ap.id AS vinculo_id, ap.is_responsavel, ap.pode_buscar,
                    p.id AS pessoa_id, p.nome, p.parentesco, p.telefone, p.ativo, p.usuario_id
               FROM aluno_pessoa ap JOIN pessoas p ON p.id = ap.pessoa_id
              WHERE ap.aluno_id = ?
              ORDER BY ap.is_responsavel DESC, p.nome'
        );
        $st->execute([$alunoId]);
        return $st->fetchAll();
    }

    /** Opções da tela => [is_responsavel, pode_buscar]. */
    public const PAPEIS = [
        'responsavel' => [true, true],
        'buscar'      => [false, true],
        'contato'     => [false, false],
    ];
    public const PAPEIS_ROTULO = [
        'responsavel' => 'Responsável (vê o app e busca)',
        'buscar'      => 'Só pode buscar',
        'contato'     => 'Só contato (não busca)',
    ];

    /** @return array{0: bool, 1: bool} valor desconhecido cai no que dá menos acesso */
    public static function papel(string $papel): array
    {
        return self::PAPEIS[$papel] ?? self::PAPEIS['contato'];
    }

    /** Todo responsável pode buscar (regra do schema). Duplicidade é barrada pela UNIQUE. */
    public static function vincular(int $alunoId, int $pessoaId, bool $responsavel, bool $podeBuscar): void
    {
        Database::pdo()->prepare('INSERT INTO aluno_pessoa (aluno_id, pessoa_id, is_responsavel, pode_buscar) VALUES (?, ?, ?, ?)')
            ->execute([$alunoId, $pessoaId, (int) $responsavel, (int) ($responsavel || $podeBuscar)]);
    }

    /** Só mexe no vínculo se ele for deste aluno (o ID vem do formulário). */
    public static function atualizarVinculo(int $alunoId, int $vinculoId, bool $responsavel, bool $podeBuscar): bool
    {
        $st = Database::pdo()->prepare('UPDATE aluno_pessoa SET is_responsavel = ?, pode_buscar = ? WHERE id = ? AND aluno_id = ?');
        $st->execute([(int) $responsavel, (int) ($responsavel || $podeBuscar), $vinculoId, $alunoId]);
        return $st->rowCount() > 0 || self::vinculoExiste($alunoId, $vinculoId);
    }

    public static function removerVinculo(int $alunoId, int $vinculoId): void
    {
        Database::pdo()->prepare('DELETE FROM aluno_pessoa WHERE id = ? AND aluno_id = ?')->execute([$vinculoId, $alunoId]);
    }

    private static function vinculoExiste(int $alunoId, int $vinculoId): bool
    {
        $st = Database::pdo()->prepare('SELECT COUNT(*) FROM aluno_pessoa WHERE id = ? AND aluno_id = ?');
        $st->execute([$vinculoId, $alunoId]);
        return (int) $st->fetchColumn() > 0;
    }
}
