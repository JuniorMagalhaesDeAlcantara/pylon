<?php
declare(strict_types=1);

class DashboardController extends Controller
{
    public function index(): void
    {
        $user = Auth::requireLogin();
        $cham = Chamada::doDia(AccessControl::alunosPermitidos($user), date('Y-m-d'));
        $this->view('dashboard/index', ['resumo' => $cham['resumo'], 'alunos' => $cham['alunos']]);
    }

    /** Atalho dos cadastros (a barra de baixo do admin ficou com 5 itens). */
    public function cadastros(): void
    {
        Auth::requireRole('admin');
        $this->view('dashboard/cadastros');
    }
}
