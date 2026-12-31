<?php
declare(strict_types=1);

namespace Yaniel\Controllers;

use Throwable;
use Yaniel\Core\{Auth, Flash, Guard, Http, View};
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

        try {
            $categories = $repo->categories();
            if ($selected !== 'all') {
                $pdo = \Yaniel\Core\Database::connection('shop');
                $stmt = $pdo->prepare('SELECT id FROM web_shop_categories WHERE slug = ? LIMIT 1');
                $stmt->execute([$selected]);
                $found = $stmt->fetchColumn();
                if ($found !== false) {
                    $categoryId = (int) $found;
                }
            }
        } catch (Throwable $error) {
            error_log('[shop:categories] ' . $error->getMessage());
            // A failed category lookup must not prevent the general product query.
            $categoryId = null;
        }

        try {
            $items = $repo->items($categoryId);
        } catch (Throwable $error) {
            error_log('[shop:items] ' . $error->getMessage());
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
