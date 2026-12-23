<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$checks = [
    'public_build_list_exists' => is_file($root . '/app/Views/talents/popular.php'),
    'individual_build_page_exists' => is_file($root . '/app/Views/talents/build.php'),
    'gm_build_manager_exists' => is_file($root . '/app/Views/talents/build-admin.php'),
    'empty_state_is_explicit' => str_contains((string)file_get_contents($root . '/app/Views/talents/popular.php'), 'Todavía no hay builds publicadas'),
    'class_and_category_filters_exist' => str_contains((string)file_get_contents($root . '/app/Views/talents/popular.php'), 'build-filter-class')
        && str_contains((string)file_get_contents($root . '/app/Views/talents/popular.php'), 'build-filter-category'),
    'builds_are_loaded_from_local_storage' => str_contains((string)file_get_contents($root . '/app/Services/TalentBuildRepository.php'), '/storage/talent-builds.json'),
    'gm_actions_require_admin_and_csrf' => substr_count((string)file_get_contents($root . '/app/Controllers/TalentBuildController.php'), 'Guard::admin(); Guard::post();') === 2,
    'calculator_and_admin_routes_are_registered' => str_contains((string)file_get_contents($root . '/index.php'), "'/talentos-populares'")
        && str_contains((string)file_get_contents($root . '/index.php'), "'/admin/builds/guardar'"),
    'build_detail_has_glyphs_and_talent_order' => str_contains((string)file_get_contents($root . '/app/Views/talents/build.php'), 'Glifos')
        && str_contains((string)file_get_contents($root . '/app/Views/talents/build.php'), 'Orden de talentos'),
    'gm_build_import_rejects_non_335a_client_versions' => str_contains((string)file_get_contents($root . '/app/Controllers/TalentBuildController.php'), "\$sourceGameBuild !== '' && !str_starts_with(\$sourceGameBuild, '3.3.5')")
        && str_contains((string)file_get_contents($root . '/app/Views/talents/build-admin.php'), 'Solo se importan builds WotLK 3.3.5a verificadas')
        && str_contains((string)file_get_contents($root . '/app/Views/talents/build-admin.php'), 'El gestor acepta enlaces compartidos de YanielCMS 3.3.5a'),
    'gm_build_import_rejects_unknown_external_payload_formats' => str_contains((string)file_get_contents($root . '/app/Controllers/TalentBuildController.php'), 'No se reconstruyen talentos de otras calculadoras de forma aproximada.'),
        'gm_build_url_uses_local_or_https_scheme_and_sanitized_host' => str_contains((string)file_get_contents($root . '/app/Controllers/TalentBuildController.php'), "\$scheme . '://' . \$host")
        && str_contains((string)file_get_contents($root . '/app/Controllers/TalentBuildController.php'), "preg_match('/^(?:[a-z0-9.-]+|\\\\[[a-f0-9:]+\\\\])(?::\\\\d{1,5})?$/iD', \$host)"),
'gm_build_manager_imports_glyphs_from_shared_calculator_url' => str_contains((string)file_get_contents($root . '/app/Controllers/TalentBuildController.php'), "\$payload['g']")
        && str_contains((string)file_get_contents($root . '/app/Controllers/TalentBuildController.php'), "'glyph_ids'")
        && str_contains((string)file_get_contents($root . '/app/Controllers/TalentBuildController.php'), 'normalizeGlyphSpec'),
    'public_build_detail_renders_local_class_glyph_icon_name_and_effect' => str_contains((string)file_get_contents($root . '/app/Views/talents/build.php'), '$glyphEntries')
        && str_contains((string)file_get_contents($root . '/app/Views/talents/build.php'), "glyphEntry['icon']")
        && str_contains((string)file_get_contents($root . '/app/Views/talents/build.php'), 'effectEs')
        && str_contains((string)file_get_contents($root . '/app/Controllers/TalentBuildController.php'), "'icon' => \$glyphIconPath"),
    'public_build_controller_resolves_saved_glyph_entries' => str_contains((string)file_get_contents($root . '/app/Controllers/TalentBuildController.php'), "'glyphEntries' => \$glyphEntries")
        && str_contains((string)file_get_contents($root . '/app/Controllers/TalentBuildController.php'), "'iconId' => (int)")
        && str_contains((string)file_get_contents($root . '/app/Controllers/TalentBuildController.php'), "'majorIcon' : 'minorIcon'"),

    'public_build_calculator_link_preserves_glyphs_and_active_spec' => str_contains((string)file_get_contents($root . '/app/Controllers/TalentBuildController.php'), 'calculatorToken')
        && str_contains((string)file_get_contents($root . '/app/Controllers/TalentBuildController.php'), "'g' => \$specs")
        && str_contains((string)file_get_contents($root . '/app/Controllers/TalentBuildController.php'), "'p' => \$firstRanks")
        && str_contains((string)file_get_contents($root . '/app/Controllers/TalentBuildController.php'), "'q' => \$secondRanks")
        && str_contains((string)file_get_contents($root . '/app/Controllers/TalentBuildController.php'), "'glyph_spec_index'"),
    'gm_build_manager_explains_automatic_glyph_import' => str_contains((string)file_get_contents($root . '/app/Views/talents/build-admin.php'), 'los glifos de la especialización activa'),
    'gm_build_share_url_uses_current_http_scheme' => str_contains((string)file_get_contents($root . '/app/Controllers/TalentBuildController.php'), "\$_SERVER['HTTPS']")
        && str_contains((string)file_get_contents($root . '/app/Controllers/TalentBuildController.php'), "\$scheme . '://'"),
    'public_build_stylesheet_is_cache_busted' => str_contains((string)file_get_contents($root . '/app/Controllers/TalentBuildController.php'), "'pageStylesheets' => [\$this->stylesheetUrl()]")
        && str_contains((string)file_get_contents($root . '/app/Controllers/TalentBuildController.php'), 'filemtime($path)'),


    'gm_build_import_validates_glyph_class_duplicates_and_unlock_levels' => str_contains((string)file_get_contents($root . '/app/Controllers/TalentBuildController.php'), '$level < $unlocks[$type][$slot]')
        && str_contains((string)file_get_contents($root . '/app/Controllers/TalentBuildController.php'), 'isset($seen[$id])')
        && str_contains((string)file_get_contents($root . '/app/Controllers/TalentBuildController.php'), 'La build contiene un glifo duplicado'),
    'gm_build_import_rejects_non_335a_wowcalc_versions' => str_contains((string)file_get_contents($root . '/app/Controllers/TalentBuildController.php'), "\$query['gamebuild']")
        && str_contains((string)file_get_contents($root . '/app/Controllers/TalentBuildController.php'), "str_starts_with(\$sourceGameBuild, '3.3.5')")
        && str_contains((string)file_get_contents($root . '/app/Controllers/TalentBuildController.php'), 'wowcalc.net'),

    'public_build_glyph_cards_have_a_local_icon_fallback' => str_contains((string)file_get_contents($root . '/app/Views/talents/build.php'), 'glyph-placeholder.svg')
        && str_contains((string)file_get_contents($root . '/app/Views/talents/build.php'), 'onerror='),


    'calculator_has_link_to_build_library' => str_contains((string)file_get_contents($root . '/app/Views/talents/index.php'), 'href="/talentos-populares"'),
    'filter_script_is_valid_local_javascript' => is_file($root . '/assets/js/talent-builds.js')
        && !preg_match('~https?://~i', (string)file_get_contents($root . '/assets/js/talent-builds.js')),
];
$failed = [];
foreach ($checks as $name => $ok) {
    echo ($ok ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
    if (!$ok) $failed[] = $name;
}
if ($failed) {
    fwrite(STDERR, 'Failed checks: ' . implode(', ', $failed) . PHP_EOL);
    exit(1);
}
echo 'OK: talent build catalog checks passed.' . PHP_EOL;
