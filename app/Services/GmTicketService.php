<?php
declare(strict_types=1);

namespace Yaniel\Services;

use RuntimeException;
use Yaniel\Core\Database;

final class GmTicketService
{
    private const FILTERS = ['nuevas', 'abiertas', 'cerradas', 'todas'];

    public function counts(): array
    {
        $pdo = Database::connection('characters');
        $this->assertTableAvailable($pdo);
        $row = $pdo->query(
            'SELECT
                COALESCE(SUM(CASE WHEN type = 0 THEN 1 ELSE 0 END), 0) AS open_count,
                COALESCE(SUM(CASE WHEN type = 0 AND (viewed = 0 OR needMoreHelp = 1) THEN 1 ELSE 0 END), 0) AS new_count,
                COALESCE(SUM(CASE WHEN type = 1 THEN 1 ELSE 0 END), 0) AS closed_count,
                COALESCE(SUM(CASE WHEN type = 0 AND needMoreHelp = 1 THEN 1 ELSE 0 END), 0) AS followup_count
             FROM gm_ticket'
        )->fetch();

        return [
            'open' => (int) ($row['open_count'] ?? 0),
            'new' => (int) ($row['new_count'] ?? 0),
            'closed' => (int) ($row['closed_count'] ?? 0),
            'followup' => (int) ($row['followup_count'] ?? 0),
        ];
    }

    /** Pending tickets; lastModifiedTime also detects a player reopening a ticket. */
    public function notificationSnapshot(): array
    {
        $pdo = Database::connection('characters');
        $this->assertTableAvailable($pdo);
        $stmt = $pdo->query(
            'SELECT id, name, description, createTime, lastModifiedTime, needMoreHelp, viewed
             FROM gm_ticket
             WHERE type = 0 AND (viewed = 0 OR needMoreHelp = 1)
             ORDER BY GREATEST(lastModifiedTime, createTime) DESC, id DESC
             LIMIT 100'
        );
        return $stmt->fetchAll();
    }

    public function listTickets(string $filter = 'abiertas', string $search = ''): array
    {
        if (!in_array($filter, self::FILTERS, true)) $filter = 'abiertas';

        $pdo = Database::connection('characters');
        $this->assertTableAvailable($pdo);
        $where = [];
        $params = [];

        if ($filter === 'nuevas') {
            $where[] = 't.type = 0 AND (t.viewed = 0 OR t.needMoreHelp = 1)';
        } elseif ($filter === 'abiertas') {
            $where[] = 't.type = 0';
        } elseif ($filter === 'cerradas') {
            $where[] = 't.type = 1';
        }

        $search = trim($search);
        if ($search !== '') {
            $search = mb_substr($search, 0, 80);
            $where[] = '(t.name LIKE ? OR t.description LIKE ? OR CAST(t.id AS CHAR) = ?)';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
            $params[] = $search;
        }

        $sql = 'SELECT
                    t.id, t.type, t.playerGuid, t.name, t.description,
                    t.createTime, t.mapId, t.posX, t.posY, t.posZ,
                    t.lastModifiedTime, t.closedBy, t.assignedTo,
                    t.comment, t.response, t.completed, t.escalated,
                    t.viewed, t.needMoreHelp,
                    c.name AS characterName, c.level AS characterLevel,
                    c.online AS characterOnline, c.account AS accountId,
                    c.race AS characterRace, c.class AS characterClass,
                    c.gender AS characterGender, c.map AS currentMapId,
                    c.zone AS currentZoneId, c.position_x AS currentPosX,
                    c.position_y AS currentPosY, c.position_z AS currentPosZ
                FROM gm_ticket t
                LEFT JOIN characters c ON c.guid = t.playerGuid';

        if ($where !== []) $sql .= ' WHERE ' . implode(' AND ', $where);
        $sql .= ' ORDER BY
                    CASE WHEN t.type = 0 AND (t.viewed = 0 OR t.needMoreHelp = 1) THEN 0 ELSE 1 END,
                    t.createTime DESC
                  LIMIT 100';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $this->enrichCurrentLocations($stmt->fetchAll());
    }

    /** Last saved character position; falls back to the position stored on the ticket. */
    public function ticketLocation(int $ticketId): ?array
    {
        if ($ticketId <= 0) throw new RuntimeException('El identificador de la consulta no es válido.');
        $pdo = Database::connection('characters');
        $this->assertTableAvailable($pdo);

        $stmt = $pdo->prepare(
            'SELECT
                t.id, t.type, t.playerGuid, t.name, t.description,
                t.createTime, t.mapId, t.posX, t.posY, t.posZ,
                t.lastModifiedTime, t.viewed, t.needMoreHelp,
                c.name AS characterName, c.level AS characterLevel,
                c.online AS characterOnline, c.account AS accountId,
                c.race AS characterRace, c.class AS characterClass,
                c.gender AS characterGender, c.map AS currentMapId,
                c.zone AS currentZoneId, c.position_x AS currentPosX,
                c.position_y AS currentPosY, c.position_z AS currentPosZ
             FROM gm_ticket t
             LEFT JOIN characters c ON c.guid = t.playerGuid
             WHERE t.id = ?
             LIMIT 1'
        );
        $stmt->execute([$ticketId]);
        $row = $stmt->fetch();
        return $row ? ($this->enrichCurrentLocations([$row])[0] ?? null) : null;
    }

    /**
     * Resolve area names using the local DBC resolver in one batch.
     * Offline characters use their last position saved by the core. The ticket's opening
     * position remains available separately and is used if its character row was deleted.
     */
    private function enrichCurrentLocations(array $tickets): array
    {
        $locations = [];
        foreach ($tickets as $index => $ticket) {
            $hasCharacterRecord = ($ticket['currentMapId'] ?? null) !== null;
            $tickets[$index]['hasCharacterRecord'] = $hasCharacterRecord;
            if ($hasCharacterRecord) {
                $locations[] = [
                    'ticket_index' => $index,
                    'map_id' => (int) $ticket['currentMapId'],
                    'zone_id' => (int) ($ticket['currentZoneId'] ?? 0),
                    'position_x' => (float) ($ticket['currentPosX'] ?? 0),
                    'position_y' => (float) ($ticket['currentPosY'] ?? 0),
                    'position_z' => (float) ($ticket['currentPosZ'] ?? 0),
                ];
            } else {
                $tickets[$index]['currentMapId'] = (int) ($ticket['mapId'] ?? 0);
                $tickets[$index]['currentZoneId'] = 0;
                $tickets[$index]['currentPosX'] = (float) ($ticket['posX'] ?? 0);
                $tickets[$index]['currentPosY'] = (float) ($ticket['posY'] ?? 0);
                $tickets[$index]['currentPosZ'] = (float) ($ticket['posZ'] ?? 0);
                $tickets[$index]['currentLocationName'] = 'Posición de apertura de la consulta';
                $tickets[$index]['currentMapName'] = $this->fallbackMapName((int) ($ticket['mapId'] ?? 0));
                $tickets[$index]['locationSource'] = 'ticket';
            }
        }

        if ($locations !== []) {
            $enriched = \Yaniel\Support\CharacterLocation::enrich($locations);
            foreach ($enriched as $location) {
                $index = (int) ($location['ticket_index'] ?? -1);
                if (!isset($tickets[$index])) continue;
                $tickets[$index]['currentLocationName'] = (string) ($location['location_name'] ?? 'Ubicación no disponible');
                $tickets[$index]['currentMapName'] = (string) ($location['location_map_name'] ?? '');
                if ($tickets[$index]['currentMapName'] === '') {
                    $tickets[$index]['currentMapName'] = $this->fallbackMapName((int) ($location['map_id'] ?? 0));
                }
                $tickets[$index]['currentMapId'] = (int) ($location['map_id'] ?? 0);
                $tickets[$index]['currentZoneId'] = (int) ($location['zone_id'] ?? 0);
                $tickets[$index]['currentPosX'] = (float) ($location['position_x'] ?? 0);
                $tickets[$index]['currentPosY'] = (float) ($location['position_y'] ?? 0);
                $tickets[$index]['currentPosZ'] = (float) ($location['position_z'] ?? 0);
                $tickets[$index]['locationSource'] = 'character';
            }
        }

        foreach ($tickets as $index => $ticket) {
            $name = trim((string) ($ticket['characterName'] ?? $ticket['name'] ?? ''));
            $tickets[$index]['appearCommand'] = !empty($ticket['hasCharacterRecord'])
                && preg_match("/^[A-Za-z][A-Za-z'-]{1,11}$/D", $name)
                    ? '.appear ' . $name
                    : '';
            $tickets[$index]['goTicketCommand'] = '.go ticket ' . (int) ($ticket['id'] ?? 0);
        }
        return $tickets;
    }

    private function fallbackMapName(int $mapId): string
    {
        return [
            0 => 'Reinos del Este',
            1 => 'Kalimdor',
            530 => 'Terrallende',
            571 => 'Rasganorte',
            609 => 'Reinos del Este',
        ][$mapId] ?? ('Mapa #' . $mapId);
    }

    public function markViewed(int $ticketId): void
    {
        $this->assertOpenTicket($ticketId);
        (new SoapService())->execute('.ticket viewid ' . $ticketId);
    }

    public function reply(int $ticketId, string $message): void
    {
        $this->assertOpenTicket($ticketId);
        $message = str_replace(["\r", "\n", "\t"], ' ', trim($message));
        $message = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $message) ?? '';
        $message = preg_replace('/\s+/u', ' ', $message) ?? '';
        $message = trim($message);

        if ($message === '' || mb_strlen($message) > 400 || strlen($message) > 450) {
            throw new RuntimeException('La respuesta debe tener entre 1 y 400 caracteres y no superar 450 bytes.');
        }

        $soap = new SoapService();
        $soap->execute(sprintf('.ticket response appendln %d %s', $ticketId, $message));
        try {
            // AzerothCore shows the reply to the player after completing the ticket.
            $soap->execute('.ticket complete ' . $ticketId);
        } catch (\Throwable $error) {
            throw new RuntimeException('La respuesta quedó guardada, pero el servidor no pudo completar el ticket. Revisa el estado de la consulta.');
        }
    }

    public function close(int $ticketId): void
    {
        $this->assertOpenTicket($ticketId);
        (new SoapService())->execute('.ticket close ' . $ticketId);
    }

    private function assertOpenTicket(int $ticketId): void
    {
        if ($ticketId <= 0) throw new RuntimeException('El identificador de la consulta no es válido.');
        $pdo = Database::connection('characters');
        $this->assertTableAvailable($pdo);
        $stmt = $pdo->prepare('SELECT id FROM gm_ticket WHERE id = ? AND type = 0 LIMIT 1');
        $stmt->execute([$ticketId]);
        if (!$stmt->fetchColumn()) {
            throw new RuntimeException('La consulta ya no está abierta o no existe. Actualiza la lista.');
        }
    }

    private function assertTableAvailable(\PDO $pdo): void
    {
        $stmt = $pdo->query("SHOW TABLES LIKE 'gm_ticket'");
        if (!$stmt || !$stmt->fetchColumn()) {
            throw new RuntimeException('No se encontró la tabla gm_ticket en la base de datos characters. Comprueba que el sistema de tickets del core esté instalado.');
        }
    }
}
