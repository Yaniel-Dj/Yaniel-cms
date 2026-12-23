<?php
declare(strict_types=1);

namespace Yaniel\Support;

use RuntimeException;

/**
 * Converts WotLK character_talent spell IDs and character_glyphs property IDs
 * into the local, Spanish talent-tree data used by the calculator.
 */
final class ArmoryTalentPresenter
{
    private const CLASS_NAMES = [
        1 => 'Warrior', 2 => 'Paladin', 3 => 'Hunter', 4 => 'Rogue',
        5 => 'Priest', 6 => 'Deathknight', 7 => 'Shaman', 8 => 'Mage',
        9 => 'Warlock', 11 => 'Druid',
    ];

    /** @var array<string,mixed>|null */
    private static ?array $cache = null;

    public static function empty(): array
    {
        return [
            'available' => false,
            'active_spec' => 0,
            'specs' => [],
            'message' => 'No hay configuraciones de talentos disponibles.',
        ];
    }

    /**
     * @param array<int,array<string,mixed>> $talentRows
     * @param array<int,array<string,mixed>> $glyphRows
     */
    public static function build(
        int $classId,
        array $talentRows,
        array $glyphRows,
        int $activeSpec = 0,
        int $groupCount = 1
    ): array {
        $className = self::CLASS_NAMES[$classId] ?? '';
        if ($className === '') return self::empty();

        $catalog = self::catalog();
        $classData = $catalog['talents']['classes'][$className] ?? null;
        $spellClass = $catalog['spellMap']['classes'][$className]['talents'] ?? null;
        if (!is_array($classData) || !is_array($spellClass)) return self::empty();

        $spellLookup = [];
        foreach ($spellClass as $talentId => $mapping) {
            foreach ((array) ($mapping['ranks'] ?? []) as $rankIndex => $spellId) {
                $spellId = (int) $spellId;
                if ($spellId > 0) {
                    $spellLookup[$spellId] = [
                        'talent_id' => (int) $talentId,
                        'rank' => $rankIndex + 1,
                    ];
                }
            }
        }

        $ranksBySpec = [0 => [], 1 => []];
        foreach ($talentRows as $row) {
            $spellId = (int) ($row['value'] ?? 0);
            $mapping = $spellLookup[$spellId] ?? null;
            if ($mapping === null) continue;

            $talentId = $mapping['talent_id'];
            $rank = $mapping['rank'];
            foreach ((array) ($row['specs'] ?? [0]) as $spec) {
                $spec = (int) $spec;
                if ($spec !== 0 && $spec !== 1) continue;
                $ranksBySpec[$spec][$talentId] = max(
                    (int) ($ranksBySpec[$spec][$talentId] ?? 0),
                    $rank
                );
            }
        }

        $glyphSlotsBySpec = [0 => array_fill(0, 6, 0), 1 => array_fill(0, 6, 0)];
        foreach ($glyphRows as $row) {
            $spec = (int) ($row['spec'] ?? 0);
            if ($spec !== 0 && $spec !== 1) continue;
            $values = array_values((array) ($row['glyphs'] ?? []));
            for ($slot = 0; $slot < 6; $slot++) {
                $glyphSlotsBySpec[$spec][$slot] = (int) ($values[$slot] ?? 0);
            }
        }

        $activeSpec = max(0, min(1, $activeSpec));
        $groupCount = max(1, min(2, $groupCount));
        $specIndexes = [0];
        $secondHasData = $ranksBySpec[1] !== []
            || array_filter($glyphSlotsBySpec[1], static fn(int $id): bool => $id > 0) !== [];
        if ($groupCount > 1 || $secondHasData || $activeSpec === 1) $specIndexes[] = 1;

        $specs = [];
        foreach ($specIndexes as $specIndex) {
            $trees = [];
            $totalPoints = 0;
            $dominantTree = null;
            foreach ((array) ($classData['trees'] ?? []) as $treeIndex => $tree) {
                $treeTalents = [];
                $treePoints = 0;
                foreach ((array) ($classData['talents'] ?? []) as $talent) {
                    if ((int) ($talent['tree'] ?? -1) !== (int) $treeIndex) continue;
                    $talentId = (int) ($talent['id'] ?? -1);
                    $rank = (int) ($ranksBySpec[$specIndex][$talentId] ?? 0);
                    $rank = max(0, min((int) ($talent['max'] ?? 0), $rank));
                    $treePoints += $rank;

                    $treeKey = (string) ($tree['key'] ?? '');
                    $classKey = (string) ($classData['key'] ?? '');
                    $iconBase = 'assets/img/calculador-talentos/shared/global/talents/'
                        . $classKey . '/images/' . $treeKey . '/' . (string) ($talent['icon'] ?? '');
                    $relativeIcon = $rank > 0 ? $iconBase . '.jpg' : $iconBase . '-off.jpg';
                    $root = defined('YANIEL_ROOT') ? YANIEL_ROOT : dirname(__DIR__, 2);
                    if (!is_file($root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeIcon))) {
                        $relativeIcon = $iconBase . '.jpg';
                    }
                    if (!is_file($root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeIcon))) {
                        $relativeIcon = 'assets/img/calculador-talentos/class-images/' . $classKey . '.png';
                    }

                    $descriptions = (array) ($talent['descriptionsEs'] ?? $talent['descriptions'] ?? []);
                    $description = $rank > 0 ? (string) ($descriptions[$rank - 1] ?? '') : '';
                    $treeTalents[] = [
                        'id' => $talentId,
                        'name' => (string) ($talent['nameEs'] ?? $talent['name'] ?? ''),
                        'max' => (int) ($talent['max'] ?? 0),
                        'rank' => $rank,
                        'row' => max(1, (int) ($talent['row'] ?? 1)),
                        'col' => max(1, (int) ($talent['col'] ?? 1)),
                        'icon' => '/' . $relativeIcon,
                        'description' => $description,
                    ];
                }

                $totalPoints += $treePoints;
                if ($dominantTree === null || $treePoints > $dominantTree['points']) {
                    $dominantTree = [
                        'name' => (string) ($tree['nameEs'] ?? $tree['name'] ?? ''),
                        'points' => $treePoints,
                    ];
                }
                $trees[] = [
                    'name' => (string) ($tree['nameEs'] ?? $tree['name'] ?? ''),
                    'key' => (string) ($tree['key'] ?? ''),
                    'points' => $treePoints,
                    'talents' => $treeTalents,
                ];
            }

            $glyphGroups = ['major' => [], 'minor' => []];
            $glyphClass = (array) ($catalog['glyphs']['classes'][$className] ?? []);
            $glyphClassIcons = (array) ($catalog['glyphIcons']['classes'][$className] ?? []);
            foreach (['major', 'minor'] as $type) {
                $entries = (array) ($glyphClass[$type] ?? []);
                $localIconName = (string) ($glyphClassIcons[$type . 'Icon'] ?? '');
                $relativeGlyphIcon = 'assets/img/calculador-talentos/shared/global/glyphs/' . basename($localIconName);
                $root = defined('YANIEL_ROOT') ? YANIEL_ROOT : dirname(__DIR__, 2);
                if ($localIconName === '' || !is_file($root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeGlyphIcon))) {
                    $relativeGlyphIcon = 'assets/img/calculador-talentos/shared/global/glyphs/glyph-placeholder.svg';
                }

                for ($slot = 0; $slot < 3; $slot++) {
                    $glyphId = (int) ($glyphSlotsBySpec[$specIndex][$type === 'major' ? $slot : $slot + 3] ?? 0);
                    $glyph = null;
                    if ($glyphId > 0) {
                        foreach ($entries as $entry) {
                            $propertyId = (int) ($entry['propertyId'] ?? $entry['id'] ?? 0);
                            if ($propertyId === $glyphId) {
                                $glyph = [
                                    'id' => $glyphId,
                                    'name' => (string) ($entry['nameEs'] ?? 'Glifo'),
                                    'effect' => (string) ($entry['effectEs'] ?? ''),
                                    'icon' => '/' . $relativeGlyphIcon,
                                ];
                                break;
                            }
                        }
                    }
                    $glyphGroups[$type][] = ['slot' => $slot + 1, 'glyph' => $glyph];
                }
            }

            $specs[] = [
                'index' => $specIndex,
                'label' => $specIndex === 0 ? 'Primera especialización' : 'Segunda especialización',
                'active' => $specIndex === $activeSpec,
                'points' => $totalPoints,
                'dominant_tree' => $dominantTree,
                'trees' => $trees,
                'glyphs' => $glyphGroups,
            ];
        }

        return [
            'available' => true,
            'active_spec' => $activeSpec,
            'specs' => $specs,
            'total_talents' => count((array) ($classData['talents'] ?? [])),
            'message' => '',
        ];
    }

    /** @return array<string,array<string,mixed>> */
    private static function catalog(): array
    {
        if (self::$cache !== null) return self::$cache;

        $root = defined('YANIEL_ROOT') ? YANIEL_ROOT : dirname(__DIR__, 2);
        $files = [
            'talents' => 'assets/data/wotlk-talent-data.json',
            'spellMap' => 'assets/data/wotlk-talent-spell-map.json',
            'glyphs' => 'assets/data/wotlk-glyph-data-335a-es.json',
            'glyphIcons' => 'assets/data/wotlk-glyph-class-icons.json',
        ];
        $catalog = [];
        foreach ($files as $key => $relativePath) {
            $path = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
            if (!is_file($path)) throw new RuntimeException('Falta el catálogo local de talentos o glifos.');
            $decoded = json_decode((string) file_get_contents($path), true);
            if (!is_array($decoded)) throw new RuntimeException('El catálogo local de talentos o glifos no es válido.');
            $catalog[$key] = $decoded;
        }
        self::$cache = $catalog;
        return self::$cache;
    }
}
