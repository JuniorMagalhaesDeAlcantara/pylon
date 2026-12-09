<?php
declare(strict_types=1);

/**
 * E-mail via mail() do PHP (funciona na HostGator).
 * Com $html, vai como multipart/alternative (HTML + texto puro para quem não lê HTML).
 * Em APP_ENV=local não envia: grava em storage/logs/mail.log (e o HTML em mail-*.html para abrir no navegador).
 */
class Mailer
{
    public static function enviar(string $para, string $assunto, string $texto, ?string $html = null): bool
    {
        if (env('APP_ENV') === 'local') {
            $log = sprintf("[%s] Para: %s\nAssunto: %s\n\n%s\n%s\n", date('Y-m-d H:i:s'), $para, $assunto, $texto, str_repeat('-', 60));
            if ($html !== null) {
                file_put_contents(BASE_PATH . '/storage/logs/mail-' . date('Ymd-His') . '-' . bin2hex(random_bytes(2)) . '.html', $html);
            }
            return file_put_contents(BASE_PATH . '/storage/logs/mail.log', $log, FILE_APPEND) !== false;
        }

        $from = (string) env('MAIL_FROM', '');
        if ($from === '' || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
            error_log('Pylon Mailer: MAIL_FROM ausente ou inválido no .env');
            return false;
        }
        $nome = (string) env('MAIL_FROM_NAME', 'Pylon');
        $headers = [
            'From'         => '=?UTF-8?B?' . base64_encode($nome) . "?= <$from>",
            'Reply-To'     => $from,
            'MIME-Version' => '1.0',
        ];

        if ($html === null) {
            $headers['Content-Type'] = 'text/plain; charset=UTF-8';
            $headers['Content-Transfer-Encoding'] = 'base64';
            $corpo = chunk_split(base64_encode($texto));
        } else {
            $b = 'pylon-' . bin2hex(random_bytes(12));
            $headers['Content-Type'] = "multipart/alternative; boundary=\"$b\"";
            $corpo = "--$b\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($texto))
                . "--$b\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($html))
                . "--$b--\r\n";
        }

        $ok = mail($para, '=?UTF-8?B?' . base64_encode($assunto) . '?=', $corpo, $headers, '-f' . $from);
        if (!$ok) {
            error_log("Pylon Mailer: falha ao enviar para $para");
        }
        return $ok;
    }
}
