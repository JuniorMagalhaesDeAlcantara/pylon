<?php
// Uma linha de remédio (pendente ou já registrado). $m['aluno'] vem da chamada de hoje.
$linha = static function (array $m): string {
    ob_start(); ?>
    <div class="row med-row">
        <span class="grow">
            <strong><?= e($m['nome']) ?><?= $m['dosagem'] ? ' · ' . e($m['dosagem']) : '' ?></strong>
            <small><?= e($m['aluno']['nome']) ?> · <?= e($m['aluno']['turma']) ?></small>
            <small><?= $m['horario'] ? 'Horário: ' . e($m['horario']) : 'Se necessário (sem horário fixo)' ?></small>
            <?php if ($m['observacoes']): ?><small>⚠️ <?= e(mb_strimwidth($m['observacoes'], 0, 90, '…')) ?></small><?php endif; ?>
            <?php foreach ($m['administracoes'] as $x): ?>
            <small><?= (int) $x['administrado'] === 1 ? '✅ Administrado' : '🚫 Não administrado' ?> às <?= e(fmt_hora($x['data_hora'])) ?> por <?= e(primeiro_nome($x['por'])) ?><?= $x['observacao'] ? ' · ' . e($x['observacao']) : '' ?></small>
            <?php endforeach; ?>
        </span>
        <div class="acoes">
            <?php if ($m['atrasado']): ?><span class="badge red">Atrasado</span><?php endif; ?>
            <form method="post" action="<?= url('medicamentos/' . (int) $m['id'] . '/administrar') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="resultado" value="sim">
                <input type="hidden" name="voltar" value="hoje">
                <button class="btn-sm" type="submit"><?= $m['status'] === 'pendente' ? 'Administrado ✓' : 'Outra dose ✓' ?></button>
            </form>
            <a class="btn-sm secondary" href="<?= url('medicamentos/' . (int) $m['id'] . '/administrar?voltar=hoje') ?>">Não deu</a>
        </div>
    </div>
    <?php return (string) ob_get_clean();
};
?>
<h2 class="title">Medicamentos de hoje</h2>
<p class="sub"><?= e(fmt_data($hoje)) ?> · só de quem está na creche</p>

<div class="stats">
    <div class="stat red"><div class="num"><?= count($pendentes) ?></div><div class="lbl">Para dar</div></div>
    <div class="stat sage"><div class="num"><?= count(array_filter($feitos, fn ($m) => $m['status'] === 'administrado')) ?></div><div class="lbl">Administrados</div></div>
    <div class="stat"><div class="num"><?= count(array_filter($feitos, fn ($m) => $m['status'] === 'nao_administrado')) ?></div><div class="lbl">Não dados</div></div>
</div>

<?php if (count($turmas) > 1): ?>
<form class="filters" method="get" action="<?= url('medicamentos') ?>">
    <div class="line">
        <select name="turma" aria-label="Turma">
            <option value="0">Todas as turmas</option>
            <?php foreach ($turmas as $tid => $nome): ?><option value="<?= (int) $tid ?>" <?= selected($turma === $tid) ?>><?= e($nome) ?></option><?php endforeach; ?>
        </select>
        <button class="btn-sm" type="submit">Ver</button>
    </div>
</form>
<?php endif; ?>

<?php if (!$pendentes && !$feitos): ?>
    <div class="card empty">Nenhum medicamento para hoje.<?= $ocultos ? ' (' . (int) $ocultos . ' de aluno(s) ausente(s))' : '' ?></div>
<?php endif; ?>

<?php if ($pendentes): ?>
<div class="section-h"><span>Para dar</span><span><?= count($pendentes) ?></span></div>
<div class="card list"><?php foreach ($pendentes as $m) { echo $linha($m); } ?></div>
<?php endif; ?>

<?php if ($feitos): ?>
<div class="section-h"><span>Já registrados</span><span><?= count($feitos) ?></span></div>
<div class="card list"><?php foreach ($feitos as $m) { echo $linha($m); } ?></div>
<?php endif; ?>

<?php if ($ocultos && ($pendentes || $feitos)): ?><p class="hint"><?= (int) $ocultos ?> medicamento(s) de aluno(s) ausente(s) hoje não aparecem aqui.</p><?php endif; ?>
<p class="hint">Cadastre, edite ou encerre medicamentos no perfil de cada aluno (botão Medicamentos).</p>
