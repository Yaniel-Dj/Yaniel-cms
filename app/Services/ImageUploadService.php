<?php
declare(strict_types=1);
namespace Yaniel\Services;
use RuntimeException;
final class ImageUploadService
{
    private function directory(): string
    {
        $root = defined('YANIEL_ROOT') ? YANIEL_ROOT : dirname(__DIR__, 2);
        return rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'tienda';
    }

    public function save(array $file): ?string
    {
        $error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_NO_FILE) return null;
        if ($error !== UPLOAD_ERR_OK) {
            $messages = [
                UPLOAD_ERR_INI_SIZE => 'La imagen supera el límite de subida configurado en PHP.',
                UPLOAD_ERR_FORM_SIZE => 'La imagen supera el límite permitido por el formulario.',
                UPLOAD_ERR_PARTIAL => 'La imagen se recibió incompleta. Vuelve a seleccionarla.',
                UPLOAD_ERR_NO_TMP_DIR => 'El servidor no tiene una carpeta temporal para las subidas.',
                UPLOAD_ERR_CANT_WRITE => 'El servidor no pudo escribir el archivo subido.',
                UPLOAD_ERR_EXTENSION => 'Una extensión de PHP bloqueó la subida de la imagen.',
            ];
            throw new RuntimeException($messages[$error] ?? 'La carga de imagen falló.');
        }
        if ((int)($file['size'] ?? 0) < 1 || (int)$file['size'] > 5 * 1024 * 1024 || empty($file['tmp_name']) || !is_uploaded_file((string)$file['tmp_name'])) {
            throw new RuntimeException('La imagen debe pesar entre 1 byte y 5 MB.');
        }
        if (!extension_loaded('fileinfo') || !function_exists('getimagesize')) {
            throw new RuntimeException('Faltan las extensiones PHP Fileinfo o GD para validar imágenes.');
        }

        $temporary = (string)$file['tmp_name'];
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($temporary);
        $types = [
            'image/jpeg' => IMAGETYPE_JPEG,
            'image/png' => IMAGETYPE_PNG,
            'image/gif' => IMAGETYPE_GIF,
            'image/webp' => IMAGETYPE_WEBP,
        ];
        if (!isset($types[$mime])) throw new RuntimeException('Formato no permitido. Usa JPG, PNG, GIF o WEBP.');
        $info = @getimagesize($temporary);
        if ($info === false || (int)$info[2] !== $types[$mime]) throw new RuntimeException('El archivo seleccionado no contiene una imagen válida.');
        [$width, $height] = $info;
        if ($width < 1 || $height < 1 || $width > 8192 || $height > 8192) throw new RuntimeException('La imagen debe tener dimensiones inferiores a 8192 × 8192.');
        if (!function_exists('imagecreatetruecolor')) throw new RuntimeException('La extensión GD no está habilitada en PHP.');

        $source = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($temporary),
            IMAGETYPE_PNG => @imagecreatefrompng($temporary),
            IMAGETYPE_GIF => @imagecreatefromgif($temporary),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($temporary) : false,
            default => false,
        };
        if (!$source) throw new RuntimeException('No se pudo procesar la imagen. Comprueba que GD admita ese formato.');

        $size = 500;
        $scale = min($size / $width, $size / $height);
        $newWidth = max(1, (int)round($width * $scale));
        $newHeight = max(1, (int)round($height * $scale));
        $canvas = imagecreatetruecolor($size, $size);
        $background = imagecolorallocate($canvas, 12, 20, 32);
        imagefill($canvas, 0, 0, $background);
        imagecopyresampled($canvas, $source, (int)(($size - $newWidth) / 2), (int)(($size - $newHeight) / 2), 0, 0, $newWidth, $newHeight, $width, $height);
        imagedestroy($source);

        $directory = $this->directory();
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            imagedestroy($canvas);
            throw new RuntimeException('No se pudo crear uploads/tienda. Revisa los permisos de escritura.');
        }
        if (!is_writable($directory)) {
            imagedestroy($canvas);
            throw new RuntimeException('La carpeta uploads/tienda no tiene permisos de escritura para PHP.');
        }

        $filename = 'item_' . bin2hex(random_bytes(16)) . '.jpg';
        $saved = imagejpeg($canvas, $directory . DIRECTORY_SEPARATOR . $filename, 86);
        imagedestroy($canvas);
        if (!$saved) throw new RuntimeException('No se pudo guardar la imagen en uploads/tienda.');
        return $filename;
    }

    public function delete(?string $filename): void
    {
        if (!$filename || basename($filename) !== $filename || !preg_match('/^item_[A-Za-z0-9_-]+\.(?:jpg|jpeg|png|gif|webp)$/i', $filename)) return;
        $path = $this->directory() . DIRECTORY_SEPARATOR . $filename;
        if (is_file($path)) @unlink($path);
    }
}
