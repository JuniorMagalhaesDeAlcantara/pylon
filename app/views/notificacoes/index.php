<?php
// Link da central mantendo os filtros (e trocando só o que muda).
$link = function (array $troca = []) use ($filtros): string {
    $q = array_filter(array_merge($filtros, $troca), fn ($v) => $v !== '' && $v !== 0 && $v !== null);
    if (($q['p'] ?? 1) === 1) {
        unset($q['p']);
    }
    return url('notificacoes') . ($q ? '?' . http_build_query($q) : '');
};
$filtrando = $filtros['aluno'] || $filtros['tipo'] !== '' || $filtros['ver'] === 'novas';
$icones = [
    'entrada'     => '<path d="M5 12h14M13 6l6 6-6 6"/>',
    'saida'       => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
    'rotina'      => '<circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="3"/>',
    'sono'        => '<path d="M21 12.8A9 9 0 1111.2 3a7 7 0 009.8 9.8z"/>',
    'ocorrencia'  => '<path d="M12 4l9 16H3z"/><path d="M12 10v4M12 17v.01"/>',
    'medicamento' => '<rect x="3" y="9" width="18" height="6" rx="3" transform="rotate(-35 12 12)"/><path d="M9.5 8.7l5 6.6"/>',
    'aviso'       => '<path d="M6 9a6 6 0 1112 0c0 5 2 6 2 6H4s2-1 2-6"/><path d="M10 20a2 2 0 004 0"/>',
];
?>
<div class="head">
    <div>
        <h2 class="title">Avisos</h2>
        <p class="sub">Entradas, saídas, rotina e saúde dos seus filhos</p>
    </div>
    <a class="btn-sm secondary" style="width:auto" href="<?= url('notificacoes/preferencias') ?>">⚙ Preferências</a>
</div>

<div class="tabs">
    <a class="tab <?= $filtros['ver'] === '' ? 'on' : '' ?>" href="<?= e($link(['ver' => '', 'p' => 1])) ?>">Todas</a>
    <a class="tab <?= $filtros['ver'] === 'novas' ? 'on' : '' ?>" href="<?= e($link(['ver' => 'novas', 'p' => 1])) ?>">Não lidas<?= $naoLidas ? ' (' . (int) $naoLidas . ')' : '' ?></a>
</div>

<form class="filters" method="get" action="<?= url('notificacoes') ?>">
    <?php if ($filtros['ver'] === 'novas'): ?><input type="hidden" name="ver" value="novas"><?php endif; ?>
    <div class="line">
        <?php if (count($filhos) > 1): ?>
        <select name="aluno" aria-label="Filho(a)">
            <option value="0">Todos os filhos</option>
            <?php foreach ($filhos as $f): ?><option value="<?= (int) $f['id'] ?>" <?= selected($filtros['aluno'] === (int) $f['id']) ?>><?= e(primeiro_nome($f['nome'])) ?></option><?php endforeach; ?>
        </select>
        <?php endif; ?>
        <select name="tipo" aria-label="Tipo de aviso">
            <option value="">Todos os tipos</option>
            <?php foreach ($tipos as $k => $rotulo): ?><option value="<?= e($k) ?>" <?= selected($filtros['tipo'] === $k) ?>><?= e($rotulo) ?></option><?php endforeach; ?>
        </select>
        <button class="btn-sm" style="width:auto" type="submit">Filtrar</button>
    </div>
</form>

<?php if ($naoLidas): ?>
<form method="post" action="<?= url('notificacoes/lidas') ?>" style="margin:0 0 14px">
    <?= csrf_field() ?>
    <button class="btn-sm secondary" type="submit" style="margin:0">✓ Marcar todas como lidas (<?= (int) $naoLidas ?>)</button>
</form>
<?php endif; ?>

<?php if ($silenciadas): ?>
<p class="hint">Você desligou os avisos de: <?= e(implode(', ', array_map(fn ($t) => mb_strtolower($tipos[$t]), $silenciadas))) ?>. <a href="<?= url('notificacoes/preferencias') ?>">Alterar</a></p>
<?php endif; ?>

<?php if (!$itens): ?>
    <div class="card empty">
        <?php if ($filtrando): ?>
            Nenhum aviso com esses filtros. <a href="<?= url('notificacoes') ?>">Limpar filtros</a>
        <?php else: ?>
            Nenhum aviso por enquanto. Quando seu filho entrar ou sair da creche, comer, dormir ou precisar de atenção, você é avisado aqui.
        <?php endif; ?>
    </div>
<?php else: ?>
<?php $diaAtual = null; ?>
<?php foreach ($itens as $n): ?>
    <?php $dia = substr($n['created_at'], 0, 10); ?>
    <?php if ($dia !== $diaAtual): ?>
        <?php if ($diaAtual !== null): ?></div><?php endif; ?>
        <div class="section-h"><span><?= $dia === date('Y-m-d') ? 'Hoje' : ($dia === date('Y-m-d', strtotime('-1 day')) ? 'Ontem' : e(fmt_data($dia))) ?></span></div>
        <div class="card list">
        <?php $diaAtual = $dia; ?>
    <?php endif; ?>
    <form class="notif-f" method="post" action="<?= url('notificacoes/' . (int) $n['id'] . '/abrir') ?>">
        <?= csrf_field() ?>
        <button type="submit" class="notif <?= $n['lida'] ? '' : 'novo' ?>">
            <span class="notif-ico <?= e($n['tipo']) ?>">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><?= $icones[$n['tipo']] ?? $icones['aviso'] ?></svg>
            </span>
            <span class="grow">
                <strong><?= e($n['titulo']) ?><?= $n['lida'] ? '' : ' <span class="badge coral">novo</span>' ?></strong>
                <span class="notif-msg"><?= e($n['mensagem']) ?></span>
                <small><?= e(fmt_hora($n['created_at'])) ?><?= $n['aluno'] && count($filhos) > 1 ? ' · ' . e(primeiro_nome($n['aluno'])) : '' ?></small>
            </span>
            <span class="chev">›</span>
        </button>
    </form>
<?php endforeach; ?>
</div>

<?php if ($temMais): ?>
<a class="btn-sm secondary" style="margin:4px 0 8px" href="<?= e($link(['p' => $filtros['p'] + 1])) ?>">Ver avisos mais antigos</a>
<?php endif; ?>
<?php if ($filtros['p'] > 1): ?>
<a class="back" href="<?= e($link(['p' => 1])) ?>">‹ Voltar aos mais recentes</a>
<?php endif; ?>
<?php endif; ?>
