<?php
declare(strict_types=1);

/**
 * Links de "Esqueci minha senha".
 * O token vai só no e-mail; no banco fica o sha256 dele. Vale 1 hora e 1 uso.
 * Datas vêm do PHP (America/Sao_Paulo), não do NOW() do MySQL.
 */
class SenhaReset
{
    public const VALIDADE_MIN = 60;
    public const MAX_POR_HORA = 3;   // pedidos por conta, para não virar spam na caixa da pessoa

    /** Gera o token e devolve o valor puro (para o link), ou null se a conta já pediu demais. */
    public static function criar(int $usuarioId, ?string $ip): ?string
    {
        $pdo = Database::pdo();
        $st = $pdo->prepare('SELECT COUNT(*) FROM senha_resets WHERE usuario_id = ? AND created_at > ?');
        $st->execute([$usuarioId, date('Y-m-d H:i:s', time() - 3600)]);
        if ((int) $st->fetchColumn() >= self::MAX_POR_HORA) {
            return null;
        }

        $token = bin2hex(random_bytes(32));
        $pdo->prepare('INSERT INTO senha_resets (usuario_id, token_hash, expira_em, ip, created_at) VALUES (?, ?, ?, ?, ?)')
            ->execute([
                $usuarioId,
                hash('sha256', $token),
                date('Y-m-d H:i:s', time() + self::VALIDADE_MIN * 60),
                $ip ? mb_substr($ip, 0, 45) : null,
                date('Y-m-d H:i:s'),
            ]);
        return $token;
    }

    /** Link ainda válido (não usado, não vencido, conta ativa)? Devolve [reset_id, usuario_id, nome]. */
    public static function valido(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        $st = Database::pdo()->prepare(
            'SELECT r.id, r.usuario_id, u.nome
               FROM senha_resets r
               JOIN usuarios u ON u.id = r.usuario_id AND u.ativo = 1
              WHERE r.token_hash = ? AND r.usado_em IS NULL AND r.expira_em > ?'
        );
        $st->execute([hash('sha256', $token), date('Y-m-d H:i:s')]);
        return $st->fetch() ?: null;
    }

    /** Senha trocada: este link e qualquer outro pendente da conta deixam de valer. */
    public static function encerrarTodos(int $usuarioId): void
    {
        Database::pdo()->prepare('UPDATE senha_resets SET usado_em = ? WHERE usuario_id = ? AND usado_em IS NULL')
            ->execute([date('Y-m-d H:i:s'), $usuarioId]);
    }
}
