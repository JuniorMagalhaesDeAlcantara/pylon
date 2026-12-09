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
        $k = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        if ($k === false) {
            throw new RuntimeException('openssl não conseguiu gerar a chave: ' . openssl_error_string());
        }
        $d = openssl_pkey_get_details($k)['ec'];
        $pub = "\x04" . str_pad($d['x'], 32, "\0", STR_PAD_LEFT) . str_pad($d['y'], 32, "\0", STR_PAD_LEFT);
        return ['public' => self::b64u($pub), 'private' => self::b64u(str_pad($d['d'], 32, "\0", STR_PAD_LEFT))];
    }

    // ------------------------------------------------------------ inscrições

    public static function inscrever(int $usuarioId, string $endpoint, string $p256dh, string $auth, ?string $userAgent): bool
    {
        // Só endereços https de serviço de push; chaves no tamanho certo (65 e 16 bytes).
        if (!preg_match('#^https://[^\s]{10,480}$#', $endpoint)
            || strlen(self::b64uDecode($p256dh)) !== 65 || strlen(self::b64uDecode($auth)) !== 16) {
            return false;
        }
        Database::pdo()->prepare(
            'INSERT INTO push_inscricoes (usuario_id, endpoint, endpoint_hash, p256dh, auth, user_agent, falhas, criado_em)
             VALUES (?, ?, ?, ?, ?, ?, 0, ?)
             ON DUPLICATE KEY UPDATE usuario_id = VALUES(usuario_id), p256dh = VALUES(p256dh), auth = VALUES(auth),
                                     user_agent = VALUES(user_agent), falhas = 0'
        )->execute([$usuarioId, $endpoint, hash('sha256', $endpoint), $p256dh, $auth,
                    $userAgent !== null ? mb_substr($userAgent, 0, 255) : null, date('Y-m-d H:i:s')]);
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
        return self::enviarLote($envios);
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
        return self::enviarLote($envios);
    }

    /**
     * @param  array<int, array{sub: array, payload: array}> $envios
     * @return int quantos o serviço de push aceitou (HTTP 2xx)
     */
    private static function enviarLote(array $envios): int
    {
        if (!$envios || !function_exists('curl_multi_init')) {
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
                        CURLOPT_HTTPHEADER     => [
                            'Authorization: vapid t=' . $jwts[$audiencia] . ', k=' . self::chavePublica(),
                            'Content-Encoding: aes128gcm',
                            'Content-Type: application/octet-stream',
                            'Content-Length: ' . strlen($corpo),
                            'TTL: 86400',            // se o celular estiver desligado, o serviço guarda por 24 h
                            'Urgency: normal',
                        ],
                    ]);
                    curl_multi_add_handle($mh, $ch);
                    $handles[$i] = $ch;
                } catch (Throwable $ex) {
                    self::log('preparar envio: ' . $ex->getMessage());
                }
            }
            do {
                $status = curl_multi_exec($mh, $ativo);
                if ($ativo) {
                    curl_multi_select($mh, 1.0);
                }
            } while ($ativo && $status === CURLM_OK);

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
                    self::log("HTTP $http em " . parse_url($lote[$i]['sub']['endpoint'], PHP_URL_HOST) . ' ' . substr((string) curl_multi_getcontent($ch), 0, 120));
                    $pdo->prepare('UPDATE push_inscricoes SET falhas = falhas + 1 WHERE id = ?')->execute([$id]);
                    $pdo->prepare('DELETE FROM push_inscricoes WHERE id = ? AND falhas >= ' . self::MAX_FALHAS)->execute([$id]);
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
        $eph = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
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

    private static function log(string $msg): void
    {
        $dir = BASE_PATH . '/storage/logs';
        if (is_dir($dir)) {
            @file_put_contents($dir . '/push.log', '[' . date('Y-m-d H:i:s') . '] ' . $msg . "\n", FILE_APPEND);
        }
    }
}
