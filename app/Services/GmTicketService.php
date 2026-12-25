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

    public function listTickets(string $filter = 'abiertas', string $search = ''): array
    {
        if (!in_array($filter, self::FILTERS, true)) {
            $filter = 'abiertas';
        }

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
                    c.level AS characterLevel, c.online AS characterOnline,
                    c.account AS accountId
                FROM gm_ticket t
                LEFT JOIN characters c ON c.guid = t.playerGuid';

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY
                    CASE WHEN t.type = 0 AND (t.viewed = 0 OR t.needMoreHelp = 1) THEN 0 ELSE 1 END,
                    t.createTime DESC
                  LIMIT 100';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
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
            // AzerothCore muestra la respuesta al jugador al completar el ticket.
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
        if ($ticketId <= 0) {
            throw new RuntimeException('El identificador de la consulta no es válido.');
        }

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
