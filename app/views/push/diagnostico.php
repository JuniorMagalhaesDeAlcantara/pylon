<?php
$ico = ['ok' => '✅', 'aviso' => '⚠️', 'erro' => '❌'];
$erros = count(array_filter($itens, fn ($i) => $i[0] === 'erro'));
?>
<a class="back" href="<?= url('cadastros') ?>">‹ Cadastros</a>
<h2 class="title">Avisos no celular</h2>
<p class="sub">Diagnóstico do push neste servidor<?= $erros ? " · $erros problema(s)" : ' · tudo certo do lado do servidor' ?></p>

<div class="card list">
    <?php foreach ($itens as [$st, $msg, $como]): ?>
    <div class="row diag-<?= e($st) ?>">
        <span class="diag-ico" aria-hidden="true"><?= $ico[$st] ?></span>
        <span class="grow"><strong><?= e($msg) ?></strong><?php if ($como !== ''): ?><small><?= e($como) ?></small><?php endif; ?></span>
    </div>
    <?php endforeach; ?>
</div>

<div class="section-h"><span>Celulares inscritos</span><span><?= count($aparelhos) ?></span></div>
<?php if (!$aparelhos): ?>
    <div class="card empty">Nenhum celular inscrito. Peça a um responsável para abrir o app com https, ir em Avisos → ⚙ Preferências e tocar em “Ativar neste aparelho”.</div>
<?php else: ?>
<div class="card list">
    <?php foreach ($aparelhos as $a): ?>
    <div class="row">
        <?= avatar($a['nome'], null, 'usuarios') ?>
        <span class="grow">
            <strong><?= e($a['nome']) ?></strong>
            <small><?= e(Push::aparelho($a['user_agent'])) ?> · inscrito <?= e(fmt_data($a['criado_em'])) ?></small>
            <small>Último envio: <?= $a['ultimo_envio'] ? e(fmt_data($a['ultimo_envio']) . ' ' . fmt_hora($a['ultimo_envio'])) : 'nunca' ?><?= (int) $a['falhas'] ? ' · ' . (int) $a['falhas'] . ' falha(s)' : '' ?></small>
        </span>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ($responsaveis): ?>
<form class="card" method="post" action="<?= url('push/diagnostico/teste') ?>">
    <?= csrf_field() ?>
    <h3>Mandar um teste</h3>
    <label for="usuario_id" style="margin-top:0">Para os celulares de</label>
    <select id="usuario_id" name="usuario_id" required>
        <option value="">Escolha o responsável…</option>
        <?php foreach ($responsaveis as $r): ?><option value="<?= (int) $r['id'] ?>"><?= e($r['nome']) ?></option><?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Enviar teste</button>
</form>
<?php endif; ?>

<div class="section-h"><span>Últimos registros (push.log)</span></div>
<?php if (!$log): ?>
    <div class="card empty">Ainda vazio. Ele passa a registrar cada tentativa de ativar no celular e cada envio.</div>
<?php else: ?>
<div class="card"><pre class="diag-log"><?= e(implode("\n", $log)) ?></pre></div>
<?php endif; ?>
