<?php
declare(strict_types=1);

namespace Yaniel\Models;

/**
 * Local WotLK 3.3.5a mount catalogue. Kept in a JSON seed so server owners can
 * add custom mounts without importing anything into AzerothCore databases.
 */
final class MountCatalog
{
    private static ?array $cached = null;

    public static function all(): array
    {
        if (self::$cached !== null) return self::$cached;

        $root = defined('YANIEL_ROOT') ? YANIEL_ROOT : dirname(__DIR__, 2);
        $path = $root . '/database/seeds/mounts_wotlk.json';
        if (!is_file($path) || !is_readable($path)) {
            self::$cached = [];
            return self::$cached;
        }

        $decoded = json_decode((string) file_get_contents($path), true);
        $rows = is_array($decoded) ? ($decoded['mounts'] ?? []) : [];
        $mounts = [];
        $seenKeys = [];

        foreach ($rows as $row) {
            if (!is_array($row)) continue;
            $key = (string) ($row['key'] ?? '');
            $nameEs = trim((string) ($row['name_es'] ?? ''));
            $nameEn = trim((string) ($row['name_en'] ?? ''));
            $type = (string) ($row['type'] ?? 'ground');
            if ($key === '' || isset($seenKeys[$key]) || $nameEs === '' || $nameEn === '') continue;
            if (!in_array($type, ['ground', 'flying', 'aquatic'], true)) $type = 'ground';

            $spellIds = array_values(array_unique(array_filter(
                array_map('intval', (array) ($row['spell_ids'] ?? [])),
                static fn(int $id): bool => $id > 0
            )));
            if (!$spellIds) continue;

            $mounts[] = [
                'key' => $key,
                'name_es' => $nameEs,
                'name_en' => $nameEn,
                'spell_ids' => $spellIds,
                'type' => $type,
            ];
            $seenKeys[$key] = true;
        }

        usort($mounts, static fn(array $a, array $b): int => strcasecmp($a['name_es'], $b['name_es']));
        self::$cached = $mounts;
        return self::$cached;
    }

    public static function spellIds(): array
    {
        $ids = [];
        foreach (self::all() as $mount) {
            foreach ($mount['spell_ids'] as $spellId) $ids[$spellId] = $spellId;
        }
        return array_values($ids);
    }
}
