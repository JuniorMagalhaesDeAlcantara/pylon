<a class="back" href="<?= url('financeiro') ?>">‹ Financeiro</a>
<div class="head"><div>
    <h2 class="title">Multa e juros</h2>
    <p class="sub">Use o que está no contrato da escola (até 2% e 1% ao mês)</p>
</div></div>
<form class="card" method="post" action="<?= url('financeiro/encargos') ?>">
    <?= csrf_field() ?>
    <label>Multa por atraso (%) <input type="text" name="multa" inputmode="decimal" value="<?= number_format((float) $config['multa'], 2, ',', '') ?>" required></label>
    <label>Juros ao mês (%) <input type="text" name="juros" inputmode="decimal" value="<?= number_format((float) $config['juros_mes'], 2, ',', '') ?>" required></label>
    <button class="btn" type="submit">Salvar</button>
</form>
