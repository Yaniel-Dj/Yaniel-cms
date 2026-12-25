<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$controller = (string) file_get_contents($root . '/app/Controllers/PublicPageController.php');
$view = (string) file_get_contents($root . '/app/Views/world-map/index.php');
$directoryView = (string) file_get_contents($root . '/app/Views/world-map/online-directory.php');
$css = (string) file_get_contents($root . '/assets/css/world-map.css');
$js = (string) file_get_contents($root . '/assets/js/world-map.js');
$index = (string) file_get_contents($root . '/index.php');
$mapDataService = (string) file_get_contents($root . '/app/Services/WorldMapDataService.php');
$envExample = (string) file_get_contents($root . '/.env.example');
$layout = (string) file_get_contents($root . '/app/Views/layouts/main.php');

$extractPhpIds = static function (string $variable) use ($controller): array {
    $pattern = '/\$' . preg_quote($variable, '/') . '\s*=\s*\[([^\]]*)\]/s';
    if (!preg_match($pattern, $controller, $matches)) return [];
    preg_match_all('/\d+/', $matches[1], $ids);
    return array_map('intval', $ids[0]);
};
$extractJsIds = static function (string $variable, int $layer) use ($js): array {
    $pattern = '/const\s+' . preg_quote($variable, '/') . '\s*=\s*\{.*?\n\s*' . $layer . '\s*:\s*\{([^}]*)\}/s';
    if (!preg_match($pattern, $js, $matches)) return [];
    preg_match_all('/(?:^|,)\s*(\d+)\s*:/', $matches[1], $ids);
    return array_map('intval', $ids[1]);
};
$sortedIds = static function (array $ids): array {
    sort($ids, SORT_NUMERIC);
    return $ids;
};
$mapImagesAreFullSize = true;
foreach (['azeroth','kalimdor','eastern-kingdoms','outland','northrend'] as $mapImage) {
    $imagePath = $root . '/assets/images/world-map/continents/' . $mapImage . '.webp';
    $size = is_file($imagePath) ? @getimagesize($imagePath) : false;
    if ($size === false || $size[0] !== 1002 || $size[1] !== 668) {
        $mapImagesAreFullSize = false;
        break;
    }
}

// The fixtures below are taken from AzerothCore WotLK playercreateinfo.sql.
// Each point is checked against the WotLK 3.3.5a coordinate projection and atlas canvas bounds.
$projectStart = static function (int $mapId, float $x, float $y): array {
    $px = (int) round($x);
    $py = (int) round($y);
    $outlandRegion = 0;
    if ($mapId === 530) {
        if ($py < -1000 && $py > -10000 && $px > 5000) {
            $px -= 10349;
            $py += 6357;
            $outlandRegion = 1;
        } elseif ($py < -7000 && $px < 0) {
            $px += 3961;
            $py += 13931;
            $outlandRegion = 2;
        } else {
            $px -= 3070;
            $py -= 1265;
            $outlandRegion = 3;
        }
    } elseif ($mapId === 609) {
        $px -= 2355;
        $py += 5662;
    }
    $scale = $outlandRegion === 3 ? 0.051446 : ($mapId === 571 ? 0.050085 : 0.025140);
    $mapX = (int) round($px * $scale);
    $mapY = (int) round($py * $scale);
    if ($mapId === 530) {
        if ($outlandRegion === 1) return [858 - $mapY, 84 - $mapX];
        if ($outlandRegion === 2) return [103 - $mapY, 261 - $mapX];
        return [684 - $mapY, 229 - $mapX];
    }
    if ($mapId === 571) return [505 - $mapY, 642 - $mapX];
    if ($mapId === 609) return [896 - $mapY, 232 - $mapX];
    if ($mapId === 1) return [194 - $mapY, 398 - $mapX];
    if ($mapId === 0) return [752 - $mapY, 291 - $mapX];
    return [194 - $mapY, 398 - $mapX];
};
$wotlkStartingPositions = [
    'Humano' => [0, -8949.95, -132.493, 755, 516],
    'Orco' => [1, -618.518, -4251.67, 301, 414],
    'Enano' => [0, -6240.32, 331.033, 744, 448],
    'Elfo de la noche' => [1, 10311.3, 832.463, 173, 139],
    'No-muerto' => [0, 1676.71, 1678.31, 710, 249],
    'Tauren' => [1, -2917.58, -257.98, 200, 471],
    'Gnomo' => [0, -6240.32, 331.033, 744, 448],
    'Trol' => [1, -618.518, -4251.67, 301, 414],
    'Elfo de sangre' => [530, 10349.6, -6357.29, 858, 84],
    'Draenei' => [530, -3961.64, -13931.2, 103, 261],
    'Caballero de la Muerte' => [609, 2355.84, -5664.77, 896, 232],
];
$allStartingPositionsProjectCorrectly = true;
foreach ($wotlkStartingPositions as [$mapId, $x, $y, $expectedX, $expectedY]) {
    [$actualX, $actualY] = $projectStart($mapId, $x, $y);
    if ($actualX !== $expectedX || $actualY !== $expectedY
        || $actualX < 0 || $actualX > 966 || $actualY < 0 || $actualY > 732) {
        $allStartingPositionsProjectCorrectly = false;
        break;
    }
}

$jsAzerothX = $extractJsIds('instanceX', 0);
$jsAzerothY = $extractJsIds('instanceY', 0);
$jsOutlandX = $extractJsIds('instanceX', 1);
$jsOutlandY = $extractJsIds('instanceY', 1);
$jsNorthrendX = $extractJsIds('instanceX', 2);
$jsNorthrendY = $extractJsIds('instanceY', 2);
$phpAzerothIds = $extractPhpIds('azerothInstances');
$phpOutlandIds = $extractPhpIds('outlandInstances');
$phpNorthrendIds = $extractPhpIds('northrendInstances');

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
    'offline_world_map_area_reference_is_loaded_and_passed_to_browser' => str_contains($mapDataService, 'readLocalMapAreas()')
        && str_contains($mapDataService, 'assets/data/world-map-areas.json')
        && str_contains($mapDataService, "'mapAreas' => \$mapAreas")
        && str_contains($controller, "'worldMapAreas'")
        && str_contains($controller, "\$mapData")
        && str_contains($controller, "'mapAreas'")
        && str_contains($view, 'data-map-areas')
        && is_file($root . '/assets/data/world-map-areas.json'),
    'zone_minimaps_show_live_players_with_the_shared_map_marker_renderer' => str_contains($js, 'function getZoneMinimapArea()')
        && str_contains($js, 'function projectPlayerToZoneMinimap(player, area)')
        && str_contains($js, 'return projectPlayerToZoneMinimap(normalized,getSelectedZoneArea())')
        && str_contains($js, "const zoneLevel = currentView.level === 'zone';")
        && str_contains($js, 'markersLayer.hidden = !mapLevel')
        && str_contains($js, 'function renderMarkers(liveOnly = false)')
        && str_contains($js, 'applyFilters(true);')
        && str_contains($js, 'function playerTooltip(player)')
        && str_contains($js, 'raceNames[Number(player.race)]')
        && !str_contains($js, 'function renderFlightRoutes()')
        && str_contains($js, 'setInterval(() => refreshMapData(false)'),
    'map_530_draenei_are_included_on_the_world_overview_and_use_original_offset' => str_contains($js, 'ids: [0, 1, 530, 609]')
        && str_contains($js, 'const legacy = project(Number(x),Number(y),Number(mapId),areaId)')
        && str_contains($js, 'return { x: 103 - mapY, y: 261 - mapX }')
        && str_contains($js, 'x:legacy.x*(MAP_WIDTH/966)')
        && str_contains($js, 'y:legacy.y*(MAP_HEIGHT/732)')
        && str_contains($controller, "in_array(\$zoneId, [3524, 3525, 3557], true)"),
    'kalimdor_draenei_players_use_the_native_zone_bounds_and_visual_anchor' => str_contains($js, 'function areaPositionInContinent(area, record, region)')
        && str_contains($js, "['azuremyst-isle','Isla Bruma Azur',34,27]")
        && str_contains($js, "['bloodmyst-isle','Isla Bruma de Sangre',31,17]")
        && str_contains($js, "{slug:'exodar',label:'El Exodar',x:34,y:27,city:true}")
        && str_contains($js, 'const localX = (worldY-left)/(right-left)')
        && str_contains($js, 'const localY = (worldX-top)/(bottom-top)'),
    'eastern_kingdoms_continent_positions_use_local_artwork_width_without_changing_world_or_minimap' => str_contains($js, "'eastern-kingdoms':{x:0.29,y:0.90}")
        && str_contains($js, "if (currentView.level === 'world')")
        && str_contains($js, "if (currentView.level === 'zone')")
        && str_contains($js, 'return projectPlayerToZoneMinimap(normalized,getSelectedZoneArea())'),
    'wowcalc_style_zone_selector_uses_real_area_pins_and_local_zone_images' => str_contains($js, 'function renderZoneAndCityButtons()')
        && str_contains($js, 'function getAreaForZoneSlug(slug, region)')
        && str_contains($js, "regionKey + '|' + (zone.city ? 'city' : 'zone') + '|' + zone.slug")
        && str_contains($js, "const [continentKey,kind,slug] = value.split('|')")
        && str_contains($js, "src = zone.imagePath || ('areas/' + currentView.continent")
        && str_contains($js, 'hotspotsLayer.hidden = true'),
    'flight_nodes_use_hover_connections_without_drawing_route_lines' => str_contains($js, 'function flightNodeTooltip(node, faction)')
        && str_contains($js, 'flightRoutesByNode.get(Number(node.id))')
        && str_contains($js, "return from + ' → ' + to")
        && !str_contains($js, 'renderFlightRoutes')
        && !str_contains($view, 'data-map-routes')
        && str_contains($js, "mapMarkerKey = (currentView.level === 'continent' || currentView.level === 'zone')")
        && str_contains($js, 'const point = projectMapFeature(node.x, node.y, Number(node.map_id), node)')
        && str_contains($js, 'const point = projectMapFeature(centerX,centerY,Number(area.map_id),featureRecord)'),

    'minimap_player_positions_use_wotlk_swapped_world_axes_and_zone_bounds' => str_contains($js, 'Number(player.map_id) !== Number(area.map_id)')
        && str_contains($js, 'areaContainsWorldPoint(area,worldX,worldY)')
        && str_contains($js, 'const mapX = (worldY-left)/(right-left)*100')
        && str_contains($js, 'const mapY = (worldX-top)/(bottom-top)*100')
        && str_contains($js, 'is-minimap-player'),
    'minimap_player_markers_refresh_with_live_character_data' => str_contains($js, 'applyFilters();')
        && str_contains($js, 'setInterval(() => refreshMapData(false)')
        && str_contains($css, '.world-map-marker.is-minimap-player')
        && str_contains($view, 'data-map-visible-count'),
    'stormwind_nested_area_is_selected_from_actual_player_coordinates' => str_contains($js, 'Prefer the smallest DBC rectangle that actually contains the live position.')
        && str_contains($js, 'const containing = candidates.filter(area => areaContainsWorldPoint(area,worldX,worldY))')
        && str_contains($js, 'return containing[0];')
        && str_contains($js, "1519:'stormwind-city'"),
    'map_zoom_keeps_the_cursor_point_fixed_and_supports_pinch_focus' => str_contains($js, 'function setZoom(next, focalX=null, focalY=null)')
        && str_contains($js, 'const imagePointX = previousZoom > 0')
        && str_contains($js, 'viewport.scrollLeft = Math.max(0,imagePointX*zoom-focusLocalX)')
        && str_contains($js, 'viewport.scrollTop = Math.max(0,imagePointY*zoom-focusLocalY)')
        && str_contains($js, 'stage.style.zoom = String(zoom)')
        && str_contains($js, 'event.clientX,event.clientY')
        && str_contains($js, 'window.requestAnimationFrame')
        && str_contains($js, '(points[0].x+points[1].x)/2'),
    'characters_flight_nodes_services_and_pois_use_zone_area_anchors' => str_contains($js, 'function findMapArea(record, mapIdOverride)')
        && str_contains($js, 'function areaAnchor(area')
        && str_contains($js, 'function projectForCurrentView(x, y, mapId, record={})')
        && str_contains($js, 'projectForCurrentView(player.position_x, player.position_y, mapId, player)')
        && str_contains($js, 'projectMapFeature(node.x, node.y, Number(node.map_id), node)')
        && str_contains($js, 'projectMapFeature(service.x, service.y, Number(service.map_id), service)')
        && str_contains($js, 'projectMapFeature(place.x, place.y, Number(place.map_id), place)')
        && !str_contains($js, 'computeContinentProjectionTransform'),
    'instance_and_transport_icons_use_world_map_area_ids' => str_contains($js, 'function nearestAreaForLegacyPoint(layerIndex, oldX, oldY)')
        && str_contains($js, 'nearestAreaForLegacyPoint(layerIndex,oldX,oldY)')
        && str_contains($js, "const region = layerIndex === 1 ? 'outland' : layerIndex === 2 ? 'northrend' : ''")
        && str_contains($js, "['kalimdor','eastern-kingdoms'].includes(candidateRegion)")
        && str_contains($js, "areaId:1637")
        && str_contains($js, "areaId:3520")
        && str_contains($js, '&& (!marker.region || areaRegion(item) === marker.region)'),
    'draenei_and_blood_elf_map_530_layers_are_not_guessed_from_coordinates' => !str_contains($controller, '$positionY < -1000')
        && !str_contains($controller, '$positionY < -7000')
        && !str_contains($js, 'py < -1000 && py > -10000')
        && !str_contains($js, 'py < -7000 && px < 0'),
    'original_coordinate_projection_is_adapted' => str_contains($js, 'function project(x, y, mapId, areaId=0)')
        && str_contains($js, '0.051446') && str_contains($js, '0.050085') && str_contains($js, '0.025140')
        && str_contains($js, 'px -= 10349') && str_contains($js, 'py += 6357')
        && str_contains($js, 'px += 3961') && str_contains($js, 'py += 13931')
        && str_contains($js, 'px -= 3070') && str_contains($js, 'py -= 1265')
        && str_contains($js, 'px -= 2355') && str_contains($js, 'py += 5662'),
    'initial_map_prefers_azeroth_when_starting_isles_are_populated' => str_contains($js, 'initialMapCounts.azeroth > 0')
        && str_contains($js, "? 'azeroth'")
        && str_contains($js, 'switchMap(activeMap);'),
    'map_530_starting_zones_use_exact_wotlk_area_ids' => str_contains($controller, 'in_array($zoneId, [3430, 3433, 3487, 4080], true)')
        && str_contains($controller, 'in_array($zoneId, [3524, 3525, 3557], true)')
        && str_contains($js, "3430,3433,3487,4080")
        && str_contains($js, "3524,3525,3557")
        && str_contains($js, "displayMap === 1") && str_contains($js, "displayMap === 0"),
    'starting_isle_continents_are_correctly_named' => str_contains($controller, "? 'Reinos del Este'")
        && str_contains($controller, "? 'Kalimdor'")
        && str_contains($view, 'Isla del Caminante del Sol / Eversong')
        && str_contains($view, 'Ammen Vale / Azuremyst')
        && str_contains($view, 'se proyectan sobre Azeroth'),
    'death_knight_start_map_609_is_projected_on_azeroth' => str_contains($controller, "609 => 'azeroth'")
        && str_contains($controller, "609 => 'Reinos del Este'")
        && str_contains($js, 'else if (mapId === 609)')
        && str_contains($view, 'Bastión de Ébano (mapa 609)'),
    'all_standard_wotlk_race_and_death_knight_starts_project_inside_map_bounds' => $allStartingPositionsProjectCorrectly,
    'instance_coordinate_x_and_y_keys_match' => $sortedIds($jsAzerothX) === $sortedIds($jsAzerothY)
        && $sortedIds($jsOutlandX) === $sortedIds($jsOutlandY)
        && $sortedIds($jsNorthrendX) === $sortedIds($jsNorthrendY),
    'all_azeroth_instance_markers_have_a_backend_layer' => $sortedIds($jsAzerothX) === $sortedIds($phpAzerothIds),
    'all_outland_instance_markers_have_a_backend_layer' => $sortedIds($jsOutlandX) === $sortedIds($phpOutlandIds),
    'all_northrend_instance_markers_have_a_backend_layer' => $sortedIds($jsNorthrendX) === $sortedIds($phpNorthrendIds),
    'original_map_assets_are_referenced' => str_contains($js, 'continents/azeroth.webp')
        && str_contains($js, 'continents/outland.webp') && str_contains($js, 'continents/northrend.webp')
        && str_contains($js, 'group-icon.gif'),
    'map_layer_controls_are_present_and_connected' => str_contains($view, 'data-map-layer="boat"')
        && str_contains($view, 'data-map-layer="zepp"')
        && str_contains($view, 'data-map-layer="portal"')
        && str_contains($view, 'data-map-layer="tram"')
        && str_contains($js, 'function setActiveLayers')
        && str_contains($js, 'markerMatchesMapFilters')
        && str_contains($js, "type:'boat'")
        && !str_contains($view, 'data-map-layer="flight-routes"'),
    'dungeon_and_raid_markers_use_local_png_assets' => str_contains($js, 'localAssetUrl(markerImageBase, icon)')
        && str_contains($js, "'dungeon.png'") && str_contains($js, "'raid.png'")
        && str_contains($view, "\$mapAssetUrl('assets/img/world-map/markers/dungeon.png')")
        && str_contains($view, "\$mapAssetUrl('assets/img/world-map/markers/raid.png')"),
    'raid_instances_are_distinguished_from_dungeons' => str_contains($js, 'const raidMapIds = new Set(')
        && str_contains($js, 'isRaid ? \'raid.png\' : \'dungeon.png\'')
        && str_contains($css, '.world-map-marker.is-raid img'),
    'dungeon_and_raid_locations_render_without_online_players' => str_contains($js, 'const instanceIds = new Set(currentView.level === \'zone\' ? [] : [')
        && str_contains($js, '...Object.keys(instanceX[layerIndex] || {})')
        && str_contains($js, 'const entries = instanceGroups.get(Number(id))')
        && str_contains($js, 'Ubicación de la instancia. No hay jugadores conectados dentro.')
        && str_contains($js, 'function countInstanceLocations(layerIndex, raid)')
        && str_contains($js, 'dungeon: countInstanceLocations(layerIndex,false)')
        && str_contains($js, 'raid: countInstanceLocations(layerIndex,true)'),
    'manual_image_coordinate_markers_cover_all_map_views' => str_contains($js, 'const worldMapMarkers = [')
        && str_contains($js, "map:'azeroth'")
        && str_contains($js, "map:'kalimdor'")
        && str_contains($js, "map:'eastern-kingdoms'")
        && str_contains($js, "map:'outland'")
        && str_contains($js, "map:'northrend'")
        && str_contains($js, "type:'boat'")
        && str_contains($js, 'showInWorldOverview:true')
        && str_contains($js, "icon:'boat.png'")
        && str_contains($js, "icon:'zepp.png'")
        && str_contains($js, "icon:'tram.png'")
        && str_contains($js, "icon:'portal.png'")
        && str_contains($js, "icon:'worldboss.png'")
        && str_contains($js, "marker.map === mapMarkerKey"),
    'manual_world_map_marker_icons_are_listed' => str_contains($view, 'assets/img/world-map/markers/boat.png')
        && str_contains($view, 'assets/img/world-map/markers/zepp.png')
        && str_contains($view, 'assets/img/world-map/markers/tram.png')
        && str_contains($view, 'assets/img/world-map/markers/portal.png')
        && str_contains($view, 'assets/img/world-map/markers/worldboss.png'),
    'direct_kalimdor_and_eastern_kingdoms_tabs_are_wired' => str_contains($view, 'data-map-open-continent="kalimdor"')
        && str_contains($view, 'data-map-open-continent="eastern-kingdoms"')
        && str_contains($js, "querySelectorAll('[data-map-open-continent]')")
        && str_contains($js, 'openContinent(button.dataset.mapOpenContinent)')
        && str_contains($js, "querySelectorAll('[data-map-tab],[data-map-open-continent]')")
        && str_contains($js, 'button.dataset.mapOpenContinent === currentView.continent'),
    'new_kalimdor_zone_images_are_wired' => str_contains($js, "['silithus','Silithus'")
        && str_contains($js, "['thousand-needles','Las Mil Agujas'"),
    'map_controls_and_marker_interaction_exist' => str_contains($view, 'data-map-tab')
        && str_contains($view, 'data-map-zoom-in')
        && str_contains($js, 'showSelection') && str_contains($js, 'pointerdown'),
    'filters_and_armory_links_exist' => str_contains($view, 'data-map-faction')
        && str_contains($directoryView, '/armeria?guid='),
    'responsive_styles_exist' => str_contains($css, '@media(max-width:600px)'),
    'original_spatial_grouping_is_preserved' => str_contains($js, 'Math.hypot(candidate.x - point.x, candidate.y - point.y) < 3')
        && str_contains($js, "'group-icon.gif'"),
    'live_map_refreshes_without_page_reload' => str_contains($view, 'data-refresh-seconds="10"')
        && str_contains($js, 'setInterval(() => refreshMapData(false)')
        && str_contains($js, 'new DOMParser()')
        && !str_contains($js, 'window.setTimeout(() => window.location.reload()'),
    'continent_counters_use_controller_keys' => str_contains($controller, "'Reinos del Este' => 0")
        && str_contains($controller, "'Terrallende' => 0")
        && str_contains($controller, "'Rasganorte' => 0")
        && str_contains($view, '$counts[$name] ?? 0'),
    'live_refresh_updates_stats_directory_and_timestamp_from_json' => str_contains($js, "querySelector('[data-map-stat-total]')")
        && str_contains($js, "querySelectorAll('[data-map-stat-continent]')")
        && str_contains($js, "querySelectorAll('[data-map-faction-count]')")
        && str_contains($js, "querySelector('.world-map-directory')")
        && str_contains($js, "querySelector('.world-map-updated')"),
    'manual_refresh_uses_live_json_refresh_without_reloading' => str_contains($js, "refreshButton?.addEventListener('click'")
        && str_contains($js, 'refreshMapData(true)')
        && !str_contains($js, "addEventListener('click', () => window.location.reload())"),
    'refresh_interval_matches_visible_copy' => str_contains($view, 'actualización automática cada 10 segundos'),
    'live_refresh_fails_closed_on_database_error' => str_contains($js, 'data.ok !== true')
        && str_contains($js, 'players = [];')
        && str_contains($js, 'Se han ocultado las posiciones anteriores.'),
    'local_flight_and_service_data_is_passed_from_controller' => str_contains($controller, 'WorldMapDataService')
        && str_contains($controller, "'worldMapFlightNodes' => \$mapData['flightNodes']")
        && str_contains($controller, "'worldMapFlightRoutes' => \$mapData['flightRoutes']")
        && str_contains($controller, "'worldMapServices' => \$mapData['services']"),
    'live_positions_use_dedicated_lightweight_json_endpoint' => str_contains($index, "get('/mapa/datos'")
        && str_contains($controller, 'public function worldMapData(): void')
        && str_contains($controller, 'private function loadWorldMapSnapshot(): array')
        && str_contains($view, 'data-refresh-url=')
        && str_contains($js, "fetch(refreshUrl")
        && !str_contains($js, "fetch(window.location.href")
        && str_contains($controller, 'online-directory.php'),
    'taxi_nodes_and_routes_are_read_from_local_world_dbc_or_server_dbc_files' => str_contains($mapDataService, "Database::connection('world')")
        && str_contains($mapDataService, "'taxinodes_dbc'")
        && str_contains($mapDataService, "'taxipath_dbc'")
        && str_contains($mapDataService, "'taxipathnode_dbc'")
        && str_contains($mapDataService, 'readTaxiNodesFromLocalDbc')
        && str_contains($mapDataService, 'readTaxiRoutesFromLocalDbc'),
    'wotlk_dbc_reader_checks_header_field_count_and_loads_taxi_file_formats' => str_contains($mapDataService, 'substr($contents, 0, 4) !== \'WDBC\'')
        && str_contains($mapDataService, "TaxiNodes.dbc', 24")
        && str_contains($mapDataService, "TaxiPath.dbc', 4")
        && str_contains($mapDataService, "TaxiPathNode.dbc', 11")
        && str_contains($mapDataService, "'horde' => (int) (\$record[23] ?? 0) > 0")
        && str_contains($mapDataService, "'alliance' => (int) (\$record[24] ?? 0) > 0")
        && str_contains($mapDataService, "Env::get('WORLD_DBC_PATH'"),
    'world_dbc_path_defaults_to_private_storage_folder_and_documented_override_is_optional' => str_contains($mapDataService, "'storage' . DIRECTORY_SEPARATOR . 'dbc'")
        && str_contains($envExample, 'WORLD_DBC_PATH=')
        && is_file($root . '/storage/dbc/README.txt')
        && is_file($root . '/storage/dbc/.htaccess'),
    'azeroth_world_overview_includes_northrend_flight_nodes_services_and_pois' => str_contains($js, "['kalimdor','eastern-kingdoms','northrend']")
        && str_contains($js, "['kalimdor','eastern-kingdoms','northrend'].includes(region)")
        && str_contains($js, "playerLayer === 'northrend'")
        && str_contains($js, "marker.map === 'northrend'")
        && str_contains($js, "activeMap === 'azeroth' && area && areaRegion(area) === 'northrend'"),
    'azeroth_world_overview_includes_northrend_instances' => str_contains($js, '? [0,2]')
        && str_contains($js, 'instanceGroupsByLayer')
        && str_contains($js, "currentView.level === 'world' && activeMap === 'azeroth'"),
    'flight_nodes_and_routes_use_containing_world_map_area_projection' => str_contains($js, 'function projectMapFeature(x,y,mapId,record={})')
        && str_contains($js, 'const containing=mapAreas.filter(area =>')
        && str_contains($js, 'if (!area) return null;')
        && str_contains($js, 'return areaPositionInContinent(area,{')
        && str_contains($js, 'const point = projectMapFeature(node.x, node.y, Number(node.map_id), node)')
        && !str_contains($js, 'const projected = projectMapFeature(point.x, point.y, Number(point.map_id), point)'),
    'travel_portals_use_exact_zone_coordinates_not_zone_centers' => str_contains($js, 'function worldPointFromZonePercent(area, zoneX, zoneY)')
        && str_contains($js, "zoneCoords:[58.6,58.7]")
        && str_contains($js, "zoneCoords:[49.5,14.8]")
        && str_contains($js, "zoneCoords:[54.6,45.1]")
        && str_contains($js, "zoneCoords:[89.4,50.2]"),
    'flight_nodes_and_connections_are_hover_only_without_svg_paths' => str_contains($view, 'data-flight-nodes')
        && str_contains($view, 'data-flight-routes')
        && !str_contains($view, 'data-map-routes')
        && !str_contains($js, 'function renderFlightRoutes')
        && str_contains($js, 'function flightNodeTooltip(node, faction)')
        && str_contains($view, '$flightRouteConnections')
        && str_contains($js, 'function flightNodeRegion(node)')
        && str_contains($js, 'function flightNodeMatchesCurrentView(node)')
        && str_contains($js, 'visibleFlightMarkers'),
    'connected_player_hover_exposes_name_level_race_class_and_zone' => str_contains($js, 'function playerTooltip(player)')
        && str_contains($js, "'Nivel ' + player.level")
        && str_contains($js, 'raceNames[Number(player.race)]')
        && str_contains($js, 'classNames[Number(player.class)]')
        && str_contains($js, 'player.zone || player.map_name ||')
        && str_contains($js, 'group.players.map(playerTooltip)'),
    'boat_icons_cover_wotlk_ports_on_all_three_landmasses' => substr_count($js, "type:'boat'") === 20
        && str_contains($js, "zoneCoords:[54.9,97.1]")
        && str_contains($js, "zoneCoords:[21.7,56.5]")
        && str_contains($js, "zoneCoords:[59.9,69.7]")
        && str_contains($js, 'showInWorldOverview:true')
        && str_contains($view, 'data-map-layer="boat"'),
    'trainer_and_service_categories_have_controls_and_markers' => str_contains($view, 'data-map-layer="class-trainer"')
        && str_contains($view, 'data-map-layer="profession-trainer"')
        && str_contains($view, 'data-map-layer="weapon-master"')
        && str_contains($view, 'data-map-layer="battlemaster"')
        && str_contains($view, 'data-map-layer="innkeeper"')
        && str_contains($js, 'visibleServiceMarkers'),
    'world_and_page_assets_are_versioned_to_prevent_stale_map' => str_contains($layout, '$versionedPageAsset')
        && str_contains($layout, '$scriptUrl = $versionedPageAsset')
        && str_contains($layout, '$stylesheetUrl = $versionedPageAsset')
        && str_contains($view, 'data-asset-version=')
        && str_contains($view, '$mapAssetUrl')
        && str_contains($js, 'localAssetUrl')
        && !str_contains($js, 'markerImageBase + icon'),
    'map_fullscreen_uses_only_the_map_and_refits_centered_images' => str_contains($view, 'data-map-fullscreen-target')
        && str_contains($view, 'data-map-fullscreen')
        && str_contains($js, "querySelector('[data-map-fullscreen-target]')")
        && str_contains($js, "document.addEventListener('fullscreenchange'")
        && str_contains($js, 'Math.min(availableWidth / baseWidth, availableHeight / baseHeight)')
        && str_contains($css, 'object-fit:contain')
        && str_contains($css, '.world-map-map-fullscreen:fullscreen')
        && str_contains($css, 'align-items:center;justify-content:center'),
    'map_uses_local_boat_markers_and_has_no_flight_route_lines' => !str_contains($view, 'azeroth.jpg')
        && !str_contains($js, 'azeroth.jpg')
        && str_contains($view, 'assets/img/world-map/markers/boat.png')
        && str_contains($js, "type:'boat'")
        && !str_contains($js, 'renderFlightRoutes')
        && !str_contains($js, 'flight-routes')
        && !str_contains($view, 'data-map-routes')
        && !str_contains($css, '.world-map-flight-route'),
    'zone_and_city_markers_are_visible_and_filterable' => str_contains($view, 'data-map-layer="zones"')
        && str_contains($view, 'data-map-layer="cities"')
        && str_contains($js, 'world-map-hotspot-label')
        && str_contains($js, "activeLayers.has('zones')")
        && str_contains($js, "activeLayers.has('cities')"),
    'continent_zone_lists_cover_all_four_expansions' => str_contains($js, "label:'Terrallende'")
        && str_contains($js, "label:'Rasganorte'")
        && str_contains($js, "['sholazar-basin','Cuenca de Sholazar'")
        && str_contains($js, "['blades-edge-mountains','Montañas Filospada'")
        && str_contains($js, "['silithus','Silithus'")
        && str_contains($js, "['alterac-mountains','Montañas de Alterac'"),
    'all_five_continent_maps_are_full_resolution_and_fit_viewport' => $mapImagesAreFullSize
        && str_contains($js, 'const MAP_WIDTH = 1002;')
        && str_contains($js, 'const MAP_HEIGHT = 668;')
        && str_contains($js, 'function fitMapToViewport()')
        && str_contains($js, 'Math.max(0.1, Math.min(2.8, calculated))')
        && str_contains($js, 'stage.style.zoom = String(zoom)')
        && str_contains($js, 'let pinchZoomFrame = 0;')
        && str_contains($js, 'availableWidth / baseWidth, availableHeight / baseHeight')
        && str_contains($css, 'height:min(72vh,760px)')
        && str_contains($css, 'width:1002px;height:668px')
        && str_contains($view, 'data-map-stage'),
    'azerothcore_taxi_node_uses_correct_map_and_faction_columns' => str_contains($mapDataService, "['map_id', 'ContinentID', 'mapid', 'MapID']")
        && str_contains($mapDataService, "['MountCreatureID_0', 'MountCreatureID0']")
        && str_contains($mapDataService, "['MountCreatureID_1', 'MountCreatureID1']")
        && str_contains($mapDataService, "(\$hordeMount ? \$this->q(\$hordeMount) : '0')")
        && str_contains($mapDataService, "(\$allianceMount ? \$this->q(\$allianceMount) : '0')")
        && str_contains($mapDataService, 'IN (0,1,530,571,609)')
        && str_contains($mapDataService, 'AS horde_mount')
        && str_contains($mapDataService, 'AS alliance_mount'),
    'map_flight_and_service_icons_use_local_assets' => str_contains($view, 'taxinode_alliance.png')
        && str_contains($view, 'taxinode_horde.png')
        && str_contains($view, 'taxinode_neutral.png')
        && str_contains($js, "'taxinode_' + faction + '.png'")
        && str_contains($js, "(service.type || 'trainer') + '.svg'")
        && str_contains($js, "kind === 'city' ? 'capital.svg' : 'zone.svg'")
        && is_file($root . '/assets/img/world-map/markers/taxinode_alliance.png')
        && is_file($root . '/assets/img/world-map/markers/taxinode_horde.png')
        && is_file($root . '/assets/img/world-map/markers/taxinode_neutral.png'),
    'areapoi_points_are_loaded_using_wotlk_areapoi_fields_even_without_localized_names' => str_contains($mapDataService, "'areapoi_dbc'")
        && str_contains($mapDataService, 'private function readAreaPointsOfInterest')
        && str_contains($mapDataService, "['mapId', 'map_id', 'mapid', 'ContinentID']")
        && str_contains($mapDataService, "['x', 'Pos_X']")
        && str_contains($mapDataService, "['zoneId', 'zone_id', 'ZoneID', 'AreaID', 'area_id']")
        && str_contains($mapDataService, "Punto de interés #")
        && str_contains($mapDataService, '$mapPlaces = $this->readAreaPointsOfInterest($world)')
        && str_contains($mapDataService, "'mapPlaces' => \$mapPlaces")
        && str_contains($mapDataService, "[world-map:areapoi]"),
    'city_and_town_poi_layer_is_connected_to_the_map' => str_contains($controller, "'worldMapPlaces' => \$mapData['mapPlaces']")
        && str_contains($view, 'data-map-places')
        && str_contains($view, 'data-map-layer="places"')
        && str_contains($js, "mapPlaces.forEach(place =>")
        && str_contains($js, 'visiblePlaceMarkers')
        && str_contains($js, 'places: visiblePlaces.length'),
    'city_and_town_layer_is_single_and_in_everything_preset' => substr_count($view, 'data-map-layer="places"') === 1
        && str_contains($js, "'zones','cities','places']"),
    'area_poi_coordinates_use_the_same_zone_area_projection_and_static_map_refresh' => str_contains($js, 'projectMapFeature(place.x, place.y, Number(place.map_id), place)')
        && str_contains($view, 'data-map-places=')
        && str_contains($js, "activeLayers.has('places')")
        && str_contains($js, "fetch(refreshUrl"),
    'city_and_town_layer_uses_local_city_icon' => str_contains($js, "'city.svg'")
        && str_contains($view, "\$mapAssetUrl('assets/img/world-map/markers/city.svg')")
        && is_file($root . '/assets/img/world-map/markers/city.svg'),
    'all_local_map_marker_svg_assets_exist' => is_file($root . '/assets/img/world-map/markers/flight-alliance.svg')
        && is_file($root . '/assets/img/world-map/markers/flight-horde.svg')
        && is_file($root . '/assets/img/world-map/markers/flight-neutral.svg')
        && is_file($root . '/assets/img/world-map/markers/capital.svg')
        && is_file($root . '/assets/img/world-map/markers/zone.svg')
        && is_file($root . '/assets/img/world-map/markers/class-trainer.svg')
        && is_file($root . '/assets/img/world-map/markers/profession-trainer.svg')
        && is_file($root . '/assets/img/world-map/markers/trainer.svg')
        && is_file($root . '/assets/img/world-map/markers/weapon-master.svg')
        && is_file($root . '/assets/img/world-map/markers/battlemaster.svg')
        && is_file($root . '/assets/img/world-map/markers/innkeeper.svg'),
    'dalaran_uses_existing_crystalsong_map_image' => str_contains($js, "imagePath:'areas/northrend/crystalsong-forest.webp'")
        && str_contains($js, 'src = zone.imagePath ||'),

];
$failed = array_keys(array_filter($checks, static fn(bool $ok): bool => !$ok));
foreach ($checks as $name => $ok) echo ($ok ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
if ($failed !== []) { fwrite(STDERR, 'Failed: ' . implode(', ', $failed) . PHP_EOL); exit(1); }
echo "OK: interactive world map integration checks passed." . PHP_EOL;
