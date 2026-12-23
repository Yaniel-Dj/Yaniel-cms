<?php
declare(strict_types=1);

namespace Yaniel\Services;

use RuntimeException;

/**
 * Stores local 16:9 news artwork as optimized JPEG files.
 * The JSON content store keeps only the generated filename.
 */
final class NewsImageUploadService
{
    private const WIDTH = 1200;
    private const HEIGHT = 675;
    private const MAX_BYTES = 5 * 1024 * 1024;
    private const MAX_PIXELS = 20000000;

    private function root(): string
    {
        return defined('YANIEL_ROOT') ? YANIEL_ROOT : dirname(__DIR__, 2);
    }

    private function directory(): string
    {
        return $this->root() . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'noticias';
    }

    public function save(array $file): ?string
    {
        $error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($error !== UPLOAD_ERR_OK) {
            $messages = [
                UPLOAD_ERR_INI_SIZE => 'La imagen supera el límite de subida configurado en PHP.',
                UPLOAD_ERR_FORM_SIZE => 'La imagen supera el límite permitido por el formulario.',
                UPLOAD_ERR_PARTIAL => 'La imagen se recibió incompleta. Vuelve a seleccionarla.',
                UPLOAD_ERR_NO_TMP_DIR => 'El servidor no tiene una carpeta temporal para las subidas.',
                UPLOAD_ERR_CANT_WRITE => 'El servidor no pudo escribir la imagen.',
                UPLOAD_ERR_EXTENSION => 'Una extensión de PHP bloqueó la subida de la imagen.',
            ];
            throw new RuntimeException($messages[$error] ?? 'No se pudo recibir la imagen de la noticia.');
        }

        $temporary = (string)($file['tmp_name'] ?? '');
        $size = (int)($file['size'] ?? 0);
        if ($size < 1 || $size > self::MAX_BYTES || $temporary === '' || !is_uploaded_file($temporary)) {
            throw new RuntimeException('La imagen debe pesar entre 1 byte y 5 MB.');
        }
        if (!extension_loaded('fileinfo') || !function_exists('getimagesize') || !function_exists('imagecreatetruecolor')) {
            throw new RuntimeException('Faltan Fileinfo o GD para validar y preparar imágenes.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($temporary);
        $types = [
            'image/jpeg' => IMAGETYPE_JPEG,
            'image/png' => IMAGETYPE_PNG,
            'image/webp' => IMAGETYPE_WEBP,
        ];
        $info = @getimagesize($temporary);
        if (!isset($types[$mime]) || $info === false || (int)$info[2] !== $types[$mime]) {
            throw new RuntimeException('Formato no permitido. Usa una imagen JPG, PNG o WEBP válida.');
        }

        $width = (int)$info[0];
        $height = (int)$info[1];
        if ($width < 1 || $height < 1 || $width > 8192 || $height > 8192 || ($width * $height) > self::MAX_PIXELS) {
            throw new RuntimeException('La imagen debe tener dimensiones de hasta 8192 × 8192 y un tamaño razonable.');
        }

        $source = match ((int)$info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($temporary),
            IMAGETYPE_PNG => @imagecreatefrompng($temporary),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($temporary) : false,
            default => false,
        };
        if (!$source) {
            throw new RuntimeException('No se pudo procesar la imagen. Comprueba que GD admita ese formato.');
        }

        $targetRatio = self::WIDTH / self::HEIGHT;
        $sourceRatio = $width / $height;
        $sourceX = 0;
        $sourceY = 0;
        $sourceWidth = $width;
        $sourceHeight = $height;

        // Crop from the centre to a wide 16:9 frame, like a news feature image.
        if ($sourceRatio > $targetRatio) {
            $sourceWidth = (int)round($height * $targetRatio);
            $sourceX = (int)floor(($width - $sourceWidth) / 2);
        } elseif ($sourceRatio < $targetRatio) {
            $sourceHeight = (int)round($width / $targetRatio);
            $sourceY = (int)floor(($height - $sourceHeight) / 2);
        }

        $canvas = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        if (!$canvas) {
            imagedestroy($source);
            throw new RuntimeException('No se pudo preparar el lienzo de la imagen.');
        }
        $background = imagecolorallocate($canvas, 8, 15, 26);
        imagefill($canvas, 0, 0, $background);
        $resampled = imagecopyresampled(
            $canvas, $source, 0, 0, $sourceX, $sourceY,
            self::WIDTH, self::HEIGHT, $sourceWidth, $sourceHeight
        );
        imagedestroy($source);

        if (!$resampled) {
            imagedestroy($canvas);
            throw new RuntimeException('No se pudo adaptar la imagen al formato de noticias.');
        }

        $directory = $this->directory();
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            imagedestroy($canvas);
            throw new RuntimeException('No se pudo crear uploads/noticias. Revisa los permisos.');
        }
        if (!is_writable($directory)) {
            imagedestroy($canvas);
            throw new RuntimeException('La carpeta uploads/noticias no tiene permisos de escritura.');
        }

        $filename = 'news_' . bin2hex(random_bytes(16)) . '.jpg';
        $destination = $directory . DIRECTORY_SEPARATOR . $filename;
        $saved = imagejpeg($canvas, $destination, 88);
        imagedestroy($canvas);

        if (!$saved) {
            @unlink($destination);
            throw new RuntimeException('No se pudo guardar la imagen de la noticia.');
        }

        return $filename;
    }

    public function delete(?string $filename): void
    {
        if (!is_string($filename) || !preg_match('/\Anews_[a-f0-9]{32}\.jpg\z/D', $filename)) {
            return;
        }

        $path = $this->directory() . DIRECTORY_SEPARATOR . $filename;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
