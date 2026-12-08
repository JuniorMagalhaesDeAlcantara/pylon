<main class="login">
    <?php include __DIR__ . '/_marca.php'; ?>

    <form method="post" action="<?= url('senha/trocar') ?>" class="card">
        <?= csrf_field() ?>
        <h2 class="login-title">Crie a sua senha 🔒</h2>
        <p class="hint">Olá, <?= e(primeiro_nome($user['nome'])) ?>! A senha que você recebeu é provisória. Antes de continuar, escolha uma senha só sua.</p>
        <?php if ($erro): ?><div class="alert"><?= e($erro) ?></div><?php endif; ?>

        <label for="senha">Nova senha</label>
        <input id="senha" name="senha" type="password" minlength="8" maxlength="72" required autocomplete="new-password" autofocus>

        <label for="confirma">Repita a nova senha</label>
        <input id="confirma" name="confirma" type="password" minlength="8" maxlength="72" required autocomplete="new-password">
        <p class="hint">Mínimo de 8 caracteres.</p>

        <button class="btn" type="submit">Salvar e entrar</button>
    </form>

    <form method="post" action="<?= url('logout') ?>" class="login-sair">
        <?= csrf_field() ?>
        <button class="login-link" type="submit">Sair</button>
    </form>
</main>
