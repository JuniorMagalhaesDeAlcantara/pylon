<a class="back" href="<?= url('alunos') ?>">‹ Voltar</a>
<div class="head" style="align-items:center">
    <div>
        <h2 class="title"><?= e($aluno['nome']) ?></h2>
        <p class="sub"><?= e($aluno['turma']) ?> · nasc. <?= e(fmt_data($aluno['data_nascimento'])) ?></p>
    </div>
    <?= avatar($aluno['nome'], $aluno['foto'], 'alunos', 'lg') ?>
</div>

<?php if ($user['tipo'] === 'admin'): ?>
<div class="card">
    <h3>Responsáveis e autorizados</h3>
    <?php if (!$vinculos): ?>
        <p class="hint">Ninguém vinculado ainda.</p>
    <?php else: ?>
    <div class="list" style="padding:0;box-shadow:none">
        <?php foreach ($vinculos as $v): ?>
        <a class="row" href="<?= url('pessoas/' . (int) $v['pessoa_id']) ?>">
            <?= avatar($v['nome'], null, 'pessoas') ?>
            <span class="grow">
                <strong><?= e($v['nome']) ?></strong>
                <small><?= e($v['parentesco'] ?: '—') ?></small>
            </span>
            <span class="badges">
                <?php if ($v['is_responsavel']): ?><span class="badge">Responsável</span><?php endif; ?>
                <?php if ($v['pode_buscar']): ?><span class="badge sage">Pode buscar</span><?php endif; ?>
                <?php if (!$v['ativo']): ?><span class="badge off">Inativa</span><?php endif; ?>
            </span>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <div class="actions"><a class="btn-sm secondary" href="<?= url('alunos/' . (int) $aluno['id'] . '/editar') ?>">Editar cadastro e vínculos</a></div>
</div>
<?php endif; ?>

<div class="card empty">Rotina, ocorrências e movimentações entram aqui nas próximas etapas.</div>
