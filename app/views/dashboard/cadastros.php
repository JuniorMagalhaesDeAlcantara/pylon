<?php
$passos = [
    // [rota, ícone, cor, título, explicação, total, rota do "novo", rótulo do botão]
    ['turmas',   '🏫', '',  'Turmas',          'Crie a turma e marque os professores.', $total['turmas'],   'turmas/novo',   '+ Turma'],
    ['alunos',   '🧒', 'c', 'Alunos',          'A criança e a turma dela.',             $total['alunos'],   'alunos/novo',   '+ Aluno'],
    ['pessoas',  '👨‍👩‍👧', 'b', 'Famílias',        'Pais e quem pode buscar. QR Code e login dos pais.', $total['pessoas'], 'pessoas/novo', '+ Pessoa'],
    ['usuarios', '🔑', 'd', 'Equipe e logins', 'Professores, administradores e senhas.', $total['usuarios'], 'usuarios/novo', '+ Equipe'],
];
?>
<h2 class="title">Cadastros</h2>
<p class="sub">Começando agora? Siga a ordem: turma, aluno, família.</p>

<?php foreach ($passos as [$rota, $icone, $cor, $titulo, $texto, $qtd, $novo, $botao]): ?>
<div class="card hub">
    <a class="hub-main" href="<?= url($rota) ?>">
        <span class="ico <?= $cor ?>"><?= $icone ?></span>
        <span class="grow"><strong><?= e($titulo) ?> <span class="badge off"><?= (int) $qtd ?></span></strong><small><?= e($texto) ?></small></span>
    </a>
    <div class="hub-actions">
        <a class="btn-sm secondary" href="<?= url($rota) ?>">Ver lista</a>
        <a class="btn-sm" href="<?= url($novo) ?>"><?= e($botao) ?></a>
    </div>
</div>
<?php endforeach; ?>

<?php if ($semResponsavel || $semProfessor): ?>
<div class="section-h"><span>Falta completar</span></div>
<?php foreach ($semResponsavel as $a): ?>
<a class="tip warn" href="<?= url('alunos/' . (int) $a['id'] . '/editar') ?>#vinculos"><span>⚠️</span><span class="grow"><strong><?= e($a['nome']) ?></strong><small>Aluno sem responsável</small></span><span class="chev">›</span></a>
<?php endforeach; ?>
<?php foreach ($semProfessor as $t): ?>
<a class="tip warn" href="<?= url('turmas/' . (int) $t['id'] . '/editar') ?>"><span>⚠️</span><span class="grow"><strong><?= e($t['nome']) ?></strong><small>Turma sem professor</small></span><span class="chev">›</span></a>
<?php endforeach; ?>
<?php endif; ?>

<?php if ((string) env('FINANCEIRO_ATIVO', '0') === '1'): ?>
<div class="section-h"><span>Financeiro</span></div>
<a class="tip" href="<?= url('financeiro/planos') ?>"><span>💰</span><span class="grow"><strong>Planos</strong><small>Valores das mensalidades</small></span><span class="chev">›</span></a>
<a class="tip" href="<?= url('financeiro/contratos') ?>"><span>📄</span><span class="grow"><strong>Contratos</strong><small>Responsável financeiro e vencimento</small></span><span class="chev">›</span></a>
<a class="tip" href="<?= url('financeiro/cobrancas') ?>"><span>🧾</span><span class="grow"><strong>Cobranças</strong><small>Gerar o mês e dar baixa</small></span><span class="chev">›</span></a>
<a class="tip" href="<?= url('financeiro/relatorio') ?>"><span>📊</span><span class="grow"><strong>Inadimplência</strong><small>Previsto x recebido e lembretes</small></span><span class="chev">›</span></a>
<a class="tip" href="<?= url('financeiro/encargos') ?>"><span>⚙️</span><span class="grow"><strong>Multa e juros</strong><small>Encargos por atraso</small></span><span class="chev">›</span></a>
<?php endif; ?>

<div class="section-h"><span>Sistema</span></div>
<a class="tip" href="<?= url('push/diagnostico') ?>"><span>🔔</span><span class="grow"><strong>Avisos no celular</strong><small>Ver se o push está funcionando e mandar um teste</small></span><span class="chev">›</span></a>
