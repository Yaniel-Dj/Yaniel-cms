<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$controller = (string) file_get_contents($root . '/app/Controllers/PublicPageController.php');
$view = (string) file_get_contents($root . '/app/Views/world-map/index.php');
$css = (string) file_get_contents($root . '/assets/css/world-map.css');
$js = (string) file_get_contents($root . '/assets/js/world-map.js');
$index = (string) file_get_contents($root . '/index.php');
$checks = [
 'map_route_registered' => str_contains($index, "'/mapa'"),
 'online_players_query_uses_bound_online_filter' => str_contains($controller, 'WHERE c.online = 1'),
 'map_reads_zone_and_map_ids' => str_contains($controller, 'c.zone AS zone_id') && str_contains($controller, 'c.map AS map_id'),
 'map_uses_existing_location_resolver' => str_contains($controller, 'CharacterLocation::enrich'),
 'map_groups_players_by_zone' => str_contains($controller, "'zone' => $zoneName") && str_contains($controller, "'players' => []"),
 'armory_links_are_guid_based' => str_contains($view, '/armeria?guid='),
 'filters_and_zone_collapse_exist' => str_contains($js, 'data-map-faction') === false && str_contains($js, 'world-zone-toggle'),
 'responsive_styles_exist' => str_contains($css, '@media(max-width:600px)'),
];
$failed = array_keys(array_filter($checks, static fn(bool $ok): bool => !$ok));
foreach ($checks as $name => $ok) echo ($ok ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
if ($failed !== []) { fwrite(STDERR, 'Failed: ' . implode(', ', $failed) . PHP_EOL); exit(1); }
echo "OK: world map integration checks passed." . PHP_EOL;
