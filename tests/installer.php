<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$installer = file_get_contents($root . '/install.php');
$dump = file_get_contents($root . '/database/install/acore_shop.sql');
$pointsMigration = file_get_contents($root . '/database/migrations/003_shop_account_points.sql');
$ledgerMigration = file_get_contents($root . '/database/migrations/013_operation_pending_state.sql');
$giftMigration = file_get_contents($root . '/database/migrations/014_gift_redemption_delivery_state.sql');
$rafflePrizeMigration = file_get_contents($root . '/database/migrations/015_raffle_prize_delivery_state.sql');
$messagesMigration = file_get_contents($root . '/database/migrations/016_private_messages.sql');
$giftService = file_get_contents($root . '/app/Services/GiftCodeService.php');
$raffleService = file_get_contents($root . '/app/Services/RaffleService.php');
$operationLedger = file_get_contents($root . '/app/Services/OperationLedger.php');
$shopPurchaseService = file_get_contents($root . '/app/Services/ShopPurchaseService.php');
$adminController = file_get_contents($root . '/app/Controllers/AdminController.php');
$adminView = file_get_contents($root . '/app/Views/admin/index.php');
$detector = file_get_contents($root . '/app/Support/InstallationDetector.php');
$frontController = file_get_contents($root . '/index.php');

$checks = [
    'creates_only_shop_database' => str_contains($installer, "CREATE DATABASE `"),
    'checks_existing_database_schema' => str_contains($installer, 'information_schema.TABLES'),
    'does_not_reimport_completed_shop_dump' => str_contains($installer, "'state' => 'imported'") || str_contains($installer, "state = 'imported'"),
    'records_migration_versions' => str_contains($installer, 'web_schema_migrations'),
    'operation_ledger_pending_state_migration_is_registered' => str_contains($installer, "['013', '013_operation_pending_state.sql', ['web_operation_requests']]") && str_contains((string)$ledgerMigration, "ENUM('processing','pending','completed','rejected','refunded','failed')"),
    'gift_delivery_state_migration_is_registered' => str_contains($installer, "['014', '014_gift_redemption_delivery_state.sql', ['web_gift_redemptions']]") && str_contains((string)$giftMigration, "ENUM('processing','pending','completed')"),
    'gift_redemptions_start_processing_and_finish_completed' => str_contains((string)$giftService, "delivery_state) VALUES (?,?,?,'processing')") && str_contains((string)$giftService, "SET delivery_state='completed'"),
    'operation_ledger_reserve_persists_initial_review_context' => str_contains((string)$operationLedger, 'state, detail, created_at') && str_contains((string)$shopPurchaseService, 'Compra 0; personaje ') && str_contains((string)$raffleService, 'cantidad '),
    'shop_stale_processing_debits_are_visible_to_gm' => str_contains((string)$adminController, "state='pending' OR (state='processing' AND created_at < DATE_SUB(NOW(), INTERVAL 5 MINUTE))") && str_contains((string)$adminView, 'Proceso detenido (>5 min)') && str_contains((string)$adminView, 'Cobros pendientes sin registro de compra'),
    'shop_debit_without_purchase_row_is_visible_to_gm' => str_contains((string)$adminController, "operation='shop_purchase' AND (state='pending' OR (state='processing'") && str_contains((string)$adminController, "detail LIKE '%Compra 0;%'") && str_contains((string)$adminView, 'Cobros pendientes sin registro de compra') && str_contains((string)$adminView, 'Comprueba el saldo del personaje'),
    'shop_unconfirmed_refunds_remain_pending_for_gm_review' => str_contains((string)$shopPurchaseService, "'refunded' : 'pending'") && str_contains((string)$shopPurchaseService, '($refundConfirmed ? \'refunded\' : \'pending\') : \'failed\'') && str_contains((string)$shopPurchaseService, '&& !$refundConfirmed ? \'pendiente\' : \'fallido\'') && str_contains((string)$shopPurchaseService, 'REVISIÓN GM:') && str_contains((string)$adminController, "WHERE p.estado='pendiente'") && str_contains((string)$adminView, 'Compras pendientes de revisión'),
    'shop_pending_purchases_are_visible_for_manual_review' => str_contains((string)$adminController, "WHERE p.estado='pendiente'") && str_contains((string)$adminController, "shopPending") && str_contains((string)$adminView, 'Compras pendientes de revisión') && str_contains((string)$adminView, 'No reenvíes estos objetos automáticamente'),
    'gift_reward_success_is_never_rolled_back_if_completion_audit_fails' => str_contains((string)$giftService, '$rewardApplied = true;') && str_contains((string)$giftService, 'if ($rewardApplied || !SoapService::wasNotDelivered($error))') && str_contains((string)$giftService, '$done->rowCount() !== 1'),
    'ambiguous_gift_delivery_is_persisted_for_review' => str_contains((string)$giftService, "SET delivery_state='pending'") && str_contains((string)$adminController, "r.delivery_state IN ('processing','pending')") && str_contains((string)$adminView, 'Entregas de códigos pendientes de revisión'),
    'gift_codes_with_unresolved_delivery_cannot_be_deleted' => str_contains((string)$adminController, "WHERE codigo_id=? AND delivery_state IN ('processing','pending')"),
    'raffle_failed_refund_is_pending_and_visible_to_gm' => str_contains((string)$raffleService, '($debited?\'pending\':\'failed\')') && str_contains((string)$raffleService, 'REVISIÓN GM: no se pudo confirmar el reembolso') && str_contains((string)$adminController, "operation='raffle_tickets' AND state IN ('processing','pending')") && str_contains((string)$adminView, 'Compras de boletos pendientes de revisión') && str_contains((string)$adminView, 'No repitas la compra ni reembolses a ciegas'),
    'raffle_purchase_verifies_ambiguous_commit_before_refund' => str_contains((string)$raffleService, '$commitAttempted=true;') && str_contains((string)$raffleService, '!$shop->commit()') && str_contains((string)$raffleService, 'SELECT id FROM web_rifas_boletos WHERE id=? AND rifa_id=? AND account_id=? AND character_guid=?') && str_contains((string)$raffleService, "'pending'") && str_contains((string)$raffleService, 'Resultado del COMMIT incierto'),
    'raffle_prize_delivery_state_migration_is_registered' => str_contains($installer, "['015', '015_raffle_prize_delivery_state.sql', ['web_rifas']]") && str_contains((string)$rafflePrizeMigration, "ENUM('pendiente','completado')"),
    'ambiguous_raffle_prize_delivery_is_persisted_without_resending' => str_contains((string)$raffleService, "premio_estado = 'pendiente'") && str_contains((string)$raffleService, "premio_estado = 'completado'") && str_contains((string)$raffleService, 'no se reenviará automáticamente') && str_contains((string)$raffleService, "WHERE id = ? AND estado = 'finalizada' AND premio_estado = 'pendiente'"),
    'raffle_prize_uses_current_character_name_after_rename' => str_contains((string)$raffleService, 'SELECT name FROM characters WHERE guid = ? LIMIT 1') && str_contains((string)$raffleService, 'El personaje ganador ya no existe.'),
    'raffle_prize_pending_confirmation_is_visible_to_gm' => str_contains((string)$adminView, 'Pendiente de revisión') && str_contains((string)$adminView, 'raffle_prize_confirm') && str_contains((string)$adminController, 'rafflePrizeConfirm'),
    'private_messages_migration_is_registered_and_verified' => str_contains($installer, "['016', '016_private_messages.sql', ['web_account_messages']]")
        && str_contains($installer, "'web_account_messages'")
        && str_contains((string)$messagesMigration, 'CREATE TABLE IF NOT EXISTS web_account_messages'),
    'social_rank_migration_is_registered_and_verified' => str_contains($installer, "['012', '012_social_friends_ranks.sql'") && str_contains($installer, "'web_account_social_profiles'") && str_contains($installer, "'web_account_friendships'"),
    'never_imports_dump_with_drop_or_truncate' => !preg_match('/^\\s*(DROP\\s+TABLE|DROP\\s+DATABASE|TRUNCATE\\s+TABLE)\\b/im', (string)$dump),
    'sanitized_dump_has_original_table_definitions' => preg_match_all('/CREATE\\s+TABLE\\s+`?web_/i', (string)$dump) === 8,
    'sanitized_dump_has_catalog_and_original_rows' => preg_match('/INSERT\\s+INTO\\s+`web_shop_items`/i', (string)$dump) && preg_match('/INSERT\\s+INTO\\s+`web_shop_purchases`/i', (string)$dump),
    'account_points_migration_is_additive' => str_contains((string)$pointsMigration, 'CREATE TABLE IF NOT EXISTS web_account_points'),
    'checks_game_databases_without_shop_before_install' => str_contains($installer, 'testDatabaseConnections($values, false)'),
    'uses_four_step_installer_wizard' => str_contains($installer, 'yaniel_install_step') && str_contains($installer, "wizard_action") && str_contains($installer, "wizard_step"),
    'first_visit_redirects_to_installer' => str_contains($frontController, 'InstallationDetector::isInstalled') && str_contains($frontController, "header('Location: /install.php'"),
    'installation_detection_checks_real_schema_not_env_only' => str_contains((string) $detector, 'web_schema_migrations') && str_contains((string) $detector, "version IN ('001', '018')") && str_contains((string) $detector, 'if (!is_file($envFile)'),
    'preconfigured_env_does_not_block_incomplete_first_install' => str_contains($installer, '$defaults = array_replace($defaults, array_intersect_key($preconfigured, $defaults));') && str_contains($installer, 'array_replace(is_file($envFile) ? readEnvFile($envFile) : [], $values)'),
    'keeps_wizard_values_in_session_until_final_install' => str_contains($installer, "yaniel_install_values") && str_contains($installer, 'if ($action === \'install\' && $postedStep === 4)'),
    'requests_mysql_username_and_password' => str_contains($installer, 'name="DB_USERNAME"') && str_contains($installer, 'name="DB_PASSWORD"'),
    'requests_all_four_database_names' => str_contains($installer, 'name="DB_AUTH_DATABASE"') && str_contains($installer, 'name="DB_CHARACTERS_DATABASE"') && str_contains($installer, 'name="DB_WORLD_DATABASE"') && str_contains($installer, 'name="DB_SHOP_DATABASE"'),
    'requests_core_and_soap_credentials' => str_contains($installer, 'name="GAME_CORE"') && str_contains($installer, 'name="SOAP_USERNAME"') && str_contains($installer, 'name="SOAP_PASSWORD"'),
    'verifies_emulator_databases_at_final_step' => str_contains($installer, 'if ($action === \'install\' && $postedStep === 4)') && str_contains($installer, 'testDatabaseConnections($values, false)'),
    'does_not_allow_skipping_fresh_install_database_check' => !str_contains($installer, 'skip_db_test'),
    'keeps_post_install_migration_action' => str_contains($installer, 'isset($_POST[\'upgrade_schema\'])') && str_contains($installer, 'runShopMigrations($existingConfig, $root)'),
    'keeps_mysql_and_soap_diagnostics' => str_contains($installer, 'isset($_POST[\'test_connections\'])') && str_contains($installer, 'isset($_POST[\'test_soap\'])'),
];

foreach ($checks as $name => $passed) {
    echo ($passed ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
}
if (in_array(false, $checks, true)) exit(1);
echo "OK: installer acore_shop safety checks passed.\n";
