<?php if ($filtroAluno): ?><a class="back" href="<?= url('alunos/' . (int) $filtroAluno['id']) ?>">‹ <?= e($filtroAluno['nome']) ?></a><?php endif; ?>
<h2 class="title">Ocorrências</h2>
<p class="sub"><?= $filtroAluno ? e($filtroAluno['nome']) . ' · ' : '' ?><?= e(mb_strtolower($periodos[$dias])) ?></p>

<?php if ($podeCriar): ?>
<div class="actions" style="margin:0 0 14px"><a class="btn-sm" href="<?= url('ocorrencias/novo' . ($filtroAluno ? '?aluno=' . (int) $filtroAluno['id'] : '')) ?>">+ Registrar ocorrência</a></div>
<?php endif; ?>

<form class="filters" method="get" action="<?= url('ocorrencias') ?>">
    <?php if ($filtroAluno): ?><input type="hidden" name="aluno" value="<?= (int) $filtroAluno['id'] ?>"><?php endif; ?>
    <div class="line">
        <select name="dias" aria-label="Período">
            <?php foreach ($periodos as $p => $nomePeriodo): ?><option value="<?= (int) $p ?>" <?= selected($dias === $p) ?>><?= e($nomePeriodo) ?></option><?php endforeach; ?>
        </select>
        <?php if (count($turmas) > 1 && !$filtroAluno): ?>
        <select name="turma" aria-label="Turma">
            <option value="0">Todas as turmas</option>
            <?php foreach ($turmas as $tid => $nome): ?><option value="<?= (int) $tid ?>" <?= selected($turma === $tid) ?>><?= e($nome) ?></option><?php endforeach; ?>
        </select>
        <?php endif; ?>
        <select name="ciente" aria-label="Ciente">
            <option value="">Com e sem ciente</option>
            <option value="pendente" <?= selected($semCiente) ?>>Aguardando ciente</option>
        </select>
        <button class="btn-sm" type="submit">Ver</button>
    </div>
</form>

<?php if (!$itens): ?>
    <div class="card empty">Nenhuma ocorrência neste período. 🎉</div>
<?php else: ?>
<?php $diaAtual = null; ?>
<?php foreach ($itens as $o): ?>
    <?php $dia = substr($o['data_hora'], 0, 10); ?>
    <?php if ($dia !== $diaAtual): ?>
        <?php if ($diaAtual !== null): ?></div><?php endif; ?>
        <div class="section-h"><span><?= $dia === date('Y-m-d') ? 'Hoje' : e(fmt_data($dia)) ?></span></div>
        <div class="card list">
        <?php $diaAtual = $dia; ?>
    <?php endif; ?>
    <a class="row" href="<?= url('ocorrencias/' . (int) $o['id']) ?>">
        <span class="oc-ico t-<?= e($o['tipo']) ?>"><?= Ocorrencia::TIPOS[$o['tipo']][1] ?></span>
        <span class="grow">
            <strong><?= e(primeiro_nome($o['aluno'])) ?> · <?= e(Ocorrencia::TIPOS[$o['tipo']][0]) ?><?= $o['temperatura'] !== null ? ' ' . e(Ocorrencia::fmtTemperatura($o['temperatura'])) : '' ?></strong>
            <small><?= e(mb_strimwidth($o['observacao'], 0, 70, '…')) ?></small>
            <small><?= e(fmt_hora($o['data_hora'])) ?> · <?= e($o['turma']) ?> · <?= e(primeiro_nome($o['professor'])) ?></small>
            <span class="badges"><?= $o['ciente'] ? '<span class="badge sage">✓ Ciente</span>' : '<span class="badge coral">Aguardando ciente</span>' ?></span>
        </span>
        <span class="chev">›</span>
    </a>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php if ($pagina > 1 || $temMais): ?>
<?php $q = ['dias' => $dias, 'turma' => $turma, 'ciente' => $semCiente ? 'pendente' : '', 'aluno' => $filtroAluno ? (int) $filtroAluno['id'] : 0]; ?>
<div class="pager">
    <?php if ($pagina > 1): ?><a class="btn-sm secondary" href="<?= e(url('ocorrencias?' . http_build_query($q + ['p' => $pagina - 1]))) ?>">‹ Mais recentes</a><?php else: ?><span></span><?php endif; ?>
    <?php if ($temMais): ?><a class="btn-sm secondary" href="<?= e(url('ocorrencias?' . http_build_query($q + ['p' => $pagina + 1]))) ?>">Mais antigas ›</a><?php endif; ?>
</div>
<?php endif; ?>
