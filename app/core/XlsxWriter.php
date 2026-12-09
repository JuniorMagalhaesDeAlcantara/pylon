<?php
declare(strict_types=1);

/**
 * Gera um .xlsx de várias abas sem biblioteca (só a extensão zip do PHP).
 * A primeira linha de cada aba é o cabeçalho (negrito, fundo azul claro, congelada).
 * Textos vão como "inline string": o Excel nunca os interpreta como fórmula.
 */
final class XlsxWriter
{
    private const NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    private const NS_R = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    public static function disponivel(): bool
    {
        return class_exists('ZipArchive');
    }

    /**
     * Monta o arquivo e envia para download.
     * @param array<string, array<int, array<int, string|int|float|null>>> $abas nome da aba => linhas
     */
    public static function enviar(array $abas, string $arquivo): void
    {
        $tmp = tempnam(sys_get_temp_dir(), 'pylon_xlsx_');
        if ($tmp === false) {
            throw new RuntimeException('Não foi possível criar o arquivo temporário.');
        }
        $zip = new ZipArchive();
        if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tmp);
            throw new RuntimeException('Não foi possível gerar a planilha.');
        }

        $nomes = self::nomesDasAbas(array_keys($abas));
        $linhasPorAba = array_values($abas);
        $n = count($nomes);
        $cab = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";

        $tipos = '';
        $planilhas = '';
        $rels = '';
        for ($i = 1; $i <= $n; $i++) {
            $tipos .= '<Override PartName="/xl/worksheets/sheet' . $i . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $planilhas .= '<sheet name="' . self::x($nomes[$i - 1]) . '" sheetId="' . $i . '" r:id="rId' . $i . '"/>';
            $rels .= '<Relationship Id="rId' . $i . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $i . '.xml"/>';
            $zip->addFromString('xl/worksheets/sheet' . $i . '.xml', self::aba($linhasPorAba[$i - 1]));
        }
        $rels .= '<Relationship Id="rId' . ($n + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        $zip->addFromString('[Content_Types].xml', $cab
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . $tipos . '</Types>');
        $zip->addFromString('_rels/.rels', $cab
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');
        $zip->addFromString('xl/workbook.xml', $cab
            . '<workbook xmlns="' . self::NS . '" xmlns:r="' . self::NS_R . '"><sheets>' . $planilhas . '</sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', $cab
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $rels . '</Relationships>');
        $zip->addFromString('xl/styles.xml', $cab . self::estilos());
        $zip->close();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $arquivo) . '"');
        header('Content-Length: ' . filesize($tmp));
        header('Cache-Control: no-store');
        readfile($tmp);
        @unlink($tmp);
        exit;
    }

    /** @param array<int, array<int, string|int|float|null>> $linhas */
    private static function aba(array $linhas): string
    {
        $larg = [];
        $dados = '';
        foreach ($linhas as $r => $linha) {
            $dados .= '<row r="' . ($r + 1) . '">';
            foreach (array_values($linha) as $c => $v) {
                if ($v === null || $v === '') {
                    continue;
                }
                $ref = self::col($c) . ($r + 1);
                if (is_int($v) || is_float($v)) {
                    // Decimais (temperatura) com 1 casa; o resto é número comum.
                    $dados .= '<c r="' . $ref . '"' . (is_float($v) ? ' s="2"' : '') . '><v>' . self::numero($v) . '</v></c>';
                    $tam = strlen((string) $v);
                } else {
                    $txt = (string) $v;
                    $dados .= '<c r="' . $ref . '"' . ($r === 0 ? ' s="1"' : '') . ' t="inlineStr"><is><t xml:space="preserve">' . self::x($txt) . '</t></is></c>';
                    $tam = mb_strlen($txt);
                }
                $larg[$c] = max($larg[$c] ?? 0, $tam);
            }
            $dados .= '</row>';
        }

        $cols = '';
        ksort($larg);
        foreach ($larg as $c => $tam) {
            $w = min(60, max(9, $tam + 2));
            $cols .= '<col min="' . ($c + 1) . '" max="' . ($c + 1) . '" width="' . $w . '" customWidth="1"/>';
        }
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<worksheet xmlns="' . self::NS . '">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="15"/>'
            . ($cols !== '' ? '<cols>' . $cols . '</cols>' : '')
            . '<sheetData>' . $dados . '</sheetData></worksheet>';
    }

    private static function estilos(): string
    {
        return '<styleSheet xmlns="' . self::NS . '">'
            . '<numFmts count="1"><numFmt numFmtId="164" formatCode="0.0"/></numFmts>'
            . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFE6F0FF"/><bgColor indexed="64"/></patternFill></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="3">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }

    /** Nomes de aba válidos no Excel: até 31 caracteres, sem []:*?/\ e sem repetir. */
    private static function nomesDasAbas(array $nomes): array
    {
        $usados = [];
        $r = [];
        foreach ($nomes as $i => $nome) {
            $limpo = trim(mb_substr(preg_replace('/[\[\]:*?\/\\\\]/u', ' ', (string) $nome) ?? '', 0, 31));
            $limpo = $limpo === '' ? 'Aba ' . ($i + 1) : $limpo;
            $base = $limpo;
            for ($k = 2; isset($usados[mb_strtolower($limpo)]); $k++) {
                $limpo = mb_substr($base, 0, 28) . ' ' . $k;
            }
            $usados[mb_strtolower($limpo)] = true;
            $r[] = $limpo;
        }
        return $r;
    }

    /** 0 -> A, 25 -> Z, 26 -> AA */
    private static function col(int $i): string
    {
        $s = '';
        for ($n = $i + 1; $n > 0; $n = intdiv($n - 1, 26)) {
            $s = chr(65 + ($n - 1) % 26) . $s;
        }
        return $s;
    }

    private static function numero(int|float $v): string
    {
        return is_int($v) ? (string) $v : rtrim(rtrim(sprintf('%.6F', $v), '0'), '.');
    }

    /** Escapa para XML e remove caracteres de controle que o XML 1.0 não aceita. */
    private static function x(string $s): string
    {
        $s = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $s) ?? '';
        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
