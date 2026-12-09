<?php
$hoje = date('Y-m-d');
$varios = count($filhos) > 1;
?>
<a class="back" href="<?= url('/') ?>">‹ Início</a>
<h2 class="title">Avisar falta</h2>
<p class="sub">A professora vê o aviso na chamada do dia.</p>

<?php if (!$filhos): ?>
    <div class="card empty">Nenhum filho vinculado ao seu acesso. Procure a secretaria.</div>
<?php else: ?>
<form method="post" action="<?= url('faltas') ?>" class="card">
    <?= csrf_field() ?>

    <label style="margin-top:0"><?= $varios ? 'Quem não vai?' : 'Criança' ?></label>
    <?php foreach ($filhos as $a): ?>
    <label class="choice">
        <input type="<?= $varios ? 'checkbox' : 'radio' ?>" name="alunos[]" value="<?= (int) $a['id'] ?>" <?= checked(in_array((int) $a['id'], $old['alunos'], true) || !$varios) ?>>
        <?= avatar($a['nome']) ?>
        <span><strong><?= e($a['nome']) ?></strong><small><?= e($a['turma']) ?></small></span>
    </label>
    <?php endforeach; ?>
    <?= field_err($erros, 'alunos') ?>

    <label>Motivo</label>
    <div class="opts pick">
        <?php foreach (AvisoFalta::MOTIVOS as $k => [$ico, $rot]): ?>
        <label class="pick-i"><input type="radio" name="motivo" value="<?= $k ?>" <?= checked($old['motivo'] === $k) ?> required><span class="opt"><?= $ico ?> <?= e($rot) ?></span></label>
        <?php endforeach; ?>
    </div>
    <?= field_err($erros, 'motivo') ?>

    <label for="mensagem">Recado para a professora <em>opcional</em></label>
    <input id="mensagem" name="mensagem" maxlength="255" value="<?= e($old['mensagem']) ?>" placeholder="Ex.: está com febre desde ontem à noite">
    <?= field_err($erros, 'mensagem') ?>

    <div class="two">
        <div>
            <label for="inicio">Dia</label>
            <input id="inicio" type="date" name="inicio" required min="<?= e($hoje) ?>" max="<?= e(date('Y-m-d', strtotime('+' . AvisoFalta::DIAS_A_FRENTE . ' days'))) ?>" value="<?= e($old['inicio']) ?>">
            <?= field_err($erros, 'inicio') ?>
        </div>
        <div data-fim <?= $old['varios'] ? '' : 'hidden' ?>>
            <label for="fim">Até</label>
            <input id="fim" type="date" name="fim" min="<?= e($hoje) ?>" value="<?= e($old['fim']) ?>">
            <?= field_err($erros, 'fim') ?>
        </div>
    </div>
    <label class="check"><input type="checkbox" name="varios" value="1" <?= checked($old['varios']) ?> onchange="document.querySelector('[data-fim]').hidden=!this.checked"> Vai faltar mais de um dia</label>

    <button class="btn" type="submit">Enviar aviso</button>
</form>

<div class="section-h">Avisos enviados</div>
<?php if (!$avisos): ?>
    <div class="card empty">Nenhum aviso nos últimos 30 dias.</div>
<?php else: ?>
<div class="card list">
    <?php foreach ($avisos as $f): ?>
    <?php
    [$ico] = AvisoFalta::MOTIVOS[$f['motivo']] ?? ['💬'];
    $cancelado = $f['cancelado_em'] !== null;
    $passou = $f['dia_fim'] < $hoje;
    ?>
    <div class="row <?= $cancelado || $passou ? 'off' : '' ?>" style="align-items:flex-start">
        <span class="oc-ico" style="background:var(--suns)"><?= $ico ?></span>
        <span class="grow">
            <strong><?= e(primeiro_nome($f['aluno'])) ?> · <?= e(AvisoFalta::periodo($f)) ?></strong>
            <small><?= e(AvisoFalta::texto($f)) ?></small>
            <small>Enviado por <?= e(primeiro_nome($f['autor'])) ?> · <?= e(fmt_quando($f['criado_em'])) ?><?= $cancelado ? ' · cancelado' : '' ?></small>
        </span>
        <?php if (!$cancelado && !$passou): ?>
        <form method="post" action="<?= url('faltas/' . (int) $f['id'] . '/cancelar') ?>" onsubmit="return confirm('Cancelar este aviso? A criança volta a ser esperada.')">
            <?= csrf_field() ?>
            <button class="link-remover" type="submit">Cancelar</button>
        </form>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<?php endif; ?>
