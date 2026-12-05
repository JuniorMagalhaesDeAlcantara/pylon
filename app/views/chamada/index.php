<h2 class="title">Chamada do dia</h2>
<p class="sub"><?= e(fmt_data($dia)) ?><?= $ehHoje ? ' · hoje' : '' ?> · automática, a partir das entradas</p>

<form class="filters" method="get" action="<?= url('chamada') ?>">
    <div class="line">
        <input type="date" name="data" value="<?= e($dia) ?>" max="<?= e(date('Y-m-d')) ?>" aria-label="Dia">
        <select name="turma" aria-label="Turma">
            <option value="0">Todas as turmas</option>
            <?php foreach ($turmas as $id => $nome): ?>
            <option value="<?= (int) $id ?>" <?= selected($turma === $id) ?>><?= e($nome) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn-sm" type="submit">Ver</button>
    </div>
</form>

<div class="stats">
    <div class="stat sage"><div class="num"><?= (int) $resumo['presentes'] ?></div><div class="lbl"><?= $ehHoje ? 'Na creche' : 'Ficaram' ?></div></div>
    <div class="stat"><div class="num"><?= (int) $resumo['saiu'] ?></div><div class="lbl">Já saíram</div></div>
    <div class="stat red"><div class="num"><?= (int) $resumo['ausentes'] ?></div><div class="lbl">Ausentes</div></div>
</div>

<?php if (!$porTurma): ?>
    <div class="card empty">Nenhum aluno para mostrar.</div>
<?php endif; ?>

<?php foreach ($porTurma as $nomeTurma => $lista): ?>
<?php $vieram = count(array_filter($lista, fn ($a) => $a['estado'] !== 'ausente')); ?>
<div class="section-h"><span><?= e($nomeTurma) ?></span><span><?= $vieram ?>/<?= count($lista) ?> vieram</span></div>
<div class="card list">
    <?php foreach ($lista as $a): ?>
    <a class="row" href="<?= url('alunos/' . (int) $a['id']) ?>">
        <?= avatar($a['nome'], $a['foto']) ?>
        <span class="grow">
            <strong><?= e($a['nome']) ?></strong>
            <small><?= e(estado_texto($a, $ehHoje)) ?></small>
        </span>
        <?= estado_badge($a['estado']) ?>
    </a>
    <?php endforeach; ?>
</div>
<?php endforeach; ?>
