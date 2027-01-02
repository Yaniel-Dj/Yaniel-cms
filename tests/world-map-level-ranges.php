<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$js = (string) file_get_contents($root . '/assets/js/world-map.js');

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
] as $required) {
    if (!str_contains($js, $required)) {
        $failed[] = 'missing_display_use_' . $required;
    }
}

if ($failed !== []) {
    fwrite(STDERR, '[FAIL] ' . implode(', ', $failed) . PHP_EOL);
    exit(1);
}

echo '[OK] 63 rangos de nivel WotLK 3.3.5a verificados.' . PHP_EOL;
echo '[OK] Los niveles se muestran en el selector, título de zona, ruta y ayuda del mapa.' . PHP_EOL;
