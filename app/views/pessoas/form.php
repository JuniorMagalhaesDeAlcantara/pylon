<?php $novo = empty($pessoa['id']); ?>
<a class="back" href="<?= url($novo ? ($aluno ? 'alunos/' . (int) $aluno['id'] . '/editar' : 'pessoas') : 'pessoas/' . (int) $pessoa['id']) ?>">‹ Voltar</a>
<h2 class="title"><?= $novo ? 'Nova pessoa' : 'Editar cadastro' ?></h2>
<?php if ($aluno): ?><p class="sub">Será vinculada a <strong><?= e($aluno['nome']) ?></strong> ao salvar.</p><?php endif; ?>

<form method="post" action="<?= url($novo ? 'pessoas' : 'pessoas/' . (int) $pessoa['id']) ?>" class="card" autocomplete="off">
    <?= csrf_field() ?>
    <?php if ($aluno): ?><input type="hidden" name="aluno_id" value="<?= (int) $aluno['id'] ?>"><?php endif; ?>

    <label for="nome">Nome completo</label>
    <input id="nome" name="nome" maxlength="120" required value="<?= e($pessoa['nome']) ?>">
    <?= field_err($erros, 'nome') ?>

    <div class="two">
        <div>
            <label for="parentesco">Parentesco</label>
            <input id="parentesco" name="parentesco" maxlength="40" value="<?= e($pessoa['parentesco']) ?>" placeholder="Mãe, Pai, Avó…">
        </div>
        <div>
            <label for="tel">Telefone</label>
            <input id="tel" name="telefone" type="tel" maxlength="20" value="<?= e($pessoa['telefone']) ?>">
        </div>
    </div>

    <label for="doc">Documento (CPF ou RG)</label>
    <input id="doc" name="documento" maxlength="30" value="<?= e($pessoa['documento']) ?>">
    <p class="hint">Só para conferência na recepção. Não vai dentro do QR Code.</p>

    <?php if ($aluno): ?>
    <label class="check"><input type="checkbox" name="is_responsavel" value="1" checked> Responsável legal deste aluno</label>
    <label class="check"><input type="checkbox" name="pode_buscar" value="1" checked> Pode buscar</label>
    <?php endif; ?>

    <h3 style="margin-top:22px">Acesso ao sistema</h3>
    <p class="hint" style="margin-top:0">Opcional. Quem não precisa ver nada no app (ex.: avó que só busca) fica sem login.</p>

    <label for="usuario_id">Ligar a um login existente</label>
    <select id="usuario_id" name="usuario_id">
        <option value="">Sem login</option>
        <?php foreach ($usuarios as $u): ?>
        <option value="<?= (int) $u['id'] ?>" <?= selected((int) $pessoa['usuario_id'] === (int) $u['id']) ?>><?= e($u['nome']) ?> — <?= e($u['email']) ?></option>
        <?php endforeach; ?>
    </select>
    <?= field_err($erros, 'usuario_id') ?>

    <label for="novo_email">…ou criar um login agora</label>
    <div class="two">
        <div>
            <input id="novo_email" name="novo_email" type="email" maxlength="150" placeholder="E-mail" value="<?= e($login['email'] ?? '') ?>">
            <?= field_err($erros, 'novo_email') ?>
        </div>
        <div>
            <input name="nova_senha" type="password" minlength="8" placeholder="Senha (mín. 8)" autocomplete="new-password">
            <?= field_err($erros, 'nova_senha') ?>
        </div>
    </div>

    <button class="btn" type="submit"><?= $novo ? 'Cadastrar e gerar QR Code' : 'Salvar alterações' ?></button>
</form>
