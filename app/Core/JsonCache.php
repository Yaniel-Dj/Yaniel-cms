<?php
declare(strict_types=1);

namespace Yaniel\Core;

use InvalidArgumentException;

/**
 * Small filesystem JSON cache for public, non-user-specific data.
 *
 * Uses a per-key lock to avoid multiple visitors running the same expensive
 * loader at once, and an atomic rename so readers never see partial JSON.
 */
final class JsonCache
{
    public static function remember(string $key, int $ttl, callable $loader, ?string $directory = null): mixed
    {
        if (!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9._-]{0,79}$/D', $key)) {
            throw new InvalidArgumentException('Clave de caché no válida.');
        }

        $ttl = max(1, min(86400, $ttl));
        $directory ??= (defined('YANIEL_ROOT') ? YANIEL_ROOT : dirname(__DIR__, 2)) . '/storage/cache';
        $directory = rtrim($directory, "/\\");
        if ($directory === '') {
            return $loader();
        }

        if (!is_dir($directory) && !@mkdir($directory, 0770, true) && !is_dir($directory)) {
            return $loader();
        }

        $path = $directory . DIRECTORY_SEPARATOR . $key . '.json';
        $cached = self::read($path);
        if (self::isFresh($cached)) {
            return $cached['value'];
        }

        $lock = @fopen($path . '.lock', 'c');
        if ($lock === false) {
            return $loader();
        }

        try {
            if (!@flock($lock, LOCK_EX)) {
                return $loader();
            }

            // Another request may have refreshed the cache while we waited.
            $cached = self::read($path);
            if (self::isFresh($cached)) {
                return $cached['value'];
            }

            $value = $loader();
            $json = json_encode(
                ['expires_at' => time() + $ttl, 'value' => $value],
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
            );

            if (is_string($json)) {
                $temporaryPath = @tempnam($directory, '.' . $key . '-');
                if (is_string($temporaryPath)) {
                    $written = @file_put_contents($temporaryPath, $json, LOCK_EX);
                    if ($written !== false && @rename($temporaryPath, $path)) {
                        @chmod($path, 0660);
                    } else {
                        @unlink($temporaryPath);
                    }
                }
            }

            return $value;
        } finally {
            @flock($lock, LOCK_UN);
            @fclose($lock);
        }
    }

    private static function read(string $path): ?array
    {
        $contents = @file_get_contents($path);
        if (!is_string($contents) || $contents === '') {
            return null;
        }

        $cached = json_decode($contents, true);
        if (!is_array($cached)
            || !isset($cached['expires_at'])
            || !is_numeric($cached['expires_at'])
            || !array_key_exists('value', $cached)) {
            return null;
        }

        return $cached;
    }

    private static function isFresh(?array $cached): bool
    {
        return $cached !== null && (int) $cached['expires_at'] > time();
    }
}
