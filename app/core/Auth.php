<?php
declare(strict_types=1);

class Auth
{
    public static function start(): void
    {
        session_name('pylon_sess');
        // App instalado (PWA): a pessoa continua logada por 30 dias sem uso. Pasta própria para as sessões:
        // em hospedagem compartilhada o limpador de sessões de OUTROS sites apagaria as nossas em ~24 min.
        $vida = 60 * 60 * 24 * 30;
        $pasta = BASE_PATH . '/storage/sessions';
        if (!is_dir($pasta)) {
            @mkdir($pasta, 0700, true);
        }
        if (is_dir($pasta) && is_writable($pasta)) {
            ini_set('session.save_path', $pasta);
        }
        ini_set('session.gc_maxlifetime', (string) $vida);
        session_set_cookie_params([
            'lifetime' => $vida,
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => !empty($_SERVER['HTTPS']),
        ]);
        session_start();
    }

    public static function attempt(string $email, string $senha): bool
    {
        $st = Database::pdo()->prepare('SELECT id, nome, tipo, senha_hash, trocar_senha FROM usuarios WHERE email = ? AND ativo = 1');
        $st->execute([$email]);
        $u = $st->fetch();

        if (!$u || !password_verify($senha, $u['senha_hash'])) {
            return false;
        }
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int) $u['id'], 'nome' => $u['nome'], 'tipo' => $u['tipo']];
        if ((int) $u['trocar_senha'] === 1) {
            // Senha definida pelo admin: só libera o sistema depois de criar a própria.
            $_SESSION['user']['trocar_senha'] = true;
        }
        Database::pdo()->prepare('UPDATE usuarios SET ultimo_login = NOW() WHERE id = ?')->execute([$u['id']]);
        return true;
    }

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function precisaTrocarSenha(): bool
    {
        return !empty($_SESSION['user']['trocar_senha']);
    }

    /** Chamado depois que a pessoa criou a própria senha. */
    public static function senhaTrocada(): void
    {
        unset($_SESSION['user']['trocar_senha']);
        session_regenerate_id(true);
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
        // Acesso desativado (inclusive de admin) perde a sessão que já estava aberta.
        $st = Database::pdo()->prepare('SELECT ativo FROM usuarios WHERE id = ?');
        $st->execute([$user['id']]);
        if ((int) $st->fetchColumn() !== 1) {
            self::logout();
            header('Location: ' . url('login'));
            exit;
        }
        // Primeiro acesso (ou senha redefinida pelo admin): nenhuma tela abre antes da troca.
        if (self::precisaTrocarSenha()) {
            header('Location: ' . url('senha/trocar'));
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
