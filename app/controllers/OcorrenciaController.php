<?php
declare(strict_types=1);

/**
 * Ocorrências (Sprint 7).
 *  - admin e professor registram (professor só de alunos das turmas dele; aluno precisa estar na creche hoje)
 *  - responsável só LÊ as dos filhos
 * Toda consulta passa por AccessControl. Ocorrência não é editada nem apagada (histórico).
 */
class OcorrenciaController extends Controller
{
    private const PERIODOS = [7, 30, 90];

    public function index(): void
    {
        $user = Auth::requireLogin();
        $permitidos = AccessControl::alunosPermitidos($user);

        $dias = (int) ($_GET['dias'] ?? 30);
        $dias = in_array($dias, self::PERIODOS, true) ? $dias : 30;

        // Filtro por aluno: só vale se o aluno estiver na lista permitida.
        $alunoId = (int) ($_GET['aluno'] ?? 0);
        $filtroAluno = $alunoId > 0 && in_array($alunoId, $permitidos, true) ? $alunoId : 0;
        $turma = $filtroAluno ? 0 : (int) ($_GET['turma'] ?? 0);

        $itens = Ocorrencia::listar($filtroAluno ? [$filtroAluno] : $permitidos, $dias, $turma);
        $turmas = [];
        if ($user['tipo'] !== 'responsavel') {
            foreach (Chamada::doDia($permitidos, date('Y-m-d'))['alunos'] as $a) {
                $turmas[(int) $a['turma_id']] = $a['turma'];
            }
        }
        $this->view('ocorrencias/index', [
            'itens'       => $itens,
            'dias'        => $dias,
            'periodos'    => self::PERIODOS,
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
        if ($erros) {
            $this->form($user, $d, $erros);
            return;
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $id = Ocorrencia::criar($d['aluno_id'], $d['tipo'], $temp, $d['observacao'], (int) $user['id']);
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
            throw $e;
        }
        flash('Ocorrência registrada e responsáveis avisados.');
        $this->redirect("ocorrencias/$id");
    }

    public function show(int $id): void
    {
        $user = Auth::requireLogin();
        $oc = Ocorrencia::buscar($id);
        // Inexistente e "de outro aluno" respondem igual: não revela que o registro existe.
        if (!$oc || !AccessControl::podeVerAluno($user, (int) $oc['aluno_id'])) {
            Controller::renderError(404);
        }
        $this->view('ocorrencias/show', ['oc' => $oc, 'interno' => $user['tipo'] !== 'responsavel']);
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
