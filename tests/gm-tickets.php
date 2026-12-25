<?php
declare(strict_types=1);

// Static contract checks for private GM ticket notifications, character locations and map tools.
$root = dirname(__DIR__);
$service = (string) file_get_contents($root . '/app/Services/GmTicketService.php');
$controller = (string) file_get_contents($root . '/app/Controllers/AdminController.php');
$ticketView = (string) file_get_contents($root . '/app/Views/admin/gm-tickets.php');
$adminView = (string) file_get_contents($root . '/app/Views/admin/index.php');
$mapView = (string) file_get_contents($root . '/app/Views/world-map/index.php');
$mapJs = (string) file_get_contents($root . '/assets/js/world-map.js');
$routes = (string) file_get_contents($root . '/index.php');

$checks = [
    'ticket_list_reads_saved_character_map_zone_and_xyz' =>
        str_contains($service, 'c.map AS currentMapId')
        && str_contains($service, 'c.zone AS currentZoneId')
        && str_contains($service, 'c.position_x AS currentPosX')
        && str_contains($service, 'c.position_y AS currentPosY')
        && str_contains($service, 'c.position_z AS currentPosZ')
        && str_contains($service, "'position_z'"),
    'offline_or_deleted_character_uses_ticket_opening_location' =>
        str_contains($service, 'Posición de apertura de la consulta')
        && str_contains($service, 'locationSource'),
    'location_names_use_local_dbc_resolver' =>
        str_contains($service, 'CharacterLocation::enrich'),
    'notifications_include_reopened_ticket_signature' =>
        str_contains($service, 'public function notificationSnapshot()')
        && str_contains($service, 'lastModifiedTime')
        && str_contains($service, 'needMoreHelp = 1'),
    'in_game_appear_command_is_validated_and_copied' =>
        str_contains($service, "'.appear '")
        && str_contains($ticketView, 'data-copy-gm-command')
        && str_contains($ticketView, 'Copiar .appear'),
    'ticket_origin_command_can_be_copied' =>
        str_contains($service, "'.go ticket '")
        && str_contains($ticketView, 'Copiar .go ticket'),
    'private_map_route_is_registered_and_guarded' =>
        str_contains($routes, "'/admin/consultas/mapa'")
        && str_contains($controller, 'public function ticketMapAction(): void')
        && str_contains($controller, 'Guard::admin()'),
    'focused_map_contains_coordinates_and_online_state' =>
        str_contains($mapView, 'data-focus-player-guid')
        && str_contains($mapView, 'world-map-focus-summary')
        && str_contains($mapView, 'Coordenadas X · Y · Z')
        && str_contains($mapView, 'if (!$focusedPlayer)')
        && str_contains($mapView, 'Jugador localizado'),
    'map_focus_opens_correct_continent_and_stops_public_player_polling' =>
        str_contains($mapJs, 'const focusGuid = Number(root.dataset.focusPlayerGuid || 0)')
        && str_contains($mapJs, 'focusRegion')
        && str_contains($mapJs, 'refreshSeconds > 0 && !(Number(root.dataset.focusPlayerGuid) > 0)'),
    'notification_poller_uses_three_second_interval_browser_api_and_local_sound' =>
        str_contains($adminView, 'window.setInterval(refreshNotifications, 3000)')
        && str_contains($adminView, 'Notification.requestPermission()')
        && str_contains($adminView, 'AudioContextClass'),
];

$failed = [];
foreach ($checks as $name => $passed) {
    echo ($passed ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
    if (!$passed) $failed[] = $name;
}
if ($failed !== []) {
    fwrite(STDERR, 'Failed: ' . implode(', ', $failed) . PHP_EOL);
    exit(1);
}
echo "OK: GM ticket location and notification checks passed." . PHP_EOL;
