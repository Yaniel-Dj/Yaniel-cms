<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$view = (string) file_get_contents($root . '/app/Views/account/index.php');
$js = (string) file_get_contents($root . '/assets/js/account.js');
$service = (string) file_get_contents($root . '/app/Services/ProfileImageService.php');
$controller = (string) file_get_contents($root . '/app/Controllers/AccountController.php');
$layout = (string) file_get_contents($root . '/app/Views/layouts/main.php');
$profileHtaccess = (string) file_get_contents($root . '/uploads/perfiles/.htaccess');

$checks = [
    'profile_file_picker_accepts_webp_and_gif' => str_contains($view, 'accept="image/jpeg,image/png,image/webp,image/gif"'),
    'profile_preview_accepts_webp' => str_contains($js, "'image/webp'"),
    'server_validates_webp_mime_and_image_type' => str_contains($service, "'image/webp' => IMAGETYPE_WEBP"),
    'static_webp_still_uses_jpeg_optimization' => str_contains($service, "IMAGETYPE_WEBP => function_exists('imagecreatefromwebp')") && str_contains($service, "'.jpg'"),
    'webp_animation_detector_checks_vp8x_animation_flag' => str_contains($service, '& 0x02'),
    'webp_animation_detector_checks_anim_and_anmf_chunks' => str_contains($service, "'ANIM'") && str_contains($service, "'ANMF'"),
    'animated_webp_is_saved_without_reencoding' => str_contains($service, "(\$mime === 'image/webp' && \$this->isAnimatedWebp(\$temporary))")
        && str_contains($service, "\$extension = \$mime === 'image/gif' ? 'gif' : 'webp';")
        && str_contains($service, 'move_uploaded_file($temporary,'),
    'animated_images_can_be_smaller_than_128_without_losing_frames' => str_contains($service, '$isAnimatedImage')
        && str_contains($service, '$width < 64 || $height < 64')
        && str_contains($service, '$width < 128 || $height < 128'),
    'animated_gif_is_saved_without_reencoding' => str_contains($service, 'if ($isAnimatedImage)')
        && str_contains($service, "\$extension = \$mime === 'image/gif' ? 'gif' : 'webp';")
        && str_contains($service, 'move_uploaded_file($temporary,'),
    'avatar_cleanup_accepts_all_saved_extensions' => str_contains($service, '\.(?:jpg|gif|webp)$'),
    'avatar_endpoint_accepts_webp_filename' => str_contains($controller, 'gif|webp'),
    'avatar_endpoint_serves_webp_mime_type' => str_contains($controller, "'webp' => 'image/webp'"),
    'account_page_detects_webp_avatar_files' => str_contains($controller, 'gif|webp'),
    'header_layout_uses_gm_custom_avatar_guard' => str_contains($layout, 'ProfileAvatarCatalog::isUploadedFilename($avatar)'),
    'profile_upload_folder_blocks_direct_public_access' => str_contains($profileHtaccess, 'Require all denied')
        && !str_contains($profileHtaccess, 'Require all granted'),
    'player_profile_uses_selectable_avatar_gallery' => str_contains($view, '$avatarPresets as $filename => $label')
        && str_contains($view, 'name="avatar_preset"')
        && str_contains($view, 'avatar_action" value="select"'),
    'custom_upload_form_is_rendered_only_for_gm' => str_contains($view, '<?php if ($isGm): ?>')
        && str_contains($view, 'account-avatar-upload-form'),
    'server_rejects_custom_uploads_from_non_gm' => str_contains($controller, 'if (!$isGm)')
        && str_contains($controller, 'Solo los GM pueden subir una imagen personalizada'),
    'custom_avatar_endpoint_is_gm_only' => str_contains($controller, 'if (!Auth::isAdmin())')
        && str_contains($controller, 'http_response_code(404)'),
    'header_uses_the_selected_preset_avatar' => str_contains($layout, 'ProfileAvatarCatalog::filenameFromStored($avatar)'),
];

require_once $root . '/app/bootstrap.php';
$profileImages = new \Yaniel\Services\ProfileImageService();
$avatarCatalog = \Yaniel\Services\ProfileAvatarCatalog::all();
$checks['all_profile_presets_exist_in_repository'] = count($avatarCatalog) === 32
    && count(array_filter(array_keys($avatarCatalog), static fn(string $filename): bool => is_file($root . '/assets/images/profiles/' . $filename))) === 32;
$checks['preset_catalog_rejects_unlisted_paths'] = !\Yaniel\Services\ProfileAvatarCatalog::isPresetFilename('../uploads/perfiles/avatar.jpg')
    && \Yaniel\Services\ProfileAvatarCatalog::filenameFromStored('preset:../avatar.png') === null;
$checks['preset_catalog_round_trips_known_avatar'] = \Yaniel\Services\ProfileAvatarCatalog::storageValue('arthas.png') === 'preset:arthas.png'
    && \Yaniel\Services\ProfileAvatarCatalog::filenameFromStored('preset:arthas.png') === 'arthas.png';
$webpDetector = new ReflectionMethod(\Yaniel\Services\ProfileImageService::class, 'isAnimatedWebp');
$webpDetector->setAccessible(true);

$makeChunk = static function (string $type, string $payload): string {
    $chunk = $type . pack('V', strlen($payload)) . $payload;
    return $chunk . ((strlen($payload) % 2) === 1 ? "\0" : '');
};
$makeWebp = static function (bool $animated) use ($makeChunk): string {
    $vp8xFlags = $animated ? "\x02" : "\x00";
    $chunks = $makeChunk('VP8X', $vp8xFlags . str_repeat("\0", 9));
    if ($animated) {
        $chunks .= $makeChunk('ANIM', str_repeat("\0", 6));
        $chunks .= $makeChunk('ANMF', str_repeat("\0", 16));
    } else {
        $chunks .= $makeChunk('VP8 ', str_repeat("\0", 10));
    }
    $body = 'WEBP' . $chunks;
    return 'RIFF' . pack('V', strlen($body)) . $body;
};

$animatedFixture = tempnam(sys_get_temp_dir(), 'yaniel_webp_animated_');
$staticFixture = tempnam(sys_get_temp_dir(), 'yaniel_webp_static_');
if ($animatedFixture === false || $staticFixture === false) {
    throw new RuntimeException('No se pudieron crear las imágenes de prueba WebP.');
}
try {
    file_put_contents($animatedFixture, $makeWebp(true));
    file_put_contents($staticFixture, $makeWebp(false));
    $checks['webp_detector_identifies_animated_vp8x_anim_anmf'] = $webpDetector->invoke($profileImages, $animatedFixture) === true;
    $checks['webp_detector_does_not_mark_still_webp_as_animated'] = $webpDetector->invoke($profileImages, $staticFixture) === false;
} finally {
    @unlink($animatedFixture);
    @unlink($staticFixture);
}

$failed = array_keys(array_filter($checks, static fn(bool $passed): bool => !$passed));
foreach ($checks as $name => $passed) {
    echo ($passed ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
}
if ($failed !== []) {
    echo 'Failed checks: ' . implode(', ', $failed) . PHP_EOL;
    exit(1);
}
echo "OK: profile avatars preserve animated GIF and WebP files and optimize static images." . PHP_EOL;
