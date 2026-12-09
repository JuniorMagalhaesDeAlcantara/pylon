<?php
$id = (int) $aluno['id'];
$editavel = $estado['estado'] !== 'ausente';
?>
<a class="back" href="<?= url('rotina') ?>">‹ Rotina</a>
<div class="head" style="align-items:center">
    <div>
        <h2 class="title"><?= e($aluno['nome']) ?></h2>
        <p class="sub"><?= e($aluno['turma']) ?> · hoje, <?= e(fmt_data(date('Y-m-d'))) ?> · <?= e(estado_texto($estado)) ?></p>
    </div>
    <?= avatar($aluno['nome'], $aluno['foto'], 'alunos', 'lg') ?>
</div>

<?php require __DIR__ . '/../ficha/_alerta.php'; ?>

<?php if (!$editavel): ?>
    <div class="card">
        <h3>Aluno ausente hoje</h3>
        <?php if ($falta): ?><p class="falta-box">📩 A família avisou: <strong><?= e(AvisoFalta::texto($falta)) ?></strong></p><?php endif; ?>
        <p class="hint">A rotina só é registrada de quem está na creche. Se <?= e(primeiro_nome($aluno['nome'])) ?> veio e o QR não foi lido, marque a presença na chamada.</p>
        <div class="actions"><a class="btn-sm" href="<?= url('chamada?turma=' . (int) $aluno['turma_id'] . '#aluno-' . $id) ?>">Ir para a chamada</a></div>
    </div>
    <?php if ($rotina['existe']): ?>
    <div class="card"><h3>Registrado antes</h3><?php require __DIR__ . '/_resumo.php'; ?></div>
    <?php endif; ?>
<?php else: ?>

<div id="rotina-app" class="rot-app"
     data-url="<?= e(url("rotina/$id")) ?>"
     data-csrf="<?= e(csrf_token()) ?>"
     data-estado="<?= e(json_encode(Rotina::paraCliente($rotina), JSON_UNESCAPED_UNICODE)) ?>">

    <?php foreach (['alimentacao', 'sono_status'] as $campo): ?>
    <?php $def = Rotina::CAMPOS[$campo]; ?>
    <div class="card rot">
        <h3><span class="ic"><?= $def['icone'] ?></span> <?= e($def['titulo']) ?></h3>
        <div class="opts">
            <?php foreach ($def['opcoes'] as $valor => [$rotulo, $tom]): ?>
            <button type="button" class="opt t-<?= e($tom) ?> <?= $rotina[$campo] === $valor ? 'on' : '' ?>"
                    data-campo="<?= e($campo) ?>" data-valor="<?= e($valor) ?>" aria-pressed="<?= $rotina[$campo] === $valor ? 'true' : 'false' ?>"><?= e($rotulo) ?></button>
            <?php endforeach; ?>
        </div>
        <?php if ($campo === 'sono_status'): ?>
        <div class="sono-horas" <?= $rotina['sono_status'] === 'dormiu' ? '' : 'hidden' ?>>
            <div class="hora-col">
                <label for="sono_inicio">Dormiu às</label>
                <input type="time" id="sono_inicio" data-hora="sono_inicio" value="<?= e((string) $rotina['sono_inicio']) ?>">
                <button type="button" class="btn-sm secondary" data-agora="sono_inicio">Agora</button>
            </div>
            <div class="hora-col">
                <label for="sono_fim">Acordou às</label>
                <input type="time" id="sono_fim" data-hora="sono_fim" value="<?= e((string) $rotina['sono_fim']) ?>">
                <button type="button" class="btn-sm secondary" data-agora="sono_fim">Agora</button>
            </div>
        </div>
        <p class="hint">O responsável só é avisado do sono quando o horário de acordar estiver preenchido.</p>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>

    <?php foreach (['humor', 'hidratacao', 'higiene'] as $campo): ?>
    <?php $def = Rotina::CAMPOS[$campo]; ?>
    <div class="card rot">
        <h3><span class="ic"><?= $def['icone'] ?></span> <?= e($def['titulo']) ?></h3>
        <div class="opts">
            <?php foreach ($def['opcoes'] as $valor => [$rotulo, $tom]): ?>
            <button type="button" class="opt t-<?= e($tom) ?> <?= $rotina[$campo] === $valor ? 'on' : '' ?>"
                    data-campo="<?= e($campo) ?>" data-valor="<?= e($valor) ?>" aria-pressed="<?= $rotina[$campo] === $valor ? 'true' : 'false' ?>"><?= e($rotulo) ?></button>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>

    <div class="card rot">
        <h3><span class="ic">🎨</span> Atividades</h3>
        <?php if (!$atividades): ?>
            <p class="hint">Nenhuma atividade cadastrada. Rode a migração 004.</p>
        <?php else: ?>
        <div class="ativs">
            <?php foreach ($atividades as $at): ?>
            <?php $on = in_array((int) $at['id'], $rotina['atividades'], true); ?>
            <button type="button" class="opt t-blue <?= $on ? 'on' : '' ?>" data-atividade="<?= (int) $at['id'] ?>" aria-pressed="<?= $on ? 'true' : 'false' ?>"><?= e(trim(($at['icone'] ?? '') . ' ' . $at['nome'])) ?></button>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="card rot">
        <h3><span class="ic">📝</span> Observações</h3>
        <textarea data-texto="observacoes" maxlength="1000" placeholder="Algo que os responsáveis devem saber? (salva ao sair do campo)"><?= e((string) $rotina['observacoes']) ?></textarea>
        <p class="hint">Visível para os responsáveis no perfil da criança.</p>
    </div>
</div>

<div class="pager">
    <?php if ($anterior): ?><a class="btn-sm secondary" href="<?= url('rotina/' . (int) $anterior) ?>">‹ Anterior</a><?php else: ?><span></span><?php endif; ?>
    <?php if ($proximo): ?><a class="btn-sm" href="<?= url('rotina/' . (int) $proximo) ?>">Próximo ›</a><?php else: ?><a class="btn-sm secondary" href="<?= url('rotina') ?>">Concluir</a><?php endif; ?>
</div>

<div class="toast" id="toast" role="status" aria-live="polite" hidden></div>
<script src="<?= url('js/rotina.js') ?>"></script>
<?php endif; ?>
