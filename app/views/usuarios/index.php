<a class="back" href="<?= url('cadastros') ?>">‹ Cadastros</a>
<div class="head">
    <div>
        <h2 class="title">Equipe e logins</h2>
        <p class="sub"><?= count($usuarios) ?> <?= $inativos ? 'desativado(s)' : 'ativo(s)' ?> · quem consegue entrar no Pylon</p>
    </div>
    <a class="btn inline" href="<?= url('usuarios/novo') ?>">+ Equipe</a>
</div>

<?= abas_nav([
    ['Todos', url('usuarios'), !$inativos && $tipo === ''],
    ['Admins', url('usuarios?tipo=admin'), $tipo === 'admin'],
    ['Professores', url('usuarios?tipo=professor'), $tipo === 'professor'],
    ['Responsáveis', url('usuarios?tipo=responsavel'), $tipo === 'responsavel'],
    ['Desativados', url('usuarios?status=inativos'), (bool) $inativos],
], 'Mostrar') ?>

<?php if (!$usuarios): ?>
    <div class="card empty">Nada por aqui.</div>
<?php else: ?>
<div class="card list">
    <?php foreach ($usuarios as $u): ?>
    <a class="row" href="<?= url('usuarios/' . (int) $u['id'] . '/editar') ?>">
        <?= avatar($u['nome'], null, 'usuarios') ?>
        <span class="grow">
            <strong><?= e($u['nome']) ?></strong>
            <small><?= e($u['email']) ?></small>
            <span class="badges">
                <span class="badge <?= ['admin' => 'sage', 'professor' => '', 'responsavel' => 'coral'][$u['tipo']] ?? '' ?>"><?= e(Usuario::TIPOS[$u['tipo']] ?? $u['tipo']) ?></span>
                <?php if ($u['tipo'] === 'professor'): ?><span class="badge off"><?= (int) $u['turmas'] ?> turma(s)</span><?php endif; ?>
                <?php if (!empty($u['trocar_senha'])): ?><span class="badge off">Aguardando 1º acesso</span><?php endif; ?>
                <?php if ($u['tipo'] === 'responsavel' && !$u['pessoa']): ?><span class="badge off">Sem criança: ligar em Famílias</span><?php endif; ?>
            </span>
        </span>
        <span class="chev">›</span>
    </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>
