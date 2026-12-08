<?php
declare(strict_types=1);

/**
 * Mural (Sprint 9): feed de recados, fotos, avisos e eventos.
 *  - todos os perfis leem e curtem (filtrado por Feed::visivel);
 *  - admin publica recado/aviso/evento; professor publica recado/foto nas suas turmas;
 *  - /mural/novas e /mural/mais alimentam o "ao vivo" e o "ver mais" (JSON com o HTML dos cartões).
 */
class FeedController extends Controller
{
    private const FILTROS = ['tudo', 'aviso', 'foto', 'evento'];

    public function index(): void
    {
        $user = Auth::requireLogin();
        $filtro = $this->filtro();
        $res = Feed::listar($user, $filtro);
        $ultimo = Feed::maiorId($user);
        Feed::marcarVisto($user, $ultimo);   // antes do view(): o selo do menu já sai zerado

        $this->view('mural/index', [
            'posts' => $res['itens'], 'temMais' => $res['tem_mais'], 'cursor' => $res['cursor'],
            'ultimo' => $ultimo, 'filtro' => $filtro,
        ]);
    }

    /** GET /mural/mais?antes=ID&filtro=… */
    public function mais(): void
    {
        $user = Auth::requireLogin();
        $res = Feed::listar($user, $this->filtro(), max(1, (int) ($_GET['antes'] ?? 0)));
        $this->json(['html' => $this->html($res['itens'], $user), 'tem_mais' => $res['tem_mais'], 'cursor' => $res['cursor']]);
    }

    /** GET /mural/novas?apos=ID[&ver=1] — publicações novas desde o que a tela já mostra. */
    public function novas(): void
    {
        $user = Auth::requireLogin();
        $novas = Feed::novas($user, max(0, (int) ($_GET['apos'] ?? 0)));
        $ultimo = $novas ? (int) end($novas)['id'] : (int) ($_GET['apos'] ?? 0);
        if ($novas && !empty($_GET['ver'])) {
            Feed::marcarVisto($user, $ultimo);
        }
        $this->json(['n' => count($novas), 'html' => $this->html($novas, $user), 'ultimo' => $ultimo]);
    }

    /** GET /mural/contagem — selo do menu (qualquer tela). */
    public function contagem(): void
    {
        $user = Auth::requireLogin();
        $this->json(['novas' => Feed::naoVistas($user)]);
    }

    public function agenda(): void
    {
        $user = Auth::requireLogin();
        $this->view('mural/agenda', ['eventos' => Feed::agenda($user)]);
    }

    public function show(int $id): void
    {
        $user = Auth::requireLogin();
        $post = Feed::buscar($user, $id) ?? $this->naoEncontrado();
        $this->view('mural/show', ['post' => $post]);
    }

    // ---------- publicar ----------

    public function create(): void
    {
        $user = Auth::requireRole('admin', 'professor');
        $this->formulario($user, ['tipo' => 'post', 'turma_id' => '', 'titulo' => '', 'texto' => '', 'evento_data' => '', 'evento_hora' => '', 'evento_cat' => 'reuniao', 'fixado' => 0], []);
    }

    public function store(): void
    {
        $user = Auth::requireRole('admin', 'professor');
        csrf_check();
        $admin = $user['tipo'] === 'admin';
        $turmas = array_map('intval', array_column(Feed::turmasParaPublicar($user), 'id'));

        $old = [
            'tipo' => input_str('tipo', 10), 'turma_id' => input_str('turma_id', 10), 'titulo' => input_str('titulo', 150),
            'texto' => input_str('texto', 2000), 'evento_data' => input_str('evento_data', 10), 'evento_hora' => input_str('evento_hora', 5),
            'evento_cat' => input_str('evento_cat', 20), 'fixado' => $admin ? input_bool('fixado') : 0,
        ];
        $erros = [];

        if (!in_array($old['tipo'], $admin ? ['post', 'aviso', 'evento'] : ['post'], true)) {
            $old['tipo'] = 'post';
        }
        if ($old['tipo'] === 'post') {
            $old['titulo'] = '';   // recado não tem título (só aviso e evento)
        }
        $turmaId = $old['turma_id'] === '' ? null : (int) $old['turma_id'];
        if ($turmaId === null && !$admin) {
            $erros['turma_id'] = 'Escolha a turma.';
        } elseif ($turmaId !== null && !in_array($turmaId, $turmas, true)) {
            $erros['turma_id'] = 'Turma inválida.';
        }
        if ($old['tipo'] !== 'post' && $old['titulo'] === '') {
            $erros['titulo'] = 'Dê um título.';
        }

        $eventoEm = $eventoCat = null;
        if ($old['tipo'] === 'evento') {
            $d = DateTime::createFromFormat('Y-m-d', $old['evento_data']);
            if (!$d || $d->format('Y-m-d') !== $old['evento_data']) {
                $erros['evento_data'] = 'Informe a data do evento.';
            } elseif ($old['evento_hora'] !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $old['evento_hora'])) {
                $erros['evento_hora'] = 'Hora inválida.';
            } else {
                $eventoEm = $old['evento_data'] . ' ' . ($old['evento_hora'] ?: '00:00') . ':00';
            }
            $eventoCat = isset(Feed::CATEGORIAS[$old['evento_cat']]) ? $old['evento_cat'] : 'institucional';
        }

        [$fotos, $erroFoto] = $erros ? [[], null] : $this->enviarFotos();
        if ($erroFoto) {
            $erros['fotos'] = $erroFoto;
        }
        if ($old['tipo'] === 'post' && $old['texto'] === '' && !$fotos && !$erros) {
            $erros['texto'] = 'Escreva algo ou escolha uma foto.';
        }
        if ($old['tipo'] === 'aviso' && $old['texto'] === '' && !$erros) {
            $erros['texto'] = 'Escreva a mensagem do aviso.';
        }
        if ($erros) {
            foreach ($fotos as $f) {
                Upload::apagar($f, 'feed');
            }
            $this->formulario($user, $old, $erros);
            return;
        }

        try {
            $id = Feed::criar([
                'tipo' => $old['tipo'], 'titulo' => $old['titulo'], 'texto' => $old['texto'], 'turma_id' => $turmaId,
                'autor_id' => (int) $user['id'], 'fixado' => $old['fixado'], 'evento_em' => $eventoEm, 'evento_cat' => $eventoCat,
            ], $fotos);
        } catch (Throwable $e) {
            foreach ($fotos as $f) {
                Upload::apagar($f, 'feed');
            }
            error_log('Feed::criar: ' . $e->getMessage());
            flash('Não foi possível publicar agora. Tente de novo.', 'erro');
            $this->formulario($user, $old, []);
            return;
        }

        if ($old['tipo'] === 'aviso') {
            Feed::notificar($id, $turmaId, '📢 ' . $old['titulo'], $old['texto']);
        } elseif ($old['tipo'] === 'evento') {
            Feed::notificar($id, $turmaId, '📅 ' . $old['titulo'], Feed::quando($eventoEm));
        }
        flash('Publicado no mural!');
        $this->redirect('mural');
    }

    // ---------- ações num post ----------

    /** POST /mural/{id}/curtir */
    public function curtir(int $id): void
    {
        $user = Auth::requireLogin();
        csrf_check();
        Feed::buscar($user, $id) ?? $this->naoEncontrado();
        [$curtiu, $total] = Feed::alternarCurtida($id, (int) $user['id']);
        $this->json(['curtiu' => $curtiu, 'total' => $total]);
    }

    /** POST /mural/{id}/fixar (admin) */
    public function fixar(int $id): void
    {
        $user = Auth::requireRole('admin');
        csrf_check();
        Feed::buscar($user, $id) ?? $this->naoEncontrado();
        Feed::alternarFixado($id);
        flash('Publicação atualizada.');
        $this->redirect('mural');
    }

    /** POST /mural/{id}/apagar (admin ou o próprio professor autor) */
    public function apagar(int $id): void
    {
        $user = Auth::requireRole('admin', 'professor');
        csrf_check();
        $post = Feed::buscar($user, $id) ?? $this->naoEncontrado();
        if (!Feed::podeApagar($user, $post)) {
            Controller::renderError(403);
        }
        Feed::apagar($id);
        flash('Publicação apagada.');
        $this->redirect('mural');
    }

    // ---------- internos ----------

    private function filtro(): string
    {
        $f = (string) ($_GET['filtro'] ?? 'tudo');
        return in_array($f, self::FILTROS, true) ? $f : 'tudo';
    }

    private function naoEncontrado(): never
    {
        Controller::renderError(404);
        exit;
    }

    private function formulario(array $user, array $old, array $erros): void
    {
        $this->view('mural/form', [
            'old' => $old, 'erros' => $erros, 'turmas' => Feed::turmasParaPublicar($user), 'categorias' => Feed::CATEGORIAS,
        ]);
    }

    /** Renderiza os cartões (mesmo partial da página) para as respostas JSON. */
    private function html(array $posts, array $user): string
    {
        ob_start();
        foreach ($posts as $p) {
            require BASE_PATH . '/app/views/mural/_post.php';
        }
        return (string) ob_get_clean();
    }

    /** Reorganiza $_FILES['fotos'] e grava cada imagem (limite de MAX_FOTOS). @return array{0: string[], 1: ?string} */
    private function enviarFotos(): array
    {
        $f = $_FILES['fotos'] ?? null;
        if (!$f || !is_array($f['name'])) {
            return [[], null];
        }
        $enviados = array_keys(array_filter($f['error'], fn ($e) => $e !== UPLOAD_ERR_NO_FILE));
        if (count($enviados) > Feed::MAX_FOTOS) {
            return [[], 'Envie no máximo ' . Feed::MAX_FOTOS . ' fotos por publicação.'];
        }
        $salvas = [];
        foreach ($enviados as $i) {
            $um = ['name' => $f['name'][$i], 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
            [$nome, $erro] = Upload::imagem($um, 'feed');
            if ($erro) {
                foreach ($salvas as $s) {
                    Upload::apagar($s, 'feed');
                }
                return [[], $erro];
            }
            if ($nome) {
                $salvas[] = $nome;
            }
        }
        return [$salvas, null];
    }
}
