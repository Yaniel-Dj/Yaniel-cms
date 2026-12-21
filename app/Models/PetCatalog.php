<?php
declare(strict_types=1);

namespace Yaniel\\Models;

/** Local WotLK 3.3.5a catalogue of non-combat companion pets. */
final class PetCatalog
{
    private static ?array $cached = null;

    public static function all(): array
    {
        if (self::$cached !== null) return self::$cached;
        $root = defined('YANIEL_ROOT') ? YANIEL_ROOT : dirname(__DIR__, 2);
        $path = $root . '/database/seeds/pets_wotlk.json';
        if (!is_file($path) || !is_readable($path)) return self::$cached = [];
        $decoded = json_decode((string) file_get_contents($path), true);
        $rows = is_array($decoded) ? ($decoded['pets'] ?? []) : [];
        $pets = [];
        $seen = [];
        foreach ($rows as $row) {
            if (!is_array($row)) continue;
            $key = trim((string) ($row['key'] ?? ''));
            $name = trim((string) ($row['name_es'] ?? ''));
            $category = (string) ($row['category'] ?? 'companion');
            $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($row['spell_ids'] ?? [])), static fn(int $id): bool => $id > 0)));
            if ($key === '' || $name === '' || isset($seen[$key]) || !$ids) continue;
            if (!in_array($category, ['companion', 'dragon', 'mechanical', 'seasonal'], true)) $category = 'companion';
            $pets[] = ['key' => $key, 'name_es' => $name, 'spell_ids' => $ids, 'category' => $category];
            $seen[$key] = true;
        }
        usort($pets, static fn(array $a, array $b): int => strcasecmp($a['name_es'], $b['name_es']));
        return self::$cached = $pets;
    }

    public static function spellIds(): array
    {
        $ids = [];
        foreach (self::all() as $pet) foreach ($pet['spell_ids'] as $id) $ids[$id] = $id;
        return array_values($ids);
    }
}
