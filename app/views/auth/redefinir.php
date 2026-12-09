<main class="login">
    <?php include __DIR__ . '/_marca.php'; ?>

    <?php if (!$valido): ?>
    <div class="card">
        <h2 class="login-title">Link inválido ou vencido</h2>
        <p class="hint">Este link já foi usado ou passou do prazo. Peça um novo, leva só um minuto.</p>
        <a class="btn" href="<?= url('senha/esqueci') ?>">Pedir novo link</a>
        <a class="login-link" href="<?= url('login') ?>">‹ Voltar para o login</a>
    </div>
    <?php else: ?>
    <form method="post" action="<?= url('senha/redefinir') ?>" class="card">
        <?= csrf_field() ?>
        <input type="hidden" name="t" value="<?= e($token) ?>">
        <h2 class="login-title">Nova senha 🔒</h2>
        <?php if ($erro): ?><div class="alert"><?= e($erro) ?></div><?php endif; ?>

        <label for="senha">Nova senha</label>
        <input id="senha" name="senha" type="password" minlength="8" maxlength="72" required autocomplete="new-password" autofocus>

        <label for="confirma">Repita a nova senha</label>
        <input id="confirma" name="confirma" type="password" minlength="8" maxlength="72" required autocomplete="new-password">
        <p class="hint">Mínimo de 8 caracteres.</p>

        <button class="btn" type="submit">Salvar nova senha</button>
    </form>
    <?php endif; ?>
</main>
