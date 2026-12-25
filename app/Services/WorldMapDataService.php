<?php
declare(strict_types=1);

namespace Yaniel\Services;

use PDO;
use Throwable;
use Yaniel\Core\Database;
use Yaniel\Core\Env;

final class WorldMapDataService
{
    public function load(): array
    {
        $mapAreas = $this->readLocalMapAreas();
        $empty = ['flightNodes' => [], 'flightRoutes' => [], 'services' => [], 'mapPlaces' => [], 'mapAreas' => $mapAreas];
        try {
            $world = Database::connection('world');
        } catch (Throwable $error) {
            error_log('[world-map:data] ' . $error->getMessage());
            return $empty;
        }

        // Optional DBC tables are isolated: one missing import must not disable other layers.
        $nodes = [];
        $routes = [];
        $services = [];
        $mapPlaces = [];
        try {
            $nodes = $this->readTaxiNodes($world);
        } catch (Throwable $error) {
            error_log('[world-map:taxinodes] ' . $error->getMessage());
        }
        // AzerothCore/TrinityCore normally reads these records from DataDir/dbc.
        // The web CMS can read the same local files when the optional SQL mirrors
        // are empty, without changing the game server or requiring Internet access.
        if (!$nodes) {
            $nodes = $this->readTaxiNodesFromLocalDbc();
        }
        try {
            $routes = $this->readTaxiRoutes($world, $nodes);
        } catch (Throwable $error) {
            error_log('[world-map:taxipaths] ' . $error->getMessage());
        }
        if (!$routes) {
            $routes = $this->readTaxiRoutesFromLocalDbc($nodes);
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
            'flightNodes' => $nodes,
            'flightRoutes' => $routes,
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
        $allowed = ['taxinodes_dbc', 'taxipath_dbc', 'taxipathnode_dbc', 'creature', 'creature_template', 'areapoi_dbc'];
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

    private function readTaxiNodes(PDO $db): array
    {
        $c = $this->columns($db, 'taxinodes_dbc');
        $id = $this->pick($c, ['ID']);
        // AzerothCore 3.3.5a TaxiNodes.dbc schema: ID, map_id, x, y, z,
        // name[16], MountCreatureID[0] (Horde), MountCreatureID[1] (Alliance).
        $map = $this->pick($c, ['map_id', 'ContinentID', 'mapid', 'MapID']);
        $x = $this->pick($c, ['x', 'Pos_X', 'PosX', 'LocX']);
        $y = $this->pick($c, ['y', 'Pos_Y', 'PosY', 'LocY']);
        $z = $this->pick($c, ['z', 'Pos_Z', 'PosZ', 'LocZ']);
        // Position/name data is sufficient to draw every flight master. Faction
        // mount columns are optional in community DBC-to-SQL exports; missing
        // columns make the marker neutral instead of suppressing all flight icons.
        $hordeMount = $this->pick($c, ['MountCreatureID_0', 'MountCreatureID0']);
        $allianceMount = $this->pick($c, ['MountCreatureID_1', 'MountCreatureID1']);
        if (!$id || !$map || !$x || !$y) return [];

        $names = [];
        foreach (['name_0', 'Name_Lang_enUS', 'name_1', 'Name_Lang_esES', 'Name_Lang_esMX', 'Name_lang', 'Name'] as $candidate) {
            $column = $this->pick($c, [$candidate]);
            if ($column && !in_array($column, $names, true)) $names[] = $column;
        }
        $nameExpr = $names
            ? 'COALESCE(' . implode(', ', array_map(fn($col) => "NULLIF(TRIM(" . $this->q($col) . "), '')", $names)) . ", CONCAT('Punto de vuelo #', " . $this->q($id) . '))'
            : "CONCAT('Punto de vuelo #', " . $this->q($id) . ')';

        $sql = 'SELECT ' . $this->q($id) . ' AS id, ' . $this->q($map) . ' AS map_id, '
            . $this->q($x) . ' AS x, ' . $this->q($y) . ' AS y, '
            . ($z ? $this->q($z) : '0') . ' AS z, ' . $nameExpr . ' AS name, '
            . ($hordeMount ? $this->q($hordeMount) : '0') . ' AS horde_mount, '
            . ($allianceMount ? $this->q($allianceMount) : '0') . ' AS alliance_mount '
            . 'FROM taxinodes_dbc WHERE ' . $this->q($map) . ' IN (0,1,530,571,609) '
            . 'ORDER BY ' . $this->q($id) . ' LIMIT 500';

        $nodes = [];
        foreach ($db->query($sql)->fetchAll() as $row) {
            $nodes[] = [
                'id' => (int)$row['id'], 'map_id' => (int)$row['map_id'],
                'x' => (float)$row['x'], 'y' => (float)$row['y'], 'z' => (float)$row['z'],
                'name' => trim((string)$row['name']),
                'alliance' => (int)$row['alliance_mount'] > 0,
                'horde' => (int)$row['horde_mount'] > 0,
            ];
        }
        return $nodes;
    }

    private function readTaxiRoutes(PDO $db, array $nodes): array
    {
        if (!$nodes) return [];
        $pc = $this->columns($db, 'taxipath_dbc');
        $nc = $this->columns($db, 'taxipathnode_dbc');
        $id = $this->pick($pc, ['ID']);
        $from = $this->pick($pc, ['from', 'FromTaxiNode']);
        $to = $this->pick($pc, ['to', 'ToTaxiNode']);
        $path = $this->pick($nc, ['PathID', 'path']);
        $index = $this->pick($nc, ['NodeIndex', 'nodeIndex', 'index']);
        // TaxiPathNode.dbc schema: PathID, NodeIndex, ContinentID, LocX, LocY, LocZ...
        $map = $this->pick($nc, ['ContinentID', 'map_id', 'mapid', 'MapID']);
        $x = $this->pick($nc, ['LocX', 'x', 'Pos_X', 'PosX']);
        $y = $this->pick($nc, ['LocY', 'y', 'Pos_Y', 'PosY']);
        if (!$id || !$from || !$to || !$path || !$index || !$map || !$x || !$y) return [];

        $nodeById = [];
        foreach ($nodes as $node) $nodeById[$node['id']] = $node;
        $routes = [];
        $sql = 'SELECT ' . $this->q($id) . ' AS id, ' . $this->q($from) . ' AS source_id, ' . $this->q($to) . ' AS target_id FROM taxipath_dbc';
        foreach ($db->query($sql)->fetchAll() as $row) {
            $source = (int)$row['source_id'];
            $target = (int)$row['target_id'];
            if (!isset($nodeById[$source], $nodeById[$target])) continue;
            $sourceNeutral = !$nodeById[$source]['alliance'] && !$nodeById[$source]['horde'];
            $targetNeutral = !$nodeById[$target]['alliance'] && !$nodeById[$target]['horde'];
            $alliance = ($nodeById[$source]['alliance'] || $sourceNeutral)
                && ($nodeById[$target]['alliance'] || $targetNeutral);
            $horde = ($nodeById[$source]['horde'] || $sourceNeutral)
                && ($nodeById[$target]['horde'] || $targetNeutral);
            if (!$alliance && !$horde) continue;
            $routeId = (int)$row['id'];
            $routes[$routeId] = [
                'id' => $routeId, 'from' => $source, 'to' => $target,
                'alliance' => $alliance, 'horde' => $horde, 'points' => [],
            ];
        }
        if (!$routes) return [];

        $ids = array_keys($routes);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = 'SELECT ' . $this->q($path) . ' AS path_id, ' . $this->q($index) . ' AS node_index, '
            . $this->q($map) . ' AS map_id, ' . $this->q($x) . ' AS x, ' . $this->q($y) . ' AS y '
            . 'FROM taxipathnode_dbc WHERE ' . $this->q($path) . " IN ($placeholders) ORDER BY "
            . $this->q($path) . ', ' . $this->q($index);
        $statement = $db->prepare($sql);
        $statement->execute($ids);
        foreach ($statement->fetchAll() as $row) {
            $routeId = (int)$row['path_id'];
            $mapId = (int)$row['map_id'];
            if (!isset($routes[$routeId]) || !in_array($mapId, [0,1,530,571,609], true)) continue;
            $routes[$routeId]['points'][] = [
                'map_id' => $mapId, 'x' => (float)$row['x'], 'y' => (float)$row['y'],
            ];
        }
        return array_values(array_filter($routes, static fn($route) => count($route['points']) >= 2));
    }

    /**
     * Resolves WORLD_DBC_PATH to the directory containing the WotLK 3.3.5a DBC files.
     * The setting accepts either DataDir or DataDir/dbc.
     */
    private function localDbcDirectory(): ?string
    {
        $root = dirname(__DIR__, 2);
        $configured = trim((string) Env::get('WORLD_DBC_PATH', ''));

        // Default location inside the CMS. No .env change is needed when the
        // three WotLK files are copied into /storage/dbc.
        if ($configured === '') {
            $configured = $root . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'dbc';
        } elseif (!preg_match('~^(?:[A-Za-z]:[\\\\/]|/|\\\\\\\\)~', $configured)) {
            $configured = $root . DIRECTORY_SEPARATOR . ltrim($configured, "/\\\\");
        }

        $path = rtrim($configured, "/\\\\");
        $nested = $path . DIRECTORY_SEPARATOR . 'dbc';
        if (is_dir($nested)) $path = $nested;

        return is_dir($path) ? $path : null;
    }

    /**
     * Reads a WDBC v1 table with four-byte fields (the format used by WotLK 3.3.5a).
     *
     * @return array{records:list<list<int>>,strings:string}|null
     */
    private function readLocalWotlkDbc(string $file, int $expectedFields): ?array
    {
        if (!is_file($file) || !is_readable($file)) return null;
        $contents = file_get_contents($file);
        if (!is_string($contents) || strlen($contents) < 20 || substr($contents, 0, 4) !== 'WDBC') {
            error_log('[world-map:dbc] Archivo DBC inválido: ' . basename($file));
            return null;
        }

        $header = unpack('VrecordCount/VfieldCount/VrecordSize/VstringBlockSize', substr($contents, 4, 16));
        if (!is_array($header)) return null;
        $recordCount = (int) ($header['recordCount'] ?? 0);
        $fieldCount = (int) ($header['fieldCount'] ?? 0);
        $recordSize = (int) ($header['recordSize'] ?? 0);
        $stringBlockSize = (int) ($header['stringBlockSize'] ?? 0);

        if ($recordCount < 0 || $recordCount > 100000
            || $fieldCount !== $expectedFields
            || $recordSize !== $fieldCount * 4
            || $stringBlockSize < 0) {
            error_log('[world-map:dbc] Estructura WotLK no compatible: ' . basename($file));
            return null;
        }

        $recordsBytes = $recordCount * $recordSize;
        $stringsOffset = 20 + $recordsBytes;
        $requiredSize = $stringsOffset + $stringBlockSize;
        if ($requiredSize > strlen($contents)) {
            error_log('[world-map:dbc] Archivo DBC truncado: ' . basename($file));
            return null;
        }

        $records = [];
        for ($index = 0; $index < $recordCount; $index++) {
            $offset = 20 + ($index * $recordSize);
            $raw = substr($contents, $offset, $recordSize);
            $values = unpack('V*', $raw);
            if (!is_array($values) || count($values) !== $fieldCount) continue;
            $records[] = array_values($values);
        }

        return [
            'records' => $records,
            'strings' => substr($contents, $stringsOffset, $stringBlockSize),
        ];
    }

    private function localDbcFloat(array $record, int $field): float
    {
        $packed = pack('V', (int) ($record[$field] ?? 0));
        $value = unpack('g', $packed);
        return is_array($value) ? (float) ($value[1] ?? 0.0) : 0.0;
    }

    private function localDbcString(string $stringBlock, int $offset): string
    {
        if ($offset <= 0 || $offset >= strlen($stringBlock)) return '';
        $end = strpos($stringBlock, "\0", $offset);
        $value = substr($stringBlock, $offset, $end === false ? null : $end - $offset);
        if ($value !== '' && preg_match('//u', $value) !== 1 && function_exists('iconv')) {
            $converted = iconv('Windows-1252', 'UTF-8//IGNORE', $value);
            if (is_string($converted)) $value = $converted;
        }
        return trim($value);
    }

    /**
     * TaxiNodesEntryfmt (WotLK 3.3.5a): ID, map, XYZ, localized names,
     * unused field, Horde mount [0], Alliance mount [1].
     *
     * @return list<array{id:int,map_id:int,x:float,y:float,z:float,name:string,alliance:bool,horde:bool}>
     */
    private function readTaxiNodesFromLocalDbc(): array
    {
        $directory = $this->localDbcDirectory();
        if ($directory === null) return [];
        $table = $this->readLocalWotlkDbc($directory . DIRECTORY_SEPARATOR . 'TaxiNodes.dbc', 24);
        if ($table === null) return [];

        $nodes = [];
        foreach ($table['records'] as $record) {
            $mapId = (int) ($record[1] ?? -1);
            if (!in_array($mapId, [0,1,530,571,609], true)) continue;
            $id = (int) ($record[0] ?? 0);
            $name = $this->localDbcString($table['strings'], (int) ($record[5] ?? 0));
            $nodes[] = [
                'id' => $id,
                'map_id' => $mapId,
                'x' => $this->localDbcFloat($record, 2),
                'y' => $this->localDbcFloat($record, 3),
                'z' => $this->localDbcFloat($record, 4),
                'name' => $name !== '' ? $name : 'Punto de vuelo #' . $id,
                // TaxiNodes.dbc fields: index 23 = MountCreatureID[0] (Horde),
                // index 24 = MountCreatureID[1] (Alliance). Index 22 is the locale mask.
                'horde' => (int) ($record[23] ?? 0) > 0,
                'alliance' => (int) ($record[24] ?? 0) > 0,
            ];
        }

        return $nodes;
    }

    /**
     * TaxiPathEntryfmt and TaxiPathNodeEntryfmt data, decoded locally from WDBC.
     *
     * @param list<array{id:int,map_id:int,x:float,y:float,z:float,name:string,alliance:bool,horde:bool}> $nodes
     * @return list<array{id:int,from:int,to:int,alliance:bool,horde:bool,points:list<array{map_id:int,x:float,y:float}>}>
     */
    private function readTaxiRoutesFromLocalDbc(array $nodes): array
    {
        if (!$nodes) return [];
        $directory = $this->localDbcDirectory();
        if ($directory === null) return [];

        $paths = $this->readLocalWotlkDbc($directory . DIRECTORY_SEPARATOR . 'TaxiPath.dbc', 4);
        $pathNodes = $this->readLocalWotlkDbc($directory . DIRECTORY_SEPARATOR . 'TaxiPathNode.dbc', 11);
        if ($paths === null || $pathNodes === null) return [];

        $nodeById = [];
        foreach ($nodes as $node) $nodeById[(int) $node['id']] = $node;

        $routes = [];
        foreach ($paths['records'] as $record) {
            $routeId = (int) ($record[0] ?? 0);
            $source = (int) ($record[1] ?? 0);
            $target = (int) ($record[2] ?? 0);
            if (!isset($nodeById[$source], $nodeById[$target])) continue;

            $sourceNeutral = !$nodeById[$source]['alliance'] && !$nodeById[$source]['horde'];
            $targetNeutral = !$nodeById[$target]['alliance'] && !$nodeById[$target]['horde'];
            $alliance = ($nodeById[$source]['alliance'] || $sourceNeutral)
                && ($nodeById[$target]['alliance'] || $targetNeutral);
            $horde = ($nodeById[$source]['horde'] || $sourceNeutral)
                && ($nodeById[$target]['horde'] || $targetNeutral);
            if (!$alliance && !$horde) continue;

            $routes[$routeId] = [
                'id' => $routeId,
                'from' => $source,
                'to' => $target,
                'alliance' => $alliance,
                'horde' => $horde,
                'points' => [],
            ];
        }
        if (!$routes) return [];

        foreach ($pathNodes['records'] as $record) {
            $routeId = (int) ($record[1] ?? 0);
            $mapId = (int) ($record[3] ?? -1);
            if (!isset($routes[$routeId]) || !in_array($mapId, [0,1,530,571,609], true)) continue;
            $routes[$routeId]['points'][] = [
                '_order' => (int) ($record[2] ?? 0),
                'map_id' => $mapId,
                'x' => $this->localDbcFloat($record, 4),
                'y' => $this->localDbcFloat($record, 5),
            ];
        }

        foreach ($routes as &$route) {
            usort($route['points'], static fn(array $a, array $b): int => $a['_order'] <=> $b['_order']);
            $route['points'] = array_map(static fn(array $point): array => [
                'map_id' => $point['map_id'],
                'x' => $point['x'],
                'y' => $point['y'],
            ], $route['points']);
        }
        unset($route);

        return array_values(array_filter($routes, static fn(array $route): bool => count($route['points']) >= 2));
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
