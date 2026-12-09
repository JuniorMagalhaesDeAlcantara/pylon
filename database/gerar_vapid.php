<?php
declare(strict_types=1);

/**
 * Gera o par de chaves VAPID do Web Push (uma vez por ambiente: local e produção têm chaves próprias).
 *
 *   php database/gerar_vapid.php              mostra as linhas para colar no .env
 *   php database/gerar_vapid.php --gravar     acrescenta as linhas no .env (não sobrescreve se já existirem)
 *
 * ATENÇÃO: trocar a chave depois que as pessoas já ativaram os avisos invalida TODAS as inscrições
 * (cada pessoa precisa ativar de novo). Gere uma vez e guarde.
 */
if (PHP_SAPI !== 'cli') {
    exit('Rode pelo terminal: php database/gerar_vapid.php');
}

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/config/env.php';
require BASE_PATH . '/app/core/Push.php';

$envFile = BASE_PATH . '/.env';
if (in_array('--gravar', $argv, true) && env('VAPID_PUBLIC')) {
    exit("O .env já tem VAPID_PUBLIC. Nada foi alterado (apague as linhas VAPID_* à mão se quiser trocar).\n");
}

$k = Push::gerarChaves();
$linhas = "\n# Web Push (notificações no celular). Gerado em " . date('Y-m-d') . ". Não troque depois que as pessoas ativarem.\n"
    . "VAPID_PUBLIC={$k['public']}\n"
    . "VAPID_PRIVATE={$k['private']}\n"
    . "VAPID_SUBJECT=mailto:" . (env('MAIL_FROM') ?: 'contato@seudominio.com.br') . "\n";

if (in_array('--gravar', $argv, true)) {
    file_put_contents($envFile, $linhas, FILE_APPEND);
    echo "Gravado em $envFile\n";
} else {
    echo "Cole no .env:\n$linhas";
}
