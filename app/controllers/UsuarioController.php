<?php
declare(strict_types=1);

/**
 * Equipe e logins (somente admin). Cria administradores e professores; o login de responsável é criado
 * em "Famílias", para já nascer ligado à pessoa. Ninguém desativa o próprio acesso (sempre sobra um admin).
 */
class UsuarioController extends Controller
{
    public function index(): void
    {
        Auth::requireRole('admin');
        $inativos = ($_GET['status'] ?? '') === 'inativos';
        $tipo = (string) ($_GET['tipo'] ?? '');
        $this->view('usuarios/index', [
            'usuarios' => Usuario::listar($tipo, $inativos),
            'inativos' => $inativos,
            'tipo'     => $tipo,
        ]);
    }

    public function create(): void
    {
        Auth::requireRole('admin');
        $this->view('usuarios/form', [
            'u' => ['id' => null, 'nome' => '', 'email' => '', 'telefone' => '', 'tipo' => in_array($_GET['tipo'] ?? '', Usuario::TIPOS_EQUIPE, true) ? $_GET['tipo'] : '', 'enviar_email' => 1],
            'erros' => [],
        ]);
    }

    public function store(): void
    {
        Auth::requireRole('admin');
        csrf_check();
        [$d, $erros] = $this->validar(null);
        if ($erros) {
            $this->view('usuarios/form', ['u' => $d + ['id' => null, 'enviar_email' => input_bool('enviar_email')], 'erros' => $erros]);
            return;
        }
        Usuario::criar($d['nome'], $d['email'], $d['senha'], $d['tipo'], $d['telefone'] ?: null);
        if (input_bool('enviar_email')) {
            $enviado = BoasVindas::enviar($d, $d['senha']);
            flash($enviado
                ? 'Acesso criado e e-mail de boas-vindas enviado para ' . $d['email'] . '.'
                : 'Acesso criado, mas o e-mail não foi enviado. Passe o e-mail e a senha inicial para a pessoa.', $enviado ? 'ok' : 'erro');
        } else {
            flash('Acesso criado. Passe o e-mail e a senha inicial: no 1º login a pessoa cria a própria senha.');
        }
        $this->redirect('usuarios');
    }

    public function edit(int $id): void
    {
        Auth::requireRole('admin');
        $u = Usuario::buscar($id) ?? Controller::renderError(404);
        $this->view('usuarios/form', ['u' => $u, 'erros' => [], 'souEu' => $id === (int) Auth::user()['id']]);
    }

    public function update(int $id): void
    {
        Auth::requireRole('admin');
        csrf_check();
        $atual = Usuario::buscar($id) ?? Controller::renderError(404);
        [$d, $erros] = $this->validar($id);
        if ($erros) {
            $this->view('usuarios/form', ['u' => $d + ['id' => $id, 'tipo' => $atual['tipo'], 'ativo' => $atual['ativo']], 'erros' => $erros, 'souEu' => $id === (int) Auth::user()['id']]);
            return;
        }
        Usuario::atualizar($id, $d['nome'], $d['email'], $d['telefone'] ?: null, $d['senha']);
        flash($d['senha'] !== '' ? 'Acesso atualizado. No próximo login a pessoa vai criar uma senha nova.' : 'Acesso atualizado.');
        $this->redirect('usuarios');
    }

    public function ativo(int $id): void
    {
        Auth::requireRole('admin');
        csrf_check();
        $u = Usuario::buscar($id) ?? Controller::renderError(404);
        if ($id === (int) Auth::user()['id']) {
            flash('Você não pode desativar o seu próprio acesso.', 'erro');
            $this->redirect("usuarios/$id/editar");
        }
        Usuario::setAtivo($id, !$u['ativo']);
        flash($u['ativo'] ? 'Acesso desativado: a pessoa não consegue mais entrar.' : 'Acesso reativado.');
        $this->redirect('usuarios');
    }

    /** @return array{0: array, 1: string[]} */
    private function validar(?int $id): array
    {
        $d = [
            'nome'     => input_str('nome', 120),
            'email'    => mb_strtolower(input_str('email', 150)),
            'telefone' => input_str('telefone', 20),
            'tipo'     => $id ? '' : input_str('tipo', 20),
            'senha'    => (string) ($_POST['senha'] ?? ''),
        ];
        $erros = [];
        if ($d['nome'] === '') {
            $erros['nome'] = 'Informe o nome.';
        }
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            $erros['email'] = 'E-mail inválido.';
        } elseif (Usuario::emailEmUso($d['email'], $id)) {
            $erros['email'] = 'Esse e-mail já está em uso.';
        }
        if ($id === null && !in_array($d['tipo'], Usuario::TIPOS_EQUIPE, true)) {
            $erros['tipo'] = 'Escolha o perfil.';
        }
        if ($id === null && mb_strlen($d['senha']) < 8) {
            $erros['senha'] = 'A senha precisa ter pelo menos 8 caracteres.';
        } elseif ($id !== null && $d['senha'] !== '' && mb_strlen($d['senha']) < 8) {
            $erros['senha'] = 'A nova senha precisa ter pelo menos 8 caracteres.';
        }
        // A senha nunca volta para o formulário.
        $sticky = $d;
        $sticky['senha'] = '';
        return [$erros ? $sticky : $d, $erros];
    }
}
