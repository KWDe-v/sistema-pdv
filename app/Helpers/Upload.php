<?php

declare(strict_types=1);

namespace App\Helpers;

use App\Core\Config;
use App\Core\Path;

/**
 * Upload seguro de imagens.
 */
final class Upload
{
    /**
     * @param array{name?:string,type?:string,tmp_name?:string,error?:int,size?:int} $file
     * @return array{ok:bool,file?:string,error?:string}
     */
    public static function image(array $file, string $subdir): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['ok' => false, 'error' => 'Nenhum arquivo enviado.'];
        }
        if (($file['error'] ?? 1) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Falha no upload do arquivo.'];
        }

        $maxBytes = (int) Config::get('app.upload_max_bytes', 3145728);
        if (($file['size'] ?? 0) > $maxBytes) {
            return ['ok' => false, 'error' => 'Arquivo excede o tamanho máximo permitido.'];
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        if (!is_uploaded_file($tmp)) {
            return ['ok' => false, 'error' => 'Upload inválido.'];
        }

        // Valida MIME real via fileinfo (não confia na extensão do cliente).
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmp);
        $allowedMimes = (array) Config::get('app.upload_image_mimes', []);
        if (!in_array($mime, $allowedMimes, true)) {
            return ['ok' => false, 'error' => 'Tipo de imagem não permitido.'];
        }

        // Valida que é realmente uma imagem.
        $info = @getimagesize($tmp);
        if ($info === false) {
            return ['ok' => false, 'error' => 'Arquivo de imagem inválido.'];
        }

        $ext = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            default      => '',
        };
        if ($ext === '') {
            return ['ok' => false, 'error' => 'Formato não suportado.'];
        }

        // Nome aleatório — nunca usa o nome original.
        $name = bin2hex(random_bytes(16)) . '.' . $ext;
        $destDir = Path::uploads($subdir);
        if (!is_dir($destDir)) {
            @mkdir($destDir, 0755, true);
        }
        $dest = $destDir . DIRECTORY_SEPARATOR . $name;

        if (!move_uploaded_file($tmp, $dest)) {
            return ['ok' => false, 'error' => 'Não foi possível salvar o arquivo.'];
        }

        return ['ok' => true, 'file' => $subdir . '/' . $name];
    }

    public static function remove(?string $relative): void
    {
        if ($relative === null || $relative === '') {
            return;
        }
        // Evita directory traversal.
        $relative = str_replace(['..', '\\'], '', $relative);
        $path = Path::uploads($relative);
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
