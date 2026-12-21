<?php
declare(strict_types=1);
namespace Yaniel\Models;

/** Local WotLK 3.3.5a mount catalogue with optional verified acquisition facts. */
final class MountCatalog
{
    private static ?array $cached = null;
    public static function all(): array
    {
        if (self::$cached !== null) return self::$cached;
        $root = defined('YANIEL_ROOT') ? YANIEL_ROOT : dirname(__DIR__, 2);
        $path = $root . '/database/seeds/mounts_wotlk.json';
        if (!is_file($path) || !is_readable($path)) return self::$cached = [];
        $decoded = json_decode((string) file_get_contents($path), true);
        $rows = is_array($decoded) && is_array($decoded['mounts'] ?? null) ? $decoded['mounts'] : [];
        $customPath = $root . '/database/seeds/mounts_custom_yaniel.json';
        $customData = is_file($customPath) && is_readable($customPath) ? json_decode((string) file_get_contents($customPath), true) : [];
        $customRows = is_array($customData) && is_array($customData['mounts'] ?? null) ? $customData['mounts'] : [];
        $rows = array_merge($rows, $customRows);
        $detailPath = $root . '/database/seeds/mounts_wotlk_details.json';
        $detailData = is_file($detailPath) && is_readable($detailPath) ? json_decode((string) file_get_contents($detailPath), true) : [];
        $details = is_array($detailData) ? $detailData : [];
        $overridePath = $root . '/storage/data/mounts_overrides.json';
        $overrideData = is_file($overridePath) && is_readable($overridePath) ? json_decode((string) file_get_contents($overridePath), true) : [];
        $overrides = is_array($overrideData) ? $overrideData : [];
        $mounts = []; $seen = [];
        foreach ($rows as $row) {
            if (!is_array($row)) continue;
            $key = (string)($row['key'] ?? ''); $name = trim((string)($row['name_es'] ?? ''));
            $type = (string)($row['type'] ?? 'ground');
            if ($key === '' || isset($seen[$key]) || $name === '') continue;
            if (!in_array($type, ['ground','flying','aquatic'], true)) $type = 'ground';
            $spellIds = array_values(array_unique(array_filter(array_map('intval',(array)($row['spell_ids'] ?? [])),static function (int $id): bool { return $id > 0; })));
            if (!$spellIds) continue;
            $override = is_array($overrides[$key] ?? null) ? $overrides[$key] : [];
            $fact = is_array($details[$key] ?? null) ? $details[$key] : [];
            $mounts[] = [
                'key'=>$key,
                'name_es'=>trim((string)($override['name_es'] ?? '')) !== '' ? trim((string)$override['name_es']) : $name,
                'image'=>(string)($override['image'] ?? ''),
                'images'=>array_values(array_unique(array_filter(array_map(static function ($image): string { return basename((string) $image); }, (array) ($override['images'] ?? [$override['image'] ?? ''])), static function (string $image): bool { return $image !== '' && $image === basename($image); }))),
                'spell_ids'=>$spellIds,'type'=>$type,
                'source_type'=>(string)($fact['source_type'] ?? $row['source_type'] ?? ''),
                'faction'=>(string)($fact['faction'] ?? $row['faction'] ?? ''),
                'speed_percent'=>isset($fact['speed_percent']) ? (int)$fact['speed_percent'] : (isset($row['speed_percent']) ? (int)$row['speed_percent'] : null),
                'reputation'=>(string)($fact['reputation'] ?? $row['reputation'] ?? ''),
                'required_level'=>isset($fact['required_level']) ? (int)$fact['required_level'] : (isset($row['required_level']) ? (int)$row['required_level'] : null),
                'riding_skill'=>isset($fact['riding_skill']) ? (int)$fact['riding_skill'] : (isset($row['riding_skill']) ? (int)$row['riding_skill'] : null),
                'source_name'=>(string)($fact['source_name'] ?? $row['source_name'] ?? ''),
                'location'=>(string)($fact['location'] ?? $row['location'] ?? ''),
                'source_detail'=>(string)($fact['source_detail'] ?? $row['source_detail'] ?? ''),
                'drop_chance'=>(string)($fact['drop_chance'] ?? ''),
                'class'=>(string)($fact['class'] ?? ''),
                'profession'=>(string)($fact['profession'] ?? ''),
                'obtainable'=>isset($fact['obtainable']) ? (bool)$fact['obtainable'] : null,
                'description'=>(string)($fact['description'] ?? $row['description'] ?? ''),
                'custom'=>!empty($row['custom']),
                'item_entries'=>array_values(array_unique(array_filter(array_map('intval', (array) ($row['item_entries'] ?? [])), static function (int $id): bool { return $id > 0; }))),
            ];
            $seen[$key] = true;
        }
        usort($mounts, static function (array $a, array $b): int { return strcasecmp($a['name_es'], $b['name_es']); });
        return self::$cached = $mounts;
    }
    public static function spellIds(): array
    {
        $ids=[]; foreach(self::all() as $mount) foreach($mount['spell_ids'] as $id) $ids[$id]=$id;
        return array_values($ids);
    }
}
