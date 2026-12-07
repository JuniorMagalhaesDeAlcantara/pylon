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
<?php if ($interno): ?>
<div class="actions"><a class="btn-sm secondary" href="<?= url('alunos/' . (int) $oc['aluno_id']) ?>">Ver perfil do aluno</a></div>
<?php endif; ?>
