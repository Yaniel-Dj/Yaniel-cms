<?php
declare(strict_types=1);

// Página pública de personajes conectados y endpoint JSON para la actualización en vivo.
require __DIR__ . '/app/bootstrap.php';

use Yaniel\\Core\\Database;
use Yaniel\\Core\\View;
use Yaniel\\Support\\CharacterLocation;

$characters = [];
$stats = ['total' => 0, 'alliance' => 0, 'horde' => 0];
$databaseError = false;

try {
    $db = Database::connection('characters');

    $statsRow = $db->query(
        'SELECT COUNT(*) AS total,
                COALESCE(SUM(race IN (1,3,4,7,11)), 0) AS alliance,
                COALESCE(SUM(race IN (2,5,6,8,10)), 0) AS horde
         FROM characters
         WHERE online = 1'
    )->fetch() ?: [];

    $stats = [
        'total' => (int) ($statsRow['total'] ?? 0),
        'alliance' => (int) ($statsRow['alliance'] ?? 0),
        'horde' => (int) ($statsRow['horde'] ?? 0),
    ];

    $characters = $db->query(
        'SELECT c.guid, c.name, c.race, c.class, c.gender, c.level,
                c.zone AS zone_id, c.map AS map_id,
                COALESCE(g.name, \'\') AS guild_name
         FROM characters AS c
         LEFT JOIN guild_member AS gm ON gm.guid = c.guid
         LEFT JOIN guild AS g ON g.guildid = gm.guildid
         WHERE c.online = 1
         ORDER BY c.level DESC, c.name ASC
         LIMIT 200'
    )->fetchAll();
    $characters = CharacterLocation::enrich($characters);
} catch (\\Throwable $error) {
    $databaseError = true;
    error_log('[online-players] ' . $error->getMessage());
}

if (($_GET['format'] ?? '') === 'json') {
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');

    if ($databaseError) {
        http_response_code(503);
        echo json_encode([
            'ok' => false,
            'error' => 'No se pudo consultar la base de datos de personajes.',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    ob_start();
    require __DIR__ . '/app/Views/online/rows.php';
    $rowsHtml = (string) ob_get_clean();

    echo json_encode([
        'ok' => true,
        'stats' => $stats,
        'totalCharacters' => count($characters),
        'rowsHtml' => $rowsHtml,
        'updatedAt' => date('H:i:s'),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

View::render('online/index', [
    'pageTitle' => 'Jugadores conectados',
    'pageStylesheets' => ['/assets/css/online-players.css'],
    'onlineCharacters' => $characters,
    'onlineStats' => $stats,
    'onlineDatabaseError' => $databaseError,
    'onlineUpdatedAt' => date('H:i:s'),
]);
