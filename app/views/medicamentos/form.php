<?php $novo = empty($med['id']); ?>
<a class="back" href="<?= url('medicamentos/aluno/' . (int) $aluno['id']) ?>">‹ Medicamentos de <?= e(primeiro_nome($aluno['nome'])) ?></a>
<h2 class="title"><?= $novo ? 'Novo medicamento' : 'Editar medicamento' ?></h2>
<p class="sub"><?= e($aluno['nome']) ?></p>

<form method="post" action="<?= url($novo ? 'medicamentos/aluno/' . (int) $aluno['id'] : 'medicamentos/' . (int) $med['id']) ?>" class="card" enctype="multipart/form-data">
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
    <textarea id="observacoes" name="observacoes" maxlength="1000" placeholder="Ex.: dar após o almoço"><?= e((string) $med['observacoes']) ?></textarea>

<<<<<<< HEAD
    <label for="receita">Receita médica <?= !$novo && !empty($med['receita_arquivo']) ? '(envie só para trocar)' : '(opcional)' ?></label>
=======
    <label for="receita">Receita médica <?= $novo ? '' : '(envie só para trocar)' ?></label>
>>>>>>> d028e9cda7d8aad2384726761bc37767e3920793
    <?php if (!$novo && !empty($med['receita_arquivo'])): ?>
    <p class="hint receita-atual">📄 <a href="<?= url('medicamentos/' . (int) $med['id'] . '/receita') ?>" target="_blank" rel="noopener"><?= e($med['receita_nome'] ?: 'Ver receita') ?></a>
        <?php if (!empty($med['receita_em'])): ?> · enviada em <?= e(fmt_data($med['receita_em'])) ?><?= !empty($med['receita_por_nome']) ? ' por ' . e(primeiro_nome($med['receita_por_nome'])) : '' ?><?php endif; ?></p>
    <?php elseif (!$novo): ?>
<<<<<<< HEAD
    <p class="hint">Nenhuma receita anexada.</p>
    <?php endif; ?>
    <input id="receita" name="receita" type="file" accept="image/jpeg,image/png,image/webp,application/pdf">
=======
    <p class="hint receita-falta">⚠️ Este medicamento ainda não tem receita anexada.</p>
    <?php endif; ?>
    <input id="receita" name="receita" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" <?= $novo ? 'required' : '' ?>>
>>>>>>> d028e9cda7d8aad2384726761bc37767e3920793
    <p class="hint">Foto ou PDF da receita, com o nome da criança, o remédio, a dose e a assinatura do médico. Até <?= Upload::RECEITA_MAX_MB ?> MB. Pelo celular dá para fotografar na hora.</p>
    <?= field_err($erros, 'receita') ?>
    <?php if (isset($erros['receita']) || ($erros && $novo)): ?><p class="hint">Por segurança, o arquivo precisa ser escolhido de novo.</p><?php endif; ?>

    <button class="btn" type="submit"><?= $novo ? 'Cadastrar' : 'Salvar alterações' ?></button>
</form>
