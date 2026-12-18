<?php
$brl = static fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
$pct = (float) $resumo['previsto'] > 0 ? round($resumo['recebido'] / $resumo['previsto'] * 100) : 0;
$q = 'mes=' . urlencode($comp);
$cards = [
    ['',     'Esperado',   $brl($resumo['previsto']),  (int) $resumo['qtd'] . ' cobrança(s)',                       ''],
    ['sage', 'Recebido',   $brl($resumo['recebido']),  $pct . '% do esperado · ' . (int) $resumo['qtd_pagas'] . ' paga(s)', '&status=paga'],
    ['',     'A receber',  $brl($resumo['a_vencer']),  'Ainda no prazo',                                            '&status=avencer'],
    ['red',  'Atrasado',   $brl($resumo['atrasado']),  (int) $resumo['qtd_atrasadas'] . ' em atraso',               '&status=atrasada'],
];
?>
<a class="back" href="<?= url('') ?>">‹ Início</a>
<div class="head"><div><h2 class="title">Financeiro</h2></div></div>

<form class="card" method="get" action="<?= url('financeiro') ?>">
    <label>Mês <input type="month" name="mes" value="<?= e($comp) ?>" required onchange="this.form.submit()"></label>
    <noscript><button class="btn-sm" type="submit">Ver</button></noscript>
</form>

<div class="stats" style="grid-template-columns:1fr 1fr">
<?php foreach ($cards as [$cor, $rotulo, $valor, $nota, $filtro]): ?>
    <a class="stat <?= $cor ?>" href="<?= url('financeiro/cobrancas?' . $q . $filtro) ?>" style="display:block;color:inherit">
        <div class="num" style="font-size:22px"><?= e($valor) ?></div>
        <div class="lbl"><?= e($rotulo) ?></div>
        <div class="lbl" style="font-weight:600;opacity:.85"><?= e($nota) ?></div>
    </a>
<?php endforeach; ?>
</div>

<div class="section-h"><span>Atalhos</span></div>
<a class="tip" href="<?= url('financeiro/cobrancas?' . $q) ?>"><span>🧾</span><span class="grow"><strong>Cobranças</strong><small>Gerar o mês, filtrar, dar baixa, Pix e boleto</small></span><span class="chev">›</span></a>
<a class="tip" href="<?= url('financeiro/relatorio?' . $q) ?>"><span>📊</span><span class="grow"><strong>Inadimplência</strong><small>Quem está devendo e lembretes</small></span><span class="chev">›</span></a>
<a class="tip" href="<?= url('financeiro/planos') ?>"><span>💰</span><span class="grow"><strong>Planos</strong><small>Valores das mensalidades</small></span><span class="chev">›</span></a>
<a class="tip" href="<?= url('financeiro/contratos') ?>"><span>📄</span><span class="grow"><strong>Contratos</strong><small>Responsável financeiro e vencimento</small></span><span class="chev">›</span></a>
<a class="tip" href="<?= url('financeiro/encargos') ?>"><span>⚙️</span><span class="grow"><strong>Multa e juros</strong><small>Encargos por atraso</small></span><span class="chev">›</span></a>

<div class="section-h"><span>Relatório (planilha CSV)</span></div>
<form class="card" method="get" action="<?= url('financeiro/exportar') ?>">
    <label>Período
        <select name="mes">
            <option value="<?= e($comp) ?>">Só <?= e(substr($comp, 5) . '/' . substr($comp, 0, 4)) ?></option>
            <option value="">Geral (todos os meses)</option>
        </select>
    </label>
    <label>Plano
        <select name="plano"><option value="">Todos</option><?php foreach ($planos as $pl): ?><option value="<?= (int) $pl['id'] ?>"><?= e($pl['nome']) ?></option><?php endforeach; ?></select>
    </label>
    <label>Situação
        <select name="status"><?php foreach (FinCobranca::STATUS as $k => $n): ?><option value="<?= $k ?>"><?= e($n) ?></option><?php endforeach; ?></select>
    </label>
    <button class="btn" type="submit">Baixar relatório</button>
</form>
