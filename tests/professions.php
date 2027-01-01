<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$model = file_get_contents($root . '/app/Models/ProfessionRepository.php');
$controller = file_get_contents($root . '/app/Controllers/ProfessionsController.php');
$view = file_get_contents($root . '/app/Views/professions/index.php');
$router = file_get_contents($root . '/index.php');
$layout = file_get_contents($root . '/app/Views/layouts/main.php');
$css = file_get_contents($root . '/assets/css/professions.css');

$checks = [
    'reads_local_character_profession_skills' => str_contains($model, 'FROM character_skills') && str_contains($model, 'Database::connection(\'characters\')'),
    'uses_skill_value_and_maximum' => str_contains($model, 'value AS skill_value') && str_contains($model, '`max` AS skill_max'),
    'max_column_sql_identifier_has_no_literal_backslashes' => !str_contains($model, '\\`max\\`'),
    'uses_wotlk_primary_and_secondary_professions' => str_contains($model, '171 =>') && str_contains($model, '773 =>') && str_contains($model, '129 =>') && str_contains($model, '356 =>'),
    'directory_returns_one_row_per_character' => str_contains($model, 'COUNT(DISTINCT cs.skill) AS profession_count') && str_contains($model, 'GROUP BY c.guid'),
    'filters_unique_character_search_with_prepared_parameters' => str_contains($model, 'countCharacters(') && str_contains($model, '$stmt->execute($params)'),
    'loads_selected_character_sheet' => str_contains($model, 'public function findCharacter(int $guid)') && str_contains($model, 'public function skillsForCharacter(int $guid)'),
    'profile_query_loads_all_skills_and_ignores_directory_filters' => str_contains($model, 'WHERE guid = ? AND skill IN ({$placeholders}) AND value > 0'),
    'controller_switches_to_character_detail' => str_contains($controller, '$selectedGuid > 0') && str_contains($controller, '$repository->skillsForCharacter($selectedGuid)'),
    'controller_uses_armory_styles' => str_contains($controller, "'/assets/css/armory.css'"),
    'route_registered' => str_contains($router, "'/profesiones', [\$professions, 'index']"),
    'navigation_link_present' => str_contains($layout, 'href="/profesiones"') && str_contains($layout, '<span>Profesiones</span>'),
    'character_cards_open_profession_profile' => str_contains($view, 'href="/profesiones?<?= http_build_query($listQuery + [\'guid\' => (int) $row[\'guid\']]) ?>"'),
    'profile_links_to_armory' => str_contains($view, 'href="/armeria?guid='),
    'detail_shows_primary_and_secondary_groups' => str_contains($view, 'Profesiones principales') && str_contains($view, 'Profesiones secundarias'),
    'profile_uses_original_profession_cards' => str_contains($view, 'profession-card profession-profile-card') && str_contains($view, 'profession-rank') && str_contains($view, '$skillValue ?> / <?= $skillMax'),
    'profile_shows_skill_progress_and_percent' => str_contains($view, 'profession-progress') && str_contains($view, '$progress ?>%'),
    'cards_and_profile_styles_are_responsive' => str_contains($css, '.profession-directory-card') && str_contains($css, '.profession-profile-card') && str_contains($css, '@media(max-width:520px)'),
    'character_profession_cards_render_local_icons' => str_contains($view, '$professionIconFiles = [') && str_contains($view, 'class="profession-icon-image"') && str_contains($view, '/assets/img/profesiones/') && str_contains($view, 'Http::escape($professionIconFile)'),
    'all_fourteen_wotlk_professions_have_an_icon_mapping' => ["171 => 'IMG_3899.webp'","164 => 'IMG_3900.webp'","165 => 'IMG_3911.jpeg'","202 => 'IMG_3902.webp'","197 => 'IMG_3906.webp'","333 => 'encantamiento.svg'","755 => 'IMG_3905.webp'","773 => 'IMG_3901.webp'","182 => 'IMG_3903.webp'","186 => 'IMG_3904.webp'","393 => 'IMG_3912.jpeg'","185 => 'IMG_3907.webp'","356 => 'IMG_3909.webp'","129 => 'IMG_3908.webp'"] === array_values(array_filter(["171 => 'IMG_3899.webp'","164 => 'IMG_3900.webp'","165 => 'IMG_3911.jpeg'","202 => 'IMG_3902.webp'","197 => 'IMG_3906.webp'","333 => 'encantamiento.svg'","755 => 'IMG_3905.webp'","773 => 'IMG_3901.webp'","182 => 'IMG_3903.webp'","186 => 'IMG_3904.webp'","393 => 'IMG_3912.jpeg'","185 => 'IMG_3907.webp'","356 => 'IMG_3909.webp'","129 => 'IMG_3908.webp'"], static fn(string $mapping): bool => str_contains($view, $mapping))) && is_file($root . '/assets/img/profesiones/encantamiento.svg'),
    'profession_icon_styles_are_responsive' => str_contains($css, '.profession-name-wrap') && str_contains($css, '.profession-icon-image'),
];

foreach ($checks as $name => $passed) echo ($passed ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
if (in_array(false, $checks, true)) exit(1);
echo 'OK: professions character-directory checks passed.' . PHP_EOL;
