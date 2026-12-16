<?php
$id = (int) $pessoa['id'];
$conteudoQr = Pessoa::QR_PREFIXO . $pessoa['qr_code_hash'];
?>
<a class="back" href="<?= url('pessoas') ?>">‹ Famílias</a>
<div class="head head-perfil">
    <div>
        <h2 class="title"><?= e($pessoa['nome']) ?></h2>
        <p class="sub"><?= e($pessoa['parentesco'] ?: 'Sem parentesco') ?> · <?= $pessoa['ativo'] ? 'ativa' : 'inativa' ?></p>
    </div>
    <?= avatar($pessoa['nome'], null, 'pessoas', 'lg') ?>
</div>

<div class="card">
    <h3>QR Code de identificação</h3>
    <div class="qr-wrap">
        <div class="qr-box <?= $pessoa['ativo'] ? '' : 'qr-off' ?>" data-qr="<?= e($conteudoQr) ?>" aria-label="QR Code de <?= e($pessoa['nome']) ?>"></div>
        <?php if (!$pessoa['ativo']): ?><span class="badge off">Pessoa inativa: este QR não é aceito</span><?php endif; ?>
    </div>
    <div class="actions">
        <a class="btn-sm" href="<?= url("pessoas/$id/cartao") ?>" target="_blank" rel="noopener">Imprimir cartão</a>
        <button class="btn-sm secondary" type="button" data-qr-download="<?= e($conteudoQr) ?>" data-nome="<?= e($pessoa['nome']) ?>" data-sub="<?= e($pessoa['parentesco'] ?? '') ?>">Baixar imagem</button>
        <form method="post" action="<?= url("pessoas/$id/qr") ?>"
              onsubmit="return confirm('Gerar um QR novo? O cartão atual deixa de funcionar.')">
            <?= csrf_field() ?>
            <button class="btn-sm secondary" type="submit">Regenerar QR</button>
        </form>
    </div>
    <p class="hint">Quem não tem login (avó, tio…) recebe o QR pela imagem (WhatsApp) ou pelo cartão impresso. Regenere se o QR for perdido ou parar em mãos erradas.</p>
</div>

<div class="card">
    <h3>Dados</h3>
    <dl class="kv">
        <dt>Telefone</dt><dd><?= e($pessoa['telefone'] ?: '—') ?></dd>
        <dt>Documento</dt><dd><?= e($pessoa['documento'] ?: '—') ?></dd>
        <dt>Login</dt><dd><?= $pessoa['usuario_id'] ? e($pessoa['usuario_email']) : 'Sem acesso ao sistema' ?></dd>
    </dl>
    <div class="actions"><a class="btn-sm secondary" href="<?= url("pessoas/$id/editar") ?>">Editar</a></div>
</div>

<div class="card">
    <h3>Alunos vinculados</h3>
    <?php if (!$alunos): ?>
        <p class="hint">Nenhuma criança ligada. Abra o aluno e use “Quem cuida e quem busca”.</p>
    <?php else: ?>
    <div class="list-in">
        <?php foreach ($alunos as $a): ?>
        <a class="row <?= $a['ativo'] ? '' : 'off' ?>" href="<?= url('alunos/' . (int) $a['id'] . '/editar') ?>">
            <?= avatar($a['nome']) ?>
            <span class="grow">
                <strong><?= e($a['nome']) ?></strong>
                <small><?= e($a['turma']) ?><?= $a['ativo'] ? '' : ' · inativo' ?></small>
                <span class="badges">
                    <?php if ($a['is_responsavel']): ?><span class="badge">Responsável</span><?php endif; ?>
                    <?php if ($a['pode_buscar']): ?><span class="badge sage">Pode buscar</span><?php endif; ?>
                </span>
            </span>
            <span class="chev">›</span>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<form method="post" action="<?= url("pessoas/$id/ativo") ?>" class="card"
      onsubmit="return confirm('<?= $pessoa['ativo'] ? 'Desativar esta pessoa? O QR e o login dela no app deixam de valer.' : 'Reativar esta pessoa?' ?>')">
    <?= csrf_field() ?>
    <?php if ($pessoa['ativo']): ?>
        <p class="hint" style="margin:0 0 10px">Use quando a autorização for revogada: o QR para de valer, o login do app é bloqueado e o celular para de receber avisos. O histórico de entradas e saídas continua guardado.</p>
        <button class="btn danger inline" type="submit">Desativar pessoa</button>
    <?php else: ?>
        <button class="btn secondary inline" type="submit">Reativar pessoa</button>
    <?php endif; ?>
</form>

<?php if (empty($temHistorico)): ?>
<form method="post" action="<?= url("pessoas/$id/excluir") ?>" class="card"
      onsubmit="return confirm('Excluir <?= e(addslashes($pessoa['nome'])) ?> de vez? Os vínculos com as crianças<?= $pessoa['usuario_id'] ? ' e o login do app' : '' ?> também serão apagados. Não dá para desfazer.')">
    <?= csrf_field() ?>
    <p class="hint" style="margin:0 0 10px">Esta pessoa nunca trouxe nem buscou criança, então pode ser excluída (ex.: cadastro feito por engano).<?= $pessoa['usuario_id'] ? ' O login dela no app deixa de funcionar.' : '' ?></p>
    <button class="btn danger inline" type="submit">Excluir pessoa</button>
</form>
<?php endif; ?>

<script src="<?= url('js/qrcode.js') ?>"></script>
<script src="<?= url('js/qr-render.js') ?>"></script>
