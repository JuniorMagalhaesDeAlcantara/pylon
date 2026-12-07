<?php
// Rotina do dia SOMENTE LEITURA (perfil do aluno; vale para responsável, professor e admin).
// Espera: $rotina (Rotina::doDia) e $atividades (Rotina::atividades()).
$tomBadge = ['sage' => 'sage', 'amber' => 'coral', 'red' => 'red', 'blue' => ''];
$nomesAtiv = [];
foreach ($atividades as $at) {
    $nomesAtiv[(int) $at['id']] = trim(($at['icone'] ?? '') . ' ' . $at['nome']);
}
?>
<?php if (!$rotina['existe']): ?>
    <p class="hint" style="margin:0">Ainda sem registros neste dia.</p>
<?php else: ?>
<dl class="kv">
    <?php foreach (Rotina::CAMPOS as $campo => $def): ?>
        <?php if ($rotina[$campo] === null) { continue; } ?>
        <?php [$rotulo, $tom] = $def['opcoes'][$rotina[$campo]]; ?>
        <dt><?= $def['icone'] ?> <?= e($def['titulo']) ?></dt>
        <dd>
            <span class="badge <?= $tomBadge[$tom] ?>"><?= e($rotulo) ?></span>
            <?php if ($campo === 'sono_status' && $rotina['sono_inicio']): ?>
                <small><?= $rotina['sono_fim'] ? 'das ' . e($rotina['sono_inicio']) . ' às ' . e($rotina['sono_fim']) : 'desde ' . e($rotina['sono_inicio']) . ' (ainda dormindo)' ?></small>
            <?php endif; ?>
        </dd>
    <?php endforeach; ?>
    <?php if ($rotina['atividades']): ?>
        <dt>🎨 Atividades</dt>
        <dd><span class="badges" style="margin:0">
            <?php foreach ($rotina['atividades'] as $aid): ?><span class="badge"><?= e($nomesAtiv[$aid] ?? 'Atividade') ?></span><?php endforeach; ?>
        </span></dd>
    <?php endif; ?>
    <?php if ($rotina['observacoes']): ?>
        <dt>📝 Observações</dt>
        <dd style="white-space:pre-line"><?= e($rotina['observacoes']) ?></dd>
    <?php endif; ?>
</dl>
<?php if ($rotina['professor']): ?>
    <p class="hint" style="margin:10px 0 0">Registrado por <?= e(primeiro_nome($rotina['professor'])) ?></p>
<?php endif; ?>
<?php endif; ?>
