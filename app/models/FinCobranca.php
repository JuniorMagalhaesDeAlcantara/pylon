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

    public const STATUS = ['' => 'Todas', 'avencer' => 'A vencer', 'atrasada' => 'Atrasadas', 'paga' => 'Pagas', 'cancelada' => 'Canceladas'];

    /** Cobranças filtradas. $comp null = todos os meses. Filtros: status, plano (id), q (aluno ou responsável). */
    public static function listar(?string $comp, array $f = []): array
    {
        $hoje = date('Y-m-d');
        $w = ['1=1'];
        $p = [];
        if ($comp !== null) {
            $w[] = 'co.competencia = ?';
            $p[] = $comp;
        }
        switch ($f['status'] ?? '') {
            case 'avencer':   $w[] = "co.status = 'aberta' AND co.vencimento >= ?"; $p[] = $hoje; break;
            case 'atrasada':  $w[] = "co.status = 'aberta' AND co.vencimento < ?";  $p[] = $hoje; break;
            case 'paga':      $w[] = "co.status = 'paga'"; break;
            case 'cancelada': $w[] = "co.status = 'cancelada'"; break;
        }
        if (!empty($f['plano'])) {
            $w[] = 'c.plano_id = ?';
            $p[] = (int) $f['plano'];
        }
        if (($f['q'] ?? '') !== '') {
            $w[] = '(a.nome LIKE ? OR p.nome LIKE ?)';
            $like = '%' . addcslashes($f['q'], '%_\\') . '%';
            array_push($p, $like, $like);
        }
        $st = Database::pdo()->prepare(
            'SELECT co.*, a.nome AS aluno, p.nome AS responsavel, pl.nome AS plano,
                    (SELECT MAX(pg.pago_em) FROM fin_pagamentos pg WHERE pg.cobranca_id = co.id AND pg.estornado_em IS NULL) AS pago_em,
                    (SELECT SUM(pg.valor) FROM fin_pagamentos pg WHERE pg.cobranca_id = co.id AND pg.estornado_em IS NULL) AS valor_pago,
                    (SELECT pg.forma FROM fin_pagamentos pg WHERE pg.cobranca_id = co.id AND pg.estornado_em IS NULL ORDER BY pg.id DESC LIMIT 1) AS forma,
                    (SELECT pg.created_at FROM fin_pagamentos pg WHERE pg.cobranca_id = co.id AND pg.estornado_em IS NULL ORDER BY pg.id DESC LIMIT 1) AS pago_registro,
                    (SELECT u.nome FROM fin_pagamentos pg LEFT JOIN usuarios u ON u.id = pg.usuario_id WHERE pg.cobranca_id = co.id AND pg.estornado_em IS NULL ORDER BY pg.id DESC LIMIT 1) AS baixa_por
               FROM fin_cobrancas co
               JOIN fin_contratos c ON c.id = co.contrato_id
               JOIN alunos a ON a.id = c.aluno_id
               JOIN pessoas p ON p.id = c.pessoa_id
               JOIN fin_planos pl ON pl.id = c.plano_id
              WHERE ' . implode(' AND ', $w) . '
              ORDER BY co.competencia DESC, a.nome, co.vencimento'
        );
        $st->execute($p);
        return $st->fetchAll();
    }

    /** Só o que está no nome do usuário (responsável financeiro). */
    public static function doResponsavel(int $usuarioId): array
    {
        $st = Database::pdo()->prepare(
            "SELECT co.*, a.nome AS aluno
               FROM fin_cobrancas co
               JOIN fin_contratos c ON c.id = co.contrato_id
               JOIN alunos a ON a.id = c.aluno_id
               JOIN pessoas p ON p.id = c.pessoa_id
              WHERE p.usuario_id = ? AND p.ativo = 1 AND co.status <> 'cancelada'
              ORDER BY co.status = 'paga', co.vencimento"
        );
        $st->execute([$usuarioId]);
        return $st->fetchAll();
    }

    /**
     * Avisa só o responsável financeiro (app + push). Sem $ids: atrasadas ou vencendo em até 3 dias.
     * Com $ids: só essas cobranças abertas. No máximo 1 aviso por cobrança por dia. Retorna quantos enviou.
     */
    public static function lembrar(?array $ids = null): int
    {
        $hoje = date('Y-m-d');
        if ($ids === null) {
            $cond = 'co.vencimento <= ?';
            $params = [date('Y-m-d', strtotime('+3 days'))];
        } else {
            $ids = array_slice(array_values(array_unique(array_map('intval', $ids))), 0, 500);
            if (!$ids) {
                return 0;
            }
            $cond = 'co.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
            $params = $ids;
        }
        $st = Database::pdo()->prepare(
            "INSERT INTO notificacoes (usuario_id, aluno_id, tipo, titulo, mensagem, link, created_at)
             SELECT u.id, c.aluno_id, 'aviso', 'Lembrete de mensalidade',
                    CASE WHEN co.vencimento < ? THEN CONCAT('Mensalidade vencida em ', DATE_FORMAT(co.vencimento, '%d/%m'), ' continua em aberto. Toque para ver.')
                         WHEN co.vencimento = ? THEN 'Mensalidade vence hoje. Toque para ver.'
                         ELSE CONCAT('Mensalidade vence em ', DATE_FORMAT(co.vencimento, '%d/%m'), '. Toque para ver.') END,
                    CONCAT('mensalidades/', co.id), ?
               FROM fin_cobrancas co
               JOIN fin_contratos c ON c.id = co.contrato_id
               JOIN pessoas p ON p.id = c.pessoa_id AND p.ativo = 1
               JOIN usuarios u ON u.id = p.usuario_id AND u.ativo = 1 AND u.tipo = 'responsavel'
              WHERE co.status = 'aberta' AND $cond
                AND NOT EXISTS (SELECT 1 FROM notificacoes n WHERE n.usuario_id = u.id
                                AND n.link = CONCAT('mensalidades/', co.id) AND n.created_at >= ?)"
        );
        $st->execute([$hoje, $hoje, date('Y-m-d H:i:s'), ...$params, date('Y-m-d 00:00:00')]);
        $n = $st->rowCount();
        if ($n) {
            Push::agendar();
        }
        return $n;
    }

    /** Números do painel para um mês (cobranças canceladas ficam de fora). */
    public static function resumo(string $comp): array
    {
        $st = Database::pdo()->prepare(
            "SELECT COALESCE(SUM(co.valor), 0) AS previsto,
                    COALESCE(SUM(CASE WHEN co.status = 'aberta' AND co.vencimento >= :h1 THEN co.valor END), 0) AS a_vencer,
                    COALESCE(SUM(CASE WHEN co.status = 'aberta' AND co.vencimento <  :h2 THEN co.valor END), 0) AS atrasado,
                    COALESCE(SUM(co.status = 'aberta' AND co.vencimento < :h3), 0) AS qtd_atrasadas,
                    COALESCE(SUM(co.status = 'paga'), 0) AS qtd_pagas,
                    COUNT(*) AS qtd,
                    COALESCE(SUM((SELECT SUM(pg.valor) FROM fin_pagamentos pg WHERE pg.cobranca_id = co.id AND pg.estornado_em IS NULL)), 0) AS recebido
               FROM fin_cobrancas co WHERE co.competencia = :c AND co.status <> 'cancelada'"
        );
        $h = date('Y-m-d');
        $st->execute(['h1' => $h, 'h2' => $h, 'h3' => $h, 'c' => $comp]);
        return $st->fetch();
    }

    public static function inadimplentes(): array
    {
        $st = Database::pdo()->prepare(
            "SELECT p.nome AS responsavel, p.telefone, a.nome AS aluno, COUNT(*) AS qtd, SUM(co.valor) AS total, MIN(co.vencimento) AS desde
               FROM fin_cobrancas co
               JOIN fin_contratos c ON c.id = co.contrato_id
               JOIN alunos a ON a.id = c.aluno_id
               JOIN pessoas p ON p.id = c.pessoa_id
              WHERE co.status = 'aberta' AND co.vencimento < ?
              GROUP BY p.id, a.id, p.nome, p.telefone, a.nome
              ORDER BY desde"
        );
        $st->execute([date('Y-m-d')]);
        return $st->fetchAll();
    }

    public static function buscar(int $id): ?array
    {
        $st = Database::pdo()->prepare(
            'SELECT co.*, c.pessoa_id, p.nome AS responsavel, p.documento
               FROM fin_cobrancas co
               JOIN fin_contratos c ON c.id = co.contrato_id
               JOIN pessoas p ON p.id = c.pessoa_id
              WHERE co.id = ?'
        );
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public static function porGateway(string $gatewayId): ?array
    {
        if ($gatewayId === '') {
            return null;
        }
        $st = Database::pdo()->prepare('SELECT id FROM fin_cobrancas WHERE gateway_id = ?');
        $st->execute([$gatewayId]);
        return $st->fetch() ?: null;
    }

    public static function setGateway(int $id, ?string $gatewayId, ?string $url): void
    {
        Database::pdo()->prepare('UPDATE fin_cobrancas SET gateway_id = ?, gateway_url = ? WHERE id = ?')->execute([$gatewayId, $url, $id]);
    }

    public static function editar(int $id, string $valor, string $vencimento, int $usuarioId): bool
    {
        $st = Database::pdo()->prepare(
            "UPDATE fin_cobrancas SET valor = ?, vencimento = ?, alterado_por = ?, alterado_em = NOW() WHERE id = ? AND status = 'aberta'"
        );
        $st->execute([$valor, $vencimento, $usuarioId, $id]);
        return $st->rowCount() === 1;
    }

    public static function avulsa(int $contratoId, string $descricao, string $valor, string $vencimento): void
    {
        Database::pdo()->prepare(
            'INSERT INTO fin_cobrancas (contrato_id, competencia, tipo, descricao, valor, vencimento) VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([$contratoId, substr($vencimento, 0, 7), 'avulsa-' . bin2hex(random_bytes(5)), $descricao, $valor, $vencimento]);
    }

    public static function baixar(int $id, string $valor, string $data, string $forma, ?int $usuarioId): bool
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare("UPDATE fin_cobrancas SET status = 'paga' WHERE id = ? AND status = 'aberta'");
            $st->execute([$id]);
            $ok = $st->rowCount() === 1;
            if ($ok) {
                $pdo->prepare('INSERT INTO fin_pagamentos (cobranca_id, valor, pago_em, forma, usuario_id, created_at) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute([$id, $valor, $data, $forma, $usuarioId, date('Y-m-d H:i:s')]);
            }
            $pdo->commit();
            return $ok;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function estornar(int $id, ?int $usuarioId): bool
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
