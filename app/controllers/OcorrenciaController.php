<?php
declare(strict_types=1);

/**
 * Ocorrências (Sprint 7).
 *  - admin e professor registram (professor só de alunos das turmas dele; aluno precisa estar na creche hoje)
 *  - responsável só LÊ as dos filhos
 * Toda consulta passa por AccessControl. Ocorrência não é editada nem apagada (histórico, guarda de 5 anos).
 * Ciente: UM por ocorrência, valendo qualquer um dos dois: o responsável confirma no sistema (parecer e
 * assinatura opcionais) OU assina a folha impressa e a equipe só marca isso. Não é editado nem apagado.
 */
class OcorrenciaController extends Controller
{
    private const PERIODOS = [7 => 'Últimos 7 dias', 30 => 'Últimos 30 dias', 90 => 'Últimos 90 dias', 365 => 'Último ano', 1826 => 'Últimos 5 anos'];
    private const POR_PAGINA = 50;

    public function index(): void
    {
        $user = Auth::requireLogin();
        $permitidos = AccessControl::alunosDoHistorico($user);

        $dias = (int) ($_GET['dias'] ?? 30);
        $dias = isset(self::PERIODOS[$dias]) ? $dias : 30;

        // Filtro por aluno: só vale se o aluno estiver na lista permitida.
        $alunoId = (int) ($_GET['aluno'] ?? 0);
        $filtroAluno = $alunoId > 0 && in_array($alunoId, $permitidos, true) ? $alunoId : 0;
        $turma = $filtroAluno ? 0 : (int) ($_GET['turma'] ?? 0);

        $semCiente = ($_GET['ciente'] ?? '') === 'pendente';
        $pagina = max(1, min(1000, (int) ($_GET['p'] ?? 1)));
        // pede 1 a mais só para saber se existe próxima página
        $itens = Ocorrencia::listar($filtroAluno ? [$filtroAluno] : $permitidos, $dias, $turma,
            self::POR_PAGINA + 1, ($pagina - 1) * self::POR_PAGINA, $semCiente);
        $temMais = count($itens) > self::POR_PAGINA;
        $itens = array_slice($itens, 0, self::POR_PAGINA);
        $turmas = [];
        if ($user['tipo'] !== 'responsavel') {
            foreach (Chamada::doDia(AccessControl::alunosPermitidos($user), date('Y-m-d'))['alunos'] as $a) {
                $turmas[(int) $a['turma_id']] = $a['turma'];
            }
        }
        $this->view('ocorrencias/index', [
            'itens'       => $itens,
            'dias'        => $dias,
            'periodos'    => self::PERIODOS,
            'semCiente'   => $semCiente,
            'pagina'      => $pagina,
            'temMais'     => $temMais,
            'turma'       => $turma,
            'turmas'      => $turmas,
            'filtroAluno' => $filtroAluno ? Aluno::buscar($filtroAluno) : null,
            'podeCriar'   => $user['tipo'] !== 'responsavel',
        ]);
    }

    public function create(): void
    {
        $user = Auth::requireRole('admin', 'professor');
        $alunoId = (int) ($_GET['aluno'] ?? 0);
        $this->form($user, ['aluno_id' => $alunoId, 'tipo' => '', 'temperatura' => '', 'observacao' => ''], []);
    }

    public function store(): void
    {
        $user = Auth::requireRole('admin', 'professor');
        // Envio maior que o post_max_size chega vazio (sem nem o token): avisa o motivo certo.
        if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            flash('As fotos ficaram grandes demais. Envie menos fotos ou fotos menores.', 'erro');
            $this->redirect('ocorrencias/novo');
        }
        csrf_check();

        $d = [
            'aluno_id'    => (int) ($_POST['aluno_id'] ?? 0),
            'tipo'        => input_str('tipo', 20),
            'temperatura' => input_str('temperatura', 8),
            'observacao'  => input_str('observacao', Ocorrencia::MAX_OBS),
        ];
        $erros = [];

        // O aluno vem do formulário: nunca confiar. Precisa ser dele e estar na creche hoje.
        $aluno = null;
        if (!AccessControl::podeVerAluno($user, $d['aluno_id'])) {
            $erros['aluno_id'] = 'Escolha o aluno.';
        } else {
            $aluno = Aluno::buscar($d['aluno_id']);
            if (Chamada::estadoEfetivo([$d['aluno_id']], date('Y-m-d'))[$d['aluno_id']]['estado'] === 'ausente') {
                $erros['aluno_id'] = 'Este aluno consta como ausente hoje. Confirme a presença na Chamada antes.';
            }
        }
        if (!isset(Ocorrencia::TIPOS[$d['tipo']])) {
            $erros['tipo'] = 'Escolha o tipo da ocorrência.';
        }
        $temp = null;
        try {
            $temp = Ocorrencia::lerTemperatura($d['temperatura']);
            if ($d['tipo'] === 'febre' && $temp === null) {
                $erros['temperatura'] = 'Informe a temperatura medida.';
            }
        } catch (InvalidArgumentException $e) {
            $erros['temperatura'] = $e->getMessage();
        }
        if (mb_strlen($d['observacao']) < 3) {
            $erros['observacao'] = 'Descreva o que aconteceu.';
        }
        $fotos = [];
        if (!$erros) {
            [$fotos, $erroFoto] = Upload::fotosOcorrencia($_FILES['fotos'] ?? null);
            if ($erroFoto !== null) {
                $erros['fotos'] = $erroFoto;
            }
        }
        if ($erros) {
            $this->form($user, $d, $erros);
            return;
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $id = Ocorrencia::criar($d['aluno_id'], $d['tipo'], $temp, $d['observacao'], (int) $user['id']);
            foreach ($fotos as $arquivo) {
                Ocorrencia::adicionarFoto($id, $arquivo);
            }
            // Cada ocorrência é um evento novo: avisa os responsáveis uma vez.
            Notificacao::criarParaResponsaveis(
                $d['aluno_id'],
                'ocorrencia',
                'Ocorrência: ' . Ocorrencia::TIPOS[$d['tipo']][0],
                Ocorrencia::mensagemAviso($d['tipo'], (string) $aluno['nome'], $temp),
                "ocorrencias/$id" // tocar no aviso abre a própria ocorrência
            );
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            array_map([Upload::class, 'apagarDeOcorrencia'], $fotos);
            throw $e;
        }
        flash('Ocorrência registrada e responsáveis avisados.');
        $this->redirect("ocorrencias/$id");
    }

    public function show(int $id): void
    {
        $user = Auth::requireLogin();
        $this->telaOcorrencia($user, $this->ocorrenciaDoUsuario($user, $id));
    }

    /** Folha A4: com o que já foi respondido no sistema e com espaço para assinar à caneta. */
    public function imprimir(int $id): void
    {
        $user = Auth::requireLogin();
        $oc = $this->ocorrenciaDoUsuario($user, $id);
        $this->view('ocorrencias/imprimir', [
            'oc'      => $oc,
            'fotos'   => Ocorrencia::fotos($id),
            'cientes' => Ocorrencia::cientes($id),
        ], 'print');
    }

    /** Ciente do responsável pelo sistema: o check é obrigatório; parecer e assinatura são opcionais. */
    public function ciente(int $id): void
    {
        $user = Auth::requireRole('responsavel');
        csrf_check();
        $oc = $this->ocorrenciaDoUsuario($user, $id);
        if (Ocorrencia::cientes($id)) {
            flash('Esta ocorrência já tem o ciente registrado.');
            $this->redirect("ocorrencias/$id");
        }

        $parecer = input_str('parecer', Ocorrencia::MAX_PARECER);
        $erros = [];
        if (!input_bool('ciente')) {
            $erros['ciente'] = 'Marque que você leu e está ciente.';
        }
        $assinatura = null;
        if (!$erros) {
            [$assinatura, $erro] = Upload::assinatura((string) ($_POST['assinatura'] ?? ''));
            if ($erro !== null) {
                $erros['assinatura'] = $erro;
            }
        }
        if ($erros) {
            $this->telaOcorrencia($user, $oc, $erros, ['parecer' => $parecer]);
            return;
        }
        try {
            $gravou = Ocorrencia::registrarCiente($id, [
                'origem' => 'sistema', 'usuario_id' => (int) $user['id'], 'nome' => (string) $user['nome'],
                'parecer' => $parecer !== '' ? $parecer : null, 'assinatura' => $assinatura,
                'registrado_por' => (int) $user['id'],
            ]);
        } catch (Throwable $e) {
            Upload::apagarDeOcorrencia($assinatura);
            throw $e;
        }
        if (!$gravou) {
            Upload::apagarDeOcorrencia($assinatura);
        }
        flash($gravou ? 'Ciente registrado. Obrigado!' : 'Esta ocorrência já tem o ciente registrado.');
        $this->redirect("ocorrencias/$id");
    }

    /** A equipe marca que o responsável assinou a folha impressa. A folha é o comprovante. */
    public function cientePapel(int $id): void
    {
        $user = Auth::requireRole('admin', 'professor');
        csrf_check();
        $oc = $this->ocorrenciaDoUsuario($user, $id);
        if (!input_bool('assinado')) {
            $this->telaOcorrencia($user, $oc, ['assinado' => 'Marque que a folha foi assinada.']);
            return;
        }
        $gravou = Ocorrencia::registrarCiente($id, [
            'origem' => 'papel', 'usuario_id' => null, 'nome' => 'Responsável',
            'parecer' => null, 'assinatura' => null, 'registrado_por' => (int) $user['id'],
        ]);
        flash($gravou ? 'Marcado como assinado na folha. Guarde a folha.' : 'Esta ocorrência já tem o ciente registrado.');
        $this->redirect("ocorrencias/$id");
    }

    public function foto(int $id, int $foto): void
    {
        $user = Auth::requireLogin();
        $this->ocorrenciaDoUsuario($user, $id);
        $this->enviarArquivo(array_column(Ocorrencia::fotos($id), 'arquivo', 'id')[$foto] ?? null);
    }

    public function assinatura(int $id, int $ciente): void
    {
        $user = Auth::requireLogin();
        $this->ocorrenciaDoUsuario($user, $id);
        $this->enviarArquivo(array_column(Ocorrencia::cientes($id), 'assinatura_arquivo', 'id')[$ciente] ?? null);
    }

    // ---------- internos ----------

    /** Inexistente e "de outro aluno" respondem igual: não revela que o registro existe. */
    private function ocorrenciaDoUsuario(array $user, int $id): array
    {
        $oc = Ocorrencia::buscar($id);
        if (!$oc || !in_array((int) $oc['aluno_id'], AccessControl::alunosDoHistorico($user), true)) {
            Controller::renderError(404);
        }
        return $oc;
    }

    private function telaOcorrencia(array $user, array $oc, array $erros = [], array $old = []): void
    {
        $cientes = Ocorrencia::cientes((int) $oc['id']);
        $this->view('ocorrencias/show', [
            'oc'         => $oc,
            'interno'    => $user['tipo'] !== 'responsavel',
            'fotos'      => Ocorrencia::fotos((int) $oc['id']),
            'cientes'    => $cientes,
            'pedirCiente' => $user['tipo'] === 'responsavel' && !$cientes,
            // perfil só existe para aluno ativo
            'temPerfil'  => AccessControl::podeVerAluno($user, (int) $oc['aluno_id']),
            'erros'      => $erros,
            'old'        => $old + ['parecer' => ''],
        ]);
    }

    private function enviarArquivo(?string $nome): void
    {
        $arquivo = $nome ? Upload::dirOcorrencias() . '/' . basename($nome) : '';
        if ($arquivo === '' || !is_file($arquivo)) {
            Controller::renderError(404);
        }
        $mime = match (strtolower(pathinfo($arquivo, PATHINFO_EXTENSION))) {
            'pdf'  => 'application/pdf',
            'png'  => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($arquivo));
        header('Content-Disposition: inline');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($arquivo);
        exit;
    }

    private function form(array $user, array $d, array $erros): void
    {
        $presentes = array_values(array_filter(
            Chamada::doDia(AccessControl::alunosPermitidos($user), date('Y-m-d'))['alunos'],
            fn ($a) => $a['estado'] !== 'ausente'
        ));
        $this->view('ocorrencias/form', ['d' => $d, 'erros' => $erros, 'presentes' => $presentes]);
    }
}
