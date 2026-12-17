<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use Yaniel\Core\View;
use Yaniel\Support\ArmoryPresenter;
use Yaniel\Support\CharacterIcons;

$testRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'yaniel-armory-test-' . bin2hex(random_bytes(5));
$paths = [
    'Img/armeria/clases',
    'Img/armeria/avatares',
    'Img/armeria/facciones',
    'Img/armeria/slots',
];
foreach ($paths as $path) {
    mkdir($testRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path), 0777, true);
}
foreach ([
    'Img/armeria/clases/3.png',
    'Img/armeria/avatares/7-1.png',
    'Img/armeria/facciones/1 2.png',
    'Img/armeria/slots/head.gif',
] as $file) {
    touch($testRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $file));
}
$_SERVER['DOCUMENT_ROOT'] = $testRoot;

$checks = [];
$checks['hunter_uses_exact_class_id_3'] = str_contains(CharacterIcons::classOnly(3), '/Img/armeria/clases/3.png');
$checks['missing_class_does_not_substitute_warrior_icon'] = CharacterIcons::classOnly(1) === '';
$checks['race_avatar_uses_race_gender_path'] = str_contains(CharacterIcons::raceOnly(7, 1), '/Img/armeria/avatares/7-1.png');
$checks['slot_uses_original_gif_artwork'] = str_contains(CharacterIcons::slot(0), '/Img/armeria/slots/head.gif');
$checks['hunter_model_path_is_correct'] = ArmoryPresenter::modelPath(7, 1) === '/Img/armeria/3dmodels/character/Gnome/Female/gnome.gltf';
$checks['play_time_keeps_original_display'] = ArmoryPresenter::formatPlayTime(90061) === '1d 1h';

$character = [
    'guid'=>123,'name'=>'TestHunter','race'=>7,'class'=>3,'gender'=>1,'level'=>80,
    'online'=>1,'title_name'=>'','guild'=>['guild_name'=>'Test Guild'],
    'equipment'=>[
        0=>['name'=>'Test Helm','Quality'=>4,'ItemLevel'=>264,'RequiredLevel'=>80,'armor'=>100,'dmg_min1'=>0,'dmg_max1'=>0,'delay'=>0],
    ],
    'avg_ilvl'=>264,'totalKills'=>25,'arenaPoints'=>500,'totalHonorPoints'=>900,
    'money'=>100000,'totaltime'=>90061,'reputations'=>[],
];
ob_start();
View::render('armory/index', [
    'character'=>$character,'results'=>[],'search'=>'','characterGuid'=>123,
    'tab'=>'equipo','error'=>'','pageTitle'=>'Armería',
    'pageStylesheets'=>['/assets/css/armory.css'],
    'pageScripts'=>['/js/three.min.js','/js/GLTFLoader.js','/js/OrbitControls.js','/assets/js/armory-viewer.js'],
]);
$html = (string) ob_get_clean();
$checks['detail_view_renders_class_icon_from_class_id'] = str_contains($html, '/Img/armeria/clases/3.png');
$checks['detail_view_renders_race_gender_avatar'] = str_contains($html, '/Img/armeria/avatares/7-1.png');
$checks['detail_view_renders_original_equipment_slots'] = str_contains($html, 'Test Helm') && str_contains($html, 'contenedor-3d');
$checks['layout_loads_armory_stylesheet'] = str_contains($html, '/assets/css/armory.css');
$checks['layout_loads_external_3d_libraries_and_viewer'] = str_contains($html, '/js/three.min.js') && str_contains($html, '/assets/js/armory-viewer.js');

ob_start();
View::render('armory/index', [
    'character'=>null,
    'results'=>[['guid'=>124,'name'=>'TestHunter','race'=>7,'class'=>3,'gender'=>1,'level'=>80,'online'=>0]],
    'search'=>'TestHunter','characterGuid'=>0,'tab'=>'equipo','error'=>'','pageTitle'=>'Armería',
], '');
$listHtml = (string) ob_get_clean();
$checks['results_list_shows_class_icon_with_name'] = str_contains($listHtml, '/Img/armeria/clases/3.png') && str_contains($listHtml, 'TestHunter');

$failed = array_keys(array_filter($checks, static fn(bool $passed): bool => !$passed));
foreach ($checks as $name => $passed) {
    echo ($passed ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
}

$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($testRoot, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::CHILD_FIRST
);
foreach ($iterator as $entry) {
    $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
}
rmdir($testRoot);

if ($failed !== []) exit(1);
