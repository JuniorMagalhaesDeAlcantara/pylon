<a class="back" href="<?= url('notificacoes') ?>">‹ Avisos</a>
<h2 class="title">Preferências de avisos</h2>
<p class="sub">Escolha o que você quer receber. O que for desligado não gera aviso, mas continua visível no perfil do seu filho.</p>

<form method="post" action="<?= url('notificacoes/preferencias') ?>">
    <?= csrf_field() ?>
    <div class="card">
        <h3>Receber aviso de</h3>
        <?php foreach (Notificacao::SILENCIAVEIS as $t): ?>
        <label class="check">
            <input type="checkbox" name="receber[]" value="<?= e($t) ?>" <?= checked(!in_array($t, $silenciadas, true)) ?>>
            <?= e(Notificacao::TIPOS[$t]) ?>
        </label>
        <?php endforeach; ?>
    </div>

    <div class="card">
        <h3>Sempre ativos</h3>
        <p class="hint" style="margin:0">Ocorrências (febre, queda, machucado…) e medicamentos sempre chegam: são informações de saúde e segurança do seu filho. Os avisos da creche também.</p>
    </div>

    <button class="btn-sm" type="submit">Salvar preferências</button>
</form>
