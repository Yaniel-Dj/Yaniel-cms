<?php
declare(strict_types=1);
namespace Yaniel\Models;
use Yaniel\Core\Database;
final class ShopRepository
{
    /** @var array<string, bool>|null */
    private ?array $itemColumnsCache = null;

    public function categories(): array
    {
        return Database::connection('shop')->query('SELECT id,nombre,slug FROM web_shop_categories ORDER BY id')->fetchAll();
    }

    public function items(?int $categoryId = null): array
    {
        $columns = $this->itemColumns();
        $conditions = [];
        $parameters = [];

        // These fields are optional on older shop installations. Apply them
        // when available rather than making the whole catalogue fail to load.
        if (isset($columns['activo'])) {
            $conditions[] = 'activo = 1';
        } elseif (isset($columns['active'])) {
            $conditions[] = 'active = 1';
        }

        $categoryColumn = isset($columns['categoria_id'])
            ? 'categoria_id'
            : (isset($columns['category_id']) ? 'category_id' : null);
        if ($categoryId !== null && $categoryColumn !== null) {
            $conditions[] = $categoryColumn . ' = ?';
            $parameters[] = $categoryId;
        }

        $sql = 'SELECT * FROM web_shop_items'
            . ($conditions !== [] ? ' WHERE ' . implode(' AND ', $conditions) : '')
            . ' ORDER BY id DESC';
        $statement = Database::connection('shop')->prepare($sql);
        $statement->execute($parameters);
        return $statement->fetchAll();
    }

    public function item(int $id): ?array
    {
        $columns = $this->itemColumns();
        $conditions = ['id = ?'];
        if (isset($columns['activo'])) {
            $conditions[] = 'activo = 1';
        } elseif (isset($columns['active'])) {
            $conditions[] = 'active = 1';
        }

        $statement = Database::connection('shop')->prepare(
            'SELECT * FROM web_shop_items WHERE ' . implode(' AND ', $conditions) . ' LIMIT 1'
        );
        $statement->execute([$id]);
        return $statement->fetch() ?: null;
    }

    /**
     * Read the real shop table structure once per repository instance.
     *
     * @return array<string, bool>
     */
    private function itemColumns(): array
    {
        if ($this->itemColumnsCache !== null) {
            return $this->itemColumnsCache;
        }

        $rows = Database::connection('shop')
            ->query('SHOW COLUMNS FROM web_shop_items')
            ->fetchAll();

        $columns = [];
        foreach ($rows as $row) {
            $field = (string) ($row['Field'] ?? '');
            if ($field !== '') {
                $columns[$field] = true;
            }
        }

        $required = ['id', 'item_entry', 'nombre', 'precio'];
        $missing = array_values(array_diff($required, array_keys($columns)));
        if ($missing !== []) {
            throw new \RuntimeException(
                'La tabla web_shop_items no tiene los campos obligatorios: ' . implode(', ', $missing)
                . '. Comprueba la migración database/migrations/002_shop_runtime.sql.'
            );
        }

        $this->itemColumnsCache = $columns;
        return $columns;
    }

    public function purchaseHistory(int $accountId): array
    {
        $charDb = \Yaniel\Core\Env::required('DB_CHARACTERS_DATABASE');
        if (!preg_match('/^[A-Za-z0-9_]+$/', $charDb)) {
            throw new \RuntimeException('Nombre de base de datos no válido.');
        }
        $sql = 'SELECT p.id,p.character_guid,p.item_entry,p.cantidad,p.precio_pagado,p.estado,p.fecha_compra,c.name AS char_name,i.nombre AS item_nombre FROM web_shop_purchases p LEFT JOIN `'.$charDb.'`.characters c ON c.guid=p.character_guid LEFT JOIN web_shop_items i ON i.item_entry=p.item_entry WHERE p.account_id=? ORDER BY p.id DESC LIMIT 50';
        $stmt=Database::connection('shop')->prepare($sql);
        $stmt->execute([$accountId]);
        return $stmt->fetchAll();
    }
}
