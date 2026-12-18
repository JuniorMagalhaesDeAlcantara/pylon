<?php
declare(strict_types=1);

class FinConfig
{
    public static function ler(): array
    {
        return Database::pdo()->query('SELECT multa, juros_mes FROM fin_config WHERE id = 1')->fetch() ?: ['multa' => 0, 'juros_mes' => 0];
    }

    public static function salvar(string $multa, string $juros): void
    {
        Database::pdo()->prepare('REPLACE INTO fin_config (id, multa, juros_mes) VALUES (1, ?, ?)')->execute([$multa, $juros]);
    }

    /** Valor de hoje (ou de $data): multa única + juros proporcionais (mês de 30 dias). */
    public static function corrigido(float $valor, string $vencimento, ?string $data = null): float
    {
        $dias = (int) floor((strtotime($data ?? date('Y-m-d')) - strtotime($vencimento)) / 86400 + 0.5);
        if ($dias <= 0) {
            return $valor;
        }
        $c = self::ler();
        return round($valor + round($valor * $c['multa'] / 100, 2) + round($valor * $c['juros_mes'] / 100 * $dias / 30, 2), 2);
    }
}
