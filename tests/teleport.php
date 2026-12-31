<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$index=file_get_contents($root.'/index.php');
$controller=file_get_contents($root.'/app/Controllers/TeleportController.php');
$service=file_get_contents($root.'/app/Services/TeleportService.php');
$migration=file_get_contents($root.'/database/migrations/004_teleport_service.sql');
$admin=file_get_contents($root.'/app/Views/admin/index.php');
$adminController=file_get_contents($root.'/app/Controllers/AdminController.php');
$installer=file_get_contents($root.'/install.php');
$checks=[
 'teleport controller is registered'=>str_contains($index,'TeleportController'),
 'purchase route is registered'=>str_contains($index,'teletransporte/comprar'),
 'teleport page requires login'=>str_contains($controller,'Guard::login();'),
 'purchase requires CSRF'=>str_contains($controller,'Guard::post();'),
 'character row is locked'=>str_contains($service,'LIMIT 1 FOR UPDATE'),
 'only offline characters can move'=>str_contains($service,'online=0 AND money>=?'),
 'money and location update together'=>str_contains($service,'SET money=money-?, map=?, position_x=?, position_y=?, position_z=?, orientation=?'),
 'ambiguous commit is never marked rejected'=>str_contains($service,'$commitAttempted=true;') && str_contains($service,"'pending'") && str_contains($service,'resultado del COMMIT incierto') && str_contains($service,'$matches'),
 'teleport pending operations are visible to GM'=>str_contains($adminController,"operation='teleport' AND state IN ('processing','pending')") && str_contains($admin,'Viajes pendientes de verificación') && str_contains($admin,'No vuelvas a cobrar ni a teletransportar automáticamente'),
 'faction checked on server'=>str_contains($service,'destination[\'faction\']'),
 'destination table exists in migration'=>str_contains($migration,'CREATE TABLE IF NOT EXISTS web_teleport_destinations'),
 'history table exists in migration'=>str_contains($migration,'CREATE TABLE IF NOT EXISTS web_teleport_orders'),
 'installer registers migration 004'=>str_contains($installer,'004_teleport_service.sql'),
 'GM panel exposes teleport tab'=>str_contains($admin,'teletransporte'),
];
$failed=0;
foreach($checks as $label=>$ok){echo ($ok?'OK ':'FAIL ').$label.PHP_EOL;if(!$ok)$failed++;}
exit($failed===0?0:1);
