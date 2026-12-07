<?php $novo = empty($med['id']); ?>
<a class="back" href="<?= url('medicamentos/aluno/' . (int) $aluno['id']) ?>">‹ Medicamentos de <?= e(primeiro_nome($aluno['nome'])) ?></a>
<h2 class="title"><?= $novo ? 'Novo medicamento' : 'Editar medicamento' ?></h2>
<p class="sub"><?= e($aluno['nome']) ?></p>

<form method="post" action="<?= url($novo ? 'medicamentos/aluno/' . (int) $aluno['id'] : 'medicamentos/' . (int) $med['id']) ?>" class="card">
    <?= csrf_field() ?>
    <label for="nome">Medicamento</label>
    <input id="nome" name="nome" maxlength="120" required value="<?= e($med['nome']) ?>" placeholder="Ex.: Dipirona">
    <?= field_err($erros, 'nome') ?>

    <label for="dosagem">Dosagem</label>
    <input id="dosagem" name="dosagem" maxlength="60" value="<?= e((string) $med['dosagem']) ?>" placeholder="Ex.: 10 gotas · 5 ml">

    <label for="horario">Horário previsto</label>
    <input id="horario" type="time" name="horario" value="<?= e((string) ($med['horario'] ?? '')) ?>">
    <p class="hint">Deixe em branco para remédio "se necessário" (ex.: só se tiver febre).</p>
    <?= field_err($erros, 'horario') ?>

    <label for="observacoes">Observações</label>
    <textarea id="observacoes" name="observacoes" maxlength="1000" placeholder="Ex.: dar após o almoço · receita médica com a secretaria"><?= e((string) $med['observacoes']) ?></textarea>

    <button class="btn" type="submit"><?= $novo ? 'Cadastrar' : 'Salvar alterações' ?></button>
</form>
