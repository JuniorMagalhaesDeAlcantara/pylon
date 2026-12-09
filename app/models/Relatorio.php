<?php
declare(strict_types=1);

/**
 * Relatórios por período (só leitura). Tudo recebe os alunos JÁ filtrados por AccessControl.
 *
 * Frequência usa a mesma regra da Chamada (Chamada::estadoEfetivo), só que para vários dias de uma vez:
 *   - presente no dia = teve qualquer registro na portaria naquele dia;
 *   - ajuste "presente" vale se o aluno não teve registro no dia;
 *   - ajuste "ausente" vale se não houve registro depois do ajuste.
 * "Dias de aula" = dias em que pelo menos uma criança (do grupo consultado) esteve presente.
 * Assim feriados, recessos e fins de semana saem da conta sozinhos, sem cadastrar calendário.
 */
class Relatorio
{
    public const MAX_DIAS = 366;
    public const FREQ_MINIMA = 75;   // % abaixo disso aparece em vermelho
    public const LISTA_TELA = 50;    // linhas de ocorrência na tela (impressão e planilha trazem tudo)

    /** Faixas de frequência para o gráfico de distribuição: índice => rótulo. */
    public const FAIXAS = ['90% ou mais', '75 a 89%', '50 a 74%', 'Abaixo de 50%'];

    public static function faixa(int $pct): int
    {
        return $pct >= 90 ? 0 : ($pct >= self::FREQ_MINIMA ? 1 : ($pct >= 50 ? 2 : 3));
    }

    /** Períodos com mais de 31 dias viram gráfico por mês (por dia ficaria ilegível). */
    public static function mensal(string $de, string $ate): bool
    {
        return (new DateTimeImmutable($de))->diff(new DateTimeImmutable($ate))->days + 1 > 31;
    }

    /** Todos os dias do período, com $zero nos dias sem registro. @return array<string, array> */
    public static function preencher(array $porDia, string $de, string $ate, array $zero): array
    {
        $r = [];
        $fim = new DateTimeImmutable($ate);
        for ($d = new DateTimeImmutable($de); $d <= $fim; $d = $d->modify('+1 day')) {
            $k = $d->format('Y-m-d');
            $r[$k] = ($porDia[$k] ?? []) + $zero;
        }
        return $r;
    }

    /**
     * Soma uma série por dia (dia => [campo => número]) em dias ou em meses.
     * @return array<int, array{rotulo: string}&array<string, int|float|string>>
     */
    public static function agrupar(array $porDia, bool $mensal): array
    {
        $meses = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
        ksort($porDia);
        $r = [];
        foreach ($porDia as $dia => $campos) {
            $ts = strtotime((string) $dia);
            $chave = $mensal ? date('Y-m', $ts) : (string) $dia;
            $r[$chave]['rotulo'] = $mensal ? $meses[(int) date('n', $ts) - 1] . '/' . date('y', $ts) : date('d/m', $ts);
            foreach ($campos as $k => $v) {
                $r[$chave][$k] = ($r[$chave][$k] ?? 0) + $v;
            }
        }
        return array_values($r);
    }

    /** Atalhos de período: rótulo => [de, até] */
    public static function atalhos(): array
    {
        $hoje = date('Y-m-d');
        return [
            'Este mês'      => [date('Y-m-01'), $hoje],
            'Mês passado'   => [date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('last day of last month'))],
            'Últimos 7 dias'  => [date('Y-m-d', strtotime('-6 days')), $hoje],
            'Últimos 30 dias' => [date('Y-m-d', strtotime('-29 days')), $hoje],
            'Este ano'      => [date('Y-01-01'), $hoje],
        ];
    }

    /** Período válido: nunca no futuro, "de" <= "até", no máximo MAX_DIAS. Padrão: este mês. */
    public static function periodo(?string $de, ?string $ate): array
    {
        $hoje = date('Y-m-d');
        $ok = static fn (?string $d): ?string => $d && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d, $m)
            && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $d : null;

        $ate = min($ok($ate) ?? $hoje, $hoje);
        $de = min($ok($de) ?? date('Y-m-01', strtotime($ate)), $hoje);
        if ($de > $ate) {
            [$de, $ate] = [$ate, $de];
        }
        $limite = date('Y-m-d', strtotime($ate . ' -' . (self::MAX_DIAS - 1) . ' days'));
        return [max($de, $limite), $ate];
    }

    /** Dados básicos dos alunos (inclui inativos: o admin consulta períodos antigos). */
    public static function alunos(array $alunoIds): array
    {
        if (!$alunoIds) {
            return [];
        }
        $st = Database::pdo()->prepare(
            'SELECT a.id, a.nome, a.foto, a.ativo, a.turma_id, t.nome AS turma, DATE(a.created_at) AS desde
               FROM alunos a JOIN turmas t ON t.id = a.turma_id
              WHERE a.id IN (' . Database::placeholders($alunoIds) . ')
              ORDER BY t.nome, a.nome'
        );
        $st->execute(array_values($alunoIds));
        return $st->fetchAll();
    }

    /**
     * @param  int[] $alunoIds alunos do grupo (definem os "dias de aula")
     * @param  int   $turma    0 = todas; filtra só a lista, não os dias de aula
     * @return array{alunos: array, dias: int, media: ?int, abaixo: int}
     */
    public static function frequencia(array $alunoIds, string $de, string $ate, int $turma = 0): array
    {
        $vazio = ['alunos' => [], 'dias' => 0, 'media' => null, 'abaixo' => 0, 'porDia' => [], 'porTurma' => [], 'faixas' => [0, 0, 0, 0]];
        if (!$alunoIds) {
            return $vazio;
        }
        $ini = $de . ' 00:00:00';
        $fim = date('Y-m-d', strtotime($ate . ' +1 day')) . ' 00:00:00';
        $in = Database::placeholders($alunoIds);
        $ids = array_values($alunoIds);
        $pdo = Database::pdo();

        // Último registro de cada aluno em cada dia
        $st = $pdo->prepare(
            "SELECT aluno_id, DATE(data_hora) AS dia, MAX(data_hora) AS ultima
               FROM movimentacoes
              WHERE aluno_id IN ($in) AND data_hora >= ? AND data_hora < ?
              GROUP BY aluno_id, DATE(data_hora)"
        );
        $st->execute([...$ids, $ini, $fim]);
        $ultima = [];   // [aluno][dia] => datetime
        foreach ($st->fetchAll() as $r) {
            $ultima[(int) $r['aluno_id']][$r['dia']] = $r['ultima'];
        }
        $presente = array_map(fn ($dias) => array_fill_keys(array_keys($dias), true), $ultima);

        $st = $pdo->prepare("SELECT aluno_id, dia, status, registrado_em FROM chamada_ajustes WHERE aluno_id IN ($in) AND dia BETWEEN ? AND ?");
        $st->execute([...$ids, $de, $ate]);
        foreach ($st->fetchAll() as $aj) {
            $a = (int) $aj['aluno_id'];
            $u = $ultima[$a][$aj['dia']] ?? null;
            if ($aj['status'] === 'presente' && $u === null) {
                $presente[$a][$aj['dia']] = true;
            } elseif ($aj['status'] === 'ausente' && $u !== null && $u <= $aj['registrado_em']) {
                unset($presente[$a][$aj['dia']]);
            }
        }

        $diasAula = [];
        foreach ($presente as $dias) {
            $diasAula += $dias;
        }
        $diasAula = array_keys($diasAula);
        sort($diasAula);

        $lista = [];
        $somaPct = 0;
        $comPct = 0;
        $abaixo = 0;
        $porDia = array_fill_keys($diasAula, ['pres' => 0, 'tot' => 0]);   // presentes / crianças que podiam vir
        $porTurma = [];
        $faixas = [0, 0, 0, 0];
        foreach (self::alunos($alunoIds) as $a) {
            if ($turma > 0 && (int) $a['turma_id'] !== $turma) {
                continue;
            }
            $id = (int) $a['id'];
            $pres = count($presente[$id] ?? []);
            // Inativo sem nenhuma presença no período: já tinha saído, não entra no relatório.
            if (!(int) $a['ativo'] && $pres === 0) {
                continue;
            }
            $possiveis = count(array_filter($diasAula, fn ($d) => $d >= $a['desde']));
            $pct = $possiveis ? (int) round(min($pres, $possiveis) / $possiveis * 100) : null;
            $lista[] = $a + ['presencas' => $pres, 'dias' => $possiveis, 'faltas' => max(0, $possiveis - $pres), 'pct' => $pct];
            foreach ($diasAula as $d) {
                if ($d < $a['desde']) {
                    continue;
                }
                $porDia[$d]['tot']++;
                if (isset($presente[$id][$d])) {
                    $porDia[$d]['pres']++;
                }
            }
            if ($pct !== null) {
                $somaPct += $pct;
                $comPct++;
                $abaixo += $pct < self::FREQ_MINIMA ? 1 : 0;
                $faixas[self::faixa($pct)]++;
                $t = (int) $a['turma_id'];
                $porTurma[$t] ??= ['turma' => $a['turma'], 'soma' => 0, 'n' => 0, 'abaixo' => 0];
                $porTurma[$t]['soma'] += $pct;
                $porTurma[$t]['n']++;
                $porTurma[$t]['abaixo'] += $pct < self::FREQ_MINIMA ? 1 : 0;
            }
        }
        return [
            'alunos'   => $lista,
            'dias'     => count($diasAula),
            'media'    => $comPct ? (int) round($somaPct / $comPct) : null,
            'abaixo'   => $abaixo,
            'porDia'   => $porDia,
            'porTurma' => array_values(array_map(
                static fn (array $t): array => ['turma' => $t['turma'], 'media' => (int) round($t['soma'] / $t['n']), 'alunos' => $t['n'], 'abaixo' => $t['abaixo']],
                $porTurma
            )),
            'faixas'   => $faixas,
        ];
    }

    /**
     * Ocorrências do período: totais, lista completa (mais recentes primeiro), séries para os gráficos
     * e as crianças com mais registros.
     */
    public static function ocorrencias(array $alunoIds, string $de, string $ate, int $turma = 0): array
    {
        $r = [
            'total' => 0, 'semCiente' => 0, 'febre' => 0, 'criancas' => 0, 'tempMax' => null,
            'porTipo' => [], 'porAluno' => [], 'porDia' => [], 'porTurma' => [], 'lista' => [],
        ];
        if (!$alunoIds) {
            return $r;
        }
        $sql = 'SELECT o.id, o.tipo, o.temperatura, o.observacao, o.data_hora, o.aluno_id,
                       a.nome, a.foto, t.nome AS turma, u.nome AS professor,
                       EXISTS (SELECT 1 FROM ocorrencia_cientes c WHERE c.ocorrencia_id = o.id) AS ciente,
                       (SELECT c.nome FROM ocorrencia_cientes c WHERE c.ocorrencia_id = o.id ORDER BY c.id LIMIT 1) AS ciente_nome
                  FROM ocorrencias o
                  JOIN alunos a ON a.id = o.aluno_id
                  JOIN turmas t ON t.id = a.turma_id
                  JOIN usuarios u ON u.id = o.professor_id
                 WHERE o.aluno_id IN (' . Database::placeholders($alunoIds) . ') AND o.data_hora >= ? AND o.data_hora < ?';
        $args = [...array_values($alunoIds), $de . ' 00:00:00', date('Y-m-d', strtotime($ate . ' +1 day')) . ' 00:00:00'];
        if ($turma > 0) {
            $sql .= ' AND a.turma_id = ?';
            $args[] = $turma;
        }
        $st = Database::pdo()->prepare($sql . ' ORDER BY o.data_hora DESC, o.id DESC');
        $st->execute($args);

        foreach ($st->fetchAll() as $o) {
            $r['total']++;
            $r['semCiente'] += (int) $o['ciente'] ? 0 : 1;
            $r['porTipo'][$o['tipo']] = ($r['porTipo'][$o['tipo']] ?? 0) + 1;
            $dia = substr((string) $o['data_hora'], 0, 10);
            $r['porDia'][$dia]['qtd'] = ($r['porDia'][$dia]['qtd'] ?? 0) + 1;
            $r['porTurma'][$o['turma']] = ($r['porTurma'][$o['turma']] ?? 0) + 1;
            if ($o['temperatura'] !== null && ($r['tempMax'] === null || (float) $o['temperatura'] > $r['tempMax'])) {
                $r['tempMax'] = (float) $o['temperatura'];
            }
            $id = (int) $o['aluno_id'];
            $r['porAluno'][$id] ??= ['id' => $id, 'nome' => $o['nome'], 'foto' => $o['foto'], 'turma' => $o['turma'], 'qtd' => 0];
            $r['porAluno'][$id]['qtd']++;
            $r['lista'][] = $o;
        }
        $r['febre'] = $r['porTipo']['febre'] ?? 0;
        $r['criancas'] = count($r['porAluno']);
        arsort($r['porTipo']);
        arsort($r['porTurma']);
        usort($r['porAluno'], fn ($a, $b) => [$b['qtd'], $a['nome']] <=> [$a['qtd'], $b['nome']]);
        $r['porAluno'] = array_slice($r['porAluno'], 0, 5);
        return $r;
    }

    /** Doses do período: todas (dadas e não dadas), com as não dadas separadas por pedirem atenção. */
    public static function medicamentos(array $alunoIds, string $de, string $ate, int $turma = 0): array
    {
        $r = ['dadas' => 0, 'naoDadas' => 0, 'lista' => [], 'todas' => [], 'porDia' => []];
        if (!$alunoIds) {
            return $r;
        }
        $sql = 'SELECT x.data_hora, x.administrado, x.observacao, m.nome AS remedio, m.dosagem, a.id AS aluno_id, a.nome AS aluno,
                       t.nome AS turma, u.nome AS por
                  FROM medicamento_administracoes x
                  JOIN medicamentos m ON m.id = x.medicamento_id
                  JOIN alunos a ON a.id = m.aluno_id
                  JOIN turmas t ON t.id = a.turma_id
                  JOIN usuarios u ON u.id = x.administrado_por
                 WHERE m.aluno_id IN (' . Database::placeholders($alunoIds) . ') AND x.data_hora >= ? AND x.data_hora < ?';
        $args = [...array_values($alunoIds), $de . ' 00:00:00', date('Y-m-d', strtotime($ate . ' +1 day')) . ' 00:00:00'];
        if ($turma > 0) {
            $sql .= ' AND a.turma_id = ?';
            $args[] = $turma;
        }
        $st = Database::pdo()->prepare($sql . ' ORDER BY x.data_hora DESC, x.id DESC');
        $st->execute($args);
        foreach ($st->fetchAll() as $d) {
            $dia = substr((string) $d['data_hora'], 0, 10);
            $r['todas'][] = $d;
            if ((int) $d['administrado'] === 1) {
                $r['dadas']++;
                $r['porDia'][$dia]['dadas'] = ($r['porDia'][$dia]['dadas'] ?? 0) + 1;
            } else {
                $r['naoDadas']++;
                $r['porDia'][$dia]['naoDadas'] = ($r['porDia'][$dia]['naoDadas'] ?? 0) + 1;
                $r['lista'][] = $d;   // as não dadas são as que pedem atenção
            }
        }
        return $r;
    }

    /** Portaria (admin): entradas, saídas, saídas forçadas e ajustes manuais da chamada. */
    public static function portaria(array $alunoIds, string $de, string $ate, int $turma = 0): array
    {
        $r = ['entradas' => 0, 'saidas' => 0, 'forcadas' => [], 'ajustes' => 0, 'porDia' => []];
        if (!$alunoIds) {
            return $r;
        }
        $in = Database::placeholders($alunoIds);
        $ids = array_values($alunoIds);
        $fimTs = date('Y-m-d', strtotime($ate . ' +1 day')) . ' 00:00:00';
        $filtroTurma = $turma > 0 ? ' AND a.turma_id = ' . $turma : '';   // $turma já é int
        $pdo = Database::pdo();

        $st = $pdo->prepare(
            "SELECT DATE(m.data_hora) AS dia, m.tipo, COUNT(*) AS qtd FROM movimentacoes m JOIN alunos a ON a.id = m.aluno_id
              WHERE m.aluno_id IN ($in) AND m.data_hora >= ? AND m.data_hora < ? $filtroTurma GROUP BY DATE(m.data_hora), m.tipo"
        );
        $st->execute([...$ids, $de . ' 00:00:00', $fimTs]);
        foreach ($st->fetchAll() as $x) {
            $campo = $x['tipo'] === 'entrada' ? 'entradas' : 'saidas';
            $r[$campo] += (int) $x['qtd'];
            $r['porDia'][$x['dia']][$campo] = (int) $x['qtd'];
        }

        $st = $pdo->prepare(
            "SELECT m.data_hora, m.motivo, a.id AS aluno_id, a.nome AS aluno, p.nome AS pessoa, u.nome AS operador
               FROM movimentacoes m
               JOIN alunos a ON a.id = m.aluno_id
               JOIN pessoas p ON p.id = m.pessoa_id
               LEFT JOIN usuarios u ON u.id = m.usuario_registro_id
              WHERE m.forcado = 1 AND m.aluno_id IN ($in) AND m.data_hora >= ? AND m.data_hora < ? $filtroTurma
              ORDER BY m.data_hora DESC"
        );
        $st->execute([...$ids, $de . ' 00:00:00', $fimTs]);
        $r['forcadas'] = $st->fetchAll();

        $st = $pdo->prepare(
            "SELECT COUNT(*) FROM chamada_ajustes c JOIN alunos a ON a.id = c.aluno_id
              WHERE c.aluno_id IN ($in) AND c.dia BETWEEN ? AND ? $filtroTurma"
        );
        $st->execute([...$ids, $de, $ate]);
        $r['ajustes'] = (int) $st->fetchColumn();
        return $r;
    }

    /**
     * Todas as informações do relatório em abas (usadas pelo Excel e pelo CSV). A 1ª linha de cada aba é o cabeçalho.
     * @param array{freq: array, oc: array, med: array, port?: array} $d
     * @return array<string, array<int, array<int, string|int|float|null>>>
     */
    public static function planilhas(array $d, string $de, string $ate, string $nomeTurma): array
    {
        $freq = $d['freq'];
        $oc = $d['oc'];
        $med = $d['med'];
        $dt = static fn (string $x): string => fmt_data($x);
        $hr = static fn (string $x): string => fmt_hora($x);

        $resumo = [
            ['Indicador', 'Valor'],
            ['Período', $dt($de) . ' a ' . $dt($ate)],
            ['Turma', $nomeTurma],
            ['Dias de aula', (int) $freq['dias']],
            ['Frequência média (%)', $freq['media']],
            ['Alunos abaixo de ' . self::FREQ_MINIMA . '%', (int) $freq['abaixo']],
            ['Ocorrências', (int) $oc['total']],
            ['Ocorrências sem ciente da família', (int) $oc['semCiente']],
            ['Casos de febre', (int) $oc['febre']],
            ['Crianças com ocorrência', (int) $oc['criancas']],
            ['Doses de remédio dadas', (int) $med['dadas']],
            ['Doses de remédio NÃO dadas', (int) $med['naoDadas']],
        ];
        if (isset($d['port'])) {
            $resumo[] = ['Entradas na portaria', (int) $d['port']['entradas']];
            $resumo[] = ['Saídas na portaria', (int) $d['port']['saidas']];
            $resumo[] = ['Saídas forçadas', count($d['port']['forcadas'])];
            $resumo[] = ['Ajustes manuais na chamada', (int) $d['port']['ajustes']];
        }

        $abas = ['Resumo' => $resumo];

        $f = [['Aluno', 'Turma', 'Dias de aula', 'Presenças', 'Faltas', 'Frequência (%)', 'Situação']];
        foreach ($freq['alunos'] as $a) {
            $f[] = [$a['nome'], $a['turma'], (int) $a['dias'], (int) $a['presencas'], (int) $a['faltas'], $a['pct'], (int) $a['ativo'] ? 'Ativo' : 'Inativo'];
        }
        $abas['Frequência'] = $f;

        $pd = [['Dia', 'Presentes', 'Crianças no dia', 'Frequência (%)']];
        ksort($freq['porDia']);
        foreach ($freq['porDia'] as $dia => $x) {
            $pd[] = [$dt((string) $dia), (int) $x['pres'], (int) $x['tot'], $x['tot'] ? (int) round($x['pres'] / $x['tot'] * 100) : null];
        }
        $abas['Frequência por dia'] = $pd;

        $o = [['Data', 'Hora', 'Aluno', 'Turma', 'Tipo', 'Temperatura (°C)', 'Observação', 'Registrado por', 'Ciente da família', 'Ciente por']];
        foreach ($oc['lista'] as $x) {
            $o[] = [
                $dt($x['data_hora']), $hr($x['data_hora']), $x['nome'], $x['turma'], Ocorrencia::TIPOS[$x['tipo']][0],
                $x['temperatura'] !== null ? (float) $x['temperatura'] : null,
                (string) $x['observacao'], $x['professor'], (int) $x['ciente'] ? 'Sim' : 'Não', $x['ciente_nome'],
            ];
        }
        $abas['Ocorrências'] = $o;

        $m = [['Data', 'Hora', 'Aluno', 'Turma', 'Medicamento', 'Dosagem', 'Situação', 'Motivo (se não dado)', 'Registrado por']];
        foreach ($med['todas'] as $x) {
            $m[] = [
                $dt($x['data_hora']), $hr($x['data_hora']), $x['aluno'], $x['turma'], $x['remedio'], $x['dosagem'],
                (int) $x['administrado'] === 1 ? 'Dado' : 'NÃO dado', $x['observacao'], $x['por'],
            ];
        }
        $abas['Medicamentos'] = $m;

        if (isset($d['port'])) {
            $p = [['Data', 'Hora', 'Aluno', 'Retirado por', 'Liberado por', 'Motivo']];
            foreach ($d['port']['forcadas'] as $x) {
                $p[] = [$dt($x['data_hora']), $hr($x['data_hora']), $x['aluno'], $x['pessoa'], $x['operador'], $x['motivo']];
            }
            $abas['Saídas forçadas'] = $p;
        }
        return $abas;
    }
}
