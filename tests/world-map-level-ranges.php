<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$js = (string) file_get_contents($root . '/assets/js/world-map.js');
$view = (string) file_get_contents($root . '/app/Views/world-map/index.php');
$css = (string) file_get_contents($root . '/assets/css/world-map.css');

preg_match_all(
    "/\\['([^']+)','[^']*',\\d+,\\d+,'([0-9]{1,2}–[0-9]{1,2})'\\]/u",
    $js,
    $matches,
    PREG_SET_ORDER
);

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

$failed = [];
if (count($ranges) !== 63) {
    $failed[] = 'expected_63_zone_ranges_found_' . count($ranges);
}
foreach ($expected as $slug => $range) {
    if (($ranges[$slug] ?? null) !== $range) {
        $failed[] = 'incorrect_range_' . $slug;
    }
}
foreach ([
    'option.textContent = zoneDisplayLabel(zone);',
    'label = zoneDisplayLabel(zone);',
    "shape.setAttribute('aria-label', 'Abrir minimapa de ' + zoneDisplayLabel(item));",
    'addCrumb(zoneDisplayLabel(currentView.zone), null, true);',
    'function renderZoneDirectory()',
    'button.dataset.mapZoneDirectoryOpen = \'true\';',
    'renderZoneDirectory();',
    'function buildSmoothedZonePath(cells, areaId, areaAt, cellX, cellY, fmt)',
    'const cacheKey = region + \':\' + areaId;',
    'zoneBoundaryPathCache.set(cacheKey, boundaryPath);',
    'const clipId = \'world-map-zone-clip-\' + region.replace(/[^a-z0-9-]/gi, \'-\') + \'-\' + areaId;',
    'glow.setAttribute(\'clip-path\', \'url(#\' + clipId + \')\');',
    'shape.append(fill, glow, outline);',
    'labelLevel.textContent = rangeLabel;',
    'const bounds = fill.getBBox();',
    'let pendingAutomaticLevelPoint=null;',
    'function scheduleAutomaticLevelTransition(mapPoint=null)',
    'pendingAutomaticLevelPoint={x:Number(mapPoint.x),y:Number(mapPoint.y)};',
    'const point=pendingAutomaticLevelPoint||getViewportCenterMapPoint();',
    'scheduleAutomaticLevelTransition(automaticPoint);',
    'scheduleAutomaticLevelTransition(point);',
    "if (currentView.level !== 'world' || activeMap !== 'azeroth') return;",
    'hotspotsLayer.replaceChildren();',
] as $required) {
    if (!str_contains($js, $required)) {
        $failed[] = 'missing_display_use_' . $required;
    }
}

foreach ([
    'data-map-zone-directory',
    'data-map-zone-directory-region="eastern-kingdoms"',
    'data-map-zone-directory-region="kalimdor"',
    'data-map-zone-directory-region="outland"',
    'data-map-zone-directory-region="northrend"',
] as $required) {
    if (!str_contains($view, $required)) $failed[] = 'missing_zone_directory_markup_' . $required;
}
foreach ([
    '.world-map-zone-directory-item',
    '.world-map-zone-directory-level',
    '.world-map-zone-hover-label',
    '.world-map-zone-shape:hover .world-map-zone-hover-label',
    '.world-map-zone-shape:hover .world-map-zone-glow',
    '.world-map-zone-glow',
] as $required) {
    if (!str_contains($css, $required)) $failed[] = 'missing_zone_directory_or_hover_style_' . $required;
}

if (str_contains($js, 'const bounds = shape.getBBox();')) {
    $failed[] = 'hover_label_must_not_expand_zone_zoom_bounds';
}

if ($failed !== []) {
    fwrite(STDERR, '[FAIL] ' . implode(', ', $failed) . PHP_EOL);
    exit(1);
}

echo '[OK] 63 rangos de nivel WotLK 3.3.5a verificados.' . PHP_EOL;
echo '[OK] Los niveles se muestran en selector, títulos, ruta, directorio visible y etiqueta al pasar el cursor.' . PHP_EOL;
echo '[OK] Los contornos de las zonas usan trayectorias suavizadas en lugar de cuadrados por celda.' . PHP_EOL;
