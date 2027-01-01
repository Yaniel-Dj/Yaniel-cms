<?php
declare(strict_types=1);

namespace Yaniel\Services;

use RuntimeException;

final class ProfileImageService
{
    private function directory(): string
    {
        $root = defined('YANIEL_ROOT') ? YANIEL_ROOT : dirname(__DIR__, 2);
        return rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'perfiles';
    }

    /**
     * Detect animated WebP files using the RIFF chunks and VP8X animation flag.
     * Static WebP files continue through the existing JPEG optimization path.
     */
    private function isAnimatedWebp(string $path): bool
    {
        $data = @file_get_contents($path);
        if (!is_string($data) || strlen($data) < 30
            || substr($data, 0, 4) !== 'RIFF'
            || substr($data, 8, 4) !== 'WEBP') {
            return false;
        }

        $riffHeader = unpack('Vsize', substr($data, 4, 4));
        $riffSize = (int)($riffHeader['size'] ?? 0);
        $riffEnd = $riffSize + 8;
        if ($riffSize < 4 || $riffEnd > strlen($data)) {
            return false;
        }

        $offset = 12;
        $animationFlag = false;
        $hasAnimationControl = false;
        $frameCount = 0;

        while ($offset + 8 <= $riffEnd) {
            $chunkType = substr($data, $offset, 4);
            $header = unpack('Vsize', substr($data, $offset + 4, 4));
            $chunkSize = (int)($header['size'] ?? -1);
            $payloadOffset = $offset + 8;
            $payloadEnd = $payloadOffset + $chunkSize;

            if ($chunkSize < 0 || $payloadEnd > $riffEnd) {
                return false;
            }

            if ($chunkType === 'VP8X') {
                if ($chunkSize !== 10) {
                    return false;
                }
                // VP8X Animation feature flag: bit 1 (mask 0x02).
                $animationFlag = (ord($data[$payloadOffset]) & 0x02) !== 0;
            } elseif ($chunkType === 'ANIM') {
                if ($chunkSize !== 6) {
                    return false;
                }
                $hasAnimationControl = true;
            } elseif ($chunkType === 'ANMF') {
                if ($chunkSize < 16) {
                    return false;
                }
                $frameCount++;
            }

            $offset = $payloadEnd + ($chunkSize & 1);
        }

        return $offset === $riffEnd
            && $animationFlag
            && $hasAnimationControl
            && $frameCount > 0;
    }

    public function save(array $file): string
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException($error === UPLOAD_ERR_NO_FILE ? 'Selecciona una imagen.' : 'No se pudo recibir la imagen. Comprueba el límite de subida del servidor.');
        }

        $temporary = (string) ($file['tmp_name'] ?? '');
        $size = (int) ($file['size'] ?? 0);
        if ($size < 1 || $size > 5 * 1024 * 1024 || $temporary === '' || !is_uploaded_file($temporary)) {
            throw new RuntimeException('La foto debe pesar como máximo 5 MB.');
        }
        if (!extension_loaded('fileinfo') || !function_exists('getimagesize')) {
            throw new RuntimeException('El servidor necesita las extensiones Fileinfo y GD para validar las fotos.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($temporary);
        $types = [
            'image/jpeg' => IMAGETYPE_JPEG,
            'image/png' => IMAGETYPE_PNG,
            'image/gif' => IMAGETYPE_GIF,
            'image/webp' => IMAGETYPE_WEBP,
        ];
        if (!isset($types[$mime])) {
            throw new RuntimeException('Formato no permitido. Usa JPG, PNG, WEBP o GIF.');
        }

        $info = @getimagesize($temporary);
        if (!$info || (int) $info[2] !== $types[$mime]) {
            throw new RuntimeException('El archivo no contiene una imagen válida.');
        }

        [$width, $height] = $info;
        // Las imágenes animadas se muestran a 128x128 en el perfil, pero no se
        // reescalan con GD porque eso eliminaría los fotogramas. Aceptamos desde
        // 64x64 y conservamos el archivo original; las imágenes estáticas siguen
        // usando el mínimo de 128x128 de BlizzCMS.
        $isAnimatedImage = $mime === 'image/gif'
            || ($mime === 'image/webp' && $this->isAnimatedWebp($temporary));
        if (($width < 128 || $height < 128) && (!$isAnimatedImage || $width < 64 || $height < 64)) {
            throw new RuntimeException($isAnimatedImage
                ? 'La imagen animada debe tener al menos 64 x 64 píxeles.'
                : 'La imagen debe tener al menos 128 x 128 píxeles, como el formato de perfil de BlizzCMS.');
        }
        if ($width > 8192 || $height > 8192 || $width * $height > 24000000) {
            throw new RuntimeException('La imagen tiene dimensiones demasiado grandes.');
        }

        $directory = $this->directory();
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('No se pudo crear uploads/perfiles. Revisa los permisos.');
        }
        if (!is_writable($directory)) {
            throw new RuntimeException('La carpeta uploads/perfiles no tiene permisos de escritura.');
        }

        // Keep animated formats byte-for-byte; GD would retain only one frame.
        if ($isAnimatedImage) {
            $extension = $mime === 'image/gif' ? 'gif' : 'webp';
            $filename = 'avatar_' . bin2hex(random_bytes(16)) . '.' . $extension;
            if (!move_uploaded_file($temporary, $directory . DIRECTORY_SEPARATOR . $filename)) {
                throw new RuntimeException('No se pudo guardar la foto animada.');
            }
            return $filename;
        }

        if (!function_exists('imagecreatetruecolor')) {
            throw new RuntimeException('El servidor necesita GD para procesar fotos JPG, PNG y WEBP.');
        }

        $source = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($temporary),
            IMAGETYPE_PNG => @imagecreatefrompng($temporary),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($temporary) : false,
            default => false,
        };
        if (!$source) {
            throw new RuntimeException('No se pudo procesar la imagen. Comprueba que GD admita el formato.');
        }

        $canvas = imagecreatetruecolor(128, 128);
        $background = imagecolorallocate($canvas, 12, 20, 32);
        imagefill($canvas, 0, 0, $background);
        $crop = min($width, $height);
        $sourceX = (int) (($width - $crop) / 2);
        $sourceY = (int) (($height - $crop) / 2);
        imagecopyresampled($canvas, $source, 0, 0, $sourceX, $sourceY, 128, 128, $crop, $crop);
        imagedestroy($source);

        $filename = 'avatar_' . bin2hex(random_bytes(16)) . '.jpg';
        $destination = $directory . DIRECTORY_SEPARATOR . $filename;
        $saved = imagejpeg($canvas, $destination, 88);
        imagedestroy($canvas);
        if (!$saved) {
            @unlink($destination);
            throw new RuntimeException('No se pudo guardar la foto de perfil.');
        }
        return $filename;
    }

    public function delete(?string $filename): void
    {
        if (!$filename || basename($filename) !== $filename || !preg_match('/^avatar_[a-f0-9]{32}\.(?:jpg|gif|webp)$/', $filename)) {
            return;
        }
        $path = $this->directory() . DIRECTORY_SEPARATOR . $filename;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
