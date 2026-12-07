<h2 class="title">Avisos</h2>
<p class="sub">Entradas, saídas e rotina dos seus filhos</p>

<?php if (!$itens): ?>
    <div class="card empty">Nenhum aviso por enquanto. Quando seu filho entrar ou sair da creche, ou comer e dormir, você é avisado aqui.</div>
<?php else: ?>
<div class="card list">
    <?php foreach ($itens as $n): ?>
    <div class="notif <?= $n['lida'] ? '' : 'novo' ?>">
        <span class="notif-ico <?= e($n['tipo']) ?>">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <?= match ($n['tipo']) {
                    'entrada'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
                    'saida'      => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
                    'rotina'     => '<circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="3"/>',
                    'sono'       => '<path d="M21 12.8A9 9 0 1111.2 3a7 7 0 009.8 9.8z"/>',
                    'ocorrencia' => '<path d="M12 4l9 16H3z"/><path d="M12 10v4M12 17v.01"/>',
                    'medicamento' => '<rect x="3" y="9" width="18" height="6" rx="3" transform="rotate(-35 12 12)"/><path d="M9.5 8.7l5 6.6" transform="rotate(0)"/>',
                    default      => '<path d="M6 9a6 6 0 1112 0c0 5 2 6 2 6H4s2-1 2-6"/><path d="M10 20a2 2 0 004 0"/>',
                } ?>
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
