<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$layout = (string) file_get_contents($root . '/app/Views/layouts/main.php');
$script = (string) file_get_contents($root . '/assets/js/site.js');
$style = (string) file_get_contents($root . '/assets/css/site.css');

$checks = [
    'banner is included in the global layout' => str_contains($layout, 'id="cookie-consent"'),
    'accept-all action exists' => str_contains($layout, 'data-cookie-accept-all'),
    'reject-optional action exists' => str_contains($layout, 'data-cookie-reject'),
    'settings allow category choices' => str_contains($layout, 'data-cookie-preferences') && str_contains($layout, 'data-cookie-analytics'),
    'users can reopen preferences' => str_contains($layout, 'data-cookie-reopen'),
    'consent is persisted locally' => str_contains($script, 'yaniel_cookie_consent_v1') && str_contains($script, 'localStorage.setItem'),
    'optional categories default off' => str_contains($script, 'preferences.checked = saved ? saved.preferences : false') && str_contains($script, 'analytics.checked = saved ? saved.analytics : false'),
    'necessary category is always enabled' => str_contains($script, 'necessary:true'),
    'responsive consent styling exists' => str_contains($style, '.cookie-consent') && str_contains($style, '@media(max-width:600px)'),
];

$failed = false;
foreach ($checks as $label => $passed) {
    echo ($passed ? '[OK] ' : '[FAIL] ') . $label . PHP_EOL;
    $failed = $failed || !$passed;
}
exit($failed ? 1 : 0);
