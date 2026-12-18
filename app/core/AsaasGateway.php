<?php
declare(strict_types=1);

class AsaasGateway implements GatewayPagamento
{
    public function emitir(array $c): array
    {
        $ref = 'cobranca-' . $c['id'];
        foreach ($this->api('GET', '/payments?externalReference=' . $ref)['data'] ?? [] as $p) {
            if (empty($p['deleted'])) {
                return ['id' => $p['id'], 'url' => $p['invoiceUrl']];
            }
        }
        // Vencida: emite já corrigida para hoje, sem encargos novos (para não cobrar a multa duas vezes)
        $vencida = $c['vencimento'] < date('Y-m-d');
        $cfg = FinConfig::ler();
        $encargos = $vencida ? [] : array_filter([
            'fine' => (float) $cfg['multa'] > 0 ? ['value' => (float) $cfg['multa'], 'type' => 'PERCENTAGE'] : null,
            'interest' => (float) $cfg['juros_mes'] > 0 ? ['value' => (float) $cfg['juros_mes']] : null,
        ]);
        $p = $this->api('POST', '/payments', $encargos + [
            'customer' => $this->cliente($c), 'billingType' => 'UNDEFINED', 'value' => FinConfig::corrigido((float) $c['valor'], $c['vencimento']),
            'dueDate' => max($c['vencimento'], date('Y-m-d')),   // o Asaas não aceita vencimento passado
            'description' => $c['descricao'] ?: 'Mensalidade ' . $c['competencia'], 'externalReference' => $ref,
        ]);
        return ['id' => $p['id'], 'url' => $p['invoiceUrl']];
    }

    public function cancelar(string $gatewayId): void
    {
        $this->api('DELETE', '/payments/' . rawurlencode($gatewayId));
    }

    private function cliente(array $c): string
    {
        $cpf = preg_replace('/\D/', '', (string) $c['documento']);
        if (strlen($cpf) !== 11) {
            throw new RuntimeException('Cadastre o CPF do responsável no campo documento.');
        }
        $ref = 'pessoa-' . $c['pessoa_id'];
        $achado = $this->api('GET', '/customers?externalReference=' . $ref)['data'][0]['id'] ?? null;
        return $achado ?? $this->api('POST', '/customers', [
            'name' => $c['responsavel'], 'cpfCnpj' => $cpf, 'externalReference' => $ref, 'notificationDisabled' => true,
        ])['id'];
    }

    private function api(string $metodo, string $caminho, ?array $corpo = null): array
    {
        $base = env('ASAAS_AMBIENTE', 'sandbox') === 'producao' ? 'https://api.asaas.com/v3' : 'https://api-sandbox.asaas.com/v3';
        $ch = curl_init($base . $caminho);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $metodo, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => ['access_token: ' . env('ASAAS_API_KEY', ''), 'Content-Type: application/json', 'User-Agent: Pylon'],
        ]);
        if ($corpo !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($corpo));
        }
        $resp = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $json = json_decode((string) $resp, true);
        if ($resp === false || $status >= 300 || !is_array($json)) {
            throw new RuntimeException($json['errors'][0]['description'] ?? "Falha na comunicação com o Asaas (HTTP $status).");
        }
        return $json;
    }
}
