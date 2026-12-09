<?php
$voltarUrl = $voltar === 'aluno' ? 'medicamentos/aluno/' . (int) $med['aluno_id'] : 'medicamentos';
$ausente = $estado['estado'] === 'ausente';
?>
<a class="back" href="<?= url($voltarUrl) ?>">‹ Voltar</a>
<h2 class="title">Registrar dose</h2>
<p class="sub">💊 <?= e($med['nome']) ?><?= $med['dosagem'] ? ' · ' . e($med['dosagem']) : '' ?> · <?= e($med['aluno']) ?></p>
<?php require __DIR__ . '/../ficha/_alerta.php'; ?>

<?php if (!$med['ativo']): ?>
    <div class="card empty">Este tratamento está encerrado.</div>
<?php elseif ($ausente): ?>
    <div class="card empty"><?= e(primeiro_nome($med['aluno'])) ?> consta como ausente hoje. Confirme a presença na <a href="<?= url('chamada') ?>"><u>Chamada</u></a> antes de registrar a dose.</div>
<?php else: ?>
<form method="post" action="<?= url('medicamentos/' . (int) $med['id'] . '/administrar') ?>" class="card">
    <?= csrf_field() ?>
    <input type="hidden" name="voltar" value="<?= e($voltar) ?>">
    <?php if ($med['observacoes']): ?><p class="hint" style="margin-top:0;white-space:pre-line">⚠️ <?= e($med['observacoes']) ?></p><?php endif; ?>

    <div class="opts pick">
        <label class="pick-i"><input type="radio" name="resultado" value="sim" <?= checked($old['resultado'] === 'sim') ?>><span class="opt">✅ Administrado</span></label>
        <label class="pick-i"><input type="radio" name="resultado" value="nao" <?= checked($old['resultado'] === 'nao') ?>><span class="opt">🚫 Não administrado</span></label>
    </div>

    <label for="observacao">Observação <small style="font-weight:600;color:var(--mut)">(obrigatória se não foi administrado)</small></label>
    <input id="observacao" name="observacao" maxlength="255" value="<?= e($old['observacao']) ?>" placeholder="Ex.: a criança vomitou · recusou">
    <p class="hint">A hora e quem registrou ficam guardados. Os responsáveis são avisados.</p>

    <button class="btn" type="submit">Registrar</button>
</form>
<?php endif; ?>
