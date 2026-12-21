<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$players = (string) file_get_contents($root . '/jugadores.php');
$location = (string) file_get_contents($root . '/app/Support/CharacterLocation.php');
$view = (string) file_get_contents($root . '/app/Views/online/index.php');
$css = (string) file_get_contents($root . '/assets/css/online-players.css');

$checks = [
    'online_query_reads_character_zone_and_map' => str_contains($players, 'c.zone AS zone_id')
        && str_contains($players, 'c.map AS map_id'),
    'location_uses_exact_table_name_lookup' => str_contains($location, 'information_schema.TABLES')
        && str_contains($location, 'TABLE_NAME = ?')
        && !str_contains($location, 'SHOW TABLES LIKE'),
    'location_uses_area_table_for_zone_names' => str_contains($location, "'areatable_dbc'")
        && str_contains($location, 'AreaName_Lang_esES'),
    'location_prefers_spanish_map_names' => str_contains($location, "'map_dbc'")
        && str_contains($location, 'MapName_Lang_esES'),
    'location_resolver_has_safe_fallbacks' => str_contains($location, 'Ubicación no disponible')
        && str_contains($location, 'Zona #'),
    'missing_world_data_does_not_break_online_list' => str_contains($location, 'catch (Throwable $exception)')
        && str_contains($location, 'must not hide online players'),
    'online_table_displays_location_column' => str_contains($view, "<th><?= 'Ubicación' ?></th>")
        && str_contains($view, 'location_name'),
    'mobile_layout_preserves_location_column' => str_contains($css, 'online-table th:nth-child(4),.online-table td:nth-child(4)')
        && str_contains($css, 'online-table th:nth-child(6),.online-table td:nth-child(6)'),
];

$failed = array_keys(array_filter($checks, static fn(bool $passed): bool => !$passed));
foreach ($checks as $name => $passed) {
    echo ($passed ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
}
if ($failed !== []) {
    echo 'Failed checks: ' . implode(', ', $failed) . PHP_EOL;
    exit(1);
}
echo 'OK: online player locations checks passed.' . PHP_EOL;
