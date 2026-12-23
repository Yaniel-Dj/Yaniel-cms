<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$dataPath = $root . '/assets/data/wotlk-talent-data.json';
$jsPath = $root . '/assets/js/talent-calculator.js';
$cssPath = $root . '/assets/css/talent-calculator.css';
$viewPath = $root . '/app/Views/talents/index.php';
$controllerPath = $root . '/app/Controllers/TalentCalculatorController.php';

$data = json_decode((string) file_get_contents($dataPath), true);
$glyphClassIcons = json_decode((string) file_get_contents($root . '/assets/data/wotlk-glyph-class-icons.json'), true);
$glyphCatalog = json_decode((string) file_get_contents($root . '/assets/data/wotlk-glyph-data-335a-es.json'), true);
$glyphData = json_decode((string) file_get_contents($root . '/assets/data/wotlk-glyph-data-335a-es.json'), true);
$glyphIconMap = json_decode((string) file_get_contents($root . '/assets/data/wotlk-glyph-icon-map-335a.json'), true);
$js = (string) file_get_contents($jsPath);
$css = (string) file_get_contents($cssPath);
$view = (string) file_get_contents($viewPath);
$controller = (string) file_get_contents($controllerPath);

$talentCategory = static function (array $talent): string {
    $clean = static function (string $value): string {
        $value = (string) preg_replace('/<[^>]*>/', ' ', $value);
        $value = str_ireplace('&nbsp;', ' ', $value);
        return trim((string) preg_replace('/\\s+/', ' ', $value));
    };
    $descriptions = is_array($talent['descriptions'] ?? null) ? $talent['descriptions'] : [];
    $header = substr($clean((string) ($descriptions[0] ?? '')), 0, 200);
    $hasCost = preg_match('/\\b\\d+(?:\\.\\d+)?\\s*(?:%?\\s*of base mana|mana|rage|energy|runic power)\\b|\\b[1-2]?\\s*(?:blood|frost|unholy)\\b/i', $header) === 1;
    $hasRange = preg_match('/\\b(?:\\d+(?:\\s*-\\s*\\d+)?\\s*yds?\\s*range|melee range|ranged range|enemy:\\s*\\d+\\s*yd range|friendly:\\s*\\d+\\s*yd range)\\b/i', $header) === 1;
    $hasCast = preg_match('/\\b(?:instant(?: cast)?|channeled|[\\d.]+\\s*sec(?:ond)? cast)\\b/i', $header) === 1;
    $hasCooldown = preg_match('/\\b\\d+(?:\\.\\d+)?\\s*(?:sec|second|min|minute)s?\\s*cooldown\\b/i', $header) === 1;
    $hasWeapon = preg_match('/\\brequires (?:melee|ranged|one-handed|two-handed|daggers?|shields?)\\b/i', $header) === 1;
    if (($hasCast && ($hasCost || $hasRange || $hasCooldown || $hasWeapon))
        || ($hasRange && ($hasCost || $hasCooldown))
        || ($hasCost && $hasCooldown)) {
        return 'learn';
    }

    $description = $clean(implode(' ', array_map('strval', $descriptions)));
    $name = (string) ($talent['nameEs'] ?? $talent['name'] ?? '');
    $namedAbility = preg_match('/\\byour\\s+[A-Z][A-Za-z\\x{2019}’()-]*(?:\\s+[A-Z][A-Za-z\\x{2019}’()-]*){0,3}\\s+(?:spell|ability|attacks?|shots?|strikes?|totems?|aura|disease|form|presence)\\b/iu', $description) === 1;
    $abilityAction = preg_match('/\\byour\\s+[A-Z][A-Za-z\\x{2019}’()-]*(?:\\s+[A-Z][A-Za-z\\x{2019}’()-]*){0,3}\\s+(?:does|deals|generates|restores|also|has|gains|reduces|increases|causes|grants|consumes|heals|affects)\\b/iu', $description) === 1;
    $abilityList = preg_match('/\\byour\\s+[A-Z][A-Za-z\\x{2019}’()-]*(?:\\s+[A-Z][A-Za-z\\x{2019}’()-]*){0,2}(?:\\s*,\\s*[A-Z][A-Za-z\\x{2019}’()-]*)*(?:\\s+and\\s+[A-Z][A-Za-z\\x{2019}’()-]*){0,3}\\s+(?:spells?|abilities|attacks?|shots?|strikes?|totems?)\\b/iu', $description) === 1;
    $namedEffect = preg_match('/(?:[Dd]amage|healing|critical strike chance|critical strike damage|mana cost|energy cost|rage cost|cooldown|cast time|duration|range|effectiveness|attack speed|pushback|cost|health)\\b[^.!?]{0,70}\\b(?:done\\s+by|from|of|for|to|on|by)\\s+(?:your\\s+)?[A-Z][A-Za-z\\x{2019}’()-]*(?:\\s+[A-Z][A-Za-z\\x{2019}’()-]*){0,4}\\b/u', $description) === 1;
    if (preg_match('/\\b(mejorad[oa]s?|improved)\\b/i', $name) === 1
        || $namedAbility || $abilityAction || $abilityList || $namedEffect) {
        return 'improve';
    }

    return 'bonus';
};

$findTalent = static function (string $classKey, string $name) use ($data): ?array {
    foreach (($data['classes'][$classKey]['talents'] ?? []) as $talent) {
        if (($talent['nameEs'] ?? '') === $name) return $talent;
    }
    return null;
};

$checks = [
    'view_has_independent_primary_and_secondary_spec_controls' => str_contains($view, 'id="talent-spec-primary"') && str_contains($view, 'id="talent-spec-secondary"'),
    'view_has_build_lock_control' => str_contains($view, 'id="talent-build-lock"'),
    'javascript_keeps_two_independent_specs_per_class' => str_contains($js, 'const specs = {};') && str_contains($js, 'function switchSpec(') && str_contains($js, 'specs[currentClass][activeSpec]'),
    'javascript_blocks_talent_changes_and_resets_when_locked' => str_contains($js, 'function isBuildLocked()') && str_contains($js, 'Esta build está bloqueada'),
    'javascript_shares_both_specs_in_build_link' => str_contains($js, 'p: specs[currentClass]') && str_contains($js, 'q: specs[currentClass]'),
    'javascript_persists_both_specs_locally' => str_contains($js, 'function restoreSpecs()') && str_contains($js, 'function persistSpecs()') && str_contains($js, 'window.localStorage.setItem(storageKey'),
    'javascript_sanitizes_both_shared_specs' => str_contains($js, '[0, 1].forEach((specIndex)'),
    'view_has_glyph_sections_and_picker_for_wotlk_335a' => str_contains($view, 'id="talent-glyph-major"')
        && str_contains($view, 'id="talent-glyph-minor"') && str_contains($view, 'id="talent-glyph-picker"'),
    'controller_versions_the_local_glyph_catalog' => str_contains($controller, 'wotlk-glyph-data-335a-es.json?v='),
    'javascript_enforces_exact_glyph_counts_per_class' => str_contains($js, 'expectedGlyphCounts')
        && str_contains($js, 'groups.major.length !== expected.major')
        && str_contains($js, 'groups.minor.length !== expected.minor'),
    'glyph_catalog_load_errors_are_visible_in_calculator_status' => str_contains($js, 'No se pudo cargar el catálogo local de glifos 3.3.5a:')
        && str_contains($js, 'setStatus(message);'),
    'javascript_validates_property_and_icon_ids_from_the_335a_dbc' => str_contains($js, 'String(glyph.propertyId) !== String(glyph.id)')
        && str_contains($js, 'Number.isInteger(Number(glyph.iconId))'),


    'view_loads_the_local_class_glyph_icon_manifest' => str_contains($view, 'data-glyph-class-icons-url=') 
        && str_contains($controller, 'wotlk-glyph-class-icons.json?v='),
    'all_ten_classes_have_named_major_and_minor_glyph_emblems' => (static function () use ($root, $glyphClassIcons): bool {
        if (($glyphClassIcons['version'] ?? '') !== 'wotlk-3.3.5a' || count($glyphClassIcons['classes'] ?? []) !== 10) return false;
        foreach ($glyphClassIcons['classes'] as $entry) {
            foreach (['majorIcon' => '/^glifo-mayor-[a-z]{1,2}\\.webp$/', 'minorIcon' => '/^glifo-menor-[a-z]{1,2}\\.webp$/'] as $key => $pattern) {
                $file = $entry[$key] ?? '';
                if (!is_string($file) || preg_match($pattern, $file) !== 1
                    || !is_file($root . '/assets/img/calculador-talentos/shared/global/glyphs/' . $file)) return false;
            }
        }
        return true;
    })(),
    'javascript_renders_class_emblems_and_uses_them_for_each_glyph_type' => str_contains($js, 'talent-glyph-class-icons')
        && str_contains($js, 'classIcons.majorIcon, classIcons.minorIcon')
        && str_contains($js, 'classIcons && classIcons.majorIcon')
        && str_contains($js, 'classIcons && classIcons.minorIcon'),
    'css_styles_local_class_glyph_insignia' => str_contains($css, '.talent-glyph-class-icons img'),
    'javascript_keeps_glyphs_independent_per_spec_and_class' => str_contains($js, 'function ensureGlyphSpecs(classKey)')
        && str_contains($js, 'glyphSpecs[currentClass][activeSpec]'),
    'javascript_saves_glyphs_in_local_storage_and_shared_builds' => str_contains($js, 'glyphSpecs,')
        && str_contains($js, 'g: glyphSpecs[currentClass] || []'),
    'glyph_ui_explains_local_class_and_type_emblems' => str_contains($js, 'Cada clase muestra sus emblemas locales para glifos sublimes y menores.'),
    'javascript_clears_glyphs_when_loading_legacy_build_without_glyph_data' => str_contains($js, 'glyphSpecs[currentClass] = Array.isArray(build.g) ? build.g : [')
        && str_contains($js, 'major: [null, null, null], minor: [null, null, null]'),
    'javascript_validates_glyph_type_ids_and_local_icons' => str_contains($js, 'glyph.type !== type')
        && str_contains($js, 'seen.has(id)') && str_contains($js, "glyph.icon.startsWith('/assets/')")
        && str_contains($js, 'Object.keys(data.classes).forEach((classKey) => sanitizeGlyphSpecs(classKey))'),
    'generic_glyph_icon_fallback_is_local_and_available' => is_file($root . '/assets/img/calculador-talentos/shared/global/glyphs/glyph-placeholder.svg')
        && str_contains($js, 'defaultGlyphIcon = \'/assets/img/calculador-talentos/shared/global/glyphs/glyph-placeholder.svg\''),
    'javascript_resolves_class_and_type_emblems_before_optional_client_rune_icons' => str_contains($js, 'glyphClassIconDir')
        && str_contains($js, "glyph.type === 'major'")
        && str_contains($js, 'glyphRuneIconDir')
        && str_contains($js, 'Number(glyph.iconId)') && str_contains($js, "source.replace(/\\.webp$/i, '.png')")
        && str_contains($js, 'image.src = defaultGlyphIcon')
        && str_contains($js, "glyph.icon !== defaultGlyphIcon"),
    'glyph_icon_loader_has_no_external_network_dependencies' => preg_match('~https?://~i', str_replace('http://www.w3.org/2000/svg', '', $js)) !== 1,
    'glyph_calculator_view_and_css_have_no_external_urls' => preg_match('~https?://~i', $view . $css) !== 1,

        'glyph_icon_map_contains_all_21_client_rune_paths' => (static function () use ($glyphData, $glyphIconMap): bool {
        if (($glyphIconMap['version'] ?? '') !== '3.3.5a' || count($glyphIconMap['icons'] ?? []) !== 21) return false;
        $mapped = [];
        foreach ($glyphIconMap['icons'] as $icon) {
            if (!is_numeric($icon['id'] ?? null) || !is_string($icon['clientPath'] ?? null)
                || !str_starts_with($icon['clientPath'], 'Interface\\Spellbook\\UI-Glyph-Rune')) return false;
            $mapped[(string) $icon['id']] = true;
        }
        foreach (($glyphData['classes'] ?? []) as $classInfo) foreach (['major', 'minor'] as $type) foreach (($classInfo[$type] ?? []) as $glyph) {
            if (!isset($mapped[(string) ($glyph['iconId'] ?? '')])) return false;
        }
        return true;
    })(),
    'local_glyph_rune_upload_folder_is_prepared' => is_file($root . '/assets/img/calculador-talentos/shared/global/glyphs/client-runes/README.md')
        && str_contains((string) file_get_contents($root . '/assets/img/calculador-talentos/shared/global/glyphs/client-runes/README.md'), '3098')
        && str_contains((string) file_get_contents($root . '/assets/img/calculador-talentos/shared/global/glyphs/client-runes/README.md'), '3312'),
    'glyph_catalog_has_unique_property_and_item_ids' => (static function () use ($glyphData): bool {
        $propertyIds = $itemIds = [];
        foreach (($glyphData['classes'] ?? []) as $classInfo) foreach (['major', 'minor'] as $type) foreach (($classInfo[$type] ?? []) as $glyph) {
            $propertyId = (string) ($glyph['propertyId'] ?? '');
            $itemId = (string) ($glyph['itemId'] ?? '');
            if ($propertyId === '' || $itemId === '' || isset($propertyIds[$propertyId]) || isset($itemIds[$itemId])) return false;
            $propertyIds[$propertyId] = $itemIds[$itemId] = true;
        }
        return count($propertyIds) === 344 && count($itemIds) === 344;
    })(),
'glyph_catalog_excludes_unavailable_penguin_bear_cub_and_removed_envenom_glyphs' => (static function () use ($glyphData): bool {
        foreach (($glyphData['classes'] ?? []) as $classInfo) foreach (['major', 'minor'] as $type) foreach (($classInfo[$type] ?? []) as $glyph) {
            if (in_array((string) ($glyph['itemId'] ?? ''), ['43361', '43362', '45908'], true)) return false;
        }
        return true;
    })(),
    'glyph_catalog_contains_344_wotlk_335a_records_in_all_ten_classes' => (static function () use ($glyphData, $root): bool {
        if (($glyphData['version'] ?? '') !== '3.3.5a' || count($glyphData['classes'] ?? []) !== 10) return false;
        $expected = [
            'Warrior' => [27, 7], 'Paladin' => [28, 6], 'Hunter' => [27, 6], 'Rogue' => [28, 6],
            'Priest' => [27, 6], 'Deathknight' => [27, 6], 'Shaman' => [28, 7], 'Mage' => [29, 6],
            'Warlock' => [29, 6], 'Druid' => [31, 7],
        ];
        foreach ($expected as $class => [$majorCount, $minorCount]) {
            $groups = $glyphData['classes'][$class] ?? null;
            if (!is_array($groups) || count($groups['major'] ?? []) !== $majorCount || count($groups['minor'] ?? []) !== $minorCount) return false;
        }
        $total = 0;
        foreach ($glyphData['classes'] as $classInfo) {
            if (!is_array($classInfo['major'] ?? null) || !is_array($classInfo['minor'] ?? null)
                || count($classInfo['major']) === 0 || count($classInfo['minor']) === 0) return false;
            foreach (['major' => $classInfo['major'], 'minor' => $classInfo['minor']] as $type => $glyphs) {
                foreach ($glyphs as $glyph) {
                    if (($glyph['type'] ?? '') !== $type || empty($glyph['id']) || empty($glyph['itemId'])
                        || empty($glyph['spellId']) || empty($glyph['propertyId']) || !is_numeric($glyph['iconId'] ?? null)
                        || !is_numeric($glyph['itemId']) || !is_numeric($glyph['spellId'])
                        || (int) $glyph['propertyId'] > 911 || (int) $glyph['itemId'] > 100000 || (int) $glyph['spellId'] > 100000
                        || (string) $glyph['id'] !== (string) $glyph['propertyId'] || empty($glyph['nameEs'])
                        || empty($glyph['effectEs']) || ($glyph['icon'] ?? '') !== '/assets/img/calculador-talentos/shared/global/glyphs/glyph-placeholder.svg'
                        || !is_file($root . $glyph['icon'])) return false;
                    $total++;
                }
            }
        }
        return $total === 344;
    })(),
    'javascript_respects_level_unlocks_and_build_lock_for_glyph_slots' => str_contains($js, 'const levels = { major: [15, 30, 80], minor: [15, 50, 70] }')
        && str_contains($js, 'locked || !glyphCatalog || isBuildLocked()'),
    'selected_glyph_in_locked_slot_shows_its_unlock_level' => str_contains($js, "Se desbloquea al nivel ' + requiredLevel"),
    'javascript_allows_glyph_removal_and_persists_changes' => str_contains($js, 'data-glyph-remove')
        && str_contains($js, 'persistSpecs();') && str_contains($js, 'function chooseGlyph(id)'),
    'glyph_picker_closes_with_escape_key' => str_contains($js, "event.key === 'Escape'") && str_contains($js, 'closeGlyphPicker();'),
    'glyph_picker_traps_tab_focus_inside_dialog' => str_contains($js, "event.key === 'Tab'")
        && str_contains($js, 'document.activeElement === first') && str_contains($js, 'document.activeElement === last'),

    'glyph_picker_sorts_options_in_spanish' => str_contains($js, "filtered.sort((a, b) => a.nameEs.localeCompare(b.nameEs, 'es'))"),
    'glyph_search_ignores_spanish_accent_marks' => str_contains($js, "normalize('NFD').replace(/[\\u0300-\\u036f]/g, '')"),
    'glyph_selector_prevents_duplicate_glyphs_across_slots' => str_contains($js, 'const used = [...state.major, ...state.minor]')
        && str_contains($js, 'some((chosen) => String(chosen) === String(glyph.id))'),
    'glyph_picker_can_keep_the_current_slot_selection' => str_contains($js, 'if (String(currentId) === String(glyph.id)) { closeGlyphPicker(); return; }'),
    'glyph_picker_restores_keyboard_focus_to_the_slot' => str_contains($js, 'function closeGlyphPicker(restoreFocus = true)')
        && str_contains($js, 'if (trigger && !trigger.disabled) trigger.focus();'),
    'glyph_removal_restores_keyboard_focus_to_the_slot' => str_contains($js, 'const slotButton = $(containerId).querySelector(')
        && str_contains($js, 'if (slotButton && !slotButton.disabled) slotButton.focus();'),
    'css_styles_glyph_slots_and_responsive_picker' => str_contains($css, '.talent-glyph-slot')
        && str_contains($css, '.talent-glyph-picker-dialog') && str_contains($css, '.talent-glyph-options'),
    'glyph_controls_have_visible_keyboard_focus' => str_contains($css, '.talent-glyph-option:focus-visible')
        && str_contains($css, '.talent-glyph-slot-button:focus-visible'),
    'css_styles_spec_switcher_and_locked_state' => str_contains($css, '.talent-spec-controls') && str_contains($css, '.talent-lock-button.is-locked'),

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
    'javascript_separates_learned_improved_and_bonus_effects' => str_contains($js, 'function classifyTalent(talent)')
        && str_contains($js, "return 'learn';") && str_contains($js, "return 'improve';")
        && str_contains($js, "return 'bonus';"),
    'summary_has_three_explanatory_effect_categories' => str_contains($js, 'Habilidades que aprende')
        && str_contains($js, 'Habilidades que mejora') && str_contains($js, 'Bonificaciones que recibe'),
    'all_829_talents_receive_one_effect_category' => (static function () use ($data, $talentCategory): bool {
        $count = 0;
        foreach (($data['classes'] ?? []) as $classInfo) foreach (($classInfo['talents'] ?? []) as $talent) {
            if (!in_array($talentCategory($talent), ['learn', 'improve', 'bonus'], true)) return false;
            $count++;
        }
        return $count === 829;
    })(),
    'active_skill_fixture_exists' => $findTalent('Mage', 'Piroexplosión') !== null,
    'classifies_new_active_skill_as_learned' => $findTalent('Mage', 'Piroexplosión') !== null
        && $talentCategory($findTalent('Mage', 'Piroexplosión')) === 'learn',
    'classifies_existing_ability_upgrade_as_improvement' => ($findTalent('Deathknight', 'Golpe de la Muerte mejorado') !== null)
        && $talentCategory($findTalent('Deathknight', 'Golpe de la Muerte mejorado')) === 'improve',
    'classifies_passive_stat_talent_as_bonus' => ($findTalent('Deathknight', 'Veterano de la Tercera Guerra') !== null)
        && $talentCategory($findTalent('Deathknight', 'Veterano de la Tercera Guerra')) === 'bonus',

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
    'javascript_summarizes_selected_talents_by_category_tree_and_rank' => str_contains($js, 'function renderBenefits()')
        && str_contains($js, 'selectedTalents')
        && str_contains($js, 'localizedDescriptions(talent)')
        && str_contains($js, 'Rango ')
        && str_contains($js, 'talent-benefit-category-')
        && str_contains($js, 'classifyTalent(talent)'),
    'javascript_refreshes_benefits_after_each_build_change' => str_contains($js, 'renderBenefits();')
        && str_contains($js, 'function updateSummary()'),
    'css_styles_responsive_character_benefits_summary' => str_contains($css, '.talent-benefits-grid')
        && str_contains($css, '.talent-benefit-item')
        && str_contains($css, '@media(max-width:900px)'),
    'css_styles_three_distinct_effect_categories' => str_contains($css, '.talent-benefits-categories')
        && str_contains($css, '.talent-benefit-category-learn')
        && str_contains($css, '.talent-benefit-category-improve')
        && str_contains($css, '.talent-benefit-category-bonus'),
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
