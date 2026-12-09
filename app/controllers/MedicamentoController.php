<?php
declare(strict_types=1);

/**
 * Medicamentos (Sprint 7) — admin e professor (professor só nos alunos das turmas dele, via AccessControl).
 *
 *  GET  /medicamentos                    o que dar hoje (pendentes primeiro)
 *  GET  /medicamentos/aluno/{id}         remédios do aluno + histórico; cadastrar, editar, encerrar
 *  POST /medicamentos/{id}/administrar   registra "administrado" ou "não administrado (motivo)"
 * O responsável vê os remédios e o histórico no perfil do filho (somente leitura) e é avisado a cada dose.
 *
<<<<<<< HEAD
 * Receita médica: opcional (foto ou PDF). Fica em storage/receitas/ (fora de public/)
=======
 * Receita médica: obrigatória no cadastro (foto ou PDF). Fica em storage/receitas/ (fora de public/)
>>>>>>> d028e9cda7d8aad2384726761bc37767e3920793
 * e só abre por GET /medicamentos/{id}/receita, para quem pode ver o aluno.
 */
class MedicamentoController extends Controller
{
    public function index(): void
    {
        $user = Auth::requireRole('admin', 'professor');
        $hoje = date('Y-m-d');
        $alunos = [];
        foreach (Chamada::doDia(AccessControl::alunosPermitidos($user), $hoje)['alunos'] as $a) {
            $alunos[(int) $a['id']] = $a;
        }

        $turmas = [];
        foreach ($alunos as $a) {
            $turmas[(int) $a['turma_id']] = $a['turma'];
        }
        $turma = (int) ($_GET['turma'] ?? 0);
        $turma = isset($turmas[$turma]) ? $turma : 0;

        $pendentes = $feitos = [];
        $ocultos = 0;
        foreach (Medicamento::hoje(array_keys($alunos), $hoje) as $m) {
            $a = $alunos[(int) $m['aluno_id']];
            if ($turma > 0 && (int) $a['turma_id'] !== $turma) {
                continue;
            }
            if ($a['estado'] === 'ausente') {
                $ocultos++;                       // aluno que não veio hoje não tem o que administrar
                continue;
            }
            $m['aluno'] = $a;
            if ($m['status'] === 'pendente') {
                $pendentes[] = $m;
            } else {
                $feitos[] = $m;
            }
        }
        // atrasados primeiro, depois por horário (sem horário = "se necessário", por último)
        usort($pendentes, fn ($x, $y) => [!$x['atrasado'], $x['horario'] ?? '99:99'] <=> [!$y['atrasado'], $y['horario'] ?? '99:99']);

        $this->view('medicamentos/index', [
            'pendentes' => $pendentes,
            'feitos'    => $feitos,
            'ocultos'   => $ocultos,
            'turma'     => $turma,
            'turmas'    => $turmas,
            'hoje'      => $hoje,
        ]);
    }

    public function aluno(int $id): void
    {
        $user = Auth::requireRole('admin', 'professor');
        $aluno = $this->alunoDoUsuario($user, $id);
        $this->view('medicamentos/aluno', [
            'aluno'     => $aluno,
            'meds'      => Medicamento::doAluno($id, false),
            'historico' => Medicamento::historico($id),
            'estado'    => Chamada::estadoEfetivo([$id], date('Y-m-d'))[$id],
        ]);
    }

    public function create(int $id): void
    {
        $user = Auth::requireRole('admin', 'professor');
        $aluno = $this->alunoDoUsuario($user, $id);
        $this->view('medicamentos/form', [
            'aluno' => $aluno, 'med' => ['id' => null, 'nome' => '', 'dosagem' => '', 'horario' => '', 'observacoes' => ''], 'erros' => [],
        ]);
    }

    public function store(int $id): void
    {
        $user = Auth::requireRole('admin', 'professor');
        csrf_check();
        $aluno = $this->alunoDoUsuario($user, $id);
        [$d, $erros] = $this->validar();
        $receita = null;
        if (!$erros) {
            [$receita, $erroReceita] = Upload::receita($_FILES['receita'] ?? null);
<<<<<<< HEAD
            if ($erroReceita !== null) {
                $erros['receita'] = $erroReceita;
=======
            if ($erroReceita !== null || $receita === null) {
                $erros['receita'] = $erroReceita ?? 'Anexe a receita médica (foto ou PDF).';
>>>>>>> d028e9cda7d8aad2384726761bc37767e3920793
            }
        }
        if ($erros) {
            $this->view('medicamentos/form', ['aluno' => $aluno, 'med' => $d + ['id' => null], 'erros' => $erros]);
            return;
        }
        try {
            $medId = Medicamento::salvar(null, $id, $d['nome'], $d['dosagem'] ?: null, $d['horario'] ?: null, $d['observacoes'] ?: null);
<<<<<<< HEAD
            if ($receita !== null) {
                Medicamento::definirReceita($medId, $receita['arquivo'], $receita['nome'], (int) $user['id']);
            }
        } catch (Throwable $e) {
            Upload::apagarReceita($receita['arquivo'] ?? null);   // não deixa arquivo órfão
            throw $e;
        }
        flash($receita !== null ? 'Medicamento cadastrado com a receita.' : 'Medicamento cadastrado.');
=======
            Medicamento::definirReceita($medId, $receita['arquivo'], $receita['nome'], (int) $user['id']);
        } catch (Throwable $e) {
            Upload::apagarReceita($receita['arquivo']);   // não deixa arquivo órfão
            throw $e;
        }
        flash('Medicamento cadastrado com a receita.');
>>>>>>> d028e9cda7d8aad2384726761bc37767e3920793
        $this->redirect("medicamentos/aluno/$id");
    }

    public function edit(int $id): void
    {
        $user = Auth::requireRole('admin', 'professor');
        $med = $this->medDoUsuario($user, $id);
        $this->view('medicamentos/form', ['aluno' => $this->alunoDoUsuario($user, (int) $med['aluno_id']), 'med' => $med, 'erros' => []]);
    }

    public function update(int $id): void
    {
        $user = Auth::requireRole('admin', 'professor');
        csrf_check();
        $med = $this->medDoUsuario($user, $id);
        [$d, $erros] = $this->validar();
        $receita = null;
        if (!$erros) {
            // Na edição a receita é opcional: só troca se vier arquivo novo.
            [$receita, $erroReceita] = Upload::receita($_FILES['receita'] ?? null);
            if ($erroReceita !== null) {
                $erros['receita'] = $erroReceita;
            }
        }
        if ($erros) {
            $this->view('medicamentos/form', [
                'aluno' => $this->alunoDoUsuario($user, (int) $med['aluno_id']),
                'med'   => $d + ['id' => $id, 'receita_arquivo' => $med['receita_arquivo'], 'receita_nome' => $med['receita_nome'],
                                 'receita_em' => $med['receita_em'], 'receita_por_nome' => $med['receita_por_nome']],
                'erros' => $erros,
            ]);
            return;
        }
        Medicamento::salvar($id, (int) $med['aluno_id'], $d['nome'], $d['dosagem'] ?: null, $d['horario'] ?: null, $d['observacoes'] ?: null);
        if ($receita !== null) {
            Upload::apagarReceita(Medicamento::definirReceita($id, $receita['arquivo'], $receita['nome'], (int) $user['id']));
        }
        flash($receita !== null ? 'Medicamento e receita atualizados.' : 'Medicamento atualizado.');
        $this->redirect('medicamentos/aluno/' . (int) $med['aluno_id']);
    }

    /** Encerra (ou reativa) o tratamento. O histórico de doses fica. */
    public function ativo(int $id): void
    {
        $user = Auth::requireRole('admin', 'professor');
        csrf_check();
        $med = $this->medDoUsuario($user, $id);
        $ativar = input_bool('ativo') === 1;
        Medicamento::setAtivo($id, $ativar);
        flash($ativar ? 'Medicamento reativado.' : 'Tratamento encerrado. O histórico continua guardado.');
        $this->redirect('medicamentos/aluno/' . (int) $med['aluno_id']);
    }

    public function administrarForm(int $id): void
    {
        $user = Auth::requireRole('admin', 'professor');
        $med = $this->medDoUsuario($user, $id);
        $this->view('medicamentos/administrar', [
            'med'    => $med,
            'estado' => Chamada::estadoEfetivo([(int) $med['aluno_id']], date('Y-m-d'))[(int) $med['aluno_id']],
            'voltar' => $this->voltar($_GET['voltar'] ?? ''),
            'erros'  => [], 'old' => ['resultado' => '', 'observacao' => ''],
        ]);
    }

    public function administrar(int $id): void
    {
        $user = Auth::requireRole('admin', 'professor');
        csrf_check();
        $med = $this->medDoUsuario($user, $id);
        $alunoId = (int) $med['aluno_id'];
        $voltar = $this->voltar($_POST['voltar'] ?? '');
        $destino = $voltar === 'aluno' ? "medicamentos/aluno/$alunoId" : 'medicamentos';

        $resultado = (string) ($_POST['resultado'] ?? '');
        $obs = input_str('observacao', 255);
        $estado = Chamada::estadoEfetivo([$alunoId], date('Y-m-d'))[$alunoId];

        $erro = match (true) {
            !$med['ativo']                       => 'Este tratamento está encerrado.',
            $estado['estado'] === 'ausente'      => 'O aluno consta como ausente hoje. Confirme a presença na Chamada antes.',
            !in_array($resultado, ['sim', 'nao'], true) => 'Escolha se o remédio foi ou não administrado.',
            $resultado === 'nao' && mb_strlen($obs) < 3 => 'Explique por que não foi administrado.',
            default                              => null,
        };
        if ($erro !== null) {
            flash($erro, 'erro');
            $this->redirect($destino);
        }

        $deu = $resultado === 'sim';
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $gravou = Medicamento::administrar($id, (int) $user['id'], $deu, $obs !== '' ? $obs : null);
            if ($gravou) {
                Notificacao::criarParaResponsaveis(
                    $alunoId,
                    'medicamento',
                    $deu ? 'Medicamento administrado' : 'Medicamento não administrado',
                    Medicamento::mensagemAviso((string) $med['aluno'], $med, $deu, $obs !== '' ? $obs : null)
                );
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        flash($gravou
            ? ($deu ? $med['nome'] . ' registrado como administrado às ' . date('H:i') . '.' : 'Registrado: ' . $med['nome'] . ' não foi administrado.')
            : 'Esse registro já foi feito há poucos minutos.', $gravou ? 'ok' : 'erro');
        $this->redirect($destino);
    }

    /** Abre a receita no navegador (imagem ou PDF). Admin, professor da turma e responsável do aluno. */
    public function receita(int $id): void
    {
        $user = Auth::requireLogin();
        $med = $this->medDoUsuario($user, $id);
        $arquivo = $med['receita_arquivo'] ? Upload::dirReceitas() . '/' . basename($med['receita_arquivo']) : '';
        if ($arquivo === '' || !is_file($arquivo)) {
            Controller::renderError(404);
        }
        $mime = match (strtolower(pathinfo($arquivo, PATHINFO_EXTENSION))) {
            'pdf'  => 'application/pdf',
            'png'  => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };
        $nome = $med['receita_nome'] ?: basename($arquivo);
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($arquivo));
        header("Content-Disposition: inline; filename*=UTF-8''" . rawurlencode($nome));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($arquivo);
        exit;
    }

    // ---------- internos ----------

    private function voltar(mixed $v): string
    {
        return $v === 'aluno' ? 'aluno' : 'hoje';
    }

    /** O ID da URL nunca é confiado: o aluno precisa estar na lista permitida do usuário. */
    private function alunoDoUsuario(array $user, int $alunoId): array
    {
        if (!AccessControl::podeVerAluno($user, $alunoId)) {
            Controller::renderError(403);
        }
        return Aluno::buscar($alunoId) ?? Controller::renderError(404);
    }

    private function medDoUsuario(array $user, int $id): array
    {
        $med = Medicamento::buscar($id);
        if (!$med || !AccessControl::podeVerAluno($user, (int) $med['aluno_id'])) {
            Controller::renderError(404);
        }
        return $med;
    }

    /** @return array{0: array, 1: array} dados limpos e erros */
    private function validar(): array
    {
        $d = [
            'nome'        => input_str('nome', 120),
            'dosagem'     => input_str('dosagem', 60),
            'horario'     => input_str('horario', 5),
            'observacoes' => input_str('observacoes', 1000),
        ];
        $erros = [];
        if (mb_strlen($d['nome']) < 2) {
            $erros['nome'] = 'Informe o nome do medicamento.';
        }
        if ($d['horario'] !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $d['horario'])) {
            $erros['horario'] = 'Horário inválido.';
        }
        return [$d, $erros];
    }
}
