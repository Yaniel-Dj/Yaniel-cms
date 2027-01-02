<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$controller = (string) file_get_contents($root . '/app/Controllers/PublicPageController.php');
$view = (string) file_get_contents($root . '/app/Views/world-map/index.php');
$directoryView = (string) file_get_contents($root . '/app/Views/world-map/online-directory.php');
$css = (string) file_get_contents($root . '/assets/css/world-map.css');
$js = (string) file_get_contents($root . '/assets/js/world-map.js');
$interfaceOptionsJs = (string) file_get_contents($root . '/assets/js/interface-options.js');
$interfaceOptionsCss = (string) file_get_contents($root . '/assets/css/interface-options.css');
$pageBackgroundCss = (string) file_get_contents($root . '/assets/css/page-background.css');
$uiSoundsJs = (string) file_get_contents($root . '/assets/js/ui-sounds.js');
$index = (string) file_get_contents($root . '/index.php');
$mapDataService = (string) file_get_contents($root . '/app/Services/WorldMapDataService.php');
$characterLocation = (string) file_get_contents($root . '/app/Support/CharacterLocation.php');

$areaTableDbcPath = $root . '/assets/data/world-map/dbc/AreaTable.dbc';
$areaTableDbc = is_file($areaTableDbcPath) ? (string) file_get_contents($areaTableDbcPath) : '';
$areaTableHasDalaran4395 = false;
if (strlen($areaTableDbc) >= 20 && substr($areaTableDbc, 0, 4) === 'WDBC') {
    $dbcHeader = unpack('Vrecords/Vfields/VrecordSize/VstringSize', substr($areaTableDbc, 4, 16));
    if (is_array($dbcHeader) && (int) $dbcHeader['fields'] === 36 && (int) $dbcHeader['recordSize'] === 144) {
        $dbcStringStart = 20 + ((int) $dbcHeader['records'] * (int) $dbcHeader['recordSize']);
        $dbcStringSize = (int) $dbcHeader['stringSize'];
        for ($recordIndex = 0; $recordIndex < (int) $dbcHeader['records']; $recordIndex++) {
            $recordOffset = 20 + ($recordIndex * 144);
            $recordId = (int) (unpack('Vvalue', substr($areaTableDbc, $recordOffset, 4))['value'] ?? 0);
            if ($recordId !== 4395) continue;
            foreach ([17, 18, 11] as $nameField) {
                $nameOffset = (int) (unpack('Vvalue', substr($areaTableDbc, $recordOffset + ($nameField * 4), 4))['value'] ?? 0);
                if ($nameOffset < 0 || $nameOffset >= $dbcStringSize) continue;
                $nameStart = $dbcStringStart + $nameOffset;
                $nameEnd = strpos($areaTableDbc, "\0", $nameStart);
                if ($nameEnd === false) $nameEnd = $dbcStringStart + $dbcStringSize;
                if (trim(substr($areaTableDbc, $nameStart, $nameEnd - $nameStart)) === 'Dalaran') {
                    $areaTableHasDalaran4395 = true;
                    break 2;
                }
            }
        }
    }
}
$envExample = (string) file_get_contents($root . '/.env.example');
$layout = (string) file_get_contents($root . '/app/Views/layouts/main.php');

$zmpZonesPath = $root . '/assets/data/world-map/zmp-zones.json';
$zmpZonesRaw = is_file($zmpZonesPath) ? (string) file_get_contents($zmpZonesPath) : '';
$zmpZones = json_decode($zmpZonesRaw, true);
$zmpGridsValid = is_array($zmpZones)
    && ($zmpZones['schema'] ?? null) === 1
    && ($zmpZones['width'] ?? null) === 128
    && ($zmpZones['height'] ?? null) === 128;
foreach (['eastern-kingdoms', 'kalimdor', 'outland', 'northrend'] as $region) {
    $encodedGrid = $zmpZones['regions'][$region] ?? null;
    $decodedGrid = is_string($encodedGrid) ? base64_decode($encodedGrid, true) : false;
    if (!is_string($decodedGrid) || strlen($decodedGrid) !== 128 * 128 * 2) {
        $zmpGridsValid = false;
        break;
    }
}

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

$requiredZoneMaskIds = [
    'eastern-kingdoms' => [1,3,4,8,10,11,12,28,33,36,38,40,41,44,45,46,47,51,85,130,139,267,1497,1519,1537,3430,3433,3487,4080],
    'kalimdor' => [14,15,16,17,141,148,215,331,357,361,400,405,406,440,490,493,618,1377,1637,1638,1657,3524,3525,3557],
    'outland' => [3483,3518,3519,3520,3521,3522,3523,3703],
    'northrend' => [65,66,67,210,394,495,2817,3537,3711,4197,4742],
];
$allZoneMasksPresent = $zmpGridsValid;
foreach ($requiredZoneMaskIds as $region => $requiredIds) {
    $encodedGrid = $zmpZones['regions'][$region] ?? '';
    $decodedGrid = is_string($encodedGrid) ? base64_decode($encodedGrid, true) : false;
    $values = is_string($decodedGrid) ? unpack('v*', $decodedGrid) : false;
    $presentIds = is_array($values) ? array_fill_keys(array_map('intval', $values), true) : [];
    foreach ($requiredIds as $requiredId) {
        if (!isset($presentIds[$requiredId])) {
            $allZoneMasksPresent = false;
            break 2;
        }
    }
}

$checks = [
    'map_route_registered' => str_contains($index, "'/mapa'"),
    'online_players_query_uses_bound_online_filter' => str_contains($controller, 'WHERE c.online = 1'),
    'map_reads_zone_map_and_world_coordinates' => str_contains($controller, 'c.zone AS zone_id')
        && str_contains($controller, 'c.map AS map_id')
        && str_contains($controller, 'c.position_x')
        && str_contains($controller, 'c.position_y'),
    'map_uses_existing_location_resolver' => str_contains($controller, 'CharacterLocation::enrich'),
    'online_character_locations_fall_back_to_local_wotlk_area_table' => str_contains($characterLocation, 'readLocalAreaTableNames($zoneIds)')
        && str_contains($characterLocation, 'assets/data/world-map/dbc/AreaTable.dbc')
        && str_contains($characterLocation, '$areaNames[$id] = $name'),
    'local_wotlk_area_table_resolves_dalaran_zone_4395' => $areaTableHasDalaran4395,
    'all_gm_accounts_are_always_hidden_from_public_map' => str_contains($controller, 'account_access')
        && str_contains($controller, 'GameCoreSchema::accountAccessColumns($auth)')
        && str_contains($controller, '$levelColumn')
        && str_contains($controller, '!isset($gmAccountIds[(int) ($character[\'account_id\'] ?? 0)])')
        && str_contains($controller, 'never risk exposing a GM character')
        && !str_contains($controller, 'extra_flags'),
    'map_exposes_players_and_faction_totals' => str_contains($controller, "'worldMapPlayers' => \$mapPlayers")
        && str_contains($controller, "'worldMapFactionCounts' => \$factionCounts"),
    'instance_layer_mapping_is_enabled' => str_contains($controller, '$outlandInstances')
        && str_contains($controller, '$northrendInstances')
        && str_contains($js, 'return player.layer ||'),
    'offline_world_map_area_reference_is_loaded_and_passed_to_browser' => str_contains($mapDataService, 'assets/data/world-map-areas.json')
        && str_contains($mapDataService, "'mapAreas' => \$mapAreas")
        && str_contains($controller, "'worldMapAreas'")
        && str_contains($view, 'data-map-areas')
        && !str_contains($mapDataService, 'areapoi_dbc')
        && !str_contains($mapDataService, 'creature_template')
        && is_file($root . '/assets/data/world-map-areas.json'),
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
    'zmp_contains_masks_for_every_wotlk_zone_and_capital' => $allZoneMasksPresent,
    'wotlk_zmp_grids_render_real_zone_silhouettes_instead_of_dbc_rectangles' => str_contains($js, 'function decodeZmpUint16Grid(base64)')
        && str_contains($js, "fetch(localAssetUrl(mapDataBase, 'zmp-zones.json')")
        && str_contains($js, 'function renderZoneAreaHotspots(region)')
        && str_contains($js, 'grid[row * gridSize + column]')
        && str_contains($js, 'fillParts.push(')
        && str_contains($js, 'edgeParts.push(')
        && str_contains($js, 'world-map-zone-fill')
        && !str_contains($js, "polygon.setAttribute('points'")
        && str_contains($view, 'data-map-data-base')
        && str_contains($css, '.world-map-zone-shape:hover .world-map-zone-fill')
        && str_contains($css, 'fill:rgba(255,205,69,.38)')
        && $zmpGridsValid,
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
    'zone_shape_taps_are_not_stolen_by_viewport_pointer_capture' => substr_count($js, "event.target.closest('.world-map-marker,.world-map-hotspot,.world-map-zone-shape')") === 2
        && str_contains($js, "shape.addEventListener('click', openSelectedZone)")
        && str_contains($js, "viewport?.addEventListener('pointerdown'"),
    'changing_map_view_resets_previous_zoom_before_loading_new_art' => str_contains($js, 'function resetMapViewport()')
        && str_contains($js, 'zoom = 1;')
        && str_contains($js, "mapContent.style.transform = 'translate3d(0,0,0) scale(1)'")
        && str_contains($js, "renderZonePicker();\n    resetMapViewport();\n    setMapImage("),
    'map_zoom_keeps_cursor_focus_and_uses_a_composited_plane' => str_contains($js, 'function setZoom(next, focalX=null, focalY=null)')
        && str_contains($js, 'const imagePointX = previousZoom > 0')
        && str_contains($js, 'viewport.scrollLeft = Math.max(0,imagePointX*zoom-focusLocalX)')
        && str_contains($js, 'viewport.scrollTop = Math.max(0,imagePointY*zoom-focusLocalY)')
        && str_contains($js, "mapContent.style.transform = 'translate3d(0,0,0) scale(' + zoom + ')'")
        && str_contains($js, 'pendingDragPosition')
        && str_contains($js, 'window.requestAnimationFrame')
        && str_contains($js, '(points[0].x+points[1].x)/2')
        && !str_contains($js, 'stage.style.zoom = String(zoom)')
        && str_contains($view, 'data-map-content'),
    'automatic_zone_zoom_follows_the_point_under_the_pointer_and_hides_other_zone_shapes' => str_contains($js, 'let pendingAutomaticLevelPoint=null;')
        && str_contains($js, 'function scheduleAutomaticLevelTransition(mapPoint=null)')
        && str_contains($js, 'scheduleAutomaticLevelTransition(automaticPoint);')
        && str_contains($js, 'scheduleAutomaticLevelTransition(point);')
        && str_contains($js, "if (currentView.level !== 'world' || activeMap !== 'azeroth') return;")
        && str_contains($js, "src = zone.imagePath || ('areas/' + currentView.continent")
        && str_contains($js, 'hotspotsLayer.replaceChildren();'),
    'characters_and_transports_use_zone_area_anchors' => str_contains($js, 'function findMapArea(record, mapIdOverride)')
        && str_contains($js, 'function areaAnchor(area')
        && str_contains($js, 'function projectForCurrentView(x, y, mapId, record={})')
        && str_contains($js, 'projectForCurrentView(player.position_x,player.position_y,mapId,player)')
        && str_contains($js, 'const point = projectMapFeature(centerX,centerY,Number(area.map_id),featureRecord)')
        && !str_contains($js, 'mapServices')
        && !str_contains($js, 'mapPlaces')
        && !str_contains($js, 'computeContinentProjectionTransform'),
    'instance_and_transport_icons_use_world_map_area_ids' => str_contains($js, 'function nearestAreaForLegacyPoint(layerIndex, oldX, oldY)')
        && str_contains($js, 'nearestAreaForLegacyPoint(layerIndex,oldX,oldY)')
        && str_contains($js, "const region = layerIndex === 1 ? 'outland' : layerIndex === 2 ? 'northrend' : ''")
        && str_contains($js, "['kalimdor','eastern-kingdoms'].includes(candidateRegion)")
        && str_contains($js, "areaId:14,region:'kalimdor',zoneCoords:[50.5,12.7]")
        && str_contains($js, "areaId:3537")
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
        && str_contains($js, "3430:'eversong-woods'")
        && str_contains($js, "3524:'azuremyst-isle'")
        && str_contains($controller, '$isBloodElfIsles')
        && str_contains($controller, '$isDraeneiIsles'),
    'death_knight_start_map_609_is_projected_on_azeroth' => str_contains($controller, "609 => 'azeroth'")
        && str_contains($controller, "609 => 'Reinos del Este'")
        && str_contains($js, 'else if (mapId === 609)')
        && str_contains($controller, '$continentNames = [')
        && str_contains($controller, '609 => \'Reinos del Este\''),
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
    'map_layer_controls_are_present_and_connected' => str_contains($view, 'data-map-layer="players"')
        && str_contains($view, 'data-map-layer="zones"')
        && str_contains($view, 'data-map-layer="cities"')
        && str_contains($view, 'data-map-layer="boat"')
        && str_contains($view, 'data-map-layer="zepp"')
        && str_contains($view, 'data-map-layer="tram"')
        && !str_contains($view, 'data-map-layer="portal"')
        && !str_contains($view, 'data-map-layer="dungeon"')
        && !str_contains($view, 'data-map-layer="raid"')
        && str_contains($js, 'function setActiveLayers')
        && str_contains($js, 'markerMatchesMapFilters')
        && str_contains($js, "type:'boat'"),
    'manual_transport_markers_cover_all_map_views' => str_contains($js, 'const worldMapMarkers = [')
        && str_contains($js, "map:'azeroth'")
        && str_contains($js, "map:'kalimdor'")
        && str_contains($js, "map:'eastern-kingdoms'")
        && str_contains($js, "map:'northrend'")
        && str_contains($js, "type:'boat'")
        && str_contains($js, 'showInWorldOverview:true')
        && str_contains($js, "icon:'boat.png'")
        && str_contains($js, "icon:'zepp.png'")
        && str_contains($js, "icon:'tram.png'")
        && !str_contains($js, "icon:'portal.png'")
        && !str_contains($js, "icon:'worldboss.png'")
        && str_contains($js, "marker.map === mapMarkerKey"),
    'manual_world_map_marker_icons_are_listed' => str_contains($view, 'assets/img/world-map/markers/boat.png')
        && str_contains($view, 'assets/img/world-map/markers/zepp.png')
        && str_contains($view, 'assets/img/world-map/markers/tram.png')
        && str_contains($view, 'assets/img/world-map/markers/capital.svg')
        && !str_contains($view, 'portal.png')
        && !str_contains($view, 'dungeon.png')
        && !str_contains($view, 'raid.png')
        && !str_contains($view, 'worldboss.png'),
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
    'original_spatial_grouping_is_preserved' => str_contains($js, 'Math.hypot(candidate.x-point.x,candidate.y-point.y) < 3')
        && str_contains($js, "'group-icon.gif'"),
    'live_map_refreshes_without_page_reload' => str_contains($view, 'data-refresh-seconds="<?= $focusedPlayer ? \'0\' : \'10\' ?>"')
        && str_contains($js, 'setInterval(() => refreshMapData(false)')
        && str_contains($js, 'if (refreshSeconds > 0 && !(Number(root.dataset.focusPlayerGuid) > 0))')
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
    'live_refresh_fails_closed_silently_on_database_error' => str_contains($js, 'data.ok !== true')
        && str_contains($js, 'players = [];')
        && str_contains($js, "root.dataset.players = '[]';")
        && str_contains($js, 'updateMapCounters({ total: 0, counts: {}, factions: {} });')
        && !str_contains($js, 'Se han ocultado las posiciones anteriores.')
        && !str_contains($js, 'No se pudo actualizar la ubicación'),
    'map_loads_only_offline_area_geometry' => str_contains($controller, 'WorldMapDataService')
        && str_contains($controller, "'worldMapAreas' => \$mapData['mapAreas']")
        && str_contains($view, 'data-map-areas')
        && str_contains($mapDataService, 'assets/data/world-map-areas.json')
        && !str_contains($controller, 'worldMapServices')
        && !str_contains($controller, 'worldMapPlaces')
        && !str_contains($mapDataService, 'areapoi_dbc'),
    'live_positions_use_dedicated_lightweight_json_endpoint' => str_contains($index, "get('/mapa/datos'")
        && str_contains($controller, 'public function worldMapData(): void')
        && str_contains($controller, 'private function loadWorldMapSnapshot(): array')
        && str_contains($view, 'data-refresh-url=')
        && str_contains($js, "fetch(refreshUrl")
        && !str_contains($js, "fetch(window.location.href")
        && str_contains($controller, 'online-directory.php'),
    'azeroth_world_overview_keeps_northrend_players_and_transport' => str_contains($js, "['kalimdor','eastern-kingdoms','northrend']")
        && str_contains($js, "['kalimdor','eastern-kingdoms','northrend'].includes(region)")
        && str_contains($js, "playerLayer === 'northrend'")
        && str_contains($js, "marker.map === 'northrend'")
        && str_contains($js, "activeMap === 'azeroth' && area && areaRegion(area) === 'northrend'"),
    'azeroth_world_overview_keeps_northrend_instance_players' => str_contains($js, '? [0,2]')
        && str_contains($js, 'instanceGroupsByLayer')
        && str_contains($js, 'Characters inside instances remain visible as character markers only.')
        && str_contains($js, "currentView.level === 'world' && activeMap === 'azeroth'"),
    'transports_use_containing_world_map_area_projection' => str_contains($js, 'function projectMapFeature(x,y,mapId,record={})')
        && str_contains($js, 'const containing=mapAreas.filter(area =>')
        && str_contains($js, 'if (!area) return null;')
        && str_contains($js, 'return areaPositionInContinent(area,{')
        && str_contains($js, 'const point = projectMapFeature(centerX,centerY,Number(area.map_id),featureRecord)'),
    'azeroth_world_overview_scales_transport_offsets_with_continent_bounds' => str_contains($js, 'function regionOverviewScale(region)')
        && str_contains($js, "currentView.level === 'world' && activeMap === 'azeroth'")
        && str_contains($js, 'const overviewScale = regionOverviewScale(region);')
        && str_contains($js, 'widthFactor*overviewScale.x')
        && str_contains($js, 'heightFactor*overviewScale.y')
        && str_contains($js, 'scale.x*overviewScale.x')
        && str_contains($js, 'scale.y*overviewScale.y'),
    'connected_player_hover_exposes_name_level_race_class_and_zone' => str_contains($js, 'function playerTooltip(player)')
        && str_contains($js, "'Nivel ' + player.level")
        && str_contains($js, 'raceNames[Number(player.race)]')
        && str_contains($js, 'classNames[Number(player.class)]')
        && str_contains($js, 'player.zone || player.map_name ||')
        && str_contains($js, 'group.players.map(playerTooltip)'),
    'boat_icons_cover_wotlk_ports_on_all_three_landmasses' => substr_count($js, 'showInWorldOverview:true') === 20
        && str_contains($js, "zoneCoords:[54.9,97.1]")
        && str_contains($js, "zoneCoords:[21.7,56.5]")
        && str_contains($js, "zoneCoords:[59.9,69.7]")
        && str_contains($js, 'showInWorldOverview:true')
        && str_contains($view, 'data-map-layer="boat"'),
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
    'map_keeps_only_local_transport_icons_and_capitals' => !str_contains($view, 'azeroth.jpg')
        && !str_contains($js, 'azeroth.jpg')
        && str_contains($view, 'assets/img/world-map/markers/boat.png')
        && str_contains($js, "type:'boat'")
        && str_contains($js, "icon:'zepp.png'")
        && str_contains($js, "icon:'tram.png'")
        && !str_contains($js, "icon:'portal.png'")
        && !str_contains($js, "type:'worldboss'"),
    'zone_and_capital_areas_are_hoverable_and_filterable' => str_contains($view, 'data-map-layer="zones"')
        && str_contains($view, 'data-map-layer="cities"')
        && str_contains($js, 'world-map-zone-shape')
        && str_contains($js, 'renderZoneAreaHotspots(region)')
        && str_contains($js, "activeLayers.has('zones')")
        && str_contains($js, "activeLayers.has('cities')")
        && str_contains($js, 'shape.setAttribute(\'data-label\', item.label)')
        && str_contains($js, 'loadZmpZoneGrids()')
        && str_contains($css, '.world-map-zone-shape:hover .world-map-zone-fill'),
    'continent_zone_lists_cover_all_four_expansions' => str_contains($js, "label:'Terrallende'")
        && str_contains($js, "label:'Rasganorte'")
        && str_contains($js, "['sholazar-basin','Cuenca de Sholazar'")
        && str_contains($js, "['blades-edge-mountains','Montañas Filospada'")
        && str_contains($js, "['silithus','Silithus'")
        && str_contains($js, "['alterac-mountains','Montañas de Alterac'"),
    'all_wotlk_zone_level_ranges_are_present_and_displayed' => (function () use ($js): bool {
        preg_match_all("/\\['([^']+)','[^']*',\\d+,\\d+,'([0-9]{1,2}–[0-9]{1,2})'\\]/u", $js, $matches, PREG_SET_ORDER);
        $ranges = [];
        foreach ($matches as $match) {
            $ranges[$match[1]] = $match[2];
        }
        $expected = [
            'elwynn-forest' => '3–10',
            'stranglethorn-vale' => '32–44',
            'the-barrens' => '12–22',
            'azuremyst-isle' => '3–9',
            'hellfire-peninsula' => '58–69',
            'nagrand' => '64–68',
            'borean-tundra' => '68–71',
            'icecrown' => '80–80',
            'wintergrasp' => '80–80',
        ];
        foreach ($expected as $slug => $range) {
            if (($ranges[$slug] ?? null) !== $range) return false;
        }
        return count($ranges) === 63
            && str_contains($js, 'option.textContent = zoneDisplayLabel(zone);')
            && str_contains($js, 'label = zoneDisplayLabel(zone);')
            && str_contains($js, "shape.setAttribute('aria-label', 'Abrir minimapa de ' + zoneDisplayLabel(item));")
            && str_contains($js, 'addCrumb(zoneDisplayLabel(currentView.zone), null, true);');
    })(),
    'all_five_continent_maps_are_full_resolution_and_fit_viewport' => $mapImagesAreFullSize
        && str_contains($js, 'const MAP_WIDTH = 1002;')
        && str_contains($js, 'const MAP_HEIGHT = 668;')
        && str_contains($js, 'function fitMapToViewport()')
        && str_contains($js, "const maximumScale = currentView.level === 'zone' ? 1 : 2.8;")
        && str_contains($js, 'Math.max(0.1, Math.min(maximumScale, calculated))')
        && str_contains($js, 'stage.style.width = (baseWidth * zoom)')
        && str_contains($js, "mapContent.style.transform = 'translate3d(0,0,0) scale(' + zoom + ')")
        && str_contains($js, 'let pinchZoomFrame = 0;')
        && str_contains($js, 'availableWidth / baseWidth, availableHeight / baseHeight')
        && str_contains($css, 'height:min(72vh,760px)')
        && str_contains($css, 'width:1002px;height:668px')
        && str_contains($view, 'data-map-stage'),
    'only_allowed_local_map_marker_assets_exist' => is_file($root . '/assets/img/world-map/markers/capital.svg')
        && is_file($root . '/assets/img/world-map/markers/boat.png')
        && is_file($root . '/assets/img/world-map/markers/zepp.png')
        && is_file($root . '/assets/img/world-map/markers/tram.png')
        && !is_file($root . '/assets/img/world-map/markers/portal.png')
        && !is_file($root . '/assets/img/world-map/markers/dungeon.png')
        && !is_file($root . '/assets/img/world-map/markers/raid.png')
        && !is_file($root . '/assets/img/world-map/markers/worldboss.png'),
    'dalaran_uses_existing_crystalsong_map_image' => str_contains($js, "imagePath:'areas/northrend/crystalsong-forest.webp'")
        && str_contains($js, 'src = zone.imagePath ||'),
    'cursor_coordinates_follow_the_pointer_and_use_zone_local_projection' => str_contains($view, 'data-map-cursor-value')
        && str_contains($js, 'function queueCursorCoordinates(event)')
        && str_contains($js, 'function getCursorZoneCoordinates(point,area,region)')
        && str_contains($js, 'getBoundingClientRect()')
        && str_contains($js, 'result.x.toFixed(2)')
        && str_contains($css, '.world-map-coordinates'),
    'clicking_a_zone_opens_a_zoomed_local_continent_minimap' => str_contains($js, 'function zoomToZoneBounds(bounds)')
        && str_contains($js, 'openZone(region, item, mapBounds)')
        && str_contains($js, "src = zone.imagePath || ('areas/' + currentView.continent")
        && str_contains($js, "currentView.level === 'zone' ? 'continents/' + currentView.continent + '.webp' : null")
        && str_contains($js, 'setMapImage(')
        && str_contains($js, 'zoom = Math.min(8, Math.max(fitZoom, next))')
        && str_contains($js, 'selectedZone.mapBounds = mapBounds')
        && str_contains($js, 'function getZoneBoundsOnContinent(area,region,anchor)')
        && str_contains($js, 'getZoneBoundsOnContinent(area,continent,zone)'),
    'zone_overlays_use_smoothed_contours_from_full_zmp_zone_cells' => str_contains($js, 'function buildSmoothedZonePath(cells, areaId, areaAt, cellX, cellY, fmt)')
        && str_contains($js, 'const boundaryPath = buildSmoothedZonePath(cells, areaId, areaAt, cellX, cellY, fmt);')
        && str_contains($js, 'fill.setAttribute(\'d\', boundaryPath);')
        && str_contains($js, 'outline.setAttribute(\'d\', boundaryPath);')
        && str_contains($js, 'Two Chaikin passes soften the 128x128 ZMP grid')
        && str_contains($js, 'function renderZoneAreaHotspots(region)')
        && str_contains($js, "shape.addEventListener('click', openSelectedZone)")
        && !str_contains($js, 'fillParts.push(')
        && !str_contains($js, 'edgeParts.push(')
        && !str_contains($js, 'const anchor = mapPointForRegion(region, item, true)')
        && !str_contains($js, 'const scale = areaImageScale(area, region)'),
    'fallback_zone_zoom_centers_selected_area_and_accounts_for_fit_scale' => str_contains($js, 'function zoomToZoneBounds(bounds)')
        && str_contains($js, 'setZoom(target)')
        && str_contains($js, '(bounds.x + bounds.width / 2) * zoom - viewport.clientWidth / 2')
        && str_contains($js, '(bounds.y + bounds.height / 2) * zoom - viewport.clientHeight / 2')
        && !str_contains($js, 'const focusX = rect.left + (bounds.x + bounds.width / 2) * fitZoom'),
    'missing_local_zone_image_is_reported_as_fallback' => str_contains($js, "textContent = label + ' · Vista alternativa'")
        && str_contains($js, "textContent = label + ' · No se pudo cargar el mapa'"),
    'dedicated_zone_minimaps_do_not_receive_continent_crop_coordinates' => str_contains($js, 'function setMapImage(src, label, zoneBounds=null, fallbackSrc=null, applyBoundsToImage=false)')
        && str_contains($js, 'if (applyBoundsToImage && zoneBounds)')
        && str_contains($js, 'setMapImage(fallbackSrc, label, zoneBounds, null, true)')
        && str_contains($js, "currentView.level === 'zone' ? currentView.zone.mapBounds || null : null"),
    'stale_map_image_loads_cannot_override_the_current_view' => str_contains($js, 'let mapImageRequest = 0;')
        && str_contains($js, 'const request = ++mapImageRequest')
        && str_contains($js, 'if (request !== mapImageRequest || sizeSynced) return')
        && str_contains($js, 'if (request !== mapImageRequest) return'),
    'stormwind_minimap_asset_and_city_area_are_available' => is_file($root . '/assets/images/world-map/areas/eastern-kingdoms/cities/stormwind-city.webp')
        && str_contains($js, "1519:'stormwind-city'")
        && str_contains($js, "cities:[")
        && str_contains($js, "slug:'stormwind-city'"),
    'stormwind_area_id_is_present_in_eastern_kingdoms_zmp' => (function () use ($zmpZones): bool {
        $encoded = $zmpZones['regions']['eastern-kingdoms'] ?? '';
        $bytes = is_string($encoded) ? base64_decode($encoded, true) : false;
        if (!is_string($bytes) || strlen($bytes) !== 128 * 128 * 2) return false;
        for ($offset = 0; $offset < strlen($bytes); $offset += 2) {
            if (unpack('v', substr($bytes, $offset, 2))[1] === 1519) return true;
        }
        return false;
    })(),
    'local_wotlk_dbc_metadata_is_valid_and_used_before_json_fallback' => (function () use ($root, $mapDataService): bool {
        $schemas = [
            'AreaTable.dbc' => [36, 144],
            'WorldMapArea.dbc' => [11, 44],
            'WorldMapOverlay.dbc' => [17, 68],
        ];
        foreach ($schemas as $file => [$fields, $recordSize]) {
            $path = $root . '/assets/data/world-map/dbc/' . $file;
            $bytes = is_file($path) ? file_get_contents($path) : false;
            if (!is_string($bytes) || strlen($bytes) < 20 || substr($bytes, 0, 4) !== 'WDBC') {
                return false;
            }
            $header = unpack('Vrecords/Vfields/VrecordSize/VstringSize', substr($bytes, 4, 16));
            if (!is_array($header)
                || (int) $header['fields'] !== $fields
                || (int) $header['recordSize'] !== $recordSize
                || strlen($bytes) < 20 + ((int) $header['records'] * $recordSize) + (int) $header['stringSize']
            ) {
                return false;
            }
        }
        return str_contains($mapDataService, "'AreaTable.dbc'")
            && str_contains($mapDataService, "'WorldMapArea.dbc'")
            && str_contains($mapDataService, 'function readDbc')
            && str_contains($mapDataService, 'parent_area_id')
            && str_contains($mapDataService, "'mapAreas' => \$mapAreas");
    })(),
    'boats_zeppelins_and_tram_show_their_real_route_endpoints' => str_contains($view, 'data-map-routes')
        && str_contains($js, 'function renderTransportRoutes(projectedPoints)')
        && str_contains($js, "from:'boat-ruttheran'")
        && str_contains($js, "from:'boat-moaki-unupe'")
        && str_contains($js, "from:'zeppelin-gromgol'")
        && str_contains($js, "to:'zeppelin-vengeance'")
        && str_contains($js, "from:'tram-ironforge'")
        && str_contains($js, "areaId:495,region:'northrend',zoneCoords:[77.5,28]")
        && str_contains($js, "areaId:3537,region:'northrend',zoneCoords:[41.3,53.6]")
        && str_contains($js, "areaId:14,region:'kalimdor',zoneCoords:[50.5,12.7]")
        && str_contains($js, "areaId:14,region:'kalimdor',zoneCoords:[41.3,17.7]"),
    'northrend_flight_layer_is_scoped_and_has_local_icons' => str_contains($view, 'data-map-layer="flight"')
        && str_contains($view, 'assets/img/world-map/markers/flight-alliance.png')
        && str_contains($view, 'assets/img/world-map/markers/flight-horde.png')
        && str_contains($view, 'assets/img/world-map/markers/flight-neutral.png')
        && str_contains($js, "travel: ['boat','zepp','tram','flight']")
        && str_contains($js, 'const northrendFlightMarkers = [')
        && substr_count($js, "type:'flight'") === 39
        && substr_count($js, "type:'flight'") === 0
        && str_contains($js, "currentView.continent === 'northrend'")
        && str_contains($js, 'northrendFlightMarkers.length')
        && substr_count($js, "type:'flight'") === 0
        && is_file($root . '/assets/img/world-map/markers/flight-alliance.png')
        && is_file($root . '/assets/img/world-map/markers/flight-horde.png')
        && is_file($root . '/assets/img/world-map/markers/flight-neutral.png'),
    'future_portal_and_instance_layers_remain_disabled' => !str_contains($view, 'data-map-layer="portal"')
        && !str_contains($view, 'data-map-layer="dungeon"')
        && !str_contains($view, 'data-map-layer="raid"')
        && !str_contains($js, "type:'portal'")
        && !str_contains($js, "type:'dungeon'")
        && !str_contains($js, "type:'raid'"),
    'map_sounds_use_the_saved_interface_preference' => str_contains($layout, 'ui-sounds.js')
        && str_contains($layout, 'data-page-sound-setting')
        && str_contains($interfaceOptionsJs, 'yaniel_page_sounds_enabled_v1')
        && str_contains($interfaceOptionsJs, 'yaniel:ui-sounds-setting')
        && str_contains($uiSoundsJs, 'AudioContext')
        && str_contains($uiSoundsJs, 'yaniel:ui-sound')
        && str_contains($js, "playMapSound('map-open')")
        && str_contains($js, "playMapSound('map-select')")
        && str_contains($js, "playMapSound('map-back')")
        && str_contains($js, "playMapSound('map-tab')")
        && str_contains($js, "playMapSound('map-zoom')"),
    'cursor_and_sound_toggles_are_independent_and_styled' => str_contains($layout, 'data-wow-cursor-setting')
        && str_contains($layout, 'data-page-sound-setting')
        && str_contains($interfaceOptionsJs, 'cursorToggle?.addEventListener')
        && str_contains($interfaceOptionsJs, 'soundToggle?.addEventListener')
        && !str_contains($interfaceOptionsJs, 'if (!options || !cursorToggle) return;')
        && str_contains($interfaceOptionsCss, '.interface-options-footer-actions'),
    'site_background_covers_the_page_and_can_be_changed_or_rotated' => str_contains($layout, 'page-background.css')
        && str_contains($layout, 'data-page-background-next')
        && str_contains($layout, 'data-page-background-auto-setting')
        && str_contains($interfaceOptionsJs, 'yaniel_page_background_index_v1')
        && str_contains($interfaceOptionsJs, 'yaniel_page_background_auto_v1')
        && str_contains($interfaceOptionsJs, '60000')
        && str_contains($pageBackgroundCss, 'position: fixed')
        && str_contains($pageBackgroundCss, 'background-size: cover')
        && is_file($root . '/Img/fondo.jpeg')
        && is_file($root . '/assets/images/wintergrasp.webp'),
];
$failed = array_keys(array_filter($checks, static fn(bool $ok): bool => !$ok));
foreach ($checks as $name => $ok) echo ($ok ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
if ($failed !== []) { fwrite(STDERR, 'Failed: ' . implode(', ', $failed) . PHP_EOL); exit(1); }
echo "OK: interactive world map integration checks passed." . PHP_EOL;
