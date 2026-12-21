<?php
declare(strict_types=1);

namespace Yaniel\Models;

use Yaniel\Core\Database;

final class AccountSecurityLogRepository
{
    public function record(int $accountId, string $event, string $status, string $message): void
    {
        if ($accountId <= 0 || !in_array($status, ['success', 'failure'], true)) {
            return;
        }

        $allowedEvents = ['login', 'logout', 'email_change', 'password_change', 'profile_update'];
        if (!in_array($event, $allowedEvents, true)) {
            return;
        }

        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            $ip = '';
        }

        $stmt = Database::connection('shop')->prepare(
            'INSERT INTO web_account_security_logs (account_id, event, status, message, ip, created_at)
             VALUES (?, ?, ?, ?, ?, NOW())'
        );
        $stmt->execute([$accountId, $event, $status, mb_substr($message, 0, 190), $ip]);
    }

    public function recentFor(int $accountId, int $limit = 20): array
    {
        $limit = max(1, min(50, $limit));
        $stmt = Database::connection('shop')->prepare(
            'SELECT id, event, status, message, ip, created_at
             FROM web_account_security_logs
             WHERE account_id = ?
             ORDER BY id DESC
             LIMIT ' . $limit
        );
        $stmt->execute([$accountId]);
        return $stmt->fetchAll();
    }
}
