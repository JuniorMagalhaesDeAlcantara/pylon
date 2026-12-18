<a class="back" href="<?= url('') ?>">‹ Início</a>
<div class="head"><div><h2 class="title">Minhas mensalidades</h2></div></div>

<?php if (!$cobrancas): ?><div class="card empty">Nenhuma mensalidade no seu nome.</div><?php endif; ?>
<?php foreach ($cobrancas as $c):
    $status = $c['status'] === 'paga' ? 'Paga' : ($c['vencimento'] < date('Y-m-d') ? 'Atrasada' : 'Em aberto'); ?>
<div class="card">
    <strong><?= e($c['aluno']) ?> · <?= e(substr($c['competencia'], 5) . '/' . substr($c['competencia'], 0, 4)) ?></strong>
    <p class="sub">R$ <?= number_format((float) $c['valor'], 2, ',', '.') ?> · vence <?= date('d/m/Y', strtotime($c['vencimento'])) ?> · <b><?= $status ?></b></p>
    <?php if ($c['status'] === 'aberta' && $c['gateway_url']): ?>
    <a class="btn" href="<?= e($c['gateway_url']) ?>" target="_blank" rel="noopener">Pagar com Pix ou boleto</a>
    <?php endif; ?>
</div>
<?php endforeach; ?>
