<?php
declare(strict_types=1);

namespace Yaniel\Core;

use PDO;
use RuntimeException;

/**
 * Detects the small schema differences between supported WotLK cores.
 * Identifiers are read from SHOW COLUMNS and never accepted from user input.
 */
final class GameCoreSchema
{
    public static function name(): string
    {
        $core = strtolower(trim((string) Env::get('GAME_CORE', 'azerothcore')));
        if (!in_array($core, ['azerothcore', 'trinitycore'], true)) {
            throw new RuntimeException('El emulador configurado no es compatible.');
        }
        return $core;
    }

    /** @return array{account:string,level:string,realm:?string} */
    public static function accountAccessColumns(PDO $pdo): array
    {
        $columns = $pdo->query('SHOW COLUMNS FROM account_access')->fetchAll(PDO::FETCH_COLUMN);
        $map = [];
        foreach ($columns as $column) {
            $map[strtolower((string) $column)] = (string) $column;
        }

        $account = $map['id'] ?? $map['accountid'] ?? null;
        $level = $map['gmlevel'] ?? $map['securitylevel'] ?? null;
        $realm = $map['realmid'] ?? null;
        if ($account === null || $level === null) {
            throw new RuntimeException('La tabla account_access no coincide con un esquema AzerothCore o TrinityCore LK compatible.');
        }

        return ['account' => $account, 'level' => $level, 'realm' => $realm];
    }
}
