<?php
declare(strict_types=1);

/** Porta de entrada da saúde (admin e professor): ocorrências e medicamentos de hoje, num olhar. */
class SaudeController extends Controller
{
    public function index(): void
    {
        $user = Auth::requireRole('admin', 'professor');
        $hoje = date('Y-m-d');
        $permitidos = AccessControl::alunosPermitidos($user);
        $estados = Chamada::doDia($permitidos, $hoje)['alunos'];
        $presentes = array_map(fn ($a) => (int) $a['id'], array_filter($estados, fn ($a) => $a['estado'] !== 'ausente'));

        $pendentes = $atrasados = 0;
        foreach (Medicamento::hoje($presentes, $hoje) as $m) {
            if ($m['status'] === 'pendente') {
                $pendentes++;
                $atrasados += $m['atrasado'] ? 1 : 0;
            }
        }
        $this->view('saude/index', [
            'ocorrenciasHoje' => Ocorrencia::contarDoDia($permitidos, $hoje),
            'pendentes'       => $pendentes,
            'atrasados'       => $atrasados,
        ]);
    }
}
