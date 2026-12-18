<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$schema = (string) file_get_contents($root . '/app/Core/GameCoreSchema.php');
$accounts = (string) file_get_contents($root . '/app/Models/AccountRepository.php');
$admin = (string) file_get_contents($root . '/app/Controllers/AdminController.php');
$armory = (string) file_get_contents($root . '/app/Models/ArmoryRepository.php');
$characters = (string) file_get_contents($root . '/app/Models/CharacterRepository.php');
$soap = (string) file_get_contents($root . '/app/Services/SoapService.php');
$installer = (string) file_get_contents($root . '/install.php');

$checks = [
    'core_selector_accepts_only_supported_wotlk_cores' => str_contains($schema, "'azerothcore', 'trinitycore'"),
    'account_access_maps_azerothcore_and_trinitycore_columns' => str_contains($schema, "'accountid'") && str_contains($schema, "'securitylevel'") && str_contains($schema, "'gmlevel'") && str_contains($schema, "'id'"),
    'account_login_and_gm_listing_use_detected_columns' => str_contains($accounts, 'GameCoreSchema::accountAccessColumns'),
    'gm_admin_action_uses_detected_account_access_columns' => str_contains($admin, 'GameCoreSchema::accountAccessColumns'),
    'mounts_keep_azerothcore_specmask_query' => str_contains($armory, 'specMask > 0'),
    'mounts_support_trinitycore_disabled_flag' => str_contains($armory, 'disabled = 0'),
    'newest_characters_fall_back_to_guid_for_trinitycore' => str_contains($characters, "SHOW COLUMNS FROM characters LIKE 'creation_date'") && str_contains($characters, ": 'guid DESC'"),
    'arena_ranking_has_a_wotlk_team_table_fallback' => str_contains($characters, 'arena_team_member') && str_contains($characters, 'personalRating AS matchmakerRating'),
    'soap_namespace_follows_selected_core' => str_contains($soap, "'urn:TC' : 'urn:AC'"),
    'installer_exposes_both_wotlk_cores' => str_contains($installer, 'value="azerothcore"') && str_contains($installer, 'value="trinitycore"'),
    'installer_keeps_shop_separate_from_game_databases' => str_contains($installer, 'Las bases auth, characters y world del emulador no se crean ni modifican'),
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
