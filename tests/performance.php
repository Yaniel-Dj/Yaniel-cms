<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$database = (string) file_get_contents($root . '/app/Core/Database.php');
$router = (string) file_get_contents($root . '/app/Core/Router.php');
$shopController = (string) file_get_contents($root . '/app/Controllers/ShopController.php');
$shopPurchaseService = (string) file_get_contents($root . '/app/Services/ShopPurchaseService.php');
$forumRepository = (string) file_get_contents($root . '/app/Models/ForumRepository.php');
$accountRepository = (string) file_get_contents($root . '/app/Models/AccountRepository.php');
$accountProfileRepository = (string) file_get_contents($root . '/app/Models/AccountProfileRepository.php');
$socialRank = (string) file_get_contents($root . '/app/Services/SocialRank.php');
$shopRepository = (string) file_get_contents($root . '/app/Models/ShopRepository.php');
$shopView = (string) file_get_contents($root . '/app/Views/shop/index.php');
$chooseClassView = (string) file_get_contents($root . '/app/Views/guides/choose-class.php');
$chooseClassCss = (string) file_get_contents($root . '/assets/css/guides-choose-class.css');
$armoryCss = (string) file_get_contents($root . '/assets/css/armory.css');
$armoryController = (string) file_get_contents($root . '/app/Controllers/ArmoryController.php');
$armoryView = (string) file_get_contents($root . '/app/Views/armory/partials/equipment.php');
$armoryJs = (string) file_get_contents($root . '/assets/js/armory-viewer.js');
$siteJs = (string) file_get_contents($root . '/assets/js/site.js');
$characterIcons = (string) file_get_contents($root . '/app/Support/CharacterIcons.php');
$htaccess = (string) file_get_contents($root . '/.htaccess');
$layout = (string) file_get_contents($root . '/app/Views/layouts/main.php');
$gameCoreSchema = (string) file_get_contents($root . '/app/Core/GameCoreSchema.php');
$homepageCache = (string) file_get_contents($root . '/app/Core/JsonCache.php');
$onlineView = (string) file_get_contents($root . '/app/Views/online/index.php');
$onlineJs = (string) file_get_contents($root . '/assets/js/site.js');

$checks = [
    'database_caches_failed_connections_until_explicit_reset' =>
        str_contains($database, 'private static array $connectionFailures = [];')
        && str_contains($database, 'isset(self::$connectionFailures[$name])')
        && str_contains($database, 'unset(self::$connections[$name]);')
        && str_contains($database, 'unset(self::$connectionFailures[$name]);')
        && str_contains($database, 'self::$connectionFailures = [];'),
    'shop_detects_optional_legacy_columns_before_building_catalogue_query' =>
        str_contains($shopRepository, 'SHOW COLUMNS FROM web_shop_items')
        && str_contains($shopRepository, 'isset($columns')
        && str_contains($shopRepository, 'activo')
        && str_contains($shopRepository, 'categoria_id')
        && str_contains($shopRepository, "'id', 'item_entry', 'nombre', 'precio'")
        && str_contains($shopController, '$items = $repo->items($categoryId);')
        && !str_contains($shopController, 'PAGE_SIZE')
        && !str_contains($shopView, '$currentPage'),
    'guide_class_cards_use_the_existing_local_class_icons' =>
        str_contains($chooseClassView, '/assets/img/calculador-talentos/class-images/')
        && str_contains($chooseClassView, 'rawurlencode($class')
        && str_contains($chooseClassCss, '.class-guide-emblem img'),
    'shop_skips_products_when_the_shop_connection_failed' =>
        str_contains($shopController, '$shopConnectionFailed = Database::isConnectionFailure($error)')
        && str_contains($shopController, 'if (!$shopConnectionFailed)'),
    'shop_purchase_form_has_a_single_submit_guard_and_unique_idempotency_key' =>
        str_contains($shopView, 'data-shop-purchase')
        && str_contains($shopView, 'name="_operation" value="<?= bin2hex(random_bytes(24)) ?>"')
        && str_contains($siteJs, "if (form.dataset.submitting === '1')")
        && str_contains($siteJs, "form.dataset.submitting = '1'")
        && str_contains($shopPurchaseService, '$this->ledger->reserve($accountId, \'shop_purchase\', $requestKey')
        && str_contains($shopPurchaseService, 'No vuelvas a pulsar el botón'),
    'forum_authors_are_loaded_in_bounded_bulk_queries_not_per_author' =>
        str_contains($forumRepository, '$this->accounts->publicSummariesFor($missing)')
        && str_contains($forumRepository, '$this->profiles->publicProfilesFor($missing)')
        && str_contains($forumRepository, 'SocialRank::storedKeysFor($missing)')
        && str_contains($accountRepository, 'public function publicSummariesFor(array $accountIds)')
        && str_contains($accountProfileRepository, 'public function publicProfilesFor(array $accountIds)')
        && str_contains($socialRank, 'public static function storedKeysFor(array $accountIds)')
        && str_contains($socialRank, 'public static function fromResolvedData(int $gmLevel, string $storedKey)')
        && !str_contains($forumRepository, 'SocialRank::forAccount($accountId)'),
    'shop_images_are_lazy_loaded' =>
        str_contains($shopView, 'loading="lazy"') && str_contains($shopView, 'decoding="async"'),
    'shop_shows_database_errors_instead_of_claiming_catalogue_is_empty' =>
        str_contains($shopController, "'shopError' => $shopError")
        && str_contains($shopController, 'No se pudo conectar con la base de datos de la tienda')
        && str_contains($shopView, '$shopError')
        && str_contains($shopView, 'shop-load-error')
        && str_contains($shopView, 'empty($items) && empty($shopError)'),
    'armory_3d_button_can_receive_mouse_and_touch_clicks' =>
        str_contains($armoryCss, '.mvc-armory .spinner-3d {')
        && str_contains($armoryCss, 'pointer-events: auto;')
        && str_contains($armoryCss, '.mvc-armory .spinner-3d [data-armory-load-model]')
        && str_contains($armoryCss, 'touch-action: manipulation;'),
    'armory_does_not_replay_its_entire_controller_in_router' =>
        str_contains($router, 'str_starts_with($path, \'/foro\')')
        && !str_contains($router, '$path === \'/armeria\''),
    'armory_defers_its_viewer_script_until_the_user_clicks' =>
        str_contains($armoryView, 'data-armory-viewer-src')
        && str_contains($siteJs, "target.closest('[data-armory-viewer-src]')")
        && str_contains($armoryJs, "loadButton.addEventListener('click'")
        && str_contains($armoryJs, "loadScript('/js/three.min.js'")
        && !str_contains($armoryController, "['/assets/js/armory-viewer.js']"),
    'armory_memoizes_local_image_lookups_during_rendering' =>
        str_contains($characterIcons, 'private static array $imageLookupCache = [];')
        && str_contains($characterIcons, 'array_key_exists($cacheKey, self::$imageLookupCache)')
        && str_contains($characterIcons, 'self::$imageLookupCache[$cacheKey] = $candidate'),
    'game_core_schema_metadata_is_cached_per_database_connection' =>
        str_contains($gameCoreSchema, 'private static ?\\WeakMap $tableCache = null;')
        && str_contains($gameCoreSchema, 'private static ?\\WeakMap $columnCache = null;')
        && str_contains($gameCoreSchema, 'array_key_exists($cacheKey, $connectionColumns)')
        && str_contains($gameCoreSchema, 'array_key_exists($cacheKey, $connectionTables)'),
    'homepage_public_data_uses_ten_second_atomic_json_cache' =>
        str_contains($homepageCache, 'LOCK_EX')
        && str_contains($homepageCache, 'tempnam')
        && str_contains($homepageCache, 'rename($temporaryPath, $path)'),
    'static_assets_are_compressed_and_cached' =>
        str_contains($htaccess, 'mod_deflate.c')
        && str_contains($htaccess, 'mod_expires.c')
        && str_contains($htaccess, 'max-age=604800')
        && str_contains($layout, '$siteCssVersion')
        && str_contains($layout, '$navIconsCssVersion')
        && str_contains($layout, '$versionedPageAsset((string) $script)'),
    'admin_css_is_not_downloaded_on_public_pages' =>
        str_contains($layout, '$isAdminRequest')
        && str_contains($layout, '<?php if ($isAdminRequest): ?>'),
    'online_refresh_is_ajax_not_a_full_page_reload' =>
        str_contains($onlineView, 'data-refresh-seconds="10"')
        && str_contains($onlineJs, 'fetch(endpoint')
        && str_contains($onlineJs, 'rowsNode.innerHTML'),
];

$failed = array_keys(array_filter($checks, static fn(bool $passed): bool => !$passed));
foreach ($checks as $name => $passed) {
    echo ($passed ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
}
if ($failed !== []) {
    echo 'Failed checks: ' . implode(', ', $failed) . PHP_EOL;
    exit(1);
}
echo 'OK: performance regression checks passed.' . PHP_EOL;
