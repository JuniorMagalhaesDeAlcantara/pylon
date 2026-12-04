<main class="login">
    <div class="login-brand">
        <svg viewBox="0 0 34 34" width="44" height="44" fill="none"><path d="M17 3 L28 24 H6 Z" fill="#2C4A63"/><rect x="14.5" y="24" width="5" height="7" rx="1" fill="#2C4A63"/><rect x="10" y="14" width="14" height="4" fill="#EEF2F6"/></svg>
        <h1>Pylon</h1>
        <p>Aproximando pais, protegendo passos.</p>
    </div>

    <form method="post" action="<?= url('login') ?>" class="card">
        <?= csrf_field() ?>
        <?php if ($erro): ?><div class="alert"><?= e($erro) ?></div><?php endif; ?>

        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" required autocomplete="username" autofocus>

        <label for="senha">Senha</label>
        <input id="senha" name="senha" type="password" required autocomplete="current-password">

        <button class="btn" type="submit">Entrar</button>
    </form>
</main>
