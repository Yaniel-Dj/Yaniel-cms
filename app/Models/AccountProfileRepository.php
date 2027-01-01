<?php
declare(strict_types=1);

namespace Yaniel\Models;

use Yaniel\Core\Database;

final class AccountProfileRepository
{
    /**
     * Minimal profile data used by the global header. One query replaces the
     * separate avatarFor() and displayNameFor() calls on every page.
     *
     * @return array{avatar:?string, display_name:?string}
     */
    public function headerProfileFor(int $accountId): array
    {
        $stmt = Database::connection('shop')->prepare(
            'SELECT avatar, display_name FROM web_account_profiles WHERE account_id = ? LIMIT 1'
        );
        $stmt->execute([$accountId]);
        $row = $stmt->fetch();

        $avatar = is_array($row) && is_string($row['avatar'] ?? null) && $row['avatar'] !== ''
            ? $row['avatar']
            : null;
        $displayName = is_array($row) && is_string($row['display_name'] ?? null) && trim($row['display_name']) !== ''
            ? trim($row['display_name'])
            : null;

        return ['avatar' => $avatar, 'display_name' => $displayName];
    }

    /**
     * Load all public profile fields needed by a forum page with one query.
     *
     * @return array<int, array{avatar:?string, display_name:?string, avatar_frame:string}>
     */
    public function publicProfilesFor(array $accountIds): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $accountIds),
            static fn(int $id): bool => $id > 0
        )));
        if ($ids === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $statement = Database::connection('shop')->prepare(
            'SELECT account_id, avatar, display_name, avatar_frame
             FROM web_account_profiles
             WHERE account_id IN (' . $placeholders . ')'
        );
        $statement->execute($ids);

        $result = [];
        foreach ($statement->fetchAll() as $row) {
            $id = (int) $row['account_id'];
            $result[$id] = [
                'avatar' => is_string($row['avatar'] ?? null) && $row['avatar'] !== '' ? $row['avatar'] : null,
                'display_name' => is_string($row['display_name'] ?? null) && trim($row['display_name']) !== '' ? trim($row['display_name']) : null,
                'avatar_frame' => is_string($row['avatar_frame'] ?? null) && $row['avatar_frame'] !== '' ? $row['avatar_frame'] : 'marco-legendario',
            ];
        }

        return $result;
    }

    /**
     * Build the one public avatar URL used by the account page, forum and friends.
     * Uploaded GIF/WebP files are streamed by the same endpoint so animation is preserved.
     */
    public function avatarUrlFor(int $accountId, ?string $storedAvatar = null): string
    {
        $storedAvatar = $storedAvatar ?? $this->avatarFor($accountId);
        $preset = \Yaniel\Services\ProfileAvatarCatalog::filenameFromStored($storedAvatar);
        if ($preset !== null) {
            $presetPath = YANIEL_ROOT . '/assets/images/profiles/' . $preset;
            if (is_file($presetPath) && is_readable($presetPath)) {
                return '/assets/images/profiles/' . rawurlencode($preset);
            }
        }

        if (\Yaniel\Services\ProfileAvatarCatalog::isUploadedFilename($storedAvatar)) {
            $path = YANIEL_ROOT . '/uploads/perfiles/' . $storedAvatar;
            clearstatcache(true, $path);
            if (is_file($path) && is_readable($path)) {
                $version = (string) ((int) filemtime($path)) . '-' . (string) ((int) filesize($path));
                return '/foro/avatar?id=' . $accountId . '&v=' . rawurlencode($version);
            }
        }

        return '/assets/images/profiles/' . \Yaniel\Services\ProfileAvatarCatalog::DEFAULT_FILENAME;
    }

    public function avatarFor(int $accountId): ?string
    {
        $stmt = Database::connection('shop')->prepare('SELECT avatar FROM web_account_profiles WHERE account_id = ? LIMIT 1');
        $stmt->execute([$accountId]);
        $value = $stmt->fetchColumn();
        return is_string($value) && $value !== '' ? $value : null;
    }

    public function frameFor(int $accountId): string
    {
        $stmt = Database::connection('shop')->prepare('SELECT avatar_frame FROM web_account_profiles WHERE account_id = ? LIMIT 1');
        $stmt->execute([$accountId]);
        $value = $stmt->fetchColumn();
        return is_string($value) && $value !== '' ? $value : 'marco-legendario';
    }

    public function saveAvatar(int $accountId, string $filename): void
    {
        $stmt = Database::connection('shop')->prepare(
            'INSERT INTO web_account_profiles (account_id, avatar) VALUES (?, ?) ON DUPLICATE KEY UPDATE avatar = VALUES(avatar)'
        );
        $stmt->execute([$accountId, $filename]);
    }

    public function saveFrame(int $accountId, string $frame): void
    {
        $stmt = Database::connection('shop')->prepare(
            'INSERT INTO web_account_profiles (account_id, avatar_frame) VALUES (?, ?) ON DUPLICATE KEY UPDATE avatar_frame = VALUES(avatar_frame)'
        );
        $stmt->execute([$accountId, $frame]);
    }

    public function removeAvatar(int $accountId): ?string
    {
        $pdo = Database::connection('shop');
        $stmt = $pdo->prepare('SELECT avatar FROM web_account_profiles WHERE account_id = ? LIMIT 1');
        $stmt->execute([$accountId]);
        $filename = $stmt->fetchColumn();
        $delete = $pdo->prepare('UPDATE web_account_profiles SET avatar = NULL WHERE account_id = ?');
        $delete->execute([$accountId]);
        return is_string($filename) && $filename !== '' ? $filename : null;
    }

    public function displayNameFor(int $accountId): ?string
    {
        $stmt = Database::connection('shop')->prepare('SELECT display_name FROM web_account_profiles WHERE account_id = ? LIMIT 1');
        $stmt->execute([$accountId]);
        $value = $stmt->fetchColumn();
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    public function saveDisplayName(int $accountId, string $displayName): void
    {
        $stmt = Database::connection('shop')->prepare(
            'INSERT INTO web_account_profiles (account_id, display_name) VALUES (?, ?) ON DUPLICATE KEY UPDATE display_name = VALUES(display_name)'
        );
        $stmt->execute([$accountId, $displayName]);
    }


    public function languageFor(int $accountId): string
    {
        $stmt = Database::connection('shop')->prepare('SELECT preferred_language FROM web_account_profiles WHERE account_id = ? LIMIT 1');
        $stmt->execute([$accountId]);
        $value = $stmt->fetchColumn();
        return is_string($value) && in_array($value, ['es', 'en'], true) ? $value : 'es';
    }

    public function saveProfile(int $accountId, string $displayName, string $language): void
    {
        $language = in_array($language, ['es', 'en'], true) ? $language : 'es';
        $stmt = Database::connection('shop')->prepare(
            'INSERT INTO web_account_profiles (account_id, display_name, preferred_language) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE display_name = VALUES(display_name), preferred_language = VALUES(preferred_language)'
        );
        $stmt->execute([$accountId, $displayName, $language]);
    }

}
