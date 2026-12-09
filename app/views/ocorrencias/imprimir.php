<?php [$rotulo] = Ocorrencia::TIPOS[$oc['tipo']]; ?>
<div class="tools">
    <a href="<?= url('ocorrencias/' . (int) $oc['id']) ?>">‹ Voltar</a>
    <button type="button" onclick="window.print()">Imprimir</button>
</div>
<div class="folha">
    <div class="topo">
        <div><h1><?= e((string) env('APP_INSTITUICAO', 'Estrela Cadente')) ?></h1>Registro de ocorrência</div>
        <div>Nº <?= (int) $oc['id'] ?><br><?= e(fmt_data($oc['data_hora'])) ?> às <?= e(fmt_hora($oc['data_hora'])) ?></div>
    </div>

    <div class="dados">
        <div><b>Criança:</b> <?= e($oc['aluno']) ?></div>
        <div><b>Nascimento:</b> <?= e(fmt_data($oc['data_nascimento'])) ?></div>
        <div><b>Turma:</b> <?= e($oc['turma']) ?></div>
        <div><b>Professor(a):</b> <?= e($oc['professor']) ?></div>
        <div><b>Tipo:</b> <?= e($rotulo) ?></div>
        <?php if ($oc['temperatura'] !== null): ?><div><b>Temperatura:</b> <?= e(Ocorrencia::fmtTemperatura($oc['temperatura'])) ?></div><?php endif; ?>
    </div>

    <h2>O que aconteceu</h2>
    <p class="texto"><?= e($oc['observacao']) ?></p>

    <?php if ($fotos): ?>
    <h2>Fotos</h2>
    <div class="fotos">
        <?php foreach ($fotos as $f): ?><img src="<?= url('ocorrencias/' . (int) $oc['id'] . '/foto/' . (int) $f['id']) ?>" alt="Foto da ocorrência"><?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if ($cientes): ?>
    <h2>Ciente do responsável</h2>
    <?php foreach ($cientes as $c): ?>
    <div class="ciente">
        <?php if ($c['origem'] === 'sistema'): ?>
            <b><?= e($c['nome']) ?></b> — ciente pelo sistema em <?= e(fmt_data($c['assinado_em'])) ?> às <?= e(fmt_hora($c['assinado_em'])) ?>
        <?php else: ?>
            Assinado na folha. Marcado no sistema por <?= e($c['registrado_por_nome']) ?> em <?= e(fmt_data($c['registrado_em'])) ?>.
        <?php endif; ?>
        <?php if ($c['parecer']): ?><p class="texto">Parecer: <?= e($c['parecer']) ?></p><?php endif; ?>
        <?php if ($c['assinatura_arquivo']): ?><img src="<?= url('ocorrencias/' . (int) $oc['id'] . '/assinatura/' . (int) $c['id']) ?>" alt="Assinatura"><?php endif; ?>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>

    <div class="assinar">
        <?php if (!$cientes): // sem ciente ainda: a folha vai para o responsável assinar ?>
        <h2>Ciente do responsável (assinatura à caneta)</h2>
        <p>Declaro que fui informado(a) sobre esta ocorrência.</p>
        <div>Parecer do responsável:</div>
        <div class="linha"></div><div class="linha"></div><div class="linha"></div><div class="linha"></div>
        <div class="campos" style="margin-top:10mm"><div>Nome do responsável</div><div>CPF ou RG</div></div>
        <div class="campos" style="margin-top:10mm"><div>Assinatura do responsável</div><div>Data</div></div>
        <?php endif; ?>
        <div class="campos" style="margin-top:11mm"><div>Professor(a)</div><div>Direção</div></div>
    </div>

    <p class="rodape">Impresso pelo Pylon em <?= date('d/m/Y H:i') ?>.
        Guardar no mínimo até <?= e(date('d/m/Y', strtotime($oc['data_hora'] . ' +' . Ocorrencia::GUARDA_ANOS . ' years'))) ?>.</p>
</div>
