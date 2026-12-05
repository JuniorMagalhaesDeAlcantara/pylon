<?php
// Uso (terminal): php database/seed.php "Nome Admin" email@dominio.com SenhaForte123
// Gera o hash na hora com password_verify-compatível (nunca cole hash fixo no SQL).
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/config/env.php';
require BASE_PATH . '/app/core/Database.php';

[$script, $nome, $email, $senha] = array_pad($argv, 4, null);
if (!$nome || !$email || !$senha) {
    exit("Uso: php database/seed.php \"Nome\" email senha\n");
}

$st = Database::pdo()->prepare("INSERT INTO usuarios (nome, email, senha_hash, tipo) VALUES (?, ?, ?, 'admin')");
$st->execute([$nome, $email, password_hash($senha, PASSWORD_DEFAULT)]);
echo "Admin criado: $email\n";
