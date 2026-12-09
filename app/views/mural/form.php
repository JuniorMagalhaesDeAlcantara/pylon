<?php
$admin = $user['tipo'] === 'admin';
$tipo = $old['tipo'];
$tipos = ['post' => '📷 Recado / foto', 'aviso' => '📢 Aviso', 'evento' => '📅 Evento'];
$visivel = fn (string $so): string => in_array($tipo, explode(' ', $so), true) ? '' : 'hidden';
?>
<a class="back" href="<?= url('mural') ?>">‹ Mural</a>
<h2 class="title">Nova publicação</h2>
<p class="sub"><?= $admin ? 'Recado, aviso da coordenação ou evento' : 'Compartilhe um momento com as famílias da sua turma' ?></p>

<form method="post" action="<?= url('mural') ?>" enctype="multipart/form-data" class="card" id="form-post">
    <?= csrf_field() ?>

    <?php if ($admin): ?>
    <div class="seg" role="radiogroup" aria-label="Tipo de publicação">
        <?php foreach ($tipos as $k => $rot): ?>
        <label><input type="radio" name="tipo" value="<?= $k ?>" <?= checked($tipo === $k) ?>><span><?= $rot ?></span></label>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <input type="hidden" name="tipo" value="post">
    <?php endif; ?>

    <label for="turma_id">Para quem</label>
    <select name="turma_id" id="turma_id">
        <?php if ($admin): ?>
            <option value="">Toda a creche</option>
        <?php elseif (count($turmas) !== 1): ?>
            <option value="">Escolha a turma…</option>
        <?php endif; ?>
        <?php foreach ($turmas as $t): ?>
            <option value="<?= (int) $t['id'] ?>" <?= selected((string) $old['turma_id'] === (string) $t['id'] || (!$admin && count($turmas) === 1)) ?>><?= e($t['nome']) ?></option>
        <?php endforeach; ?>
    </select>
    <?= field_err($erros, 'turma_id') ?>

    <div data-so="aviso evento" <?= $visivel('aviso evento') ?>>
        <label for="titulo">Título</label>
        <input type="text" name="titulo" id="titulo" maxlength="150" value="<?= e($old['titulo']) ?>" placeholder="Ex.: Reunião de pais">
        <?= field_err($erros, 'titulo') ?>
    </div>

    <div data-so="evento" <?= $visivel('evento') ?>>
        <div class="two">
            <div><label for="evento_data">Data</label><input type="date" name="evento_data" id="evento_data" value="<?= e($old['evento_data']) ?>"><?= field_err($erros, 'evento_data') ?></div>
            <div><label for="evento_hora">Hora (opcional)</label><input type="time" name="evento_hora" id="evento_hora" value="<?= e($old['evento_hora']) ?>"><?= field_err($erros, 'evento_hora') ?></div>
        </div>
        <label for="evento_cat">Categoria</label>
        <select name="evento_cat" id="evento_cat">
            <?php foreach ($categorias as $k => $rot): ?><option value="<?= $k ?>" <?= selected($old['evento_cat'] === $k) ?>><?= e($rot) ?></option><?php endforeach; ?>
        </select>
    </div>

    <label for="texto">Mensagem</label>
    <textarea name="texto" id="texto" maxlength="2000" rows="4" placeholder="Conte como foi o dia, escreva o aviso…"><?= e($old['texto']) ?></textarea>
    <?= field_err($erros, 'texto') ?>

    <div data-so="post aviso evento">
        <label>Fotos <small class="hint" style="font-weight:600">(até <?= Feed::MAX_FOTOS ?>)</small></label>
        <label class="foto-add" for="fotos">📷 Escolher fotos</label>
        <input type="file" name="fotos[]" id="fotos" accept="image/jpeg,image/png,image/webp" multiple hidden data-max="<?= Feed::MAX_FOTOS ?>">
        <div class="previews" id="previews"></div>
        <?= field_err($erros, 'fotos') ?>
    </div>

    <?php if ($admin): ?>
    <label class="check"><input type="checkbox" name="fixado" value="1" <?= checked($old['fixado']) ?>> Fixar no topo do mural</label>
    <p class="hint">Avisos e eventos também geram uma notificação para as famílias.</p>
    <?php endif; ?>

    <button class="btn" type="submit">Publicar</button>
</form>
