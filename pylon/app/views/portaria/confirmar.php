<a class="back" href="<?= url('portaria') ?>">‹ Nova leitura</a>

<div class="card">
    <div class="vinc-top">
        <?= avatar($pessoa['nome'], null, 'pessoas', 'lg') ?>
        <span class="grow">
            <strong style="font-size:16px"><?= e($pessoa['nome']) ?></strong>
            <small><?= e($pessoa['parentesco'] ?: 'Autorizado(a)') ?></small>
            <span class="badges"><span class="badge sage">QR válido</span><span class="badge off">vale por <?= (int) ceil($restante / 60) ?> min</span></span>
        </span>
    </div>
</div>

<?php if (!$criancas): ?>
    <div class="card empty">Este QR não tem nenhuma criança autorizada a entrar ou sair (verifique os vínculos do aluno).</div>
<?php else: ?>
<form method="post" action="<?= url('portaria/registrar') ?>" id="formRegistro">
    <?= csrf_field() ?>
    <div class="section-h"><span>Crianças</span><span>o sistema sugere entrada ou saída</span></div>
    <div class="card list">
        <?php foreach ($criancas as $c): ?>
        <label class="row mov">
            <input type="checkbox" name="itens[]" value="<?= (int) $c['id'] . ':' . e($c['acao']) ?>" checked>
            <?= avatar($c['nome'], $c['foto']) ?>
            <span class="grow">
                <strong><?= e($c['nome']) ?></strong>
                <small><?= e($c['turma']) ?> · <?= e(estado_texto($c)) ?></small>
            </span>
            <span class="chip <?= e($c['acao']) ?>"><?= $c['acao'] === 'entrada' ? 'Entrada' : 'Saída' ?></span>
        </label>
        <?php endforeach; ?>
    </div>
    <button class="btn" type="submit" id="btnRegistrar">Confirmar</button>
</form>

<?php foreach ($criancas as $c): if ($c['estado'] !== 'ausente') { continue; } ?>
<details class="forcar">
    <summary>Saída sem entrada hoje: <?= e(primeiro_nome($c['nome'])) ?></summary>
    <form method="post" action="<?= url('portaria/forcar') ?>" onsubmit="return confirm('Registrar a SAÍDA de <?= e(primeiro_nome($c['nome'])) ?> mesmo sem entrada hoje?')">
        <?= csrf_field() ?>
        <input type="hidden" name="aluno_id" value="<?= (int) $c['id'] ?>">
        <p class="hint" style="margin:0 0 8px">Não há entrada registrada hoje, então a saída fica bloqueada. Como admin você pode forçar; o registro fica marcado como forçado.</p>
        <input name="motivo" maxlength="255" placeholder="Motivo (opcional)">
        <button class="btn danger" type="submit">Forçar saída</button>
    </form>
</details>
<?php endforeach; ?>

<script>
(function () {
  var f = document.getElementById('formRegistro'), b = document.getElementById('btnRegistrar');
  function atualiza() {
    var n = f.querySelectorAll('input[name="itens[]"]:checked').length;
    b.disabled = n === 0;
    b.textContent = n ? 'Confirmar (' + n + ')' : 'Selecione uma criança';
  }
  f.addEventListener('change', atualiza);
  f.addEventListener('submit', function () { b.disabled = true; }); // evita toque duplo
  atualiza();
})();
</script>
<?php endif; ?>
