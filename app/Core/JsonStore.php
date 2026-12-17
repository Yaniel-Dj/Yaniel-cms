<?php
declare(strict_types=1);
namespace Yaniel\Core;
use RuntimeException;
final class JsonStore
{
    public static function read(string $file): array
    {
        if (!is_file($file)) return [];
        $json = file_get_contents($file);
        if ($json === false) return [];
        $data = json_decode($json, true);
        return is_array($data) ? $data : [];
    }
    public static function write(string $file, array $data): void
    {
        $directory = dirname($file);
        if (!is_dir($directory) && !mkdir($directory, 0770, true) && !is_dir($directory)) throw new RuntimeException('No se pudo preparar el directorio de contenido.');
        $json = json_encode(array_values($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $temp = $file . '.' . bin2hex(random_bytes(6)) . '.tmp';
        if (file_put_contents($temp, $json, LOCK_EX) === false || !rename($temp, $file)) { @unlink($temp); throw new RuntimeException('No se pudo guardar el contenido.'); }
    }
}
