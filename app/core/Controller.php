<?php
declare(strict_types=1);

abstract class Controller
{
    protected function view(string $view, array $data = [], string $layout = 'main'): void
    {
        $user = Auth::user();
        // selo do sino do responsável (o layout usa ?? 0 nas telas de erro)
        $naoLidas = ($user && $user['tipo'] === 'responsavel')
            ? Notificacao::naoLidas((int) $user['id'], AccessControl::alunosPermitidos($user))
            : 0;
        // selo "novas" do Mural (se a migração 007 ainda não rodou, não derruba a tela)
        try {
            $muralNovas = $user ? Feed::naoVistas($user) : 0;
        } catch (Throwable $e) {
            $muralNovas = 0;
        }
        extract($data, EXTR_SKIP);
        ob_start();
        require BASE_PATH . "/app/views/$view.php";
        $content = ob_get_clean();
        require BASE_PATH . "/app/views/layouts/$layout.php";
    }

    protected function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    protected function redirect(string $path): void
    {
        header('Location: ' . url($path));
        exit;
    }

    public static function renderError(int $code): void
    {
        http_response_code($code);
        $titles = [403 => 'Acesso negado', 404 => 'Página não encontrada'];
        $title = $titles[$code] ?? 'Erro';
        $user = Auth::user();
        ob_start();
        require BASE_PATH . '/app/views/errors/erro.php';
        $content = ob_get_clean();
        require BASE_PATH . '/app/views/layouts/main.php';
        exit;
    }
}
