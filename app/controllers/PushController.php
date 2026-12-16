<?php
declare(strict_types=1);

/**
 * Inscrição do aparelho para receber avisos no celular (Web Push).
 * Só responsável (é quem recebe notificações). Todo POST valida o CSRF.
 * O navegador manda a inscrição como formulário (endpoint, p256dh, auth) para reaproveitar csrf_check().
 */
class PushController extends Controller
{
    /**
     * Dados da inscrição. O navegador manda tudo em UM campo hexadecimal (`d` = hex do JSON {e, p, a}),
     * porque firewalls de hospedagem (ModSecurity) barram POST com URL ou símbolos no corpo (HTTP 406).
     * Aceita também os campos antigos (endpoint, p256dh, auth).
     * @return array{endpoint: string, p256dh: string, auth: string}
     */
    private function dadosDoPost(): array
    {
        $d = (string) ($_POST['d'] ?? '');
        if ($d !== '' && strlen($d) % 2 === 0 && ctype_xdigit($d)) {
            $j = json_decode((string) hex2bin($d), true);
            if (is_array($j)) {
                return ['endpoint' => (string) ($j['e'] ?? ''), 'p256dh' => (string) ($j['p'] ?? ''), 'auth' => (string) ($j['a'] ?? '')];
            }
        }
        return [
            'endpoint' => (string) ($_POST['endpoint'] ?? ''),
            'p256dh'   => (string) ($_POST['p256dh'] ?? ''),
            'auth'     => (string) ($_POST['auth'] ?? ''),
        ];
    }

    /** POST /push/inscrever */
    public function inscrever(): void
    {
        $user = Auth::requireRole('responsavel');
        csrf_check();
        if (!Push::configurado()) {
            Push::log("inscrição recusada (usuário {$user['id']}): VAPID não configurado no .env");
            $this->json(['ok' => false, 'erro' => 'Avisos no celular ainda não foram configurados pela creche.'], 503);
        }
        Push::log("inscrição recebida (usuário {$user['id']}) · " . Push::aparelho($_SERVER['HTTP_USER_AGENT'] ?? null));
        try {
            $dados = $this->dadosDoPost();
            $ok = Push::inscrever(
                (int) $user['id'],
                $dados['endpoint'],
                $dados['p256dh'],
                $dados['auth'],
                $_SERVER['HTTP_USER_AGENT'] ?? null
            );
        } catch (Throwable $e) {
            Push::log("inscrição falhou ao gravar (usuário {$user['id']}): " . $e->getMessage());
            $this->json(['ok' => false, 'erro' => 'O servidor não conseguiu gravar a inscrição (detalhe no push.log).'], 500);
        }
        $this->json(['ok' => $ok, 'erro' => $ok ? null : 'Inscrição do aparelho inválida.'], $ok ? 200 : 422);
    }

    /** POST /push/cancelar — o aparelho desligou os avisos. */
    public function cancelar(): void
    {
        $user = Auth::requireRole('responsavel');
        csrf_check();
        Push::cancelar((int) $user['id'], $this->dadosDoPost()['endpoint']);
        $this->json(['ok' => true]);
    }

    /** POST /push/teste — manda um aviso de teste para os aparelhos da própria pessoa. */
    public function teste(): void
    {
        $user = Auth::requireRole('responsavel');
        csrf_check();
        if (!Push::configurado()) {
            $this->json(['ok' => false, 'enviados' => 0, 'erro' => 'Avisos no celular ainda não foram configurados (faltam as chaves VAPID no .env).']);
        }
        $aparelhos = Push::aparelhosDoUsuario((int) $user['id']);
        $enviados = Push::teste((int) $user['id']);
        $erro = null;
        if ($aparelhos === 0) {
            $erro = 'Este aparelho não está inscrito no servidor. Desative e ative de novo.';
        } elseif (!$enviados) {
            $erro = Push::$erros[0] ?? 'O serviço de push recusou o envio.';
        }
        $this->json(['ok' => $enviados > 0, 'enviados' => $enviados, 'erro' => $erro]);
    }

    /** POST /push/erro — o celular conta por que não conseguiu ativar (vai para o push.log). */
    public function erro(): void
    {
        $user = Auth::requireLogin();
        csrf_check();
        $etapa = preg_replace('/[^a-z0-9_-]/i', '', (string) ($_POST['etapa'] ?? '')) ?: 'desconhecida';
        $msg = mb_substr(preg_replace('/\s+/', ' ', (string) ($_POST['msg'] ?? '')), 0, 200);
        Push::log("celular do usuário {$user['id']} ({$user['tipo']}) · " . Push::aparelho($_SERVER['HTTP_USER_AGENT'] ?? null)
            . " · $etapa: $msg");
        $this->json(['ok' => true]);
    }

    /** GET /push/diagnostico — página para o admin ver o que falta, sem precisar de terminal. */
    public function diagnostico(): void
    {
        Auth::requireRole('admin');
        $this->view('push/diagnostico', [
            'itens'        => PushDiagnostico::verificar(),
            'aparelhos'    => PushDiagnostico::aparelhos(),
            'responsaveis' => PushDiagnostico::responsaveis(),
            'log'          => PushDiagnostico::log(),
        ]);
    }

    /** POST /push/diagnostico/teste — admin manda um teste para os aparelhos de um responsável. */
    public function diagnosticoTeste(): void
    {
        Auth::requireRole('admin');
        csrf_check();
        $uid = (int) ($_POST['usuario_id'] ?? 0);
        $n = $uid ? Push::teste($uid) : 0;
        if ($n) {
            flash("Teste aceito por $n aparelho(s). Deve aparecer no celular em segundos.");
        } else {
            flash('O teste não saiu: ' . (Push::$erros[0] ?? (Push::configurado() ? 'essa pessoa não tem celular inscrito.' : 'faltam as chaves VAPID no .env.')), 'erro');
        }
        $this->redirect('push/diagnostico');
    }
}
