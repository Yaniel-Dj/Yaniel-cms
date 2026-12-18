<?php
declare(strict_types=1);

namespace Yaniel\\Models;

use Yaniel\\Core\\Database;

final class AccountProfileRepository
{
    public function avatarFor(int $accountId): ?string
    {
        $stmt = Database::connection('shop')->prepare('SELECT avatar FROM web_account_profiles WHERE account_id = ? LIMIT 1');
        $stmt->execute([$accountId]);
        $value = $stmt->fetchColumn();
        return is_string($value) && $value !== '' ? $value : null;
    }

    public function saveAvatar(int $accountId, string $filename): void
    {
        $stmt = Database::connection('shop')->prepare(
            'INSERT INTO web_account_profiles (account_id, avatar) VALUES (?, ?) ON DUPLICATE KEY UPDATE avatar = VALUES(avatar)'
        );
        $stmt->execute([$accountId, $filename]);
    }

    public function removeAvatar(int $accountId): ?string
    {
        $pdo = Database::connection('shop');
        $stmt = $pdo->prepare('SELECT avatar FROM web_account_profiles WHERE account_id = ? LIMIT 1');
        $stmt->execute([$accountId]);
        $filename = $stmt->fetchColumn();
        $delete = $pdo->prepare('DELETE FROM web_account_profiles WHERE account_id = ?');
        $delete->execute([$accountId]);
        return is_string($filename) && $filename !== '' ? $filename : null;
    }
}
