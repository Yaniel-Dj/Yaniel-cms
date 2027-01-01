<?php
declare(strict_types=1);
namespace Yaniel\\Models;
use Yaniel\\Core\\Database;
final class ShopRepository
{
    public function categories(): array
    {
        return Database::connection('shop')->query('SELECT id,nombre,slug FROM web_shop_categories ORDER BY id')->fetchAll();
    }

    /**
     * Read a bounded page of active products so a large catalogue never renders
     * every product and image in one response.
     */
    public function items(?int $categoryId = null, int $limit = 25, int $offset = 0): array
    {
        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);
        $sql = 'SELECT * FROM web_shop_items WHERE activo = 1';

        if ($categoryId !== null) {
            $stmt = Database::connection('shop')->prepare(
                $sql . ' AND categoria_id = ? ORDER BY id DESC LIMIT ' . $limit . ' OFFSET ' . $offset
            );
            $stmt->execute([$categoryId]);
            return $stmt->fetchAll();
        }

        return Database::connection('shop')
            ->query($sql . ' ORDER BY id DESC LIMIT ' . $limit . ' OFFSET ' . $offset)
            ->fetchAll();
    }

    public function item(int $id): ?array
    {
        $stmt=Database::connection('shop')->prepare('SELECT * FROM web_shop_items WHERE id=? AND activo=1 LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function purchaseHistory(int $accountId): array
    {
        $charDb = \\Yaniel\\Core\\Env::required('DB_CHARACTERS_DATABASE');
        if (!preg_match('/^[A-Za-z0-9_]+$/', $charDb)) {
            throw new \\RuntimeException('Nombre de base de datos no válido.');
        }
        $sql = 'SELECT p.id,p.character_guid,p.item_entry,p.cantidad,p.precio_pagado,p.estado,p.fecha_compra,c.name AS char_name,i.nombre AS item_nombre FROM web_shop_purchases p LEFT JOIN `'.$charDb.'`.characters c ON c.guid=p.character_guid LEFT JOIN web_shop_items i ON i.item_entry=p.item_entry WHERE p.account_id=? ORDER BY p.id DESC LIMIT 50';
        $stmt=Database::connection('shop')->prepare($sql);
        $stmt->execute([$accountId]);
        return $stmt->fetchAll();
    }
}
