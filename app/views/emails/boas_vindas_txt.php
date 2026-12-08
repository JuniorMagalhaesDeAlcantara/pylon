<?php
require __DIR__ . '/_conteudo.php';
$lista = function (array $passos): string {
    $out = '';
    foreach ($passos as $i => $p) {
        $out .= '  ' . ($i + 1) . '. ' . $p . "\n";
    }
    return $out;
};
?>
Olá, <?= $nome ?>! Seja bem-vindo(a) ao Pylon.

<?= $intro ?>


O QUE VOCÊ ENCONTRA NO PYLON
<?php foreach ($recursos as [$ic, $tit, $txt]): ?>
  - <?= $tit ?>: <?= $txt ?>

<?php endforeach; ?>

<?= $privacidade ?>


SEUS DADOS DE ACESSO
  Endereço: <?= $endereco ?>

  E-mail: <?= $email ?>

  Senha provisória: <?= $senha ?>


COMO ENTRAR
<?= $lista($passosAcesso) ?>

O Pylon funciona direto no navegador, em qualquer celular ou computador. Para ter o ícone na tela do celular, como um app:

ANDROID
<?php if ($download !== ''): ?>
<?= $lista($passosAndroid) ?>
<?php else: ?>
<?= $lista($passosAndroidSemApk) ?>
<?php endif; ?>

IPHONE
<?= $lista($passosIphone) ?>

Dúvidas? Fale com a coordenação da <?= $instituicao ?>.

Equipe <?= $instituicao ?>


(Este é um e-mail automático, não precisa responder.)
