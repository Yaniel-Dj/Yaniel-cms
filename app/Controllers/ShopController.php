<?php
declare(strict_types=1);

namespace Yaniel\Controllers;

use Throwable;
use Yaniel\Core\{Auth, Database, Flash, Guard, Http, View};
use Yaniel\Models\{CharacterRepository, ShopRepository};
use Yaniel\Services\ShopPurchaseService;

final class ShopController
{
    private const PAGE_SIZE = 24;

    public function index(): void
    {
        Guard::login();

        $repo = new ShopRepository();
        $categories = [];
        $items = [];
        $characters = [];
        $selected = (string) ($_GET['cat'] ?? 'all');
        $categoryId = null;
        $page = max(1, min(10000, (int) ($_GET['page'] ?? 1)));
        $hasNextPage = false;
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
                $items = $repo->items($categoryId, self::PAGE_SIZE + 1, ($page - 1) * self::PAGE_SIZE);
                if (count($items) > self::PAGE_SIZE) {
                    array_pop($items);
                    $hasNextPage = true;
                }
            } catch (Throwable $error) {
                $shopConnectionFailed = Database::isConnectionFailure($error);
                error_log('[shop:items] ' . $error->getMessage());
                $shopError = 'No se pudieron consultar los productos de la tienda. Revisa la conexión y la tabla web_shop_items.';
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
            'currentPage' => $page,
            'hasNextPage' => $hasNextPage,
            'shopError' => $shopError,
            'shopWarning' => $shopWarning,
            'flash' => Flash::take(),
            'operationKey' => bin2hex(random_bytes(24)),
        ]);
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
