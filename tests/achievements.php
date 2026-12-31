<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$repository = (string) file_get_contents($root . '/app/Models/AchievementsRepository.php');
$controller = (string) file_get_contents($root . '/app/Controllers/AchievementsController.php');
$router = (string) file_get_contents($root . '/index.php');
$layout = (string) file_get_contents($root . '/app/Views/layouts/main.php');
$view = (string) file_get_contents($root . '/app/Views/achievements/index.php');
$armoryCharacter = (string) file_get_contents($root . '/app/Views/armory/partials/character.php');
$workflow = (string) file_get_contents($root . '/.github/workflows/php-checks.yml');

$checks = [
    'controller_registered' => str_contains($router, 'AchievementsController') && str_contains($router, 'new AchievementsController()'),
    'public_route_exists' => str_contains($router, "'/logros'"),
    'navigation_link_exists' => str_contains($layout, 'href="/logros"') && str_contains($layout, '<span>Logros</span>'),
    'reads_real_completed_achievements' => str_contains($repository, 'character_achievement') && str_contains($repository, 'total_points'),
    'supports_original_points_table_and_dbc_fallback' => str_contains($repository, "foreach (['achievement', 'achievement_dbc'] as " . '$table' . ")"),
    'validates_wotlk_class_ids' => str_contains($repository, '[1, 2, 3, 4, 5, 6, 7, 8, 9, 11]'),
    'supports_faction_filters' => str_contains($repository, 'ranked.race IN (1,3,4,7,11)') && str_contains($repository, 'ranked.race IN (2,5,6,8,10)'),
    'uses_prepared_filters_and_pagination' => str_contains($repository, 'ranked.name LIKE ?') && str_contains($repository, 'LIMIT ? OFFSET ?'),
    'marks_dbc_fallback_as_incomplete' => str_contains($repository, "'complete' => " . '$table' . " === 'achievement'") && str_contains($view, "sourceInfo['complete']"),
    'uses_local_class_and_race_icons' => str_contains($view, 'CharacterIcons::classOnly') && str_contains($view, 'CharacterIcons::raceOnly'),
    'links_to_armory' => str_contains($view, '/armeria?guid='),
    'detail_route_accepts_character_guid' => str_contains($controller, "\$_GET['guid']") && str_contains($controller, 'showCharacterAchievements'),
    'loads_character_achievement_history' => str_contains($repository, 'function characterAchievements') && str_contains($repository, 'function characterAchievementCount'),
    'reads_earned_timestamp_from_character_achievement' => str_contains($repository, "'date'") && str_contains($repository, 'AS earned_at'),
    'reads_spanish_achievement_titles_from_world_catalog' => str_contains($repository, 'title_lang_eses') && str_contains($repository, 'title_lang_esmx'),
    'supports_local_wotlk_achievement_dbc' => str_contains($repository, 'assets/data/achievements/Achievement.dbc') && str_contains($repository, 'recordSize') && str_contains($repository, '!== 248'),
    'renders_achievement_names_and_earned_dates' => str_contains($view, 'achievements-earned-name') && str_contains($view, 'Fecha obtenida') && str_contains($view, "date('d/m/Y H:i'"),
    'armory_tab_opens_exact_character_achievements' => str_contains($armoryCharacter, '/logros?guid=') && !str_contains($armoryCharacter, '/logros?search='),
    'regression_test_runs_in_workflow' => str_contains($workflow, 'php tests/achievements.php'),
];

$failed = array_keys(array_filter($checks, static fn(bool $passed): bool => !$passed));
foreach ($checks as $name => $passed) {
    echo ($passed ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
}
if ($failed !== []) {
    echo 'Failed: ' . implode(', ', $failed) . PHP_EOL;
    exit(1);
}
echo "OK: achievements leaderboard, character history, localized names and earned dates.".PHP_EOL;
