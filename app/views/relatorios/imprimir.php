<?php
$kpi = static fn (string $valor, string $rotulo, string $cor = ''): string => '<div class="kpi ' . $cor . '"><b>' . e($valor) . '</b><span>' . e($rotulo) . '</span></div>';
$classePct = static fn (?int $p): string => $p === null ? '' : ($p < Relatorio::FREQ_MINIMA ? 'ruim' : ($p >= 90 ? 'bom' : ''));
$porTurma = [];
foreach ($freq['alunos'] as $a) {
    $porTurma[$a['turma']][] = $a;
}
?>
<div class="folha">
    <div class="topo">
        <div>
            <h1><?= e((string) env('APP_INSTITUICAO', 'Estrela Cadente')) ?></h1>
            Relatório de frequência, saúde e ocorrências<?= $admin ? ' e portaria' : '' ?>
        </div>
        <div class="dir"><b><?= e(fmt_data($de)) ?> a <?= e(fmt_data($ate)) ?></b><br><?= e($nomeTurma) ?></div>
    </div>
    <p class="meta">Gerado em <?= date('d/m/Y H:i') ?> por <?= e($user['nome'] ?? '') ?>.</p>

    <h2>Resumo do período</h2>
    <div class="kpis">
        <?= $kpi($freq['media'] === null ? '–' : (int) $freq['media'] . '%', 'Frequência média', 'verde') ?>
        <?= $kpi((string) (int) $freq['dias'], 'Dias de aula') ?>
        <?= $kpi((string) (int) $freq['abaixo'], 'Alunos abaixo de ' . Relatorio::FREQ_MINIMA . '%', 'verm') ?>
        <?= $kpi((string) count($freq['alunos']), 'Alunos no relatório') ?>
        <?= $kpi((string) (int) $oc['total'], 'Ocorrências', 'verm') ?>
        <?= $kpi((string) (int) $oc['semCiente'], 'Sem ciente da família', 'amar') ?>
        <?= $kpi((string) (int) $med['dadas'], 'Doses dadas', 'verde') ?>
        <?= $kpi((string) (int) $med['naoDadas'], 'Doses não dadas', 'amar') ?>
        <?php if ($admin): ?>
        <?= $kpi((string) (int) $port['entradas'], 'Entradas', 'verde') ?>
        <?= $kpi((string) (int) $port['saidas'], 'Saídas') ?>
        <?= $kpi((string) count($port['forcadas']), 'Saídas forçadas', 'verm') ?>
        <?= $kpi((string) (int) $port['ajustes'], 'Ajustes manuais na chamada') ?>
        <?php endif; ?>
    </div>

    <h2>Frequência</h2>
    <p class="vazio" style="font-style:normal">Dia de aula = dia em que alguma criança veio. Feriados e fins de semana não contam como falta. Frequência abaixo de <?= Relatorio::FREQ_MINIMA ?>% em vermelho.</p>
    <?php if (!$freq['alunos']): ?>
        <p class="vazio">Nenhum aluno neste período.</p>
    <?php else: ?>
    <div class="graf-grid">
        <?= RelatorioGraficos::freqPorDia($freq, $de, $ate) ?>
        <?= RelatorioGraficos::freqFaixas($freq) ?>
        <?= RelatorioGraficos::freqPorTurma($freq) ?>
    </div>
    <?php foreach ($porTurma as $nome => $lista): ?>
    <h3><?= e($nome) ?> · <?= count($lista) ?> aluno(s)</h3>
    <table>
        <thead><tr><th>Aluno</th><th class="n">Dias de aula</th><th class="n">Presenças</th><th class="n">Faltas</th><th class="n">Frequência</th><th class="n">Situação</th></tr></thead>
        <tbody>
        <?php foreach ($lista as $a): ?>
        <tr>
            <td><?= e($a['nome']) ?></td>
            <td class="n"><?= (int) $a['dias'] ?></td>
            <td class="n"><?= (int) $a['presencas'] ?></td>
            <td class="n"><?= (int) $a['faltas'] ?></td>
            <td class="n <?= $classePct($a['pct']) ?>"><?= $a['pct'] === null ? '–' : (int) $a['pct'] . '%' ?></td>
            <td class="n"><?= (int) $a['ativo'] ? 'Ativo' : 'Inativo' ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endforeach; ?>
    <?php endif; ?>

    <h2 class="nova">Saúde e ocorrências</h2>
    <div class="graf-grid">
        <?= RelatorioGraficos::ocTipos($oc) ?>
        <?= RelatorioGraficos::doses($med) ?>
        <?= RelatorioGraficos::ocPorDia($oc, $de, $ate) ?>
        <?= RelatorioGraficos::ocPorTurma($oc) ?>
    </div>

    <h3>Ocorrências (<?= (int) $oc['total'] ?>)</h3>
    <?php if (!$oc['lista']): ?>
        <p class="vazio">Nenhuma ocorrência no período.</p>
    <?php else: ?>
    <table>
        <thead><tr><th>Data e hora</th><th>Aluno</th><th>Turma</th><th>Tipo</th><th class="n">Temp.</th><th>Observação</th><th>Registrado por</th><th>Ciente</th></tr></thead>
        <tbody>
        <?php foreach ($oc['lista'] as $o): ?>
        <tr>
            <td class="n"><?= e(fmt_data($o['data_hora'])) ?><br><?= e(fmt_hora($o['data_hora'])) ?></td>
            <td><?= e($o['nome']) ?></td>
            <td><?= e($o['turma']) ?></td>
            <td><?= e(Ocorrencia::TIPOS[$o['tipo']][0]) ?></td>
            <td class="n"><?= e($o['temperatura'] !== null ? Ocorrencia::fmtTemperatura($o['temperatura']) : '') ?></td>
            <td class="obs"><?= e((string) $o['observacao']) ?></td>
            <td><?= e($o['professor']) ?></td>
            <td class="<?= (int) $o['ciente'] ? '' : 'ruim' ?>"><?= (int) $o['ciente'] ? 'Sim' . ($o['ciente_nome'] ? ' · ' . e($o['ciente_nome']) : '') : 'Pendente' ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <h3>Medicamentos (<?= (int) ($med['dadas'] + $med['naoDadas']) ?> dose(s))</h3>
    <?php if (!$med['todas']): ?>
        <p class="vazio">Nenhuma dose registrada no período.</p>
    <?php else: ?>
    <table>
        <thead><tr><th>Data e hora</th><th>Aluno</th><th>Turma</th><th>Medicamento</th><th>Dosagem</th><th>Situação</th><th>Motivo</th><th>Registrado por</th></tr></thead>
        <tbody>
        <?php foreach ($med['todas'] as $d): $dado = (int) $d['administrado'] === 1; ?>
        <tr>
            <td class="n"><?= e(fmt_data($d['data_hora'])) ?><br><?= e(fmt_hora($d['data_hora'])) ?></td>
            <td><?= e($d['aluno']) ?></td>
            <td><?= e($d['turma']) ?></td>
            <td><?= e($d['remedio']) ?></td>
            <td><?= e((string) $d['dosagem']) ?></td>
            <td class="<?= $dado ? 'bom' : 'ruim' ?>"><?= $dado ? 'Dado' : 'NÃO dado' ?></td>
            <td class="obs"><?= e((string) $d['observacao']) ?></td>
            <td><?= e($d['por']) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <?php if ($admin): ?>
    <h2 class="nova">Portaria</h2>
    <p><b><?= (int) $port['entradas'] ?></b> entrada(s) · <b><?= (int) $port['saidas'] ?></b> saída(s) · <b><?= count($port['forcadas']) ?></b> saída(s) forçada(s) · <b><?= (int) $port['ajustes'] ?></b> ajuste(s) manual(is) na chamada.</p>
    <div class="graf-grid"><?= RelatorioGraficos::portPorDia($port, $de, $ate) ?></div>
    <h3>Saídas forçadas</h3>
    <?php if (!$port['forcadas']): ?>
        <p class="vazio">Nenhuma saída forçada no período.</p>
    <?php else: ?>
    <table>
        <thead><tr><th>Data e hora</th><th>Aluno</th><th>Retirado(a) por</th><th>Liberado por</th><th>Motivo</th></tr></thead>
        <tbody>
        <?php foreach ($port['forcadas'] as $f): ?>
        <tr>
            <td class="n"><?= e(fmt_data($f['data_hora'])) ?><br><?= e(fmt_hora($f['data_hora'])) ?></td>
            <td><?= e($f['aluno']) ?></td>
            <td><?= e($f['pessoa']) ?></td>
            <td><?= e((string) $f['operador']) ?></td>
            <td class="obs"><?= e((string) $f['motivo']) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
    <?php endif; ?>

    <div class="rodape">Gerado pelo Pylon em <?= date('d/m/Y H:i') ?>. Documento de uso interno: contém dados de saúde de crianças.</div>
</div>
