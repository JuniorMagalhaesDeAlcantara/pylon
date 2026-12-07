<?php
declare(strict_types=1);

class AuthController extends Controller
{
    public function loginForm(): void
    {
        if (Auth::user()) {
            $this->redirect('/');
        }
        $erro = $_SESSION['erro_login'] ?? null;
        unset($_SESSION['erro_login']);
        $this->view('auth/login', ['erro' => $erro], 'blank');
    }

    public function login(): void
    {
        csrf_check();
        $email = trim((string) ($_POST['email'] ?? ''));
        $senha = (string) ($_POST['senha'] ?? '');

        if (Auth::attempt($email, $senha)) {
            $this->redirect('/');
        }
        $_SESSION['erro_login'] = 'E-mail ou senha inválidos.';
        $this->redirect('login');
    }

    public function logout(): void
    {
        csrf_check();
        Auth::logout();
        header('Location: ' . url('login'));
        exit;
    }
}
