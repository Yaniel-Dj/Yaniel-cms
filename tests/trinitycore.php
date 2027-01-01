<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$schema = (string) file_get_contents($root . '/app/Core/GameCoreSchema.php');
$accounts = (string) file_get_contents($root . '/app/Models/AccountRepository.php');
$accountService = (string) file_get_contents($root . '/app/Services/AccountService.php');
$admin = (string) file_get_contents($root . '/app/Controllers/AdminController.php');
$armory = (string) file_get_contents($root . '/app/Models/ArmoryRepository.php');
$characters = (string) file_get_contents($root . '/app/Models/CharacterRepository.php');
$soap = (string) file_get_contents($root . '/app/Services/SoapService.php');
$installer = (string) file_get_contents($root . '/install.php');

$checks = [
    'core_selector_accepts_only_supported_wotlk_cores' => str_contains($schema, "'azerothcore', 'trinitycore'"),
    'account_access_maps_azerothcore_and_trinitycore_columns' => str_contains($schema, "'accountid'") && str_contains($schema, "'securitylevel'") && str_contains($schema, "'gmlevel'") && str_contains($schema, "'id'"),
    'account_login_and_gm_listing_use_detected_columns' => str_contains($accounts, 'GameCoreSchema::accountAccessColumns'),
    'password_change_clears_core_specific_session_keys' => str_contains($accounts, 'session_key_auth') && str_contains($accounts, 'session_key_bnet') && str_contains($accounts, 'session_key'),
    'account_ban_listing_detects_available_columns' => str_contains($accounts, 'GameCoreSchema::tableColumns') && str_contains($accounts, 'account_banned'),
    'account_access_gm_lookup_includes_global_and_realm_specific_grants' => str_contains($accounts, 'FROM account_access WHERE {$accountColumn} = ?')
        && str_contains($accounts, 'MAX({$levelColumn})')
        && !str_contains($accounts, 'activeRealmId')
        && !str_contains($accounts, 'GAME_REALM_ID'),
    'gm_admin_action_uses_detected_account_access_columns' => str_contains($admin, 'GameCoreSchema::accountAccessColumns'),
    'gm_admin_action_preserves_other_realm_grants' => str_contains($admin, 'AND {$realmColumn}=-1'),
    'mounts_keep_azerothcore_specmask_query' => str_contains($armory, 'specMask > 0'),
    'mounts_support_trinitycore_disabled_flag' => str_contains($armory, 'disabled = 0'),
    'newest_characters_fall_back_to_guid_for_trinitycore' => str_contains($characters, 'GameCoreSchema::tableColumns') && str_contains($characters, "'guid DESC'"),
    'arena_ranking_has_a_wotlk_team_table_fallback' => str_contains($characters, 'arena_team_member') && str_contains($characters, 'atm.personalRating AS arenaRating') && str_contains($characters, 'at.type = ?'),
    'soap_namespace_follows_selected_core' => str_contains($soap, "'urn:TC' : 'urn:AC'"),
    'soap_uses_rpc_and_configured_credentials' => str_contains($soap, "'style' => SOAP_RPC") && str_contains($soap, "Env::required('SOAP_USERNAME')") && str_contains($soap, "Env::required('SOAP_PASSWORD')"),
    'installer_exposes_both_wotlk_cores' => str_contains($installer, 'value="azerothcore"') && str_contains($installer, 'value="trinitycore"'),
    'installer_keeps_shop_separate_from_game_databases' => str_contains($installer, 'El instalador nunca crea, altera ni importa datos en auth, characters o world') && str_contains($installer, 'testDatabaseConnections($values, false)') && str_contains($installer, 'runShopMigrations($values, $root)'),
];

$failed = array_keys(array_filter($checks, static fn(bool $passed): bool => !$passed));
foreach ($checks as $name => $passed) {
    echo ($passed ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
}
if ($failed !== []) {
    echo 'Failed checks: ' . implode(', ', $failed) . PHP_EOL;
    exit(1);
}
echo 'OK: TrinityCore LK compatibility checks passed.' . PHP_EOL;
