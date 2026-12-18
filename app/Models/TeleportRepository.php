<?php
declare(strict_types=1);
namespace Yaniel\Models;
use Yaniel\Core\Database;

final class TeleportRepository
{
    public function activeDestinations(): array
    {
        return Database::connection('shop')->query(
            'SELECT id,name_es,name_en,slug,map_id,position_x,position_y,position_z,orientation,price_copper,faction,sort_order
             FROM web_teleport_destinations WHERE active=1 ORDER BY sort_order ASC,name_es ASC'
        )->fetchAll();
    }

    public function destination(int $id): ?array
    {
        $stmt=Database::connection('shop')->prepare('SELECT * FROM web_teleport_destinations WHERE id=? AND active=1 LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function record(int $accountId,int $guid,string $characterName,array $destination,int $price): void
    {
        $stmt=Database::connection('shop')->prepare(
            'INSERT INTO web_teleport_orders (account_id,character_guid,character_name,destination_id,destination_name,price_copper,map_id,created_at)
             VALUES (?,?,?,?,?,?,?,NOW())'
        );
        $stmt->execute([$accountId,$guid,$characterName,(int)$destination['id'],(string)$destination['name_es'],$price,(int)$destination['map_id']]);
    }
}
