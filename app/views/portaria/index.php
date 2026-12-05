<h2 class="title">Portaria</h2>
<p class="sub">Aponte a câmera para o QR Code de quem está trazendo ou retirando.</p>

<div class="card">
    <div class="viewfinder">
        <video id="cam" playsinline muted></video>
        <span class="vf c1"></span><span class="vf c2"></span><span class="vf c3"></span><span class="vf c4"></span>
        <div id="camMsg" class="cam-msg">Iniciando câmera…</div>
    </div>
    <div class="actions" style="justify-content:center"><button id="camBtn" class="btn-sm secondary" type="button" hidden>Ativar câmera</button></div>
</div>

<form id="qrForm" class="card" method="post" action="<?= url('portaria/ler') ?>" autocomplete="off">
    <?= csrf_field() ?>
    <label for="qr" style="margin-top:0">Leitor USB ou código colado</label>
    <input id="qr" name="qr" placeholder="PYLON:…" maxlength="120" required>
    <button class="btn secondary" type="submit">Validar código</button>
    <p class="hint">A câmera só funciona em endereço seguro (https). Leitores USB digitam o código e confirmam sozinhos.</p>
</form>

<div class="section-h"><span>Hoje</span><span><?= (int) $resumo['presentes'] ?> na creche · <?= (int) $resumo['saiu'] ?> saíram · <?= (int) $resumo['ausentes'] ?> ausentes</span></div>
<?php if (!$recentes): ?>
    <div class="card empty">Nenhum registro hoje ainda.</div>
<?php else: ?>
<div class="card list">
    <?php foreach ($recentes as $r): ?>
    <div class="row">
        <span class="grow">
            <strong><?= e($r['aluno']) ?></strong>
            <small><?= e($r['tipo'] === 'entrada' ? 'Entrada' : 'Saída') ?> às <?= e(fmt_hora($r['data_hora'])) ?> · <?= e($r['pessoa']) ?></small>
        </span>
        <?php if ($r['forcado']): ?><span class="badge coral">Forçada</span><?php endif; ?>
        <span class="chip <?= e($r['tipo']) ?>"><?= $r['tipo'] === 'entrada' ? 'Entrada' : 'Saída' ?></span>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<script src="<?= url('js/portaria.js') ?>" data-jsqr="<?= e(url('js/jsQR.js')) ?>"></script>
