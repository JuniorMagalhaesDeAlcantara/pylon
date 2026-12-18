<a class="back" href="<?= url('cadastros') ?>">‹ Cadastros</a>
<div class="head"><div>
    <h2 class="title">Cobranças</h2>
    <p class="sub">Mensalidades de <?= e(substr($comp, 5) . '/' . substr($comp, 0, 4)) ?></p>
</div></div>

<form class="card" method="get" action="<?= url('financeiro/cobrancas') ?>">
    <label>Mês <input type="month" name="mes" value="<?= e($comp) ?>" required></label>
    <button class="btn-sm secondary" type="submit">Ver</button>
</form>
<form method="post" action="<?= url('financeiro/cobrancas/gerar') ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="mes" value="<?= e($comp) ?>">
    <button class="btn" type="submit">Gerar mensalidades do mês</button>
</form>

<?php if (!$cobrancas): ?><div class="card empty">Nenhuma cobrança neste mês.</div><?php endif; ?>
<?php foreach ($cobrancas as $c):
    $atrasada = $c['status'] === 'aberta' && $c['vencimento'] < date('Y-m-d');
    $acao = url('financeiro/cobrancas/' . (int) $c['id']); ?>
<div class="card">
    <strong><?= e($c['aluno']) ?></strong>
    <p class="sub"><?= e($c['responsavel']) ?> · R$ <?= number_format((float) $c['valor'], 2, ',', '.') ?> · vence <?= date('d/m', strtotime($c['vencimento'])) ?> · <b><?= $atrasada ? 'Atrasada' : ucfirst($c['status']) ?></b></p>
    <?php if ($c['status'] === 'aberta'): ?>
    <?php if ($c['gateway_url']): ?>
    <p><a href="<?= e($c['gateway_url']) ?>" target="_blank" rel="noopener">Abrir link de pagamento</a></p>
    <?php elseif (env('FIN_GATEWAY', '') === 'asaas'): ?>
    <form method="post" action="<?= $acao ?>/emitir"><?= csrf_field() ?><button class="btn-sm" type="submit">Gerar Pix/boleto</button></form>
    <?php endif; ?>
    <details>
        <summary>Dar baixa</summary>
        <form method="post" action="<?= $acao ?>/baixa">
            <?= csrf_field() ?><input type="hidden" name="mes" value="<?= e($comp) ?>">
            <label>Valor recebido <input type="text" name="valor" inputmode="decimal" value="<?= number_format((float) $c['valor'], 2, ',', '') ?>" required></label>
            <label>Data <input type="date" name="data" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required></label>
            <label>Forma <select name="forma"><?php foreach (FinCobranca::FORMAS as $k => $n): ?><option value="<?= $k ?>"><?= e($n) ?></option><?php endforeach; ?></select></label>
            <button class="btn" type="submit">Confirmar pagamento</button>
        </form>
    </details>
    <?php endif; ?>
    <?php if ($c['status'] !== 'cancelada'): $op = $c['status'] === 'paga' ? 'estornar' : 'cancelar'; ?>
    <details>
        <summary><?= $op === 'estornar' ? 'Estornar baixa' : 'Cancelar cobrança' ?></summary>
        <form method="post" action="<?= $acao . '/' . $op ?>">
            <?= csrf_field() ?><input type="hidden" name="mes" value="<?= e($comp) ?>">
            <button class="btn-sm secondary" type="submit">Confirmar</button>
        </form>
    </details>
    <?php endif; ?>
</div>
<?php endforeach; ?>
