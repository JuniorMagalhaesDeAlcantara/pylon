<a class="back" href="<?= url('alunos') ?>">‹ Voltar</a>
<div class="head" style="align-items:center">
    <div>
        <h2 class="title"><?= e($aluno['nome']) ?></h2>
        <p class="sub"><?= e($aluno['turma']) ?> · nasc. <?= e(fmt_data($aluno['data_nascimento'])) ?></p>
    </div>
    <?= avatar($aluno['nome'], $aluno['foto'], 'alunos', 'lg') ?>
</div>

<?php if ($user['tipo'] === 'admin'): ?>
<div class="card">
    <h3>Responsáveis e autorizados</h3>
    <?php if (!$vinculos): ?>
        <p class="hint">Ninguém vinculado ainda.</p>
    <?php else: ?>
    <div class="list" style="padding:0;box-shadow:none">
        <?php foreach ($vinculos as $v): ?>
        <a class="row" href="<?= url('pessoas/' . (int) $v['pessoa_id']) ?>">
            <?= avatar($v['nome'], null, 'pessoas') ?>
            <span class="grow">
                <strong><?= e($v['nome']) ?></strong>
                <small><?= e($v['parentesco'] ?: '—') ?></small>
            </span>
            <span class="badges">
                <?php if ($v['is_responsavel']): ?><span class="badge">Responsável</span><?php endif; ?>
                <?php if ($v['pode_buscar']): ?><span class="badge sage">Pode buscar</span><?php endif; ?>
                <?php if (!$v['ativo']): ?><span class="badge off">Inativa</span><?php endif; ?>
            </span>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <div class="actions"><a class="btn-sm secondary" href="<?= url('alunos/' . (int) $aluno['id'] . '/editar') ?>">Editar cadastro e vínculos</a></div>
</div>
<?php endif; ?>

<div class="card">
    <div class="vinc-top">
        <span class="grow"><h3 style="margin:0">Hoje</h3><small><?= e(estado_texto($hoje, true, $user['tipo'] !== 'responsavel')) ?></small></span>
        <?= estado_badge($hoje['estado']) ?>
    </div>
    <?php if ($movs): ?>
    <div style="margin-top:8px">
        <?php foreach ($movs as $m): ?>
        <div class="mv">
            <span><span class="chip <?= e($m['tipo']) ?>"><?= $m['tipo'] === 'entrada' ? 'Entrada' : 'Saída' ?></span>
                <?= e(fmt_hora($m['data_hora'])) ?> · <?= e($m['pessoa']) ?>
                <?php if ($m['forcado'] && $user['tipo'] === 'admin'): ?><span class="badge coral">Forçada</span><?php endif; ?></span>
            <?php if ($user['tipo'] === 'admin'): ?><small class="mv-op">por <?= e(primeiro_nome((string) $m['operador'])) ?></small><?php endif; ?>
        </div>
        <?php if ($user['tipo'] === 'admin' && $m['forcado'] && $m['motivo']): ?>
        <div class="hint" style="margin:0 0 6px">Motivo: <?= e($m['motivo']) ?></div>
        <?php endif; ?>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<div class="card empty">Rotina e ocorrências entram aqui nas próximas etapas.</div>
