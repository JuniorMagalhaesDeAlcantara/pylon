<?php
declare(strict_types=1);

/**
 * Transforma os dados do Relatorio em gráficos (HTML/SVG pronto). A tela e a folha impressa usam os mesmos
 * métodos, então o que o usuário vê é exatamente o que imprime. Sem dados, devolve '' (nada é desenhado).
 */
class RelatorioGraficos
{
    private const COR_TIPO = [
        'febre'           => Grafico::CORAL,
        'queda'           => Grafico::AMARELO,
        'machucado'       => Grafico::LARANJA,
        'mal_estar'       => Grafico::VERDE,
        'choro_excessivo' => Grafico::AZUL,
        'comportamento'   => Grafico::ROXO,
        'outro'           => Grafico::CINZA,
    ];

    private static function corPct(?int $p): string
    {
        return $p === null ? Grafico::CINZA : ($p < Relatorio::FREQ_MINIMA ? Grafico::CORAL : ($p >= 90 ? Grafico::VERDE : Grafico::AZUL));
    }

    // ---------- Frequência ----------

    public static function freqPorDia(array $freq, string $de, string $ate): string
    {
        if (!$freq['porDia']) {
            return '';
        }
        $mensal = Relatorio::mensal($de, $ate);
        $itens = [];
        foreach (Relatorio::agrupar($freq['porDia'], $mensal) as $b) {
            $pct = $b['tot'] ? (int) round($b['pres'] / $b['tot'] * 100) : null;
            $itens[] = [
                'rotulo' => $b['rotulo'],
                'valor'  => $pct,
                'cor'    => self::corPct($pct),
                'titulo' => $b['rotulo'] . ': ' . $b['pres'] . ' de ' . $b['tot'] . ' presença(s)' . ($pct !== null ? ' (' . $pct . '%)' : ''),
            ];
        }
        return Grafico::bloco(
            $mensal ? 'Frequência por mês' : 'Frequência por dia de aula',
            Grafico::colunas($itens, ['max' => 100, 'sufixo' => '%', 'linha' => Relatorio::FREQ_MINIMA, 'linhaRotulo' => 'mínimo ' . Relatorio::FREQ_MINIMA . '%', 'aria' => 'Frequência ao longo do período'])
        );
    }

    /** Só faz sentido com mais de uma turma na lista. */
    public static function freqPorTurma(array $freq): string
    {
        if (count($freq['porTurma']) < 2) {
            return '';
        }
        $itens = array_map(static fn (array $t): array => [
            'rotulo' => $t['turma'],
            'valor'  => $t['media'],
            'texto'  => $t['media'] . '% · ' . $t['alunos'] . ' aluno(s)',
            'cor'    => self::corPct($t['media']),
        ], $freq['porTurma']);
        return Grafico::bloco('Frequência média por turma', Grafico::barrasH($itens, 100.0));
    }

    public static function freqFaixas(array $freq): string
    {
        $cores = [Grafico::VERDE, Grafico::AZUL, Grafico::AMARELO, Grafico::CORAL];
        $fatias = [];
        foreach (Relatorio::FAIXAS as $i => $rotulo) {
            $fatias[] = ['rotulo' => $rotulo, 'valor' => $freq['faixas'][$i], 'cor' => $cores[$i]];
        }
        return Grafico::bloco('Alunos por faixa de frequência', Grafico::rosca($fatias, (string) array_sum($freq['faixas']), 'alunos'));
    }

    // ---------- Saúde e ocorrências ----------

    public static function ocTipos(array $oc): string
    {
        $fatias = [];
        foreach ($oc['porTipo'] as $tipo => $qtd) {
            [$rotulo, $icone] = Ocorrencia::TIPOS[$tipo];
            $fatias[] = ['rotulo' => $icone . ' ' . $rotulo, 'valor' => $qtd, 'cor' => self::COR_TIPO[$tipo] ?? Grafico::CINZA];
        }
        return Grafico::bloco('Ocorrências por tipo', Grafico::rosca($fatias, (string) $oc['total'], 'ocorrências'));
    }

    public static function ocPorDia(array $oc, string $de, string $ate): string
    {
        if (!$oc['porDia']) {
            return '';
        }
        $mensal = Relatorio::mensal($de, $ate);
        $dias = Relatorio::preencher($oc['porDia'], $de, $ate, ['qtd' => 0]);
        $itens = array_map(static fn (array $b): array => ['rotulo' => $b['rotulo'], 'valor' => $b['qtd']], Relatorio::agrupar($dias, $mensal));
        return Grafico::bloco(
            $mensal ? 'Ocorrências por mês' : 'Ocorrências por dia',
            Grafico::colunas($itens, ['cor' => Grafico::CORAL, 'aria' => 'Ocorrências ao longo do período'])
        );
    }

    public static function ocPorTurma(array $oc): string
    {
        if (count($oc['porTurma']) < 2) {
            return '';
        }
        $itens = [];
        foreach ($oc['porTurma'] as $turma => $qtd) {
            $itens[] = ['rotulo' => (string) $turma, 'valor' => $qtd, 'texto' => (string) $qtd, 'cor' => Grafico::CORAL];
        }
        return Grafico::bloco('Ocorrências por turma', Grafico::barrasH($itens));
    }

    public static function doses(array $med): string
    {
        return Grafico::bloco('Doses de remédio', Grafico::rosca([
            ['rotulo' => 'Dadas', 'valor' => $med['dadas'], 'cor' => Grafico::VERDE],
            ['rotulo' => 'Não dadas', 'valor' => $med['naoDadas'], 'cor' => Grafico::CORAL],
        ], (string) ($med['dadas'] + $med['naoDadas']), 'doses'));
    }

    // ---------- Portaria ----------

    public static function portPorDia(array $port, string $de, string $ate): string
    {
        if (!$port['porDia']) {
            return '';
        }
        $mensal = Relatorio::mensal($de, $ate);
        $dias = Relatorio::preencher($port['porDia'], $de, $ate, ['entradas' => 0, 'saidas' => 0]);
        $itens = array_map(static fn (array $b): array => ['rotulo' => $b['rotulo'], 'valor' => $b['entradas']], Relatorio::agrupar($dias, $mensal));
        return Grafico::bloco(
            $mensal ? 'Entradas por mês' : 'Entradas por dia',
            Grafico::colunas($itens, ['cor' => Grafico::VERDE, 'aria' => 'Entradas na portaria ao longo do período'])
        );
    }
}
