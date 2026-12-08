<?php
declare(strict_types=1);

/**
 * Central de notificações do responsável (Sprint 8).
 *  - lista com filtros (filho, tipo, só não lidas) e "ver mais";
 *  - tocar num aviso o marca como lido e abre o item (POST: leitura muda estado);
 *  - marcar todas como lidas; preferências (silenciar entrada/saída/alimentação/sono).
 * Tudo filtrado por AccessControl: o filho que vem da URL nunca é confiado sozinho.
 */
class NotificacaoController extends Controller
{
    public function index(): void
    {
        $user = Auth::requireRole('responsavel');
        $uid = (int) $user['id'];
        $permitidos = AccessControl::alunosPermitidos($user);
        Notificacao::limparAntigas($uid);

        $aluno = (int) ($_GET['aluno'] ?? 0);
        if (!in_array($aluno, $permitidos, true)) {
            $aluno = 0;
        }
        $tipo = (string) ($_GET['tipo'] ?? '');
        if (!isset(Notificacao::TIPOS[$tipo])) {
            $tipo = '';
        }
        $soNovas = ($_GET['ver'] ?? '') === 'novas';
        $pagina = max(1, min(50, (int) ($_GET['p'] ?? 1)));

        $res = Notificacao::listar($uid, $permitidos, ['aluno' => $aluno, 'tipo' => $tipo, 'so_novas' => $soNovas], $pagina);

        $this->view('notificacoes/index', [
            'itens'    => $res['itens'],
            'temMais'  => $res['tem_mais'],
            'filhos'   => Aluno::listar($permitidos),
            'filtros'  => ['aluno' => $aluno, 'tipo' => $tipo, 'ver' => $soNovas ? 'novas' : '', 'p' => $pagina],
            'tipos'    => Notificacao::TIPOS,
            'silenciadas' => Notificacao::silenciadas($uid),
        ]);
    }

    /** POST /notificacoes/{id}/abrir — marca como lida e vai para o item. */
    public function abrir(int $id): void
    {
        $user = Auth::requireRole('responsavel');
        csrf_check();
        $destino = Notificacao::abrir((int) $user['id'], $id, AccessControl::alunosPermitidos($user));
        $this->redirect($destino ?? 'notificacoes');
    }

    /** POST /notificacoes/lidas */
    public function marcarTodas(): void
    {
        $user = Auth::requireRole('responsavel');
        csrf_check();
        Notificacao::marcarLidas((int) $user['id']);
        flash('Tudo marcado como lido.');
        $this->redirect('notificacoes');
    }

    /** GET /notificacoes/preferencias */
    public function preferencias(): void
    {
        $user = Auth::requireRole('responsavel');
        $this->view('notificacoes/preferencias', ['silenciadas' => Notificacao::silenciadas((int) $user['id'])]);
    }

    /** POST /notificacoes/preferencias — marcado = recebe; desmarcado = silencia (só os silenciáveis). */
    public function salvarPreferencias(): void
    {
        $user = Auth::requireRole('responsavel');
        csrf_check();
        $recebe = array_filter((array) ($_POST['receber'] ?? []), 'is_string');
        $silenciar = array_values(array_diff(Notificacao::SILENCIAVEIS, $recebe));
        Notificacao::definirSilenciadas((int) $user['id'], $silenciar);
        flash('Preferências salvas.');
        $this->redirect('notificacoes/preferencias');
    }

    /** Usado pelo selo do sino (atualiza sozinho a cada ~45 s). */
    public function contagem(): void
    {
        $user = Auth::requireRole('responsavel');
        $this->json(['nao_lidas' => Notificacao::naoLidas((int) $user['id'], AccessControl::alunosPermitidos($user))]);
    }
}
