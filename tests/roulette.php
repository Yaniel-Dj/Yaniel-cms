<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$router = (string)file_get_contents($root . '/index.php');
$controller = (string)file_get_contents($root . '/ruleta.php');
$admin = (string)file_get_contents($root . '/ruleta-admin.php');
$config = (string)file_get_contents($root . '/app/Support/ruleta_config.php');
$publicView = (string)file_get_contents($root . '/app/Views/roulette/index.php');
$adminView = (string)file_get_contents($root . '/app/Views/roulette/admin.php');
$layout = (string)file_get_contents($root . '/app/Views/layouts/main.php');
$ledgerMigration = (string)file_get_contents($root . '/database/migrations/001_operation_ledger.sql');
$pendingMigration = (string)file_get_contents($root . '/database/migrations/013_operation_pending_state.sql');

$checks = [
    'roulette_get_and_post_routes_exist' => str_contains($router, '$router->get(\'/ruleta\'') && str_contains($router, '$router->post(\'/ruleta\''),
    'roulette_gm_get_and_post_routes_exist' => str_contains($router, '$router->get(\'/ruleta-admin\'') && str_contains($router, '$router->post(\'/ruleta-admin\''),
    'roulette_requires_login_and_csrf' => str_contains($controller, 'Guard::login();') && str_contains($controller, 'Guard::post();'),
    'roulette_checks_owned_offline_character' => str_contains($controller, '$repo->owned($guid, $account)') && str_contains($controller, '(int) $char[\'online\'] !== 0'),
    'roulette_filters_empty_prize_pool_before_debit' => strpos($controller, '$pool = $char ?') < strpos($controller, '$repo->debit(') && str_contains($controller, 'No hay premios disponibles para ese personaje. No se cobró nada.'),
    'roulette_reserves_idempotency_key_before_debit' => strpos($controller, '$ledger->reserve(') < strpos($controller, '$repo->debit('),
    'roulette_uses_server_side_random_prize' => str_contains($controller, 'random_int('),
    'roulette_handles_pending_and_refunded_delivery_states' => str_contains($controller, "'pending'") && str_contains($controller, "'refunded'") && str_contains($controller, '$repo->refund('),
    'roulette_config_validates_saved_json_and_limits' => str_contains($config, 'json_decode') && str_contains($config, '10000000') && str_contains($config, '16777215'),
    'roulette_admin_requires_gm_and_csrf' => str_contains($admin, 'Auth::isAdmin()') && str_contains($admin, 'Guard::post();'),
    'roulette_admin_saves_config_atomically' => str_contains($admin, 'ruleta.json.tmp') && str_contains($admin, '@rename('),
    'roulette_views_escape_character_and_prize_data' => str_contains($publicView, 'Http::escape($character') && str_contains($adminView, 'Http::escape((string)$prize'),
    'roulette_navigation_is_authenticated_and_gm_scoped' => str_contains($layout, 'href="/ruleta"') && str_contains($layout, 'href="/ruleta-admin"') && str_contains($layout, 'Auth::isAdmin()'),
    'operation_ledger_has_unique_request_key' => str_contains($ledgerMigration, 'UNIQUE KEY uq_operation_account_key'),
    'operation_ledger_supports_pending_soap_delivery' => str_contains($pendingMigration, "'pending'"),
];

$failed = array_keys(array_filter($checks, static fn(bool $ok): bool => !$ok));
foreach ($checks as $name => $ok) echo ($ok ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
if ($failed !== []) { fwrite(STDERR, 'Failed checks: ' . implode(', ', $failed) . PHP_EOL); exit(1); }
echo "OK: roulette integration checks passed." . PHP_EOL;
