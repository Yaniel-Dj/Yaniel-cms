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
            $pdo->exec("CREATE TABLE IF NOT EXISTS web_account_activation_tokens (
                token_hash CHAR(64) NOT NULL,
                account_id INT UNSIGNED NOT NULL,
                email_address VARCHAR(254) NOT NULL,
                expires_at DATETIME NOT NULL,
                used_at DATETIME NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (token_hash),
                KEY idx_activation_token_account (account_id),
                KEY idx_activation_token_expiry (expires_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            self::$schemaReady = true;
        }
        return $pdo;
    }

    /**
     * Prepare lazy-created activation tables before another service opens a transaction.
     * MySQL DDL implicitly commits active transactions.
     */
    public function ensureSchema(): void
    {
        $this->db();
    }

    public function registerPending(int $accountId, string $email): string
    {
        if ($accountId <= 0 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Datos de activación no válidos.');
        }
        $pdo = $this->db();
        $pdo->prepare("INSERT INTO web_account_activation (account_id, status) VALUES (?, 'pending')")
            ->execute([$accountId]);
        $token = bin2hex(random_bytes(32));
        $pdo->prepare('INSERT INTO web_account_activation_tokens (token_hash, account_id, email_address, expires_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 24 HOUR))')
            ->execute([hash('sha256', $token), $accountId, strtolower(trim($email))]);
        return $token;
    }

    public function isActivationTokenValid(string $token): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/i', $token)) return false;
        $q = $this->db()->prepare('SELECT account_id FROM web_account_activation_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1');
        $q->execute([hash('sha256', $token)]);
        return (int) $q->fetchColumn() > 0;
    }

    public function activateByToken(string $token): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/i', $token)) return false;
        $pdo = $this->db();
        $hash = hash('sha256', $token);
        $pdo->beginTransaction();
        try {
            $q = $pdo->prepare('SELECT account_id FROM web_account_activation_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1 FOR UPDATE');
            $q->execute([$hash]);
            $accountId = (int) $q->fetchColumn();
            if ($accountId <= 0) { $pdo->rollBack(); return false; }
            $u = $pdo->prepare("UPDATE web_account_activation SET status = 'active', reviewed_by = NULL, reviewed_at = NOW() WHERE account_id = ? AND status = 'pending'");
            $u->execute([$accountId]);
            if ($u->rowCount() !== 1) { $pdo->rollBack(); return false; }
            $pdo->prepare('UPDATE web_account_activation_tokens SET used_at = NOW() WHERE account_id = ? AND used_at IS NULL')->execute([$accountId]);
            $pdo->commit();
            return true;
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }

    public function deleteRegistration(int $accountId): void
    {
        $pdo = $this->db();
        $pdo->prepare('DELETE FROM web_account_activation_tokens WHERE account_id = ?')->execute([$accountId]);
        $pdo->prepare('DELETE FROM web_account_activation WHERE account_id = ? AND status = \'pending\'')->execute([$accountId]);
    }

    public function statusFor(int $accountId): string
    {
        if ($accountId <= 0) return 'disabled';
        $stmt = $this->db()->prepare('SELECT status FROM web_account_activation WHERE account_id = ? LIMIT 1');
        $stmt->execute([$accountId]);
        $status = $stmt->fetchColumn();
        return is_string($status) && in_array($status, ['pending', 'active', 'disabled'], true) ? $status : 'active';
    }

    public function statusesFor(array $accountIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $accountIds), static fn(int $id): bool => $id > 0)));
        if ($ids === []) return [];
        $result = [];
        foreach ($ids as $id) $result[$id] = ['status' => 'active', 'reviewed_by' => null, 'reviewed_at' => null];
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db()->prepare('SELECT account_id, status, reviewed_by, reviewed_at FROM web_account_activation WHERE account_id IN (' . $marks . ')');
        $stmt->execute($ids);
        foreach ($stmt->fetchAll() as $row) {
            $id = (int) $row['account_id'];
            if (isset($result[$id])) $result[$id] = [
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
        $stmt = $this->db()->prepare('INSERT INTO web_account_activation (account_id, status, reviewed_by, reviewed_at) VALUES (?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE status = VALUES(status), reviewed_by = VALUES(reviewed_by), reviewed_at = NOW()');
        $stmt->execute([$accountId, $status, $reviewedBy]);
    }

    public function pendingCount(): int
    {
        return (int) $this->db()->query("SELECT COUNT(*) FROM web_account_activation WHERE status = 'pending'")->fetchColumn();
    }
}
