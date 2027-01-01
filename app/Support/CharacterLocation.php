<?php
declare(strict_types=1);

namespace Yaniel\Support;

use PDO;
use Throwable;
use Yaniel\Core\Database;

/**
 * Adds readable area and map names to online characters.
 *
 * AzerothCore and TrinityCore LK store the numeric zone/map on characters.
 * Their world databases can expose localized names through the imported DBC tables.
 */
final class CharacterLocation
{
    /** WotLK continent names used when map_dbc has not been imported. */
    private const NAME_CACHE_TTL_SECONDS = 43200;

    private const MAP_FALLBACKS = [
        0 => 'Reinos del Este',
        1 => 'Kalimdor',
        530 => 'Terrallende',
        571 => 'Rasganorte',
    ];

    public static function enrich(array $characters): array
    {
        if ($characters === []) {
            return [];
        }

        $zoneIds = array_values(array_unique(array_filter(
            array_map(
                static fn(array $character): int => (int) ($character['zone_id'] ?? 0),
                $characters
            ),
            static fn(int $id): bool => $id > 0
        )));
        $mapIds = array_values(array_unique(array_map(
            static fn(array $character): int => (int) ($character['map_id'] ?? 0),
            $characters
        )));

        $cachePath = self::namesCachePath($zoneIds, $mapIds);
        $cachedNames = self::readNamesCache($cachePath);
        $areaNames = is_array($cachedNames['areas'] ?? null) ? $cachedNames['areas'] : [];
        $mapNames = is_array($cachedNames['maps'] ?? null) ? $cachedNames['maps'] : [];

        if ($cachedNames === null) {
            $cacheable = true;
            try {
                $world = Database::connection('world');
                $areaNames = self::readLocalizedNames(
                    $world,
                    'areatable_dbc',
                    ['AreaName_Lang_esES', 'AreaName_Lang_esMX', 'AreaName_lang', 'AreaName_Lang_enUS', 'AreaName'],
                    $zoneIds
                );
                $mapNames = self::readLocalizedNames(
                    $world,
                    'map_dbc',
                    ['MapName_Lang_esES', 'MapName_Lang_esMX', 'MapName_lang', 'MapName_Lang_enUS', 'MapName'],
                    $mapIds
                );
            } catch (Throwable $exception) {
                // Location names are supplementary: a missing world/DBC table must not hide online players.
                // Do not cache a connection failure, so the next refresh can recover immediately.
                $cacheable = !Database::isConnectionFailure($exception);
                error_log('[online-players:location] ' . $exception->getMessage());
            }

            // Use the local WotLK AreaTable.dbc as a fallback when the world database
            // has no imported areatable_dbc row for one of these zone IDs.
            foreach (self::readLocalAreaTableNames($zoneIds) as $id => $name) {
                if (trim((string) ($areaNames[$id] ?? '')) === '') {
                    $areaNames[$id] = $name;
                }
            }

            if ($cacheable) {
                self::writeNamesCache($cachePath, $areaNames, $mapNames);
            }
        }

        foreach ($characters as &$character) {
            $zoneId = (int) ($character['zone_id'] ?? 0);
            $mapId = (int) ($character['map_id'] ?? 0);
            $areaName = trim((string) ($areaNames[$zoneId] ?? ''));
            $mapName = trim((string) ($mapNames[$mapId] ?? self::MAP_FALLBACKS[$mapId] ?? ''));

            if ($areaName !== '') {
                $character['location_name'] = $areaName;
            } elseif ($zoneId > 0) {
                $character['location_name'] = 'Zona #' . $zoneId;
            } elseif ($mapName !== '') {
                $character['location_name'] = $mapName;
            } else {
                $character['location_name'] = 'Ubicación no disponible';
            }

            $character['location_map_name'] = $mapName !== ''
                && strcasecmp($character['location_name'], $mapName) !== 0
                ? $mapName
                : '';
        }
        unset($character);

        return $characters;
    }


    /**
     * Cache DBC names for the current set of visible player zones for twelve hours.
     * This avoids repeating information_schema/SHOW COLUMNS and DBC parsing on every poll.
     */
    private static function namesCachePath(array $zoneIds, array $mapIds): ?string
    {
        sort($zoneIds, SORT_NUMERIC);
        sort($mapIds, SORT_NUMERIC);
        $root = defined('YANIEL_ROOT') ? YANIEL_ROOT : dirname(__DIR__, 2);
        $dbcPath = $root . '/assets/data/world-map/dbc/AreaTable.dbc';
        $dbcVersion = is_file($dbcPath) ? (string) filesize($dbcPath) . ':' . (string) filemtime($dbcPath) : 'missing';
        $fingerprint = hash('sha256', (string) json_encode([
            'zones' => $zoneIds,
            'maps' => $mapIds,
            'dbc' => $dbcVersion,
        ]));
        $directory = $root . '/storage/cache';
        if (!is_dir($directory) && !@mkdir($directory, 0775, true) && !is_dir($directory)) {
            return null;
        }
        if (!is_writable($directory)) {
            return null;
        }
        return $directory . '/online-location-names-' . $fingerprint . '.json';
    }

    private static function readNamesCache(?string $path): ?array
    {
        if ($path === null || !is_file($path) || !is_readable($path)) {
            return null;
        }
        $payload = json_decode((string) @file_get_contents($path), true);
        if (!is_array($payload)
            || (int) ($payload['version'] ?? 0) !== 1
            || !is_array($payload['areas'] ?? null)
            || !is_array($payload['maps'] ?? null)
        ) {
            return null;
        }
        $createdAt = (int) ($payload['created_at'] ?? 0);
        $age = time() - $createdAt;
        if ($createdAt <= 0 || $age < 0 || $age > self::NAME_CACHE_TTL_SECONDS) {
            return null;
        }
        return ['areas' => $payload['areas'], 'maps' => $payload['maps']];
    }

    private static function writeNamesCache(?string $path, array $areas, array $maps): void
    {
        if ($path === null) {
            return;
        }
        $json = json_encode([
            'version' => 1,
            'created_at' => time(),
            'areas' => $areas,
            'maps' => $maps,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($json)) {
            return;
        }
        $temporaryPath = $path . '.' . bin2hex(random_bytes(5)) . '.tmp';
        if (@file_put_contents($temporaryPath, $json, LOCK_EX) === false) {
            return;
        }
        @chmod($temporaryPath, 0660);
        if (!@rename($temporaryPath, $path)) {
            @unlink($temporaryPath);
        }
    }

    /**
     * Read one of the known WotLK DBC name columns without assuming a specific core import.
     *
     * @param list<int> $ids
     * @param list<string> $nameColumns
     * @return array<int, string>
     */
    private static function readLocalizedNames(PDO $world, string $table, array $nameColumns, array $ids): array
    {
        if ($ids === [] || !in_array($table, ['areatable_dbc', 'map_dbc'], true)) {
            return [];
        }

        $tableCheck = $world->prepare(
            'SELECT 1
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?
             LIMIT 1'
        );
        $tableCheck->execute([$table]);
        if (!$tableCheck->fetchColumn()) {
            return [];
        }

        $columns = $world->query("SHOW COLUMNS FROM {$table}")->fetchAll(PDO::FETCH_COLUMN, 0);
        $availableColumns = [];
        foreach ($columns as $column) {
            $column = (string) $column;
            $availableColumns[strtolower($column)] = $column;
        }

        $idColumn = $availableColumns['id'] ?? null;
        $nameExpressions = [];
        foreach ($nameColumns as $candidate) {
            $column = $availableColumns[strtolower($candidate)] ?? null;
            if ($column !== null && preg_match('/^[A-Za-z0-9_]+$/', $column)) {
                $nameExpressions[] = "NULLIF(TRIM({$column}), '')";
            }
        }

        if ($idColumn === null || $nameExpressions === []) {
            return [];
        }

        // Column names originate from database metadata but are still validated as SQL identifiers.
        if (!preg_match('/^[A-Za-z0-9_]+$/', $idColumn)) {
            return [];
        }

        $nameExpression = count($nameExpressions) === 1
            ? $nameExpressions[0]
            : 'COALESCE(' . implode(', ', $nameExpressions) . ')';
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = "SELECT {$idColumn} AS entry_id, {$nameExpression} AS entry_name
                FROM {$table}
                WHERE {$idColumn} IN ({$placeholders})";
        $stmt = $world->prepare($sql);
        $stmt->execute($ids);

        $names = [];
        foreach ($stmt->fetchAll() as $row) {
            $id = (int) ($row['entry_id'] ?? 0);
            $name = trim((string) ($row['entry_name'] ?? ''));
            if ($id >= 0 && $name !== '') {
                $names[$id] = $name;
            }
        }

        return $names;
    }

    /**
     * Read area names from the local WotLK 3.3.5a AreaTable.dbc.
     * Spanish locales are preferred; the base DBC name is the fallback.
     *
     * @param list<int> $ids
     * @return array<int, string>
     */
    private static function readLocalAreaTableNames(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $ids),
            static fn(int $id): bool => $id > 0
        )));
        if ($ids === []) {
            return [];
        }

        static $areaNames = null;
        if ($areaNames === null) {
            $areaNames = [];
            $root = defined('YANIEL_ROOT') ? YANIEL_ROOT : dirname(__DIR__, 2);
            $path = $root . '/assets/data/world-map/dbc/AreaTable.dbc';
            if (!is_file($path) || !is_readable($path)) {
                return [];
            }

            $bytes = file_get_contents($path);
            if (!is_string($bytes) || strlen($bytes) < 20 || substr($bytes, 0, 4) !== 'WDBC') {
                error_log('[online-players:location] Local AreaTable.dbc is missing or invalid.');
                return [];
            }

            $header = unpack('Vrecords/Vfields/VrecordSize/VstringSize', substr($bytes, 4, 16));
            if (!is_array($header)
                || (int) $header['records'] < 1
                || (int) $header['records'] > 10000
                || (int) $header['fields'] !== 36
                || (int) $header['recordSize'] !== 144
            ) {
                error_log('[online-players:location] Local AreaTable.dbc has an unexpected WotLK schema.');
                return [];
            }

            $recordCount = (int) $header['records'];
            $recordSize = (int) $header['recordSize'];
            $stringSize = (int) $header['stringSize'];
            $stringStart = 20 + ($recordCount * $recordSize);
            if ($stringSize < 1 || $stringStart + $stringSize > strlen($bytes)) {
                error_log('[online-players:location] Local AreaTable.dbc is truncated.');
                return [];
            }

            // AreaTable fields 17 and 18 contain esES and esMX in the 3.3.5a DBC.
            // Field 11 is the base name and is used when no Spanish string exists.
            $nameFields = [17, 18, 11, 12, 13, 14, 15, 16, 19, 20, 21, 22, 23, 24, 25, 26];
            for ($index = 0; $index < $recordCount; $index++) {
                $record = substr($bytes, 20 + ($index * $recordSize), $recordSize);
                $idValue = unpack('Vvalue', substr($record, 0, 4));
                $id = (int) ($idValue['value'] ?? 0);
                if ($id <= 0) {
                    continue;
                }

                foreach ($nameFields as $field) {
                    $offsetValue = unpack('Vvalue', substr($record, $field * 4, 4));
                    $offset = (int) ($offsetValue['value'] ?? 0);
                    if ($offset < 0 || $offset >= $stringSize) {
                        continue;
                    }

                    $start = $stringStart + $offset;
                    $end = strpos($bytes, "\0", $start);
                    if ($end === false) {
                        $end = $stringStart + $stringSize;
                    }
                    $name = trim(substr($bytes, $start, $end - $start));
                    if ($name !== '' && preg_match('//u', $name) === 1) {
                        $areaNames[$id] = $name;
                        break;
                    }
                }
            }
        }

        $requested = array_fill_keys($ids, true);
        return array_intersect_key($areaNames, $requested);
    }
}
