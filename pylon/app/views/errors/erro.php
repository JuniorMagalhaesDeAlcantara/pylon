<div class="card empty">
    <h2 class="title"><?= (int) $code ?> · <?= e($title) ?></h2>
    <p class="sub"><?= $code === 403 ? 'Você não tem permissão para ver este conteúdo.' : 'O endereço não existe.' ?></p>
    <a class="btn" href="<?= url('/') ?>">Ir para o início</a>
</div>
