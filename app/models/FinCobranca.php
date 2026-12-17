<?php
declare(strict_types=1);

class FinCobranca
{
    public const FORMAS = ['pix' => 'Pix', 'dinheiro' => 'Dinheiro', 'boleto' => 'Boleto', 'cartao' => 'Cartão', 'transferencia' => 'Transferência'];

    /** Gera as mensalidades de AAAA-MM. A chave única impede duplicar. Retorna quantas criou. */
    public static function gerar(string $comp): int
    {
        $st = Database::pdo()->prepare(
            "INSERT IGNORE INTO fin_cobrancas (contrato_id, competencia, valor, vencimento)
             SELECT c.id, ?, p.valor - c.desconto, CONCAT(?, '-', LPAD(c.dia_vencimento, 2, '0'))
               FROM fin_contratos c
               JOIN fin_planos p ON p.id = c.plano_id
               JOIN alunos a ON a.id = c.aluno_id AND a.ativo = 1
              WHERE c.inicio <= LAST_DAY(?) AND (c.fim IS NULL OR c.fim >= ?) AND p.valor > c.desconto"
        );
        $st->execute([$comp, $comp, "$comp-01", "$comp-01"]);
        return $st->rowCount();
    }

    public static function doMes(string $comp): array
    {
        $st = Database::pdo()->prepare(
            'SELECT co.*, a.nome AS aluno, p.nome AS responsavel
               FROM fin_cobrancas co
               JOIN fin_contratos c ON c.id = co.contrato_id
               JOIN alunos a ON a.id = c.aluno_id
               JOIN pessoas p ON p.id = c.pessoa_id
              WHERE co.competencia = ?
              ORDER BY a.nome'
        );
        $st->execute([$comp]);
        return $st->fetchAll();
    }

    public static function baixar(int $id, string $valor, string $data, string $forma, int $usuarioId): bool
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare("UPDATE fin_cobrancas SET status = 'paga' WHERE id = ? AND status = 'aberta'");
            $st->execute([$id]);
            $ok = $st->rowCount() === 1;
            if ($ok) {
                $pdo->prepare('INSERT INTO fin_pagamentos (cobranca_id, valor, pago_em, forma, usuario_id) VALUES (?, ?, ?, ?, ?)')
                    ->execute([$id, $valor, $data, $forma, $usuarioId]);
            }
            $pdo->commit();
            return $ok;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function estornar(int $id, int $usuarioId): bool
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare("UPDATE fin_cobrancas SET status = 'aberta' WHERE id = ? AND status = 'paga'");
            $st->execute([$id]);
            $ok = $st->rowCount() === 1;
            if ($ok) {
                $pdo->prepare('UPDATE fin_pagamentos SET estornado_por = ?, estornado_em = NOW() WHERE cobranca_id = ? AND estornado_em IS NULL')
                    ->execute([$usuarioId, $id]);
            }
            $pdo->commit();
            return $ok;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function cancelar(int $id, int $usuarioId): bool
    {
        $st = Database::pdo()->prepare("UPDATE fin_cobrancas SET status = 'cancelada', cancelado_por = ?, cancelado_em = NOW() WHERE id = ? AND status = 'aberta'");
        $st->execute([$usuarioId, $id]);
        return $st->rowCount() === 1;
    }
}
