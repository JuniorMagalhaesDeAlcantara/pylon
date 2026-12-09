<?php
declare(strict_types=1);

class AlunoController extends Controller
{
    public function index(): void
    {
        $user = Auth::requireLogin();

        if ($user['tipo'] === 'admin') {
            // Admin enxerga também os inativos e pode filtrar.
            $q = trim((string) ($_GET['q'] ?? ''));
            $turma = (int) ($_GET['turma'] ?? 0);
            $status = in_array($_GET['status'] ?? '', ['ativos', 'inativos', 'todos'], true) ? $_GET['status'] : 'ativos';
            $this->view('alunos/index', [
                'alunos' => Aluno::listarAdmin($q, $turma, $status),
                'filtros' => ['q' => $q, 'turma' => $turma, 'status' => $status],
                'turmas' => Turma::ativas(),
            ]);
            return;
        }

        $alunos = Aluno::listar(AccessControl::alunosPermitidos($user));
        $this->view('alunos/index', ['alunos' => $alunos, 'filtros' => null, 'turmas' => []]);
    }

    public function show(int $id): void
    {
        $user = Auth::requireLogin();

        // Nunca confiar no ID da URL: checa contra a lista permitida.
        if (!AccessControl::podeVerAluno($user, $id)) {
            Controller::renderError(403);
        }
        $aluno = Aluno::buscar($id);
        if (!$aluno) {
            Controller::renderError(404);
        }
        $vinculos = $user['tipo'] === 'admin' ? Aluno::vinculos($id) : [];
        // ?data=AAAA-MM-DD consulta um dia anterior (presença + rotina); sem data, hoje.
        $dia = Movimentacao::diaValido($_GET['data'] ?? null);
        $this->view('alunos/show', [
            'aluno'      => $aluno,
            'vinculos'   => $vinculos,
            'dia'        => $dia,
            'ehHoje'     => $dia === date('Y-m-d'),
            'estado'     => Chamada::estadoEfetivo([$id], $dia)[$id],
            'movs'       => Movimentacao::doDia($id, $dia),
            'rotina'     => Rotina::doDia($id, $dia),
            'atividades' => Rotina::atividades(),
            // Sprint 7: saúde (responsável vê só os dos filhos, pois já passou por podeVerAluno)
            'interno'      => $user['tipo'] !== 'responsavel',
            'ocorrencias'  => Ocorrencia::doDia($id, $dia),
            'medicamentos' => Medicamento::doAluno($id, true),
            'doses'        => Medicamento::doDia($id, $dia),
            // Ficha de saúde (alerta no topo) e aviso de falta da família no dia consultado
            'ficha'        => FichaSaude::buscar($id),
            'alertaSaude'  => FichaSaude::alertaDe($id),
            'falta'        => AvisoFalta::doDia([$id], $dia)[$id] ?? null,
        ]);
    }

    // ---------- Cadastro (somente admin) ----------

    public function create(): void
    {
        Auth::requireRole('admin');
        $this->form(['id' => null, 'nome' => '', 'data_nascimento' => '', 'turma_id' => (int) ($_GET['turma'] ?? 0), 'foto' => null, 'observacoes' => ''], []);
    }

    public function store(): void
    {
        Auth::requireRole('admin');
        csrf_check();
        [$d, $erros] = $this->validar(null, null);
        if ($erros) {
            $this->form($d + ['id' => null, 'foto' => null], $erros);
            return;
        }
        $id = Aluno::criar($d);
        flash('Aluno cadastrado. Falta o passo 2: quem cuida e quem busca.');
        $this->redirect("alunos/$id/editar#vinculos");
    }

    public function edit(int $id): void
    {
        Auth::requireRole('admin');
        $aluno = Aluno::buscar($id) ?? Controller::renderError(404);
        $this->form($aluno, []);
    }

    public function update(int $id): void
    {
        Auth::requireRole('admin');
        csrf_check();
        $atual = Aluno::buscar($id) ?? Controller::renderError(404);
        [$d, $erros] = $this->validar($id, $atual);
        if ($erros) {
            $this->form($d + ['id' => $id, 'foto' => $atual['foto'], 'ativo' => $atual['ativo']], $erros);
            return;
        }
        Aluno::atualizar($id, $d);
        if ($d['foto'] !== $atual['foto']) {
            Upload::apagar($atual['foto'], 'alunos');
        }
        flash('Dados do aluno atualizados.');
        $this->redirect("alunos/$id/editar");
    }

    public function ativo(int $id): void
    {
        Auth::requireRole('admin');
        csrf_check();
        $aluno = Aluno::buscar($id) ?? Controller::renderError(404);

        if ($aluno['ativo']) {
            Aluno::setAtivo($id, false);
            flash('Aluno desativado. O histórico foi mantido.');
        } else {
            $turma = Turma::buscar((int) $aluno['turma_id']);
            if (!$turma || !$turma['ativo']) {
                flash('A turma deste aluno está desativada. Escolha outra turma antes de reativar.', 'erro');
                $this->redirect("alunos/$id/editar");
            }
            Aluno::setAtivo($id, true);
            flash('Aluno reativado.');
        }
        $this->redirect("alunos/$id/editar");
    }

    // ---------- Vínculos aluno <-> pessoa ----------

    public function vincular(int $id): void
    {
        Auth::requireRole('admin');
        csrf_check();
        Aluno::buscar($id) ?? Controller::renderError(404);

        $pessoaId = (int) ($_POST['pessoa_id'] ?? 0);
        $pessoa = $pessoaId ? Pessoa::buscar($pessoaId) : null;
        if (!$pessoa || !$pessoa['ativo']) {
            flash('Escolha uma pessoa ativa para vincular.', 'erro');
            $this->redirect("alunos/$id/editar#vinculos");
        }
        try {
            Aluno::vincular($id, $pessoaId, ...Aluno::papel(input_str('papel', 20)));
            flash('Vínculo criado.');
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            flash('Essa pessoa já está vinculada a este aluno.', 'erro');
        }
        $this->redirect("alunos/$id/editar#vinculos");
    }

    public function atualizarVinculo(int $id, int $vinculo): void
    {
        Auth::requireRole('admin');
        csrf_check();
        $ok = Aluno::atualizarVinculo($id, $vinculo, ...Aluno::papel(input_str('papel', 20)));
        flash($ok ? 'Vínculo atualizado.' : 'Vínculo não encontrado.', $ok ? 'ok' : 'erro');
        $this->redirect("alunos/$id/editar#vinculos");
    }

    public function removerVinculo(int $id, int $vinculo): void
    {
        Auth::requireRole('admin');
        csrf_check();
        Aluno::removerVinculo($id, $vinculo);
        flash('Vínculo removido.');
        $this->redirect("alunos/$id/editar#vinculos");
    }

    // ---------- internos ----------

    private function form(array $aluno, array $erros): void
    {
        $id = !empty($aluno['id']) ? (int) $aluno['id'] : null;
        $this->view('alunos/form', [
            'aluno'    => $aluno,
            'erros'    => $erros,
            'turmas'   => Turma::ativas((int) ($aluno['turma_id'] ?? 0)),
            'vinculos' => $id ? Aluno::vinculos($id) : [],
            'pessoasDisponiveis' => $id ? Pessoa::disponiveisParaAluno($id) : [],
        ]);
    }

    /** @return array{0: array, 1: string[]} */
    private function validar(?int $id, ?array $atual): array
    {
        $d = [
            'nome'            => input_str('nome', 120),
            'data_nascimento' => input_str('data_nascimento', 10),
            'turma_id'        => (int) ($_POST['turma_id'] ?? 0),
            'observacoes'     => input_str('observacoes', 2000) ?: null,
            'foto'            => $atual['foto'] ?? null,
        ];
        $erros = [];

        if ($d['nome'] === '') {
            $erros['nome'] = 'Informe o nome do aluno.';
        }

        $dt = DateTime::createFromFormat('!Y-m-d', $d['data_nascimento']);
        if (!$dt || $dt->format('Y-m-d') !== $d['data_nascimento']) {
            $erros['data_nascimento'] = 'Data de nascimento inválida.';
        } elseif ($dt > new DateTime('today')) {
            $erros['data_nascimento'] = 'A data de nascimento não pode ser no futuro.';
        }

        $turma = $d['turma_id'] ? Turma::buscar($d['turma_id']) : null;
        $mesmaTurma = $atual && (int) $atual['turma_id'] === $d['turma_id'];
        if (!$turma || (!$turma['ativo'] && !$mesmaTurma)) {
            $erros['turma_id'] = 'Escolha uma turma ativa.';
        }

        // Foto: troca ou remoção. A nova só é gravada se o resto estiver válido.
        [$novaFoto, $erroFoto] = Upload::imagem($_FILES['foto'] ?? null, 'alunos');
        if ($erroFoto) {
            $erros['foto'] = $erroFoto;
        } elseif ($novaFoto) {
            if ($erros) {
                Upload::apagar($novaFoto, 'alunos');
            } else {
                $d['foto'] = $novaFoto;
            }
        } elseif (input_bool('remover_foto') && !$erros) {
            $d['foto'] = null;
        }

        return [$d, $erros];
    }
}
