<?php
declare(strict_types=1);

/** Chamada do dia (admin: todas as turmas; professor: só a(s) dele(s), via AccessControl) + ajuste manual. */
class ChamadaController extends Controller
{
    private const TITULOS = ['entrada' => 'Entrada registrada manualmente', 'saida' => 'Saída registrada manualmente'];

    /** Avisa a família e lembra do QR. Texto curto: o push corta em 140 caracteres. */
    private function avisarManual(int $alunoId, string $nome, string $tipo): void
    {
        $verbo = $tipo === 'entrada' ? 'entrou' : 'saiu';
        Notificacao::criarParaResponsaveis(
            $alunoId,
            $tipo,
            self::TITULOS[$tipo],
            "$nome $verbo às " . date('H:i') . ' (registro manual). Na próxima, traga o QR Code no app ou a carteirinha 💛'
        );
    }

    public function index(): void
    {
        $user = Auth::requireRole('admin', 'professor');
        $dia = Movimentacao::diaValido($_GET['data'] ?? null);

        $cham = Chamada::doDia(AccessControl::alunosPermitidos($user), $dia);
        $alunos = $cham['alunos'];

        // Opções do filtro vêm só das turmas que o usuário realmente vê.
        $turmas = [];
        foreach ($alunos as $a) {
            $turmas[(int) $a['turma_id']] = $a['turma'];
        }
        $turma = (int) ($_GET['turma'] ?? 0);
        if ($turma > 0 && isset($turmas[$turma])) {
            $alunos = array_values(array_filter($alunos, fn ($a) => (int) $a['turma_id'] === $turma));
        } else {
            $turma = 0;
        }

        $porTurma = [];
        foreach ($alunos as $a) {
            $porTurma[$a['turma']][] = $a;
        }
        $ids = array_map(fn ($a) => (int) $a['id'], $alunos);
        $faltas = AvisoFalta::doDia($ids, $dia);
        $this->view('chamada/index', [
            'dia'      => $dia,
            'faltas'   => $faltas,
            'avisadas' => count(array_filter($alunos, fn ($a) => $a['estado'] === 'ausente' && isset($faltas[(int) $a['id']]))),
            'alertas'  => FichaSaude::alertas($ids),
            'ehHoje'   => $dia === date('Y-m-d'),
            'turma'    => $turma,
            'turmas'   => $turmas,
            'porTurma' => $porTurma,
            'resumo'   => Chamada::resumo($alunos),
        ]);
    }

    /**
     * POST /chamada/ajuste — acao: presente | saida | ausente | automatico (remove o ajuste).
     * O aluno vem do formulário: sempre conferido contra AccessControl (professor só mexe na turma dele).
     */
    public function ajustar(): void
    {
        $user = Auth::requireRole('admin', 'professor');
        csrf_check();

        $alunoId = (int) ($_POST['aluno_id'] ?? 0);
        $dia = Movimentacao::diaValido($_POST['data'] ?? null);
        $acao = (string) ($_POST['acao'] ?? '');
        $turma = (int) ($_POST['turma'] ?? 0);
        $volta = 'chamada?data=' . $dia . ($turma > 0 ? '&turma=' . $turma : '') . '#aluno-' . $alunoId;

        if (!in_array($acao, ['presente', 'saida', 'ausente', 'automatico'], true) || !AccessControl::podeVerAluno($user, $alunoId)) {
            Controller::renderError(403);
        }
        // Ajuste em dia anterior à matrícula não faz sentido (o aluno nem aparece na chamada daquele dia).
        $cham = Chamada::doDia([$alunoId], $dia);
        if (!$cham['alunos']) {
            flash('Este aluno não faz parte da chamada desse dia.', 'erro');
            $this->redirect($volta);
        }
        $nome = primeiro_nome($cham['alunos'][0]['nome']);

        if ($acao === 'automatico') {
            Chamada::removerAjuste($alunoId, $dia);
            foreach (['entrada', 'saida'] as $t) {
                Notificacao::retirarDoDia($alunoId, $t, self::TITULOS[$t]);
            }
            flash("Chamada de $nome voltou ao automático.");
            $this->redirect($volta);
        }

        $estado = $cham['alunos'][0];
        $motivo = input_str('motivo', 255) ?: null;
        if ($acao === 'saida') {
            if ($dia !== date('Y-m-d') || $estado['estado'] !== 'presente') {
                flash('A saída manual só vale para quem está na creche hoje.', 'erro');
                $this->redirect($volta);
            }
            Chamada::registrarSaida($alunoId, $dia, $motivo, (int) $user['id']);
            $this->avisarManual($alunoId, $nome, 'saida');
            flash("Saída manual de $nome registrada.");
            $this->redirect($volta);
        }
        // Só faz sentido corrigir no sentido contrário ao que o sistema mostra hoje.
        if (($acao === 'presente') === ($estado['estado'] !== 'ausente')) {
            flash("$nome já consta como " . ($acao === 'presente' ? 'presente' : 'ausente') . '.');
            $this->redirect($volta);
        }
        Chamada::ajustar($alunoId, $dia, $acao, $motivo, (int) $user['id']);
        if ($acao === 'presente' && $dia === date('Y-m-d')) {
            $this->avisarManual($alunoId, $nome, 'entrada');
        }
        flash($acao === 'presente' ? "$nome marcado(a) como presente." : "$nome marcado(a) como ausente.");
        $this->redirect($volta);
    }
}
