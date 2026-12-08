<?php $flash = flash_pull(); ?>
<main class="login">
    <?php include __DIR__ . '/_marca.php'; ?>

    <form method="post" action="<?= url('login') ?>" class="card">
        <?= csrf_field() ?>
        <?php if ($flash): ?><div class="flash <?= $flash['type'] === 'erro' ? 'flash-erro' : 'flash-ok' ?>" role="status"><?= e($flash['msg']) ?></div><?php endif; ?>
        <?php if ($erro): ?><div class="alert"><?= e($erro) ?></div><?php endif; ?>

        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" required autocomplete="username" autofocus>

        <label for="senha">Senha</label>
        <input id="senha" name="senha" type="password" required autocomplete="current-password">

        <button class="btn" type="submit">Entrar 👋</button>
        <a class="login-link" href="<?= url('senha/esqueci') ?>">Esqueci minha senha</a>
    </form>
</main>
