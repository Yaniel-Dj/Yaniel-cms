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
            $directory = self::uploadDirectory();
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
                try {
                    self::stripLocationMetadata($destination, $mime);
                } catch (\Throwable $sanitizeError) {
                    @unlink($destination);
                    throw $sanitizeError;
                }
                @chmod($destination, 0644);
                $stored[] = [
                    'filename' => $filename,
                    'mime_type' => $mime,
                    'file_size' => (int) filesize($destination),
                ];
            }
            return $stored;
        } catch (\Throwable $error) {
            self::deleteStored($stored);
            throw $error;
        }
    }


    /**
     * Strip common location-bearing metadata without re-encoding pixels.
     * JPEG EXIF/XMP/IPTC, PNG eXIf/text chunks and WebP EXIF/XMP chunks are removed.
     */
    private static function stripLocationMetadata(string $path, string $mime): void
    {
        $data = file_get_contents($path);
        if (!is_string($data) || $data === '') throw new RuntimeException('No se pudo verificar la imagen.');

        if ($mime === 'image/jpeg') {
            if (substr($data, 0, 2) !== "\xFF\xD8") throw new RuntimeException('JPEG no válido.');
            $out = substr($data, 0, 2);
            $offset = 2;
            $length = strlen($data);
            while ($offset < $length) {
                $start = $offset;
                if (ord($data[$offset]) !== 0xFF) { $out .= substr($data, $offset); break; }
                while ($offset < $length && ord($data[$offset]) === 0xFF) $offset++;
                if ($offset >= $length) break;
                $marker = ord($data[$offset++]);
                if ($marker === 0xDA || $marker === 0xD9) { $out .= substr($data, $start); break; }
                if ($marker === 0x01 || ($marker >= 0xD0 && $marker <= 0xD7)) {
                    $out .= substr($data, $start, $offset - $start);
                    continue;
                }
                if ($offset + 2 > $length) throw new RuntimeException('JPEG truncado.');
                $size = unpack('n', substr($data, $offset, 2))[1];
                if ($size < 2 || $offset + $size > $length) throw new RuntimeException('JPEG truncado.');
                $end = $offset + $size;
                if (!(($marker >= 0xE1 && $marker <= 0xED) || $marker === 0xFE)) {
                    $out .= substr($data, $start, $end - $start);
                }
                $offset = $end;
            }
            $data = $out;
        } elseif ($mime === 'image/png') {
            $signature = "\x89PNG\r\n\x1A\n";
            if (substr($data, 0, 8) !== $signature) throw new RuntimeException('PNG no válido.');
            $out = $signature;
            $offset = 8;
            $length = strlen($data);
            while ($offset + 12 <= $length) {
                $size = unpack('N', substr($data, $offset, 4))[1];
                $end = $offset + 12 + $size;
                if ($end > $length) throw new RuntimeException('PNG truncado.');
                $type = substr($data, $offset + 4, 4);
                if (!in_array($type, ['eXIf','tEXt','zTXt','iTXt','tIME','iCCP'], true)) {
                    $out .= substr($data, $offset, 12 + $size);
                }
                $offset = $end;
                if ($type === 'IEND') break;
            }
            $data = $out;
        } elseif ($mime === 'image/webp') {
            if (substr($data, 0, 4) !== 'RIFF' || substr($data, 8, 4) !== 'WEBP') throw new RuntimeException('WEBP no válido.');
            $chunks = [];
            $offset = 12;
            $length = strlen($data);
            while ($offset + 8 <= $length) {
                $type = substr($data, $offset, 4);
                $size = unpack('V', substr($data, $offset + 4, 4))[1];
                $end = $offset + 8 + $size + ($size % 2);
                if ($end > $length) throw new RuntimeException('WEBP truncado.');
                if (!in_array($type, ['EXIF','XMP ','ICCP'], true)) {
                    $chunk = substr($data, $offset, $end - $offset);
                    if ($type === 'VP8X' && $size >= 10) {
                        $chunk[8] = chr(ord($chunk[8]) & ~(0x20 | 0x08 | 0x04));
                    }
                    $chunks[] = $chunk;
                }
                $offset = $end;
            }
            $body = 'WEBP' . implode('', $chunks);
            $data = 'RIFF' . pack('V', strlen($body)) . $body;
        }

        if (file_put_contents($path, $data, LOCK_EX) !== strlen($data)) {
            throw new RuntimeException('No se pudieron eliminar los metadatos de la imagen.');
        }
    }

    /**
     * Support the canonical folder and legacy public_html/public folder layouts.
     * New installations use uploads/foro; existing attachments remain readable
     * when an older deployment stored them under uploads/forum or public/uploads.
     */
    private static function uploadDirectories(): array
    {
        $root = rtrim(YANIEL_ROOT, DIRECTORY_SEPARATOR);
        return [
            $root . '/uploads/foro',
            $root . '/uploads/forum',
            $root . '/public/uploads/foro',
            $root . '/public/uploads/forum',
            $root . '/public_html/uploads/foro',
        ];
    }

    private static function uploadDirectory(): string
    {
        foreach (self::uploadDirectories() as $directory) {
            if (is_dir($directory) && is_writable($directory)) {
                return $directory;
            }
        }
        return self::uploadDirectories()[0];
    }

    public static function path(string $filename): ?string
    {
        if (!preg_match('/^[a-f0-9]{48}\\.(?:jpg|png|gif|webp)$/', $filename)) {
            return null;
        }

        foreach (self::uploadDirectories() as $directory) {
            $candidate = $directory . DIRECTORY_SEPARATOR . $filename;
            clearstatcache(true, $candidate);
            if (is_file($candidate) && is_readable($candidate)) {
                return $candidate;
            }
        }

        // Keep the canonical path for diagnostics when an attachment record
        // exists but the uploaded file itself has been removed.
        return self::uploadDirectories()[0] . DIRECTORY_SEPARATOR . $filename;
    }

    public static function deleteStored(array $attachments): void
    {
        foreach ($attachments as $attachment) {
            $path = self::path((string) ($attachment['filename'] ?? ''));
            if ($path !== null && is_file($path)) @unlink($path);
        }
    }
}
