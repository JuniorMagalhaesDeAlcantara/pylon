<?php
declare(strict_types=1);

class NotificacaoController extends Controller
{
    public function index(): void
    {
        $user = Auth::requireRole('responsavel');
        $itens = Notificacao::listar((int) $user['id'], AccessControl::alunosPermitidos($user));
        Notificacao::marcarLidas((int) $user['id']); // abrir a tela = ler (os itens já vêm marcados como novos)
        $this->view('notificacoes/index', ['itens' => $itens, 'naoLidas' => 0]);
    }

    /** Usado pelo selo do sino (atualiza sozinho a cada ~45 s). */
    public function contagem(): void
    {
        $user = Auth::requireRole('responsavel');
        $this->json(['nao_lidas' => Notificacao::naoLidas((int) $user['id'], AccessControl::alunosPermitidos($user))]);
    }
}
