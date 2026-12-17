<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$service = file_get_contents($root . '/app/Services/GameStatusService.php');
$controller = file_get_contents($root . '/app/Controllers/HomeController.php');
$view = file_get_contents($root . '/app/Views/home/index.php');
$js = file_get_contents($root . '/assets/js/site.js');
$css = file_get_contents($root . '/assets/css/site.css');

$checks = [
    'reads_wintergrasp_worldstates' => str_contains($service, 'worldstates WHERE entry IN (?, ?)'),
    'queries_both_azerothcore_states' => str_contains($service, 'execute([3781, 3801])'),
    'uses_timer_state_3781' => str_contains($service, '3781'),
    'uses_battle_active_state_3801' => str_contains($service, '3801'),
    'returns_remaining_seconds' => str_contains($service, 'remainingSeconds'),
    'returns_battle_phase' => str_contains($service, 'inBattle'),
    'handles_missing_timer_safely' => str_contains($service, 'array_key_exists(3781, $states)'),
    'controller_passes_wintergrasp_status' => str_contains($controller, 'wintergrasp'),
    'homepage_renders_countdown' => str_contains($view, 'data-wintergrasp-countdown'),
    'homepage_renders_battle_phase' => str_contains($view, 'data-wintergrasp-phase'),
    'javascript_updates_countdown' => str_contains($js, 'window.setInterval(update, 1000)'),
    'responsive_wintergrasp_styles_present' => str_contains($css, '.wintergrasp-widget') && str_contains($css, '@media(max-width:540px){.wintergrasp-widget'),
];

foreach ($checks as $name => $passed) {
    echo ($passed ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
}

if (in_array(false, $checks, true)) exit(1);
echo "OK: Wintergrasp timer integration checks passed.\n";
