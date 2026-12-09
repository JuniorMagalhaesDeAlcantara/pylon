<a class="back" href="<?= url('cadastros') ?>">‹ Cadastros</a>
<div class="head">
    <div>
        <h2 class="title">Famílias</h2>
        <p class="sub"><?= count($pessoas) ?> pessoa(s) · pais e autorizados a buscar</p>
    </div>
    <a class="btn inline" href="<?= url('pessoas/novo') ?>">+ Nova</a>
</div>

<form class="filters" method="get" action="<?= url('pessoas') ?>">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Nome, telefone ou documento">
    <div class="line">
        <select name="status" aria-label="Situação">
            <option value="ativos" <?= selected($status === 'ativos') ?>>Ativas</option>
            <option value="inativos" <?= selected($status === 'inativos') ?>>Inativas</option>
            <option value="todos" <?= selected($status === 'todos') ?>>Todas</option>
        </select>
        <button class="btn-sm" type="submit">Filtrar</button>
    </div>
</form>

<?php if (!$pessoas): ?>
    <div class="card empty">Nenhuma pessoa encontrada.</div>
<?php else: ?>
<div class="card list">
    <?php foreach ($pessoas as $p): ?>
    <a class="row <?= $p['ativo'] ? '' : 'off' ?>" href="<?= url('pessoas/' . (int) $p['id']) ?>">
        <?= avatar($p['nome'], null, 'pessoas') ?>
        <span class="grow">
            <strong><?= e($p['nome']) ?></strong>
            <small><?= e($p['parentesco'] ?: 'Sem parentesco') ?> · <?= (int) $p['total_alunos'] ?> aluno(s)</small>
            <span class="badges">
                <?php if ($p['usuario_id']): ?><span class="badge sage">Com login</span><?php else: ?><span class="badge">Sem login</span><?php endif; ?>
                <?php if (!$p['ativo']): ?><span class="badge off">Inativa</span><?php endif; ?>
            </span>
        </span>
        <span class="chev">›</span>
    </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>
