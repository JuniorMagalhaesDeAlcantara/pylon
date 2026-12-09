<?php $novo = empty($turma['id']); ?>
<a class="back" href="<?= url('turmas') ?>">‹ Turmas</a>
<h2 class="title"><?= $novo ? 'Nova turma' : 'Editar turma' ?></h2>

<form method="post" action="<?= url($novo ? 'turmas' : 'turmas/' . (int) $turma['id']) ?>" class="card">
    <?= csrf_field() ?>
    <label for="nome">Nome</label>
    <input id="nome" name="nome" maxlength="60" required value="<?= e($turma['nome']) ?>" placeholder="Ex.: Maternal II">
    <?= field_err($erros, 'nome') ?>

    <label for="turno">Turno</label>
    <select id="turno" name="turno">
        <?php foreach (Turma::TURNOS as $v => $r): ?>
        <option value="<?= e($v) ?>" <?= selected($turma['turno'] === $v) ?>><?= e($r) ?></option>
        <?php endforeach; ?>
    </select>
    <?= field_err($erros, 'turno') ?>

    <label>Professores da turma</label>
    <?php if (!$professores): ?>
        <p class="hint">Nenhum professor cadastrado ainda. Crie em <a href="<?= url('usuarios/novo?tipo=professor') ?>"><u>Equipe e logins</u></a> e volte aqui.</p>
    <?php else: ?>
        <?php foreach ($professores as $p): ?>
        <label class="check">
            <input type="checkbox" name="professores[]" value="<?= (int) $p['id'] ?>" <?= checked(in_array((int) $p['id'], $selecionados, true)) ?>>
            <?= e($p['nome']) ?><?= $p['ativo'] ? '' : ' (acesso desativado)' ?>
        </label>
        <?php endforeach; ?>
        <p class="hint">O professor só enxerga os alunos das turmas marcadas aqui.</p>
    <?php endif; ?>

    <button class="btn" type="submit"><?= $novo ? 'Cadastrar turma' : 'Salvar alterações' ?></button>
</form>

<?php if (!$novo): ?>
<form method="post" action="<?= url('turmas/' . (int) $turma['id'] . '/ativo') ?>" class="card"
      onsubmit="return confirm('<?= $turma['ativo'] ? 'Desativar esta turma?' : 'Reativar esta turma?' ?>')">
    <?= csrf_field() ?>
    <?php if ($turma['ativo']): ?>
        <p class="hint" style="margin:0 0 10px">Desativar esconde a turma das listas. Só é possível quando ela não tem alunos ativos.</p>
        <button class="btn danger inline" type="submit">Desativar turma</button>
    <?php else: ?>
        <button class="btn secondary inline" type="submit">Reativar turma</button>
    <?php endif; ?>
</form>
<?php endif; ?>
