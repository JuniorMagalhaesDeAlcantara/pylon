<?php
declare(strict_types=1);

/**
 * Gráficos em SVG puro, gerados no servidor: sem biblioteca, sem CDN, funcionam offline e saem
 * nítidos na impressão. Cores fixas (hex) para valerem tanto na tela quanto na folha impressa.
 * Obs.: sprintf com %F (e não %f) para o separador decimal ser sempre ponto, não vírgula.
 */
final class Grafico
{
    public const AZUL = '#2B6FDE';
    public const VERDE = '#12A67E';
    public const CORAL = '#F0584A';
    public const AMARELO = '#FFC83D';
    public const LARANJA = '#FB923C';
    public const ROXO = '#7C6CF0';
    public const CINZA = '#94A3B8';
    public const TINTA = '#1E2A44';
    public const MUDO = '#64748B';
    public const LINHA = '#E4ECF7';

    /** Cartão com título em volta do gráfico. Sem conteúdo, não desenha nada. */
    public static function bloco(string $titulo, string $corpo): string
    {
        return $corpo === '' ? '' : '<section class="graf"><h4>' . e($titulo) . '</h4>' . $corpo . '</section>';
    }

    /**
     * Colunas verticais.
     * @param array<int, array{rotulo: string, valor: int|float|null, cor?: string, titulo?: string}> $itens
     * @param array{max?: int|float, sufixo?: string, cor?: string, linha?: int|float, linhaRotulo?: string, aria?: string} $o
     */
    public static function colunas(array $itens, array $o = []): string
    {
        $itens = array_values($itens);
        $n = count($itens);
        if ($n === 0) {
            return '';
        }
        $W = 360;
        $H = 190;
        $esq = 30;
        $dir = 6;
        $topo = 16;
        $base = 26;
        $pw = $W - $esq - $dir;
        $ph = $H - $topo - $base;
        $sufixo = (string) ($o['sufixo'] ?? '');
        $corPadrao = (string) ($o['cor'] ?? self::AZUL);

        $valores = array_filter(array_column($itens, 'valor'), static fn ($v) => $v !== null);
        $max = (float) ($o['max'] ?? self::maxBonito($valores ? (float) max($valores) : 1.0));
        if ($max <= 0) {
            $max = 1.0;
        }

        $svg = '';
        foreach ([0.0, 0.5, 1.0] as $f) {
            $y = $topo + $ph - $ph * $f;
            $svg .= sprintf('<line x1="%d" x2="%d" y1="%.1F" y2="%.1F" stroke="%s" stroke-width="1"/>', $esq, $W - $dir, $y, $y, self::LINHA);
            $svg .= sprintf(
                '<text x="%d" y="%.1F" text-anchor="end" font-size="10" fill="%s">%s</text>',
                $esq - 4, $y + 3.5, self::MUDO, e(self::num($max * $f) . $sufixo)
            );
        }

        $slot = $pw / $n;
        $bw = min(30.0, $slot * 0.72);
        $passo = max(1, (int) ceil($n * 34 / $pw));   // rótulos do eixo X sem amontoar
        foreach ($itens as $i => $it) {
            $x = $esq + $slot * $i + ($slot - $bw) / 2;
            $v = $it['valor'] ?? null;
            if ($v !== null) {
                $h = max(0.0, min(1.0, $v / $max)) * $ph;
                if ($v > 0 && $h < 2) {
                    $h = 2.0;
                }
                $y = $topo + $ph - $h;
                $titulo = $it['titulo'] ?? ($it['rotulo'] . ': ' . self::num((float) $v) . $sufixo);
                $svg .= sprintf(
                    '<rect x="%.1F" y="%.1F" width="%.1F" height="%.1F" rx="3" fill="%s"><title>%s</title></rect>',
                    $x, $y, $bw, $h, $it['cor'] ?? $corPadrao, e($titulo)
                );
                if ($n <= 12 && $v > 0) {
                    $svg .= sprintf(
                        '<text x="%.1F" y="%.1F" text-anchor="middle" font-size="10" font-weight="700" fill="%s">%s</text>',
                        $x + $bw / 2, $y - 3, self::TINTA, e(self::num((float) $v) . $sufixo)
                    );
                }
            }
            if ($i % $passo === 0) {
                $svg .= sprintf(
                    '<text x="%.1F" y="%d" text-anchor="middle" font-size="10" fill="%s">%s</text>',
                    $x + $bw / 2, $H - 8, self::MUDO, e($it['rotulo'])
                );
            }
        }

        if (isset($o['linha'])) {
            $y = $topo + $ph - ((float) $o['linha'] / $max) * $ph;
            $svg .= sprintf(
                '<line x1="%d" x2="%d" y1="%.1F" y2="%.1F" stroke="%s" stroke-width="1.5" stroke-dasharray="4 3"/>',
                $esq, $W - $dir, $y, $y, self::CORAL
            );
            if (!empty($o['linhaRotulo'])) {
                $svg .= sprintf(
                    '<text x="%d" y="%.1F" text-anchor="end" font-size="9" font-weight="700" fill="%s">%s</text>',
                    $W - $dir, $y - 3, self::CORAL, e((string) $o['linhaRotulo'])
                );
            }
        }
        return self::svg($W, $H, $svg, (string) ($o['aria'] ?? 'Gráfico de colunas'));
    }

    /**
     * Rosca com legenda ao lado (a legenda é HTML, para quebrar linha em tela pequena).
     * @param array<int, array{rotulo: string, valor: int|float, cor: string}> $fatias
     */
    public static function rosca(array $fatias, string $centro = '', string $sub = ''): string
    {
        $fatias = array_values(array_filter($fatias, static fn ($f) => $f['valor'] > 0));
        $total = (float) array_sum(array_column($fatias, 'valor'));
        if ($total <= 0) {
            return '';
        }
        $r = 46;
        $c = 2 * M_PI * $r;
        $acum = 0.0;

        $svg = '<svg viewBox="0 0 120 120" width="120" height="120" role="img" aria-label="Gráfico de rosca" xmlns="http://www.w3.org/2000/svg" style="flex:none">';
        $svg .= '<circle cx="60" cy="60" r="' . $r . '" fill="none" stroke="' . self::LINHA . '" stroke-width="18"/>';
        foreach ($fatias as $f) {
            $len = $f['valor'] / $total * $c;
            $svg .= sprintf(
                '<circle cx="60" cy="60" r="%d" fill="none" stroke="%s" stroke-width="18" stroke-dasharray="%.2F %.2F" stroke-dashoffset="%.2F" transform="rotate(-90 60 60)"><title>%s</title></circle>',
                $r, $f['cor'], $len, $c - $len, -$acum, e($f['rotulo'] . ': ' . self::num((float) $f['valor']))
            );
            $acum += $len;
        }
        if ($centro !== '') {
            $svg .= sprintf('<text x="60" y="%d" text-anchor="middle" font-size="22" font-weight="800" fill="%s">%s</text>', $sub !== '' ? 60 : 67, self::TINTA, e($centro));
        }
        if ($sub !== '') {
            $svg .= sprintf('<text x="60" y="75" text-anchor="middle" font-size="9" fill="%s">%s</text>', self::MUDO, e($sub));
        }
        $svg .= '</svg>';

        $leg = '<ul class="legenda">';
        foreach ($fatias as $f) {
            $leg .= '<li><i style="background:' . e($f['cor']) . '"></i><span>' . e($f['rotulo']) . '</span><b>' . (int) $f['valor'] . '</b><em>'
                . (int) round($f['valor'] / $total * 100) . '%</em></li>';
        }
        return '<div class="rosca">' . $svg . $leg . '</ul></div>';
    }

    /**
     * Barras horizontais (ranking): rótulo e valor em cima, barra embaixo.
     * @param array<int, array{rotulo: string, valor: int|float, texto?: string, cor?: string}> $itens
     */
    public static function barrasH(array $itens, float $max = 0.0): string
    {
        $itens = array_values($itens);
        if (!$itens) {
            return '';
        }
        if ($max <= 0) {
            $max = max(1.0, (float) max(array_column($itens, 'valor')));
        }
        $W = 360;
        $lh = 32;
        $H = count($itens) * $lh + 2;
        $svg = '';
        foreach ($itens as $i => $it) {
            $y = $i * $lh;
            $svg .= sprintf(
                '<text x="0" y="%d" font-size="12" font-weight="700" fill="%s">%s</text>',
                $y + 12, self::TINTA, e(mb_strimwidth($it['rotulo'], 0, 30, '…'))
            );
            $svg .= sprintf(
                '<text x="%d" y="%d" text-anchor="end" font-size="12" font-weight="800" fill="%s">%s</text>',
                $W, $y + 12, self::TINTA, e($it['texto'] ?? self::num((float) $it['valor']))
            );
            $svg .= sprintf('<rect x="0" y="%d" width="%d" height="8" rx="4" fill="%s"/>', $y + 18, $W, self::LINHA);
            $w = max(0.0, min(1.0, $it['valor'] / $max)) * $W;
            if ($w > 0) {
                $svg .= sprintf('<rect x="0" y="%d" width="%.1F" height="8" rx="4" fill="%s"/>', $y + 18, max($w, 8.0), $it['cor'] ?? self::AZUL);
            }
        }
        return self::svg($W, $H, $svg, 'Gráfico de barras');
    }

    private static function svg(int $w, int $h, string $conteudo, string $aria): string
    {
        return '<svg class="graf-svg" viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-label="' . e($aria)
            . '" xmlns="http://www.w3.org/2000/svg" style="width:100%;height:auto;display:block;font-family:Arial,Helvetica,sans-serif">'
            . $conteudo . '</svg>';
    }

    /** Teto "redondo" do eixo (par, para o meio da escala cair num número inteiro). */
    private static function maxBonito(float $v): float
    {
        $m = (int) ceil($v);
        if ($m <= 2) {
            return 2.0;
        }
        if ($m <= 4) {
            return 4.0;
        }
        $passo = $m <= 10 ? 2 : ($m <= 50 ? 10 : ($m <= 200 ? 50 : 100));
        return (float) ((int) ceil($m / $passo) * $passo);
    }

    /** 50 -> "50"; 2.5 -> "2,5" */
    private static function num(float $v): string
    {
        $t = rtrim(rtrim(number_format($v, 1, ',', ''), '0'), ',');
        return $t === '' ? '0' : $t;
    }
}
