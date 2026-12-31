<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$router = (string) file_get_contents($root . '/index.php');
$controller = (string) file_get_contents($root . '/app/Controllers/GlobalChatController.php');
$service = (string) file_get_contents($root . '/app/Services/GlobalChatService.php');
$view = (string) file_get_contents($root . '/app/Views/global-chat/index.php');
$layout = (string) file_get_contents($root . '/app/Views/layouts/main.php');
$lua = (string) file_get_contents($root . '/deployment/eluna/yaniel_global_chat.lua');
$js = (string) file_get_contents($root . '/assets/js/global-chat.js');
$htaccess = (string) file_get_contents($root . '/.htaccess');

$checks = [
    'global_chat_page_route_registered' => str_contains($router, "get('/chat-global',")
        && str_contains($router, "get('/chat-global/datos',"),
    'announcement_route_is_post_only' => str_contains($router, "post('/chat-global/anuncio',"),
    'global_chat_is_in_main_navigation' => str_contains($layout, 'href="/chat-global"'),
    'announcements_require_exact_configured_account' => str_contains($controller, 'GLOBAL_ANNOUNCE_USERNAME')
        && str_contains($controller, 'Auth::username()'),
    'announcement_permission_requires_verified_gm_level_four' => str_contains($controller, 'Auth::isAdmin()')
        && str_contains($service, 'AccountRepository())->gmLevel($accountId) < 4'),
    'announcement_post_requires_csrf' => str_contains($controller, 'Guard::post()')
        && str_contains($view, 'Csrf::field()'),
    'announcement_queue_checks_bridge_and_rate_limit' => str_contains($service, 'yaniel_global_bridge_state')
        && str_contains($service, 'TIMESTAMPDIFF(SECOND, created_at, NOW())'),
    'eluna_captures_only_custom_global_channel' => str_contains($lua, 'RegisterPlayerEvent(22')
        && str_contains($lua, 'CHAT_CHANNEL_NAME = "Global"')
        && str_contains($lua, 'signedChannelId >= 0'),
    'eluna_announcements_are_world_messages' => str_contains($lua, 'local function sendScreenTextToAllPlayers(screenText)')
        && str_contains($lua, 'local function sendCenterScreenAnnouncement(message, intervalSeconds)')
        && str_contains($lua, 'GetPlayersInWorld()')
        && str_contains($lua, 'player:SendAreaTriggerMessage(screenText)')
        && str_contains($lua, 'sendScreenTextToAllPlayers(screenText)')
        && str_contains($lua, '"|cffff0000" .. messageText .. "|r"'),
    'browser_renders_messages_as_text' => str_contains($js, 'body.textContent')
        && !str_contains($js, 'innerHTML'),
    'deployment_source_is_not_web_accessible' => str_contains($htaccess, '|deployment'),
];

$failed = array_keys(array_filter($checks, static fn (bool $passed): bool => !$passed));
foreach ($checks as $name => $passed) {
    echo ($passed ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
}
if ($failed !== []) {
    echo 'Failed checks: ' . implode(', ', $failed) . PHP_EOL;
    exit(1);
}
echo 'OK: global chat integration checks passed.' . PHP_EOL;
