<?php
$rotulo = ['admin' => 'Administração', 'professor' => 'Professor(a)', 'responsavel' => 'Responsável'][$user['tipo']] ?? '';
?>
<div class="hero">
    <h2>Olá, <?= e(primeiro_nome($user['nome'])) ?>! 👋</h2>
    <p><?= e($rotulo) ?> · <?= e(fmt_data(date('Y-m-d'))) ?></p>
</div>

<?php if ($user['tipo'] === 'responsavel'): ?>
    <?php if ($naoLidas): ?>
    <a class="flash flash-ok" style="display:block" href="<?= url('notificacoes') ?>"><?= (int) $naoLidas ?> aviso(s) novo(s) ›</a>
    <?php endif; ?>

    <?php if ((string) env('FINANCEIRO_ATIVO', '0') === '1'): ?>
    <a class="tip" href="<?= url('mensalidades') ?>"><span>💰</span><span class="grow"><strong>Minhas mensalidades</strong><small>Vencimentos e pagamentos</small></span><span class="chev">›</span></a>
    <?php endif; ?>

    <div class="tiles">
        <a class="tile big" href="<?= url('meu-qr') ?>"><span class="ico">📱</span><span>Meu QR Code<small>Mostre na portaria para buscar ou deixar</small></span></a>
        <a class="tile" href="<?= url('faltas') ?>"><span class="ico b">📩</span>Avisar falta<small>Doença, consulta, viagem</small></a>
        <a class="tile" href="<?= url(count($alunos) === 1 ? 'alunos/' . (int) $alunos[0]['id'] . '/saude' : 'alunos') ?>"><span class="ico c">🩺</span>Ficha de saúde<small>Alergias e contatos</small></a>
    </div>

    <?php if (!$alunos): ?>
        <div class="card empty">Nenhum filho vinculado ao seu acesso. Procure a secretaria.</div>
    <?php else: ?>
    <div class="section-h">Hoje</div>
    <div class="card list">
        <?php foreach ($alunos as $a): ?>
        <a class="row" href="<?= url('alunos/' . (int) $a['id']) ?>">
            <?= avatar($a['nome'], $a['foto']) ?>
            <span class="grow">
                <strong><?= e($a['nome']) ?></strong>
                <small><?= e(estado_texto($a, true, false)) ?></small>
                <?php if ($f = $faltas[(int) $a['id']] ?? null): ?><small class="falta-txt">📩 Você avisou: <?= e(AvisoFalta::texto($f)) ?></small><?php endif; ?>
            </span>
            <?= $a['estado'] === 'ausente' && isset($faltas[(int) $a['id']]) ? falta_badge($faltas[(int) $a['id']], 'ausente') : estado_badge($a['estado']) ?>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

<?php else: ?>
    <div class="stats">
        <div class="stat sage"><div class="num"><?= (int) $resumo['presentes'] ?></div><div class="lbl">Na creche</div></div>
        <div class="stat"><div class="num"><?= (int) $resumo['saiu'] ?></div><div class="lbl">Já saíram</div></div>
        <div class="stat red"><div class="num"><?= (int) $resumo['ausentes'] ?></div><div class="lbl">Ausentes</div></div>
    </div>
    <p class="hint" style="margin:0 2px 16px">de <?= (int) $resumo['total'] ?> aluno(s) · atualizado a cada registro na portaria</p>
    <div class="tiles">
        <?php if ($user['tipo'] === 'professor'): ?><a class="tile big" href="<?= url('rotina') ?>"><span class="ico">🍽️</span><span>Registrar rotina<small>Alimentação, sono, humor e atividades</small></span></a><?php endif; ?>
        <?php if ($user['tipo'] === 'admin'): ?><a class="tile" href="<?= url('portaria') ?>"><span class="ico">📷</span>Portaria<small>Ler QR Code</small></a><?php endif; ?>
        <a class="tile" href="<?= url('chamada') ?>"><span class="ico c">✅</span>Chamada<small>Presenças do dia</small></a>
        <?php if ($user['tipo'] === 'admin'): ?><a class="tile" href="<?= url('rotina') ?>"><span class="ico b">🍽️</span>Rotina<small>Registro do dia</small></a><?php endif; ?>
        <a class="tile" href="<?= url('saude') ?>"><span class="ico c">🚨</span>Saúde / Ocorrência<small>Ocorrências e remédios</small></a>
        <a class="tile" href="<?= url('alunos') ?>"><span class="ico b">🧒</span>Alunos<small>Fichas e turmas</small></a>
        <a class="tile" href="<?= url('relatorios') ?>"><span class="ico d">📊</span>Relatórios<small><?= $user['tipo'] === 'admin' ? 'Frequência, saúde, ocorrências e portaria' : 'Frequência, saúde e ocorrências' ?></small></a>
        <?php if ($user['tipo'] === 'admin'): ?><a class="tile" href="<?= url('cadastros') ?>"><span class="ico d">🗂️</span>Cadastros<small>Alunos, famílias e equipe</small></a><?php endif; ?>
        <?php if ($user['tipo'] === 'admin' && (string) env('FINANCEIRO_ATIVO', '0') === '1'): ?><a class="tile" href="<?= url('financeiro') ?>"><span class="ico c">💰</span>Financeiro<small>Cobranças e mensalidades</small></a><?php endif; ?>
    </div>

    <?php
    $porId = array_column($alunos, null, 'id');
    $avisadas = array_filter($faltas, fn ($f) => ($porId[(int) $f['aluno_id']]['estado'] ?? '') === 'ausente');
    ?>
    <?php if ($avisadas): ?>
    <div class="section-h"><span>Faltas avisadas hoje</span><span><?= count($avisadas) ?></span></div>
    <div class="card list">
        <?php foreach ($avisadas as $aid => $f): $a = $porId[$aid]; ?>
        <a class="row" href="<?= url('alunos/' . (int) $aid) ?>">
            <?= avatar($a['nome'], $a['foto']) ?>
            <span class="grow"><strong><?= e($a['nome']) ?></strong><small><?= e(AvisoFalta::MOTIVOS[$f['motivo']][0] ?? '📩') ?> <?= e(AvisoFalta::texto($f)) ?></small><small><?= e($a['turma']) ?> · <?= e(primeiro_nome($f['autor'])) ?>, <?= e(fmt_quando($f['criado_em'])) ?></small></span>
            <span class="chev">›</span>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if ($alertas): ?>
    <div class="section-h"><span>Atenção à saúde</span><span><?= count($alertas) ?></span></div>
    <div class="card list">
        <?php foreach ($alunos as $a): $aid = (int) $a['id']; $al = $alertas[$aid] ?? null; if (!$al) { continue; } ?>
        <a class="row" href="<?= url('alunos/' . (int) $aid . '/saude') ?>">
            <?= avatar($a['nome'], $a['foto']) ?>
            <span class="grow">
                <strong><?= e($a['nome']) ?></strong>
                <small><?= e(mb_strimwidth(implode(' · ', array_filter([$al['alergias'] ? 'Alergia: ' . $al['alergias'] : null, $al['restricoes'] ? 'Não pode: ' . $al['restricoes'] : null, $al['cuidados']])), 0, 110, '…')) ?></small>
                <?= saude_badges($al) ?>
            </span>
            <span class="chev">›</span>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
<?php endif; ?>
