<?php
declare(strict_types=1);

namespace Yaniel\Services;

use RuntimeException;

final class ForumImageService
{
    private const MAX_FILES = 3;
    private const MAX_BYTES = 5242880;
    private const MAX_PIXELS = 25000000;

    public static function storeUploads(array $upload): array
    {
        if ($upload === [] || !isset($upload['name'])) return [];

        $names = is_array($upload['name']) ? $upload['name'] : [$upload['name']];
        $tmpNames = is_array($upload['tmp_name'] ?? null) ? $upload['tmp_name'] : [$upload['tmp_name'] ?? ''];
        $errors = is_array($upload['error'] ?? null) ? $upload['error'] : [$upload['error'] ?? UPLOAD_ERR_NO_FILE];
        $sizes = is_array($upload['size'] ?? null) ? $upload['size'] : [$upload['size'] ?? 0];

        $selected = [];
        foreach ($names as $index => $name) {
            $error = (int) ($errors[$index] ?? UPLOAD_ERR_NO_FILE);
            if ($error === UPLOAD_ERR_NO_FILE || trim((string) $name) === '') continue;
            $selected[] = [
                'tmp_name' => (string) ($tmpNames[$index] ?? ''),
                'error' => $error,
                'size' => (int) ($sizes[$index] ?? 0),
            ];
        }
        if (count($selected) > self::MAX_FILES) {
            throw new RuntimeException('Puedes adjuntar un máximo de 3 imágenes por publicación.');
        }

        $stored = [];
        try {
            $directory = YANIEL_ROOT . '/uploads/foro';
            if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
                throw new RuntimeException('No se pudo preparar la carpeta local de imágenes del foro.');
            }
            if (!is_writable($directory)) {
                throw new RuntimeException('La carpeta uploads/foro no tiene permisos de escritura.');
            }

            foreach ($selected as $file) {
                if ($file['error'] !== UPLOAD_ERR_OK) {
                    throw new RuntimeException('Una de las imágenes no se pudo subir correctamente.');
                }
                if ($file['size'] < 1 || $file['size'] > self::MAX_BYTES) {
                    throw new RuntimeException('Cada imagen debe pesar como máximo 5 MB.');
                }
                $temporary = $file['tmp_name'];
                if ($temporary === '' || !is_uploaded_file($temporary)) {
                    throw new RuntimeException('La subida de una imagen no es válida.');
                }

                $actualSize = (int) @filesize($temporary);
                if ($actualSize < 1 || $actualSize > self::MAX_BYTES) {
                    throw new RuntimeException('Cada imagen debe pesar como máximo 5 MB.');
                }
                $info = @getimagesize($temporary);
                if (!is_array($info) || empty($info[0]) || empty($info[1])
                    || ((int) $info[0] * (int) $info[1]) > self::MAX_PIXELS) {
                    throw new RuntimeException('Una imagen no tiene un formato válido o supera el límite de dimensiones.');
                }

                $finfo = new \finfo(FILEINFO_MIME_TYPE);
                $mime = (string) $finfo->file($temporary);
                $extensions = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/gif' => 'gif',
                    'image/webp' => 'webp',
                ];
                if (!isset($extensions[$mime]) || (string) ($info['mime'] ?? '') !== $mime) {
                    throw new RuntimeException('Solo se permiten imágenes JPG, PNG, GIF y WEBP.');
                }

                $filename = bin2hex(random_bytes(24)) . '.' . $extensions[$mime];
                $destination = $directory . '/' . $filename;
                if (!move_uploaded_file($temporary, $destination)) {
                    throw new RuntimeException('No se pudo guardar una imagen adjunta.');
                }
                @chmod($destination, 0644);
                $stored[] = [
                    'filename' => $filename,
                    'mime_type' => $mime,
                    'file_size' => $actualSize,
                ];
            }
            return $stored;
        } catch (\Throwable $error) {
            self::deleteStored($stored);
            throw $error;
        }
    }

    public static function path(string $filename): ?string
    {
        if (!preg_match('/^[a-f0-9]{48}\.(?:jpg|png|gif|webp)$/', $filename)) return null;
        return YANIEL_ROOT . '/uploads/foro/' . $filename;
    }

    public static function deleteStored(array $attachments): void
    {
        foreach ($attachments as $attachment) {
            $path = self::path((string) ($attachment['filename'] ?? ''));
            if ($path !== null && is_file($path)) @unlink($path);
        }
    }
}
