<!DOCTYPE html>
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
</head>
<body class="auth"<?= pwa_body_attrs(null) ?>>
<?= $content ?>
<script src="<?= url('js/pwa.js') ?>" defer></script>
</body>
</html>
