<a class="back" href="<?= url('') ?>">‹ Início</a>
<div class="head"><div>
    <h2 class="title">Financeiro</h2>
    <p class="sub">Mensalidades de <?= e(date('m/Y')) ?></p>
</div></div>

<div class="card">
    <p>Previsto: <strong>R$ <?= number_format((float) $resumo['previsto'], 2, ',', '.') ?></strong><br>
       Recebido: <strong>R$ <?= number_format((float) $resumo['recebido'], 2, ',', '.') ?></strong></p>
</div>
<?php if ($atrasos): ?>
<a class="tip warn" href="<?= url('financeiro/relatorio') ?>"><span>⚠️</span><span class="grow"><strong><?= (int) $atrasos ?> em atraso</strong><small>Ver quem está devendo e enviar lembretes</small></span><span class="chev">›</span></a>
<?php endif; ?>

<div class="section-h"><span>Dia a dia</span></div>
<a class="tip" href="<?= url('financeiro/cobrancas') ?>"><span>🧾</span><span class="grow"><strong>Cobranças</strong><small>Gerar o mês, dar baixa, Pix e boleto</small></span><span class="chev">›</span></a>
<a class="tip" href="<?= url('financeiro/relatorio') ?>"><span>📊</span><span class="grow"><strong>Inadimplência</strong><small>Previsto x recebido e lembretes</small></span><span class="chev">›</span></a>

<div class="section-h"><span>Configuração</span></div>
<a class="tip" href="<?= url('financeiro/planos') ?>"><span>💰</span><span class="grow"><strong>Planos</strong><small>Valores das mensalidades</small></span><span class="chev">›</span></a>
<a class="tip" href="<?= url('financeiro/contratos') ?>"><span>📄</span><span class="grow"><strong>Contratos</strong><small>Responsável financeiro e vencimento</small></span><span class="chev">›</span></a>
<a class="tip" href="<?= url('financeiro/encargos') ?>"><span>⚙️</span><span class="grow"><strong>Multa e juros</strong><small>Encargos por atraso</small></span><span class="chev">›</span></a>
