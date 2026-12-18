<?php
declare(strict_types=1);
namespace Yaniel\Models;
use Yaniel\Core\Database;
final class AccountRepository
{
    public function findByUsername(string $username): ?array
    {
        $stmt = Database::connection('auth')->prepare('SELECT id, username, salt, verifier, locked, expansion FROM account WHERE username = ? LIMIT 1');
        $stmt->execute([strtoupper($username)]);
        return $stmt->fetch() ?: null;
    }
    public function findById(int $id): ?array
    {
        $stmt = Database::connection('auth')->prepare('SELECT id, username, salt, verifier FROM account WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }
    public function updateVerifier(int $id, string $salt, string $verifier): void
    {
        $stmt = Database::connection('auth')->prepare('UPDATE account SET salt = ?, verifier = ? WHERE id = ?');
        $stmt->execute([$salt, $verifier, $id]);
        if ($stmt->rowCount() !== 1) throw new \RuntimeException('No se pudo actualizar la contraseña.');
    }
    public function create(string $username, string $salt, string $verifier, string $ip, int $expansion): int
    {
        $stmt = Database::connection('auth')->prepare("INSERT INTO account (username, salt, verifier, email, reg_mail, joindate, last_ip, expansion) VALUES (?, ?, ?, '', '', NOW(), ?, ?)");
        $stmt->execute([strtoupper($username), $salt, $verifier, $ip, $expansion]);
        return (int) Database::connection('auth')->lastInsertId();
    }
    public function gmLevel(int $accountId): int
    {
        $pdo = Database::connection('auth');
        $columns = \Yaniel\Core\GameCoreSchema::accountAccessColumns($pdo);
        $q = chr(96);
        $accountColumn = $q . $columns['account'] . $q;
        $levelColumn = $q . $columns['level'] . $q;
        $stmt = $pdo->prepare("SELECT COALESCE(MAX({$levelColumn}),0) FROM account_access WHERE {$accountColumn} = ?");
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
        $hasBanTable = (bool) $pdo->query("SHOW TABLES LIKE 'account_banned'")->fetchColumn();
        $banJoin = $hasBanTable ? "LEFT JOIN (SELECT id,MAX(bandate) AS bandate FROM account_banned WHERE active=1 AND (unbandate=0 OR unbandate=bandate OR unbandate>UNIX_TIMESTAMP()) GROUP BY id) ab ON ab.id=a.id" : '';
        $banColumn = $hasBanTable ? 'IF(ab.id IS NULL,0,1)' : '0';
        $where = $search !== '' ? 'WHERE a.username LIKE ? OR CAST(a.id AS CHAR) LIKE ?' : '';
        $sql = "SELECT a.id,a.username,a.locked,a.last_login,COALESCE(MAX(ac.{$levelColumn}),0) AS gmlevel,{$banColumn} AS banned FROM account a LEFT JOIN account_access ac ON ac.{$accountColumn}=a.id {$banJoin} {$where} GROUP BY a.id ORDER BY a.id DESC LIMIT " . max(1,min(100,$limit)) . ' OFFSET ' . max(0,$offset);
        $stmt = $pdo->prepare($sql);
        $needle = '%' . $search . '%';
        $stmt->execute($search !== '' ? [$needle,$needle] : []);
        return $stmt->fetchAll();
    }
}
