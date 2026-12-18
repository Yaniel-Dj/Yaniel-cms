<?php
declare(strict_types=1);
namespace Yaniel\Models;
use Yaniel\Core\Database;

final class CharacterRepository
{
    public function forAccount(int $accountId): array
    {
        $stmt = Database::connection('characters')->prepare('SELECT guid, name, race, class, gender, level, money, totaltime, totalKills, online FROM characters WHERE account = ? ORDER BY level DESC, name ASC');
        $stmt->execute([$accountId]);
        return $stmt->fetchAll();
    }

    public function owned(int $guid, int $accountId, bool $lock = false): ?array
    {
        $sql = 'SELECT guid, name, level, money, online FROM characters WHERE guid = ? AND account = ? LIMIT 1' . ($lock ? ' FOR UPDATE' : '');
        $stmt = Database::connection('characters')->prepare($sql);
        $stmt->execute([$guid, $accountId]);
        return $stmt->fetch() ?: null;
    }

    public function debit(int $guid, int $accountId, int $amount): bool
    {
        if ($amount <= 0) return false;
        $stmt = Database::connection('characters')->prepare('UPDATE characters SET money = money - ? WHERE guid = ? AND account = ? AND money >= ? AND online = 0');
        $stmt->execute([$amount, $guid, $accountId, $amount]);
        return $stmt->rowCount() === 1;
    }

    public function credit(int $guid, int $accountId, int $amount): bool
    {
        if ($amount <= 0) return false;
        $stmt = Database::connection('characters')->prepare('UPDATE characters SET money = money + ? WHERE guid = ? AND account = ? AND money <= 4294967295 - ?');
        $stmt->execute([$amount, $guid, $accountId, $amount]);
        return $stmt->rowCount() === 1;
    }

    public function refund(int $guid, int $amount, ?int $accountId = null): bool
    {
        if ($guid <= 0 || $amount <= 0) return false;
        if ($accountId !== null) {
            $stmt = Database::connection('characters')->prepare('UPDATE characters SET money = money + ? WHERE guid = ? AND account = ? AND money <= 4294967295 - ?');
            $stmt->execute([$amount, $guid, $accountId, $amount]);
        } else {
            $stmt = Database::connection('characters')->prepare('UPDATE characters SET money = money + ? WHERE guid = ? AND money <= 4294967295 - ?');
            $stmt->execute([$amount, $guid, $amount]);
        }
        return $stmt->rowCount() === 1;
    }

    /** Search characters in the GM panel and expose their current ban state. */
    public function searchForModeration(string $search = '', int $limit = 100): array
    {
        $charDb = Database::connection('characters');
        $limit = max(1, min(200, $limit));
        $matchedAccounts = [];
        $auth = null;
        if ($search !== '') {
            $auth = Database::connection('auth');
            $userStmt = $auth->prepare('SELECT id,username FROM account WHERE username LIKE ? OR CAST(id AS CHAR) LIKE ? LIMIT 100');
            $needle = '%' . $search . '%';
            $userStmt->execute([$needle, $needle]);
            foreach ($userStmt->fetchAll() as $account) $matchedAccounts[(int)$account['id']] = (string)$account['username'];
        }

        if ($search !== '' && $matchedAccounts) {
            $accountIds = array_keys($matchedAccounts);
            $placeholders = implode(',', array_fill(0, count($accountIds), '?'));
            $stmt = $charDb->prepare("SELECT guid,name,account,level,race,class,gender FROM characters WHERE name LIKE ? OR account IN ({$placeholders}) ORDER BY guid DESC LIMIT {$limit}");
            $stmt->execute(array_merge(['%' . $search . '%'], $accountIds));
        } elseif ($search !== '') {
            $stmt = $charDb->prepare('SELECT guid,name,account,level,race,class,gender FROM characters WHERE name LIKE ? ORDER BY guid DESC LIMIT ' . $limit);
            $stmt->execute(['%' . $search . '%']);
        } else {
            $stmt = $charDb->query('SELECT guid,name,account,level,race,class,gender FROM characters ORDER BY guid DESC LIMIT ' . $limit);
        }
        $characters = $stmt->fetchAll();
        if (!$characters) return [];

        $accountIds = array_values(array_unique(array_map(static fn(array $row): int => (int)$row['account'], $characters)));
        if ($accountIds) {
            $placeholders = implode(',', array_fill(0, count($accountIds), '?'));
            $accountStmt = ($auth ?? Database::connection('auth'))->prepare("SELECT id,username FROM account WHERE id IN ({$placeholders})");
            $accountStmt->execute($accountIds);
            foreach ($accountStmt->fetchAll() as $row) $matchedAccounts[(int)$row['id']] = (string)$row['username'];
        }

        $bannedGuids = [];
        if ($charDb->query("SHOW TABLES LIKE 'character_banned'")->fetchColumn()) {
            $guids = array_values(array_unique(array_map(static fn(array $row): int => (int)$row['guid'], $characters)));
            $placeholders = implode(',', array_fill(0, count($guids), '?'));
            $banStmt = $charDb->prepare("SELECT guid FROM character_banned WHERE active=1 AND (unbandate=0 OR unbandate=bandate OR unbandate>UNIX_TIMESTAMP()) AND guid IN ({$placeholders}) GROUP BY guid");
            $banStmt->execute($guids);
            foreach ($banStmt->fetchAll() as $row) $bannedGuids[(int)$row['guid']] = true;
        }

        foreach ($characters as &$character) {
            $character['username'] = $matchedAccounts[(int)$character['account']] ?? ('Cuenta #' . (int)$character['account']);
            $character['character_banned'] = isset($bannedGuids[(int)$character['guid']]) ? 1 : 0;
        }
        unset($character);
        return $characters;
    }

    public function factionCounts(): array
    {
        $sql = 'SELECT SUM(race IN (1,3,4,7,11)) AS alliance_total, SUM(race IN (2,5,6,8,10)) AS horde_total, SUM(online=1 AND race IN (1,3,4,7,11)) AS alliance_online, SUM(online=1 AND race IN (2,5,6,8,10)) AS horde_online FROM characters';
        $row = Database::connection('characters')->query($sql)->fetch() ?: [];
        return ['alliance_total'=>(int)($row['alliance_total']??0),'horde_total'=>(int)($row['horde_total']??0),'alliance_online'=>(int)($row['alliance_online']??0),'horde_online'=>(int)($row['horde_online']??0)];
    }

    public function rankings(string $metric, int $limit = 50): array
    {
        $columns = ['level'=>'level','gold'=>'money','time'=>'totaltime','pvp'=>'totalKills'];
        $column = $columns[$metric] ?? 'level';
        // The metric comes only from the whitelist above; name is a stable tie-breaker.
        $sql = "SELECT guid,name,level,race,class,gender,money,totaltime,totalKills,online FROM characters WHERE level >= 1 ORDER BY {$column} DESC, name ASC LIMIT " . max(1,min(100,$limit));
        return Database::connection('characters')->query($sql)->fetchAll();
    }

    public function guildTop(int $limit = 2): array
    {
        return Database::connection('characters')->query('SELECT g.name,COUNT(gm.guid) AS members FROM guild g LEFT JOIN guild_member gm ON g.guildid=gm.guildid GROUP BY g.guildid ORDER BY members DESC LIMIT ' . max(1,min(10,$limit)))->fetchAll();
    }

    public function topArena(int $limit = 2): array
    {
        $pdo = Database::connection('characters');
        $limit = max(1, min(10, $limit));

        // AzerothCore provides character_arena_stats. TrinityCore LK stores
        // personal ratings in arena_team_member and team metadata in arena_team.
        if ($pdo->query("SHOW TABLES LIKE 'character_arena_stats'")->fetchColumn()) {
            return $pdo->query(
                'SELECT c.name,c.race,c.class,c.gender,a.matchmakerRating
                 FROM character_arena_stats a
                 JOIN characters c ON c.guid=a.guid
                 WHERE a.slot=0
                 ORDER BY a.matchmakerRating DESC
                 LIMIT ' . $limit
            )->fetchAll();
        }

        return $pdo->query(
            'SELECT c.name,c.race,c.class,c.gender,atm.personalRating AS matchmakerRating
             FROM arena_team_member atm
             JOIN arena_team at ON at.arenaTeamId=atm.arenaTeamId
             JOIN characters c ON c.guid=atm.guid
             WHERE atm.personalRating > 0
             ORDER BY atm.personalRating DESC, at.rating DESC, c.name ASC
             LIMIT ' . $limit
        )->fetchAll();
    }

    public function classStats(): array
    {
        return Database::connection('characters')->query('SELECT class,COUNT(*) AS quantity FROM characters GROUP BY class ORDER BY quantity DESC')->fetchAll();
    }

    public function newest(int $limit = 5): array
    {
        $pdo = Database::connection('characters');
        $limit = max(1, min(20, $limit));
        $hasCreationDate = (bool) $pdo->query("SHOW COLUMNS FROM characters LIKE 'creation_date'")->fetchColumn();
        // AzerothCore exposes creation_date. TrinityCore LK uses monotonically
        // assigned character GUIDs and does not include that column in its base schema.
        $orderBy = $hasCreationDate ? 'creation_date DESC, guid DESC' : 'guid DESC';
        return $pdo->query('SELECT guid,name,race,class,gender,level FROM characters ORDER BY ' . $orderBy . ' LIMIT ' . $limit)->fetchAll();
    }
}
