<?php
declare(strict_types=1);

/**
 * 1) Troca obrigatória: quem entra com senha posta pelo admin (trocar_senha = 1)
 *    cai aqui e não abre nenhuma outra tela até criar a própria (Auth::requireLogin barra).
 * 2) Esqueci minha senha: pede o e-mail -> link de 1 hora por e-mail -> nova senha.
 */
class SenhaController extends Controller
{
    // ---------- troca obrigatória ----------

    public function trocarForm(): void
    {
        $this->exigirTroca();
        $this->view('auth/trocar_senha', ['erro' => null], 'blank');
    }

    public function trocar(): void
    {
        csrf_check();
        $user = $this->exigirTroca();
        $senha = (string) ($_POST['senha'] ?? '');
        $erro = senha_invalida($senha, (string) ($_POST['confirma'] ?? ''));
        if ($erro === null && Usuario::senhaConfere($user['id'], $senha)) {
            $erro = 'Escolha uma senha diferente da que você recebeu.';
        }
        if ($erro !== null) {
            $this->view('auth/trocar_senha', ['erro' => $erro], 'blank');
            return;
        }

        Usuario::definirSenhaPropria($user['id'], $senha);
        SenhaReset::encerrarTodos($user['id']);
        Auth::senhaTrocada();
        flash('Senha criada! Use ela nos próximos acessos.');
        $this->redirect('/');
    }

    /** Só para quem está logado E com a troca pendente. */
    private function exigirTroca(): array
    {
        $user = Auth::user();
        if (!$user) {
            $this->redirect('login');
        }
        if (!Auth::precisaTrocarSenha()) {
            $this->redirect('/');
        }
        return $user;
    }

    // ---------- esqueci minha senha ----------

    public function esqueciForm(): void
    {
        $this->somenteDeslogado();
        $this->view('auth/esqueci', ['enviado' => false], 'blank');
    }

    public function esqueci(): void
    {
        $this->somenteDeslogado();
        csrf_check();
        $email = mb_strtolower(input_str('email', 150));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) && ($u = Usuario::ativoPorEmail($email))) {
            $link = null;
            $token = SenhaReset::criar((int) $u['id'], $_SERVER['REMOTE_ADDR'] ?? null);
            if ($token !== null) {
                $link = url_absoluta('senha/redefinir?t=' . $token);
                if ($link === null) {
                    error_log('Pylon: APP_URL não configurado no .env; link de senha não enviado.');
                }
            }
            if ($link !== null) {
                Mailer::enviar($u['email'], 'Pylon - redefinir sua senha', $this->textoEmail($u['nome'], $link));
            }
        }
        // Mesma resposta exista ou não a conta: ninguém descobre quais e-mails estão cadastrados.
        $this->view('auth/esqueci', ['enviado' => true], 'blank');
    }

    public function redefinirForm(): void
    {
        $this->somenteDeslogado();
        $token = (string) ($_GET['t'] ?? '');
        $this->view('auth/redefinir', [
            'token'  => $token,
            'valido' => SenhaReset::valido($token) !== null,
            'erro'   => null,
        ], 'blank');
    }

    public function redefinir(): void
    {
        $this->somenteDeslogado();
        csrf_check();
        $token = (string) ($_POST['t'] ?? '');
        $reset = SenhaReset::valido($token);
        if (!$reset) {
            $this->view('auth/redefinir', ['token' => '', 'valido' => false, 'erro' => null], 'blank');
            return;
        }

        $senha = (string) ($_POST['senha'] ?? '');
        $erro = senha_invalida($senha, (string) ($_POST['confirma'] ?? ''));
        if ($erro !== null) {
            $this->view('auth/redefinir', ['token' => $token, 'valido' => true, 'erro' => $erro], 'blank');
            return;
        }

        Usuario::definirSenhaPropria((int) $reset['usuario_id'], $senha);
        SenhaReset::encerrarTodos((int) $reset['usuario_id']);
        flash('Senha alterada! Já pode entrar com a nova.');
        $this->redirect('login');
    }

    private function somenteDeslogado(): void
    {
        if (Auth::user()) {
            $this->redirect('/');
        }
    }

    private function textoEmail(string $nome, string $link): string
    {
        return 'Olá, ' . primeiro_nome($nome) . "!\n\n"
            . "Recebemos um pedido para redefinir a sua senha do Pylon (Creche Estrela Cadente).\n"
            . "Para criar uma senha nova, abra o link abaixo:\n\n"
            . $link . "\n\n"
            . 'O link vale por ' . SenhaReset::VALIDADE_MIN . " minutos e só pode ser usado uma vez.\n"
            . "Se não foi você, é só ignorar este e-mail: sua senha atual continua valendo.\n";
    }
}
