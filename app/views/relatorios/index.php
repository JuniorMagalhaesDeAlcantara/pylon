<?php
$link = fn (array $extra = []): string => url('relatorios?' . http_build_query(array_filter($extra + $q + ['aba' => $aba])));
$pctClasse = fn (?int $p): string => $p === null ? 'off' : ($p < Relatorio::FREQ_MINIMA ? 'red' : ($p >= 90 ? 'sage' : ''));
$nomeTurma = $turma ? ($turmas[$turma] ?? '') : 'Todas as turmas';
?>
<div class="head">
    <div>
        <h2 class="title">Relatórios</h2>
        <p class="sub"><?= e(fmt_data($de)) ?> a <?= e(fmt_data($ate)) ?> · <?= e($nomeTurma) ?></p>
    </div>
    <button class="btn-sm secondary no-print" type="button" onclick="window.print()">🖨️ Imprimir</button>
</div>

<div class="tabs no-print">
    <?php foreach ($atalhos as $rotulo => [$aDe, $aAte]): ?>
    <a class="tab <?= $aDe === $de && $aAte === $ate ? 'on' : '' ?>" href="<?= e($link(['de' => $aDe, 'ate' => $aAte])) ?>"><?= e($rotulo) ?></a>
    <?php endforeach; ?>
</div>

<form class="filters no-print" method="get" action="<?= url('relatorios') ?>">
    <input type="hidden" name="aba" value="<?= e($aba) ?>">
    <div class="line rel-datas">
        <label>De<input type="date" name="de" value="<?= e($de) ?>" max="<?= e(date('Y-m-d')) ?>"></label>
        <label>Até<input type="date" name="ate" value="<?= e($ate) ?>" max="<?= e(date('Y-m-d')) ?>"></label>
    </div>
    <div class="line">
        <select name="turma" aria-label="Turma">
            <option value="0">Todas as turmas</option>
            <?php foreach ($turmas as $id => $nome): ?>
            <option value="<?= (int) $id ?>" <?= selected($turma === $id) ?>><?= e($nome) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn-sm" type="submit">Ver</button>
    </div>
</form>

<div class="tabs rel-abas no-print">
    <?php foreach ($abas as $chave => $rotulo): ?>
    <a class="tab <?= $chave === $aba ? 'on' : '' ?>" href="<?= e($link(['aba' => $chave])) ?>"><?= e($rotulo) ?></a>
    <?php endforeach; ?>
</div>
<h3 class="print-only"><?= e($abas[$aba]) ?></h3>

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
        <div class="actions no-print" style="margin:0 0 4px">
            <a class="btn-sm secondary" href="<?= e(url('relatorios/csv?' . http_build_query(array_filter($q)))) ?>">⬇️ Baixar planilha</a>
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
        <div class="stat sage"><div class="num"><?= (int) $med['dadas'] ?></div><div class="lbl">Doses dadas</div></div>
    </div>

    <?php if ($oc['semCiente']): ?>
    <a class="tip warn no-print" href="<?= url('ocorrencias?ciente=pendente&dias=1826') ?>"><span>✍️</span><span class="grow"><strong><?= (int) $oc['semCiente'] ?> ocorrência(s) aguardando ciente</strong><small>Toque para ver e cobrar a família</small></span><span class="chev">›</span></a>
    <?php endif; ?>

    <div class="section-h"><span>Ocorrências por tipo</span></div>
    <?php if (!$oc['porTipo']): ?>
        <div class="card empty">Nenhuma ocorrência no período.</div>
    <?php else: $maior = max($oc['porTipo']); ?>
    <div class="card list">
        <?php foreach ($oc['porTipo'] as $tipo => $qtd): [$rotulo, $icone] = Ocorrencia::TIPOS[$tipo]; ?>
        <div class="row">
            <span class="oc-ico t-<?= e($tipo) ?>"><?= $icone ?></span>
            <span class="grow"><strong><?= e($rotulo) ?></strong><span class="bar"><i class="red" style="width:<?= (int) round($qtd / $maior * 100) ?>%"></i></span></span>
            <strong><?= (int) $qtd ?></strong>
        </div>
        <?php endforeach; ?>
    </div>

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

    <div class="section-h"><span>Remédios não dados</span><span><?= (int) $med['naoDadas'] ?></span></div>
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

<p class="hint print-only">Gerado pelo Pylon em <?= date('d/m/Y H:i') ?>.</p>
