<?php
$rotulo = ['admin' => 'Administração', 'professor' => 'Professor(a)', 'responsavel' => 'Responsável'][$user['tipo']] ?? '';
?>
<h2 class="title">Olá, <?= e(primeiro_nome($user['nome'])) ?> 👋</h2>
<p class="sub"><?= e($rotulo) ?> · <?= e(fmt_data(date('Y-m-d'))) ?></p>

<?php if ($user['tipo'] === 'responsavel'): ?>
    <?php if ($naoLidas): ?>
    <a class="flash flash-ok" style="display:block" href="<?= url('notificacoes') ?>"><?= (int) $naoLidas ?> aviso(s) novo(s) ›</a>
    <?php endif; ?>

    <?php if (!$alunos): ?>
        <div class="card empty">Nenhum filho vinculado ao seu acesso. Procure a secretaria.</div>
    <?php else: ?>
    <div class="section-h">Hoje</div>
    <div class="card list">
        <?php foreach ($alunos as $a): ?>
        <a class="row" href="<?= url('alunos/' . (int) $a['id']) ?>">
            <?= avatar($a['nome'], $a['foto']) ?>
            <span class="grow">
                <strong><?= e($a['nome']) ?></strong>
                <small><?= e(estado_texto($a, true, false)) ?></small>
            </span>
            <?= estado_badge($a['estado']) ?>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

<?php else: ?>
    <div class="stats">
        <div class="stat sage"><div class="num"><?= (int) $resumo['presentes'] ?></div><div class="lbl">Na creche</div></div>
        <div class="stat"><div class="num"><?= (int) $resumo['saiu'] ?></div><div class="lbl">Já saíram</div></div>
        <div class="stat red"><div class="num"><?= (int) $resumo['ausentes'] ?></div><div class="lbl">Ausentes</div></div>
    </div>
    <p class="hint" style="margin:-4px 2px 14px">de <?= (int) $resumo['total'] ?> aluno(s) · atualizado a cada registro na portaria</p>
    <div class="actions">
        <?php if ($user['tipo'] === 'admin'): ?><a class="btn-sm" href="<?= url('portaria') ?>">Abrir portaria</a><?php endif; ?>
        <a class="btn-sm secondary" href="<?= url('chamada') ?>">Chamada do dia</a>
    </div>
<?php endif; ?>
