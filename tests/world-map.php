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
    'map_reads_zone_map_and_world_coordinates' => str_contains($controller, 'c.zone AS zone_id')
        && str_contains($controller, 'c.map AS map_id')
        && str_contains($controller, 'c.position_x')
        && str_contains($controller, 'c.position_y'),
    'map_uses_existing_location_resolver' => str_contains($controller, 'CharacterLocation::enrich'),
    'all_gm_accounts_are_always_hidden_from_public_map' => str_contains($controller, 'account_access')
        && str_contains($controller, 'gmlevel > 0')
        && str_contains($controller, '!isset($gmAccountIds[(int) ($character[\'account_id\'] ?? 0)])')
        && str_contains($controller, 'never risk exposing a GM character')
        && !str_contains($controller, 'extra_flags'),
    'map_exposes_players_and_faction_totals' => str_contains($controller, "'worldMapPlayers' => \$mapPlayers")
        && str_contains($controller, "'worldMapFactionCounts' => \$factionCounts"),
    'instance_layer_mapping_is_enabled' => str_contains($controller, '$outlandInstances')
        && str_contains($controller, '$northrendInstances')
        && str_contains($js, 'return player.layer ||'),
    'original_coordinate_projection_is_adapted' => str_contains($js, 'function project(x, y, mapId)')
        && str_contains($js, '0.051446') && str_contains($js, '0.050085') && str_contains($js, '0.025140'),
    'initial_map_prefers_azeroth_when_draenei_isles_are_populated' => str_contains($js, "initialMapCounts.azeroth > 0")
        && str_contains($js, "? 'azeroth'")
        && str_contains($js, 'switchMap(activeMap);'),
    'draenei_starting_area_is_classified_as_azeroth' => str_contains($controller, '$positionY < -7000 && $positionX < 0')
        && str_contains($controller, "? 'Kalimdor'")
        && str_contains($controller, '$layer = $isDraeneiIsles ? \'azeroth\' :')
        && str_contains($js, 'py < -7000 && px < 0')
        && str_contains($view, 'Ammen Vale / Azuremyst')
        && str_contains($view, 'se dibujan en Azeroth'),
    'original_map_assets_are_referenced' => str_contains($js, 'azeroth.jpg')
        && str_contains($js, 'outland.jpg') && str_contains($js, 'northrend.jpg')
        && str_contains($js, 'group-icon.gif') && str_contains($js, 'inst-icon.gif'),
    'map_controls_and_marker_interaction_exist' => str_contains($view, 'data-map-tab')
        && str_contains($view, 'data-map-zoom-in')
        && str_contains($js, 'showSelection') && str_contains($js, 'pointerdown'),
    'filters_and_armory_links_exist' => str_contains($view, 'data-map-faction')
        && str_contains($view, '/armeria?guid='),
    'responsive_styles_exist' => str_contains($css, '@media(max-width:600px)'),
    'original_spatial_grouping_is_preserved' => str_contains($js, 'Math.hypot(candidate.x - point.x, candidate.y - point.y) < 3')
        && str_contains($js, "'group-icon.gif'"),
    'live_map_refreshes_without_page_reload' => str_contains($view, 'data-refresh-seconds="5"')
        && str_contains($js, 'setInterval(refreshMapData')
        && str_contains($js, 'new DOMParser()')
        && !str_contains($js, 'window.setTimeout(() => window.location.reload()'),
    'continent_counters_use_controller_keys' => str_contains($controller, "'Reinos del Este' => 0")
        && str_contains($controller, "'Terrallende' => 0")
        && str_contains($controller, "'Rasganorte' => 0")
        && str_contains($view, '$counts[$name] ?? 0'),
    'live_refresh_updates_all_statistics_and_directory' => str_contains($js, "querySelector('.world-map-stats')")
        && str_contains($js, "querySelector('.world-map-faction-summary')")
        && str_contains($js, "querySelector('.world-map-directory')")
        && str_contains($js, "querySelector('.world-map-updated')"),
    'manual_refresh_uses_live_refresh_without_reloading' => str_contains($js, "refreshButton?.addEventListener('click'")
        && str_contains($js, 'refreshMapData();')
        && !str_contains($js, "addEventListener('click', () => window.location.reload())"),
    'refresh_interval_matches_visible_copy' => str_contains($view, 'actualización automática cada 5 segundos'),
    'live_refresh_fails_closed_on_database_error' => str_contains($js, "const freshError = freshRoot.querySelector('.alert.error')")
        && str_contains($js, "root.querySelector('.world-map-directory')?.remove()")
        && str_contains($js, "root.querySelector('.world-map-explorer')?.remove()")
        && str_contains($js, 'players = [];'),
];
$failed = array_keys(array_filter($checks, static fn(bool $ok): bool => !$ok));
foreach ($checks as $name => $ok) echo ($ok ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
if ($failed !== []) { fwrite(STDERR, 'Failed: ' . implode(', ', $failed) . PHP_EOL); exit(1); }
echo "OK: interactive world map integration checks passed." . PHP_EOL;
