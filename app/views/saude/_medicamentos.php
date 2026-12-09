<?php
// Medicamentos no perfil do aluno. Espera: $aluno, $dia, $ehHoje, $interno, $medicamentos (ativos), $doses (do dia).
if (!$medicamentos && !$doses && !$interno) { return; } // responsável sem remédio: não ocupa espaço
?>
<div class="card">
    <h3>Medicamentos</h3>
    <?php if (!$medicamentos): ?>
        <p class="hint" style="margin:0">Nenhum medicamento em uso.</p>
    <?php else: ?>
    <div class="list" style="padding:0;box-shadow:none;border:0">
        <?php foreach ($medicamentos as $m): ?>
        <div class="row" style="min-height:0;padding:8px 0">
            <span class="grow">
                <strong>💊 <?= e($m['nome']) ?><?= $m['dosagem'] ? ' · ' . e($m['dosagem']) : '' ?></strong>
                <small><?= $m['horario'] ? 'às ' . e($m['horario']) : 'se necessário' ?><?= $m['observacoes'] ? ' · ' . e(mb_strimwidth($m['observacoes'], 0, 60, '…')) : '' ?></small>
            </span>
            <?php if (!empty($m['receita_arquivo'])): ?>
            <a class="badge" href="<?= url('medicamentos/' . (int) $m['id'] . '/receita') ?>" target="_blank" rel="noopener">📄 Receita</a>
            <?php elseif ($interno): ?>
<<<<<<< HEAD
            <span class="badge off">Sem receita</span>
=======
            <span class="badge red">Sem receita</span>
>>>>>>> d028e9cda7d8aad2384726761bc37767e3920793
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if ($doses): ?>
    <h3 style="margin-top:14px;font-size:16px"><?= $ehHoje ? 'Doses de hoje' : 'Doses em ' . e(fmt_data($dia)) ?></h3>
    <?php foreach ($doses as $x): ?>
    <div class="mv">
        <span><?= (int) $x['administrado'] === 1 ? '✅' : '🚫' ?> <?= e($x['nome']) ?> às <?= e(fmt_hora($x['data_hora'])) ?><?= (int) $x['administrado'] === 1 ? '' : ' (não administrado' . ($x['observacao'] ? ': ' . e($x['observacao']) : '') . ')' ?></span>
        <small class="mv-op">por <?= e(primeiro_nome($x['por'])) ?></small>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>

    <?php if ($interno): ?>
    <div class="actions"><a class="btn-sm secondary" href="<?= url('medicamentos/aluno/' . (int) $aluno['id']) ?>">Gerenciar e histórico</a></div>
    <?php endif; ?>
</div>
