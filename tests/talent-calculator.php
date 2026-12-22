<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$dataPath = $root . '/assets/data/wotlk-talent-data.json';
$jsPath = $root . '/assets/js/talent-calculator.js';
$cssPath = $root . '/assets/css/talent-calculator.css';
$viewPath = $root . '/app/Views/talents/index.php';
$controllerPath = $root . '/app/Controllers/TalentCalculatorController.php';

$data = json_decode((string) file_get_contents($dataPath), true);
$js = (string) file_get_contents($jsPath);
$css = (string) file_get_contents($cssPath);
$view = (string) file_get_contents($viewPath);
$controller = (string) file_get_contents($controllerPath);

$checks = [
    'data_is_wotlk_3_3_5a' => is_array($data) && ($data['version'] ?? '') === '3.3.5a',
    'data_has_all_ten_classes' => is_array($data['classes'] ?? null) && count($data['classes']) === 10,
    'all_talent_records_have_explicit_spanish_names' => (static function () use ($data): bool {
        $count = 0;
        foreach (($data['classes'] ?? []) as $classInfo) foreach (($classInfo['talents'] ?? []) as $talent) {
            if (!is_string($talent['nameEs'] ?? null) || trim($talent['nameEs']) === '') return false;
            $count++;
        }
        return $count === 829;
    })(),
    'all_talent_trees_have_explicit_spanish_names' => (static function () use ($data): bool {
        $count = 0;
        foreach (($data['classes'] ?? []) as $classInfo) foreach (($classInfo['trees'] ?? []) as $tree) {
            if (!is_string($tree['nameEs'] ?? null) || trim($tree['nameEs']) === '') return false;
            $count++;
        }
        return $count === 30;
    })(),
    'talent_ids_icons_requirements_and_descriptions_remain_available' => (static function () use ($data): bool {
        foreach (($data['classes'] ?? []) as $classInfo) foreach (($classInfo['talents'] ?? []) as $talent) {
            if (!array_key_exists('id', $talent) || !array_key_exists('icon', $talent)
                || !array_key_exists('requires', $talent) || !is_array($talent['descriptions'] ?? null)) return false;
        }
        return true;
    })(),
    'javascript_has_no_literal_backslash_newline_syntax_error' => !str_contains($js, '\\nfunction canRemove'),
    'javascript_renders_all_eleven_rows_and_four_columns' => str_contains($js, 'row <= 11') && str_contains($js, 'col <= 4'),
    'javascript_keeps_empty_talent_slots' => str_contains($js, 'talent-cell-empty') && str_contains($js, 'data-empty-slot'),
    'javascript_positions_empty_slots_at_their_exact_row_and_column' => str_contains($js, "style=\"grid-column:' + col + ';grid-row:' + row"),
    'css_rank_badges_stay_inside_talent_icons' => preg_match('~\\.talent-rank\\{[^}]*right:2px[^}]*bottom:2px~', $css) === 1,
    'css_talent_grid_has_non_overlapping_row_and_column_gaps' => preg_match('~\\.talent-grid\\{[^}]*column-gap:9px[^}]*row-gap:9px~', $css) === 1,
    'css_talent_cells_do_not_cover_neighboring_rank_badges' => preg_match('~\\.talent-cell\\{z-index:auto~', $css) === 1,
    'javascript_has_missing_icon_fallbacks' => str_contains($js, 'bindImageFallbacks') && str_contains($js, 'talent-icon-placeholder'),
    'javascript_draws_prerequisite_connectors' => str_contains($js, 'drawPrerequisiteArrows') && str_contains($js, 'talent-connectors'),
    'javascript_supports_right_click_to_remove_talent_rank' => str_contains($js, "addEventListener('contextmenu'") && str_contains($js, 'change(button.dataset.id, -1)'),
    'javascript_has_local_data_loader' => str_contains($js, 'root.dataset.dataUrl') && !preg_match('~https?://~i', str_replace('http://www.w3.org/2000/svg', '', $js)),
    'css_styles_empty_talent_slots' => str_contains($css, '.talent-cell-empty'),
    'css_styles_missing_talent_icons' => str_contains($css, '.talent-icon-placeholder') && str_contains($css, '.talent-class-placeholder'),
    'local_spanish_talent_dictionary_is_loaded' => str_contains($controller, 'talent-calculator-i18n-es.js') && is_file($root . '/assets/js/talent-calculator-i18n-es.js'),
    'javascript_localizes_talent_names_and_descriptions' => str_contains($js, 'i18n.name(talent.name)') && str_contains($js, 'i18n.description(cleanDescription)'),
    'css_uses_circular_class_images' => preg_match('~\\.talent-class img\\{[^}]*border-radius:50%~', $css) === 1,
    'css_uses_circular_class_placeholders' => preg_match('~\\.talent-class-placeholder\\{[^}]*border-radius:50%~', $css) === 1,
    'javascript_uses_spanish_talent_labels_when_available' => str_contains($js, 'i18n.name(talent.name)') && str_contains($js, 'i18n.description(cleanDescription)'),
    'view_has_floating_talent_tooltip' => str_contains($view, 'id="talent-tooltip"') && str_contains($view, 'class="talent-tooltip"'),
    'javascript_shows_tooltip_on_hover_instead_of_rendering_details_below' => str_contains($js, 'function showTooltip') && str_contains($js, "addEventListener('mouseover'") && str_contains($js, 'positionTooltip(target)'),
    'javascript_hides_tooltip_when_pointer_leaves_talent' => str_contains($js, 'function hideTooltip') && str_contains($js, "addEventListener('mouseout'"),
    'javascript_tooltip_uses_localized_rank_descriptions' => str_contains($js, 'localizedDescriptions(talent)') && str_contains($js, 'talentLabel(talent)'),
    'css_positions_tooltip_as_fixed_overlay' => preg_match('~\\.talent-tooltip\\{[^}]*position:fixed~', $css) === 1 && str_contains($css, '.talent-tooltip-next'),
    'view_removes_redundant_bottom_talent_detail_panel' => !str_contains($view, 'id="talent-detail"') && !str_contains($view, 'class="talent-detail"'),
    'javascript_has_no_bottom_talent_detail_panel_references' => !str_contains($js, 'renderDetail') && !str_contains($js, 'talent-detail'),
    'class_picker_reserves_a_fixed_area_for_each_portrait' => str_contains($js, 'talent-class-media') && str_contains($view, 'talent-class-media') && str_contains($css, '.talent-class-media{position:relative'),
    'class_picker_labels_can_wrap_without_overlapping_portraits' => str_contains($css, 'white-space:normal;overflow:visible;text-overflow:clip'),
    'global_talent_point_progress_meter_exists' => str_contains($view, 'id="talent-points-progress"') && str_contains($js, 'talent-points-progress-fill') && str_contains($js, 'progressPercent'),
    'tooltip_shows_current_and_next_rank_benefits' => str_contains($js, 'Efecto actual · Rango') && str_contains($js, 'Con el siguiente punto · Rango') && str_contains($js, 'Progresión por rango'),
    'view_points_to_local_wotlk_json' => str_contains($view, '$talentDataUrl ??')
        && str_contains($view, '/assets/data/wotlk-talent-data.json')
        && str_contains($controller, '/assets/data/wotlk-talent-data.json?v='),
    'view_has_live_character_benefits_summary' => str_contains($view, 'id="talent-benefits"')
        && str_contains($view, 'id="talent-benefits-content"')
        && str_contains($view, 'Qué gana tu personaje'),
    'javascript_summarizes_selected_talents_by_tree_and_rank' => str_contains($js, 'function renderBenefits()')
        && str_contains($js, 'selectedTalents')
        && str_contains($js, 'localizedDescriptions(talent)')
        && str_contains($js, 'Rango '),
    'javascript_refreshes_benefits_after_each_build_change' => str_contains($js, 'renderBenefits();')
        && str_contains($js, 'function updateSummary()'),
    'css_styles_responsive_character_benefits_summary' => str_contains($css, '.talent-benefits-grid')
        && str_contains($css, '.talent-benefit-item')
        && str_contains($css, '@media(max-width:900px)'),
];

$allClassTreesValid = true;
$allTalentPositionsValid = true;
$allPrerequisitesValid = true;
$allClassIconsExist = true;
foreach (($data['classes'] ?? []) as $classKey => $classInfo) {
    $classValid = is_array($classInfo)
        && count($classInfo['trees'] ?? []) === 3
        && is_array($classInfo['talents'] ?? null)
        && count($classInfo['talents']) >= 70;
    $allClassTreesValid = $allClassTreesValid && $classValid;
    if (!$classValid) continue;

    $ids = [];
    $positions = [];
    foreach ($classInfo['talents'] as $talent) {
        $id = (int) ($talent['id'] ?? -1);
        $tree = (int) ($talent['tree'] ?? -1);
        $row = (int) ($talent['row'] ?? -1);
        $col = (int) ($talent['col'] ?? -1);
        $validPosition = $tree >= 0 && $tree <= 2 && $row >= 1 && $row <= 11 && $col >= 1 && $col <= 4;
        $positionKey = $tree . ':' . $row . ':' . $col;
        $allTalentPositionsValid = $allTalentPositionsValid && $validPosition
            && !isset($positions[$positionKey]) && !isset($ids[$id]);
        $positions[$positionKey] = true;
        $ids[$id] = true;
    }
    foreach ($classInfo['talents'] as $talent) {
        $requires = $talent['requires'] ?? null;
        if ($requires !== null && !isset($ids[(int) $requires])) $allPrerequisitesValid = false;
    }

    $classImage = $root . '/assets/img/calculador-talentos/class-images/' . strtolower((string) $classInfo['key']) . '.png';
    $allClassIconsExist = $allClassIconsExist && is_file($classImage);
}
$checks['all_classes_have_three_complete_talent_trees'] = $allClassTreesValid;
$checks['talent_positions_fit_the_4x11_grid_without_duplicates'] = $allTalentPositionsValid;
$checks['all_talent_prerequisites_reference_existing_talents'] = $allPrerequisitesValid;
$checks['all_ten_local_class_portraits_exist'] = $allClassIconsExist;

$failed = [];
foreach ($checks as $name => $passed) {
    echo ($passed ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
    if (!$passed) $failed[] = $name;
}

if ($failed !== []) {
    fwrite(STDERR, 'Failed checks: ' . implode(', ', $failed) . PHP_EOL);
    exit(1);
}

echo 'OK: complete WotLK talent calculator data and layout checks passed.' . PHP_EOL;
