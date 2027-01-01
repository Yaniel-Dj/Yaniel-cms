<?php
declare(strict_types=1);

namespace Yaniel\Models;

use Yaniel\Core\Database;
use PDO;

final class AccountActivationRepository
{
    private static bool $schemaReady = false;

    private function db(): PDO
    {
        $pdo = Database::connection('shop');
        if (!self::$schemaReady) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS web_account_activation (
                account_id INT UNSIGNED NOT NULL,
                status ENUM('pending','active','disabled') NOT NULL DEFAULT 'pending',
                reviewed_by INT UNSIGNED NULL,
                reviewed_at DATETIME NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (account_id),
                KEY idx_account_activation_status_created (status, created_at),
                KEY idx_account_activation_reviewed_by (reviewed_by)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            self::$schemaReady = true;
        }
        return $pdo;
    }

    public function registerPending(int $accountId): void
    {
        if ($accountId <= 0) {
            throw new \InvalidArgumentException('Identificador de cuenta no válido.');
        }
        $stmt = $this->db()->prepare(
            "INSERT INTO web_account_activation (account_id, status) VALUES (?, 'pending')"
        );
        $stmt->execute([$accountId]);
    }

    /**
     * Accounts created before this feature are treated as active for compatibility.
     * New registrations always receive an explicit pending row.
     */
    public function statusFor(int $accountId): string
    {
        if ($accountId <= 0) {
            return 'disabled';
        }
        $stmt = $this->db()->prepare('SELECT status FROM web_account_activation WHERE account_id = ? LIMIT 1');
        $stmt->execute([$accountId]);
        $status = $stmt->fetchColumn();
        return is_string($status) && in_array($status, ['pending', 'active', 'disabled'], true)
            ? $status
            : 'active';
    }

    /**
     * @param int[] $accountIds
     * @return array<int, array{status:string, reviewed_by:?int, reviewed_at:?string}>
     */
    public function statusesFor(array $accountIds): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $accountIds),
            static fn(int $id): bool => $id > 0
        )));
        if ($ids === []) {
            return [];
        }

        $result = [];
        foreach ($ids as $id) {
            $result[$id] = ['status' => 'active', 'reviewed_by' => null, 'reviewed_at' => null];
        }

        $marks = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db()->prepare(
            'SELECT account_id, status, reviewed_by, reviewed_at
             FROM web_account_activation
             WHERE account_id IN (' . $marks . ')'
        );
        $stmt->execute($ids);
        foreach ($stmt->fetchAll() as $row) {
            $id = (int) $row['account_id'];
            if (!isset($result[$id])) {
                continue;
            }
            $result[$id] = [
                'status' => (string) $row['status'],
                'reviewed_by' => isset($row['reviewed_by']) ? (int) $row['reviewed_by'] : null,
                'reviewed_at' => is_string($row['reviewed_at'] ?? null) ? $row['reviewed_at'] : null,
            ];
        }
        return $result;
    }

    public function setStatus(int $accountId, string $status, int $reviewedBy): void
    {
        if ($accountId <= 0 || $reviewedBy <= 0 || !in_array($status, ['active', 'disabled'], true)) {
            throw new \InvalidArgumentException('El estado de activación no es válido.');
        }

        $stmt = $this->db()->prepare(
            'INSERT INTO web_account_activation (account_id, status, reviewed_by, reviewed_at)
             VALUES (?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE
                status = VALUES(status),
                reviewed_by = VALUES(reviewed_by),
                reviewed_at = NOW()'
        );
        $stmt->execute([$accountId, $status, $reviewedBy]);
    }

    public function pendingCount(): int
    {
        return (int) $this->db()->query(
            "SELECT COUNT(*) FROM web_account_activation WHERE status = 'pending'"
        )->fetchColumn();
    }
}
