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

    /**
     * Return actual column names indexed by lowercase name. Table names are
     * internal constants supplied by the application, never request data.
     *
     * @return array<string,string>
     */
    public static function tableColumns(PDO $pdo, string $table): array
    {
        if (!preg_match('/^[a-z][a-z0-9_]*$/i', $table)) {
            throw new RuntimeException('Nombre de tabla no válido.');
        }
        $columns = $pdo->query('SHOW COLUMNS FROM `' . $table . '`')->fetchAll(PDO::FETCH_COLUMN);
        $map = [];
        foreach ($columns as $column) {
            $map[strtolower((string) $column)] = (string) $column;
        }
        return $map;
    }

    public static function hasTable(PDO $pdo, string $table): bool
    {
        if (!preg_match('/^[a-z][a-z0-9_]*$/i', $table)) return false;
        $stmt = $pdo->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ? LIMIT 1');
        $stmt->execute([$table]);
        return (bool) $stmt->fetchColumn();
    }

    /** @return array{account:string,level:string,realm:?string} */
    public static function accountAccessColumns(PDO $pdo): array
    {
        $map = self::tableColumns($pdo, 'account_access');
        $account = $map['id'] ?? $map['accountid'] ?? null;
        $level = $map['gmlevel'] ?? $map['securitylevel'] ?? null;
        $realm = $map['realmid'] ?? null;
        if ($account === null || $level === null) {
            throw new RuntimeException('La tabla account_access no coincide con un esquema AzerothCore o TrinityCore LK compatible.');
        }

        return ['account' => $account, 'level' => $level, 'realm' => $realm];
    }
}
