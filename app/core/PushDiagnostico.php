<?php
declare(strict_types=1);

/**
 * Verificações do push, usadas pela página /push/diagnostico (admin) e por database/diagnostico_push.php.
 * Cada item: ['ok'|'erro'|'aviso', mensagem, como resolver].
 */
class PushDiagnostico
{
    /** @return array<int, array{0: string, 1: string, 2: string}> */
    public static function verificar(bool $testarRede = true): array
    {
        $r = [];

        // ---- configuração
        $pub = Push::chavePublica();
        $priv = (string) env('VAPID_PRIVATE', '');
        if ($pub === '' || $priv === '') {
            $r[] = ['erro', 'VAPID_PUBLIC / VAPID_PRIVATE não estão no .env deste servidor. Com isso o push fica desligado e o botão "Ativar" nem aparece para os pais.',
                'Copie as linhas VAPID_* do .env local para o .env do servidor (ou rode php database/gerar_vapid.php --gravar).'];
        } elseif (strlen(Push::b64uDecode($pub)) !== 65 || strlen(Push::b64uDecode($priv)) !== 32) {
            $r[] = ['erro', 'Chaves VAPID com tamanho errado (copiadas pela metade ou com espaço).', 'Copie de novo as duas linhas inteiras.'];
        } else {
            try {
                Push::jwt('https://fcm.googleapis.com');
                $r[] = ['ok', 'Chaves VAPID presentes e assinando.', ''];
            } catch (Throwable $e) {
                $r[] = ['erro', 'Chaves VAPID não assinam: ' . $e->getMessage(), 'PUBLIC e PRIVATE precisam ser do mesmo par.'];
            }
        }
        $sub = (string) env('VAPID_SUBJECT', '');
        if ($sub === '' || str_contains($sub, 'seudominio') || str_contains($sub, 'example.com')) {
            $r[] = ['aviso', 'VAPID_SUBJECT = "' . ($sub ?: 'vazio') . '". O iPhone recusa e-mail de exemplo.', 'Use mailto: com um e-mail real.'];
        } else {
            $r[] = ['ok', 'VAPID_SUBJECT = ' . $sub, ''];
        }
        if (PHP_SAPI !== 'cli') {
            $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
            $r[] = $https
                ? ['ok', 'Esta página abriu em https.', '']
                : ['erro', 'Esta página abriu SEM https. O celular não deixa ativar push assim.', 'Ligue o AutoSSL no cPanel e acesse por https://'];
        }

        // ---- PHP
        $r[] = ['ok', 'PHP ' . PHP_VERSION, ''];
        try {
            Push::novaChaveEc();
            $r[] = ['ok', 'openssl gera chave EC (usada em cada envio).', ''];
        } catch (Throwable $e) {
            $r[] = ['erro', $e->getMessage(), 'Defina OPENSSL_CONF no .env.'];
        }
        if (!function_exists('curl_multi_init')) {
            $r[] = ['erro', 'Extensão curl do PHP desligada.', 'cPanel → Selecionar versão do PHP → marque curl.'];
        } elseif ($testarRede) {
            foreach (['https://fcm.googleapis.com' => 'Android/Chrome', 'https://web.push.apple.com' => 'iPhone'] as $url => $quem) {
                $ch = curl_init($url);
                curl_setopt_array($ch, [CURLOPT_NOBODY => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 6, CURLOPT_TIMEOUT => 8]);
                if (($ca = (string) env('PUSH_CA_BUNDLE', '')) !== '') {
                    curl_setopt($ch, CURLOPT_CAINFO, $ca);
                }
                curl_exec($ch);
                $http = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
                $err = curl_error($ch);
                curl_close($ch);
                $r[] = $http > 0
                    ? ['ok', "Servidor alcança o serviço de push do $quem.", '']
                    : ['erro', "Sem conexão com o serviço de push do $quem: $err",
                        stripos($err, 'SSL') !== false || stripos($err, 'certificate') !== false
                            ? 'PUSH_CA_BUNDLE no .env apontando para um cacert.pem.' : 'Peça ao suporte da hospedagem para liberar saída https (porta 443).'];
            }
        }
        $logs = BASE_PATH . '/storage/logs';
        if (!is_dir($logs)) {
            @mkdir($logs, 0755, true);
        }
        $r[] = is_dir($logs) && is_writable($logs)
            ? ['ok', 'storage/logs gravável.', '']
            : ['erro', 'storage/logs não existe ou não é gravável: o push.log não consegue ser criado.', 'Crie a pasta storage/logs com permissão 755.'];

        // ---- banco
        try {
            $pdo = Database::pdo();
            $tem = fn (string $sql): bool => (bool) $pdo->query($sql)->fetchColumn();
            if (!$tem("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'push_inscricoes'")
                || !$tem("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'notificacoes' AND COLUMN_NAME = 'push_em'")) {
                $r[] = ['erro', 'A migração 012 não rodou neste banco.', 'phpMyAdmin → SQL → cole database/migracao_012_push.sql.'];
            } else {
                $r[] = ['ok', 'Migração 012 aplicada.', ''];
                $qtd = (int) $pdo->query('SELECT COUNT(*) FROM push_inscricoes')->fetchColumn();
                $r[] = $qtd
                    ? ['ok', "$qtd aparelho(s) inscrito(s).", '']
                    : ['aviso', 'Nenhum celular se inscreveu ainda. Sem inscrição não há envio (por isso o push.log não aparecia).',
                        'No celular, com https, entre como RESPONSÁVEL → Avisos → ⚙ Preferências → Ativar neste aparelho. O motivo de qualquer falha aparece no log abaixo.'];
            }
        } catch (Throwable $e) {
            $r[] = ['erro', 'Banco: ' . $e->getMessage(), ''];
        }
        return $r;
    }

    /** Aparelhos inscritos, por pessoa. */
    public static function aparelhos(): array
    {
        try {
            return Database::pdo()->query(
                'SELECT u.id, u.nome, p.user_agent, p.criado_em, p.ultimo_envio, p.falhas
                   FROM push_inscricoes p JOIN usuarios u ON u.id = p.usuario_id ORDER BY u.nome, p.id'
            )->fetchAll();
        } catch (Throwable) {
            return [];
        }
    }

    /** Responsáveis ativos (para escolher para quem mandar o teste). */
    public static function responsaveis(): array
    {
        try {
            return Database::pdo()->query("SELECT id, nome FROM usuarios WHERE tipo = 'responsavel' AND ativo = 1 ORDER BY nome")->fetchAll();
        } catch (Throwable) {
            return [];
        }
    }

    /** Últimas linhas do push.log (mais novas primeiro). */
    public static function log(int $linhas = 60): array
    {
        $f = BASE_PATH . '/storage/logs/push.log';
        if (!is_file($f)) {
            return [];
        }
        $todas = file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        return array_reverse(array_slice($todas, -$linhas));
    }
}
