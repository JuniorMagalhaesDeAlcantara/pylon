<?php
declare(strict_types=1);

/**
 * Relatórios (admin e professor). Professor vê só os alunos das turmas dele (AccessControl);
 * a aba Portaria é só do admin. Tudo é leitura: nenhum relatório grava nada.
 *
 *  - index    : tela com abas, filtro de período e de turma e gráficos;
 *  - imprimir : relatório COMPLETO (frequência + saúde/ocorrências + portaria) numa folha A4;
 *  - xlsx/csv : os mesmos dados completos em planilha (uma aba por assunto).
 */
class RelatorioController extends Controller
{
    private const ABAS = ['frequencia' => 'Frequência', 'saude' => 'Saúde e ocorrências', 'portaria' => 'Portaria'];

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

    /** Relatório completo para imprimir (ou salvar em PDF pelo navegador). */
    public function imprimir(): void
    {
        $user = Auth::requireRole('admin', 'professor');
        [$de, $ate, $turma, $turmas, $ids] = $this->filtros($user);

        $this->view('relatorios/imprimir', $this->coletar($user, $de, $ate, $turma, $ids) + [
            'de'         => $de,
            'ate'        => $ate,
            'nomeTurma'  => $turma ? $turmas[$turma] : 'Todas as turmas',
            'admin'      => $user['tipo'] === 'admin',
            'voltar'     => url('relatorios?' . http_build_query(array_filter(['de' => $de, 'ate' => $ate, 'turma' => $turma ?: null]))),
            'tituloPagina' => 'Relatório - Pylon',
        ], 'relatorio');
    }

    /** Planilha do Excel (.xlsx) com tudo: resumo, frequência, ocorrências, medicamentos e portaria. */
    public function xlsx(): void
    {
        $user = Auth::requireRole('admin', 'professor');
        if (!XlsxWriter::disponivel()) {
            $this->csv();   // servidor sem a extensão zip: entrega o CSV completo
            return;
        }
        [$de, $ate, $turma, $turmas, $ids] = $this->filtros($user);
        $abas = Relatorio::planilhas($this->coletar($user, $de, $ate, $turma, $ids), $de, $ate, $turma ? $turmas[$turma] : 'Todas as turmas');
        XlsxWriter::enviar($abas, 'relatorio_' . $de . '_a_' . $ate . '.xlsx');
    }

    /** CSV com ; e BOM (abre direto no Excel em português). Cada assunto vira um bloco com título. */
    public function csv(): void
    {
        $user = Auth::requireRole('admin', 'professor');
        [$de, $ate, $turma, $turmas, $ids] = $this->filtros($user);
        $abas = Relatorio::planilhas($this->coletar($user, $de, $ate, $turma, $ids), $de, $ate, $turma ? $turmas[$turma] : 'Todas as turmas');

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="relatorio_' . $de . '_a_' . $ate . '.csv"');
        header('Cache-Control: no-store');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        foreach ($abas as $nome => $linhas) {
            fputcsv($out, ['## ' . $nome], ';');
            foreach ($linhas as $linha) {
                fputcsv($out, array_map([self::class, 'celulaCsv'], $linha), ';');
            }
            fputcsv($out, [], ';');
        }
        fclose($out);
        exit;
    }

    /** Todos os dados do relatório. A portaria só vai para o admin. */
    private function coletar(array $user, string $de, string $ate, int $turma, array $ids): array
    {
        $d = [
            'freq' => Relatorio::frequencia($ids, $de, $ate, $turma),
            'oc'   => Relatorio::ocorrencias($ids, $de, $ate, $turma),
            'med'  => Relatorio::medicamentos($ids, $de, $ate, $turma),
        ];
        if ($user['tipo'] === 'admin') {
            $d['port'] = Relatorio::portaria($ids, $de, $ate, $turma);
        }
        return $d;
    }

    /** Decimal com vírgula e proteção contra fórmula (=, +, -, @) em texto digitado por alguém. */
    private static function celulaCsv(mixed $v): string
    {
        if (is_float($v)) {
            return number_format($v, 1, ',', '');
        }
        $t = (string) ($v ?? '');
        return $t !== '' && str_contains("=+-@\t\r", $t[0]) ? "'" . $t : $t;
    }

    /**
     * Período, turma e alunos que o usuário pode ver.
     * Turmas do filtro: o admin enxerga todas (inclusive as sem alunos hoje e as já encerradas, para
     * consultar período antigo); o professor, só as dele.
     * @return array{0: string, 1: string, 2: int, 3: array<int, string>, 4: int[]}
     */
    private function filtros(array $user): array
    {
        [$de, $ate] = Relatorio::periodo($_GET['de'] ?? null, $_GET['ate'] ?? null);
        // Admin consulta também quem já saiu (período antigo); professor, só os alunos atuais dele.
        $ids = AccessControl::alunosDoHistorico($user);

        $turmas = [];
        if ($user['tipo'] === 'admin') {
            foreach (Database::pdo()->query('SELECT id, nome, ativo FROM turmas ORDER BY ativo DESC, nome') as $t) {
                $turmas[(int) $t['id']] = $t['nome'] . ((int) $t['ativo'] ? '' : ' (encerrada)');
            }
        } else {
            foreach (Relatorio::alunos(AccessControl::alunosPermitidos($user)) as $a) {
                $turmas[(int) $a['turma_id']] = $a['turma'];
            }
        }
        $turma = (int) ($_GET['turma'] ?? 0);
        if (!isset($turmas[$turma])) {
            $turma = 0;
        }
        return [$de, $ate, $turma, $turmas, $ids];
    }
}
