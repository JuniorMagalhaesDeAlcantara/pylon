<?php
$abas = ['tudo' => 'Tudo', 'aviso' => '📢 Avisos', 'foto' => '📷 Fotos', 'evento' => '📅 Eventos'];
$podePublicar = Feed::podePublicar($user);
?>
<div class="head">
    <div>
        <h2 class="title">Mural</h2>
        <p class="sub">Recados, fotos e avisos da creche</p>
    </div>
    <a class="btn-sm secondary" style="width:auto" href="<?= url('mural/agenda') ?>">📅 Agenda</a>
</div>

<?php if ($podePublicar): ?>
<a class="composer" href="<?= url('mural/novo') ?>">
    <?= avatar($user['nome'], null) ?>
    <span class="grow">Compartilhe um momento…</span>
    <span class="composer-ico" aria-hidden="true">📷</span>
</a>
<?php endif; ?>

<nav class="tabs">
    <?php foreach ($abas as $k => $rot): ?>
    <a class="tab <?= $filtro === $k ? 'on' : '' ?>" href="<?= e(url('mural') . ($k === 'tudo' ? '' : '?filtro=' . $k)) ?>"><?= $rot ?></a>
    <?php endforeach; ?>
</nav>

<button type="button" class="pill-novas" id="pill-novas" hidden></button>

<div class="card empty" id="vazio" <?= $posts ? 'hidden' : '' ?>>
    <?= $filtro === 'tudo' ? 'Ainda não há publicações. ' . ($podePublicar ? 'Que tal compartilhar o primeiro momento?' : 'Quando a creche publicar, aparece aqui.') : 'Nada nesta aba por enquanto.' ?>
</div>

<div class="feed" id="feed"
     data-ultimo="<?= (int) $ultimo ?>" data-cursor="<?= (int) $cursor ?>" data-filtro="<?= e($filtro) ?>"
     data-novas-url="<?= e(url('mural/novas')) ?>" data-mais-url="<?= e(url('mural/mais')) ?>" data-csrf="<?= e(csrf_token()) ?>">
    <?php foreach ($posts as $p) { require __DIR__ . '/_post.php'; } ?>
</div>

<button type="button" class="btn-sm secondary ver-mais" id="ver-mais" <?= $temMais ? '' : 'hidden' ?>>Ver publicações anteriores</button>
