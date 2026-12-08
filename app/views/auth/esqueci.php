<main class="login">
    <?php include __DIR__ . '/_marca.php'; ?>

    <?php if ($enviado): ?>
    <div class="card">
        <h2 class="login-title">Confira seu e-mail 📬</h2>
        <p class="hint">Se esse e-mail estiver cadastrado, enviamos um link para criar uma senha nova. Ele vale por <?= SenhaReset::VALIDADE_MIN ?> minutos.</p>
        <p class="hint">Não chegou? Olhe a caixa de spam ou fale com a coordenação da creche.</p>
        <a class="btn" href="<?= url('login') ?>">Voltar para o login</a>
    </div>
    <?php else: ?>
    <form method="post" action="<?= url('senha/esqueci') ?>" class="card">
        <?= csrf_field() ?>
        <h2 class="login-title">Esqueceu a senha?</h2>
        <p class="hint">Informe o e-mail que você usa para entrar. Vamos mandar um link para criar uma senha nova.</p>

        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" maxlength="150" required autocomplete="username" autofocus>

        <button class="btn" type="submit">Enviar link</button>
        <a class="login-link" href="<?= url('login') ?>">‹ Voltar para o login</a>
    </form>
    <?php endif; ?>
</main>
