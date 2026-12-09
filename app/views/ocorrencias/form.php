<?php $semAlunos = !$presentes; ?>
<a class="back" href="<?= url('ocorrencias') ?>">‹ Ocorrências</a>
<h2 class="title">Registrar ocorrência</h2>
<p class="sub">Algo fora da rotina. Os responsáveis são avisados na hora.</p>

<?php if ($semAlunos): ?>
    <div class="card empty">Nenhum aluno na creche hoje. A ocorrência só pode ser registrada de quem está presente: confira a <a href="<?= url('chamada') ?>"><u>Chamada</u></a>.</div>
<?php else: ?>
<form method="post" action="<?= url('ocorrencias') ?>" class="card" id="oc-form" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <label for="aluno_id">Criança</label>
    <select id="aluno_id" name="aluno_id" required>
        <option value="">Escolha…</option>
        <?php foreach ($presentes as $a): ?>
        <option value="<?= (int) $a['id'] ?>" <?= selected((int) $d['aluno_id'] === (int) $a['id']) ?>><?= e($a['nome']) ?> · <?= e($a['turma']) ?></option>
        <?php endforeach; ?>
    </select>
    <?= field_err($erros, 'aluno_id') ?>

    <label>O que aconteceu?</label>
    <div class="opts pick">
        <?php foreach (Ocorrencia::TIPOS as $valor => [$rotulo, $icone]): ?>
        <label class="pick-i"><input type="radio" name="tipo" value="<?= e($valor) ?>" <?= checked($d['tipo'] === $valor) ?>><span class="opt"><?= $icone ?> <?= e($rotulo) ?></span></label>
        <?php endforeach; ?>
    </div>
    <?= field_err($erros, 'tipo') ?>

    <div id="campo-temp" <?= $d['tipo'] === 'febre' || $d['temperatura'] !== '' ? '' : 'hidden' ?>>
        <label for="temperatura">Temperatura (°C)</label>
        <input id="temperatura" name="temperatura" inputmode="decimal" maxlength="4" placeholder="Ex.: 38,1" value="<?= e($d['temperatura']) ?>">
        <?= field_err($erros, 'temperatura') ?>
    </div>

    <label for="observacao">Observação</label>
    <textarea id="observacao" name="observacao" maxlength="<?= Ocorrencia::MAX_OBS ?>" required placeholder="Ex.: Apresentou febre após o almoço."><?= e($d['observacao']) ?></textarea>
    <?= field_err($erros, 'observacao') ?>
    <label for="fotos">Fotos (opcional)</label>
    <input id="fotos" type="file" name="fotos[]" accept="image/jpeg,image/png,image/webp" multiple data-max="<?= Upload::OC_MAX_FOTOS ?>">
    <p class="hint">Até <?= Upload::OC_MAX_FOTOS ?> fotos. Só a equipe e os responsáveis desta criança podem ver.</p>
    <?= field_err($erros, 'fotos') ?>
    <?php if ($erros): ?><p class="hint">Se tinha escolhido fotos, escolha de novo.</p><?php endif; ?>
    <p class="hint">Hora e professor(a) são registrados automaticamente. O registro não pode ser editado depois.</p>

    <button class="btn" type="submit">Registrar e avisar responsáveis</button>
</form>
<script src="<?= url('js/saude.js') ?>"></script>
<?php endif; ?>
