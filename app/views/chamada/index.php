<h2 class="title">Chamada do dia</h2>
<p class="sub"><?= e(fmt_data($dia)) ?><?= $ehHoje ? ' · hoje' : '' ?> · automática pela portaria · você pode corrigir manualmente</p>

<form class="filters" method="get" action="<?= url('chamada') ?>">
    <div class="line">
        <input type="date" name="data" value="<?= e($dia) ?>" max="<?= e(date('Y-m-d')) ?>" aria-label="Dia">
        <select name="turma" aria-label="Turma">
            <option value="0">Todas as turmas</option>
            <?php foreach ($turmas as $id => $nome): ?>
            <option value="<?= (int) $id ?>" <?= selected($turma === $id) ?>><?= e($nome) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn-sm" type="submit">Ver</button>
    </div>
</form>

<div class="stats">
    <div class="stat sage"><div class="num"><?= (int) $resumo['presentes'] ?></div><div class="lbl"><?= $ehHoje ? 'Na creche' : 'Ficaram' ?></div></div>
    <div class="stat"><div class="num"><?= (int) $resumo['saiu'] ?></div><div class="lbl">Já saíram</div></div>
    <div class="stat red"><div class="num"><?= (int) $resumo['ausentes'] ?></div><div class="lbl">Ausentes</div></div>
</div>
<?php if ($avisadas): ?><p class="hint" style="margin:0 2px 10px">📩 <?= (int) $avisadas ?> ausência(s) avisada(s) pela família</p><?php endif; ?>

<?php if (!$porTurma): ?>
    <div class="card empty">Nenhum aluno para mostrar.</div>
<?php endif; ?>

<?php foreach ($porTurma as $nomeTurma => $lista): ?>
<?php $vieram = count(array_filter($lista, fn ($a) => $a['estado'] !== 'ausente')); ?>
<div class="section-h"><span><?= e($nomeTurma) ?></span><span><?= $vieram ?>/<?= count($lista) ?> vieram</span></div>
<div class="card list">
    <?php foreach ($lista as $a): ?>
    <div class="row chamada-row" id="aluno-<?= (int) $a['id'] ?>">
        <a class="grow chamada-link" href="<?= url('alunos/' . (int) $a['id']) ?>">
            <?= avatar($a['nome'], $a['foto']) ?>
            <span class="grow">
                <strong><?= e($a['nome']) ?></strong>
                <small><?= e(estado_texto($a, $ehHoje)) ?></small>
                <?php if ($f = $faltas[(int) $a['id']] ?? null): ?>
                <small class="falta-txt"><?= e(AvisoFalta::MOTIVOS[$f['motivo']][0] ?? '📩') ?> <?= e(AvisoFalta::texto($f)) ?> — <?= e(primeiro_nome($f['autor'])) ?>, <?= e(fmt_quando($f['criado_em'])) ?></small>
                <?php endif; ?>
                <?= saude_badges($alertas[(int) $a['id']] ?? null) ?>
                <?php if ($a['manual']): ?>
                <small>Ajuste manual<?= $a['ajuste_por'] ? ' por ' . e(primeiro_nome($a['ajuste_por'])) : '' ?> às <?= e(fmt_hora($a['ajuste_em'])) ?><?= $a['ajuste_motivo'] ? ' · ' . e($a['ajuste_motivo']) : '' ?></small>
                <?php endif; ?>
            </span>
        </a>
        <div class="acoes">
            <?= $a['estado'] === 'ausente' && isset($faltas[(int) $a['id']]) ? falta_badge($faltas[(int) $a['id']], 'ausente') : estado_badge($a['estado']) ?>
            <form method="post" action="<?= url('chamada/ajuste') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="aluno_id" value="<?= (int) $a['id'] ?>">
                <input type="hidden" name="data" value="<?= e($dia) ?>">
                <input type="hidden" name="turma" value="<?= (int) $turma ?>">
                <?php if ($a['estado'] === 'ausente' && !$a['manual']): ?>
                    <button class="btn-sm secondary" name="acao" value="presente" type="submit">Entrada manual</button>
                <?php elseif ($a['estado'] === 'presente' && $ehHoje): ?>
                    <button class="btn-sm" name="acao" value="saida" type="submit">Saída manual</button>
                <?php endif; ?>
                <?php if ($a['manual']): ?>
                    <button class="btn-sm secondary" name="acao" value="automatico" type="submit">Desfazer manual</button>
                <?php elseif ($a['estado'] !== 'ausente'): ?>
                    <button class="btn-sm danger" name="acao" value="ausente" type="submit">Marcar ausente</button>
                <?php endif; ?>
            </form>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endforeach; ?>
