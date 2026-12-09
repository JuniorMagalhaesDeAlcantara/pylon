<?php
$novo = empty($pessoa['id']);
$atualId = (int) ($pessoa['usuario_id'] ?? 0);
$modo = (string) ($_POST['modo_login'] ?? ($atualId ? 'existente' : 'nenhum'));
$escolhido = (int) ($_POST['usuario_id'] ?? $atualId);
$papelMarcado = (string) ($_POST['papel'] ?? 'responsavel');
?>
<a class="back" href="<?= url($novo ? ($aluno ? 'alunos/' . (int) $aluno['id'] . '/editar' : 'pessoas') : 'pessoas/' . (int) $pessoa['id']) ?>">‹ Voltar</a>
<h2 class="title"><?= $novo ? 'Nova pessoa da família' : 'Editar cadastro' ?></h2>
<p class="sub"><?= $aluno ? 'Passo 2 de 2: quem cuida de <strong>' . e($aluno['nome']) . '</strong>' : 'Pai, mãe ou quem está autorizado a buscar' ?></p>

<form method="post" action="<?= url($novo ? 'pessoas' : 'pessoas/' . (int) $pessoa['id']) ?>" autocomplete="off">
    <?= csrf_field() ?>
    <?php if ($aluno): ?><input type="hidden" name="aluno_id" value="<?= (int) $aluno['id'] ?>"><?php endif; ?>

    <fieldset class="card">
        <legend>Dados</legend>
        <label for="nome">Nome completo</label>
        <input id="nome" name="nome" maxlength="120" required value="<?= e($pessoa['nome']) ?>">
        <?= field_err($erros, 'nome') ?>

        <div class="two">
            <div>
                <label for="parentesco">Parentesco <em>opcional</em></label>
                <input id="parentesco" name="parentesco" maxlength="40" value="<?= e($pessoa['parentesco']) ?>" placeholder="Mãe, Pai, Avó…" list="parentescos">
                <datalist id="parentescos"><option>Mãe</option><option>Pai</option><option>Avó</option><option>Avô</option><option>Tia</option><option>Tio</option></datalist>
            </div>
            <div>
                <label for="tel">Telefone <em>opcional</em></label>
                <input id="tel" name="telefone" type="tel" maxlength="20" value="<?= e($pessoa['telefone']) ?>">
            </div>
        </div>

        <label for="doc">CPF ou RG <em>opcional, para conferir na recepção</em></label>
        <input id="doc" name="documento" maxlength="30" value="<?= e($pessoa['documento']) ?>">
    </fieldset>

    <?php if ($aluno): ?>
    <fieldset class="card">
        <legend>O que é de <?= e(primeiro_nome($aluno['nome'])) ?>?</legend>
        <?php foreach ([
            'responsavel' => ['Responsável', 'Pai, mãe ou tutor. Vê a criança no app e pode buscar.'],
            'buscar'      => ['Só pode buscar', 'Autorizado na portaria. Não vê informações da criança.'],
            'contato'     => ['Só contato', 'Fica registrado, mas não busca.'],
        ] as $k => [$t, $d]): ?>
        <label class="choice"><input type="radio" name="papel" value="<?= $k ?>" <?= checked($papelMarcado === $k) ?>>
            <span class="grow"><strong><?= $t ?></strong><small><?= $d ?></small></span></label>
        <?php endforeach; ?>
    </fieldset>
    <?php endif; ?>

    <fieldset class="card" id="acesso">
        <legend>Acesso ao app</legend>
        <label class="choice"><input type="radio" name="modo_login" value="nenhum" <?= checked($modo === 'nenhum') ?>>
            <span class="grow"><strong>Sem login</strong><small>Só usa o QR Code na portaria.</small></span></label>
        <label class="choice"><input type="radio" name="modo_login" value="novo" <?= checked($modo === 'novo') ?>>
            <span class="grow"><strong>Criar login</strong><small>Para acompanhar a criança pelo celular.</small></span></label>
        <?php if ($usuarios): ?>
        <label class="choice"><input type="radio" name="modo_login" value="existente" <?= checked($modo === 'existente') ?>>
            <span class="grow"><strong><?= $atualId ? 'Manter ou trocar o login' : 'Usar um login que já existe' ?></strong><small>Escolha na lista.</small></span></label>
        <?php endif; ?>
        <?= field_err($erros, 'modo_login') ?>

        <div data-modo="novo">
            <label for="novo_email">E-mail</label>
            <input id="novo_email" name="novo_email" type="email" maxlength="150" value="<?= e($login['email'] ?? '') ?>" data-obrigatorio>
            <?= field_err($erros, 'novo_email') ?>
            <label for="nova_senha">Senha provisória <em>mínimo 8</em></label>
            <div class="pw">
                <input id="nova_senha" name="nova_senha" type="password" minlength="8" maxlength="72" autocomplete="new-password" data-obrigatorio>
                <button class="btn-sm secondary" type="button" data-ver="nova_senha">Mostrar</button>
            </div>
            <button class="link-gerar" type="button" data-gerar="nova_senha">Gerar uma senha</button>
            <?= field_err($erros, 'nova_senha') ?>
            <label class="check"><input type="checkbox" name="enviar_email" value="1" <?= checked($_SERVER['REQUEST_METHOD'] === 'GET' || !empty($_POST['enviar_email'])) ?>> Enviar e-mail de boas-vindas com o login</label>
        </div>

        <?php if ($usuarios): ?>
        <div data-modo="existente">
            <label for="usuario_id">Login</label>
            <select id="usuario_id" name="usuario_id" data-obrigatorio>
                <option value="">Escolha…</option>
                <?php foreach ($usuarios as $u): ?>
                <option value="<?= (int) $u['id'] ?>" <?= selected($escolhido === (int) $u['id']) ?>><?= e($u['nome']) ?> — <?= e($u['email']) ?></option>
                <?php endforeach; ?>
            </select>
            <?= field_err($erros, 'usuario_id') ?>
        </div>
        <?php endif; ?>
    </fieldset>

    <button class="btn" type="submit"><?= $novo ? 'Cadastrar' : 'Salvar alterações' ?></button>
</form>
<script src="<?= url('js/cadastro.js') ?>"></script>
