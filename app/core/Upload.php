<?php
declare(strict_types=1);

/** Upload de imagem: valida pelo CONTEÚDO (não pelo nome), grava com nome aleatório. */
class Upload
{
    private const TIPOS = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    private const MAX_BYTES = 3 * 1024 * 1024;

    public static function dir(string $sub): string
    {
        return BASE_PATH . '/public/uploads/' . $sub;
    }

    /**
     * @return array{0: ?string, 1: ?string} [nome do arquivo salvo | null, erro | null]
     *         Sem arquivo enviado devolve [null, null].
     */
    public static function imagem(?array $file, string $sub): array
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return [null, null];
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return [null, 'Não foi possível enviar a foto (erro ' . (int) $file['error'] . ').'];
        }
        if ($file['size'] > self::MAX_BYTES) {
            return [null, 'A foto deve ter no máximo 3 MB.'];
        }
        $info = @getimagesize($file['tmp_name']);
        if (!$info || !isset(self::TIPOS[$info[2]])) {
            return [null, 'A foto precisa ser JPG, PNG ou WebP.'];
        }
        $dir = self::dir($sub);
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
            return [null, 'Pasta de uploads indisponível.'];
        }
        $nome = bin2hex(random_bytes(16)) . '.' . self::TIPOS[$info[2]];
        if (!move_uploaded_file($file['tmp_name'], "$dir/$nome")) {
            return [null, 'Falha ao gravar a foto.'];
        }
        return [$nome, null];
    }

    // ---------- receita médica (imagem ou PDF), guardada FORA de public/ ----------

    public const RECEITA_MAX_MB = 8;
    private const RECEITA_MIMES = [
        'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf',
    ];

    public static function dirReceitas(): string
    {
        return BASE_PATH . '/storage/receitas';
    }

<<<<<<< HEAD
    /** @return array{0: ?array, 1: ?string} [['arquivo' => ..., 'nome' => original] | null, erro | null] */
    public static function receita(?array $file): array
    {
        return self::documento($file, self::dirReceitas(), 'a receita', true);
    }

    /**
     * Valida pelo conteúdo do arquivo (não pelo nome) e grava com nome aleatório.
     * @return array{0: ?array, 1: ?string} Sem arquivo enviado devolve [null, null].
     */
    private static function documento(?array $file, string $dir, string $oque, bool $aceitaPdf): array
=======
    /**
     * Valida pelo conteúdo do arquivo (não pelo nome) e grava com nome aleatório.
     * @return array{0: ?array, 1: ?string} [['arquivo' => ..., 'nome' => original] | null, erro | null]
     *         Sem arquivo enviado devolve [null, null].
     */
    public static function receita(?array $file): array
>>>>>>> d028e9cda7d8aad2384726761bc37767e3920793
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return [null, null];
        }
        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
            || $file['size'] > self::RECEITA_MAX_MB * 1024 * 1024) {
<<<<<<< HEAD
            return [null, 'Tamanho máximo para ' . $oque . ': ' . self::RECEITA_MAX_MB . ' MB.'];
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return [null, 'Não foi possível enviar ' . $oque . ' (erro ' . (int) $file['error'] . ').'];
=======
            return [null, 'A receita deve ter no máximo ' . self::RECEITA_MAX_MB . ' MB.'];
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return [null, 'Não foi possível enviar a receita (erro ' . (int) $file['error'] . ').'];
>>>>>>> d028e9cda7d8aad2384726761bc37767e3920793
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) ?: '';
        $ext = self::RECEITA_MIMES[$mime] ?? null;
        $valido = match ($ext) {
<<<<<<< HEAD
            'pdf'   => $aceitaPdf && file_get_contents($file['tmp_name'], false, null, 0, 5) === '%PDF-',
=======
            'pdf'   => file_get_contents($file['tmp_name'], false, null, 0, 5) === '%PDF-',
>>>>>>> d028e9cda7d8aad2384726761bc37767e3920793
            null    => false,
            default => (bool) @getimagesize($file['tmp_name']),
        };
        if (!$valido) {
<<<<<<< HEAD
            return [null, 'Formato não aceito para ' . $oque . ': use JPG, PNG, WebP' . ($aceitaPdf ? ' ou PDF.' : '.')];
        }

        if (!is_dir($dir) && !mkdir($dir, 0750, true)) {
            return [null, 'Pasta de arquivos indisponível.'];
        }
        $arquivo = bin2hex(random_bytes(16)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], "$dir/$arquivo")) {
            return [null, 'Falha ao gravar ' . $oque . '.'];
        }
        $original = mb_substr(preg_replace('/[^\p{L}\p{N} ._()-]/u', '', basename((string) $file['name'])) ?: "arquivo.$ext", 0, 150);
=======
            return [null, 'A receita precisa ser uma foto (JPG, PNG, WebP) ou um PDF.'];
        }

        $dir = self::dirReceitas();
        if (!is_dir($dir) && !mkdir($dir, 0750, true)) {
            return [null, 'Pasta de receitas indisponível.'];
        }
        $arquivo = bin2hex(random_bytes(16)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], "$dir/$arquivo")) {
            return [null, 'Falha ao gravar a receita.'];
        }
        $original = mb_substr(preg_replace('/[^\p{L}\p{N} ._()-]/u', '', basename((string) $file['name'])) ?: "receita.$ext", 0, 150);
>>>>>>> d028e9cda7d8aad2384726761bc37767e3920793
        return [['arquivo' => $arquivo, 'nome' => $original], null];
    }

    public static function apagarReceita(?string $arquivo): void
    {
        if ($arquivo) {
            @unlink(self::dirReceitas() . '/' . basename($arquivo));
        }
    }

<<<<<<< HEAD
    // ---------- ocorrências (fotos e assinatura), também FORA de public/ ----------

    public const OC_MAX_FOTOS = 3;
    private const ASSINATURA_MAX_BYTES = 300 * 1024;

    public static function dirOcorrencias(): string
    {
        return BASE_PATH . '/storage/ocorrencias';
    }

    /**
     * Até OC_MAX_FOTOS fotos, todas opcionais. Se uma falhar, nenhuma fica gravada.
     * @return array{0: string[], 1: ?string} [nomes salvos, erro | null]
     */
    public static function fotosOcorrencia(?array $files): array
    {
        $lista = [];
        foreach ((array) ($files['error'] ?? []) as $i => $erro) {
            if ($erro !== UPLOAD_ERR_NO_FILE) {
                $lista[] = ['error' => $erro, 'size' => $files['size'][$i], 'tmp_name' => $files['tmp_name'][$i], 'name' => $files['name'][$i]];
            }
        }
        if (count($lista) > self::OC_MAX_FOTOS) {
            return [[], 'Envie no máximo ' . self::OC_MAX_FOTOS . ' fotos.'];
        }
        $salvos = [];
        foreach ($lista as $file) {
            [$doc, $erro] = self::documento($file, self::dirOcorrencias(), 'a foto', false);
            if ($erro !== null) {
                array_map([self::class, 'apagarDeOcorrencia'], $salvos);
                return [[], $erro];
            }
            $salvos[] = $doc['arquivo'];
        }
        return [$salvos, null];
    }

    /** Assinatura desenhada na tela ("data:image/png;base64,..."). Vazio devolve [null, null]. */
    public static function assinatura(string $dataUrl): array
    {
        if ($dataUrl === '') {
            return [null, null];
        }
        $invalida = [null, 'Não foi possível ler a assinatura. Limpe e assine de novo.'];
        $prefixo = 'data:image/png;base64,';
        if (!str_starts_with($dataUrl, $prefixo) || strlen($dataUrl) > self::ASSINATURA_MAX_BYTES * 2) {
            return $invalida;
        }
        $bin = base64_decode(substr($dataUrl, strlen($prefixo)), true);
        $info = $bin !== false && strlen($bin) <= self::ASSINATURA_MAX_BYTES ? @getimagesizefromstring($bin) : false;
        if (!$info || $info[2] !== IMAGETYPE_PNG || $info[0] > 2000 || $info[1] > 1000) {
            return $invalida;
        }
        $dir = self::dirOcorrencias();
        $arquivo = bin2hex(random_bytes(16)) . '.png';
        if ((!is_dir($dir) && !mkdir($dir, 0750, true)) || file_put_contents("$dir/$arquivo", $bin) === false) {
            return [null, 'Falha ao gravar a assinatura.'];
        }
        return [$arquivo, null];
    }

    /** Só para desfazer um envio que não chegou ao banco: registro salvo nunca é apagado. */
    public static function apagarDeOcorrencia(?string $arquivo): void
    {
        if ($arquivo) {
            @unlink(self::dirOcorrencias() . '/' . basename($arquivo));
        }
    }

=======
>>>>>>> d028e9cda7d8aad2384726761bc37767e3920793
    public static function apagar(?string $nome, string $sub): void
    {
        // basename() impede "../" vindo de dado corrompido
        if ($nome) {
            @unlink(self::dir($sub) . '/' . basename($nome));
        }
    }
}
