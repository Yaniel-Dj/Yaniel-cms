<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use Yaniel\Services\NewsImageUploadService;

$service = new NewsImageUploadService();
$checks = [];
$checks['optional_image_upload_accepts_no_file'] = $service->save([]) === null;

$root = dirname(__DIR__);
$directory = $root . '/uploads/noticias';
$createdDirectory = !is_dir($directory);
if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
    throw new RuntimeException('No se pudo preparar uploads/noticias para la prueba.');
}

$filename = 'news_' . bin2hex(random_bytes(16)) . '.jpg';
$path = $directory . '/' . $filename;
try {
    $checks['test_image_fixture_is_created'] = file_put_contents($path, 'test') !== false;

    $service->delete('../' . $filename);
    $checks['unsafe_image_path_is_ignored'] = is_file($path);

    $service->delete($filename);
    $checks['valid_news_image_is_deleted'] = !is_file($path);
} finally {
    if (is_file($path)) @unlink($path);
    if ($createdDirectory) @rmdir($directory);
}

$failed = array_keys(array_filter($checks, static fn(bool $passed): bool => !$passed));
foreach ($checks as $name => $passed) {
    echo ($passed ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
}
if ($failed !== []) {
    echo 'Failed checks: ' . implode(', ', $failed) . PHP_EOL;
    exit(1);
}
echo "OK: news image storage safeguards passed." . PHP_EOL;
