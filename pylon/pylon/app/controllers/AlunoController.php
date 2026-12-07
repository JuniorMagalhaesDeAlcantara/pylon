<?php
declare(strict_types=1);

class AlunoController extends Controller
{
    public function index(): void
    {
        $user = Auth::requireLogin();
        $alunos = Aluno::listar(AccessControl::alunosPermitidos($user));
        $this->view('alunos/index', ['alunos' => $alunos]);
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
        $this->view('alunos/show', ['aluno' => $aluno]);
    }
}
