<?php
declare(strict_types=1);

define('YANIEL_ROOT', dirname(__DIR__));
require YANIEL_ROOT . '/app/Core/JsonCache.php';

$directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'yaniel-json-cache-' . bin2hex(random_bytes(6));
if (!mkdir($directory, 0770, true) && !is_dir($directory)) {
    fwrite(STDERR, "No se pudo crear el directorio temporal de prueba." . PHP_EOL);
    exit(1);
}

$checks = [];
try {
    $calls = 0;
    $first = \Yaniel\Core\JsonCache::remember('homepage-test', 60, static function () use (&$calls): array {
        $calls++;
        return ['count' => 3, 'name' => 'primero'];
    }, $directory);
    $second = \Yaniel\Core\JsonCache::remember('homepage-test', 60, static function () use (&$calls): array {
        $calls++;
        return ['count' => 99, 'name' => 'no debe ejecutarse'];
    }, $directory);
    $checks['cache_hit_reuses_the_saved_value'] = $first === $second
        && $second === ['count' => 3, 'name' => 'primero']
        && $calls === 1;

    $cachePath = $directory . DIRECTORY_SEPARATOR . 'homepage-test.json';
    $payload = json_decode((string) file_get_contents($cachePath), true);
    $payload['expires_at'] = time() - 1;
    file_put_contents($cachePath, json_encode($payload));

    $third = \Yaniel\Core\JsonCache::remember('homepage-test', 60, static function () use (&$calls): array {
        $calls++;
        return ['count' => 4, 'name' => 'renovado'];
    }, $directory);
    $checks['expired_cache_is_refreshed'] = $third === ['count' => 4, 'name' => 'renovado'] && $calls === 2;

    $blockedPath = $directory . DIRECTORY_SEPARATOR . 'not-a-directory';
    file_put_contents($blockedPath, 'x');
    $fallback = \Yaniel\Core\JsonCache::remember('fallback', 30, static fn(): string => 'sin-cache', $blockedPath);
    $checks['cache_storage_failure_falls_back_to_loader'] = $fallback === 'sin-cache';

    $invalidKeyRejected = false;
    try {
        \Yaniel\Core\JsonCache::remember('../escape', 30, static fn(): string => 'no', $directory);
    } catch (InvalidArgumentException) {
        $invalidKeyRejected = true;
    }
    $checks['cache_key_rejects_path_traversal'] = $invalidKeyRejected;
} finally {
    foreach (glob($directory . DIRECTORY_SEPARATOR . '*') ?: [] as $path) {
        if (is_file($path)) {
            @unlink($path);
        }
    }
    @rmdir($directory);
}

$failed = array_keys(array_filter($checks, static fn(bool $passed): bool => !$passed));
foreach ($checks as $name => $passed) {
    echo ($passed ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
}
if ($failed !== []) {
    fwrite(STDERR, 'Failed checks: ' . implode(', ', $failed) . PHP_EOL);
    exit(1);
}
echo "OK: homepage JSON cache tests passed." . PHP_EOL;
