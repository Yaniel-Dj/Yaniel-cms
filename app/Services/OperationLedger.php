<?php
declare(strict_types=1);
namespace Yaniel\Services;
use PDO;
use Yaniel\Core\Database;

/** Idempotency ledger: it prevents browser retries/double clicks from repeating money actions. */
final class OperationLedger
{
    public function reserve(int $accountId, string $operation, string $key, ?string $detail = null): bool
    {
        if ($accountId <= 0 || !preg_match('/^[a-f0-9]{32,64}$/', $key)) return false;
        try {
            $stmt = Database::connection('shop')->prepare('INSERT INTO web_operation_requests (account_id, operation, request_key, state, detail, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
            $stmt->execute([$accountId, $operation, $key, 'processing', $detail === null ? null : mb_substr($detail, 0, 240)]);
            return true;
        } catch (\PDOException $exception) {
            if ((string) $exception->getCode() === '23000') return false;
            throw $exception;
        }
    }

    public function finish(int $accountId, string $key, string $state, ?string $detail = null): void
    {
        $stmt = Database::connection('shop')->prepare('UPDATE web_operation_requests SET state = ?, detail = ?, updated_at = NOW() WHERE account_id = ? AND request_key = ?');
        $stmt->execute([$state, $detail === null ? null : mb_substr($detail, 0, 240), $accountId, $key]);
    }
}
