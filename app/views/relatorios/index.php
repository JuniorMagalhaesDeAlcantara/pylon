<?php
$link = fn (array $extra = []): string => url('relatorios?' . http_build_query(array_filter($extra + $q + ['aba' => $aba])));
$qs = http_build_query(array_filter($q));
$pctClasse = fn (?int $p): string => $p === null ? 'off' : ($p < Relatorio::FREQ_MINIMA ? 'red' : ($p >= 90 ? 'sage' : ''));
$nomeTurma = $turma ? ($turmas[$turma] ?? '') : 'Todas as turmas';
?>
<?php
$presetAtivo = '';
foreach ($atalhos as $rotulo => [$aDe, $aAte]) {
    if ($aDe === $de && $aAte === $ate) { $presetAtivo = $rotulo; break; }
}
?>
<div class="head">
    <div>
        <h2 class="title">Relatórios</h2>
        <p class="sub"><?= e($presetAtivo ?: fmt_data($de) . ' a ' . fmt_data($ate)) ?> · <?= e($nomeTurma) ?></p>
    </div>
    <div class="head-acoes no-print">
        <a class="btn-sm secondary" href="<?= e(url('relatorios/imprimir?' . $qs)) ?>" title="Relatório completo do período e da turma">🖨️ Imprimir</a>
        <a class="btn-sm secondary" href="<?= e(url('relatorios/xlsx?' . $qs)) ?>" title="Planilha com tudo do período e da turma">⬇️ Excel</a>
    </div>
</div>

<form class="filters rel-filtros no-print" method="get" action="<?= url('relatorios') ?>">
    <input type="hidden" name="aba" value="<?= e($aba) ?>">
    <div class="rel-campos">
        <?php if (count($turmas) > 1): ?>
        <label>Turma
            <select name="turma">
                <option value="0">Todas as turmas</option>
                <?php foreach ($turmas as $id => $nome): ?>
                <option value="<?= (int) $id ?>" <?= selected($turma === $id) ?>><?= e($nome) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <?php elseif ($turma): ?>
        <input type="hidden" name="turma" value="<?= (int) $turma ?>">
        <?php endif; ?>
        <label>Período
            <select data-periodo>
                <?php foreach ($atalhos as $rotulo => [$aDe, $aAte]): ?>
                <option value="<?= e($aDe . '|' . $aAte) ?>" <?= selected($presetAtivo === $rotulo) ?>><?= e($rotulo) ?></option>
                <?php endforeach; ?>
                <option value="custom" <?= selected($presetAtivo === '') ?>>Escolher datas…</option>
            </select>
        </label>
    </div>
    <div class="line rel-datas" data-datas <?= $presetAtivo !== '' ? 'hidden' : '' ?>>
        <label>De<input type="date" name="de" value="<?= e($de) ?>" max="<?= e(date('Y-m-d')) ?>"></label>
        <label>Até<input type="date" name="ate" value="<?= e($ate) ?>" max="<?= e(date('Y-m-d')) ?>"></label>
        <button class="btn-sm" type="submit">Ver</button>
    </div>
    <noscript><button class="btn-sm" type="submit">Aplicar filtros</button></noscript>
</form>

<?= abas_nav(array_map(fn ($chave, $rotulo) => [$chave === 'saude' ? 'Saúde' : $rotulo, $link(['aba' => $chave]), $chave === $aba], array_keys($abas), $abas), 'Seção do relatório', 'no-print') ?>

<?php if ($aba === 'frequencia'): ?>
    <div class="stats">
        <div class="stat sage"><div class="num"><?= $freq['media'] === null ? '–' : (int) $freq['media'] . '%' ?></div><div class="lbl">Frequência média</div></div>
        <div class="stat"><div class="num"><?= (int) $freq['dias'] ?></div><div class="lbl">Dias de aula</div></div>
        <div class="stat red"><div class="num"><?= (int) $freq['abaixo'] ?></div><div class="lbl">Abaixo de <?= Relatorio::FREQ_MINIMA ?>%</div></div>
    </div>
    <p class="hint">Dia de aula = dia em que alguma criança veio. Feriados e fins de semana não contam como falta.</p>

    <?php if (!$freq['alunos']): ?>
        <div class="card empty">Nenhum aluno neste período.</div>
    <?php else: ?>
        <div class="graf-grid">
            <?= RelatorioGraficos::freqPorDia($freq, $de, $ate) ?>
            <?= RelatorioGraficos::freqFaixas($freq) ?>
            <?= RelatorioGraficos::freqPorTurma($freq) ?>
        </div>

        <?php
        $porTurma = [];
        foreach ($freq['alunos'] as $a) {
            $porTurma[$a['turma']][] = $a;
        }
        ?>
        <?php foreach ($porTurma as $nome => $lista): ?>
        <div class="section-h"><span><?= e($nome) ?></span><span><?= count($lista) ?> aluno(s)</span></div>
        <div class="card list">
            <?php foreach ($lista as $a): ?>
            <a class="row" href="<?= url('alunos/' . (int) $a['id']) ?>">
                <?= avatar($a['nome'], $a['foto']) ?>
                <span class="grow">
                    <strong><?= e($a['nome']) ?><?= (int) $a['ativo'] ? '' : ' <span class="badge off">Inativo</span>' ?></strong>
                    <small><?= (int) $a['presencas'] ?> de <?= (int) $a['dias'] ?> dias · <?= (int) $a['faltas'] ?> falta(s)</small>
                    <span class="bar"><i class="<?= $pctClasse($a['pct']) ?>" style="width:<?= (int) ($a['pct'] ?? 0) ?>%"></i></span>
                </span>
                <span class="badge <?= $pctClasse($a['pct']) ?>"><?= $a['pct'] === null ? '–' : (int) $a['pct'] . '%' ?></span>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>

<?php elseif ($aba === 'saude'): ?>
    <div class="stats">
        <div class="stat red"><div class="num"><?= (int) $oc['total'] ?></div><div class="lbl">Ocorrências</div></div>
        <div class="stat"><div class="num"><?= (int) $oc['semCiente'] ?></div><div class="lbl">Sem ciente</div></div>
        <div class="stat red"><div class="num"><?= (int) $oc['febre'] ?></div><div class="lbl">Febres</div></div>
        <div class="stat sage"><div class="num"><?= (int) $med['dadas'] ?></div><div class="lbl">Doses dadas</div></div>
        <div class="stat"><div class="num"><?= (int) $med['naoDadas'] ?></div><div class="lbl">Doses não dadas</div></div>
        <div class="stat"><div class="num"><?= (int) $oc['criancas'] ?></div><div class="lbl">Crianças com ocorrência</div></div>
    </div>

    <?php if ($oc['semCiente']): ?>
    <a class="tip warn no-print" href="<?= url('ocorrencias?ciente=pendente&dias=1826') ?>"><span>✍️</span><span class="grow"><strong><?= (int) $oc['semCiente'] ?> ocorrência(s) aguardando ciente</strong><small>Toque para ver e cobrar a família</small></span><span class="chev">›</span></a>
    <?php endif; ?>

    <div class="graf-grid">
        <?= RelatorioGraficos::ocTipos($oc) ?>
        <?= RelatorioGraficos::ocPorDia($oc, $de, $ate) ?>
        <?= RelatorioGraficos::ocPorTurma($oc) ?>
        <?= RelatorioGraficos::doses($med) ?>
    </div>

    <div class="section-h"><span>Ocorrências</span><span><?= (int) $oc['total'] ?></span></div>
    <?php if (!$oc['lista']): ?>
        <div class="card empty">Nenhuma ocorrência no período.</div>
    <?php else: ?>
    <div class="card list">
        <?php foreach (array_slice($oc['lista'], 0, Relatorio::LISTA_TELA) as $o): [$rotulo, $icone] = Ocorrencia::TIPOS[$o['tipo']]; ?>
        <a class="row" href="<?= url('ocorrencias/' . (int) $o['id']) ?>">
            <span class="oc-ico t-<?= e($o['tipo']) ?>"><?= $icone ?></span>
            <span class="grow">
                <strong><?= e($o['nome']) ?> · <?= e($rotulo) ?><?= $o['temperatura'] !== null ? ' · ' . e(Ocorrencia::fmtTemperatura($o['temperatura'])) : '' ?></strong>
                <small><?= e(fmt_data($o['data_hora'])) ?> às <?= e(fmt_hora($o['data_hora'])) ?> · <?= e($o['turma']) ?> · <?= e(primeiro_nome($o['professor'])) ?></small>
                <small><?= e(mb_strimwidth((string) $o['observacao'], 0, 90, '…')) ?></small>
                <span class="badges"><span class="badge <?= (int) $o['ciente'] ? 'sage' : 'red' ?>"><?= (int) $o['ciente'] ? 'Ciente' : 'Sem ciente' ?></span></span>
            </span>
        </a>
        <?php endforeach; ?>
    </div>
    <?php if ($oc['total'] > Relatorio::LISTA_TELA): ?>
    <p class="hint">Mostrando as <?= Relatorio::LISTA_TELA ?> mais recentes de <?= (int) $oc['total'] ?>. A impressão e a planilha trazem todas.</p>
    <?php endif; ?>

    <div class="section-h"><span>Crianças com mais ocorrências</span></div>
    <div class="card list">
        <?php foreach ($oc['porAluno'] as $a): ?>
        <a class="row" href="<?= url('ocorrencias?aluno=' . (int) $a['id'] . '&dias=365') ?>">
            <?= avatar($a['nome'], $a['foto']) ?>
            <span class="grow"><strong><?= e($a['nome']) ?></strong><small><?= e($a['turma']) ?></small></span>
            <span class="badge red"><?= (int) $a['qtd'] ?></span>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="section-h"><span>Remédios não dados</span><span><?= (int) $med['naoDadas'] ?> de <?= (int) ($med['dadas'] + $med['naoDadas']) ?> dose(s)</span></div>
    <?php if (!$med['lista']): ?>
        <div class="card empty"><?= $med['dadas'] ? 'Todas as doses do período foram dadas.' : 'Nenhuma dose registrada no período.' ?></div>
    <?php else: ?>
    <div class="card list">
        <?php foreach ($med['lista'] as $d): ?>
        <a class="row" href="<?= url('medicamentos/aluno/' . (int) $d['aluno_id']) ?>">
            <span class="ico c">💊</span>
            <span class="grow">
                <strong><?= e($d['aluno']) ?> · <?= e($d['remedio']) ?></strong>
                <small><?= e(fmt_data($d['data_hora'])) ?> às <?= e(fmt_hora($d['data_hora'])) ?> · <?= e(primeiro_nome($d['por'])) ?></small>
                <?php if ($d['observacao']): ?><small>Motivo: <?= e($d['observacao']) ?></small><?php endif; ?>
            </span>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

<?php else: ?>
    <div class="stats">
        <div class="stat sage"><div class="num"><?= (int) $port['entradas'] ?></div><div class="lbl">Entradas</div></div>
        <div class="stat"><div class="num"><?= (int) $port['saidas'] ?></div><div class="lbl">Saídas</div></div>
        <div class="stat red"><div class="num"><?= count($port['forcadas']) ?></div><div class="lbl">Saídas forçadas</div></div>
    </div>
    <p class="hint"><?= (int) $port['ajustes'] ?> ajuste(s) manual(is) na chamada no período (criança sem QR ou registro corrigido).</p>

    <div class="graf-grid"><?= RelatorioGraficos::portPorDia($port, $de, $ate) ?></div>

    <div class="section-h"><span>Saídas forçadas</span></div>
    <?php if (!$port['forcadas']): ?>
        <div class="card empty">Nenhuma saída forçada no período. 👍</div>
    <?php else: ?>
    <div class="card list">
        <?php foreach ($port['forcadas'] as $f): ?>
        <a class="row" href="<?= url('alunos/' . (int) $f['aluno_id']) ?>">
            <span class="ico d">⚠️</span>
            <span class="grow">
                <strong><?= e($f['aluno']) ?></strong>
                <small><?= e(fmt_data($f['data_hora'])) ?> às <?= e(fmt_hora($f['data_hora'])) ?> · retirado(a) por <?= e($f['pessoa']) ?></small>
                <small>Liberado por <?= e($f['operador'] ? primeiro_nome($f['operador']) : '—') ?><?= $f['motivo'] ? ' · ' . e($f['motivo']) : '' ?></small>
            </span>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
<?php endif; ?>

