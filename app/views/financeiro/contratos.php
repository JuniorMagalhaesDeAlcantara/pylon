<a class="back" href="<?= url('financeiro') ?>">‹ Financeiro</a>
<div class="head"><div>
    <h2 class="title">Contratos</h2>
    <p class="sub">Quem paga, qual plano e quando vence</p>
</div></div>

<?php if ($erro): ?><div class="flash flash-erro" role="alert"><?= e($erro) ?></div><?php endif; ?>

<form class="card" method="post" action="<?= url('financeiro/contratos') ?>">
    <?= csrf_field() ?>
    <label>Criança e responsável financeiro
        <select name="vinculo" required>
            <option value="">Escolha…</option>
            <?php foreach ($vinculos as $v): ?>
            <option value="<?= (int) $v['id'] ?>"><?= e($v['aluno']) ?> (<?= e($v['responsavel']) ?>)</option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Plano
        <select name="plano" required>
            <option value="">Escolha…</option>
            <?php foreach ($planos as $p): if (!$p['ativo']) continue; ?>
            <option value="<?= (int) $p['id'] ?>"><?= e($p['nome']) ?> (R$ <?= number_format((float) $p['valor'], 2, ',', '.') ?>)</option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Desconto (R$) <input type="text" name="desconto" inputmode="decimal" value="0,00"></label>
    <label>Dia do vencimento <input type="number" name="dia" min="1" max="28" value="10" required></label>
    <label>Início <input type="date" name="inicio" value="<?= date('Y-m-d') ?>" required></label>
    <button class="btn" type="submit">Criar contrato</button>
</form>

<?php foreach ($contratos as $c): ?>
<div class="card">
    <strong><?= e($c['aluno']) ?></strong>
    <p class="sub"><?= e($c['responsavel']) ?> · <?= e($c['plano']) ?> · R$ <?= number_format($c['valor'] - $c['desconto'], 2, ',', '.') ?> · vence dia <?= (int) $c['dia_vencimento'] ?><?= $c['fim'] ? ' · encerrado em ' . date('d/m/Y', strtotime($c['fim'])) : '' ?></p>
    <?php if (!$c['fim']): ?>
    <details>
        <summary>Encerrar contrato</summary>
        <form method="post" action="<?= url('financeiro/contratos/' . (int) $c['id'] . '/encerrar') ?>">
            <?= csrf_field() ?>
            <button class="btn-sm secondary" type="submit">Confirmar encerramento hoje</button>
        </form>
    </details>
    <?php endif; ?>
</div>
<?php endforeach; ?>
