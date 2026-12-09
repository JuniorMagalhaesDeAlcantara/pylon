<a class="back" href="<?= url('alunos/' . (int) $aluno['id']) ?>">‹ <?= e($aluno['nome']) ?></a>
<h2 class="title">Medicamentos</h2>
<p class="sub"><?= e($aluno['nome']) ?> · <?= e($aluno['turma']) ?></p>

<div class="actions" style="margin:0 0 14px"><a class="btn-sm" href="<?= url('medicamentos/aluno/' . (int) $aluno['id'] . '/novo') ?>">+ Cadastrar medicamento</a></div>

<?php if (!$meds): ?>
    <div class="card empty">Nenhum medicamento cadastrado para <?= e(primeiro_nome($aluno['nome'])) ?>.</div>
<?php endif; ?>

<?php foreach ($meds as $m): ?>
<div class="card <?= $m['ativo'] ? '' : 'med-off' ?>">
    <div class="vinc-top">
        <span class="grow">
            <h3 style="margin:0">💊 <?= e($m['nome']) ?></h3>
            <small><?= $m['dosagem'] ? e($m['dosagem']) . ' · ' : '' ?><?= $m['horario'] ? 'às ' . e($m['horario']) : 'se necessário' ?></small>
        </span>
        <?= $m['ativo'] ? '<span class="badge sage">Em uso</span>' : '<span class="badge off">Encerrado</span>' ?>
    </div>
    <?php if ($m['observacoes']): ?><p class="hint" style="white-space:pre-line">⚠️ <?= e($m['observacoes']) ?></p><?php endif; ?>
    <div class="actions">
        <?php if ($m['receita_arquivo']): ?>
        <a class="btn-sm secondary" href="<?= url('medicamentos/' . (int) $m['id'] . '/receita') ?>" target="_blank" rel="noopener">📄 Receita</a>
        <?php else: ?>
<<<<<<< HEAD
        <span class="badge off" style="align-self:center">Sem receita</span>
=======
        <span class="badge red" style="align-self:center">Sem receita</span>
>>>>>>> d028e9cda7d8aad2384726761bc37767e3920793
        <?php endif; ?>
        <?php if ($m['ativo'] && $estado['estado'] !== 'ausente'): ?>
        <a class="btn-sm" href="<?= url('medicamentos/' . (int) $m['id'] . '/administrar?voltar=aluno') ?>">Registrar dose</a>
        <?php endif; ?>
        <a class="btn-sm secondary" href="<?= url('medicamentos/' . (int) $m['id'] . '/editar') ?>">Editar</a>
        <form method="post" action="<?= url('medicamentos/' . (int) $m['id'] . '/ativo') ?>"
              onsubmit="return confirm('<?= $m['ativo'] ? 'Encerrar este tratamento? O histórico continua guardado.' : 'Reativar este medicamento?' ?>')">
            <?= csrf_field() ?>
            <input type="hidden" name="ativo" value="<?= $m['ativo'] ? '0' : '1' ?>">
            <button class="btn-sm <?= $m['ativo'] ? 'danger' : 'secondary' ?>" type="submit"><?= $m['ativo'] ? 'Encerrar' : 'Reativar' ?></button>
        </form>
    </div>
    <?php if ($m['ativo'] && $estado['estado'] === 'ausente'): ?><p class="hint">Aluno ausente hoje: doses só podem ser registradas de quem está na creche.</p><?php endif; ?>
</div>
<?php endforeach; ?>

<?php if ($historico): ?>
<div class="section-h"><span>Histórico de doses</span><span>últimas <?= count($historico) ?></span></div>
<div class="card list">
    <?php foreach ($historico as $x): ?>
    <div class="row" style="align-items:flex-start">
        <span class="grow">
            <strong><?= e($x['nome']) ?><?= $x['dosagem'] ? ' · ' . e($x['dosagem']) : '' ?></strong>
            <small><?= e(fmt_quando($x['data_hora'])) ?> · por <?= e(primeiro_nome($x['por'])) ?></small>
            <?php if ($x['observacao']): ?><small><?= e($x['observacao']) ?></small><?php endif; ?>
        </span>
        <?= (int) $x['administrado'] === 1 ? '<span class="badge sage">Administrado</span>' : '<span class="badge red">Não dado</span>' ?>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
