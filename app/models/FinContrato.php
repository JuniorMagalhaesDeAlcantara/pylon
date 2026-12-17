<?php
declare(strict_types=1);

class FinContrato
{
    public static function listar(): array
    {
        return Database::pdo()->query(
            'SELECT c.*, a.nome AS aluno, p.nome AS responsavel, pl.nome AS plano, pl.valor
               FROM fin_contratos c
               JOIN alunos a ON a.id = c.aluno_id
               JOIN pessoas p ON p.id = c.pessoa_id
               JOIN fin_planos pl ON pl.id = c.plano_id
              ORDER BY (c.fim IS NOT NULL), a.nome'
        )->fetchAll();
    }

    /** Pares criança + responsável válidos para um contrato novo. */
    public static function vinculos(): array
    {
        return Database::pdo()->query(
            'SELECT ap.id, ap.aluno_id, ap.pessoa_id, a.nome AS aluno, p.nome AS responsavel
               FROM aluno_pessoa ap
               JOIN alunos a ON a.id = ap.aluno_id AND a.ativo = 1
               JOIN pessoas p ON p.id = ap.pessoa_id AND p.ativo = 1
              WHERE ap.is_responsavel = 1
              ORDER BY a.nome, p.nome'
        )->fetchAll();
    }

    public static function temAberto(int $alunoId, int $pessoaId): bool
    {
        $st = Database::pdo()->prepare('SELECT COUNT(*) FROM fin_contratos WHERE aluno_id = ? AND pessoa_id = ? AND fim IS NULL');
        $st->execute([$alunoId, $pessoaId]);
        return (int) $st->fetchColumn() > 0;
    }

    public static function pessoaTemContrato(int $pessoaId): bool
    {
        try {
            $st = Database::pdo()->prepare('SELECT COUNT(*) FROM fin_contratos WHERE pessoa_id = ?');
            $st->execute([$pessoaId]);
            return (int) $st->fetchColumn() > 0;
        } catch (PDOException $e) {
            if ($e->getCode() === '42S02') {   // instalação sem a migração 014
                return false;
            }
            throw $e;
        }
    }

    public static function criar(array $d): void
    {
        Database::pdo()->prepare(
            'INSERT INTO fin_contratos (aluno_id, pessoa_id, plano_id, desconto, dia_vencimento, inicio) VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([$d['aluno_id'], $d['pessoa_id'], $d['plano_id'], $d['desconto'], $d['dia'], $d['inicio']]);
    }

    public static function encerrar(int $id): void
    {
        Database::pdo()->prepare('UPDATE fin_contratos SET fim = CURDATE() WHERE id = ? AND fim IS NULL')->execute([$id]);
    }
}
