<?php
$tipo = $user['tipo'] ?? null;
$naoLidas = $naoLidas ?? 0;
$muralNovas = $muralNovas ?? 0;
$path = '/' . trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/', '/');
$base = rtrim((string) env('APP_BASE', ''), '/');
if ($base !== '' && str_starts_with($path, $base)) { $path = '/' . trim(substr($path, strlen($base)), '/'); }

$ico = [
    'home'      => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/>',
    'alunos'    => '<circle cx="9" cy="8" r="3.2"/><path d="M2.5 20c0-3.6 3-6 6.5-6s6.5 2.4 6.5 6"/><circle cx="17.5" cy="8.5" r="2.5"/><path d="M21.5 20c0-2.8-2-5-4.5-5.6"/>',
    'qr'        => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><path d="M14 14h3v3h-3zM20 14v.01M14 20h3M20 17v4"/>',
    'portaria'  => '<path d="M4 8V6a2 2 0 012-2h2M16 4h2a2 2 0 012 2v2M20 16v2a2 2 0 01-2 2h-2M8 20H6a2 2 0 01-2-2v-2"/><path d="M4 12h16"/>',
    'chamada'   => '<rect x="5" y="4" width="14" height="17" rx="2.5"/><path d="M9 3h6v3H9z"/><path d="M9 13l2 2 4-4"/>',
    'cadastros' => '<rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/>',
    'rotina'    => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
    'saude'     => '<path d="M12 21s-7-4.4-9.3-9A5.2 5.2 0 0112 6.6 5.2 5.2 0 0121.3 12C19 16.6 12 21 12 21z"/><path d="M12 9.5v5M9.5 12h5"/>',
    'mural'     => '<path d="M4 5h12a2 2 0 012 2v12H6a2 2 0 01-2-2z"/><path d="M18 9h2v8a2 2 0 01-2 2"/><path d="M8 9h6M8 13h6M8 16h4"/>',
    'avisos'    => '<path d="M6 9a6 6 0 1112 0c0 5 2 6 2 6H4s2-1 2-6"/><path d="M10 20a2 2 0 004 0"/>',
];

// href, rótulo, ícone, prefixos extras que também marcam o item como ativo, selo (opcional)
// 5 itens no máximo (mobile). Alunos de admin/professor continua nos atalhos do Início.
$nav = [['/', 'Início', $ico['home'], [], 0], ['/mural', 'Mural', $ico['mural'], [], $muralNovas]];
if ($tipo === 'admin') {
    $nav[] = ['/portaria', 'Portaria', $ico['portaria'], [], 0];
    $nav[] = ['/chamada', 'Chamada', $ico['chamada'], [], 0];
    $nav[] = ['/cadastros', 'Cadastros', $ico['cadastros'], ['/turmas', '/pessoas', '/usuarios', '/alunos'], 0];
} elseif ($tipo === 'professor') {
    $nav[] = ['/rotina', 'Rotina', $ico['rotina'], [], 0];
    $nav[] = ['/chamada', 'Chamada', $ico['chamada'], [], 0];
    $nav[] = ['/saude', 'Saúde', $ico['saude'], ['/ocorrencias', '/medicamentos'], 0];
} elseif ($tipo === 'responsavel') {
    $nav[] = ['/alunos', 'Meus filhos', $ico['alunos'], [], 0];
    $nav[] = ['/meu-qr', 'Meu QR', $ico['qr'], [], 0];
    $nav[] = ['/notificacoes', 'Avisos', $ico['avisos'], [], $naoLidas];
}
$ativo = static function (string $href, array $extras) use ($path): bool {
    if ($href === '/') {
        return $path === '/';
    }
    foreach ([$href, ...$extras] as $h) {
        if ($path === $h || str_starts_with($path, $h . '/')) {
            return true;
        }
    }
    return false;
};
$flash = flash_pull();
?><!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#2B6FDE">
<title>Pylon - Estrela Cadente</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@600;700;800&family=Nunito:wght@600;700;800&display=swap" rel="stylesheet">
<?= pwa_head() ?>
<link rel="stylesheet" href="<?= url('css/app.css') ?>">
<link rel="stylesheet" href="<?= url('css/mural.css') ?>">
</head>
<body<?= $tipo === 'responsavel' ? ' data-avisos-url="' . e(url('notificacoes/contagem')) . '"' : '' ?><?= $user ? ' data-mural-url="' . e(url('mural/contagem')) . '"' : '' ?><?= pwa_body_attrs($user) ?>>
<header class="topbar">
    <span class="brand"><?php $logoSize = 36; include __DIR__ . '/_logo.php'; ?><span>Pylon<small>Estrela Cadente</small></span></span>
    <?php if ($user): ?>
    <form method="post" action="<?= url('logout') ?>">
        <?= csrf_field() ?>
        <button class="link-btn" type="submit">Sair</button>
    </form>
    <?php endif; ?>
</header>

<main class="content">
<?php if ($flash): ?>
    <div class="flash <?= $flash['type'] === 'erro' ? 'flash-erro' : 'flash-ok' ?>" role="status"><?= e($flash['msg']) ?></div>
<?php endif; ?>
<?= $content ?>
</main>

<?php if ($user): ?>
<nav class="bottomnav">
    <?php foreach ($nav as [$href, $label, $icon, $extras, $badge]): ?>
    <a href="<?= url($href) ?>" class="navitem <?= $ativo($href, $extras) ? 'active' : '' ?>" <?= $ativo($href, $extras) ? 'aria-current="page"' : '' ?>>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><?= $icon ?></svg>
        <span><?= e($label) ?></span>
        <?php if ($href === '/notificacoes'): ?><span class="nav-badge" data-badge-avisos <?= $badge ? '' : 'hidden' ?>><?= $badge > 99 ? '99+' : (int) $badge ?></span><?php elseif ($href === '/mural'): ?><span class="nav-badge" data-badge-mural <?= $badge ? '' : 'hidden' ?>><?= $badge > 99 ? '99+' : (int) $badge ?></span><?php endif; ?>
    </a>
    <?php endforeach; ?>
</nav>
<?php if ($tipo === 'responsavel'): ?><script src="<?= url('js/avisos.js') ?>"></script><?php endif; ?>
<script src="<?= url('js/mural.js') ?>" defer></script>
<?php endif; ?>
<script src="<?= url('js/ui.js') ?>" defer></script>
<script src="<?= url('js/pwa.js') ?>?v=<?= (int) @filemtime(BASE_PATH . '/public/js/pwa.js') ?>" defer></script>
</body>
</html>
