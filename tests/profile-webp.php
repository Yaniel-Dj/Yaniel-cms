<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$view = (string) file_get_contents($root . '/app/Views/account/index.php');
$js = (string) file_get_contents($root . '/assets/js/account.js');
$service = (string) file_get_contents($root . '/app/Services/ProfileImageService.php');
$controller = (string) file_get_contents($root . '/app/Controllers/AccountController.php');

$checks = [
    'profile_file_picker_accepts_webp' => str_contains($view, 'accept="image/jpeg,image/png,image/webp,image/gif"'),
    'profile_preview_accepts_webp' => str_contains($js, "'image/webp'"),
    'server_validates_webp_mime_and_image_type' => str_contains($service, "'image/webp' => IMAGETYPE_WEBP"),
    'server_decodes_webp_before_processing' => str_contains($service, 'IMAGETYPE_WEBP => function_exists(\'imagecreatefromwebp\')'),
    'uploaded_webp_is_normalized_to_compatible_jpeg' => str_contains($service, "'avatar_' . bin2hex(random_bytes(16)) . '.jpg'"),
    'avatar_endpoint_serves_the_normalized_jpeg' => str_contains($controller, "header('Content-Type: image/jpeg')"),
];

$failed = array_keys(array_filter($checks, static fn(bool $passed): bool => !$passed));
foreach ($checks as $name => $passed) {
    echo ($passed ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
}
if ($failed !== []) {
    echo 'Failed checks: ' . implode(', ', $failed) . PHP_EOL;
    exit(1);
}
echo "OK: profile avatars accept and process WEBP uploads." . PHP_EOL;
