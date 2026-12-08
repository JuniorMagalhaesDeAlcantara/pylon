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

    /**
     * Valida pelo conteúdo do arquivo (não pelo nome) e grava com nome aleatório.
     * @return array{0: ?array, 1: ?string} [['arquivo' => ..., 'nome' => original] | null, erro | null]
     *         Sem arquivo enviado devolve [null, null].
     */
    public static function receita(?array $file): array
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return [null, null];
        }
        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
            || $file['size'] > self::RECEITA_MAX_MB * 1024 * 1024) {
            return [null, 'A receita deve ter no máximo ' . self::RECEITA_MAX_MB . ' MB.'];
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return [null, 'Não foi possível enviar a receita (erro ' . (int) $file['error'] . ').'];
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) ?: '';
        $ext = self::RECEITA_MIMES[$mime] ?? null;
        $valido = match ($ext) {
            'pdf'   => file_get_contents($file['tmp_name'], false, null, 0, 5) === '%PDF-',
            null    => false,
            default => (bool) @getimagesize($file['tmp_name']),
        };
        if (!$valido) {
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
        return [['arquivo' => $arquivo, 'nome' => $original], null];
    }

    public static function apagarReceita(?string $arquivo): void
    {
        if ($arquivo) {
            @unlink(self::dirReceitas() . '/' . basename($arquivo));
        }
    }

    public static function apagar(?string $nome, string $sub): void
    {
        // basename() impede "../" vindo de dado corrompido
        if ($nome) {
            @unlink(self::dir($sub) . '/' . basename($nome));
        }
    }
}
