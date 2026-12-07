<a class="back" href="<?= url('alunos') ?>">‹ Voltar</a>
<h2 class="title"><?= e($aluno['nome']) ?></h2>
<p class="sub"><?= e($aluno['turma']) ?> · nasc. <?= e(date('d/m/Y', strtotime($aluno['data_nascimento']))) ?></p>

<div class="card empty">Rotina, ocorrências e movimentações entram aqui nas próximas etapas.</div>
