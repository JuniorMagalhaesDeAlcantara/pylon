<h2 class="title">Rotina</h2>
<p class="sub"><?= e(fmt_data($hoje)) ?> · hoje · toque no aluno para registrar</p>

<?php if (count($turmas) > 1): ?>
<form class="filters" method="get" action="<?= url('rotina') ?>">
    <div class="line">
        <select name="turma" aria-label="Turma">
            <option value="0">Todas as turmas</option>
            <?php foreach ($turmas as $tid => $nome): ?>
            <option value="<?= (int) $tid ?>" <?= selected($turma === $tid) ?>><?= e($nome) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn-sm" type="submit">Ver</button>
    </div>
</form>
<?php endif; ?>

<?php if (!$porTurma): ?>
    <div class="card empty">Nenhum aluno para mostrar.</div>
<?php endif; ?>

<?php foreach ($porTurma as $nomeTurma => $lista): ?>
<?php
$comRegistro = 0;
foreach ($lista as $a) {
    $r = $resumos[(int) $a['id']] ?? null;
    if ($r && (array_filter([$r['alimentacao'], $r['sono_status'], $r['humor'], $r['hidratacao'], $r['higiene']]) || (int) $r['atividades'] > 0)) {
        $comRegistro++;
    }
}
?>
<div class="section-h"><span><?= e($nomeTurma) ?></span><span><?= $comRegistro ?>/<?= count($lista) ?> com registro</span></div>
<div class="card list">
    <?php foreach ($lista as $a): ?>
    <?php
    $r = $resumos[(int) $a['id']] ?? [];
    $mini = [
        ['🍽️', !empty($r['alimentacao'])],
        ['😴', !empty($r['sono_status'])],
        ['😊', !empty($r['humor'])],
        ['💧', !empty($r['hidratacao'])],
        ['🚽', !empty($r['higiene'])],
        ['🎨', (int) ($r['atividades'] ?? 0) > 0],
    ];
    ?>
    <a class="row <?= $a['estado'] === 'ausente' ? 'off' : '' ?>" href="<?= url('rotina/' . (int) $a['id']) ?>">
        <?= avatar($a['nome'], $a['foto']) ?>
        <span class="grow">
            <strong><?= e($a['nome']) ?></strong>
            <span class="mini" aria-label="Itens já registrados">
                <?php foreach ($mini as [$icone, $ok]): ?><span class="<?= $ok ? 'ok' : '' ?>"><?= $icone ?></span><?php endforeach; ?>
            </span>
            <?= saude_badges($alertas[(int) $a['id']] ?? null) ?>
        </span>
        <?= $a['estado'] === 'ausente' && isset($faltas[(int) $a['id']]) ? falta_badge($faltas[(int) $a['id']], 'ausente') : estado_badge($a['estado']) ?>
    </a>
    <?php endforeach; ?>
</div>
<?php endforeach; ?>
