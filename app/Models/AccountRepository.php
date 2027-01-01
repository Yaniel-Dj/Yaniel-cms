<?php
declare(strict_types=1);
namespace Yaniel\Models;
use Yaniel\Core\{Database, Env};
final class AccountRepository
{
    public function findByUsername(string $username): ?array
    {
        $stmt = Database::connection('auth')->prepare('SELECT id, username, salt, verifier, locked, expansion FROM account WHERE username = ? LIMIT 1');
        $stmt->execute([strtoupper($username)]);
        return $stmt->fetch() ?: null;
    }
    public function isBanned(int $accountId): bool
    {
        if ($accountId <= 0) return true;
        $pdo = Database::connection('auth');
        if (!\Yaniel\Core\GameCoreSchema::hasTable($pdo, 'account_banned')) return false;
        $columns = \Yaniel\Core\GameCoreSchema::tableColumns($pdo, 'account_banned');
        $accountColumn = $columns['id'] ?? $columns['accountid'] ?? null;
        if ($accountColumn === null) throw new \RuntimeException('Esquema account_banned no compatible.');
        $q = chr(96);
        $conditions = [];
        if (isset($columns['active'])) $conditions[] = $q . $columns['active'] . $q . ' = 1';
        if (isset($columns['bandate'], $columns['unbandate'])) {
            $bandate = $q . $columns['bandate'] . $q;
            $unbandate = $q . $columns['unbandate'] . $q;
            $conditions[] = "({$unbandate}=0 OR {$unbandate}={$bandate} OR {$unbandate}>UNIX_TIMESTAMP())";
        }
        if (!$conditions) throw new \RuntimeException('No se pueden determinar los baneos activos.');
        $sql = 'SELECT 1 FROM account_banned WHERE ' . $q . $accountColumn . $q . '=? AND ' . implode(' AND ', $conditions) . ' LIMIT 1';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$accountId]);
        return (bool) $stmt->fetchColumn();
    }

    public function findById(int $id): ?array
    {
        $pdo = Database::connection('auth');
        $columns = \Yaniel\Core\GameCoreSchema::tableColumns($pdo, 'account');
        $fields = ['id', 'username', 'salt', 'verifier'];
        foreach (['email', 'joindate', 'locked', 'last_login'] as $optional) {
            if (isset($columns[$optional])) {
                $fields[] = $optional;
            }
        }
        $select = implode(', ', array_map(static fn(string $field): string => '`' . $field . '`', $fields));
        $stmt = $pdo->prepare('SELECT ' . $select . ' FROM account WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $account = $stmt->fetch();
        return $account ?: null;
    }

    public function emailExists(string $email, int $exceptAccountId): bool
    {
        $pdo = Database::connection('auth');
        $columns = \Yaniel\Core\GameCoreSchema::tableColumns($pdo, 'account');
        if (!isset($columns['email'])) {
            throw new \RuntimeException('La tabla account no dispone del campo email.');
        }
        $stmt = $pdo->prepare('SELECT 1 FROM account WHERE LOWER(email) = LOWER(?) AND id <> ? LIMIT 1');
        $stmt->execute([$email, $exceptAccountId]);
        return (bool) $stmt->fetchColumn();
    }

    public function updateEmail(int $accountId, string $email): void
    {
        $pdo = Database::connection('auth');
        $columns = \Yaniel\Core\GameCoreSchema::tableColumns($pdo, 'account');
        if (!isset($columns['email'], $columns['id'])) {
            throw new \RuntimeException('La tabla account no dispone de los campos necesarios para cambiar el correo.');
        }
        $stmt = $pdo->prepare('UPDATE account SET `' . $columns['email'] . '` = ? WHERE `' . $columns['id'] . '` = ?');
        $stmt->execute([$email, $accountId]);
        if ($stmt->rowCount() > 1) {
            throw new \RuntimeException('La actualización del correo no devolvió un resultado válido.');
        }
    }
    public function updateVerifier(int $id, string $salt, string $verifier): void
    {
        $pdo = Database::connection('auth');
        $accountColumns = \Yaniel\Core\GameCoreSchema::tableColumns($pdo, 'account');
        if (!isset($accountColumns['salt'], $accountColumns['verifier'], $accountColumns['id'])) {
            throw new \RuntimeException('La tabla account no contiene los campos SRP6 esperados.');
        }

        // Force the game server to establish fresh authentication sessions after
        // the password changes. AzerothCore and TrinityCore LK use different
        // session-key columns, and custom builds may expose more than one.
        $sets = ['salt = ?', 'verifier = ?'];
        foreach (['session_key', 'session_key_auth', 'session_key_bnet'] as $sessionColumn) {
            if (isset($accountColumns[$sessionColumn])) {
                $sets[] = '`' . $accountColumns[$sessionColumn] . "` = ''";
            }
        }
        $stmt = $pdo->prepare('UPDATE account SET ' . implode(', ', $sets) . ' WHERE `' . $accountColumns['id'] . '` = ?');
        $stmt->execute([$salt, $verifier, $id]);
        if ($stmt->rowCount() !== 1) throw new \RuntimeException('No se pudo actualizar la contraseña.');
    }
    public function create(string $username, string $salt, string $verifier, string $ip, int $expansion): int
    {
        $stmt = Database::connection('auth')->prepare("INSERT INTO account (username, salt, verifier, email, reg_mail, joindate, last_ip, expansion) VALUES (?, ?, ?, '', '', NOW(), ?, ?)");
        $stmt->execute([strtoupper($username), $salt, $verifier, $ip, $expansion]);
        return (int) Database::connection('auth')->lastInsertId();
    }
    /**
     * Resolve the realm used by this CMS. A configured value wins; otherwise
     * detect the first realm from auth.realmlist instead of assuming realm 1.
     * Global GM grants (realmID -1) are always included.
     */
    private function activeRealmId(\\PDO $pdo): int
    {
        $configured = trim((string) Env::get('GAME_REALM_ID', ''));
        if ($configured !== '' && ctype_digit($configured)) {
            return (int) $configured;
        }

        try {
            $realmId = $pdo->query('SELECT id FROM realmlist ORDER BY id ASC LIMIT 1')->fetchColumn();
            if ($realmId !== false && $realmId !== null && (int) $realmId >= 0) {
                return (int) $realmId;
            }
        } catch (\\Throwable $error) {
            error_log('[auth:realm-id] ' . $error->getMessage());
        }

        // Keep the traditional single-realm default if realmlist is not readable.
        return 1;
    }

    public function gmLevel(int $accountId): int
    {
        $pdo = Database::connection('auth');
        $columns = \Yaniel\Core\GameCoreSchema::accountAccessColumns($pdo);
        $q = chr(96);
        $accountColumn = $q . $columns['account'] . $q;
        $levelColumn = $q . $columns['level'] . $q;
        $activeRealmId = $columns['realm'] !== null ? $this->activeRealmId($pdo) : null;
        $realmWhere = $activeRealmId !== null ? ' AND ' . $q . $columns['realm'] . $q . ' IN (-1,' . $activeRealmId . ')' : '';
        $stmt = $pdo->prepare("SELECT COALESCE(MAX({$levelColumn}),0) FROM account_access WHERE {$accountColumn} = ?{$realmWhere}");
        $stmt->execute([$accountId]);
        return (int) $stmt->fetchColumn();
    }
    public function listUsers(string $search = '', int $limit = 25, int $offset = 0): array
    {
        $pdo = Database::connection('auth');
        $access = \Yaniel\Core\GameCoreSchema::accountAccessColumns($pdo);
        $q = chr(96);
        $accountColumn = $q . $access['account'] . $q;
        $levelColumn = $q . $access['level'] . $q;
        $activeRealmId = $access['realm'] !== null ? $this->activeRealmId($pdo) : null;
        $accessRealmWhere = $activeRealmId !== null
            ? ' WHERE ' . $q . $access['realm'] . $q . ' IN (-1,' . $activeRealmId . ')'
            : '';

        // Aggregate access separately so ONLY_FULL_GROUP_BY installations work
        // and the ban join cannot multiply account rows.
        $accessJoin = 'LEFT JOIN (SELECT ' . $accountColumn . ' AS account_id, MAX(' . $levelColumn . ') AS gmlevel'
            . ' FROM account_access' . $accessRealmWhere . ' GROUP BY ' . $accountColumn
            . ') ac ON ac.account_id = a.id';

        $banJoin = '';
        if (\Yaniel\Core\GameCoreSchema::hasTable($pdo, 'account_banned')) {
            $ban = \Yaniel\Core\GameCoreSchema::tableColumns($pdo, 'account_banned');
            $banAccount = $ban['id'] ?? $ban['accountid'] ?? null;
            if ($banAccount !== null) {
                $banWhere = [];
                if (isset($ban['active'])) $banWhere[] = $q . $ban['active'] . $q . ' = 1';
                if (isset($ban['unbandate'], $ban['bandate'])) {
                    $banWhere[] = '(' . $q . $ban['unbandate'] . $q . ' = 0 OR '
                        . $q . $ban['unbandate'] . $q . ' = ' . $q . $ban['bandate'] . $q
                        . ' OR ' . $q . $ban['unbandate'] . $q . ' > UNIX_TIMESTAMP())';
                }
                $banCondition = $banWhere ? ' WHERE ' . implode(' AND ', $banWhere) : '';
                $banJoin = ' LEFT JOIN (SELECT ' . $q . $banAccount . $q . ' AS ban_account, 1 AS banned'
                    . ' FROM account_banned' . $banCondition . ' GROUP BY ' . $q . $banAccount . $q
                    . ') ab ON ab.ban_account = a.id';
            }
        }

        $where = $search !== '' ? 'WHERE (a.username LIKE ? OR CAST(a.id AS CHAR) LIKE ?)' : '';
        $sql = 'SELECT a.id,a.username,a.locked,a.last_login,COALESCE(ac.gmlevel,0) AS gmlevel,'
            . 'COALESCE(ab.banned,0) AS banned,COALESCE(a.mutetime,0) AS mutetime,'
            . "COALESCE(a.mutereason,'') AS mutereason,COALESCE(a.muteby,'') AS muteby FROM account a "
            . $accessJoin . $banJoin . ' ' . $where
            . ' ORDER BY a.id DESC LIMIT ' . max(1, min(100, $limit))
            . ' OFFSET ' . max(0, $offset);
        $stmt = $pdo->prepare($sql);
        $needle = '%' . $search . '%';
        $stmt->execute($search !== '' ? [$needle, $needle] : []);
        return $stmt->fetchAll();
    }
}
