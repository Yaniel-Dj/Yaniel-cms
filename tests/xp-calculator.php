<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$js = (string) file_get_contents($root . '/assets/js/xp-calculator.js');
$view = (string) file_get_contents($root . '/app/Views/guides/xp-calculator.php');
$css = (string) file_get_contents($root . '/assets/css/xp-calculator.css');

preg_match('/const xpPerLevel = \\[(.*?)\\];/s', $js, $match);
preg_match_all('/\\d+/', $match[1] ?? '', $numberMatches);
$xp = array_map('intval', $numberMatches[0] ?? []);
$total = array_sum($xp);
$cumulative = [0];
foreach ($xp as $value) $cumulative[] = $cumulative[count($cumulative) - 1] + $value;

$checks = [
    'has_79_level_steps_from_1_to_80' => count($xp) === 79,
    'total_xp_to_level_80_matches_reference' => $total === 24067200,
    'first_level_requires_400_xp' => ($xp[0] ?? null) === 400,
    'level_60_to_61_requires_290000_xp' => ($xp[59] ?? null) === 290000,
    'level_70_to_71_requires_1523800_xp' => ($xp[69] ?? null) === 1523800,
    'last_level_requires_1670800_xp' => ($xp[78] ?? null) === 1670800,
    'initial_state_needs_all_xp_to_80' => ($cumulative[79] ?? 0) === 24067200,
    'view_has_current_level_xp_and_target_inputs' => str_contains($view, 'data-xp-level') && str_contains($view, 'data-xp-current') && str_contains($view, 'data-xp-target'),
    'view_has_xp_to_80_and_target_results' => str_contains($view, 'data-xp-to-80') && str_contains($view, 'data-xp-to-target'),
    'view_has_levels_remaining_indicator' => str_contains($view, 'data-xp-levels') && str_contains($view, 'data-xp-levels-range'),
    'view_has_global_progress_and_earned_remaining_totals' => str_contains($view, 'data-xp-total-progress-label') && str_contains($view, 'data-xp-earned') && str_contains($view, 'data-xp-remaining'),
    'view_has_complete_experience_table_and_reset' => str_contains($view, 'data-xp-rows') && str_contains($view, 'data-xp-reset'),
    'javascript_updates_global_progress_and_levels_remaining' => str_contains($js, 'levelsToTarget') && str_contains($js, 'totalPercent') && str_contains($js, 'totalProgressBar.style.width'),
    'javascript_highlights_current_target_and_completed_levels' => str_contains($js, 'is-current') && str_contains($js, 'is-target') && str_contains($js, 'is-complete'),
    'javascript_carries_overflow_xp_into_the_next_level' => str_contains($js, 'while (level < 80 && currentXp >= xpPerLevel[level - 1])') && str_contains($js, 'se ha ajustado automáticamente al nivel correspondiente'),
    'javascript_supports_reset_and_normalizes_level_inputs' => str_contains($js, 'data-xp-reset') && str_contains($js, 'levelInput.value = String(level)'),
    'responsive_styles_cover_results_and_progress' => str_contains($css, '@media(max-width:700px)') && str_contains($css, '.xp-total-progress'),
];

$failed = [];
foreach ($checks as $name => $passed) {
    echo ($passed ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
    if (!$passed) $failed[] = $name;
}
if ($failed !== []) {
    fwrite(STDERR, 'Failed checks: ' . implode(', ', $failed) . PHP_EOL);
    exit(1);
}
echo 'OK: WotLK XP calculator data, calculations and interface checks passed.' . PHP_EOL;
