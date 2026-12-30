<?php
declare(strict_types=1);

namespace Yaniel\Core;

/**
 * Limitador local de intentos. Ante errores de almacenamiento bloquea la operación
 * (fail-closed) para no desactivar silenciosamente la protección anti-fuerza bruta.
 */
final class LoginThrottle
{
    public static function hit(string $key, int $max, int $window): bool
    {
        if ($max < 1 || $window < 1) {
            return false;
        }

        $directory = YANIEL_ROOT . '/storage/cache';
        if (!is_dir($directory) && !@mkdir($directory, 0770, true) && !is_dir($directory)) {
            error_log('[throttle] No se pudo crear storage/cache.');
            return false;
        }

        $path = $directory . '/throttle_' . hash('sha256', $key) . '.json';
        $handle = @fopen($path, 'c+');
        if ($handle === false) {
            error_log('[throttle] No se pudo abrir el contador de intentos.');
            return false;
        }

        if (!flock($handle, LOCK_EX)) {
            fclose($handle);
            error_log('[throttle] No se pudo bloquear el contador de intentos.');
            return false;
        }

        try {
            rewind($handle);
            $raw = stream_get_contents($handle);
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            if (is_string($raw) && trim($raw) !== '' && !is_array($decoded)) {
                error_log('[throttle] El contador de intentos está corrupto; se bloquea por seguridad.');
                return false;
            }
            $now = time();
            $times = is_array($decoded) ? array_values(array_filter(
                $decoded,
                static fn($time): bool => is_int($time) && $time > $now - $window
            )) : [];

            $allowed = count($times) < $max;
            if ($allowed) {
                $times[] = $now;
            }

            $json = json_encode($times);
            if (!is_string($json) || !ftruncate($handle, 0)) {
                return false;
            }
            rewind($handle);
            $written = fwrite($handle, $json);
            fflush($handle);
            if ($written !== strlen($json)) {
                return false;
            }

            return $allowed;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    public static function clear(string $key): void
    {
        $path = YANIEL_ROOT . '/storage/cache/throttle_' . hash('sha256', $key) . '.json';
        if (is_file($path) && !@unlink($path)) {
            error_log('[throttle] No se pudo limpiar un contador tras autenticación correcta.');
        }
    }
}
