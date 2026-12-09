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
        $vazio = ['alunos' => [], 'dias' => 0, 'media' => null, 'abaixo' => 0];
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
            if ($pct !== null) {
                $somaPct += $pct;
                $comPct++;
                $abaixo += $pct < self::FREQ_MINIMA ? 1 : 0;
            }
        }
        return [
            'alunos' => $lista,
            'dias'   => count($diasAula),
            'media'  => $comPct ? (int) round($somaPct / $comPct) : null,
            'abaixo' => $abaixo,
        ];
    }

    /** Ocorrências do período: totais por tipo, crianças com mais registros e pendências de ciente. */
    public static function ocorrencias(array $alunoIds, string $de, string $ate, int $turma = 0): array
    {
        $r = ['total' => 0, 'semCiente' => 0, 'febre' => 0, 'porTipo' => [], 'porAluno' => []];
        if (!$alunoIds) {
            return $r;
        }
        $sql = 'SELECT o.tipo, o.aluno_id, a.nome, a.foto, t.nome AS turma,
                       EXISTS (SELECT 1 FROM ocorrencia_cientes c WHERE c.ocorrencia_id = o.id) AS ciente
                  FROM ocorrencias o JOIN alunos a ON a.id = o.aluno_id JOIN turmas t ON t.id = a.turma_id
                 WHERE o.aluno_id IN (' . Database::placeholders($alunoIds) . ') AND o.data_hora >= ? AND o.data_hora < ?';
        $args = [...array_values($alunoIds), $de . ' 00:00:00', date('Y-m-d', strtotime($ate . ' +1 day')) . ' 00:00:00'];
        if ($turma > 0) {
            $sql .= ' AND a.turma_id = ?';
            $args[] = $turma;
        }
        $st = Database::pdo()->prepare($sql);
        $st->execute($args);

        foreach ($st->fetchAll() as $o) {
            $r['total']++;
            $r['semCiente'] += (int) $o['ciente'] ? 0 : 1;
            $r['porTipo'][$o['tipo']] = ($r['porTipo'][$o['tipo']] ?? 0) + 1;
            $id = (int) $o['aluno_id'];
            $r['porAluno'][$id] ??= ['id' => $id, 'nome' => $o['nome'], 'foto' => $o['foto'], 'turma' => $o['turma'], 'qtd' => 0];
            $r['porAluno'][$id]['qtd']++;
        }
        $r['febre'] = $r['porTipo']['febre'] ?? 0;
        arsort($r['porTipo']);
        usort($r['porAluno'], fn ($a, $b) => [$b['qtd'], $a['nome']] <=> [$a['qtd'], $b['nome']]);
        $r['porAluno'] = array_slice($r['porAluno'], 0, 5);
        return $r;
    }

    /** Doses do período: dadas, não dadas (com motivo). */
    public static function medicamentos(array $alunoIds, string $de, string $ate, int $turma = 0): array
    {
        $r = ['dadas' => 0, 'naoDadas' => 0, 'lista' => []];
        if (!$alunoIds) {
            return $r;
        }
        $sql = 'SELECT x.data_hora, x.administrado, x.observacao, m.nome AS remedio, a.id AS aluno_id, a.nome AS aluno, u.nome AS por
                  FROM medicamento_administracoes x
                  JOIN medicamentos m ON m.id = x.medicamento_id
                  JOIN alunos a ON a.id = m.aluno_id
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
            if ((int) $d['administrado'] === 1) {
                $r['dadas']++;
            } else {
                $r['naoDadas']++;
                $r['lista'][] = $d;   // só as não dadas: são as que pedem atenção
            }
        }
        return $r;
    }

    /** Portaria (admin): entradas, saídas, saídas forçadas e ajustes manuais da chamada. */
    public static function portaria(array $alunoIds, string $de, string $ate, int $turma = 0): array
    {
        $r = ['entradas' => 0, 'saidas' => 0, 'forcadas' => [], 'ajustes' => 0];
        if (!$alunoIds) {
            return $r;
        }
        $in = Database::placeholders($alunoIds);
        $ids = array_values($alunoIds);
        $fimTs = date('Y-m-d', strtotime($ate . ' +1 day')) . ' 00:00:00';
        $filtroTurma = $turma > 0 ? ' AND a.turma_id = ' . $turma : '';   // $turma já é int
        $pdo = Database::pdo();

        $st = $pdo->prepare(
            "SELECT m.tipo, COUNT(*) AS qtd FROM movimentacoes m JOIN alunos a ON a.id = m.aluno_id
              WHERE m.aluno_id IN ($in) AND m.data_hora >= ? AND m.data_hora < ? $filtroTurma GROUP BY m.tipo"
        );
        $st->execute([...$ids, $de . ' 00:00:00', $fimTs]);
        foreach ($st->fetchAll() as $x) {
            $r[$x['tipo'] === 'entrada' ? 'entradas' : 'saidas'] = (int) $x['qtd'];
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
}
