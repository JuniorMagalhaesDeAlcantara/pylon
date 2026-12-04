<?php
declare(strict_types=1);

class TurmaController extends Controller
{
    public function index(): void
    {
        Auth::requireRole('admin');
        $inativas = ($_GET['status'] ?? '') === 'inativas';
        $this->view('turmas/index', ['turmas' => Turma::listar($inativas), 'inativas' => $inativas]);
    }

    public function create(): void
    {
        Auth::requireRole('admin');
        $this->form(['id' => null, 'nome' => '', 'turno' => 'integral'], [], []);
    }

    public function store(): void
    {
        Auth::requireRole('admin');
        csrf_check();
        [$dados, $profs, $erros] = $this->validar(null);
        if ($erros) {
            $this->form($dados + ['id' => null], $profs, $erros);
            return;
        }
        Turma::salvar(null, $dados['nome'], $dados['turno'], $profs);
        flash('Turma cadastrada.');
        $this->redirect('turmas');
    }

    public function edit(int $id): void
    {
        Auth::requireRole('admin');
        $turma = Turma::buscar($id) ?? Controller::renderError(404);
        $this->form($turma, Turma::professoresIds($id), []);
    }

    public function update(int $id): void
    {
        Auth::requireRole('admin');
        csrf_check();
        $turma = Turma::buscar($id) ?? Controller::renderError(404);
        [$dados, $profs, $erros] = $this->validar($id);
        if ($erros) {
            $this->form($dados + ['id' => $id, 'ativo' => $turma['ativo']], $profs, $erros);
            return;
        }
        Turma::salvar($id, $dados['nome'], $dados['turno'], $profs);
        flash('Turma atualizada.');
        $this->redirect('turmas');
    }

    public function ativo(int $id): void
    {
        Auth::requireRole('admin');
        csrf_check();
        $turma = Turma::buscar($id) ?? Controller::renderError(404);

        if ($turma['ativo']) {
            $n = Turma::totalAlunosAtivos($id);
            if ($n > 0) {
                flash("Não dá para desativar: a turma ainda tem $n aluno(s) ativo(s). Mude-os de turma antes.", 'erro');
                $this->redirect("turmas/$id/editar");
            }
            Turma::setAtivo($id, false);
            flash('Turma desativada.');
        } else {
            Turma::setAtivo($id, true);
            flash('Turma reativada.');
        }
        $this->redirect('turmas');
    }

    // ---------- internos ----------

    private function form(array $turma, array $profsSelecionados, array $erros): void
    {
        $this->view('turmas/form', [
            'turma'       => $turma,
            'professores' => Usuario::professores($profsSelecionados),
            'selecionados' => $profsSelecionados,
            'erros'       => $erros,
        ]);
    }

    /** @return array{0: array, 1: int[], 2: string[]} */
    private function validar(?int $id): array
    {
        $nome  = input_str('nome', 60);
        $turno = input_str('turno', 20);
        $erros = [];

        if ($nome === '') {
            $erros['nome'] = 'Informe o nome da turma.';
        } elseif (Turma::nomeEmUso($nome, $id)) {
            $erros['nome'] = 'Já existe uma turma ativa com esse nome.';
        }
        if (!isset(Turma::TURNOS[$turno])) {
            $erros['turno'] = 'Escolha o turno.';
        }

        // Só aceita IDs que são professores ativos de verdade (o POST pode ser forjado).
        $enviados = array_map('intval', (array) ($_POST['professores'] ?? []));
        $validos  = Usuario::professoresAtivosIds();
        $atuais   = $id ? Turma::professoresIds($id) : [];   // mantém quem já estava, mesmo desativado
        $profs    = array_values(array_unique(array_filter(
            $enviados,
            fn ($uid) => in_array($uid, $validos, true) || in_array($uid, $atuais, true)
        )));

        return [['nome' => $nome, 'turno' => $turno], $profs, $erros];
    }
}
