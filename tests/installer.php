<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$installer = file_get_contents($root . '/install.php');
$dump = file_get_contents($root . '/database/install/acore_shop.sql');
$pointsMigration = file_get_contents($root . '/database/migrations/003_shop_account_points.sql');

$checks = [
    'creates_only_shop_database' => str_contains($installer, "CREATE DATABASE `"),
    'checks_existing_database_schema' => str_contains($installer, 'information_schema.TABLES'),
    'does_not_reimport_completed_shop_dump' => str_contains($installer, "'state' => 'imported'") || str_contains($installer, "state = 'imported'"),
    'records_migration_versions' => str_contains($installer, 'web_schema_migrations'),
    'never_imports_dump_with_drop_or_truncate' => !preg_match('/^\\s*(DROP\\s+TABLE|DROP\\s+DATABASE|TRUNCATE\\s+TABLE)\\b/im', (string)$dump),
    'sanitized_dump_has_original_table_definitions' => preg_match_all('/CREATE\\s+TABLE\\s+`?web_/i', (string)$dump) === 8,
    'sanitized_dump_has_catalog_and_original_rows' => preg_match('/INSERT\\s+INTO\\s+`web_shop_items`/i', (string)$dump) && preg_match('/INSERT\\s+INTO\\s+`web_shop_purchases`/i', (string)$dump),
    'account_points_migration_is_additive' => str_contains((string)$pointsMigration, 'CREATE TABLE IF NOT EXISTS web_account_points'),
    'checks_game_databases_without_shop_before_install' => str_contains($installer, 'testDatabaseConnections($values, false)'),
];

foreach ($checks as $name => $passed) {
    echo ($passed ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
}
if (in_array(false, $checks, true)) exit(1);
echo "OK: installer acore_shop safety checks passed.\n";
