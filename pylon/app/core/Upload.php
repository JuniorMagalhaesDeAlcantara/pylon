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

    public static function apagar(?string $nome, string $sub): void
    {
        // basename() impede "../" vindo de dado corrompido
        if ($nome) {
            @unlink(self::dir($sub) . '/' . basename($nome));
        }
    }
}
