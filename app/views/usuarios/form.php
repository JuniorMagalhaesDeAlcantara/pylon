<?php
$novo = empty($u['id']);
$souEu = $souEu ?? false;
$perfis = [
    'professor' => ['🍎', 'Professor(a)', 'Vê só as turmas dele(a): chamada, rotina, saúde e mural.'],
    'admin'     => ['🛡️', 'Administrador(a)', 'Acesso total: cadastros, portaria, todas as crianças e outros logins.'],
];
?>
<a class="back" href="<?= url('usuarios') ?>">‹ Equipe e logins</a>
<h2 class="title"><?= $novo ? 'Novo membro da equipe' : e($u['nome']) ?></h2>
<p class="sub"><?= $novo ? 'Professor(a) ou administrador(a)' : e(Usuario::TIPOS[$u['tipo']] ?? $u['tipo']) . ($souEu ? ' · este é o seu acesso' : '') ?></p>

<?php if ($novo): ?>
<a class="tip" href="<?= url('pessoas/novo') ?>"><span>👨‍👩‍👧</span><span class="grow"><strong>É pai, mãe ou familiar?</strong><small>Cadastre em Famílias: o login é criado junto.</small></span><span class="chev">›</span></a>
<?php endif; ?>

<form method="post" action="<?= url($novo ? 'usuarios' : 'usuarios/' . (int) $u['id']) ?>" autocomplete="off">
    <?= csrf_field() ?>

    <?php if ($novo): ?>
    <fieldset class="card">
        <legend>Qual é o perfil?</legend>
        <?php foreach ($perfis as $v => [$icone, $nome, $desc]): ?>
        <label class="choice"><input type="radio" name="tipo" value="<?= $v ?>" required <?= checked($u['tipo'] === $v) ?>>
            <span class="choice-ico"><?= $icone ?></span><span class="grow"><strong><?= $nome ?></strong><small><?= $desc ?></small></span></label>
        <?php endforeach; ?>
        <?= field_err($erros, 'tipo') ?>
    </fieldset>
    <?php endif; ?>

    <fieldset class="card">
        <legend>Dados</legend>
        <label for="nome">Nome completo</label>
        <input id="nome" name="nome" maxlength="120" required value="<?= e($u['nome']) ?>">
        <?= field_err($erros, 'nome') ?>

        <label for="email">E-mail <em>usado para entrar</em></label>
        <input id="email" name="email" type="email" maxlength="150" required value="<?= e($u['email']) ?>">
        <?= field_err($erros, 'email') ?>

        <label for="tel">Telefone <em>opcional</em></label>
        <input id="tel" name="telefone" type="tel" maxlength="20" value="<?= e($u['telefone'] ?? '') ?>">
    </fieldset>

    <fieldset class="card">
        <legend>Senha</legend>
        <label for="senha"><?= $novo ? 'Senha provisória' : 'Nova senha provisória <em>em branco mantém a atual</em>' ?></label>
        <div class="pw">
            <input id="senha" name="senha" type="password" minlength="8" maxlength="72" <?= $novo ? 'required' : '' ?> autocomplete="new-password">
            <button class="btn-sm secondary" type="button" data-ver="senha">Mostrar</button>
        </div>
        <button class="link-gerar" type="button" data-gerar="senha">Gerar uma senha</button>
        <?= field_err($erros, 'senha') ?>
        <p class="hint">Mínimo de 8 caracteres. No <?= $novo ? 'primeiro' : 'próximo' ?> login a pessoa cria a própria senha.</p>

        <?php if ($novo): ?>
        <label class="check"><input type="checkbox" name="enviar_email" value="1" <?= checked($u['enviar_email'] ?? 1) ?>> Enviar e-mail de boas-vindas com o login</label>
        <?php endif; ?>
    </fieldset>

    <button class="btn" type="submit"><?= $novo ? 'Criar acesso' : 'Salvar alterações' ?></button>
</form>

<?php if (!$novo && !$souEu): ?>
<form method="post" action="<?= url('usuarios/' . (int) $u['id'] . '/ativo') ?>" class="zona"
      onsubmit="return confirm('<?= $u['ativo'] ? 'Desativar este acesso?' : 'Reativar este acesso?' ?>')">
    <?= csrf_field() ?>
    <?php if ($u['ativo']): ?>
        <p class="hint">A pessoa deixa de conseguir entrar. Nada é apagado.</p>
        <button class="btn danger inline" type="submit">Desativar acesso</button>
    <?php else: ?>
        <button class="btn secondary inline" type="submit">Reativar acesso</button>
    <?php endif; ?>
</form>
<?php endif; ?>
<script src="<?= url('js/cadastro.js') ?>"></script>
