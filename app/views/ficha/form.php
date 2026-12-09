<?php
$id = (int) $aluno['id'];
$f = $ficha;
?>
<a class="back" href="<?= url("alunos/$id/saude") ?>">‹ Ficha de saúde</a>
<h2 class="title"><?= $f['existe'] ? 'Atualizar ficha' : 'Preencher ficha' ?></h2>
<p class="sub"><?= e($aluno['nome']) ?> · deixe em branco o que não se aplica</p>

<?php if (!$f['existe'] && !empty($aluno['observacoes']) && $user['tipo'] === 'admin'): ?>
<div class="tip warn">
    <span>📋</span>
    <span class="grow"><strong>Anotado no cadastro antigo</strong><small style="white-space:pre-line;color:var(--ink)"><?= e($aluno['observacoes']) ?></small><small>Passe o que for de saúde para os campos abaixo.</small></span>
</div>
<?php endif; ?>

<form method="post" action="<?= url("alunos/$id/saude") ?>">
    <?= csrf_field() ?>

    <fieldset class="card">
        <legend>Alergias e cuidados</legend>
        <label for="alergias" style="margin-top:0">Alergias <em>alimentos, remédios, picada de inseto…</em></label>
        <textarea id="alergias" name="alergias" maxlength="500" placeholder="Ex.: amendoim, dipirona"><?= e($f['alergias'] ?? '') ?></textarea>
        <?= field_err($erros, 'alergias') ?>
        <label class="choice grave-choice">
            <input type="checkbox" name="alergia_grave" value="1" <?= checked(!empty($f['alergia_grave'])) ?>>
            <span><strong>Já teve reação grave</strong><small>Falta de ar, inchaço no rosto, desmaio, ou usa caneta de adrenalina. A equipe vê em vermelho.</small></span>
        </label>

        <label for="restricoes">Restrições alimentares <em>o que não pode comer</em></label>
        <textarea id="restricoes" name="restricoes" maxlength="500" placeholder="Ex.: sem lactose, sem glúten, vegetariana"><?= e($f['restricoes'] ?? '') ?></textarea>

        <label for="cuidados">Condições e cuidados especiais</label>
        <textarea id="cuidados" name="cuidados" maxlength="1000" placeholder="Ex.: asma, usa bombinha que fica na mochila"><?= e($f['cuidados'] ?? '') ?></textarea>
    </fieldset>

    <fieldset class="card" id="contatos">
        <legend>Contatos de emergência</legend>
        <p class="hint" style="margin-top:0">Em ordem: quem ligar primeiro. Os responsáveis cadastrados já aparecem na ficha; aqui vale incluir outra pessoa (vizinha, tia).</p>
        <?= field_err($erros, 'contatos') ?>
        <?php foreach ($contatos as $i => $c): ?>
        <div class="contato-linha">
            <span class="ordem"><?= $i + 1 ?></span>
            <div class="grow">
                <input name="contato_nome[]" maxlength="120" placeholder="Nome" value="<?= e($c['nome']) ?>" aria-label="Nome do contato <?= $i + 1 ?>">
                <div class="two">
                    <input name="contato_parentesco[]" maxlength="40" placeholder="Parentesco" value="<?= e($c['parentesco']) ?>" aria-label="Parentesco do contato <?= $i + 1 ?>">
                    <input name="contato_telefone[]" type="tel" inputmode="tel" maxlength="20" placeholder="(11) 90000-0000" value="<?= e($c['telefone']) ?>" aria-label="Telefone do contato <?= $i + 1 ?>">
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </fieldset>

    <fieldset class="card">
        <legend>Plano e atendimento</legend>
        <div class="two">
            <div><label for="plano" style="margin-top:0">Plano de saúde <em>opcional</em></label><input id="plano" name="plano_saude" maxlength="80" value="<?= e($f['plano_saude'] ?? '') ?>" placeholder="Ex.: Unimed"></div>
            <div><label for="cart" style="margin-top:0">Nº da carteirinha</label><input id="cart" name="plano_carteirinha" maxlength="40" value="<?= e($f['plano_carteirinha'] ?? '') ?>"></div>
        </div>
        <div class="two">
            <div><label for="ped">Pediatra</label><input id="ped" name="pediatra" maxlength="80" value="<?= e($f['pediatra'] ?? '') ?>"></div>
            <div><label for="pedtel">Telefone do pediatra</label><input id="pedtel" name="pediatra_telefone" type="tel" inputmode="tel" maxlength="20" value="<?= e($f['pediatra_telefone'] ?? '') ?>"><?= field_err($erros, 'pediatra_telefone') ?></div>
        </div>
        <label for="hosp">Hospital de preferência</label>
        <input id="hosp" name="hospital" maxlength="120" value="<?= e($f['hospital'] ?? '') ?>">
    </fieldset>

    <button class="btn" type="submit">Salvar ficha</button>
</form>
