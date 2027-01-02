<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$layout = (string) file_get_contents($root . '/app/Views/layouts/main.php');
$js = (string) file_get_contents($root . '/assets/js/interface-options.js');
$optionsCss = (string) file_get_contents($root . '/assets/css/interface-options.css');
$backgroundCss = (string) file_get_contents($root . '/assets/css/page-background.css');
$cursorCss = (string) file_get_contents($root . '/assets/css/wow-cursor.css');

$backgroundAssets = [
    'Img/fondo.jpeg',
    'assets/img/guias/pvp/IMG_3924.jpeg',
    'assets/images/wintergrasp.webp',
    'assets/img/calculador-talentos/shared/global/talents/warrior/images/arms/background.jpg',
    'assets/img/calculador-talentos/shared/global/talents/druid/images/balance/background.jpg',
    'assets/img/calculador-talentos/shared/global/talents/warlock/images/destruction/background.jpg',
];

$checks = [
    'cursor_toggle_is_present_and_connected' => str_contains($layout, 'data-wow-cursor-setting')
        && str_contains($js, 'yaniel_wow_cursor_enabled_v1')
        && str_contains($js, 'cursorToggle?.addEventListener')
        && str_contains($cursorCss, 'cursordefault.png')
        && str_contains($cursorCss, 'cursorpointer.png'),
    'sound_toggle_is_persistent_and_independent' => str_contains($layout, 'data-page-sound-setting')
        && str_contains($js, 'yaniel_page_sounds_enabled_v1')
        && str_contains($js, 'soundToggle?.addEventListener')
        && str_contains($js, 'yaniel:ui-sounds-setting'),
    'background_button_and_auto_rotation_are_available' => str_contains($layout, 'data-page-background-next')
        && str_contains($layout, 'data-page-background-auto-setting')
        && str_contains($js, 'yaniel_page_background_index_v1')
        && str_contains($js, 'yaniel_page_background_auto_v1')
        && str_contains($js, '60000'),
    'global_wallpaper_is_fixed_and_covers_the_viewport' => str_contains($layout, 'page-background.css')
        && str_contains($backgroundCss, 'position: fixed')
        && str_contains($backgroundCss, 'background-size: cover')
        && str_contains($backgroundCss, 'var(--yaniel-page-background-image'),
    'interface_panel_keeps_its_visual_layout' => str_contains($optionsCss, '.interface-options-footer-actions')
        && str_contains($optionsCss, '.interface-options-next-background')
        && str_contains($optionsCss, 'max-height: min(560px'),
];

foreach ($backgroundAssets as $asset) {
    $checks['background_asset_' . md5($asset)] = is_file($root . '/' . $asset);
}

$failed = array_keys(array_filter($checks, static fn(bool $ok): bool => !$ok));
foreach ($checks as $name => $ok) {
    echo ($ok ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
}
if ($failed !== []) {
    fwrite(STDERR, 'Failed: ' . implode(', ', $failed) . PHP_EOL);
    exit(1);
}
echo 'OK: interface preferences and wallpaper integration checks passed.' . PHP_EOL;
