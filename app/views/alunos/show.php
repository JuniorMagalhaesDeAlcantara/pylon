<a class="back" href="<?= url('alunos') ?>">‹ Voltar</a>
<div class="head head-perfil">
    <div>
        <h2 class="title"><?= e($aluno['nome']) ?></h2>
        <p class="sub"><?= e($aluno['turma']) ?> · nasc. <?= e(fmt_data($aluno['data_nascimento'])) ?></p>
    </div>
    <?= avatar($aluno['nome'], $aluno['foto'], 'alunos', 'lg') ?>
</div>

<form class="filters" method="get" action="<?= url('alunos/' . (int) $aluno['id']) ?>">
    <div class="line">
        <input type="date" name="data" value="<?= e($dia) ?>" max="<?= e(date('Y-m-d')) ?>" aria-label="Dia">
        <button class="btn-sm" type="submit">Ver dia</button>
    </div>
</form>

<?php require __DIR__ . '/../ficha/_alerta.php'; ?>

<?php if ($user['tipo'] === 'admin'): ?>
<div class="card">
    <h3>Responsáveis e autorizados</h3>
    <?php if (!$vinculos): ?>
        <p class="hint">Ninguém vinculado ainda.</p>
    <?php else: ?>
    <div class="list-in">
        <?php foreach ($vinculos as $v): ?>
        <a class="row" href="<?= url('pessoas/' . (int) $v['pessoa_id']) ?>">
            <?= avatar($v['nome'], null, 'pessoas') ?>
            <span class="grow">
                <strong><?= e($v['nome']) ?></strong>
                <small><?= e($v['parentesco'] ?: '—') ?></small>
                <span class="badges">
                    <?php if ($v['is_responsavel']): ?><span class="badge">Responsável</span><?php endif; ?>
                    <?php if ($v['pode_buscar']): ?><span class="badge sage">Pode buscar</span><?php endif; ?>
                    <?php if (!$v['ativo']): ?><span class="badge off">Inativa</span><?php endif; ?>
                </span>
            </span>
            <span class="chev">›</span>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <div class="actions"><a class="btn-sm secondary" href="<?= url('alunos/' . (int) $aluno['id'] . '/editar') ?>">Editar cadastro e vínculos</a></div>
</div>
<?php endif; ?>

<?php $interno = $user['tipo'] !== 'responsavel'; ?>
<div class="card">
    <div class="vinc-top">
        <span class="grow"><h3 style="margin:0"><?= $ehHoje ? 'Hoje' : e(fmt_data($dia)) ?></h3><small><?= e(estado_texto($estado, $ehHoje, $interno)) ?></small></span>
        <?= $falta && $estado['estado'] === 'ausente' ? falta_badge($falta, 'ausente') : estado_badge($estado['estado']) ?>
    </div>
    <?php if ($falta): ?>
    <p class="falta-box">📩 <?= $user['tipo'] === 'responsavel' ? 'Você avisou' : 'A família avisou' ?>: <strong><?= e(AvisoFalta::texto($falta)) ?></strong>
        <small><?= e(primeiro_nome($falta['autor'])) ?> · <?= e(fmt_quando($falta['criado_em'])) ?><?= $falta['dia_inicio'] !== $falta['dia_fim'] ? ' · período ' . e(AvisoFalta::periodo($falta)) : '' ?></small></p>
    <?php endif; ?>
    <?php if ($user['tipo'] === 'responsavel' && $ehHoje && !$falta && $estado['estado'] === 'ausente'): ?>
    <div class="actions"><a class="btn-sm secondary" href="<?= url('faltas?aluno=' . (int) $aluno['id']) ?>">📩 Avisar que não vem</a></div>
    <?php endif; ?>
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

<div class="card">
    <h3>Rotina<?= $ehHoje ? ' de hoje' : ' · ' . e(fmt_data($dia)) ?></h3>
    <?php require __DIR__ . '/../rotina/_resumo.php'; ?>
    <?php if ($ehHoje && $interno): ?>
        <?php if ($estado['estado'] !== 'ausente'): ?>
        <div class="actions"><a class="btn-sm" href="<?= url('rotina/' . (int) $aluno['id']) ?>">Registrar rotina</a></div>
        <?php else: ?>
        <p class="hint">Para registrar a rotina, o aluno precisa constar como presente. <a href="<?= url('chamada?turma=' . (int) $aluno['turma_id'] . '#aluno-' . (int) $aluno['id']) ?>">Ir para a chamada</a></p>
        <?php endif; ?>
    <?php endif; ?>
</div>

<a class="card ficha-card" href="<?= url('alunos/' . (int) $aluno['id'] . '/saude') ?>">
    <span class="ico c">🩺</span>
    <span class="grow">
        <strong>Ficha de saúde e emergência</strong>
        <?php if (!$ficha['existe']): ?>
        <small class="ficha-pend">Ainda não preenchida<?= $user['tipo'] !== 'professor' ? ' · toque para preencher' : '' ?></small>
        <?php else: ?>
        <small><?= $alertaSaude ? 'Alergias e cuidados · contatos · plano' : 'Sem alergias informadas · contatos · plano' ?> · atualizada <?= e(fmt_data($ficha['atualizado_em'])) ?></small>
        <?php endif; ?>
    </span>
    <span class="chev">›</span>
</a>

<?php if (!empty($aluno['observacoes'])): ?>
<div class="card">
    <h3>Observações do cadastro</h3>
    <p style="margin:0;white-space:pre-line"><?= e($aluno['observacoes']) ?></p>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../saude/_ocorrencias.php'; ?>
<?php require __DIR__ . '/../saude/_medicamentos.php'; ?>
