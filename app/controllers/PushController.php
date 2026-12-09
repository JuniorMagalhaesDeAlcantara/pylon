<?php
declare(strict_types=1);

/**
 * Inscrição do aparelho para receber avisos no celular (Web Push).
 * Só responsável (é quem recebe notificações). Todo POST valida o CSRF.
 * O navegador manda a inscrição como formulário (endpoint, p256dh, auth) para reaproveitar csrf_check().
 */
class PushController extends Controller
{
    /** POST /push/inscrever */
    public function inscrever(): void
    {
        $user = Auth::requireRole('responsavel');
        csrf_check();
        if (!Push::configurado()) {
            $this->json(['ok' => false, 'erro' => 'Avisos no celular ainda não foram configurados pela creche.'], 503);
        }
        $ok = Push::inscrever(
            (int) $user['id'],
            (string) ($_POST['endpoint'] ?? ''),
            (string) ($_POST['p256dh'] ?? ''),
            (string) ($_POST['auth'] ?? ''),
            $_SERVER['HTTP_USER_AGENT'] ?? null
        );
        $this->json(['ok' => $ok], $ok ? 200 : 422);
    }

    /** POST /push/cancelar — o aparelho desligou os avisos. */
    public function cancelar(): void
    {
        $user = Auth::requireRole('responsavel');
        csrf_check();
        Push::cancelar((int) $user['id'], (string) ($_POST['endpoint'] ?? ''));
        $this->json(['ok' => true]);
    }

    /** POST /push/teste — manda um aviso de teste para os aparelhos da própria pessoa. */
    public function teste(): void
    {
        $user = Auth::requireRole('responsavel');
        csrf_check();
        $this->json(['ok' => true, 'enviados' => Push::teste((int) $user['id'])]);
    }
}
