<h2 class="title">Avisos</h2>
<p class="sub">Entradas e saídas dos seus filhos</p>

<?php if (!$itens): ?>
    <div class="card empty">Nenhum aviso por enquanto. Quando seu filho entrar ou sair da creche, você é avisado aqui.</div>
<?php else: ?>
<div class="card list">
    <?php foreach ($itens as $n): ?>
    <div class="notif <?= $n['lida'] ? '' : 'novo' ?>">
        <span class="notif-ico <?= e($n['tipo']) ?>">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <?= $n['tipo'] === 'entrada' ? '<path d="M5 12h14M13 6l6 6-6 6"/>' : '<path d="M19 12H5M11 6l-6 6 6 6"/>' ?>
            </svg>
        </span>
        <span class="grow">
            <strong><?= e($n['titulo']) ?><?= $n['lida'] ? '' : ' <span class="badge coral">novo</span>' ?></strong>
            <span class="notif-msg"><?= e($n['mensagem']) ?></span>
            <small><?= e(fmt_quando($n['created_at'])) ?></small>
        </span>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
