<?php
$novo = empty($aluno['id']);
$id = (int) ($aluno['id'] ?? 0);
?>
<a class="back" href="<?= url('alunos') ?>">‹ Alunos</a>
<h2 class="title"><?= $novo ? 'Novo aluno' : e($aluno['nome']) ?></h2>
<?php if ($novo): ?><p class="sub">Passo 1 de 2: dados da criança. Depois, quem cuida e quem busca.</p><?php endif; ?>
<?php if (!$novo && !$vinculos): ?><a class="tip warn" href="#vinculos"><span>⚠️</span><span class="grow"><strong>Falta ligar um responsável</strong><small>Sem isso ninguém da família vê esta criança.</small></span><span class="chev">›</span></a><?php endif; ?>
<?php if (!$novo && !$aluno['ativo']): ?><p class="sub"><span class="badge off">Inativo</span></p><?php endif; ?>

<form method="post" enctype="multipart/form-data" action="<?= url($novo ? 'alunos' : "alunos/$id") ?>" class="card">
    <?= csrf_field() ?>

    <?php if (!$novo): ?>
    <div style="display:flex;align-items:center;gap:14px;margin-bottom:4px">
        <?= avatar($aluno['nome'], $aluno['foto'], 'alunos', 'lg') ?>
        <?php if ($aluno['foto']): ?>
        <label class="check" style="margin:0"><input type="checkbox" name="remover_foto" value="1"> Remover foto</label>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <label for="nome">Nome completo</label>
    <input id="nome" name="nome" maxlength="120" required value="<?= e($aluno['nome']) ?>">
    <?= field_err($erros, 'nome') ?>

    <div class="two">
        <div>
            <label for="nasc">Nascimento</label>
            <input id="nasc" type="date" name="data_nascimento" required value="<?= e($aluno['data_nascimento']) ?>" max="<?= date('Y-m-d') ?>">
            <?= field_err($erros, 'data_nascimento') ?>
        </div>
        <div>
            <label for="turma">Turma</label>
            <select id="turma" name="turma_id" required>
                <option value="">Escolha…</option>
                <?php foreach ($turmas as $t): ?>
                <option value="<?= (int) $t['id'] ?>" <?= selected((int) $aluno['turma_id'] === (int) $t['id']) ?>><?= e($t['nome']) ?></option>
                <?php endforeach; ?>
            </select>
            <?= field_err($erros, 'turma_id') ?>
        </div>
    </div>
    <?php if (!$turmas): ?><p class="hint">Cadastre uma <a href="<?= url('turmas/novo') ?>"><u>turma</u></a> primeiro.</p><?php endif; ?>

    <label for="foto"><?= $novo || !$aluno['foto'] ? 'Foto <em>opcional</em>' : 'Trocar foto <em>opcional</em>' ?></label>
    <input id="foto" type="file" name="foto" accept="image/jpeg,image/png,image/webp">
    <?= field_err($erros, 'foto') ?>
    <p class="hint">JPG, PNG ou WebP, até 3 MB.</p>

    <label for="obs">Observações gerais <em>opcional</em></label>
    <textarea id="obs" name="observacoes" maxlength="2000"><?= e($aluno['observacoes'] ?? '') ?></textarea>
    <p class="hint">Alergias, restrições e contatos de emergência ficam na <?= $novo ? 'ficha de saúde (depois de salvar)' : '<a href="' . url("alunos/$id/saude") . '"><u>ficha de saúde</u></a>' ?>: lá a professora vê o alerta.</p>

    <button class="btn" type="submit"><?= $novo ? 'Salvar e continuar' : 'Salvar alterações' ?></button>
</form>

<?php if (!$novo): ?>
<div class="card" id="vinculos">
    <h3>Quem cuida e quem busca</h3>
    <p class="hint" style="margin-top:0">Pai e mãe: <b>Responsável</b>. Avó ou tio que só vêm buscar: <b>Só pode buscar</b>.</p>

    <?php if (!$vinculos): ?><p class="hint">Ninguém ligado a esta criança ainda.</p><?php endif; ?>
    <?php foreach ($vinculos as $v): ?>
    <?php $papel = $v['is_responsavel'] ? 'responsavel' : ($v['pode_buscar'] ? 'buscar' : 'contato'); ?>
    <div class="vinc">
        <div class="vinc-top">
            <?= avatar($v['nome'], null, 'pessoas') ?>
            <span class="grow">
                <a href="<?= url('pessoas/' . (int) $v['pessoa_id']) ?>"><strong><?= e($v['nome']) ?></strong></a>
                <small><?= e($v['parentesco'] ?: '—') ?><?= $v['telefone'] ? ' · ' . e($v['telefone']) : '' ?><?= $v['usuario_id'] ? ' · com login' : ' · sem login' ?><?= $v['ativo'] ? '' : ' · inativa' ?></small>
            </span>
        </div>
        <form class="vinc-papel" method="post" action="<?= url("alunos/$id/vinculos/" . (int) $v['vinculo_id']) ?>">
            <?= csrf_field() ?>
            <select name="papel" aria-label="Permissão de <?= e($v['nome']) ?>">
                <?php foreach (Aluno::PAPEIS_ROTULO as $k => $r): ?><option value="<?= $k ?>" <?= selected($papel === $k) ?>><?= e($r) ?></option><?php endforeach; ?>
            </select>
            <button class="btn-sm secondary" type="submit">Salvar</button>
        </form>
        <form method="post" action="<?= url("alunos/$id/vinculos/" . (int) $v['vinculo_id'] . '/remover') ?>"
              onsubmit="return confirm('Tirar <?= e(addslashes($v['nome'])) ?> desta criança?')">
            <?= csrf_field() ?>
            <button class="link-remover" type="submit">Remover desta criança</button>
        </form>
    </div>
    <?php endforeach; ?>

    <h3 class="add-h">Adicionar alguém</h3>
    <a class="btn secondary" style="margin-top:0" href="<?= url("pessoas/novo?aluno=$id") ?>">+ Cadastrar pessoa nova</a>

    <?php if ($pessoasDisponiveis): ?>
    <form method="post" action="<?= url("alunos/$id/vinculos") ?>">
        <?= csrf_field() ?>
        <label for="pessoa">Ou escolher quem já está cadastrado <em>ex.: pai de um irmão</em></label>
        <select id="pessoa" name="pessoa_id" required>
            <option value="">Escolha a pessoa…</option>
            <?php foreach ($pessoasDisponiveis as $p): ?>
            <option value="<?= (int) $p['id'] ?>"><?= e($p['nome']) ?><?= $p['parentesco'] ? ' (' . e($p['parentesco']) . ')' : '' ?></option>
            <?php endforeach; ?>
        </select>
        <label for="papel">O que essa pessoa é desta criança?</label>
        <select id="papel" name="papel" required>
            <option value="">Escolha…</option>
            <?php foreach (Aluno::PAPEIS_ROTULO as $k => $r): ?><option value="<?= $k ?>"><?= e($r) ?></option><?php endforeach; ?>
        </select>
        <div class="actions"><button class="btn-sm" type="submit">Adicionar</button></div>
    </form>
    <?php endif; ?>
</div>

<form method="post" action="<?= url("alunos/$id/ativo") ?>" class="card"
      onsubmit="return confirm('<?= $aluno['ativo'] ? 'Desativar este aluno?' : 'Reativar este aluno?' ?>')">
    <?= csrf_field() ?>
    <?php if ($aluno['ativo']): ?>
        <p class="hint" style="margin:0 0 10px">Desativar tira o aluno das listas e do acesso dos responsáveis. O histórico fica guardado.</p>
        <button class="btn danger inline" type="submit">Desativar aluno</button>
    <?php else: ?>
        <button class="btn secondary inline" type="submit">Reativar aluno</button>
    <?php endif; ?>
</form>
<?php endif; ?>
