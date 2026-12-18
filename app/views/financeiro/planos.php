<a class="back" href="<?= url('financeiro') ?>">‹ Financeiro</a>
<div class="head"><div>
    <h2 class="title">Planos</h2>
    <p class="sub">Valores das mensalidades</p>
</div></div>

<?php if ($erro): ?><div class="flash flash-erro" role="alert"><?= e($erro) ?></div><?php endif; ?>

<form class="card" method="post" action="<?= url('financeiro/planos') ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) ($plano['id'] ?? 0) ?>">
    <label>Nome
        <input type="text" name="nome" maxlength="80" required value="<?= e($plano['nome'] ?? '') ?>">
    </label>
    <label>Valor mensal (R$)
        <input type="text" name="valor" inputmode="decimal" required
               value="<?= isset($plano['valor']) ? number_format((float) $plano['valor'], 2, ',', '') : '' ?>">
    </label>
    <button class="btn" type="submit"><?= empty($plano['id']) ? 'Criar plano' : 'Salvar alterações' ?></button>
</form>

<?php foreach ($planos as $p): ?>
<div class="card">
    <strong><?= e($p['nome']) ?></strong>
    <p class="sub">R$ <?= number_format((float) $p['valor'], 2, ',', '.') ?><?= $p['ativo'] ? '' : ' · desativado' ?></p>
    <a class="btn-sm secondary" href="<?= url('financeiro/planos?editar=' . (int) $p['id']) ?>">Editar</a>
    <form method="post" action="<?= url('financeiro/planos/' . (int) $p['id'] . '/ativo') ?>">
        <?= csrf_field() ?>
        <button class="btn-sm secondary" type="submit"><?= $p['ativo'] ? 'Desativar' : 'Reativar' ?></button>
    </form>
</div>
<?php endforeach; ?>
