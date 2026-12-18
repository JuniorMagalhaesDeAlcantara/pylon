<?php
declare(strict_types=1);

interface GatewayPagamento
{
    /** @return array{id:string, url:string} Cria (ou reaproveita) a cobrança no provedor. */
    public function emitir(array $cobranca): array;
    public function cancelar(string $gatewayId): void;
}
