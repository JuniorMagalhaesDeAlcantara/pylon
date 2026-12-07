<?php
// Ocorrências do dia no perfil do aluno. Espera: $aluno, $dia, $ehHoje, $estado, $interno, $ocorrencias.
?>
<div class="card">
    <h3>Ocorrências<?= $ehHoje ? ' de hoje' : ' · ' . e(fmt_data($dia)) ?></h3>
    <?php if (!$ocorrencias): ?>
        <p class="hint" style="margin:0">Nenhuma ocorrência neste dia.</p>
    <?php else: ?>
    <div class="list" style="padding:0;box-shadow:none;border:0">
        <?php foreach ($ocorrencias as $o): ?>
        <a class="row" href="<?= url('ocorrencias/' . (int) $o['id']) ?>">
            <span class="oc-ico t-<?= e($o['tipo']) ?>"><?= Ocorrencia::TIPOS[$o['tipo']][1] ?></span>
            <span class="grow">
                <strong><?= e(Ocorrencia::TIPOS[$o['tipo']][0]) ?><?= $o['temperatura'] !== null ? ' · ' . e(Ocorrencia::fmtTemperatura($o['temperatura'])) : '' ?></strong>
                <small><?= e(fmt_hora($o['data_hora'])) ?> · <?= e(mb_strimwidth($o['observacao'], 0, 60, '…')) ?></small>
            </span>
            <span class="chev">›</span>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <div class="actions">
        <a class="btn-sm secondary" href="<?= url('ocorrencias?aluno=' . (int) $aluno['id']) ?>">Histórico</a>
        <?php if ($interno && $ehHoje && $estado['estado'] !== 'ausente'): ?>
        <a class="btn-sm" href="<?= url('ocorrencias/novo?aluno=' . (int) $aluno['id']) ?>">+ Registrar</a>
        <?php endif; ?>
    </div>
</div>
