<?php
$rotulo = ['admin' => 'Administração', 'professor' => 'Professor(a)', 'responsavel' => 'Responsável'][$user['tipo']] ?? '';
$texto  = $user['tipo'] === 'responsavel' ? 'filho(s) vinculado(s)' : 'aluno(s) sob seu acesso';
?>
<h2 class="title">Olá, <?= e(explode(' ', $user['nome'])[0]) ?> 👋</h2>
<p class="sub"><?= e($rotulo) ?></p>

<div class="stat">
    <div class="num"><?= (int) $total ?></div>
    <div class="lbl"><?= e($texto) ?></div>
</div>
