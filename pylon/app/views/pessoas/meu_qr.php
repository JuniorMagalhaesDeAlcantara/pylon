<h2 class="title">Meu QR Code</h2>
<?php if (!$pessoa): ?>
    <p class="sub">Seu acesso ainda não está ligado a um cadastro de responsável.</p>
    <div class="card empty">Procure a secretaria para concluir o seu cadastro. Depois disso o seu QR aparece aqui.</div>
<?php else: ?>
<?php $conteudoQr = Pessoa::QR_PREFIXO . $pessoa['qr_code_hash']; ?>
<p class="sub">Mostre na portaria para retirar ou deixar a criança.</p>

<div class="card">
    <div class="qr-wrap">
        <div class="qr-box <?= $pessoa['ativo'] ? '' : 'qr-off' ?>" data-qr="<?= e($conteudoQr) ?>" aria-label="Seu QR Code"></div>
        <strong><?= e($pessoa['nome']) ?></strong>
        <?php if (!$pessoa['ativo']): ?>
            <span class="badge off">Cadastro inativo: procure a secretaria</span>
        <?php elseif ($criancas): ?>
            <span class="sub" style="margin:0;text-align:center">Pode retirar: <?= e(implode(', ', array_map(fn ($a) => explode(' ', $a['nome'])[0], $criancas))) ?></span>
        <?php endif; ?>
    </div>
    <?php if ($pessoa['ativo']): ?>
    <div class="actions" style="justify-content:center">
        <button class="btn-sm secondary" type="button" data-qr-download="<?= e($conteudoQr) ?>" data-nome="<?= e($pessoa['nome']) ?>" data-sub="<?= e($pessoa['parentesco'] ?? '') ?>">Salvar imagem</button>
    </div>
    <?php endif; ?>
</div>
<p class="hint" style="padding:0 4px">Não compartilhe este QR com quem não é autorizado. Se alguém indevido tiver acesso a ele, avise a secretaria para gerar outro.</p>

<script src="<?= url('js/qrcode.js') ?>"></script>
<script src="<?= url('js/qr-render.js') ?>"></script>
<?php endif; ?>
