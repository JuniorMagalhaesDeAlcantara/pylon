<?php
$novo = empty($aluno['id']);
$id = (int) ($aluno['id'] ?? 0);
?>
<a class="back" href="<?= url('alunos') ?>">‹ Alunos</a>
<h2 class="title"><?= $novo ? 'Novo aluno' : e($aluno['nome']) ?></h2>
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

    <label for="foto"><?= $novo || !$aluno['foto'] ? 'Foto (opcional)' : 'Trocar foto' ?></label>
    <input id="foto" type="file" name="foto" accept="image/jpeg,image/png,image/webp">
    <?= field_err($erros, 'foto') ?>
    <p class="hint">JPG, PNG ou WebP, até 3 MB.</p>

    <label for="obs">Observações (alergias, cuidados…)</label>
    <textarea id="obs" name="observacoes" maxlength="2000"><?= e($aluno['observacoes'] ?? '') ?></textarea>

    <button class="btn" type="submit"><?= $novo ? 'Cadastrar aluno' : 'Salvar alterações' ?></button>
</form>

<?php if (!$novo): ?>
<div class="card" id="vinculos">
    <h3>Responsáveis e autorizados</h3>
    <p class="hint" style="margin-bottom:6px">Responsável legal sempre pode buscar. A avó, por exemplo, entra só como "pode buscar".</p>

    <?php if (!$vinculos): ?>
        <p class="hint">Ninguém vinculado ainda.</p>
    <?php endif; ?>
    <?php foreach ($vinculos as $v): ?>
    <div class="vinc">
        <div class="vinc-top">
            <?= avatar($v['nome'], null, 'pessoas') ?>
            <span class="grow">
                <a href="<?= url('pessoas/' . (int) $v['pessoa_id']) ?>"><strong><?= e($v['nome']) ?></strong></a>
                <small><?= e($v['parentesco'] ?: '—') ?><?= $v['telefone'] ? ' · ' . e($v['telefone']) : '' ?><?= $v['ativo'] ? '' : ' · pessoa inativa' ?></small>
            </span>
            <form method="post" action="<?= url("alunos/$id/vinculos/" . (int) $v['vinculo_id'] . '/remover') ?>"
                  onsubmit="return confirm('Remover o vínculo com <?= e(addslashes($v['nome'])) ?>?')">
                <?= csrf_field() ?>
                <button class="btn-sm danger" type="submit">Remover</button>
            </form>
        </div>
        <form class="flags" method="post" action="<?= url("alunos/$id/vinculos/" . (int) $v['vinculo_id']) ?>">
            <?= csrf_field() ?>
            <label class="check"><input type="checkbox" name="is_responsavel" value="1" <?= checked($v['is_responsavel']) ?>> Responsável</label>
            <label class="check"><input type="checkbox" name="pode_buscar" value="1" <?= checked($v['pode_buscar']) ?>> Pode buscar</label>
            <button class="btn-sm secondary" type="submit">Salvar</button>
        </form>
    </div>
    <?php endforeach; ?>

    <hr style="border:0;border-top:1px solid var(--line);margin:14px 0 4px">
    <form method="post" action="<?= url("alunos/$id/vinculos") ?>">
        <?= csrf_field() ?>
        <label for="pessoa">Vincular pessoa já cadastrada</label>
        <select id="pessoa" name="pessoa_id">
            <option value="">Escolha…</option>
            <?php foreach ($pessoasDisponiveis as $p): ?>
            <option value="<?= (int) $p['id'] ?>"><?= e($p['nome']) ?><?= $p['parentesco'] ? ' (' . e($p['parentesco']) . ')' : '' ?></option>
            <?php endforeach; ?>
        </select>
        <label class="check"><input type="checkbox" name="is_responsavel" value="1"> Responsável legal</label>
        <label class="check"><input type="checkbox" name="pode_buscar" value="1" checked> Pode buscar</label>
        <div class="actions">
            <button class="btn-sm" type="submit">Vincular</button>
            <a class="btn-sm secondary" href="<?= url("pessoas/novo?aluno=$id") ?>">+ Cadastrar pessoa nova</a>
        </div>
    </form>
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
