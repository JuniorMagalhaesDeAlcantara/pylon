<?php
// Faixa de alerta de saúde no topo das telas do aluno. Espera: $alertaSaude (FichaSaude::alertaDe) e $aluno.
if (empty($alertaSaude)) { return; }
?>
<a class="saude-alerta<?= $alertaSaude['alergia_grave'] ? ' grave' : '' ?>" href="<?= url('alunos/' . (int) $aluno['id'] . '/saude') ?>">
    <span class="saude-alerta-ico" aria-hidden="true"><?= $alertaSaude['alergia_grave'] ? '🚨' : '⚠️' ?></span>
    <span class="grow">
        <?php if ($alertaSaude['alergias']): ?>
        <strong><?= $alertaSaude['alergia_grave'] ? 'ALERGIA GRAVE' : 'Alergia' ?>: <?= e($alertaSaude['alergias']) ?></strong>
        <?php endif; ?>
        <?php if ($alertaSaude['restricoes']): ?><small>🍽️ Não pode: <?= e($alertaSaude['restricoes']) ?></small><?php endif; ?>
        <?php if ($alertaSaude['cuidados']): ?><small>❗ <?= e(mb_strimwidth($alertaSaude['cuidados'], 0, 140, '…')) ?></small><?php endif; ?>
    </span>
    <span class="chev">›</span>
</a>
