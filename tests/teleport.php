<?php
declare(strict_types=1);

$root=dirname(__DIR__);
$checks=[
    'public route registered'=>str_contains(file_get_contents($root.'/index.php'),"$router->get('/teletransporte'"),
    'purchase route registered'=>str_contains(file_get_contents($root.'/index.php'),"$router->post('/teletransporte/comprar'"),
    'teleport page requires login'=>str_contains(file_get_contents($root.'/app/Controllers/TeleportController.php'),'Guard::login();'),
    'teleport purchase requires CSRF'=>str_contains(file_get_contents($root.'/app/Controllers/TeleportController.php'),'Guard::post();'),
    'character row locked before debit'=>str_contains(file_get_contents($root.'/app/Services/TeleportService.php'),'LIMIT 1 FOR UPDATE'),
    'only offline characters can move'=>str_contains(file_get_contents($root.'/app/Services/TeleportService.php'),'online=0 AND money>=?'),
    'money and location updated in one statement'=>str_contains(file_get_contents($root.'/app/Services/TeleportService.php'),'SET money=money-?, map=?, position_x=?, position_y=?, position_z=?, orientation=?'),
    'destination faction checked server-side'=>str_contains(file_get_contents($root.'/app/Services/TeleportService.php'),'faction'),
    'migration creates destination catalog'=>str_contains(file_get_contents($root.'/database/migrations/004_teleport_service.sql'),'CREATE TABLE IF NOT EXISTS web_teleport_destinations'),
    'migration creates purchase history'=>str_contains(file_get_contents($root.'/database/migrations/004_teleport_service.sql'),'CREATE TABLE IF NOT EXISTS web_teleport_orders'),
    'installer applies migration 004'=>str_contains(file_get_contents($root.'/install.php'),"['004', '004_teleport_service.sql'"),
    'GM panel exposes teleport tab'=>str_contains(file_get_contents($root.'/app/Views/admin/index.php'),"'teletransporte'=>'Teletransporte'"),
];
$failed=0;
foreach($checks as $label=>$ok){echo ($ok?'OK ':'FAIL ').$label.PHP_EOL;if(!$ok)$failed++;}
exit($failed===0?0:1);
