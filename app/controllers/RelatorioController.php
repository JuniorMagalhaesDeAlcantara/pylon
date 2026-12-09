<?php
declare(strict_types=1);

/**
 * Relatórios (admin e professor). Professor vê só os alunos das turmas dele (AccessControl);
 * a aba Portaria é só do admin. Tudo é leitura: nenhum relatório grava nada.
 */
class RelatorioController extends Controller
{
    private const ABAS = ['frequencia' => 'Frequência', 'saude' => 'Saúde', 'portaria' => 'Portaria'];

    public function index(): void
    {
        $user = Auth::requireRole('admin', 'professor');
        [$de, $ate, $turma, $turmas, $ids] = $this->filtros($user);

        $abas = self::ABAS;
        if ($user['tipo'] !== 'admin') {
            unset($abas['portaria']);
        }
        $aba = (string) ($_GET['aba'] ?? 'frequencia');
        $aba = isset($abas[$aba]) ? $aba : 'frequencia';

        $dados = match ($aba) {
            'saude'    => ['oc' => Relatorio::ocorrencias($ids, $de, $ate, $turma), 'med' => Relatorio::medicamentos($ids, $de, $ate, $turma)],
            'portaria' => ['port' => Relatorio::portaria($ids, $de, $ate, $turma)],
            default    => ['freq' => Relatorio::frequencia($ids, $de, $ate, $turma)],
        };

        $this->view('relatorios/index', $dados + [
            'aba'     => $aba,
            'abas'    => $abas,
            'de'      => $de,
            'ate'     => $ate,
            'turma'   => $turma,
            'turmas'  => $turmas,
            'atalhos' => Relatorio::atalhos(),
            'q'       => ['de' => $de, 'ate' => $ate, 'turma' => $turma ?: null],
        ]);
    }

    /** Frequência em planilha (CSV com ; e BOM, abre direto no Excel em português). */
    public function csv(): void
    {
        $user = Auth::requireRole('admin', 'professor');
        [$de, $ate, $turma, , $ids] = $this->filtros($user);
        $freq = Relatorio::frequencia($ids, $de, $ate, $turma);

        $nome = 'frequencia_' . $de . '_a_' . $ate . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $nome . '"');
        header('Cache-Control: no-store');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Período', fmt_data($de) . ' a ' . fmt_data($ate), 'Dias de aula', $freq['dias']], ';');
        fputcsv($out, ['Aluno', 'Turma', 'Dias de aula', 'Presenças', 'Faltas', 'Frequência (%)', 'Situação'], ';');
        foreach ($freq['alunos'] as $a) {
            fputcsv($out, [
                $a['nome'], $a['turma'], $a['dias'], $a['presencas'], $a['faltas'],
                $a['pct'] ?? '', (int) $a['ativo'] ? 'Ativo' : 'Inativo',
            ], ';');
        }
        fclose($out);
        exit;
    }

    /**
     * Período, turma e alunos que o usuário pode ver.
     * @return array{0: string, 1: string, 2: int, 3: array<int, string>, 4: int[]}
     */
    private function filtros(array $user): array
    {
        [$de, $ate] = Relatorio::periodo($_GET['de'] ?? null, $_GET['ate'] ?? null);
        // Admin consulta também quem já saiu (período antigo); professor, só os alunos atuais dele.
        $ids = AccessControl::alunosDoHistorico($user);

        $turmas = [];
        foreach (Relatorio::alunos(AccessControl::alunosPermitidos($user)) as $a) {
            $turmas[(int) $a['turma_id']] = $a['turma'];
        }
        $turma = (int) ($_GET['turma'] ?? 0);
        if (!isset($turmas[$turma])) {
            $turma = 0;
        }
        return [$de, $ate, $turma, $turmas, $ids];
    }
}
