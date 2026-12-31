<?php
declare(strict_types=1);
namespace Yaniel\Models;
use Yaniel\Core\{Database, GameCoreSchema};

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
        $stmt = Database::connection('characters')->prepare('UPDATE characters SET money = money + ? WHERE guid = ? AND account = ? AND online = 0 AND money <= 4294967295 - ?');
        $stmt->execute([$amount, $guid, $accountId, $amount]);
        return $stmt->rowCount() === 1;
    }

    public function refund(int $guid, int $amount, ?int $accountId = null): bool
    {
        if ($guid <= 0 || $amount <= 0) return false;
        if ($accountId !== null) {
            $stmt = Database::connection('characters')->prepare('UPDATE characters SET money = money + ? WHERE guid = ? AND account = ? AND online = 0 AND money <= 4294967295 - ?');
            $stmt->execute([$amount, $guid, $accountId, $amount]);
        } else {
            $stmt = Database::connection('characters')->prepare('UPDATE characters SET money = money + ? WHERE guid = ? AND online = 0 AND money <= 4294967295 - ?');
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

    /** Faction population; configured bot accounts are excluded from online counts only. */
    public function factionCounts(array $excludedAccountIds = []): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $excludedAccountIds), static fn(int $id): bool => $id > 0)));
        $exclude = $ids !== [] ? ' AND account NOT IN (' . implode(',', array_fill(0, count($ids), '?')) . ')' : '';
        $sql = 'SELECT SUM(race IN (1,3,4,7,11)) AS alliance_total,
                       SUM(race IN (2,5,6,8,10)) AS horde_total,
                       SUM(online=1 AND race IN (1,3,4,7,11)' . $exclude . ') AS alliance_online,
                       SUM(online=1 AND race IN (2,5,6,8,10)' . $exclude . ') AS horde_online
                FROM characters';
        $stmt = Database::connection('characters')->prepare($sql);
        $stmt->execute(array_merge($ids, $ids));
        $row = $stmt->fetch() ?: [];
        return ['alliance_total'=>(int)($row['alliance_total']??0),'horde_total'=>(int)($row['horde_total']??0),'alliance_online'=>(int)($row['alliance_online']??0),'horde_online'=>(int)($row['horde_online']??0)];
    }

    public function rankings(string $metric, int $limit = 50): array
    {
        $arenaSlots = ['arena2' => 0, 'arena3' => 1, 'arena5' => 2];
        if (array_key_exists($metric, $arenaSlots)) return $this->topArenaBracket($arenaSlots[$metric], $limit);

        $columns = ['level'=>'level','gold'=>'money','time'=>'totaltime','pvp'=>'totalKills'];
        $column = $columns[$metric] ?? 'level';
        $sql = "SELECT guid,name,level,race,class,gender,money,totaltime,totalKills,online
                FROM characters WHERE level >= 1
                ORDER BY {$column} DESC, name ASC
                LIMIT " . max(1, min(100, $limit));
        return Database::connection('characters')->query($sql)->fetchAll();
    }

    /** Top guilds with leader, activity, average level and faction composition. */
    public function guildTop(int $limit = 5): array
    {
        $pdo = Database::connection('characters');
        if (!GameCoreSchema::hasTable($pdo, 'guild') || !GameCoreSchema::hasTable($pdo, 'guild_member')) return [];
        $guildColumns = GameCoreSchema::tableColumns($pdo, 'guild');
        $hasLeader = isset($guildColumns['leaderguid']);
        $leaderSelect = $hasLeader ? 'leader.name AS leader_name' : "'' AS leader_name";
        $leaderJoin = $hasLeader ? ' LEFT JOIN characters leader ON leader.guid = g.leaderguid' : '';
        $groupLeader = $hasLeader ? ', leader.name' : '';
        $sql = "SELECT g.guildid,g.name,{$leaderSelect},
                       COUNT(c.guid) AS members,
                       COALESCE(SUM(c.online = 1),0) AS online_members,
                       COALESCE(ROUND(AVG(c.level)),0) AS average_level,
                       COALESCE(MAX(c.level),0) AS top_level,
                       COALESCE(SUM(c.race IN (1,3,4,7,11)),0) AS alliance_members,
                       COALESCE(SUM(c.race IN (2,5,6,8,10)),0) AS horde_members
                FROM guild g
                LEFT JOIN guild_member gm ON gm.guildid = g.guildid
                LEFT JOIN characters c ON c.guid = gm.guid
                {$leaderJoin}
                GROUP BY g.guildid,g.name{$groupLeader}
                HAVING COUNT(c.guid) > 0
                ORDER BY members DESC,online_members DESC,g.name ASC
                LIMIT " . max(1, min(10, $limit));
        return $pdo->query($sql)->fetchAll();
    }

    /**
     * Validate the game-core guild tables before running public directory queries.
     * AzerothCore and TrinityCore LK share the guild/guild_member layout.
     */
    private function guildSchema(): ?array
    {
        $pdo = Database::connection('characters');
        if (!GameCoreSchema::hasTable($pdo, 'guild') || !GameCoreSchema::hasTable($pdo, 'guild_member')) {
            return null;
        }

        $guildColumns = GameCoreSchema::tableColumns($pdo, 'guild');
        $memberColumns = GameCoreSchema::tableColumns($pdo, 'guild_member');
        foreach (['guildid', 'name'] as $required) {
            if (!isset($guildColumns[$required])) return null;
        }
        foreach (['guildid', 'guid'] as $required) {
            if (!isset($memberColumns[$required])) return null;
        }

        return ['pdo' => $pdo, 'guild' => $guildColumns, 'members' => $memberColumns];
    }

    /** Count every guild, including empty guilds, with an optional name filter. */
    public function guildDirectoryCount(string $search = ''): int
    {
        $schema = $this->guildSchema();
        if ($schema === null) return 0;

        if ($search === '') {
            return (int) $schema['pdo']->query('SELECT COUNT(*) FROM guild')->fetchColumn();
        }

        $stmt = $schema['pdo']->prepare('SELECT COUNT(*) FROM guild WHERE name LIKE ?');
        $stmt->execute(['%' . $search . '%']);
        return (int) $stmt->fetchColumn();
    }

    /** Paginated public guild directory, ordered by roster size and activity. */
    public function guildDirectory(string $search = '', int $offset = 0, int $limit = 24): array
    {
        $schema = $this->guildSchema();
        if ($schema === null) return [];

        $offset = max(0, $offset);
        $limit = max(1, min(100, $limit));
        $hasLeader = isset($schema['guild']['leaderguid']);
        $leaderSelect = $hasLeader
            ? 'leader.name AS leader_name,g.leaderguid AS leader_guid'
            : "'' AS leader_name,0 AS leader_guid";
        $leaderJoin = $hasLeader ? ' LEFT JOIN characters leader ON leader.guid = g.leaderguid' : '';
        $leaderGroup = $hasLeader ? ',g.leaderguid,leader.name' : '';
        $where = $search !== '' ? ' WHERE g.name LIKE ?' : '';

        $sql = "SELECT g.guildid AS guild_id,g.name AS guild_name,{$leaderSelect},
                       COUNT(c.guid) AS members,
                       COALESCE(SUM(c.online = 1),0) AS online_members,
                       COALESCE(ROUND(AVG(c.level)),0) AS average_level,
                       COALESCE(MAX(c.level),0) AS top_level,
                       COALESCE(SUM(c.race IN (1,3,4,7,11)),0) AS alliance_members,
                       COALESCE(SUM(c.race IN (2,5,6,8,10)),0) AS horde_members
                FROM guild g
                LEFT JOIN guild_member gm ON gm.guildid = g.guildid
                LEFT JOIN characters c ON c.guid = gm.guid
                {$leaderJoin}
                {$where}
                GROUP BY g.guildid,g.name{$leaderGroup}
                ORDER BY members DESC,online_members DESC,g.name ASC
                LIMIT {$offset},{$limit}";
        $stmt = $schema['pdo']->prepare($sql);
        if ($search !== '') $stmt->execute(['%' . $search . '%']);
        else $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Load one guild and its public summary for the detail page. */
    public function guildById(int $guildId): ?array
    {
        if ($guildId <= 0) return null;
        $schema = $this->guildSchema();
        if ($schema === null) return null;

        $hasLeader = isset($schema['guild']['leaderguid']);
        $leaderSelect = $hasLeader
            ? 'leader.name AS leader_name,g.leaderguid AS leader_guid'
            : "'' AS leader_name,0 AS leader_guid";
        $leaderJoin = $hasLeader ? ' LEFT JOIN characters leader ON leader.guid = g.leaderguid' : '';
        $guildInfo = isset($schema['guild']['info']) ? 'MAX(g.info)' : "''";
        $guildMotd = isset($schema['guild']['motd']) ? 'MAX(g.motd)' : "''";
        $guildCreated = isset($schema['guild']['createdate']) ? 'MAX(g.createdate)' : '0';
        $sql = "SELECT g.guildid AS guild_id,g.name AS guild_name,{$leaderSelect},
                       {$guildInfo} AS guild_info,{$guildMotd} AS guild_motd,{$guildCreated} AS created_at,
                       COUNT(c.guid) AS members,
                       COALESCE(SUM(c.online = 1),0) AS online_members,
                       COALESCE(ROUND(AVG(c.level)),0) AS average_level,
                       COALESCE(MAX(c.level),0) AS top_level,
                       COALESCE(SUM(c.race IN (1,3,4,7,11)),0) AS alliance_members,
                       COALESCE(SUM(c.race IN (2,5,6,8,10)),0) AS horde_members
                FROM guild g
                LEFT JOIN guild_member gm ON gm.guildid = g.guildid
                LEFT JOIN characters c ON c.guid = gm.guid
                {$leaderJoin}
                WHERE g.guildid = ?
                GROUP BY g.guildid,g.name" . ($hasLeader ? ',g.leaderguid,leader.name' : '') . "
                LIMIT 1";
        $stmt = $schema['pdo']->prepare($sql);
        $stmt->execute([$guildId]);
        return $stmt->fetch() ?: null;
    }

    /** Count the actual characters in a guild roster. */
    public function guildMemberCount(int $guildId): int
    {
        if ($guildId <= 0) return 0;
        $schema = $this->guildSchema();
        if ($schema === null) return 0;

        $stmt = $schema['pdo']->prepare(
            'SELECT COUNT(*) FROM guild_member gm
             INNER JOIN characters c ON c.guid = gm.guid
             WHERE gm.guildid = ?'
        );
        $stmt->execute([$guildId]);
        return (int) $stmt->fetchColumn();
    }

    /** Paginated roster for a selected guild; no account credentials are exposed. */
    public function guildMembers(int $guildId, int $offset = 0, int $limit = 50): array
    {
        if ($guildId <= 0) return [];
        $schema = $this->guildSchema();
        if ($schema === null) return [];

        $offset = max(0, $offset);
        $limit = max(1, min(100, $limit));
        $hasRank = isset($schema['members']['rank']);
        $hasRankTable = $hasRank && GameCoreSchema::hasTable($schema['pdo'], 'guild_rank');
        $rankColumns = $hasRankTable ? GameCoreSchema::tableColumns($schema['pdo'], 'guild_rank') : [];
        $canResolveRank = $hasRankTable && isset($rankColumns['guildid'], $rankColumns['rid'], $rankColumns['rname']);
        $rankSelect = $hasRank
            ? ($canResolveRank ? "gm.rank AS guild_rank_id,COALESCE(gr.rname,CASE gm.rank WHEN 0 THEN 'Maestro' WHEN 1 THEN 'Oficial' ELSE 'Miembro' END) AS guild_rank_name" : "gm.rank AS guild_rank_id,CASE gm.rank WHEN 0 THEN 'Maestro' WHEN 1 THEN 'Oficial' ELSE 'Miembro' END AS guild_rank_name")
            : "0 AS guild_rank_id,'Miembro' AS guild_rank_name";
        $rankJoin = $canResolveRank ? ' LEFT JOIN guild_rank gr ON gr.guildid = gm.guildid AND gr.rid = gm.rank' : '';
        $rankOrder = $hasRank ? 'gm.rank ASC,' : '';
        $stmt = $schema['pdo']->prepare(
            "SELECT c.guid,c.name,c.level,c.race,c.class,c.gender,c.online,{$rankSelect}
             FROM guild_member gm
             INNER JOIN characters c ON c.guid = gm.guid
             {$rankJoin}
             WHERE gm.guildid = ?
             ORDER BY {$rankOrder} c.level DESC,c.name ASC
             LIMIT {$offset},{$limit}"
        );
        $stmt->execute([$guildId]);
        return $stmt->fetchAll();
    }

    /** Arena player rankings: slot 0=2v2, 1=3v3, 2=5v5. */
    public function topArenaBracket(int $slot, int $limit = 5): array
    {
        $slot = max(0, min(2, $slot));
        $limit = max(1, min(20, $limit));
        $pdo = Database::connection('characters');
        if (GameCoreSchema::hasTable($pdo, 'character_arena_stats')) {
            $columns = GameCoreSchema::tableColumns($pdo, 'character_arena_stats');
            $ratingColumn = $columns['matchmakerrating'] ?? null;
            $maxColumn = $columns['maxmmr'] ?? null;
            if ($ratingColumn !== null && preg_match('/^[A-Za-z0-9_]+$/', $ratingColumn)) {
                $ratingSql = 'a.' . $ratingColumn;
                $maxSql = $maxColumn !== null && preg_match('/^[A-Za-z0-9_]+$/', $maxColumn) ? 'a.' . $maxColumn : 'NULL';
                $stmt = $pdo->prepare(
                    'SELECT c.guid,c.name,c.level,c.race,c.class,c.gender,c.online,' . $ratingSql . ' AS arenaRating,' . $maxSql . ' AS maxMMR
                     FROM character_arena_stats a
                     INNER JOIN characters c ON c.guid = a.guid
                     WHERE a.slot = ? AND ' . $ratingSql . ' > 0
                     ORDER BY arenaRating DESC,maxMMR DESC,c.name ASC
                     LIMIT ' . $limit
                );
                $stmt->execute([$slot]);
                $rows = $stmt->fetchAll();
                if ($rows !== []) return $rows;
            }
        }

        if (GameCoreSchema::hasTable($pdo, 'arena_team') && GameCoreSchema::hasTable($pdo, 'arena_team_member')) {
            $teamColumns = GameCoreSchema::tableColumns($pdo, 'arena_team');
            $memberColumns = GameCoreSchema::tableColumns($pdo, 'arena_team_member');
            if (!isset($teamColumns['arenateamid'], $teamColumns['type'], $teamColumns['rating'], $teamColumns['name'])
                || !isset($memberColumns['arenateamid'], $memberColumns['guid'], $memberColumns['personalrating'])) {
                return [];
            }
            $type = $slot === 0 ? 2 : ($slot === 1 ? 3 : 5);
            $seasonGamesColumn = $memberColumns['seasongames'] ?? null;
            $seasonGames = $seasonGamesColumn !== null && preg_match('/^[A-Za-z0-9_]+$/', $seasonGamesColumn) ? 'atm.' . $seasonGamesColumn : '0';
            $seasonWinsColumn = $memberColumns['seasonwins'] ?? null;
            $seasonWins = $seasonWinsColumn !== null && preg_match('/^[A-Za-z0-9_]+$/', $seasonWinsColumn) ? 'atm.' . $seasonWinsColumn : '0';
            $stmt = $pdo->prepare(
                'SELECT c.guid,c.name,c.level,c.race,c.class,c.gender,c.online,
                        atm.personalRating AS arenaRating,
                        at.rating AS teamRating,at.name AS arenaTeamName,at.type AS arenaType,
                        ' . $seasonGames . ' AS seasonGames,' . $seasonWins . ' AS seasonWins
                 FROM arena_team_member atm
                 INNER JOIN arena_team at ON at.arenaTeamId = atm.arenaTeamId
                 INNER JOIN characters c ON c.guid = atm.guid
                 WHERE at.type = ? AND atm.personalRating > 0
                 ORDER BY atm.personalRating DESC,at.rating DESC,c.name ASC
                 LIMIT ' . $limit
            );
            $stmt->execute([$type]);
            return $stmt->fetchAll();
        }
        return [];
    }

    /** Backwards-compatible shortcut for the 2v2 player leaderboard. */
    public function topArena(int $limit = 5): array
    {
        return $this->topArenaBracket(0, $limit);
    }

    /** Top arena teams with their season and weekly records. */
    public function topArenaTeams(int $teamType, int $limit = 5): array
    {
        if (!in_array($teamType, [2,3,5], true)) return [];
        $pdo = Database::connection('characters');
        if (!GameCoreSchema::hasTable($pdo, 'arena_team')) return [];
        $columns = GameCoreSchema::tableColumns($pdo, 'arena_team');
        foreach (['arenateamid','name','type','rating','captainguid','seasongames','seasonwins','weekgames','weekwins'] as $required) {
            if (!isset($columns[$required])) return [];
        }
        $memberCount = '0';
        $onlineCount = '0';
        if (GameCoreSchema::hasTable($pdo, 'arena_team_member')) {
            $memberCount = '(SELECT COUNT(*) FROM arena_team_member am WHERE am.arenaTeamId = at.arenaTeamId)';
            $onlineCount = '(SELECT COUNT(*) FROM arena_team_member am INNER JOIN characters mc ON mc.guid = am.guid WHERE am.arenaTeamId = at.arenaTeamId AND mc.online = 1)';
        }
        $sql = "SELECT at.arenaTeamId,at.name,at.type,at.rating,at.seasonGames,at.seasonWins,at.weekGames,at.weekWins,
                       captain.name AS captainName,{$memberCount} AS members,{$onlineCount} AS onlineMembers
                FROM arena_team at
                LEFT JOIN characters captain ON captain.guid = at.captainGuid
                WHERE at.type = ? AND at.rating > 0
                ORDER BY at.rating DESC,at.seasonWins DESC,at.seasonGames DESC,at.name ASC
                LIMIT " . max(1, min(20, $limit));
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$teamType]);
        return $stmt->fetchAll();
    }

    /** PvP counters available in the standard WotLK characters schema. */
    public function pvpSummary(): array
    {
        $pdo = Database::connection('characters');
        $row = $pdo->query(
            'SELECT COUNT(*) AS fighters,COALESCE(SUM(totalKills),0) AS totalKills,COALESCE(MAX(totalKills),0) AS bestKills
             FROM characters WHERE totalKills > 0'
        )->fetch() ?: [];
        $summary = [
            'fighters'=>(int) ($row['fighters'] ?? 0),
            'totalKills'=>(int) ($row['totalKills'] ?? 0),
            'bestKills'=>(int) ($row['bestKills'] ?? 0),
            'arenaTeams'=>0,'seasonGames'=>0,'seasonWins'=>0,
        ];
        if (GameCoreSchema::hasTable($pdo, 'arena_team')) {
            $columns = GameCoreSchema::tableColumns($pdo, 'arena_team');
            if (isset($columns['arenateamid'],$columns['seasongames'],$columns['seasonwins'])) {
                $arena = $pdo->query(
                    'SELECT COUNT(*) AS teams,COALESCE(SUM(seasonGames),0) AS games,COALESCE(SUM(seasonWins),0) AS wins FROM arena_team'
                )->fetch() ?: [];
                $summary['arenaTeams'] = (int) ($arena['teams'] ?? 0);
                $summary['seasonGames'] = (int) ($arena['games'] ?? 0);
                $summary['seasonWins'] = (int) ($arena['wins'] ?? 0);
            }
        }
        return $summary;
    }

    /** Every WotLK class, including empty classes, with percentage of population. */
    public function classStats(): array
    {
        $rows = Database::connection('characters')->query('SELECT class,COUNT(*) AS quantity FROM characters GROUP BY class')->fetchAll();
        $counts = [];
        $total = 0;
        foreach ($rows as $row) {
            $id = (int) ($row['class'] ?? 0);
            if ($id <= 0) continue;
            $quantity = (int) ($row['quantity'] ?? 0);
            $counts[$id] = $quantity;
            $total += $quantity;
        }
        $stats = [];
        foreach ([1,2,3,4,5,6,7,8,9,11] as $id) {
            $quantity = $counts[$id] ?? 0;
            $stats[] = [
                'class'=>$id,
                'quantity'=>$quantity,
                'percentage'=>$total > 0 ? round(($quantity / $total) * 100, 1) : 0.0,
            ];
        }
        usort($stats, static fn(array $a,array $b): int => ($b['quantity'] <=> $a['quantity']) ?: ($a['class'] <=> $b['class']));
        return $stats;
    }

    /** Most recently created characters; TrinityCore LK falls back to GUID order. */
    public function newest(int $limit = 8): array
    {
        $pdo = Database::connection('characters');
        $limit = max(1, min(20, $limit));
        $columns = GameCoreSchema::tableColumns($pdo, 'characters');
        $dateColumn = $columns['creation_date'] ?? null;
        $dateSelect = $dateColumn !== null && preg_match('/^[A-Za-z0-9_]+$/', $dateColumn) ? $dateColumn . ' AS creation_date' : 'NULL AS creation_date';
        $orderBy = $dateColumn !== null ? $dateColumn . ' DESC,guid DESC' : 'guid DESC';
        return $pdo->query(
            'SELECT guid,name,race,class,gender,level,online,' . $dateSelect . '
             FROM characters ORDER BY ' . $orderBy . ' LIMIT ' . $limit
        )->fetchAll();
    }
}
