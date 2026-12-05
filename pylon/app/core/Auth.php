<?php
declare(strict_types=1);

class Auth
{
    public static function start(): void
    {
        session_name('pylon_sess');
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => !empty($_SERVER['HTTPS']),
        ]);
        session_start();
    }

    public static function attempt(string $email, string $senha): bool
    {
        $st = Database::pdo()->prepare('SELECT id, nome, tipo, senha_hash FROM usuarios WHERE email = ? AND ativo = 1');
        $st->execute([$email]);
        $u = $st->fetch();

        if (!$u || !password_verify($senha, $u['senha_hash'])) {
            return false;
        }
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int) $u['id'], 'nome' => $u['nome'], 'tipo' => $u['tipo']];
        Database::pdo()->prepare('UPDATE usuarios SET ultimo_login = NOW() WHERE id = ?')->execute([$u['id']]);
        return true;
    }

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    public static function requireLogin(): array
    {
        $user = self::user();
        if (!$user) {
            header('Location: ' . url('login'));
            exit;
        }
        return $user;
    }

    public static function requireRole(string ...$roles): array
    {
        $user = self::requireLogin();
        if (!in_array($user['tipo'], $roles, true)) {
            Controller::renderError(403);
        }
        return $user;
    }
}
