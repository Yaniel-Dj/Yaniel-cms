<?php
declare(strict_types=1);

// Static contract checks for GM mute support; no live realm or database is modified.
$root = dirname(__DIR__);
$controller = (string) file_get_contents($root . '/app/Controllers/AdminController.php');
$accounts = (string) file_get_contents($root . '/app/Models/AccountRepository.php');
$view = (string) file_get_contents($root . '/app/Views/admin/index.php');

$checks = [
    'mute_action_registered' => str_contains($controller, "case 'user_mute':"),
    'unmute_action_registered' => str_contains($controller, "case 'user_unmute':"),
    'mute_uses_native_command' => str_contains($controller, "'.mute '"),
    'unmute_uses_native_command' => str_contains($controller, "'.unmute '"),
    'trinity_duration_converted_to_minutes' => str_contains($controller, "=== 'trinitycore'"),
    'account_mute_expiry_loaded' => str_contains($accounts, 'AS mutetime'),
    'account_mute_reason_loaded' => str_contains($accounts, 'AS mutereason'),
    'mute_controls_visible' => str_contains($view, 'Silenciar') && str_contains($view, 'Retirar mute'),
    'permanent_mute_option_visible' => str_contains($view, 'Permanente'),
];

$failed = [];
foreach ($checks as $name => $passed) {
    echo ($passed ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
    if (!$passed) $failed[] = $name;
}
if ($failed !== []) exit(1);
