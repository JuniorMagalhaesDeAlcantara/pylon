<?php $novo = empty($u['id']); ?>
<a class="back" href="<?= url('usuarios') ?>">‹ Acessos</a>
<h2 class="title"><?= $novo ? 'Novo acesso' : 'Editar acesso' ?></h2>

<form method="post" action="<?= url($novo ? 'usuarios' : 'usuarios/' . (int) $u['id']) ?>" class="card" autocomplete="off">
    <?= csrf_field() ?>

    <label for="tipo">Tipo</label>
    <?php if ($novo): ?>
    <select id="tipo" name="tipo">
        <?php foreach (Usuario::TIPOS as $v => $r): ?>
        <option value="<?= e($v) ?>" <?= selected($u['tipo'] === $v) ?>><?= e($r) ?></option>
        <?php endforeach; ?>
    </select>
    <?= field_err($erros, 'tipo') ?>
    <?php else: ?>
    <input value="<?= e(Usuario::TIPOS[$u['tipo']] ?? $u['tipo']) ?>" disabled>
    <?php endif; ?>

    <label for="nome">Nome</label>
    <input id="nome" name="nome" maxlength="120" required value="<?= e($u['nome']) ?>">
    <?= field_err($erros, 'nome') ?>

    <label for="email">E-mail (usado para entrar)</label>
    <input id="email" name="email" type="email" maxlength="150" required value="<?= e($u['email']) ?>">
    <?= field_err($erros, 'email') ?>

    <label for="tel">Telefone</label>
    <input id="tel" name="telefone" type="tel" maxlength="20" value="<?= e($u['telefone'] ?? '') ?>">

    <label for="senha"><?= $novo ? 'Senha inicial' : 'Nova senha (deixe em branco para manter)' ?></label>
    <input id="senha" name="senha" type="password" minlength="8" <?= $novo ? 'required' : '' ?> autocomplete="new-password">
    <?= field_err($erros, 'senha') ?>
    <p class="hint">Mínimo de 8 caracteres. É provisória: no <?= $novo ? 'primeiro' : 'próximo' ?> login a pessoa é obrigada a criar a própria senha.</p>

    <?php if ($novo): ?>
    <label class="check"><input type="checkbox" name="enviar_email" value="1" <?= checked($u['enviar_email'] ?? 1) ?>> Enviar e-mail de boas-vindas</label>
    <p class="hint">Explica o Pylon, manda o endereço, o e-mail e a senha provisória e ensina a instalar no Android e no iPhone.</p>
    <?php endif; ?>

    <button class="btn" type="submit"><?= $novo ? 'Criar acesso' : 'Salvar alterações' ?></button>
</form>

<?php if (!$novo): ?>
<form method="post" action="<?= url('usuarios/' . (int) $u['id'] . '/ativo') ?>" class="card"
      onsubmit="return confirm('<?= $u['ativo'] ? 'Desativar este acesso?' : 'Reativar este acesso?' ?>')">
    <?= csrf_field() ?>
    <?php if ($u['ativo']): ?>
        <p class="hint" style="margin:0 0 10px">A pessoa deixa de conseguir entrar. Nada é apagado.</p>
        <button class="btn danger inline" type="submit">Desativar acesso</button>
    <?php else: ?>
        <button class="btn secondary inline" type="submit">Reativar acesso</button>
    <?php endif; ?>
</form>
<?php endif; ?>
