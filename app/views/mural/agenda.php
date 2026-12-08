<?php $meses = ['', 'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro']; ?>
<a class="back" href="<?= url('mural') ?>">‹ Mural</a>
<div class="head">
    <div>
        <h2 class="title">Agenda</h2>
        <p class="sub">Reuniões, festas, feriados e atividades</p>
    </div>
    <?php if ($user['tipo'] === 'admin'): ?><a class="btn-sm" style="width:auto" href="<?= url('mural/novo') ?>">+ Evento</a><?php endif; ?>
</div>

<?php if (!$eventos): ?>
    <div class="card empty">Nenhum evento marcado. Quando a creche agendar algo, aparece aqui.</div>
<?php else: ?>
<?php $mesAtual = null; foreach ($eventos as $ev): $m = date('Y-m', strtotime($ev['evento_em'])); ?>
    <?php if ($m !== $mesAtual): ?>
        <?php if ($mesAtual !== null): ?></div><?php endif; ?>
        <div class="section-h"><span><?= e($meses[(int) date('n', strtotime($ev['evento_em']))] . ' ' . date('Y', strtotime($ev['evento_em']))) ?></span></div>
        <div class="card list">
        <?php $mesAtual = $m; ?>
    <?php endif; ?>
    <a class="row" href="<?= e(url('mural/' . (int) $ev['id'])) ?>">
        <span class="ev-d"><b><?= e(date('d', strtotime($ev['evento_em']))) ?></b><span><?= e(Feed::mes($ev['evento_em'])) ?></span></span>
        <span class="grow">
            <strong><?= e($ev['titulo']) ?></strong>
            <small><?= e(Feed::quando($ev['evento_em'])) ?> · <?= e($ev['turma'] ?: 'Toda a creche') ?></small>
        </span>
        <span class="badge"><?= e(Feed::CATEGORIAS[$ev['evento_cat']] ?? 'Evento') ?></span>
    </a>
<?php endforeach; ?>
</div>
<?php endif; ?>
