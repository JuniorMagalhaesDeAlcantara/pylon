<a class="back" href="<?= url('financeiro') ?>">‹ Financeiro</a>
<div class="head"><div>
    <h2 class="title">Cobranças</h2>
    <p class="sub">Mensalidades de <?= e(substr($comp, 5) . '/' . substr($comp, 0, 4)) ?></p>
</div></div>

<form class="card" method="get" action="<?= url('financeiro/cobrancas') ?>">
    <label>Mês <input type="month" name="mes" value="<?= e($comp) ?>" required></label>
    <label>Situação
        <select name="status"><?php foreach (FinCobranca::STATUS as $k => $n): ?><option value="<?= $k ?>"<?= $f['status'] === $k ? ' selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?></select>
    </label>
    <label>Plano
        <select name="plano"><option value="">Todos</option><?php foreach ($planos as $pl): ?><option value="<?= (int) $pl['id'] ?>"<?= (int) $f['plano'] === (int) $pl['id'] ? ' selected' : '' ?>><?= e($pl['nome']) ?></option><?php endforeach; ?></select>
    </label>
    <label>Buscar aluno ou responsável <input type="search" name="q" maxlength="60" value="<?= e($f['q']) ?>"></label>
    <button class="btn-sm" type="submit">Filtrar</button>
    <?php if ($f['status'] !== '' || $f['plano'] || $f['q'] !== ''): ?><a class="btn-sm secondary" href="<?= url('financeiro/cobrancas?mes=' . $comp) ?>">Limpar</a><?php endif; ?>
    <p class="sub"><?= count($cobrancas) ?> cobrança(s)</p>
</form>
<form method="post" action="<?= url('financeiro/cobrancas/gerar') ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="mes" value="<?= e($comp) ?>">
    <button class="btn" type="submit">Gerar mensalidades do mês</button>
</form>

<details class="card">
    <summary>Nova cobrança avulsa</summary>
    <form method="post" action="<?= url('financeiro/cobrancas/avulsa') ?>">
        <?= csrf_field() ?><input type="hidden" name="mes" value="<?= e($comp) ?>">
        <label>Contrato <select name="contrato" required><?php foreach ($contratos as $ct): ?><option value="<?= (int) $ct['id'] ?>"><?= e($ct['aluno']) ?> (<?= e($ct['responsavel']) ?>)</option><?php endforeach; ?></select></label>
        <label>Descrição <input type="text" name="descricao" maxlength="120" placeholder="Matrícula, material, hora extra…" required></label>
        <label>Valor (R$) <input type="text" name="valor" inputmode="decimal" required></label>
        <label>Vencimento <input type="date" name="vencimento" min="<?= date('Y-m-d') ?>" required></label>
        <button class="btn" type="submit">Criar cobrança</button>
    </form>
</details>

<?php if (!$cobrancas): ?><div class="card empty">Nenhuma cobrança encontrada.</div><?php endif; ?>
<?php
$hoje = date('Y-m-d');
$abertas = array_column(array_filter($cobrancas, fn ($c) => $c['status'] === 'aberta'), 'id');
$ctx = '<input type="hidden" name="mes" value="' . e($comp) . '"><input type="hidden" name="status" value="' . e($f['status']) . '"><input type="hidden" name="plano" value="' . (int) $f['plano'] . '"><input type="hidden" name="q" value="' . e($f['q']) . '">';
if ($abertas): ?>
<form method="post" action="<?= url('financeiro/cobrancas/lembrar') ?>" onsubmit="return confirm('Enviar lembrete a <?= count($abertas) ?> cobrança(s) em aberto desta lista?')">
    <?= csrf_field() ?><?= $ctx ?>
    <?php foreach ($abertas as $aid): ?><input type="hidden" name="ids[]" value="<?= (int) $aid ?>"><?php endforeach; ?>
    <button class="btn" type="submit">🔔 Enviar lembrete (<?= count($abertas) ?> em aberto)</button>
</form>
<?php endif; ?>
<?php foreach ($cobrancas as $c):
    // cor e rótulo da situação: pago verde, em dia azul, vence hoje amarelo, vencida vermelho
    if ($c['status'] === 'paga')          { $cor = '#12A67E'; $bg = 'var(--mints)'; $tx = 'var(--mintt)'; $rot = 'Paga'; }
    elseif ($c['status'] === 'cancelada') { $cor = '#A8B6CC'; $bg = '#EEF2F7';      $tx = 'var(--mut)';   $rot = 'Cancelada'; }
    elseif ($c['vencimento'] < $hoje) {
        $dias = (int) floor((strtotime($hoje) - strtotime($c['vencimento'])) / 86400);
        $cor = '#E5484D'; $bg = 'var(--cos)'; $tx = 'var(--cot)'; $rot = 'Atrasada há ' . $dias . ' dia' . ($dias > 1 ? 's' : '');
    }
    elseif ($c['vencimento'] === $hoje)   { $cor = '#FFC83D'; $bg = 'var(--suns)'; $tx = 'var(--sunt)'; $rot = 'Vence hoje'; }
    else                                  { $cor = '#2B6FDE'; $bg = 'var(--ps)';   $tx = 'var(--p2)';   $rot = 'Em dia'; }
    $acao = url('financeiro/cobrancas/' . (int) $c['id']); ?>
<div class="card" style="border-left:6px solid <?= $cor ?>">
    <strong><?= e($c['aluno']) ?><?= $c['descricao'] ? ' · ' . e($c['descricao']) : '' ?></strong>
    <span class="badge" style="background:<?= $bg ?>;color:<?= $tx ?>;float:right"><?= e($rot) ?></span>
    <p class="sub" style="margin-bottom:6px"><?= e($c['responsavel']) ?> · <?= e($c['plano']) ?></p>
    <p style="margin:0 0 6px"><strong>R$ <?= number_format((float) $c['valor'], 2, ',', '.') ?></strong> · vence <?= date('d/m/Y', strtotime($c['vencimento'])) ?></p>
    <?php if ($c['status'] === 'paga' && $c['pago_em']): ?>
    <p class="sub" style="color:var(--mintt);margin:0 0 6px">
        ✅ Pago em <?= date('d/m/Y', strtotime($c['pago_em'])) ?><?= $c['pago_registro'] ? ' às ' . date('H:i', strtotime($c['pago_registro'])) : '' ?>
        · R$ <?= number_format((float) $c['valor_pago'], 2, ',', '.') ?> · <?= e(FinCobranca::FORMAS[$c['forma']] ?? $c['forma']) ?>
        · <?= $c['baixa_por'] ? 'baixa de ' . e(primeiro_nome($c['baixa_por'])) : 'baixa automática' ?>
    </p>
    <?php elseif ($c['status'] === 'cancelada' && $c['cancelado_em']): ?>
    <p class="sub" style="margin:0 0 6px">Cancelada em <?= date('d/m/Y \à\s H:i', strtotime($c['cancelado_em'])) ?></p>
    <?php endif; ?>
    <?php if ($c['status'] === 'aberta'): ?>
    <form method="post" action="<?= $acao ?>/lembrar" style="margin:0 0 8px">
        <?= csrf_field() ?><?= $ctx ?>
        <button class="btn-sm secondary" type="submit">🔔 Enviar lembrete</button>
    </form>
    <?php if ($c['gateway_url']): ?>
    <p><a href="<?= e($c['gateway_url']) ?>" target="_blank" rel="noopener">Abrir link de pagamento</a></p>
    <?php elseif (env('FIN_GATEWAY', '') === 'asaas'): ?>
    <form method="post" action="<?= $acao ?>/emitir"><?= csrf_field() ?><button class="btn-sm" type="submit">Gerar Pix/boleto</button></form>
    <?php endif; ?>
    <details>
        <summary>Dar baixa</summary>
        <p class="sub">Valor sugerido já com multa e juros até hoje.</p>
        <form method="post" action="<?= $acao ?>/baixa">
            <?= csrf_field() ?><input type="hidden" name="mes" value="<?= e($comp) ?>">
            <label>Valor recebido <input type="text" name="valor" inputmode="decimal" value="<?= number_format(FinConfig::corrigido((float) $c['valor'], $c['vencimento']), 2, ',', '') ?>" required></label>
            <label>Data <input type="date" name="data" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required></label>
            <label>Forma <select name="forma"><?php foreach (FinCobranca::FORMAS as $k => $n): ?><option value="<?= $k ?>"><?= e($n) ?></option><?php endforeach; ?></select></label>
            <button class="btn" type="submit">Confirmar pagamento</button>
        </form>
    </details>
    <?php endif; ?>
    <?php if ($c['status'] === 'aberta'): ?>
    <details>
        <summary>Alterar valor ou vencimento</summary>
        <form method="post" action="<?= $acao ?>/editar">
            <?= csrf_field() ?>
            <label>Valor (R$) <input type="text" name="valor" inputmode="decimal" value="<?= number_format((float) $c['valor'], 2, ',', '') ?>" required></label>
            <label>Vencimento <input type="date" name="vencimento" value="<?= e($c['vencimento']) ?>" required></label>
            <button class="btn" type="submit">Salvar alteração</button>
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
