<?php
declare(strict_types=1);

/**
 * Diagnóstico das notificações push pelo terminal (a mesma checagem da página Cadastros → Avisos no celular).
 *
 *   php database/diagnostico_push.php                 só verifica
 *   php database/diagnostico_push.php --enviar=12     verifica e manda um teste para os aparelhos do usuário 12
 */
if (PHP_SAPI !== 'cli') {
    exit('Rode pelo terminal, ou use a página Cadastros → Avisos no celular.');
}
define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/config/env.php';
require BASE_PATH . '/app/helpers/functions.php';
spl_autoload_register(function (string $c): void {
    foreach (['core', 'models'] as $d) {
        if (is_file($f = BASE_PATH . "/app/$d/$c.php")) { require $f; return; }
    }
});
date_default_timezone_set('America/Sao_Paulo');

$rot = ['ok' => '[OK]   ', 'aviso' => '[AVISO]', 'erro' => '[ERRO] '];
$falhas = 0;
foreach (PushDiagnostico::verificar() as [$st, $msg, $como]) {
    $falhas += $st === 'erro' ? 1 : 0;
    echo "  {$rot[$st]} $msg\n" . ($como !== '' && $st !== 'ok' ? "          -> $como\n" : '');
}
foreach ($argv as $arg) {
    if (preg_match('/^--enviar=(\d+)$/', $arg, $m)) {
        $n = Push::teste((int) $m[1]);
        echo "\n  Teste para o usuário #{$m[1]}: " . ($n ? "$n aparelho(s) aceitaram.\n" : "nada foi aceito.\n");
        foreach (Push::$erros as $e) {
            echo "          - $e\n";
        }
    }
}
echo "\n  Últimas linhas do push.log:\n";
foreach (array_slice(PushDiagnostico::log(), 0, 15) as $l) {
    echo "    $l\n";
}
echo "\n" . ($falhas ? "$falhas problema(s). Corrija e rode de novo.\n" : "Servidor ok.\n");
exit($falhas ? 1 : 0);
