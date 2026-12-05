<?php
declare(strict_types=1);

/** Chamada do dia (admin: todas as turmas; professor: só a(s) dele(s), via AccessControl). */
class ChamadaController extends Controller
{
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
        $this->view('chamada/index', [
            'dia'      => $dia,
            'ehHoje'   => $dia === date('Y-m-d'),
            'turma'    => $turma,
            'turmas'   => $turmas,
            'porTurma' => $porTurma,
            'resumo'   => Chamada::resumo($alunos),
        ]);
    }
}
