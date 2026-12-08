<?php
declare(strict_types=1);

/**
 * E-mail de boas-vindas enviado quando o admin cria um acesso.
 * Explica o Pylon, passa o login + senha provisória (troca obrigatória no 1º acesso)
 * e ensina a instalar: APK no Android (página APP_DOWNLOAD_URL) e atalho na tela de início no iPhone.
 * Templates: app/views/emails/boas_vindas.php (HTML) e boas_vindas_txt.php (texto).
 */
class BoasVindas
{
    public static function enviar(array $u, string $senhaProvisoria): bool
    {
        $endereco = url_absoluta('');
        if ($endereco === null) {
            error_log('Pylon: APP_URL não configurado no .env; e-mail de boas-vindas não enviado.');
            return false;
        }

        $dados = [
            'nome'        => primeiro_nome($u['nome']),
            'tipo'        => $u['tipo'],
            'email'       => $u['email'],
            'senha'       => $senhaProvisoria,
            'endereco'    => rtrim($endereco, '/'),
            'download'    => (string) env('APP_DOWNLOAD_URL', ''),
            'instituicao' => (string) env('APP_INSTITUICAO', 'CEI Estrela Cadente'),
        ];

        return Mailer::enviar(
            $u['email'],
            'Bem-vindo(a) ao Pylon - ' . $dados['instituicao'],
            self::render('boas_vindas_txt', $dados),
            self::render('boas_vindas', $dados)
        );
    }

    private static function render(string $view, array $dados): string
    {
        extract($dados, EXTR_SKIP);
        ob_start();
        require BASE_PATH . "/app/views/emails/$view.php";
        return (string) ob_get_clean();
    }
}
