<?php
declare(strict_types=1);
namespace Yaniel\Models;
use Yaniel\Core\Database;
final class RaffleRepository
{
    public function active(): ?array
    {
        $stmt = Database::connection('shop')->prepare(
            "SELECT * FROM web_rifas
             WHERE estado = 'activa' AND fecha_fin > ?
             ORDER BY id DESC LIMIT 1"
        );
        $stmt->execute([date('Y-m-d H:i:s')]);
        return $stmt->fetch() ?: null;
    }

    /** Match the original cuenta.php lookup: latest row marked active, while the page timer shows whether it has expired. */
    public function activeForAccountPage(): ?array
    {
        $stmt = Database::connection('shop')->query("SELECT * FROM web_rifas WHERE estado='activa' ORDER BY id DESC LIMIT 1");
        return $stmt->fetch() ?: null;
    }
    public function latestFinalized(): ?array
    {
        $stmt = Database::connection('shop')->query(
            "SELECT * FROM web_rifas WHERE estado = 'finalizada' ORDER BY id DESC LIMIT 1"
        );
        return $stmt->fetch() ?: null;
    }

    public function participants(int $raffleId): array
    {
        $stmt=Database::connection('shop')->prepare('SELECT character_name,SUM(cantidad) AS total_boletos FROM web_rifas_boletos WHERE rifa_id=? GROUP BY character_name ORDER BY total_boletos DESC');
        $stmt->execute([$raffleId]); return $stmt->fetchAll();
    }
    public function history(int $accountId): array
    {
        $stmt=Database::connection('shop')->prepare('SELECT b.*,r.item_nombre FROM web_rifas_boletos b JOIN web_rifas r ON r.id=b.rifa_id WHERE b.account_id=? ORDER BY b.id DESC LIMIT 30');
        $stmt->execute([$accountId]); return $stmt->fetchAll();
    }
}
