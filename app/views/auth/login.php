<main class="login">
    <div class="login-brand">
        <?php $logoSize = 84; include dirname(__DIR__) . '/layouts/_logo.php'; ?>
        <h1>Pylon</h1>
        <p>Aproximando pais, protegendo passos. ✨</p>
    </div>

    <form method="post" action="<?= url('login') ?>" class="card">
        <?= csrf_field() ?>
        <?php if ($erro): ?><div class="alert"><?= e($erro) ?></div><?php endif; ?>

        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" required autocomplete="username" autofocus>

        <label for="senha">Senha</label>
        <input id="senha" name="senha" type="password" required autocomplete="current-password">

        <button class="btn" type="submit">Entrar 👋</button>
    </form>
</main>
