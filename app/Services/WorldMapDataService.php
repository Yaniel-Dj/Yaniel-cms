<?php
declare(strict_types=1);

namespace Yaniel\Services;

final class WorldMapDataService
{
    private const DBC_DIR = '/assets/data/world-map/dbc/';

    /**
     * Load the WotLK 3.3.5a map metadata from the local client DBC files.
     * The prebuilt JSON remains a safe fallback for installations where the
     * DBC files have not been deployed yet.
     */
    public function load(): array
    {
        $root = dirname(__DIR__, 2);
        $fallback = $this->loadJsonReference($root . '/assets/data/world-map-areas.json');
        $areaTable = $this->readDbc($root . self::DBC_DIR . 'AreaTable.dbc', 36, 144);
        $worldMapArea = $this->readDbc($root . self::DBC_DIR . 'WorldMapArea.dbc', 11, 44);

        if ($worldMapArea === null) {
            return ['mapAreas' => $fallback];
        }

        $areaNames = [];
        $areaParents = [];
        if ($areaTable !== null) {
            foreach ($areaTable['records'] as $record) {
                $id = $this->uint32($record, 0);
                if ($id <= 0) {
                    continue;
                }

                $name = '';
                // AreaTable stores the localized name in fields 11..26.
                for ($field = 11; $field <= 26; $field++) {
                    $candidate = $this->dbcString($areaTable['strings'], $this->uint32($record, $field));
                    if ($candidate !== '') {
                        $name = $candidate;
                        break;
                    }
                }

                if ($name !== '') {
                    $areaNames[$id] = $name;
                }
                $areaParents[$id] = [
                    'parent_area_id' => $this->uint32($record, 2),
                    'area_table_map_id' => $this->uint32($record, 1),
                ];
            }
        }

        $fallbackByKey = [];
        foreach ($fallback as $entry) {
            $fallbackByKey[(int) $entry['map_id'] . ':' . (int) $entry['area_id']] = $entry;
        }

        $mapAreas = [];
        foreach ($worldMapArea['records'] as $record) {
            $id = $this->uint32($record, 0);
            $mapId = $this->uint32($record, 1);
            $areaId = $this->uint32($record, 2);
            $key = $mapId . ':' . $areaId;
            $old = $fallbackByKey[$key] ?? [];

            $name = $areaId > 0 ? ($areaNames[$areaId] ?? '') : '';
            if ($name === '') {
                $name = $this->dbcString($worldMapArea['strings'], $this->uint32($record, 3));
            }
            if ($name === '') {
                $name = (string) ($old['name'] ?? '');
            }

            $parent = $areaParents[$areaId] ?? [];
            $mapAreas[] = [
                'id' => $id,
                'map_id' => $mapId,
                'area_id' => $areaId,
                'name' => $name,
                'loc_left' => $this->float32($record, 4),
                'loc_right' => $this->float32($record, 5),
                'loc_top' => $this->float32($record, 6),
                'loc_bottom' => $this->float32($record, 7),
                'display_map_id' => $this->int32($record, 8),
                'floor' => $this->int32($record, 9),
                'parent_world_map_id' => $this->uint32($record, 10),
                'parent_area_id' => (int) ($parent['parent_area_id'] ?? 0),
                'area_table_map_id' => (int) ($parent['area_table_map_id'] ?? $mapId),
            ];
        }

        if ($mapAreas !== []) {\n            return ['mapAreas' => $mapAreas];\n        }\n\n        return ['mapAreas' => $fallback];
    }

    /**
     * Read a WDBC file and reject unexpected schemas instead of interpreting
     * arbitrary bytes as map coordinates.
     *
     * @return array{records: array<int,string>, strings: string}|null
     */
    private function readDbc(string $path, int $expectedFields, int $expectedRecordSize): ?array
    {
        if (!is_file($path) || !is_readable($path)) {
            return null;
        }

        $bytes = file_get_contents($path);
        if (!is_string($bytes) || strlen($bytes) < 20 || substr($bytes, 0, 4) !== 'WDBC') {
            error_log('[world-map:dbc] Invalid WDBC file: ' . basename($path));
            return null;
        }

        $header = unpack('Vrecords/Vfields/VrecordSize/VstringSize', substr($bytes, 4, 16));
        if (!is_array($header)
            || (int) $header['fields'] !== $expectedFields
            || (int) $header['recordSize'] !== $expectedRecordSize
        ) {
            error_log('[world-map:dbc] Unexpected DBC schema: ' . basename($path));
            return null;
        }

        $recordBytes = (int) $header['records'] * (int) $header['recordSize'];
        $stringBytes = (int) $header['stringSize'];
        $stringOffset = 20 + $recordBytes;
        if ($recordBytes < 0 || $stringBytes < 0 || strlen($bytes) < $stringOffset + $stringBytes) {
            error_log('[world-map:dbc] Truncated DBC file: ' . basename($path));
            return null;
        }

        $records = [];
        for ($index = 0; $index < (int) $header['records']; $index++) {
            $records[] = substr($bytes, 20 + ($index * $expectedRecordSize), $expectedRecordSize);
        }

        return [
            'records' => $records,
            'strings' => substr($bytes, $stringOffset, $stringBytes),
        ];
    }

    private function uint32(string $record, int $field): int
    {
        $value = unpack('Vvalue', substr($record, $field * 4, 4));
        return is_array($value) ? (int) $value['value'] : 0;
    }

    private function int32(string $record, int $field): int
    {
        $value = $this->uint32($record, $field);
        return $value > 0x7fffffff ? $value - 0x100000000 : $value;
    }

    private function float32(string $record, int $field): float
    {
        $value = unpack('gvalue', substr($record, $field * 4, 4));
        return is_array($value) ? (float) $value['value'] : 0.0;
    }

    private function dbcString(string $stringBlock, int $offset): string
    {
        if ($offset < 0 || $offset >= strlen($stringBlock)) {
            return '';
        }

        $end = strpos($stringBlock, "\0", $offset);
        if ($end === false) {
            $end = strlen($stringBlock);
        }

        $value = trim(substr($stringBlock, $offset, $end - $offset));
        return preg_match('//u', $value) === 1 ? $value : '';
    }

    /** @return array<int,array<string,mixed>> */
    private function loadJsonReference(string $path): array
    {
        if (!is_file($path) || !is_readable($path)) {
            return [];
        }

        $json = file_get_contents($path);
        if (!is_string($json) || $json === '') {
            return [];
        }

        try {
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $error) {
            error_log('[world-map:areas] ' . $error->getMessage());
            return [];
        }

        $entries = $data['entries'] ?? [];
        if (!is_array($entries)) {
            return [];
        }

        return array_values(array_filter($entries, static fn($row): bool =>
            is_array($row)
            && isset($row['map_id'], $row['area_id'], $row['loc_left'], $row['loc_right'], $row['loc_top'], $row['loc_bottom'])
        ));
    }
}
