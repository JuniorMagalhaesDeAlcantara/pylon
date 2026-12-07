<h2 class="title">Saúde</h2>
<p class="sub">Ocorrências e medicamentos · <?= e(fmt_data(date('Y-m-d'))) ?></p>

<div class="tiles">
    <a class="tile" href="<?= url('medicamentos') ?>">
        <span class="ico c">💊</span>Medicamentos
        <small><?= $pendentes ? (int) $pendentes . ' para dar hoje' . ($atrasados ? ' · ' . (int) $atrasados . ' atrasado(s)' : '') : 'Nada pendente hoje' ?></small>
    </a>
    <a class="tile" href="<?= url('ocorrencias') ?>">
        <span class="ico d">🚨</span>Ocorrências
        <small><?= $ocorrenciasHoje ? (int) $ocorrenciasHoje . ' hoje' : 'Nenhuma hoje' ?></small>
    </a>
    <a class="tile big" href="<?= url('ocorrencias/novo') ?>"><span class="ico">🌡️</span><span>Registrar ocorrência<small>Febre, queda, machucado e outros</small></span></a>
</div>
