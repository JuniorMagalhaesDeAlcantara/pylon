<?php $admin = $filtros !== null; ?>
<?php if ($admin): ?><a class="back" href="<?= url('cadastros') ?>">‹ Cadastros</a><?php endif; ?>
<div class="head">
    <div>
        <h2 class="title"><?= $user['tipo'] === 'responsavel' ? 'Meus filhos' : 'Alunos' ?></h2>
        <p class="sub"><?= count($alunos) ?> registro(s)</p>
    </div>
    <?php if ($admin): ?><a class="btn inline" href="<?= url('alunos/novo') ?>">+ Novo</a><?php endif; ?>
</div>

<?php if ($admin): ?>
<form class="filters" method="get" action="<?= url('alunos') ?>">
    <input type="search" name="q" value="<?= e($filtros['q']) ?>" placeholder="Buscar por nome">
    <div class="line">
        <select name="turma" aria-label="Turma">
            <option value="0">Todas as turmas</option>
            <?php foreach ($turmas as $t): ?>
            <option value="<?= (int) $t['id'] ?>" <?= selected($filtros['turma'] === (int) $t['id']) ?>><?= e($t['nome']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="status" aria-label="Situação">
            <option value="ativos" <?= selected($filtros['status'] === 'ativos') ?>>Ativos</option>
            <option value="inativos" <?= selected($filtros['status'] === 'inativos') ?>>Inativos</option>
            <option value="todos" <?= selected($filtros['status'] === 'todos') ?>>Todos</option>
        </select>
        <button class="btn-sm" type="submit">Filtrar</button>
    </div>
</form>
<?php endif; ?>

<?php if (!$alunos): ?>
    <div class="card empty"><?= $admin ? 'Nenhum aluno encontrado.' : 'Nenhum aluno vinculado ao seu acesso.' ?></div>
<?php else: ?>
<div class="card list">
    <?php foreach ($alunos as $a): ?>
    <?php $ativo = $a['ativo'] ?? 1; ?>
    <a class="row <?= $ativo ? '' : 'off' ?>" href="<?= url('alunos/' . (int) $a['id'] . ($ativo ? '' : '/editar')) ?>">
        <?= avatar($a['nome'], $a['foto'] ?? null) ?>
        <span class="grow">
            <strong><?= e($a['nome']) ?></strong>
            <small><?= e($a['turma']) ?><?= $ativo ? '' : ' · inativo' ?></small>
        </span>
        <span class="chev">›</span>
    </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>
