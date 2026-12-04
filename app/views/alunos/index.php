<h2 class="title"><?= $user['tipo'] === 'responsavel' ? 'Meus filhos' : 'Alunos' ?></h2>
<p class="sub"><?= count($alunos) ?> registro(s)</p>

<?php if (!$alunos): ?>
    <div class="card empty">Nenhum aluno vinculado ao seu acesso.</div>
<?php else: ?>
<div class="card list">
    <?php foreach ($alunos as $a): ?>
    <a class="row" href="<?= url('alunos/' . (int) $a['id']) ?>">
        <span class="avatar"><?= e(mb_strtoupper(mb_substr($a['nome'], 0, 1))) ?></span>
        <span class="grow">
            <strong><?= e($a['nome']) ?></strong>
            <small><?= e($a['turma']) ?></small>
        </span>
        <span class="chev">›</span>
    </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>
