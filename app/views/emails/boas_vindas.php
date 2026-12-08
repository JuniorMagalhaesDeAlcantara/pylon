<?php
require __DIR__ . '/_conteudo.php';
$f = "font-family:'Nunito',Segoe UI,Roboto,Helvetica,Arial,sans-serif";
$h2 = "margin:28px 0 12px;font-size:18px;color:#1F4FA8;$f;";
$p = "margin:0 0 12px;font-size:15px;line-height:1.55;color:#33415C;$f;";
$passos = function (array $itens) use ($f): string {
    $html = '<table role="presentation" cellpadding="0" cellspacing="0" width="100%">';
    foreach ($itens as $i => $t) {
        $html .= '<tr><td valign="top" width="34" style="padding:0 10px 10px 0">'
            . '<div style="width:26px;height:26px;border-radius:13px;background:#2B6FDE;color:#fff;text-align:center;font:800 13px/26px Arial,sans-serif">' . ($i + 1) . '</div></td>'
            . '<td style="padding:3px 0 10px;font-size:15px;line-height:1.5;color:#33415C;' . $f . '">' . e($t) . '</td></tr>';
    }
    return $html . '</table>';
};
?><!DOCTYPE html>
<html lang="pt-BR">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Bem-vindo(a) ao Pylon</title></head>
<body style="margin:0;padding:0;background:#EEF3FB">
<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="background:#EEF3FB">
<tr><td align="center" style="padding:24px 12px">
<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="max-width:560px;background:#ffffff;border-radius:20px;overflow:hidden">

    <tr><td style="background:#2B6FDE;padding:30px 28px;text-align:center">
        <div style="font-size:40px;line-height:1">⭐</div>
        <div style="margin-top:6px;font-size:30px;font-weight:800;color:#ffffff;<?= $f ?>">Pylon</div>
        <div style="margin-top:4px;font-size:14px;color:#FFD84D;font-weight:700;<?= $f ?>"><?= e($instituicao) ?></div>
    </td></tr>

    <tr><td style="padding:28px 28px 8px">
        <p style="<?= $p ?>font-size:20px;font-weight:800;color:#1F4FA8">Olá, <?= e($nome) ?>! Seja bem-vindo(a). 👋</p>
        <p style="<?= $p ?>"><?= e($intro) ?></p>

        <h2 style="<?= $h2 ?>">O que você encontra no Pylon</h2>
        <table role="presentation" cellpadding="0" cellspacing="0" width="100%">
        <?php foreach ($recursos as [$ic, $tit, $txt]): ?>
            <tr><td valign="top" width="36" style="padding:0 8px 12px 0;font-size:22px;line-height:1.2"><?= $ic ?></td>
                <td style="padding:0 0 12px;font-size:15px;line-height:1.5;color:#33415C;<?= $f ?>"><strong style="color:#1F2A44"><?= e($tit) ?>:</strong> <?= e($txt) ?></td></tr>
        <?php endforeach; ?>
        </table>
        <p style="<?= $p ?>font-size:14px;color:#5B6B86">🔒 <?= e($privacidade) ?></p>

        <h2 style="<?= $h2 ?>">Seus dados de acesso</h2>
        <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="background:#FFF7D6;border-radius:14px">
            <tr><td style="padding:16px 18px;font-size:15px;line-height:1.8;color:#1F2A44;<?= $f ?>">
                <strong>Endereço:</strong> <a href="<?= e($endereco) ?>" style="color:#2B6FDE;font-weight:800"><?= e($endereco) ?></a><br>
                <strong>E-mail:</strong> <?= e($email) ?><br>
                <strong>Senha provisória:</strong> <span style="font-family:Consolas,Menlo,monospace;font-size:16px;background:#ffffff;padding:2px 8px;border-radius:6px"><?= e($senha) ?></span>
            </td></tr>
        </table>
        <table role="presentation" cellpadding="0" cellspacing="0" width="100%"><tr><td align="center" style="padding:20px 0 4px">
            <a href="<?= e($endereco) ?>" style="display:inline-block;background:#2B6FDE;color:#ffffff;text-decoration:none;font-weight:800;font-size:16px;padding:14px 32px;border-radius:14px;<?= $f ?>">Abrir o Pylon</a>
        </td></tr></table>

        <h2 style="<?= $h2 ?>">Como entrar</h2>
        <?= $passos($passosAcesso) ?>

        <h2 style="<?= $h2 ?>">Deixe o Pylon na tela do celular</h2>
        <p style="<?= $p ?>">O Pylon funciona direto no navegador, em qualquer celular ou computador. Para ter o ícone na tela, como um app, siga os passos do seu aparelho:</p>

        <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="border:2px solid #DCE7F8;border-radius:16px;margin-bottom:14px">
            <tr><td style="padding:16px 18px 6px">
                <div style="font-size:17px;font-weight:800;color:#1F2A44;margin-bottom:12px;<?= $f ?>">🤖 Android</div>
                <?= $passos($download !== '' ? $passosAndroid : $passosAndroidSemApk) ?>
                <?php if ($download !== ''): ?>
                <div style="padding:0 0 12px"><a href="<?= e($download) ?>" style="color:#2B6FDE;font-weight:800;<?= $f ?>">Ir para a página de download ›</a></div>
                <?php endif; ?>
            </td></tr>
        </table>

        <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="border:2px solid #DCE7F8;border-radius:16px">
            <tr><td style="padding:16px 18px 6px">
                <div style="font-size:17px;font-weight:800;color:#1F2A44;margin-bottom:12px;<?= $f ?>">🍎 iPhone</div>
                <?= $passos($passosIphone) ?>
            </td></tr>
        </table>

        <p style="<?= $p ?>margin-top:26px">Dúvidas? Fale com a coordenação da <?= e($instituicao) ?>. 💛</p>
        <p style="<?= $p ?>font-weight:800;color:#1F4FA8">Equipe <?= e($instituicao) ?></p>
    </td></tr>

    <tr><td style="background:#F4F7FC;padding:16px 28px;text-align:center;font-size:12px;color:#8090A8;<?= $f ?>">
        Este é um e-mail automático do Pylon, não precisa responder.
    </td></tr>
</table>
</td></tr>
</table>
</body>
</html>
