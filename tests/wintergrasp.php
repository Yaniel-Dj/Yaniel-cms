<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$service = file_get_contents($root . '/app/Services/GameStatusService.php');
$controller = file_get_contents($root . '/app/Controllers/HomeController.php');
$view = file_get_contents($root . '/app/Views/home/index.php');
$layout = file_get_contents($root . '/app/Views/layouts/main.php');
$js = file_get_contents($root . '/assets/js/site.js');
$css = file_get_contents($root . '/assets/css/home-dashboard.css');

$checks = [
    'reads_wintergrasp_timer_worldstate' => str_contains($service, "'SELECT entry, value FROM worldstates WHERE entry IN (?, ?)'"),
    'reads_worldstates_from_characters_database' => str_contains($service, "Database::connection('characters')"),
    'does_not_read_worldstates_from_world_database' => !str_contains($service, "Database::connection('world')->prepare("),
    'uses_azerothcore_timer_state_3781' => str_contains($service, 'execute([3781, 3801])'),
    'reads_battle_active_state_3801_with_azerothcore_polarity' => str_contains($service, '($states[3801] ?? 1)) === 0'),
    'handles_unavailable_worldstate_safely' => str_contains($service, 'if (!array_key_exists(3781, $states)) return null;'),
    'controller_passes_wintergrasp_status' => str_contains($controller, "'wintergrasp'=>\$wintergrasp"),
    'homepage_renders_countdown' => str_contains($view, 'data-wintergrasp-countdown'),
    'homepage_renders_countdown_below_server_uptime' => strpos($view, 'data-wintergrasp-countdown') > strpos($view, 'home-server-uptime-foot'),
    'homepage_renders_battle_phase' => str_contains($view, 'data-wintergrasp-phase'),
    'javascript_updates_countdown' => str_contains($js, 'window.setInterval(update, 250)'),
    'countdown_uses_absolute_deadline' => str_contains($js, 'const deadline = Date.now() + (initialSeconds * 1000);'),
    'persists_countdown_deadline_between_page_loads' => str_contains($service, 'wintergrasp-clock.json') && str_contains($service, "'deadline'=>$deadline"),
    'countdown_refreshes_when_tab_becomes_visible' => str_contains($js, "document.addEventListener('visibilitychange'") ,
    'site_script_cache_is_invalidated_by_file_version' => str_contains($layout, '/assets/js/site.js?v='),
    'responsive_wintergrasp_styles_present' => str_contains($css, '.wintergrasp-widget') && str_contains($css, '@media(max-width:760px)') && str_contains($css, "/assets/images/wintergrasp.webp"),
];

foreach ($checks as $name => $passed) {
    echo ($passed ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
}

if (in_array(false, $checks, true)) exit(1);
echo "OK: Wintergrasp timer integration checks passed.\n";
