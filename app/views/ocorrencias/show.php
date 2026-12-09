<?php [$rotulo, $icone] = Ocorrencia::TIPOS[$oc['tipo']]; ?>
<a class="back" href="<?= url('ocorrencias?aluno=' . (int) $oc['aluno_id']) ?>">‹ Ocorrências de <?= e(primeiro_nome($oc['aluno'])) ?></a>
<div class="head" style="align-items:center">
    <div>
        <h2 class="title"><?= $icone ?> <?= e($rotulo) ?></h2>
        <p class="sub"><?= e($oc['aluno']) ?> · <?= e($oc['turma']) ?></p>
    </div>
    <?= avatar($oc['aluno'], $oc['foto'], 'alunos', 'lg') ?>
</div>

<div class="card">
    <dl class="kv">
        <dt>Data</dt><dd><?= e(fmt_data($oc['data_hora'])) ?></dd>
        <dt>Hora</dt><dd><?= e(fmt_hora($oc['data_hora'])) ?></dd>
        <?php if ($oc['temperatura'] !== null): ?><dt>Temperatura</dt><dd><strong><?= e(Ocorrencia::fmtTemperatura($oc['temperatura'])) ?></strong></dd><?php endif; ?>
        <dt>Professor(a)</dt><dd><?= e($oc['professor']) ?></dd>
    </dl>
    <h3 style="margin-top:16px">Observação</h3>
    <p style="margin:0;white-space:pre-line"><?= e($oc['observacao']) ?></p>
</div>

<?php if ($fotos): ?>
<div class="card">
    <h3>Fotos</h3>
    <div class="oc-fotos">
        <?php foreach ($fotos as $n => $f): $src = url('ocorrencias/' . (int) $oc['id'] . '/foto/' . (int) $f['id']); ?>
        <a href="<?= $src ?>" target="_blank" rel="noopener"><img src="<?= $src ?>" alt="Foto <?= $n + 1 ?> da ocorrência"></a>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <h3>Ciente do responsável</h3>
    <?php if (!$cientes): ?><p style="margin:0"><span class="badge coral">Aguardando ciente</span></p><?php endif; ?>
    <?php foreach ($cientes as $c): ?>
    <div class="oc-ciente">
        <?php if ($c['origem'] === 'sistema'): ?>
            <strong>✓ <?= e($c['nome']) ?></strong>
            <small>Pelo sistema em <?= e(fmt_data($c['assinado_em'])) ?> às <?= e(fmt_hora($c['assinado_em'])) ?></small>
        <?php else: ?>
            <strong>✓ Assinado na folha</strong>
            <small>Marcado por <?= e(primeiro_nome($c['registrado_por_nome'])) ?> em <?= e(fmt_data($c['registrado_em'])) ?></small>
        <?php endif; ?>
        <?php if ($c['parecer']): ?><p><b>Parecer:</b> <?= e($c['parecer']) ?></p><?php endif; ?>
        <?php if ($c['assinatura_arquivo']): ?><img class="assin-img" src="<?= url('ocorrencias/' . (int) $oc['id'] . '/assinatura/' . (int) $c['id']) ?>" alt="Assinatura de <?= e($c['nome']) ?>"><?php endif; ?>
    </div>
    <?php endforeach; ?>
    <div class="actions"><a class="btn-sm secondary" href="<?= url('ocorrencias/' . (int) $oc['id'] . '/imprimir') ?>">🖨️ Imprimir</a></div>

    <?php if ($interno && !$cientes): ?>
    <form method="post" action="<?= url('ocorrencias/' . (int) $oc['id'] . '/ciente-papel') ?>" style="margin-top:14px"
          onsubmit="return confirm('Confirma que o responsável assinou a folha? Isso não pode ser desfeito.')">
        <?= csrf_field() ?>
        <label class="check"><input type="checkbox" name="assinado" value="1" required> O responsável assinou na folha</label>
        <?= field_err($erros, 'assinado') ?>
        <button class="btn-sm" type="submit">Salvar</button>
    </form>
    <?php endif; ?>
</div>

<?php if ($pedirCiente): ?>
<form method="post" action="<?= url('ocorrencias/' . (int) $oc['id'] . '/ciente') ?>" class="card" id="ciente-form">
    <?= csrf_field() ?>
    <h3>Dar o meu ciente</h3>
    <label class="check"><input type="checkbox" name="ciente" value="1" required> Li e estou ciente desta ocorrência</label>
    <?= field_err($erros, 'ciente') ?>

    <label for="parecer">Meu parecer (opcional)</label>
    <textarea id="parecer" name="parecer" maxlength="<?= Ocorrencia::MAX_PARECER ?>" placeholder="Ex.: Em casa passou bem. Vamos levar ao pediatra."><?= e($old['parecer']) ?></textarea>

    <label>Assinatura (opcional)</label>
    <canvas id="assin-pad" class="assin-pad" width="600" height="200" aria-label="Área para assinar com o dedo"></canvas>
    <input type="hidden" name="assinatura" id="assinatura">
    <button class="btn-sm secondary" type="button" id="assin-limpar">Limpar assinatura</button>
    <?= field_err($erros, 'assinatura') ?>

    <p class="hint">Depois de enviado, não dá para alterar.</p>
    <button class="btn" type="submit">Confirmar ciente</button>
</form>
<script src="<?= url('js/assinatura.js') ?>"></script>
<?php endif; ?>

<?php if ($interno && $temPerfil): ?>
<div class="actions"><a class="btn-sm secondary" href="<?= url('alunos/' . (int) $oc['aluno_id']) ?>">Ver perfil do aluno</a></div>
<?php endif; ?>
