<?php
/** Cartão de uma publicação. Espera $p (linha de Feed) e $user. Usado pela página e pelas respostas JSON (ao vivo / ver mais). */
$id = (int) $p['id'];
$ehAviso = $p['tipo'] === 'aviso';
$ehEvento = $p['tipo'] === 'evento';
$passado = $ehEvento && $p['evento_em'] && strtotime($p['evento_em']) < strtotime('today');
$nf = min(Feed::MAX_FOTOS, count($p['fotos']));
$podeFixar = $user['tipo'] === 'admin';
$podeApagar = Feed::podeApagar($user, $p);
?>
<article class="post post-<?= e($p['tipo']) ?><?= $p['fixado'] ? ' fixado' : '' ?><?= $passado ? ' passado' : '' ?>" id="post-<?= $id ?>" data-id="<?= $id ?>" data-fixado="<?= (int) $p['fixado'] ?>">
    <header class="post-h">
        <?= avatar($p['autor'], null) ?>
        <div class="post-who">
            <strong><?= e($p['autor']) ?></strong>
            <small><?= e($p['turma'] ?: 'Toda a creche') ?> · <a href="<?= e(url("mural/$id")) ?>"><?= e(Feed::tempo($p['created_at'])) ?></a></small>
        </div>
        <?php if ($podeFixar || $podeApagar): ?>
        <details class="menu">
            <summary aria-label="Opções"><svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><circle cx="5" cy="12" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="19" cy="12" r="1.8"/></svg></summary>
            <div class="menu-box">
                <?php if ($podeFixar): ?>
                <form method="post" action="<?= e(url("mural/$id/fixar")) ?>"><?= csrf_field() ?><button type="submit"><?= $p['fixado'] ? 'Desafixar do topo' : '📌 Fixar no topo' ?></button></form>
                <?php endif; ?>
                <?php if ($podeApagar): ?>
                <form method="post" action="<?= e(url("mural/$id/apagar")) ?>" onsubmit="return confirm('Apagar esta publicação?')"><?= csrf_field() ?><button type="submit" class="perigo">Apagar</button></form>
                <?php endif; ?>
            </div>
        </details>
        <?php endif; ?>
    </header>

    <?php if ($p['fixado'] || $ehAviso): ?>
    <div class="post-tags">
        <?php if ($p['fixado']): ?><span class="badge">📌 Fixado</span><?php endif; ?>
        <?php if ($ehAviso): ?><span class="badge coral">📢 Aviso</span><?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($ehEvento && $p['evento_em']): ?>
    <div class="ev">
        <div class="ev-d"><b><?= e(date('d', strtotime($p['evento_em']))) ?></b><span><?= e(Feed::mes($p['evento_em'])) ?></span></div>
        <div>
            <h3><?= e($p['titulo']) ?></h3>
            <p class="ev-q">🕘 <?= e(Feed::quando($p['evento_em'])) ?><?= $p['evento_cat'] ? ' · ' . e(Feed::CATEGORIAS[$p['evento_cat']] ?? '') : '' ?></p>
        </div>
    </div>
    <?php elseif ($p['titulo']): ?>
    <h3 class="post-titulo"><?= e($p['titulo']) ?></h3>
    <?php endif; ?>

    <?php if ($p['texto']): ?><p class="post-t"><?= nl2br(e($p['texto'])) ?></p><?php endif; ?>

    <?php if ($nf): ?>
    <div class="fotos n<?= $nf ?>">
        <?php foreach (array_slice($p['fotos'], 0, $nf) as $arq): $src = url('uploads/feed/' . basename($arq)); ?>
        <a class="foto" href="<?= e($src) ?>" data-lb><img src="<?= e($src) ?>" alt="Foto da publicação" loading="lazy"></a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <footer class="post-f">
        <button type="button" class="like-btn <?= $p['curtiu'] ? 'on' : '' ?>" data-url="<?= e(url("mural/$id/curtir")) ?>" aria-pressed="<?= $p['curtiu'] ? 'true' : 'false' ?>" aria-label="Curtir">
            <svg viewBox="0 0 24 24" width="22" height="22" stroke-width="2" stroke-linejoin="round"><path d="M12 20.5s-8-4.9-8-10.6C4 6.8 6.2 5 8.4 5c1.5 0 2.8.8 3.6 2 .8-1.2 2.1-2 3.6-2C17.8 5 20 6.8 20 9.9c0 5.7-8 10.6-8 10.6z"/></svg>
            <span class="n"><?= (int) $p['curtidas'] ?: '' ?></span>
        </button>
        <?php if ($ehEvento): ?><a class="mini" href="<?= e(url('mural/agenda')) ?>">Ver agenda ›</a><?php endif; ?>
    </footer>
</article>
