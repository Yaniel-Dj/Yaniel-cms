<?php
declare(strict_types=1);

namespace Yaniel\\Services;

final class WorldMapDataService
{
    /**
     * Offline coordinate reference copied from the WotLK 3.3.5a WorldMapArea.dbc.
     * The map uses this local data for connected-character positions and zone hit areas.
     * No world-database tables or external resources are required.
     */
    public function load(): array
    {
        $path = dirname(__DIR__, 2) . '/assets/data/world-map-areas.json';
        if (!is_file($path) || !is_readable($path)) {
            return ['mapAreas' => []];
        }

        $json = file_get_contents($path);
        if (!is_string($json) || $json === '') {
            return ['mapAreas' => []];
        }

        try {
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\\JsonException $error) {
            error_log('[world-map:areas] ' . $error->getMessage());
            return ['mapAreas' => []];
        }

        $entries = $data['entries'] ?? [];
        if (!is_array($entries)) {
            return ['mapAreas' => []];
        }

        $mapAreas = array_values(array_filter($entries, static fn($row): bool =>
            is_array($row)
            && isset($row['map_id'], $row['area_id'], $row['loc_left'], $row['loc_right'], $row['loc_top'], $row['loc_bottom'])
        ));

        return ['mapAreas' => $mapAreas];
    }
}
