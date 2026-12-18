<a class="back" href="<?= url('financeiro') ?>">‹ Financeiro</a>
<div class="head"><div><h2 class="title">Inadimplência</h2></div></div>

<form class="card" method="get" action="<?= url('financeiro/relatorio') ?>">
    <label>Mês <input type="month" name="mes" value="<?= e($comp) ?>" required></label>
    <button class="btn-sm secondary" type="submit">Ver</button>
    <p>Previsto: <strong>R$ <?= number_format((float) $resumo['previsto'], 2, ',', '.') ?></strong><br>
       Recebido: <strong>R$ <?= number_format((float) $resumo['recebido'], 2, ',', '.') ?></strong></p>
</form>

<form method="post" action="<?= url('financeiro/lembretes') ?>">
    <?= csrf_field() ?>
    <button class="btn" type="submit">Enviar lembretes (atrasadas e a vencer)</button>
</form>

<?php if (!$devedores): ?><div class="card empty">Nenhuma cobrança atrasada.</div><?php endif; ?>
<?php foreach ($devedores as $d): ?>
<div class="card">
    <strong><?= e($d['responsavel']) ?></strong>
    <p class="sub"><?= e($d['aluno']) ?> · <?= (int) $d['qtd'] ?> em atraso · R$ <?= number_format((float) $d['total'], 2, ',', '.') ?> · desde <?= date('d/m/Y', strtotime($d['desde'])) ?><?= $d['telefone'] ? ' · ' . e($d['telefone']) : '' ?></p>
</div>
<?php endforeach; ?>
