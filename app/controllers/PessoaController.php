<?php
declare(strict_types=1);

class PessoaController extends Controller
{
    public function index(): void
    {
        Auth::requireRole('admin');
        $q = trim((string) ($_GET['q'] ?? ''));
        $status = in_array($_GET['status'] ?? '', ['ativos', 'inativos', 'todos'], true) ? $_GET['status'] : 'ativos';
        $this->view('pessoas/index', ['pessoas' => Pessoa::listar($q, $status), 'q' => $q, 'status' => $status]);
    }

    public function show(int $id): void
    {
        Auth::requireRole('admin');
        $pessoa = Pessoa::buscar($id) ?? Controller::renderError(404);
        $this->view('pessoas/show', ['pessoa' => $pessoa, 'alunos' => Pessoa::alunos($id), 'temHistorico' => Pessoa::temHistorico($id)]);
    }

    public function create(): void
    {
        Auth::requireRole('admin');
        // ?aluno=ID : veio da tela do aluno, então já vincula ao salvar.
        $aluno = $this->alunoDoContexto((int) ($_GET['aluno'] ?? 0));
        $this->form(['id' => null, 'nome' => '', 'parentesco' => '', 'telefone' => '', 'documento' => '', 'usuario_id' => null], $aluno, [], []);
    }

    public function store(): void
    {
        Auth::requireRole('admin');
        csrf_check();
        $aluno = $this->alunoDoContexto((int) ($_POST['aluno_id'] ?? 0));
        [$d, $login, $erros] = $this->validar(null);
        if ($erros) {
            $this->form($d + ['id' => null], $aluno, $erros, $login);
            return;
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            if ($login) {
                $d['usuario_id'] = Usuario::criar($d['nome'], $login['email'], $login['senha'], 'responsavel', $d['telefone']);
            }
            $id = Pessoa::criar($d);
            if ($aluno) {
                Aluno::vincular((int) $aluno['id'], $id, ...Aluno::papel(input_str('papel', 20)));
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        $this->avisarCadastro('Pessoa cadastrada e QR Code gerado.', $d['nome'], $login);
        $this->redirect($aluno ? 'alunos/' . $aluno['id'] . '/editar#vinculos' : "pessoas/$id");
    }

    public function edit(int $id): void
    {
        Auth::requireRole('admin');
        $pessoa = Pessoa::buscar($id) ?? Controller::renderError(404);
        $this->form($pessoa, null, [], []);
    }

    public function update(int $id): void
    {
        Auth::requireRole('admin');
        csrf_check();
        Pessoa::buscar($id) ?? Controller::renderError(404);
        [$d, $login, $erros] = $this->validar($id);
        if ($erros) {
            $this->form($d + ['id' => $id], null, $erros, $login);
            return;
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            if ($login) {
                $d['usuario_id'] = Usuario::criar($d['nome'], $login['email'], $login['senha'], 'responsavel', $d['telefone']);
            }
            Pessoa::atualizar($id, $d);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        $this->avisarCadastro('Cadastro atualizado.', $d['nome'], $login);
        $this->redirect("pessoas/$id");
    }

    public function ativo(int $id): void
    {
        Auth::requireRole('admin');
        csrf_check();
        $pessoa = Pessoa::buscar($id) ?? Controller::renderError(404);
        Pessoa::setAtivo($id, !$pessoa['ativo']);
        flash($pessoa['ativo']
            ? 'Pessoa desativada. O QR e o login dela deixaram de valer; o histórico foi mantido.'
            : 'Pessoa reativada. O QR e o login voltaram a valer.');
        $this->redirect("pessoas/$id");
    }

    /** POST /pessoas/{id}/excluir — só para quem nunca trouxe/buscou criança. */
    public function excluir(int $id): void
    {
        Auth::requireRole('admin');
        csrf_check();
        $pessoa = Pessoa::buscar($id) ?? Controller::renderError(404);
        if (Pessoa::temHistorico($id)) {
            flash('Esta pessoa já trouxe ou buscou criança: o histórico da portaria precisa ser mantido. Use "Desativar pessoa".', 'erro');
            $this->redirect("pessoas/$id");
        }
        if (FinContrato::pessoaTemContrato($id)) {
            flash('Esta pessoa é responsável financeiro em um contrato e não pode ser excluída. Use "Desativar pessoa".', 'erro');
            $this->redirect("pessoas/$id");
        }
        $loginApagado = Pessoa::excluir($id);
        flash('Cadastro de ' . $pessoa['nome'] . ' excluído.'
            . ($pessoa['usuario_id'] && !$loginApagado ? ' O login tinha registros no sistema, então foi desativado em vez de apagado.' : ''));
        $this->redirect('pessoas');
    }

    public function regenerarQr(int $id): void
    {
        Auth::requireRole('admin');
        csrf_check();
        Pessoa::buscar($id) ?? Controller::renderError(404);
        Pessoa::regenerarQr($id);
        flash('QR Code novo gerado. O cartão antigo não vale mais: imprima o novo.');
        $this->redirect("pessoas/$id");
    }

    public function cartao(int $id): void
    {
        Auth::requireRole('admin');
        $pessoa = Pessoa::buscar($id) ?? Controller::renderError(404);
        $criancas = array_filter(Pessoa::alunos($id), fn ($a) => $a['ativo'] && $a['pode_buscar']);
        $this->view('pessoas/cartao', ['pessoa' => $pessoa, 'criancas' => $criancas], 'blank');
    }

    /** Tela do responsável no app: o próprio QR, para mostrar na portaria. */
    public function meuQr(): void
    {
        $user = Auth::requireRole('responsavel');
        $pessoa = Pessoa::doUsuario((int) $user['id']);
        $criancas = $pessoa ? array_filter(Pessoa::alunos((int) $pessoa['id']), fn ($a) => $a['ativo'] && $a['pode_buscar']) : [];
        $this->view('pessoas/meu_qr', ['pessoa' => $pessoa, 'criancas' => $criancas]);
    }

    // ---------- internos ----------

    /** Mensagem final; se um login foi criado, manda o e-mail de boas-vindas quando pedido. */
    private function avisarCadastro(string $msg, string $nome, array $login): void
    {
        if (!$login || !input_bool('enviar_email')) {
            flash($login ? "$msg Passe o e-mail e a senha provisória para a pessoa." : $msg);
            return;
        }
        $enviado = BoasVindas::enviar(['nome' => $nome, 'email' => $login['email'], 'tipo' => 'responsavel'], $login['senha']);
        flash($enviado
            ? "$msg E-mail de boas-vindas enviado para {$login['email']}."
            : "$msg O e-mail não foi enviado: passe o login e a senha provisória.", $enviado ? 'ok' : 'erro');
    }

    private function form(array $pessoa, ?array $aluno, array $erros, array $login): void
    {
        $this->view('pessoas/form', [
            'pessoa'   => $pessoa,
            'aluno'    => $aluno,
            'erros'    => $erros,
            'login'    => $login,
            'usuarios' => Usuario::responsaveisLivres($pessoa['id'] ?? null),
        ]);
    }

    private function alunoDoContexto(int $alunoId): ?array
    {
        return $alunoId > 0 ? Aluno::buscar($alunoId) : null;
    }

    /** @return array{0: array, 1: array, 2: string[]} dados, novo login (ou []), erros */
    private function validar(?int $id): array
    {
        $d = [
            'nome'       => input_str('nome', 120),
            'parentesco' => input_str('parentesco', 40) ?: null,
            'telefone'   => input_str('telefone', 20) ?: null,
            'documento'  => input_str('documento', 30) ?: null,
            'usuario_id' => null,
        ];
        $erros = [];
        if ($d['nome'] === '') {
            $erros['nome'] = 'Informe o nome.';
        }

        $login = [];
        $modo = input_str('modo_login', 10);   // nenhum | novo | existente
        $usuarioId = $modo === 'existente' ? (int) ($_POST['usuario_id'] ?? 0) : 0;
        $novoEmail = mb_strtolower(input_str('novo_email', 150));
        $novaSenha = (string) ($_POST['nova_senha'] ?? '');

        if ($modo === 'existente' && $usuarioId <= 0) {
            $erros['usuario_id'] = 'Escolha o login.';
        } elseif (!in_array($modo, ['nenhum', 'novo', 'existente'], true)) {
            $erros['modo_login'] = 'Escolha como fica o acesso ao app.';
        }

        if ($modo === 'novo') {
            // Criar um login novo junto com a pessoa.
            if (!filter_var($novoEmail, FILTER_VALIDATE_EMAIL)) {
                $erros['novo_email'] = 'E-mail inválido.';
            } elseif (Usuario::emailEmUso($novoEmail)) {
                $erros['novo_email'] = 'Esse e-mail já está em uso.';
            }
            if (mb_strlen($novaSenha) < 8 || strlen($novaSenha) > 72) {
                $erros['nova_senha'] = 'A senha precisa ter de 8 a 72 caracteres.';
            }
            $login = ['email' => $novoEmail, 'senha' => $novaSenha];
            $d['usuario_id'] = null;
        } elseif ($usuarioId > 0) {
            // Ligar a um login de responsável que já existe e está livre.
            $livres = array_column(Usuario::responsaveisLivres($id), 'id');
            if (!in_array($usuarioId, array_map('intval', $livres), true)) {
                $erros['usuario_id'] = 'Esse acesso não está disponível.';
            } else {
                $d['usuario_id'] = $usuarioId;
            }
        }

        // nunca repovoar campo de senha no formulário
        if ($erros && $login) {
            $login['senha'] = '';
        }
        return [$d, $login, $erros];
    }
}
