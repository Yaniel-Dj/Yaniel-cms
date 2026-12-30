<?php
declare(strict_types=1);

namespace Yaniel\Core;

/** Limita intentos por clave usando archivos en storage/cache. */
final class LoginThrottle
{
    public static function hit(string $key, int $max, int $window): bool
    {
        $handle = @fopen(self::path($key), 'c+');
        if ($handle === false || !flock($handle, LOCK_EX)) {
            error_log('[throttle] No se puede escribir en storage/cache.');
            return true;
        }
        $now = time();
        $times = json_decode((string) stream_get_contents($handle), true);
        $times = array_values(array_filter(is_array($times) ? $times : [], static fn($t): bool => $t > $now - $window));
        $allowed = count($times) < $max;
        if ($allowed) {
            $times[] = $now;
        }
        ftruncate($handle, 0);
        rewind($handle);
        fwrite($handle, (string) json_encode($times));
        flock($handle, LOCK_UN);
        fclose($handle);
        return $allowed;
    }

    public static function clear(string $key): void
    {
        @unlink(self::path($key));
    }

    private static function path(string $key): string
    {
        return YANIEL_ROOT . '/storage/cache/throttle_' . hash('sha256', $key) . '.json';
    }
}
