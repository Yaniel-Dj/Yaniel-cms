<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$players = (string) file_get_contents($root . '/jugadores.php');
$location = (string) file_get_contents($root . '/app/Support/CharacterLocation.php');
$view = (string) file_get_contents($root . '/app/Views/online/index.php');
$css = (string) file_get_contents($root . '/assets/css/online-players.css');
$siteJs = (string) file_get_contents($root . '/assets/js/site.js');
$rows = (string) file_get_contents($root . '/app/Views/online/rows.php');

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
    'online_page_refreshes_every_ten_seconds' => str_contains($view, 'data-refresh-seconds="10"')
        && str_contains($view, 'data-refresh-url="/jugadores.php?format=json"')
        && str_contains($view, 'Se actualiza cada 10 segundos'),
    'online_refresh_uses_json_and_updates_only_the_rows' => str_contains($players, "($_GET['format'] ?? '') === 'json'")
        && str_contains($players, "'rowsHtml' =>")
        && str_contains($siteJs, 'fetch(endpoint')
        && str_contains($siteJs, 'rowsNode.innerHTML')
        && !str_contains($siteJs, "const seconds = Math.max(15, Number.parseInt(page.dataset.refreshSeconds || '30'"),
    'online_json_endpoint_disables_http_caching' => str_contains($players, "Cache-Control: no-store, no-cache")
        && str_contains($players, 'application/json; charset=UTF-8'),
    'online_rows_are_shared_by_html_and_json_views' => str_contains($view, "require __DIR__ . '/rows.php'")
        && str_contains($rows, 'CharacterIcons::avatar')
        && str_contains($rows, 'CharacterIcons::identity'),
    'online_location_names_are_cached_between_polls' => str_contains($location, 'NAME_CACHE_TTL_SECONDS = 43200')
        && str_contains($location, 'readNamesCache')
        && str_contains($location, 'writeNamesCache')
        && str_contains($location, 'Do not cache a connection failure'),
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
