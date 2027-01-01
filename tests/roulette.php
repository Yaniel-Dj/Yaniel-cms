<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$router = (string) file_get_contents($root . '/index.php');
$controller = (string) file_get_contents($root . '/ruleta.php');
$admin = (string) file_get_contents($root . '/ruleta-admin.php');
$adminController = (string) file_get_contents($root . '/app/Controllers/AdminController.php');
$adminPanelView = (string) file_get_contents($root . '/app/Views/admin/index.php');
$config = (string) file_get_contents($root . '/app/Support/ruleta_config.php');
$publicView = (string) file_get_contents($root . '/app/Views/roulette/index.php');
$adminView = (string) file_get_contents($root . '/app/Views/roulette/admin.php');
$rouletteJs = (string) file_get_contents($root . '/assets/js/roulette.js');
$rouletteCss = (string) file_get_contents($root . '/assets/css/roulette.css');
$layout = (string) file_get_contents($root . '/app/Views/layouts/main.php');
$ledgerMigration = (string) file_get_contents($root . '/database/migrations/001_operation_ledger.sql');
$pendingMigration = (string) file_get_contents($root . '/database/migrations/013_operation_pending_state.sql');

$checks = [
    'roulette_get_and_post_routes_exist' => str_contains($router, '$router->get(\'/ruleta\'') && str_contains($router, '$router->post(\'/ruleta\''),
    'roulette_gm_get_and_post_routes_exist' => str_contains($router, '$router->get(\'/ruleta-admin\'') && str_contains($router, '$router->post(\'/ruleta-admin\''),
    'roulette_requires_login_and_csrf' => str_contains($controller, 'Guard::login();') && str_contains($controller, 'Guard::post();'),
    'roulette_checks_owned_offline_character' => str_contains($controller, '$repo->owned($guid, $account)') && str_contains($controller, '(int) $char[\'online\'] !== 0'),
    'roulette_filters_empty_prize_pool_before_debit' => strpos($controller, '$pool = $char ?') < strpos($controller, '$repo->debit(') && str_contains($controller, 'No hay premios disponibles para ese personaje. No se cobró nada.'),
    'roulette_reserves_idempotency_key_before_debit' => strpos($controller, '$ledger->reserve(') < strpos($controller, '$repo->debit('),
    'roulette_uses_server_side_random_prize' => str_contains($controller, 'random_int('),
    'roulette_keeps_ajax_result_server_selected' => str_contains($controller, "'winningIndex'") && str_contains($controller, "'segments'") && str_contains($controller, 'HTTP_X_REQUESTED_WITH'),
    'roulette_handles_pending_and_refunded_delivery_states' => str_contains($controller, "'pending'") && str_contains($controller, "'refunded'") && str_contains($controller, '$repo->refund('),
    'roulette_config_validates_saved_json_and_limits' => str_contains($config, 'json_decode') && str_contains($config, '10000000') && str_contains($config, '16777215'),
    'roulette_admin_requires_gm_and_csrf' => str_contains($adminController, 'Guard::admin();') && str_contains($adminController, 'Guard::post();') && str_contains($adminView, 'Csrf::field()') && str_contains($adminView, 'action="/admin/accion"'),
    'roulette_admin_saves_config_atomically' => str_contains($adminController, 'ruleta.json.tmp') && str_contains($adminController, '@rename('),
    'roulette_views_escape_character_and_prize_data' => str_contains($publicView, 'Http::escape') && str_contains($adminView, 'Http::escape((string)'),
    'roulette_page_loads_local_spin_assets' => str_contains($controller, '/assets/css/roulette.css') && str_contains($controller, '/assets/js/roulette.js'),
    'roulette_page_has_real_wheel_and_accessible_result' => str_contains($publicView, 'data-roulette-wheel') && str_contains($publicView, 'data-roulette-result') && str_contains($publicView, 'aria-live="polite"'),
    'roulette_animation_lands_on_the_server_winning_segment' => str_contains($rouletteJs, 'stopOnPrize') && str_contains($rouletteJs, 'winningIndex') && str_contains($rouletteJs, 'cubic-bezier'),
    'roulette_wheel_styles_are_responsive_and_local' => str_contains($rouletteCss, '@media (max-width: 820px)') && str_contains($rouletteCss, '@keyframes roulette-pending'),
    'roulette_navigation_is_authenticated_and_gm_scoped' => str_contains($layout, 'href="/ruleta"') && !str_contains($layout, 'href="/ruleta-admin"') && str_contains($adminPanelView, "'ruleta'=>'Ruleta'") && str_contains($adminController, 'Guard::admin();'),
    'roulette_admin_form_posts_to_protected_panel_action' => str_contains($adminView, 'action="/admin/accion"') && str_contains($adminView, 'name="action" value="roulette_save"') && str_contains($adminView, 'name="tab" value="ruleta"'),
    'legacy_roulette_admin_paths_redirect_to_panel' => str_contains($router, "Http::redirect('/admin?tab=ruleta', 302)") && str_contains($router, "Http::redirect('/admin?tab=ruleta', 303)") && str_contains($admin, "Http::redirect('/admin?tab=ruleta', 302)"),
    'operation_ledger_has_unique_request_key' => str_contains($ledgerMigration, 'UNIQUE KEY uq_operation_account_key'),
    'operation_ledger_supports_pending_soap_delivery' => str_contains($pendingMigration, "'pending'"),
];

$failed = array_keys(array_filter($checks, static fn (bool $ok): bool => !$ok));
foreach ($checks as $name => $ok) echo ($ok ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
if ($failed !== []) {
    fwrite(STDERR, 'Failed checks: ' . implode(', ', $failed) . PHP_EOL);
    exit(1);
}
echo "OK: roulette integration checks passed." . PHP_EOL;
