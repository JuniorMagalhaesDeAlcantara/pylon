<a class="back" href="<?= url('cadastros') ?>">‹ Cadastros</a>
<div class="head">
    <div>
        <h2 class="title">Turmas</h2>
        <p class="sub"><?= count($turmas) ?> <?= $inativas ? 'desativada(s)' : 'ativa(s)' ?></p>
    </div>
    <a class="btn inline" href="<?= url('turmas/novo') ?>">+ Nova</a>
</div>

<div class="tabs">
    <a class="tab <?= !$inativas ? 'on' : '' ?>" href="<?= url('turmas') ?>">Ativas</a>
    <a class="tab <?= $inativas ? 'on' : '' ?>" href="<?= url('turmas?status=inativas') ?>">Desativadas</a>
</div>

<?php if (!$turmas): ?>
    <div class="card empty"><?= $inativas ? 'Nenhuma turma desativada.' : 'Nenhuma turma cadastrada ainda. Comece criando a primeira.' ?></div>
<?php else: ?>
<div class="card list">
    <?php foreach ($turmas as $t): ?>
    <a class="row" href="<?= url('turmas/' . (int) $t['id'] . '/editar') ?>">
        <span class="grow">
            <strong><?= e($t['nome']) ?></strong>
            <small><?= e(Turma::TURNOS[$t['turno']] ?? $t['turno']) ?> · <?= (int) $t['total_alunos'] ?> aluno(s)</small>
            <small><?= $t['professores'] ? e($t['professores']) : 'Sem professor vinculado' ?></small>
        </span>
        <span class="chev">›</span>
    </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>
