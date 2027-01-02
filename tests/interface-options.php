<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$layout = (string) file_get_contents($root . '/app/Views/layouts/main.php');
$js = (string) file_get_contents($root . '/assets/js/interface-options.js');
$optionsCss = (string) file_get_contents($root . '/assets/css/interface-options.css');
$brandCss = (string) file_get_contents($root . '/assets/css/brand-logo.css');
$backgroundCss = (string) file_get_contents($root . '/assets/css/page-background.css');
$homeCss = (string) file_get_contents($root . '/assets/css/home-dashboard.css');
$cursorCss = (string) file_get_contents($root . '/assets/css/wow-cursor.css');

$backgroundAssets = [
    'Img/fondo.jpeg',
    'assets/img/guias/pvp/IMG_3924.jpeg',
    'assets/images/wintergrasp.webp',
    'assets/img/guias/pvp/IMG_3927.jpeg',
    'assets/img/guias/pvp/IMG_3929.jpeg',
    'assets/img/guias/pvp/IMG_3923.webp',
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
        && str_contains($js, '60000')
        && !str_contains($js, 'calculador-talentos/shared/global/talents/'),
    'home_hero_no_longer_covers_the_global_background' => str_contains($homeCss, '.home-page .home-hero{')
        && str_contains($homeCss, 'url("/Img/fondo.jpeg")')
        && str_contains($backgroundCss, '.home-page .home-hero {')
        && str_contains($backgroundCss, 'background: none !important')
        && str_contains($backgroundCss, 'rgba(5,12,22,.58)'),
    'gear_icon_and_toggle_switches_have_full_clickable_bounds' => str_contains($layout, 'interface-options-gear')
        && str_contains($optionsCss, 'min-width: 44px')
        && str_contains($optionsCss, 'width: 52px')
        && str_contains($optionsCss, 'z-index: 3')
        && str_contains($optionsCss, 'translateX(24px)'),
    'global_wallpaper_is_fixed_and_covers_the_viewport' => str_contains($layout, 'page-background.css')
        && str_contains($backgroundCss, 'position: fixed')
        && str_contains($backgroundCss, 'background-size: cover, min(92vw, 1440px) auto')
        && str_contains($backgroundCss, 'var(--yaniel-page-background-image'),
    'interface_panel_keeps_its_visual_layout' => str_contains($optionsCss, '.interface-options-footer-actions')
        && str_contains($optionsCss, '.interface-options-next-background')
        && str_contains($optionsCss, 'max-height: min(560px'),
    'header_replaces_yaniel_cms_text_with_the_uploaded_wow_logo' => str_contains($layout, 'brand-logo-link')
        && str_contains($layout, 'assets/css/brand-logo.css')
        && str_contains($layout, 'assets/images/brand/wow-wrath-logo.webp')
        && str_contains($layout, 'alt="World of Warcraft: Wrath of the Lich King"')
        && !str_contains($layout, 'YANIEL <span>CMS</span>')
        && str_contains($brandCss, '.brand-logo')
        && is_file($root . '/assets/images/brand/wow-wrath-logo.webp'),
    'header_uses_classic_band_above_and_wrath_band_below' => str_contains($brandCss, '.site-header::before')
        && str_contains($brandCss, 'url("/assets/images/brand/classic-band.webp")')
        && str_contains($brandCss, '.site-header::after')
        && str_contains($brandCss, 'url("/assets/images/brand/wrath-band.webp")')
        && is_file($root . '/assets/images/brand/classic-band.webp')
        && is_file($root . '/assets/images/brand/wrath-band.webp'),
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
