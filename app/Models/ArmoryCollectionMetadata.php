<?php
declare(strict_types=1);

namespace Yaniel\Models;

use PDO;
use Throwable;

/**
 * Enriches the local WotLK catalogue with facts from the configured world DB.
 * All lookups are read-only and optional: a missing table/version falls back to
 * the local seed rather than breaking the armory.
 */
final class ArmoryCollectionMetadata
{
    private const CACHE_TTL_SECONDS = 43200; // 12 hours; world metadata changes infrequently.

    private const CLASS_NAMES = [
        1 => 'Guerrero', 2 => 'Paladín', 4 => 'Cazador', 8 => 'Pícaro',
        16 => 'Sacerdote', 32 => 'Caballero de la Muerte', 64 => 'Chamán',
        128 => 'Mago', 256 => 'Brujo', 1024 => 'Druida',
    ];

    private const PROFESSION_NAMES = [
        164 => 'Herrería', 165 => 'Peletería', 171 => 'Alquimia',
        182 => 'Herboristería', 186 => 'Minería', 197 => 'Sastrería',
        202 => 'Ingeniería', 185 => 'Cocina', 356 => 'Pesca', 333 => 'Encantamiento',
    ];

    private const REPUTATION_NAMES = [
        47 => 'Forjaz', 69 => 'Darnassus', 72 => 'Ventormenta', 76 => 'Orgrimmar',
        530 => 'Lanza Negra', 930 => 'El Exodar', 932 => 'Los Aldor',
        933 => 'El Consorcio', 934 => 'Los Arúspices', 935 => "Los Sha'tar",
        941 => "Los Mag'har", 942 => 'Expedición Cenarion', 1037 => 'Vanguardia de la Alianza',
        1050 => 'Expedición de Denuedo', 1052 => 'Expedición de la Horda',
        1073 => "Los Kalu'ak", 1090 => 'Kirin Tor',
        1091 => 'Acuerdo del Reposo del Dragón', 1094 => 'Pacto de Plata',
        1098 => 'Caballeros de la Espada de Ébano', 1106 => 'Cruzada Argenta',
        1156 => 'Veredicto Cinéreo',
    ];

    private const RAID_MAPS = [533, 615, 616, 603, 624, 631, 649];
    private const DUNGEON_MAPS = [574, 575, 576, 578, 595, 599, 600, 601, 602, 604, 608, 619, 632, 650, 658];

    private const MAP_NAMES = [
        0 => 'Reinos del Este', 1 => 'Kalimdor', 530 => 'Terrallende',
        571 => 'Rasganorte', 533 => 'Naxxramas', 574 => 'Fortaleza de Utgarde',
        575 => 'Pináculo de Utgarde', 576 => 'El Nexo', 578 => 'Oculus',
        595 => 'La Matanza de Stratholme', 599 => 'Cámaras de Piedra',
        600 => 'Fortaleza de Drak’Tharon', 601 => 'Azjol-Nerub',
        602 => 'Cámaras de Relámpagos', 603 => 'Ulduar', 604 => 'Gundrak',
        608 => 'El Bastión Violeta', 615 => 'El Sagrario Obsidiana',
        616 => 'El Ojo de la Eternidad', 619 => 'Ahn’kahet',
        624 => 'Cámara de Archavon', 631 => 'Ciudadela de la Corona de Hielo',
        632 => 'Forja de Almas', 649 => 'Prueba del Cruzado',
        650 => 'Foso de Saron', 658 => 'Cámaras de Reflexión',
    ];

    public static function enrichMounts(PDO $world, array $mounts): array
    {
        return self::enrich($world, $mounts, 'mount');
    }

    public static function discoverPets(PDO $world, array $seedPets): array
    {
        return self::enrich($world, $seedPets, 'pet');
    }

    private static function enrich(PDO $world, array $catalogue, string $kind): array
    {
        $fingerprint = self::catalogueFingerprint($catalogue);
        $cachePath = self::cachePath($kind, $fingerprint);

        if ($cachePath === null) {
            return self::buildEnrichedCatalogue($world, $catalogue, $kind) ?? $catalogue;
        }

        $cached = self::readCache($cachePath, $fingerprint);
        if ($cached !== null) {
            return $cached;
        }

        // Prevent simultaneous first visits from running the same expensive world queries.
        $lock = @fopen($cachePath . '.lock', 'c');
        if (!is_resource($lock) || !@flock($lock, LOCK_EX)) {
            if (is_resource($lock)) {
                @fclose($lock);
            }
            $result = self::buildEnrichedCatalogue($world, $catalogue, $kind);
            if ($result !== null) {
                self::writeCache($cachePath, $fingerprint, $result);
            }
            return $result ?? $catalogue;
        }

        try {
            // Another request may have populated the cache while this request waited.
            $cached = self::readCache($cachePath, $fingerprint);
            if ($cached !== null) {
                return $cached;
            }

            $result = self::buildEnrichedCatalogue($world, $catalogue, $kind);
            if ($result !== null) {
                self::writeCache($cachePath, $fingerprint, $result);
            }
            return $result ?? $catalogue;
        } finally {
            @flock($lock, LOCK_UN);
            @fclose($lock);
        }
    }

    /**
     * Build shared catalogue metadata only. Per-character ownership is applied later
     * by ArmoryRepository, so this cache never contains a character's private state.
     */
    private static function buildEnrichedCatalogue(PDO $world, array $catalogue, string $kind): ?array
    {
        try {
            $subclasses = $kind === 'mount' ? [5] : [2, 3];
            $rows = self::loadItemRows($world, $subclasses);
            if (!$rows) return $catalogue;

            $itemIds = [];
            $bySpell = [];
            foreach ($rows as $row) {
                $itemId = (int) ($row['entry'] ?? 0);
                if ($itemId > 0) $itemIds[$itemId] = $itemId;
                foreach (self::learnedSpellIds($row) as $spellId) {
                    $bySpell[$spellId][] = $row;
                }
            }
            if (!$bySpell) return $catalogue;

            $localNames = self::loadSpanishItemNames($world, array_values($itemIds));
            $sources = self::loadSources($world, array_values($itemIds));

            if ($kind === 'mount') {
                foreach ($catalogue as &$entry) {
                    $matched = [];
                    foreach ((array) ($entry['spell_ids'] ?? []) as $spellId) {
                        foreach ($bySpell[(int) $spellId] ?? [] as $itemRow) $matched[(int) $itemRow['entry']] = $itemRow;
                    }
                    if ($matched) $entry = self::applyFacts($entry, array_values($matched), $localNames, $sources);
                }
                unset($entry);
                return $catalogue;
            }

            $seedBySpell = [];
            foreach ($catalogue as $pet) {
                foreach ((array) ($pet['spell_ids'] ?? []) as $spellId) {
                    $seedBySpell[(int) $spellId] = $pet;
                }
            }

            $pets = [];
            foreach ($bySpell as $spellId => $itemRows) {
                foreach ($itemRows as $itemRow) {
                    $itemId = (int) ($itemRow['entry'] ?? 0);
                    if ($itemId <= 0) continue;
                    $seed = $seedBySpell[(int) $spellId] ?? null;
                    $resolvedName = trim((string) ($localNames[$itemId] ?? ''));
                    if ($resolvedName === '') $resolvedName = trim((string) ($itemRow['name'] ?? ''));
                    if ($resolvedName === '') continue;

                    $groupKey = $seed ? 'seed:' . (string) $seed['key'] : 'name:' . self::normaliseName($resolvedName);
                    if (!isset($pets[$groupKey])) {
                        $pets[$groupKey] = $seed ?: [
                            'key' => 'world_' . $itemId,
                            'name_es' => $resolvedName,
                            'spell_ids' => [],
                            'category' => (int) ($itemRow['subclass'] ?? 2) === 3 ? 'seasonal' : self::petCategory($resolvedName),
                        ];
                        $pets[$groupKey]['item_entries'] = [];
                    }
                    $pets[$groupKey]['spell_ids'][] = (int) $spellId;
                    $pets[$groupKey]['item_entries'][] = $itemId;
                    $pets[$groupKey] = self::applyFacts($pets[$groupKey], [$itemRow], $localNames, $sources);
                }
            }

            foreach ($pets as &$pet) {
                $pet['spell_ids'] = array_values(array_unique(array_filter(array_map('intval', (array) $pet['spell_ids']))));
                $pet['item_entries'] = array_values(array_unique(array_filter(array_map('intval', (array) ($pet['item_entries'] ?? [])))));
            }
            unset($pet);
            $matchedSeedKeys = [];
            foreach ($pets as $pet) {
                foreach ((array) ($pet['spell_ids'] ?? []) as $petSpellId) {
                    if (isset($seedBySpell[(int) $petSpellId])) $matchedSeedKeys[(string) $seedBySpell[(int) $petSpellId]['key']] = true;
                }
            }
            foreach ($catalogue as $seedPet) {
                if (!isset($matchedSeedKeys[(string) ($seedPet['key'] ?? '')])) $pets['seed:' . (string) $seedPet['key']] = $seedPet;
            }
            $pets = array_values($pets);
            usort($pets, static fn(array $a, array $b): int => strcasecmp((string) $a['name_es'], (string) $b['name_es']));
            return $pets ?: $catalogue;
        } catch (Throwable $exception) {
            error_log('[armory:collection-metadata] ' . $exception->getMessage());
            return null;
        }
    }

    private static function catalogueFingerprint(array $catalogue): string
    {
        $encoded = json_encode($catalogue, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return hash('sha256', is_string($encoded) ? $encoded : serialize($catalogue));
    }

    private static function cachePath(string $kind, string $fingerprint): ?string
    {
        $root = defined('YANIEL_ROOT') ? YANIEL_ROOT : dirname(__DIR__, 2);
        $directory = $root . '/storage/cache';
        if (!is_dir($directory) && !@mkdir($directory, 0775, true) && !is_dir($directory)) {
            return null;
        }
        if (!is_writable($directory)) {
            return null;
        }

        return $directory . '/armory-collection-' . $kind . '-v1-' . $fingerprint . '.json';
    }

    private static function readCache(string $path, string $fingerprint): ?array
    {
        if (!is_file($path) || !is_readable($path)) {
            return null;
        }

        $payload = json_decode((string) @file_get_contents($path), true);
        if (!is_array($payload)
            || (int) ($payload['version'] ?? 0) !== 1
            || !hash_equals($fingerprint, (string) ($payload['fingerprint'] ?? ''))
            || !is_array($payload['items'] ?? null)
        ) {
            return null;
        }

        $createdAt = (int) ($payload['created_at'] ?? 0);
        $age = time() - $createdAt;
        if ($createdAt <= 0 || $age < 0 || $age > self::CACHE_TTL_SECONDS) {
            return null;
        }

        return $payload['items'];
    }

    private static function writeCache(string $path, string $fingerprint, array $items): void
    {
        try {
            $json = json_encode([
                'version' => 1,
                'created_at' => time(),
                'fingerprint' => $fingerprint,
                'items' => $items,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if (!is_string($json)) {
                return;
            }

            $temporaryPath = $path . '.' . bin2hex(random_bytes(6)) . '.tmp';
            if (@file_put_contents($temporaryPath, $json, LOCK_EX) === false) {
                return;
            }
            @chmod($temporaryPath, 0660);
            if (!@rename($temporaryPath, $path)) {
                @unlink($temporaryPath);
            }
        } catch (Throwable $exception) {
            // Caching is an optimization only; a cache write must never break the armory.
            error_log('[armory:collection-cache] ' . $exception->getMessage());
        }
    }

    private static function loadItemRows(PDO $world, array $subclasses): array
    {
        $subPlaceholders = implode(',', array_fill(0, count($subclasses), '?'));
        $spellColumns = [];
        for ($i = 1; $i <= 5; $i++) {
            $spellColumns[] = "spellid_{$i}";
            $spellColumns[] = "spelltrigger_{$i}";
        }
        $sql = 'SELECT entry,name,class,subclass,RequiredLevel,RequiredSkill,RequiredSkillRank,'
            . 'RequiredReputationFaction,RequiredReputationRank,AllowableClass,AllowableRace,FlagsExtra,'
            . implode(',', $spellColumns)
            . " FROM item_template WHERE class = 15 AND subclass IN ({$subPlaceholders})";
        $stmt = $world->prepare($sql);
        $stmt->execute($subclasses);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /** Item trigger 6 teaches the spell in that item-spell slot (WotLK item_template). */
    private static function learnedSpellIds(array $row): array
    {
        $ids = [];
        for ($i = 1; $i <= 5; $i++) {
            $id = (int) ($row["spellid_{$i}"] ?? 0);
            $trigger = (int) ($row["spelltrigger_{$i}"] ?? 0);
            if ($id > 0 && $trigger === 6) $ids[$id] = $id;
        }
        // Older/custom rows may store the learned spell directly in slot 1.
        $first = (int) ($row['spellid_1'] ?? 0);
        if (!$ids && $first > 0 && $first !== 483 && in_array((int) ($row['spelltrigger_1'] ?? 0), [0, 5], true)) {
            $ids[$first] = $first;
        }
        return array_values($ids);
    }

    private static function loadSpanishItemNames(PDO $world, array $itemIds): array
    {
        if (!$itemIds) return [];
        $result = [];
        foreach (['esES', 'esMX'] as $locale) {
            try {
                foreach (array_chunk($itemIds, 400) as $chunk) {
                    $marks = implode(',', array_fill(0, count($chunk), '?'));
                    $stmt = $world->prepare("SELECT ID,Name FROM item_template_locale WHERE locale = ? AND ID IN ({$marks})");
                    $stmt->execute(array_merge([$locale], $chunk));
                    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                        $id = (int) ($row['ID'] ?? 0);
                        $name = trim((string) ($row['Name'] ?? ''));
                        if ($id > 0 && $name !== '' && !isset($result[$id])) $result[$id] = $name;
                    }
                }
            } catch (Throwable $exception) {
                // Localization tables are optional on some private-core databases.
                break;
            }
        }
        return $result;
    }

    private static function loadSources(PDO $world, array $itemIds): array
    {
        $out = ['vendor' => [], 'loot' => [], 'gameobject' => [], 'quest' => [], 'achievement' => [], 'npc_locations' => [], 'object_locations' => [], 'npc_map_ids' => [], 'object_map_ids' => []];
        if (!$itemIds) return $out;

        foreach (array_chunk($itemIds, 350) as $chunk) {
            $marks = implode(',', array_fill(0, count($chunk), '?'));
            try {
                $sql = "SELECT nv.item AS item_id,ct.entry AS npc_id,ct.name AS npc_name "
                    . "FROM npc_vendor nv JOIN creature_template ct ON ct.entry = nv.entry "
                    . "WHERE nv.item IN ({$marks}) ORDER BY ct.name";
                $stmt = $world->prepare($sql);
                $stmt->execute($chunk);
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) $out['vendor'][(int) $row['item_id']][] = $row;
            } catch (Throwable $exception) {
                // Vendor table may be absent in stripped-down world databases.
            }

            try {
                $sql = "SELECT cl.Item AS item_id,ct.entry AS npc_id,ct.name AS npc_name,cl.Chance AS chance,"
                    . "cl.Reference AS reference_id,cl.GroupId AS group_id "
                    . "FROM creature_loot_template cl JOIN creature_template ct ON ct.entry = cl.Entry "
                    . "WHERE cl.Item IN ({$marks}) ORDER BY ct.name";
                $stmt = $world->prepare($sql);
                $stmt->execute($chunk);
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) $out['loot'][(int) $row['item_id']][] = $row;
            } catch (Throwable $exception) {
                // Keep any vendor/quest results if this core does not expose the standard loot schema.
            }

            // Resolve items stored in shared creature loot pools (Reference > 0).
            // Their final drop probability depends on both the outer row and the
            // reference group, so we deliberately do not report a guessed percentage.
            try {
                $sql = "SELECT rl.Item AS item_id,ct.entry AS npc_id,ct.name AS npc_name,"
                    . "cl.Reference AS reference_id,rl.GroupId AS group_id,rl.Chance AS chance "
                    . "FROM creature_loot_template cl "
                    . "JOIN creature_template ct ON ct.entry = cl.Entry "
                    . "JOIN reference_loot_template rl ON rl.Entry = cl.Reference "
                    . "WHERE cl.Reference > 0 AND rl.Item IN ({$marks}) ORDER BY ct.name";
                $stmt = $world->prepare($sql);
                $stmt->execute($chunk);
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) $out['loot'][(int) $row['item_id']][] = $row;
            } catch (Throwable $exception) {
                // reference_loot_template is optional on trimmed/private world DBs.
            }

            try {
                $sql = "SELECT gl.Item AS item_id,gt.entry AS object_id,gt.name AS object_name,gl.Chance AS chance,"
                    . "gl.Reference AS reference_id,gl.GroupId AS group_id "
                    . "FROM gameobject_loot_template gl JOIN gameobject_template gt ON gt.entry = gl.Entry "
                    . "WHERE gl.Item IN ({$marks}) ORDER BY gt.name";
                $stmt = $world->prepare($sql);
                $stmt->execute($chunk);
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) $out['gameobject'][(int) $row['item_id']][] = $row;
            } catch (Throwable $exception) {
                // Optional: some custom cores omit gameobject loot data.
            }

            // Resolve items inside reference pools attached to gameobjects too.
            try {
                $sql = "SELECT rl.Item AS item_id,gt.entry AS object_id,gt.name AS object_name,"
                    . "gl.Reference AS reference_id,rl.GroupId AS group_id,rl.Chance AS chance "
                    . "FROM gameobject_loot_template gl "
                    . "JOIN gameobject_template gt ON gt.entry = gl.Entry "
                    . "JOIN reference_loot_template rl ON rl.Entry = gl.Reference "
                    . "WHERE gl.Reference > 0 AND rl.Item IN ({$marks}) ORDER BY gt.name";
                $stmt = $world->prepare($sql);
                $stmt->execute($chunk);
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) $out['gameobject'][(int) $row['item_id']][] = $row;
            } catch (Throwable $exception) {
                // Optional on private cores that do not use shared loot references.
            }

            try {
                $choiceColumns = [];
                for ($i = 1; $i <= 6; $i++) $choiceColumns[] = "RewardChoiceItemID{$i}";
                $sql = "SELECT entry AS quest_id,Title AS quest_name,RewardItem1,RewardItem2,RewardItem3,RewardItem4,"
                    . implode(',', $choiceColumns)
                    . " FROM quest_template WHERE RewardItem1 IN ({$marks}) OR RewardItem2 IN ({$marks}) "
                    . "OR RewardItem3 IN ({$marks}) OR RewardItem4 IN ({$marks})";
                foreach ($choiceColumns as $column) $sql .= " OR {$column} IN ({$marks})";
                $stmt = $world->prepare($sql);
                $params = [];
                for ($i = 0; $i < 10; $i++) $params = array_merge($params, $chunk);
                $stmt->execute($params);
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    for ($i = 1; $i <= 4; $i++) {
                        $id = (int) ($row["RewardItem{$i}"] ?? 0);
                        if ($id > 0) $out['quest'][$id][] = $row;
                    }
                    for ($i = 1; $i <= 6; $i++) {
                        $id = (int) ($row["RewardChoiceItemID{$i}"] ?? 0);
                        if ($id > 0) $out['quest'][$id][] = $row;
                    }
                }
            } catch (Throwable $exception) {
                // Quest schemas without choice rewards still have direct reward matching below only.
                try {
                    $sql = "SELECT entry AS quest_id,Title AS quest_name,RewardItem1,RewardItem2,RewardItem3,RewardItem4 "
                        . "FROM quest_template WHERE RewardItem1 IN ({$marks}) OR RewardItem2 IN ({$marks}) "
                        . "OR RewardItem3 IN ({$marks}) OR RewardItem4 IN ({$marks})";
                    $stmt = $world->prepare($sql);
                    $stmt->execute(array_merge($chunk, $chunk, $chunk, $chunk));
                    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                        for ($i = 1; $i <= 4; $i++) {
                            $id = (int) ($row["RewardItem{$i}"] ?? 0);
                            if ($id > 0) $out['quest'][$id][] = $row;
                        }
                    }
                } catch (Throwable $fallbackException) {
                    // Some TrinityCore forks use a different quest reward schema.
                }
            }

            try {
                $stmt = $world->prepare("SELECT ID AS achievement_id,ItemID AS item_id FROM achievement_reward WHERE ItemID IN ({$marks})");
                $stmt->execute($chunk);
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) $out['achievement'][(int) $row['item_id']][] = $row;
            } catch (Throwable $exception) {
                // Some 3.3.5 world DB forks keep achievement rewards only in DBC files.
            }
        }

        // Resolve actual spawn zones for vendors and loot creatures/objects.
        $npcIds = [];
        foreach (['vendor', 'loot'] as $sourceType) {
            foreach ($out[$sourceType] as $records) foreach ($records as $record) {
                $id = (int) ($record['npc_id'] ?? 0);
                if ($id > 0) $npcIds[$id] = $id;
            }
        }
        foreach (array_chunk(array_values($npcIds), 350) as $chunk) {
            $marks = implode(',', array_fill(0, count($chunk), '?'));
            try {
                $stmt = $world->prepare("SELECT id,map,zoneId,areaId,position_x,position_y FROM creature WHERE id IN ({$marks})");
                $stmt->execute($chunk);
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $spawn) {
                    $id = (int) ($spawn['id'] ?? 0);
                    $location = self::formatLocation((int) ($spawn['map'] ?? 0), (int) ($spawn['zoneId'] ?? 0), (int) ($spawn['areaId'] ?? 0), (float) ($spawn['position_x'] ?? 0), (float) ($spawn['position_y'] ?? 0));
                    if ($id > 0 && $location !== '') $out['npc_locations'][$id][$location] = $location;
                    if ($id > 0) $out['npc_map_ids'][$id][(int) ($spawn['map'] ?? 0)] = (int) ($spawn['map'] ?? 0);
                }
            } catch (Throwable $exception) {
                // Spawn table or calculated zone columns may be missing on custom cores.
            }
        }

        $objectIds = [];
        foreach ($out['gameobject'] as $records) foreach ($records as $record) {
            $id = (int) ($record['object_id'] ?? 0);
            if ($id > 0) $objectIds[$id] = $id;
        }
        foreach (array_chunk(array_values($objectIds), 350) as $chunk) {
            $marks = implode(',', array_fill(0, count($chunk), '?'));
            try {
                $stmt = $world->prepare("SELECT id,map,zoneId,areaId,position_x,position_y FROM gameobject WHERE id IN ({$marks})");
                $stmt->execute($chunk);
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $spawn) {
                    $id = (int) ($spawn['id'] ?? 0);
                    $location = self::formatLocation((int) ($spawn['map'] ?? 0), (int) ($spawn['zoneId'] ?? 0), (int) ($spawn['areaId'] ?? 0));
                    if ($id > 0 && $location !== '') $out['object_locations'][$id][$location] = $location;
                    if ($id > 0) $out['object_map_ids'][$id][(int) ($spawn['map'] ?? 0)] = (int) ($spawn['map'] ?? 0);
                }
            } catch (Throwable $exception) {
                // Optional on stripped world databases.
            }
        }

        return $out;
    }

    private static function formatLocation(int $map, int $zoneId, int $areaId, float $x = 0.0, float $y = 0.0): string
    {
        $mapName = self::MAP_NAMES[$map] ?? ('Mapa #' . $map);
        $parts = [];
        if ($zoneId > 0) $parts[] = 'Zona #' . $zoneId;
        if ($areaId > 0 && $areaId !== $zoneId) $parts[] = 'Área #' . $areaId;
        $parts[] = $mapName;
        if ($x != 0.0 || $y != 0.0) $parts[] = 'X ' . number_format($x, 1, '.', '') . ' / Y ' . number_format($y, 1, '.', '');
        return implode(' · ', array_unique($parts));
    }

    private static function applyFacts(array $entry, array $items, array $localNames, array $sources): array
    {
        $itemIds = [];
        foreach ($items as $item) {
            $id = (int) ($item['entry'] ?? 0);
            if ($id > 0) $itemIds[$id] = $id;
        }
        if (!$itemIds) return $entry;

        $entry['item_entries'] = array_values(array_unique(array_merge((array) ($entry['item_entries'] ?? []), array_values($itemIds))));
        $first = $items[0];
        $requiredLevel = (int) ($first['RequiredLevel'] ?? 0);
        if (empty($entry['required_level']) && $requiredLevel > 0) $entry['required_level'] = $requiredLevel;

        $requiredSkill = (int) ($first['RequiredSkill'] ?? 0);
        $requiredRank = (int) ($first['RequiredSkillRank'] ?? 0);
        if ($requiredSkill === 762 && $requiredRank > 0 && empty($entry['riding_skill'])) {
            $entry['riding_skill'] = $requiredRank;
        }
        if ($requiredSkill > 0 && $requiredSkill !== 762 && empty($entry['profession'])) {
            $profession = self::PROFESSION_NAMES[$requiredSkill] ?? ('Profesión #' . $requiredSkill);
            $entry['profession'] = $profession . ($requiredRank > 0 ? ' (' . $requiredRank . ')' : '');
        }

        $repFaction = (int) ($first['RequiredReputationFaction'] ?? 0);
        $repRank = (int) ($first['RequiredReputationRank'] ?? 0);
        if ($repFaction > 0 && empty($entry['reputation'])) {
            $ranks = ['Odiado','Hostil','Inamistoso','Neutral','Amistoso','Honorable','Reverenciado','Exaltado'];
            $repName = self::REPUTATION_NAMES[$repFaction] ?? ('Facción #' . $repFaction);
            $entry['reputation'] = $repName . ' · ' . ($ranks[$repRank] ?? 'Rango #' . $repRank);
        }

        if (empty($entry['class'])) {
            $mask = (int) ($first['AllowableClass'] ?? -1);
            if ($mask === -1 || $mask === 0) {
                $entry['class'] = '';
            } else {
                $allowed = [];
                foreach (self::CLASS_NAMES as $bit => $label) if (($mask & $bit) === $bit) $allowed[] = $label;
                $entry['class'] = implode(', ', $allowed);
            }
        }

        if (empty($entry['faction'])) {
            // TrinityCore 3.3.5 FlagsExtra bit 1 = Horde and bit 2 = Alliance.
            $flags = (int) ($first['FlagsExtra'] ?? 0);
            if (($flags & 1) === 1 && ($flags & 2) !== 2) $entry['faction'] = 'horde';
            elseif (($flags & 2) === 2 && ($flags & 1) !== 1) $entry['faction'] = 'alliance';
            elseif (($flags & 3) === 3) $entry['faction'] = 'both';
        }

        if (empty($entry['required_level']) && !empty($entry['riding_skill'])) {
            $rank = (int) $entry['riding_skill'];
            if ($rank >= 300) $entry['required_level'] = 70;
            elseif ($rank >= 225) $entry['required_level'] = 60;
            elseif ($rank >= 150) $entry['required_level'] = 40;
            elseif ($rank >= 75) $entry['required_level'] = 20;
        }

        if (empty($entry['custom']) && empty($entry['speed_percent']) && isset($entry['type']) && !empty($entry['riding_skill'])) {
            $rank = (int) $entry['riding_skill'];
            if ($entry['type'] === 'flying') {
                if ($rank >= 300) $entry['speed_percent'] = 280;
                elseif ($rank >= 225) $entry['speed_percent'] = 150;
            } elseif ($rank >= 150) {
                $entry['speed_percent'] = 100;
            } elseif ($rank >= 75) {
                $entry['speed_percent'] = 60;
            }
        }

        $vendorNames = [];
        $lootNames = [];
        $gameObjectNames = [];
        $questNames = [];
        $achievementIds = [];
        $chanceValues = [];
        $locations = [];
        $sourceMapIds = [];
        foreach (array_values($itemIds) as $itemId) {
            foreach ($sources['vendor'][$itemId] ?? [] as $source) {
                $vendorNames[(string) $source['npc_name']] = (string) $source['npc_name'];
                $npcId = (int) $source['npc_id'];
                $locations = array_merge($locations, array_values($sources['npc_locations'][$npcId] ?? []));
                $sourceMapIds = array_merge($sourceMapIds, array_values($sources['npc_map_ids'][$npcId] ?? []));
            }
            foreach ($sources['loot'][$itemId] ?? [] as $source) {
                $lootNames[(string) $source['npc_name']] = (string) $source['npc_name'];
                if ((int) ($source['reference_id'] ?? 0) === 0 && (int) ($source['group_id'] ?? 0) === 0) {
                    $chance = (float) ($source['chance'] ?? 0);
                    if ($chance > 0) $chanceValues[number_format($chance, 2, '.', '')] = number_format($chance, 2, '.', '') . '%';
                }
                $npcId = (int) $source['npc_id'];
                $locations = array_merge($locations, array_values($sources['npc_locations'][$npcId] ?? []));
                $sourceMapIds = array_merge($sourceMapIds, array_values($sources['npc_map_ids'][$npcId] ?? []));
            }
            foreach ($sources['gameobject'][$itemId] ?? [] as $source) {
                $gameObjectNames[(string) $source['object_name']] = (string) $source['object_name'];
                $objectId = (int) $source['object_id'];
                $locations = array_merge($locations, array_values($sources['object_locations'][$objectId] ?? []));
                $sourceMapIds = array_merge($sourceMapIds, array_values($sources['object_map_ids'][$objectId] ?? []));
                if ((int) ($source['reference_id'] ?? 0) === 0 && (int) ($source['group_id'] ?? 0) === 0) {
                    $chance = (float) ($source['chance'] ?? 0);
                    if ($chance > 0) $chanceValues[number_format($chance, 2, '.', '')] = number_format($chance, 2, '.', '') . '%';
                }
            }
            foreach ($sources['quest'][$itemId] ?? [] as $source) {
                $questName = trim((string) ($source['quest_name'] ?? ''));
                if ($questName !== '') $questNames[$questName] = $questName;
            }
            foreach ($sources['achievement'][$itemId] ?? [] as $source) {
                $achievementId = (int) ($source['achievement_id'] ?? 0);
                if ($achievementId > 0) $achievementIds[$achievementId] = 'Logro #' . $achievementId;
            }
        }

        if (empty($entry['source_type'])) {
            if ($vendorNames) $entry['source_type'] = 'vendor';
            elseif (array_intersect(self::RAID_MAPS, array_map('intval', $sourceMapIds))) $entry['source_type'] = 'raid';
            elseif (array_intersect(self::DUNGEON_MAPS, array_map('intval', $sourceMapIds))) $entry['source_type'] = 'dungeon';
            elseif ($lootNames) $entry['source_type'] = 'rare';
            elseif ($gameObjectNames) $entry['source_type'] = 'container';
            elseif ($questNames) $entry['source_type'] = 'quest';
            elseif ($achievementIds) $entry['source_type'] = 'achievement';
            elseif ($requiredSkill > 0 && $requiredSkill !== 762) $entry['source_type'] = 'crafted';
        }
        if (empty($entry['source_name'])) {
            $names = $vendorNames ?: ($lootNames ?: ($gameObjectNames ?: ($questNames ?: $achievementIds)));
            $entry['source_name'] = implode(', ', array_slice(array_values($names), 0, 5));
        }
        if (empty($entry['drop_chance']) && $chanceValues) {
            $entry['drop_chance'] = implode(' / ', array_values($chanceValues));
        }
        if (empty($entry['source_detail']) && $questNames) {
            $entry['source_detail'] = 'Recompensa de misión: ' . implode(', ', array_slice(array_values($questNames), 0, 4));
        } elseif (empty($entry['source_detail']) && $achievementIds) {
            $entry['source_detail'] = 'Recompensa asociada al logro: ' . implode(', ', array_values($achievementIds));
        }

        if (empty($entry['location']) && $locations) {
            $entry['location'] = implode('; ', array_slice(array_unique($locations), 0, 3));
        } elseif (empty($entry['location']) && ($lootNames || $gameObjectNames) && !$questNames) {
            $entry['location'] = 'Consulta la ubicación del NPC o jefe indicado.';
        }

        return $entry;
    }

    private static function normaliseName(string $name): string
    {
        $name = function_exists('mb_strtolower') ? mb_strtolower($name, 'UTF-8') : strtolower($name);
        if (function_exists('iconv')) $name = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name) ?: $name;
        return preg_replace('/[^a-z0-9]+/i', '', $name) ?: $name;
    }

    private static function petCategory(string $name): string
    {
        $normal = self::normaliseName($name);
        if (strpos($normal, 'dragon') !== false || strpos($normal, 'whelpling') !== false || strpos($normal, 'drake') !== false) return 'dragon';
        if (strpos($normal, 'mechanical') !== false || strpos($normal, 'robot') !== false || strpos($normal, 'squirrel') !== false) return 'mechanical';
        return 'companion';
    }
}
