<?php
declare(strict_types=1);

/** Chamado pelo Asaas (sem sessão nem CSRF): a proteção é o token no cabeçalho. */
class WebhookController extends Controller
{
    public function asaas(): void
    {
        $token = (string) env('ASAAS_WEBHOOK_TOKEN', '');
        $recebido = (string) ($_SERVER['HTTP_ASAAS_ACCESS_TOKEN'] ?? '');
        if ($recebido === '' && function_exists('getallheaders')) {
            foreach (getallheaders() as $nome => $valor) {
                if (strtolower($nome) === 'asaas-access-token') {
                    $recebido = (string) $valor;
                }
            }
        }
        if ($token === '' || !hash_equals($token, trim($recebido))) {
            // Diagnóstico sem expor o segredo: só tamanhos
            error_log(sprintf('Webhook Asaas 401: token no .env=%d caracteres, token recebido=%d caracteres', strlen($token), strlen($recebido)));
            $this->json(['erro' => 'não autorizado'], 401);
        }
        $body = json_decode((string) file_get_contents('php://input'), true);
        $p = $body['payment'] ?? [];
        $cob = FinCobranca::porGateway((string) ($p['id'] ?? ''));
        if ($cob) {
            $evento = $body['event'] ?? '';
            if ($evento === 'PAYMENT_RECEIVED' || $evento === 'PAYMENT_CONFIRMED') {
                $forma = ['PIX' => 'pix', 'BOLETO' => 'boleto'][$p['billingType'] ?? ''] ?? 'cartao';
                // repetido não duplica: só baixa o que está em aberto
                if (!FinCobranca::baixar((int) $cob['id'], (string) $p['value'], $p['paymentDate'] ?? date('Y-m-d'), $forma, null)) {
                    error_log("Asaas $evento: cobrança {$cob['id']} já não estava em aberto");
                }
            } elseif ($evento === 'PAYMENT_REFUNDED') {
                FinCobranca::estornar((int) $cob['id'], null);
            }
        }
        $this->json(['ok' => true]);
    }
}
