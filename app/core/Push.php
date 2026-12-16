<?php
declare(strict_types=1);

/**
 * Web Push (notificações no celular) — sem Composer, só PHP + openssl + curl.
 *
 * Como funciona
 *  1. O aparelho se inscreve (push_inscricoes) usando a chave PÚBLICA VAPID do servidor.
 *  2. Toda notificação criada em `notificacoes` (entrada, saída, ocorrência, mural...) agenda
 *     Push::despachar() para o FIM da requisição (depois do COMMIT e depois de a resposta sair).
 *  3. despachar() pega as notificações com push_em IS NULL (últimos 30 min) de quem tem aparelho
 *     inscrito, "reserva" cada uma (push_em = agora, 1 por vez: nunca envia duas vezes) e envia.
 *  4. O texto vai CRIPTOGRAFADO de ponta a ponta (RFC 8291, aes128gcm) até o aparelho;
 *     Google/Apple/Mozilla só repassam bytes. A identificação do servidor é o VAPID (RFC 8292, ES256).
 *
 * .env:  VAPID_PUBLIC, VAPID_PRIVATE (gerados por `php database/gerar_vapid.php`) e VAPID_SUBJECT
 *        (mailto:contato@seudominio.com.br). Sem chaves, o push fica desligado e o resto do sistema não muda.
 *
 * Push NUNCA derruba o sistema: todo erro aqui é engolido e vai para o log.
 */
class Push
{
    private const JANELA_MIN = 30;     // só notificações criadas nos últimos N min podem virar push
    private const MAX_FALHAS = 5;      // falhas seguidas (que não sejam 404/410) antes de descartar o aparelho
    private const LOTE = 40;           // envios simultâneos

    private static bool $agendado = false;

    /** Problemas do último envio (o botão "Enviar um teste" e o diagnóstico mostram isso). @var string[] */
    public static array $erros = [];

    // ------------------------------------------------------------ configuração

    public static function configurado(): bool
    {
        return self::chavePublica() !== '' && (string) env('VAPID_PRIVATE', '') !== '';
    }

    /** Chave pública VAPID (base64url, 65 bytes) — vai para o navegador em subscribe(). */
    public static function chavePublica(): string
    {
        return trim((string) env('VAPID_PUBLIC', ''));
    }

    /** Gera um par de chaves. @return array{public: string, private: string} em base64url */
    public static function gerarChaves(): array
    {
        $d = openssl_pkey_get_details(self::novaChaveEc())['ec'];
        $pub = "\x04" . str_pad($d['x'], 32, "\0", STR_PAD_LEFT) . str_pad($d['y'], 32, "\0", STR_PAD_LEFT);
        return ['public' => self::b64u($pub), 'private' => self::b64u(str_pad($d['d'], 32, "\0", STR_PAD_LEFT))];
    }

    /**
     * Nova chave EC P-256. No Windows (XAMPP/WAMP) o openssl_pkey_new() costuma falhar por não achar o
     * openssl.cnf; nesse caso tenta de novo apontando o arquivo (OPENSSL_CONF no .env ou caminhos comuns).
     */
    public static function novaChaveEc(): OpenSSLAsymmetricKey
    {
        $opts = ['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC];
        $k = @openssl_pkey_new($opts);
        if ($k !== false) {
            return $k;
        }
        $candidatos = array_filter([
            env('OPENSSL_CONF'), getenv('OPENSSL_CONF') ?: null,
            'C:/xampp/apache/conf/openssl.cnf', 'C:/xampp/php/extras/openssl/openssl.cnf',
            'C:/wamp64/bin/apache/apache2.4.54.2/conf/openssl.cnf',
            dirname(PHP_BINARY) . '/extras/ssl/openssl.cnf', dirname(PHP_BINARY) . '/extras/openssl/openssl.cnf',
        ]);
        foreach ($candidatos as $cnf) {
            if (is_file((string) $cnf) && ($k = @openssl_pkey_new($opts + ['config' => $cnf])) !== false) {
                return $k;
            }
        }
        $erros = '';
        while ($m = openssl_error_string()) {
            $erros .= ' ' . $m;
        }
        throw new RuntimeException('openssl não conseguiu gerar chave EC (no Windows, defina OPENSSL_CONF no .env com o caminho do openssl.cnf).' . $erros);
    }

    // ------------------------------------------------------------ inscrições

    public static function inscrever(int $usuarioId, string $endpoint, string $p256dh, string $auth, ?string $userAgent): bool
    {
        // Só endereços https de serviço de push; chaves no tamanho certo (65 e 16 bytes).
        if (!preg_match('#^https://[^\s]{10,480}$#', $endpoint)
            || strlen(self::b64uDecode($p256dh)) !== 65 || strlen(self::b64uDecode($auth)) !== 16) {
            self::log("inscrição recusada (usuário $usuarioId): endpoint ou chaves inválidos");
            return false;
        }
        Database::pdo()->prepare(
            'INSERT INTO push_inscricoes (usuario_id, endpoint, endpoint_hash, p256dh, auth, user_agent, falhas, criado_em)
             VALUES (?, ?, ?, ?, ?, ?, 0, ?)
             ON DUPLICATE KEY UPDATE usuario_id = VALUES(usuario_id), p256dh = VALUES(p256dh), auth = VALUES(auth),
                                     user_agent = VALUES(user_agent), falhas = 0'
        )->execute([$usuarioId, $endpoint, hash('sha256', $endpoint), $p256dh, $auth,
                    $userAgent !== null ? mb_substr($userAgent, 0, 255) : null, date('Y-m-d H:i:s')]);
        self::log("aparelho inscrito: usuário $usuarioId via " . parse_url($endpoint, PHP_URL_HOST) . ' · ' . self::aparelho($userAgent));
        return true;
    }

    public static function cancelar(int $usuarioId, string $endpoint): void
    {
        Database::pdo()->prepare('DELETE FROM push_inscricoes WHERE usuario_id = ? AND endpoint_hash = ?')
            ->execute([$usuarioId, hash('sha256', $endpoint)]);
    }

    public static function aparelhosDoUsuario(int $usuarioId): int
    {
        $st = Database::pdo()->prepare('SELECT COUNT(*) FROM push_inscricoes WHERE usuario_id = ?');
        $st->execute([$usuarioId]);
        return (int) $st->fetchColumn();
    }

    // ------------------------------------------------------------ envio

    /**
     * Chame depois de criar notificações. Não envia agora: agenda para o fim da requisição
     * (depois do COMMIT e com a resposta já entregue ao usuário, quando o servidor permite).
     */
    public static function agendar(): void
    {
        if (self::$agendado || !self::configurado()) {
            return;
        }
        self::$agendado = true;
        register_shutdown_function(static function (): void {
            try {
                if (session_status() === PHP_SESSION_ACTIVE) {
                    session_write_close();          // não segura a sessão do usuário durante o envio
                }
                if (function_exists('fastcgi_finish_request')) {
                    fastcgi_finish_request();       // PHP-FPM
                } elseif (function_exists('litespeed_finish_request')) {
                    litespeed_finish_request();     // LiteSpeed (comum na HostGator)
                }
                ignore_user_abort(true);
                self::despachar();
            } catch (Throwable $e) {
                self::log('despachar: ' . $e->getMessage());
            }
        });
    }

    /** Envia o push das notificações novas. @return int quantos pushes saíram */
    public static function despachar(): int
    {
        if (!self::configurado()) {
            return 0;
        }
        $pdo = Database::pdo();
        $desde = date('Y-m-d H:i:s', time() - self::JANELA_MIN * 60);
        $st = $pdo->prepare(
            'SELECT n.id, n.usuario_id, n.aluno_id, n.tipo, n.titulo, n.mensagem, n.link
               FROM notificacoes n
              WHERE n.push_em IS NULL AND n.created_at >= ?
                AND EXISTS (SELECT 1 FROM push_inscricoes p WHERE p.usuario_id = n.usuario_id)
              ORDER BY n.id LIMIT 300'
        );
        $st->execute([$desde]);
        $pendentes = $st->fetchAll();
        if (!$pendentes) {
            return 0;
        }

        // Reserva uma a uma: se outra requisição pegou primeiro, rowCount = 0 e esta pula (sem duplicar).
        $reserva = $pdo->prepare('UPDATE notificacoes SET push_em = ? WHERE id = ? AND push_em IS NULL');
        $agora = date('Y-m-d H:i:s');
        $meus = [];
        foreach ($pendentes as $n) {
            $reserva->execute([$agora, $n['id']]);
            if ($reserva->rowCount() === 1) {
                $meus[] = $n;
            }
        }

        $total = [];   // usuario_id => não lidas (para o selo do ícone)
        $envios = [];
        $sub = $pdo->prepare('SELECT id, endpoint, p256dh, auth FROM push_inscricoes WHERE usuario_id = ?');
        $cacheSub = [];
        foreach ($meus as $n) {
            $uid = (int) $n['usuario_id'];
            $cacheSub[$uid] ??= (function () use ($sub, $uid) { $sub->execute([$uid]); return $sub->fetchAll(); })();
            $total[$uid] ??= self::naoLidas($uid);
            $payload = [
                'titulo'   => mb_substr((string) $n['titulo'], 0, 80),
                'mensagem' => mb_substr((string) $n['mensagem'], 0, 140),
                'url'      => url(Notificacao::destino($n)),
                'tag'      => 'pylon-n' . (int) $n['id'],
                'total'    => $total[$uid],
            ];
            foreach ($cacheSub[$uid] as $s) {
                $envios[] = ['sub' => $s, 'payload' => $payload];
            }
        }
        $ok = self::enviarLote($envios);
        self::log(count($meus) . ' notificação(ões) → ' . count($envios) . " envio(s), $ok aceito(s)");
        return $ok;
    }

    /** Aviso de teste para os aparelhos do próprio usuário. @return int aparelhos que aceitaram */
    public static function teste(int $usuarioId): int
    {
        if (!self::configurado()) {
            return 0;
        }
        $st = Database::pdo()->prepare('SELECT id, endpoint, p256dh, auth FROM push_inscricoes WHERE usuario_id = ?');
        $st->execute([$usuarioId]);
        $envios = [];
        foreach ($st->fetchAll() as $s) {
            $envios[] = ['sub' => $s, 'payload' => [
                'titulo' => 'Pylon ✨', 'mensagem' => 'Tudo certo! Os avisos vão chegar neste aparelho.',
                'url' => url('notificacoes'), 'tag' => 'pylon-teste',
            ]];
        }
        $ok = self::enviarLote($envios);
        self::log("teste para usuário $usuarioId: " . count($envios) . " aparelho(s), $ok aceito(s)");
        return $ok;
    }

    /** "Android · Chrome", "iPhone · Safari"... só para o log ficar legível. */
    public static function aparelho(?string $ua): string
    {
        $ua = (string) $ua;
        $so = match (true) {
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iPhone',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Mac OS') => 'Mac',
            default => 'outro',
        };
        $nav = match (true) {
            str_contains($ua, 'SamsungBrowser') => 'Samsung Internet',
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'Firefox') || str_contains($ua, 'FxiOS') => 'Firefox',
            str_contains($ua, 'CriOS') || str_contains($ua, 'Chrome') => 'Chrome',
            str_contains($ua, 'Safari') => 'Safari',
            default => 'navegador',
        };
        return "$so · $nav";
    }

    /**
     * @param  array<int, array{sub: array, payload: array}> $envios
     * @return int quantos o serviço de push aceitou (HTTP 2xx)
     */
    private static function enviarLote(array $envios): int
    {
        self::$erros = [];
        if (!$envios) {
            return 0;
        }
        if (!function_exists('curl_multi_init')) {
            self::erro('extensão curl do PHP desligada (ative extension=curl no php.ini)');
            return 0;
        }
        $pdo = Database::pdo();
        $jwts = [];
        $ok = 0;
        foreach (array_chunk($envios, self::LOTE) as $lote) {
            $mh = curl_multi_init();
            $handles = [];
            foreach ($lote as $i => $e) {
                try {
                    $s = $e['sub'];
                    $audiencia = self::audiencia($s['endpoint']);
                    $jwts[$audiencia] ??= self::jwt($audiencia);
                    $corpo = self::criptografar(json_encode($e['payload'], JSON_UNESCAPED_UNICODE), $s['p256dh'], $s['auth']);
                    $ch = curl_init($s['endpoint']);
                    curl_setopt_array($ch, [
                        CURLOPT_POST           => true,
                        CURLOPT_POSTFIELDS     => $corpo,
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_CONNECTTIMEOUT => 5,
                        CURLOPT_TIMEOUT        => 10,
                        CURLOPT_SSL_VERIFYPEER => true,
                        CURLOPT_HTTPHEADER     => [
                            'Authorization: vapid t=' . $jwts[$audiencia] . ', k=' . self::chavePublica(),
                            'Content-Encoding: aes128gcm',
                            'Content-Type: application/octet-stream',
                            'Content-Length: ' . strlen($corpo),
                            'TTL: 86400',            // se o celular estiver desligado, o serviço guarda por 24 h
                            'Urgency: high',       // entrega na hora, mesmo com o Android em economia de bateria
                        ],
                    ]);
                    $ca = (string) env('PUSH_CA_BUNDLE', '');   // XAMPP no Windows vem sem lista de certificados
                    if ($ca !== '' && is_file($ca)) {
                        curl_setopt($ch, CURLOPT_CAINFO, $ca);
                    }
                    curl_multi_add_handle($mh, $ch);
                    $handles[$i] = $ch;
                } catch (Throwable $ex) {
                    self::erro('preparar envio: ' . $ex->getMessage());
                }
            }
            do {
                $status = curl_multi_exec($mh, $ativo);
                if ($ativo) {
                    curl_multi_select($mh, 1.0);
                }
            } while ($ativo && $status === CURLM_OK);
            $resultado = [];   // erro de rede de cada envio (no modo multi, curl_error() vem vazio)
            while ($info = curl_multi_info_read($mh)) {
                $resultado[spl_object_id($info['handle'])] = (int) $info['result'];
            }

            foreach ($handles as $i => $ch) {
                $http = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
                $id = (int) $lote[$i]['sub']['id'];
                if ($http >= 200 && $http < 300) {
                    $ok++;
                    $pdo->prepare('UPDATE push_inscricoes SET falhas = 0, ultimo_envio = ? WHERE id = ?')
                        ->execute([date('Y-m-d H:i:s'), $id]);
                } elseif ($http === 404 || $http === 410) {
                    // aparelho desinstalou o app / revogou a permissão: a inscrição não existe mais
                    $pdo->prepare('DELETE FROM push_inscricoes WHERE id = ?')->execute([$id]);
                } else {
                    $host = parse_url($lote[$i]['sub']['endpoint'], PHP_URL_HOST);
                    if ($http === 0) {
                        $cod = $resultado[spl_object_id($ch)] ?? 0;
                        $err = $cod ? curl_strerror($cod) : (curl_error($ch) ?: 'sem resposta');
                        $dica = stripos($err, 'certificate') !== false || stripos($err, 'SSL') !== false
                            ? ' (o PHP não confia nos certificados: aponte PUSH_CA_BUNDLE no .env para um cacert.pem)' : '';
                        self::erro("sem conexão com $host: $err$dica");
                    } else {
                        self::erro("HTTP $http em $host " . substr((string) curl_multi_getcontent($ch), 0, 160));
                        // só conta falha do aparelho quando o serviço respondeu (problema de rede é do servidor)
                        $pdo->prepare('UPDATE push_inscricoes SET falhas = falhas + 1 WHERE id = ?')->execute([$id]);
                        $pdo->prepare('DELETE FROM push_inscricoes WHERE id = ? AND falhas >= ' . self::MAX_FALHAS)->execute([$id]);
                    }
                }
                curl_multi_remove_handle($mh, $ch);
                curl_close($ch);
            }
            curl_multi_close($mh);
        }
        return $ok;
    }

    private static function naoLidas(int $usuarioId): int
    {
        $st = Database::pdo()->prepare('SELECT COUNT(*) FROM notificacoes WHERE usuario_id = ? AND lida = 0');
        $st->execute([$usuarioId]);
        return (int) $st->fetchColumn();
    }

    // ------------------------------------------------------------ criptografia (RFC 8291) e VAPID (RFC 8292)

    /**
     * Corpo do POST: cabeçalho aes128gcm + texto criptografado.
     * $p256dh e $auth são os valores base64url que o navegador entregou na inscrição.
     */
    public static function criptografar(string $texto, string $p256dh, string $auth): string
    {
        $uaPublic = self::b64uDecode($p256dh);   // 65 bytes (04 || X || Y)
        $authSecret = self::b64uDecode($auth);   // 16 bytes
        if (strlen($uaPublic) !== 65 || strlen($authSecret) !== 16) {
            throw new InvalidArgumentException('chaves da inscrição inválidas');
        }

        // chave efêmera do servidor + segredo compartilhado (ECDH P-256)
        $eph = self::novaChaveEc();
        $d = openssl_pkey_get_details($eph)['ec'];
        $asPublic = "\x04" . str_pad($d['x'], 32, "\0", STR_PAD_LEFT) . str_pad($d['y'], 32, "\0", STR_PAD_LEFT);
        $spki = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $uaPublic;
        $peer = openssl_pkey_get_public("-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($spki), 64, "\n") . "-----END PUBLIC KEY-----\n");
        if ($peer === false) {
            throw new RuntimeException('chave pública do aparelho inválida');
        }
        $shared = openssl_pkey_derive($peer, $eph, 32);
        if ($shared === false) {
            throw new RuntimeException('ECDH falhou: ' . openssl_error_string());
        }

        $salt = random_bytes(16);
        $ikm = hash_hkdf('sha256', $shared, 32, "WebPush: info\0" . $uaPublic . $asPublic, $authSecret);
        $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);

        $tag = '';
        $cifrado = openssl_encrypt($texto . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag, '', 16);
        if ($cifrado === false) {
            throw new RuntimeException('AES-GCM falhou');
        }
        // cabeçalho: salt(16) | tamanho do bloco (4096, 4 bytes) | tamanho da chave (65) | chave pública do servidor
        return $salt . pack('N', 4096) . chr(65) . $asPublic . $cifrado . $tag;
    }

    /** JWT ES256 que prova ao serviço de push que o servidor é o dono da chave VAPID. */
    public static function jwt(string $audiencia, ?int $expira = null): string
    {
        $cab = self::b64u(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        $subject = (string) env('VAPID_SUBJECT', '');
        if ($subject === '') {
            $subject = 'mailto:' . (env('MAIL_FROM') ?: 'contato@example.com');
        }
        $cor = self::b64u(json_encode(['aud' => $audiencia, 'exp' => $expira ?? time() + 12 * 3600, 'sub' => $subject], JSON_UNESCAPED_SLASHES));

        $pem = self::pemChavePrivada(self::b64uDecode((string) env('VAPID_PRIVATE', '')), self::b64uDecode(self::chavePublica()));
        if (!openssl_sign("$cab.$cor", $der, $pem, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('não consegui assinar o VAPID: ' . openssl_error_string());
        }
        return "$cab.$cor." . self::b64u(self::derParaRaw($der));
    }

    /** Chave privada EC (SEC1) a partir dos 32 bytes "d" e da pública de 65 bytes. */
    private static function pemChavePrivada(string $d, string $pub): string
    {
        if (strlen($d) !== 32 || strlen($pub) !== 65) {
            throw new RuntimeException('VAPID_PUBLIC / VAPID_PRIVATE inválidas. Gere de novo: php database/gerar_vapid.php');
        }
        $der = hex2bin('30770201010420') . $d . hex2bin('a00a06082a8648ce3d030107a144034200') . $pub;
        return "-----BEGIN EC PRIVATE KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END EC PRIVATE KEY-----\n";
    }

    /** Assinatura DER (SEQUENCE{r,s}) -> 64 bytes r||s, que é o formato do JWT. */
    private static function derParaRaw(string $der): string
    {
        $pos = 2;
        if (ord($der[1]) & 0x80) {
            $pos += ord($der[1]) & 0x7f;
        }
        $partes = [];
        for ($i = 0; $i < 2; $i++) {
            $tam = ord($der[$pos + 1]);
            $v = substr($der, $pos + 2, $tam);
            $partes[] = str_pad(ltrim($v, "\0"), 32, "\0", STR_PAD_LEFT);
            $pos += 2 + $tam;
        }
        return $partes[0] . $partes[1];
    }

    private static function audiencia(string $endpoint): string
    {
        $p = parse_url($endpoint);
        return $p['scheme'] . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');
    }

    private static function b64u(string $bin): string
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }

    public static function b64uDecode(string $s): string
    {
        return (string) base64_decode(strtr($s, '-_', '+/'), false);
    }

    private static function erro(string $msg): void
    {
        self::$erros[] = $msg;
        self::log($msg);
    }

    public static function log(string $msg): void
    {
        $dir = BASE_PATH . '/storage/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        if (is_dir($dir)) {
            @file_put_contents($dir . '/push.log', '[' . date('Y-m-d H:i:s') . '] ' . $msg . "\n", FILE_APPEND);
        }
    }
}
