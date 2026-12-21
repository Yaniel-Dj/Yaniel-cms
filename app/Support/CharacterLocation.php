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

        $areaNames = [];
        $mapNames = [];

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
            error_log('[online-players:location] ' . $exception->getMessage());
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
}
