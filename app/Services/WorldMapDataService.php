<?php
declare(strict_types=1);

namespace Yaniel\Services;

use PDO;
use Throwable;
use Yaniel\Core\Database;

final class WorldMapDataService
{
    public function load(): array
    {
        $mapAreas = $this->readLocalMapAreas();
        $empty = ['services' => [], 'mapPlaces' => [], 'mapAreas' => $mapAreas];
        try {
            $world = Database::connection('world');
        } catch (Throwable $error) {
            error_log('[world-map:data] ' . $error->getMessage());
            return $empty;
        }

        try {
            $services = $this->readServices($world);
        } catch (Throwable $error) {
            error_log('[world-map:services] ' . $error->getMessage());
        }
        try {
            $mapPlaces = $this->readAreaPointsOfInterest($world);
        } catch (Throwable $error) {
            error_log('[world-map:areapoi] ' . $error->getMessage());
        }

        return [
            'services' => $services,
            'mapPlaces' => $mapPlaces,
            'mapAreas' => $mapAreas,
        ];
    }

    /**
     * Offline coordinate reference copied from the WotLK 3.3.5a WorldMapArea.dbc.
     * It remains available even when the optional DBC tables are not imported in world.
     */
    private function readLocalMapAreas(): array
    {
        $path = dirname(__DIR__, 2) . '/assets/data/world-map-areas.json';
        if (!is_file($path) || !is_readable($path)) return [];
        $json = file_get_contents($path);
        if (!is_string($json) || $json === '') return [];
        try {
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $error) {
            error_log('[world-map:areas] ' . $error->getMessage());
            return [];
        }
        $entries = $data['entries'] ?? [];
        if (!is_array($entries)) return [];
        return array_values(array_filter($entries, static fn($row): bool =>
            is_array($row)
            && isset($row['map_id'], $row['area_id'], $row['loc_left'], $row['loc_right'], $row['loc_top'], $row['loc_bottom'])
        ));
    }

    private function columns(PDO $db, string $table): array
    {
        $allowed = ['creature', 'creature_template', 'areapoi_dbc'];
        if (!in_array($table, $allowed, true)) return [];
        $check = $db->prepare('SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1');
        $check->execute([$table]);
        if (!$check->fetchColumn()) return [];
        $result = [];
        foreach ($db->query('SHOW COLUMNS FROM ' . $this->q($table))->fetchAll(PDO::FETCH_COLUMN, 0) as $column) {
            $result[strtolower((string)$column)] = (string)$column;
        }
        return $result;
    }

    private function pick(array $columns, array $candidates): ?string
    {
        foreach ($candidates as $candidate) {
            if (isset($columns[strtolower($candidate)])) return $columns[strtolower($candidate)];
        }
        return null;
    }

    private function q(string $identifier): string
    {
        if (!preg_match('/^[A-Za-z0-9_]+$/', $identifier)) {
            throw new \RuntimeException('Identificador SQL no permitido.');
        }
        return chr(96) . $identifier . chr(96);
    }

    /**
     * Reads capital-area and settlement POIs from AreaPOI.dbc.
     * These records carry their own WotLK map ID, world coordinates and localized name.
     *
     * @return list<array{id:int,map_id:int,x:float,y:float,z:float,area_id:int,icon:int,importance:int,faction_id:int,name:string}>
     */
    private function readAreaPointsOfInterest(PDO $db): array
    {
        $c = $this->columns($db, 'areapoi_dbc');
        $id = $this->pick($c, ['ID']);
        // AzerothCore WotLK AreaPOIEntry: id, icon[11], x, y, z, mapId, zoneId...
        $map = $this->pick($c, ['mapId', 'map_id', 'mapid', 'ContinentID']);
        $x = $this->pick($c, ['x', 'Pos_X']);
        $y = $this->pick($c, ['y', 'Pos_Y']);
        $z = $this->pick($c, ['z', 'Pos_Z']);
        $area = $this->pick($c, ['zoneId', 'zone_id', 'ZoneID', 'AreaID', 'area_id']);
        $icon = $this->pick($c, ['Icon_0', 'Icon0', 'icon']);
        $importance = $this->pick($c, ['Importance', 'importance']);
        $faction = $this->pick($c, ['FactionID', 'faction_id']);
        if (!$id || !$map || !$x || !$y) return [];

        $names = [];
        foreach (['Name_Lang_esES', 'Name_Lang_esMX', 'Name_0', 'Name_Lang_enUS', 'Name_1', 'Name_lang', 'Name'] as $candidate) {
            $column = $this->pick($c, [$candidate]);
            if ($column !== null && !in_array($column, $names, true)) $names[] = $column;
        }
        // AreaPOI.dbc has no localized name fields in the WotLK core struct.
        // Use a localized name when a DBC-to-SQL import exposes one; otherwise
        // keep the actual POI record visible with a deterministic local label.
        $nameExpression = $names
            ? 'COALESCE(' . implode(', ', array_map(
                fn(string $column): string => "NULLIF(TRIM(" . $this->q($column) . "), '')",
                $names
            )) . ", CONCAT('Punto de interés #', " . $this->q($id) . '))'
            : "CONCAT('Punto de interés #', " . $this->q($id) . ')';

        $sql = 'SELECT ' . $this->q($id) . ' AS id, '
            . $this->q($map) . ' AS map_id, '
            . $this->q($x) . ' AS x, '
            . $this->q($y) . ' AS y, '
            . ($z ? $this->q($z) : '0') . ' AS z, '
            . ($area ? $this->q($area) : '0') . ' AS area_id, '
            . ($icon ? $this->q($icon) : '0') . ' AS icon_id, '
            . ($importance ? $this->q($importance) : '0') . ' AS importance, '
            . ($faction ? $this->q($faction) : '0') . ' AS faction_id, '
            . $nameExpression . ' AS name '
            . 'FROM areapoi_dbc WHERE ' . $this->q($map) . ' IN (0,1,530,571) '
            . 'ORDER BY ' . $this->q($map) . ', ' . $this->q($id) . ' LIMIT 1000';

        $places = [];
        foreach ($db->query($sql)->fetchAll() as $row) {
            $name = trim((string)($row['name'] ?? ''));
            if ($name === '') continue;
            $places[] = [
                'id' => (int)$row['id'],
                'map_id' => (int)$row['map_id'],
                'x' => (float)$row['x'],
                'y' => (float)$row['y'],
                'z' => (float)$row['z'],
                'area_id' => (int)$row['area_id'],
                'icon' => (int)$row['icon_id'],
                'importance' => (int)$row['importance'],
                'faction_id' => (int)$row['faction_id'],
                'name' => $name,
            ];
        }
        return $places;
    }

    private function readServices(PDO $db): array
    {
        $c = $this->columns($db, 'creature');
        $t = $this->columns($db, 'creature_template');
        $guid = $this->pick($c, ['guid']);
        $entry = $this->pick($c, ['id']);
        $map = $this->pick($c, ['map']);
        $x = $this->pick($c, ['position_x']);
        $y = $this->pick($c, ['position_y']);
        $spawnFlags = $this->pick($c, ['npcflag']);
        $templateEntry = $this->pick($t, ['entry']);
        $name = $this->pick($t, ['name']);
        $subname = $this->pick($t, ['subname']);
        $templateFlags = $this->pick($t, ['npcflag']);
        $faction = $this->pick($t, ['faction']);
        $zone = $this->pick($c, ['zoneId', 'zone_id']);
        if (!$guid || !$entry || !$map || !$x || !$y || !$templateEntry || !$name || !$templateFlags) return [];

        $flags = $spawnFlags
            ? 'COALESCE(NULLIF(c.' . $this->q($spawnFlags) . ',0), ct.' . $this->q($templateFlags) . ')'
            : 'ct.' . $this->q($templateFlags);
        $sub = $subname ? 'ct.' . $this->q($subname) : "''";
        $fac = $faction ? 'ct.' . $this->q($faction) : '0';
        $zoneExpr = $zone ? 'c.' . $this->q($zone) : '0';
        $mask = 16 | 32 | 64 | 65536 | 1048576;
        $serviceFilter = '((' . $flags . ") & $mask) <> 0";
        if ($subname) {
            $subnameSql = 'LOWER(COALESCE(ct.' . $this->q($subname) . ",''))";
            $serviceFilter .= " OR {$subnameSql} LIKE '%weapon master%' OR {$subnameSql} LIKE '%maestro de armas%'";
        }
        $sql = 'SELECT c.' . $this->q($guid) . ' AS guid, c.' . $this->q($entry) . ' AS entry, '
            . 'c.' . $this->q($map) . ' AS map_id, ' . $zoneExpr . ' AS zone_id, '
            . 'c.' . $this->q($x) . ' AS x, c.' . $this->q($y) . ' AS y, '
            . 'ct.' . $this->q($name) . ' AS name, ' . $sub . ' AS subname, '
            . $fac . ' AS faction_id, ' . $flags . ' AS npcflag '
            . 'FROM creature c INNER JOIN creature_template ct ON ct.' . $this->q($templateEntry) . ' = c.' . $this->q($entry)
            . ' WHERE c.' . $this->q($map) . ' IN (0,1,530,571,609) AND (' . $serviceFilter . ')'
            . ' ORDER BY c.' . $this->q($map) . ', ct.' . $this->q($name) . ' LIMIT 1200';

        $services = [];
        foreach ($db->query($sql)->fetchAll() as $row) {
            $bits = (int)$row['npcflag'];
            $subnameText = trim((string)$row['subname']);
            $lower = mb_strtolower($subnameText);
            if (str_contains($lower, 'weapon master') || str_contains($lower, 'maestro de armas')) {
                $type = 'weapon-master';
            } elseif (($bits & 32) !== 0) {
                $type = 'class-trainer';
            } elseif (($bits & 64) !== 0) {
                $type = 'profession-trainer';
            } elseif (($bits & 16) !== 0) {
                $type = 'trainer';
            } elseif (($bits & 1048576) !== 0) {
                $type = 'battlemaster';
            } elseif (($bits & 65536) !== 0) {
                $type = 'innkeeper';
            } else {
                continue;
            }
            $services[] = [
                'id' => (int)$row['guid'], 'entry' => (int)$row['entry'],
                'map_id' => (int)$row['map_id'], 'zone_id' => (int)$row['zone_id'],
                'x' => (float)$row['x'], 'y' => (float)$row['y'],
                'name' => trim((string)$row['name']), 'detail' => $subnameText,
                'faction_id' => (int)$row['faction_id'], 'type' => $type,
            ];
        }
        return $services;
    }
}
