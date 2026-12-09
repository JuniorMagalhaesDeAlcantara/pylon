<?php
$id = (int) $aluno['id'];
$f = $ficha;
$resp = $user['tipo'] === 'responsavel';
$nada = !$f['alergias'] && !$f['restricoes'] && !$f['cuidados'];
?>
<a class="back no-print" href="<?= url("alunos/$id") ?>">‹ <?= e(primeiro_nome($aluno['nome'])) ?></a>
<div class="head" style="align-items:center">
    <div>
        <h2 class="title">Ficha de saúde</h2>
        <p class="sub"><?= e($aluno['nome']) ?> · <?= e($aluno['turma']) ?> · nasc. <?= e(fmt_data($aluno['data_nascimento'])) ?></p>
    </div>
    <?= avatar($aluno['nome'], $aluno['foto'], 'alunos', 'lg') ?>
</div>

<?php if (!$f['existe']): ?>
    <div class="tip warn">
        <span>📝</span>
        <span class="grow"><strong>Ficha ainda não preenchida</strong>
        <small><?= $podeEditar ? 'Alergias, restrições e contatos ajudam a equipe numa emergência.' : 'Peça à família ou à secretaria para preencher.' ?></small></span>
    </div>
<?php endif; ?>

<?php if ($f['existe'] && $f['alergia_grave']): ?>
    <div class="saude-alerta grave" role="alert"><span class="saude-alerta-ico">🚨</span><span class="grow"><strong>ALERGIA GRAVE: <?= e($f['alergias']) ?></strong><small>Já teve reação grave. Em caso de reação: ligue 192 (SAMU) e depois os contatos abaixo.</small></span></div>
<?php endif; ?>

<div class="card">
    <h3>Alergias e cuidados</h3>
    <?php if ($f['existe'] && $nada): ?>
        <p class="hint" style="margin:0">✅ Nenhuma alergia, restrição ou cuidado especial informado.</p>
    <?php else: ?>
    <dl class="kv ficha-kv">
        <dt>⚠️ Alergias</dt><dd><?= $f['alergias'] ? nl2br(e($f['alergias'])) : '<span class="hint">Nenhuma</span>' ?></dd>
        <dt>🍽️ Restrições</dt><dd><?= $f['restricoes'] ? nl2br(e($f['restricoes'])) : '<span class="hint">Nenhuma</span>' ?></dd>
        <dt>❗ Cuidados</dt><dd><?= $f['cuidados'] ? nl2br(e($f['cuidados'])) : '<span class="hint">Nenhum</span>' ?></dd>
    </dl>
    <?php endif; ?>
</div>

<div class="card">
    <h3>Contatos de emergência</h3>
    <?php if (!$contatos && !$responsaveis): ?>
        <p class="hint" style="margin:0">Nenhum telefone cadastrado.</p>
    <?php endif; ?>
    <?php foreach ($contatos as $i => $c): ?>
    <a class="row tel-row" href="<?= e(tel_link($c['telefone'])) ?>">
        <span class="ordem"><?= $i + 1 ?></span>
        <span class="grow"><strong><?= e($c['nome']) ?></strong><small><?= e($c['parentesco'] ?: 'Contato') ?> · <?= e($c['telefone']) ?></small></span>
        <span class="btn-sm secondary no-print">📞 Ligar</span>
    </a>
    <?php endforeach; ?>
    <?php if ($responsaveis): ?>
    <div class="section-h" style="margin:14px 0 4px"><span>Responsáveis e autorizados</span></div>
    <?php foreach ($responsaveis as $v): ?>
    <a class="row tel-row" href="<?= e(tel_link($v['telefone'])) ?>">
        <span class="grow"><strong><?= e($v['nome']) ?></strong><small><?= e($v['parentesco'] ?: '—') ?> · <?= e($v['telefone']) ?></small></span>
        <span class="btn-sm secondary no-print">📞 Ligar</span>
    </a>
    <?php endforeach; ?>
    <?php endif; ?>
</div>

<div class="card">
    <h3>Plano e atendimento</h3>
    <dl class="kv">
        <dt>Plano de saúde</dt><dd><?= $f['plano_saude'] ? e($f['plano_saude']) : 'Não tem / não informado' ?><?= $f['plano_carteirinha'] ? '<small>nº ' . e($f['plano_carteirinha']) . '</small>' : '' ?></dd>
        <dt>Pediatra</dt><dd><?= $f['pediatra'] ? e($f['pediatra']) : '—' ?><?php if ($f['pediatra_telefone']): ?> <a href="<?= e(tel_link($f['pediatra_telefone'])) ?>"><small><?= e($f['pediatra_telefone']) ?></small></a><?php endif; ?></dd>
        <dt>Hospital</dt><dd><?= $f['hospital'] ? e($f['hospital']) : '—' ?></dd>
    </dl>
</div>

<?php if ($f['existe']): ?>
<p class="hint">Atualizada em <?= e(fmt_data($f['atualizado_em'])) ?> às <?= e(fmt_hora($f['atualizado_em'])) ?><?= $f['atualizado_por_nome'] ? ' por ' . e($f['atualizado_por_nome']) . ($f['atualizado_por_tipo'] === 'responsavel' ? ' (família)' : ' (secretaria)') : '' ?>.</p>
<?php endif; ?>

<div class="actions no-print">
    <?php if ($podeEditar): ?><a class="btn-sm" href="<?= url("alunos/$id/saude/editar") ?>"><?= $f['existe'] ? 'Atualizar ficha' : 'Preencher ficha' ?></a><?php endif; ?>
    <?php if ($f['existe']): ?><button class="btn-sm secondary" type="button" onclick="window.print()">🖨️ Imprimir</button><?php endif; ?>
</div>
<?php if ($resp): ?><p class="hint no-print">Mudou alguma coisa (nova alergia, troca de plano)? Atualize aqui: a professora vê na hora.</p><?php endif; ?>
