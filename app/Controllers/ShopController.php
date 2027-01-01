<?php
declare(strict_types=1);

namespace Yaniel\Controllers;

use Throwable;
use Yaniel\Core\{Auth, Database, Flash, Guard, Http, View};
use Yaniel\Models\{CharacterRepository, ShopRepository};
use Yaniel\Services\ShopPurchaseService;

final class ShopController
{
    public function index(): void
    {
        Guard::login();

        $repo = new ShopRepository();
        $categories = [];
        $items = [];
        $characters = [];
        $selected = (string) ($_GET['cat'] ?? 'all');
        $categoryId = null;
        $shopConnectionFailed = false;
        $shopError = '';
        $shopWarning = '';

        try {
            $categories = $repo->categories();
            if ($selected !== 'all') {
                $pdo = Database::connection('shop');
                $stmt = $pdo->prepare('SELECT id FROM web_shop_categories WHERE slug = ? LIMIT 1');
                $stmt->execute([$selected]);
                $found = $stmt->fetchColumn();
                if ($found !== false) {
                    $categoryId = (int) $found;
                }
            }
        } catch (Throwable $error) {
            $shopConnectionFailed = Database::isConnectionFailure($error);
            error_log('[shop:categories] ' . $error->getMessage());
            // Continue after schema/query errors, but never retry a failed DB connection.
            $categoryId = null;
            if ($shopConnectionFailed) {
                $shopError = 'No se pudo conectar con la base de datos de la tienda. Comprueba DB_SHOP_DATABASE y la conexión MySQL.';
            } else {
                $shopWarning = 'No se pudieron cargar las categorías; se intentará mostrar el catálogo completo.';
            }
        }

        if (!$shopConnectionFailed) {
            try {
                $items = $repo->items($categoryId);
            } catch (Throwable $error) {
                $shopConnectionFailed = Database::isConnectionFailure($error);
                error_log('[shop:items] ' . $error->getMessage());
                $shopError = $this->shopItemsError($error);
            }
        }

        try {
            $characters = (new CharacterRepository())->forAccount((int) Auth::id());
        } catch (Throwable $error) {
            error_log('[shop:characters] ' . $error->getMessage());
        }

        View::render('shop/index', [
            'pageTitle' => 'Tienda',
            'categories' => $categories,
            'items' => $items,
            'characters' => $characters,
            'selectedCategory' => $selected,
            'shopError' => $shopError,
            'shopWarning' => $shopWarning,
            'flash' => Flash::take(),
            'operationKey' => bin2hex(random_bytes(24)),
        ]);
    }

    private function shopItemsError(Throwable $error): string
    {
        if ($error instanceof \RuntimeException
            && str_contains($error->getMessage(), 'web_shop_items')) {
            return $error->getMessage();
        }

        $driverCode = 0;
        for ($current = $error; $current !== null; $current = $current->getPrevious()) {
            if ($current instanceof \PDOException) {
                $driverCode = (int) ($current->errorInfo[1] ?? 0);
                break;
            }
        }

        return match ($driverCode) {
            1146 => 'No existe la tabla web_shop_items en la base indicada por DB_SHOP_DATABASE. Ejecuta database/migrations/002_shop_runtime.sql en esa base.',
            1054 => 'La tabla web_shop_items tiene una estructura incompatible. Comprueba que incluya id, item_entry, nombre y precio.',
            1142, 1143 => 'El usuario MySQL no tiene permiso SELECT sobre web_shop_items. Revisa los permisos de DB_USERNAME.',
            1044, 1045 => 'MySQL rechazó el acceso a la base de datos de la tienda. Revisa DB_SHOP_DATABASE, DB_USERNAME y sus permisos.',
            default => Database::isConnectionFailure($error)
                ? 'No se pudo conectar con la base de datos de la tienda. Comprueba DB_SHOP_DATABASE y la conexión MySQL.'
                : 'Falló la consulta del catálogo. Revisa el registro PHP [shop:items] para ver el error SQL concreto.',
        };
    }

    public function purchase(): void
    {
        Guard::login();
        Guard::post();

        $guid = (int) ($_POST['character_guid'] ?? 0);
        $item = (int) ($_POST['item_id'] ?? 0);
        $key = (string) ($_POST['_operation'] ?? '');

        [$ok, $message] = (new ShopPurchaseService())->buy((int) Auth::id(), $guid, $item, $key);
        Flash::set($ok ? 'success' : 'error', $message);
        Http::redirect('/tienda');
    }
}
