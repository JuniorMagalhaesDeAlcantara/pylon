<?php $conteudoQr = Pessoa::QR_PREFIXO . $pessoa['qr_code_hash']; ?>
<style>body{background:#fff}</style>
<div class="cartao-tools">
    <a class="btn-sm secondary" href="<?= url('pessoas/' . (int) $pessoa['id']) ?>">‹ Voltar</a>
    <button class="btn-sm" type="button" onclick="window.print()">Imprimir</button>
    <button class="btn-sm secondary" type="button" data-qr-download="<?= e($conteudoQr) ?>" data-nome="<?= e($pessoa['nome']) ?>" data-sub="<?= e($pessoa['parentesco'] ?? '') ?>">Baixar imagem</button>
</div>
<div class="cartao">
    <div class="escola">Pylon · Estrela Cadente</div>
    <div class="nome"><?= e($pessoa['nome']) ?></div>
    <div class="sub" style="margin:0"><?= e($pessoa['parentesco'] ?: 'Autorizado(a)') ?></div>
    <div class="qr-box <?= $pessoa['ativo'] ? '' : 'qr-off' ?>" data-qr="<?= e($conteudoQr) ?>"></div>
    <?php if (!$pessoa['ativo']): ?><div class="inativo">CARTÃO INATIVO</div><?php endif; ?>
    <?php if ($criancas): ?>
    <div class="criancas">Pode retirar: <?= e(implode(', ', array_map(fn ($a) => explode(' ', $a['nome'])[0], $criancas))) ?></div>
    <?php endif; ?>
</div>
<script src="<?= url('js/qrcode.js') ?>"></script>
<script src="<?= url('js/qr-render.js') ?>"></script>
