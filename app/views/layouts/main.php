<?php
$tipo = $user['tipo'] ?? null;
$path = '/' . trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/', '/');
$base = rtrim((string) env('APP_BASE', ''), '/');
if ($base !== '' && str_starts_with($path, $base)) { $path = '/' . trim(substr($path, strlen($base)), '/'); }
$nav = [
    ['/', 'Início', '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/>'],
    ['/alunos', $tipo === 'responsavel' ? 'Meus filhos' : 'Alunos', '<circle cx="9" cy="8" r="3.2"/><path d="M2.5 20c0-3.6 3-6 6.5-6s6.5 2.4 6.5 6"/><circle cx="17.5" cy="8.5" r="2.5"/><path d="M21.5 20c0-2.8-2-5-4.5-5.6"/>'],
];
if ($tipo === 'responsavel') {
    $nav[] = ['/meu-qr', 'Meu QR', '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><path d="M14 14h3v3h-3zM20 14v.01M14 20h3M20 17v4"/>'];
}
if ($tipo === 'admin') {
    $nav[] = ['/turmas', 'Turmas', '<rect x="3" y="4" width="18" height="16" rx="3"/><path d="M3 10h18M9 10v10"/>'];
    $nav[] = ['/pessoas', 'Pessoas', '<rect x="3" y="5" width="18" height="14" rx="3"/><circle cx="9" cy="11" r="2"/><path d="M6 16c.5-1.6 1.7-2.4 3-2.4s2.5.8 3 2.4M14.5 10h4M14.5 13.5h3"/>'];
    $nav[] = ['/usuarios', 'Acessos', '<circle cx="8" cy="12" r="3.5"/><path d="M11.5 12H21M18 12v3M15 12v2"/>'];
}
$flash = flash_pull();
?><!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#2C4A63">
<title>Pylon</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@500;600&family=Sora:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('css/app.css') ?>">
</head>
<body>
<header class="topbar">
    <span class="brand">Pylon</span>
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
    <?php foreach ($nav as [$href, $label, $icon]): ?>
    <a href="<?= url($href) ?>" class="navitem <?= ($href === '/' ? $path === '/' : ($path === $href || str_starts_with($path, $href . '/'))) ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><?= $icon ?></svg>
        <span><?= e($label) ?></span>
    </a>
    <?php endforeach; ?>
</nav>
<?php endif; ?>
</body>
</html>
