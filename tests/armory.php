<?php
declare(strict_types=1);

use Yaniel\Core\Database;
use Yaniel\Core\View;
use Yaniel\Models\ArmoryRepository;
use Yaniel\Support\ArmoryPresenter;
use Yaniel\Support\CharacterIcons;
use Yaniel\Support\ArmoryTalentPresenter;

require dirname(__DIR__) . '/app/bootstrap.php';


$testRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'yaniel-armory-test-' . bin2hex(random_bytes(5));
$paths = [
    'assets/img/calculador-talentos/class-images',
    'Img/armeria/avatares',
    'Img/armeria/facciones',
    'Img/armeria/slots',
];
foreach ($paths as $path) {
    mkdir($testRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path), 0777, true);
}
foreach ([
    'assets/img/calculador-talentos/class-images/hunter.png',
    'Img/armeria/avatares/7-1.png',
    'Img/armeria/facciones/1 2.png',
    'Img/armeria/slots/head.gif',
] as $file) {
    touch($testRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $file));
}
$_SERVER['DOCUMENT_ROOT'] = $testRoot;

$checks = [];
$lostConnection = new PDOException('MySQL server has gone away', 2006);
$wrappedLostConnection = new RuntimeException('No se pudo conectar con la base de datos.', 0, $lostConnection);
$schemaFailure = new PDOException('Table does not exist', 1146);
$checks['database_detects_lost_mysql_connection_through_wrapped_exception'] =
    Database::isConnectionFailure($lostConnection)
    && Database::isConnectionFailure($wrappedLostConnection);
$checks['database_does_not_treat_schema_errors_as_connection_failures'] =
    !Database::isConnectionFailure($schemaFailure);
$armoryControllerSource = (string) file_get_contents(dirname(__DIR__) . '/app/Controllers/ArmoryController.php');
$armoryRepositorySource = (string) file_get_contents(dirname(__DIR__) . '/app/Models/ArmoryRepository.php');
$checks['armory_loads_only_equipment_or_reputations_for_the_matching_tab'] =
    str_contains($armoryControllerSource, '$repository->findPublicByGuid($guid, $tab === \'equipo\', $tab === \'reputacion\')')
    && str_contains($armoryRepositorySource, '$includeEquipment')
    && str_contains($armoryRepositorySource, '$includeReputations')
    && str_contains($armoryRepositorySource, '$character[\'equipment\'] = $includeEquipment')
    && str_contains($armoryRepositorySource, '$character[\'reputations\'] = $includeReputations');
$checks['armory_skips_directory_query_when_a_character_is_selected'] =
    str_contains($armoryControllerSource, 'if ($guid <= 0) {')
    && str_contains($armoryControllerSource, '$results = $this->withConnectionRetry(fn(): array => $repository->searchPublic($search, 100));');
$optionalRetryStart = strpos($armoryRepositorySource, 'private function withOptionalConnectionRetry');
$optionalRetryBlock = substr($armoryRepositorySource, $optionalRetryStart, strpos($armoryRepositorySource, 'private static function titleName', $optionalRetryStart) - $optionalRetryStart);
$checks['armory_optional_database_errors_fall_back_without_blanketing_the_character_page'] =
    str_contains($optionalRetryBlock, 'Optional lookup failed after reconnect; using fallback')
    && str_contains($optionalRetryBlock, 'return $fallback;')
    && !str_contains($optionalRetryBlock, 'throw $retryException;');
$checks['armory_retries_connection_errors_once_after_resetting_database_handles'] =
    str_contains($armoryControllerSource, 'Database::isConnectionFailure($exception)')
    && str_contains($armoryControllerSource, 'Database::closeAll();')
    && str_contains($armoryControllerSource, 'return $operation();');
$checks['armory_retries_optional_enrichment_with_fresh_database_handles'] =
    str_contains($armoryRepositorySource, 'withOptionalConnectionRetry')
    && str_contains($armoryRepositorySource, 'Database::closeAll();')
    && str_contains($armoryRepositorySource, 'findGuild(Database::connection(\'characters\'), $guid)')
    && str_contains($armoryRepositorySource, 'findEquipment(Database::connection(\'characters\'), $guid)')
    && str_contains($armoryRepositorySource, 'findReputations(Database::connection(\'characters\'), $guid)');
$checks['armory_preserves_character_sheet_when_optional_enrichment_stays_unavailable'] =
    str_contains($armoryRepositorySource, 'Optional lookup failed after reconnect')
    && str_contains($armoryRepositorySource, 'return $fallback;');
$mountMetadataBlock = substr(
    $armoryRepositorySource,
    strpos($armoryRepositorySource, '$mounts = MountCatalog::all();'),
    strpos($armoryRepositorySource, '$spellIdMap = [];') - strpos($armoryRepositorySource, '$mounts = MountCatalog::all();')
);
$petMetadataStart = strpos($armoryRepositorySource, '$pets = PetCatalog::all();');
$petMetadataBlock = substr($armoryRepositorySource, $petMetadataStart, strpos($armoryRepositorySource, '$spellIdMap = [];', $petMetadataStart) - $petMetadataStart);
$checks['armory_mount_and_pet_catalogs_fall_back_to_local_data_without_world_metadata'] =
    !str_contains($mountMetadataBlock, 'throw $exception;')
    && !str_contains($petMetadataBlock, 'throw $exception;');
$checks['armory_retries_character_world_and_collection_queries'] =
    str_contains($armoryControllerSource, 'withConnectionRetry(fn(): ?array => $repository->findPublicByGuid')
    && str_contains($armoryControllerSource, 'withConnectionRetry(fn(): array => $repository->findMountCollection')
    && str_contains($armoryControllerSource, 'withConnectionRetry(fn(): array => $repository->findPetCollection');
$checks['hunter_uses_local_talent_calculator_class_icon'] = str_contains(CharacterIcons::classOnly(3), '/assets/img/calculador-talentos/class-images/hunter.png');
$checks['unknown_class_does_not_get_a_substitute_icon'] = CharacterIcons::classOnly(12) === '';
$checks['race_avatar_uses_race_gender_path'] = str_contains(CharacterIcons::raceOnly(7, 1), '/Img/armeria/avatares/7-1.png');
$checks['slot_uses_original_gif_artwork'] = str_contains(CharacterIcons::slot(0), '/Img/armeria/slots/head.gif');
$checks['hunter_model_path_is_correct'] = ArmoryPresenter::modelPath(7, 1) === '/Img/armeria/3dmodels/character/Gnome/Female/gnome.gltf';
$checks['play_time_keeps_original_display'] = ArmoryPresenter::formatPlayTime(90061) === '1d 1h';
$neutralProgress = ArmoryPresenter::reputationProgress(0);
$checks['neutral_reputation_is_zero_of_3000_toward_friendly'] =
    $neutralProgress['rank'] === 'Neutral'
    && $neutralProgress['current'] === 0
    && $neutralProgress['required'] === 3000
    && $neutralProgress['next'] === 'Amistoso'
    && $neutralProgress['percent'] === 0.0;
$friendlyProgress = ArmoryPresenter::reputationProgress(6000);
$checks['friendly_reputation_progress_is_measured_inside_current_rank'] =
    $friendlyProgress['rank'] === 'Amistoso'
    && $friendlyProgress['current'] === 3000
    && $friendlyProgress['required'] === 6000
    && $friendlyProgress['next'] === 'Honorable'
    && $friendlyProgress['percent'] === 50.0;
$checks['exalted_reputation_is_marked_complete'] =
    ArmoryPresenter::reputationProgress(42000)['rank'] === 'Exaltado'
    && ArmoryPresenter::reputationProgress(42000)['percent'] === 100.0
    && ArmoryPresenter::reputationProgress(42000)['next'] === null;
$checks['negative_reputation_progress_uses_correct_hostile_bracket'] =
    ArmoryPresenter::reputationProgress(-4500)['rank'] === 'Hostil'
    && ArmoryPresenter::reputationProgress(-4500)['current'] === 1500
    && ArmoryPresenter::reputationProgress(-4500)['required'] === 3000;
$checks['wotlk_faction_1050_is_valiance_expedition'] = ArmoryRepository::factionName(1050) === 'Expedición de Denuedo';
$checks['wotlk_faction_1045_remains_vrykul'] = ArmoryRepository::factionName(1045) === 'Vrykul';
$checks['wotlk_faction_taunka_is_present'] = ArmoryRepository::factionName(1064) === 'Los Taunka';
$checks['wotlk_faction_frostborn_is_present'] = ArmoryRepository::factionName(1126) === 'Los Natoescarcha';
$orderedReputations = ArmoryPresenter::sortReputationsByProgress([
    ['faction_name'=>'Neutral lento','standing'=>900],
    ['faction_name'=>'Cercana al Exaltado','standing'=>40000],
    ['faction_name'=>'Cercana a Amistoso','standing'=>2850],
    ['faction_name'=>'Exaltada','standing'=>42000],
]);
$checks['reputations_are_sorted_by_progress_to_next_rank'] =
    array_column($orderedReputations, 'faction_name') === [
        'Cercana a Amistoso','Cercana al Exaltado','Neutral lento','Exaltada',
    ];
$checks['near_exalted_highlight_starts_at_75_percent_of_revered'] =
    !ArmoryPresenter::isCloseToExalted(36749)
    && ArmoryPresenter::isCloseToExalted(36750)
    && !ArmoryPresenter::isCloseToExalted(42000);

$reputationCharacter = [
    'guid'=>123,'name'=>'TestHunter','race'=>7,'class'=>3,'gender'=>1,'level'=>80,
    'online'=>0,'title_name'=>'','guild'=>null,'equipment'=>[],'avg_ilvl'=>0,
    'totalKills'=>0,'arenaPoints'=>0,'totalHonorPoints'=>0,'money'=>0,'totaltime'=>0,
    'reputations'=>[
        ['faction_name'=>'Neutral lento','standing'=>900],
        ['faction_name'=>'Cercana al Exaltado','standing'=>40000],
        ['faction_name'=>'Cercana a Amistoso','standing'=>2850],
    ],
];
ob_start();
View::render('armory/index', [
    'character'=>$reputationCharacter,'results'=>[],'search'=>'','characterGuid'=>123,
    'tab'=>'reputacion','error'=>'','pageTitle'=>'Armería',
]);
$reputationHtml = (string) ob_get_clean();
$firstFriendly = strpos($reputationHtml, 'Cercana a Amistoso');
$secondExalted = strpos($reputationHtml, 'Cercana al Exaltado');
$thirdNeutral = strpos($reputationHtml, 'Neutral lento');
$checks['reputation_tab_displays_progress_order'] =
    $firstFriendly !== false && $secondExalted !== false && $thirdNeutral !== false
    && $firstFriendly < $secondExalted && $secondExalted < $thirdNeutral;
$checks['reputation_tab_marks_factions_near_exalted'] =
    str_contains($reputationHtml, 'Cerca de Exaltado')
    && str_contains($reputationHtml, '2.000 puntos para Exaltado');

$character = [
    'guid'=>123,'name'=>'TestHunter','race'=>7,'class'=>3,'gender'=>1,'level'=>80,
    'online'=>1,'title_name'=>'','guild'=>['guildid'=>77,'guild_name'=>'Test Guild'],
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
    'pageScripts'=>[],
]);
$html = (string) ob_get_clean();
$checks['detail_view_renders_class_icon_from_class_id'] = str_contains($html, '/assets/img/calculador-talentos/class-images/hunter.png');
$checks['detail_view_renders_race_gender_avatar'] = str_contains($html, '/Img/armeria/avatares/7-1.png');
$checks['armory_guild_name_links_to_its_guild_detail'] = str_contains($html, 'href="/hermandad?id=77"') && !str_contains($html, 'href="/ranking?tipo=nivel"');
$checks['detail_view_renders_original_equipment_slots'] = str_contains($html, 'Test Helm') && str_contains($html, 'contenedor-3d');
$checks['layout_loads_armory_stylesheet'] = str_contains($html, '/assets/css/armory.css');
$checks['layout_defers_the_3d_viewer_until_the_user_clicks'] =
    str_contains($html, 'data-armory-viewer-src="/assets/js/armory-viewer.js?v=')
    && !str_contains($html, '<script src="/assets/js/armory-viewer.js');
$equipmentViewSource = (string) file_get_contents(dirname(__DIR__) . '/app/Views/armory/partials/equipment.php');
$viewerSource = (string) file_get_contents(dirname(__DIR__) . '/assets/js/armory-viewer.js');
$siteScriptSource = (string) file_get_contents(dirname(__DIR__) . '/assets/js/site.js');
$checks['armory_3d_model_is_loaded_only_after_user_click'] =
    str_contains($equipmentViewSource, 'data-armory-load-model')
    && str_contains($equipmentViewSource, 'data-armory-viewer-src')
    && str_contains($siteScriptSource, "target.closest('[data-armory-viewer-src]')")
    && str_contains($viewerSource, "loadButton.addEventListener('click'")
    && str_contains($viewerSource, "loader.load(modelPath");
$checks['armory_has_achievements_button_filtered_to_selected_character'] =
    str_contains($html, 'href="/logros?guid=123"')
    && str_contains($html, '>Logros</a>');

ob_start();
View::render('armory/index', [
    'character'=>null,
    'results'=>[['guid'=>124,'name'=>'TestHunter','race'=>7,'class'=>3,'gender'=>1,'level'=>80,'online'=>0]],
    'search'=>'TestHunter','characterGuid'=>0,'tab'=>'equipo','error'=>'','pageTitle'=>'Armería',
], '');
$listHtml = (string) ob_get_clean();
$checks['results_list_shows_class_icon_with_name'] = str_contains($listHtml, '/assets/img/calculador-talentos/class-images/hunter.png') && str_contains($listHtml, 'TestHunter');


$talentSpellMap = json_decode((string) file_get_contents(dirname(__DIR__) . '/assets/data/wotlk-talent-spell-map.json'), true);
$hunterTalentMap = $talentSpellMap['classes']['Hunter']['talents'];
$rankThreeSpell = (int) $hunterTalentMap['0']['ranks'][2];
$rankTwoSpell = (int) $hunterTalentMap['1']['ranks'][1];
$hunterGlyphData = json_decode((string) file_get_contents(dirname(__DIR__) . '/assets/data/wotlk-glyph-data-335a-es.json'), true);
$hunterMajorGlyph = $hunterGlyphData['classes']['Hunter']['major'][0];
$hunterGlyphProperty = (int) ($hunterMajorGlyph['propertyId'] ?? $hunterMajorGlyph['id']);
$talentBuild = ArmoryTalentPresenter::build(
    3,
    [
        ['value' => $rankThreeSpell, 'specs' => [0]],
        ['value' => $rankTwoSpell, 'specs' => [1]],
    ],
    [
        ['spec' => 0, 'glyphs' => [$hunterGlyphProperty, 0, 0, 0, 0, 0]],
    ],
    0,
    2
);
$checks['armory_talent_spell_ids_resolve_to_correct_ranks'] =
    $talentBuild['available']
    && $talentBuild['specs'][0]['trees'][0]['talents'][0]['rank'] === 3
    && $talentBuild['specs'][1]['trees'][0]['talents'][1]['rank'] === 2;
$checks['armory_talent_build_marks_the_active_specialization'] =
    $talentBuild['specs'][0]['active'] === true
    && $talentBuild['specs'][1]['active'] === false
    && $talentBuild['specs'][0]['points'] === 3;
$checks['armory_glyph_property_resolves_to_spanish_local_glyph'] =
    $talentBuild['specs'][0]['glyphs']['major'][0]['glyph']['name'] === $hunterMajorGlyph['nameEs']
    && str_contains($talentBuild['specs'][0]['glyphs']['major'][0]['glyph']['icon'], '/assets/img/calculador-talentos/shared/global/glyphs/glifo-mayor-c.webp');

$talentCharacter = $character;
ob_start();
View::render('armory/index', [
    'character' => $talentCharacter,
    'results' => [],
    'search' => '',
    'characterGuid' => 123,
    'tab' => 'talentos',
    'error' => '',
    'pageTitle' => 'Armería',
    'talentBuilds' => $talentBuild,
    'talentError' => '',
    'pageScripts' => ['/assets/js/armory-interactions.js'],
]);
$talentHtml = (string) ob_get_clean();
$checks['armory_talents_tab_is_linked_and_renders_the_character_build'] =
    str_contains($talentHtml, 'tab=talentos')
    && str_contains($talentHtml, 'Talentos del personaje')
    && str_contains($talentHtml, 'Aspecto del halcón mejorado')
    && str_contains($talentHtml, 'Glifo de Disparo de puntería');
$checks['armory_talents_use_only_local_icon_assets'] =
    str_contains($talentHtml, '/assets/img/calculador-talentos/shared/global/talents/hunter/images/beastmastery/')
    && str_contains($talentHtml, '/assets/img/calculador-talentos/shared/global/glyphs/glifo-mayor-c.webp');
$checks['armory_talents_have_a_two_specialization_switcher'] =
    str_contains($talentHtml, 'data-armory-spec-controls')
    && str_contains($talentHtml, 'data-armory-spec-switch="0"')
    && str_contains($talentHtml, 'data-armory-spec-switch="1"')
    && str_contains($talentHtml, 'data-armory-spec-panel="0"')
    && str_contains($talentHtml, 'data-armory-spec-panel="1"');
$checks['armory_talents_have_local_accessible_hover_tooltips'] =
    str_contains($talentHtml, 'data-armory-tooltip=')
    && str_contains($talentHtml, 'tabindex="0"')
    && str_contains($talentHtml, '/assets/js/armory-interactions.js');


$repositorySource = (string) file_get_contents(dirname(__DIR__) . '/app/Models/ArmoryRepository.php');
$combatStatsFixture = [
    'maxhealth'=>1589201912,'maxpower1'=>1716668793,'strength'=>1213803,'agility'=>1325330,
    'stamina'=>156275419,'intellect'=>114442782,'spirit'=>47044601,'armor'=>3145314,
    'dodgePct'=>22.0,'parryPct'=>0.0,'blockPct'=>0.0,'resilience'=>5251,
    'resArcane'=>3740,'resFire'=>3740,'resNature'=>3740,'resFrost'=>3740,'resShadow'=>3740,
    'attackPower'=>9852640,'critPct'=>38591.2,'rangedAttackPower'=>8926257,
    'rangedCritPct'=>38540.2,'spellPower'=>172114184,'spellCritPct'=>286149.0,
];
ob_start();
View::render('armory/index', [
    'character'=>$character,'characterStats'=>$combatStatsFixture,'statsError'=>'',
    'results'=>[],'search'=>'','characterGuid'=>123,'tab'=>'stats','error'=>'','pageTitle'=>'Armería',
]);
$statsHtml = (string) ob_get_clean();
$checks['armory_character_stats_renders_all_six_groups'] =
    str_contains($statsHtml,'Estadísticas del personaje')
    && str_contains($statsHtml,'Atributos')
    && str_contains($statsHtml,'Defensa')
    && str_contains($statsHtml,'Resistencias')
    && str_contains($statsHtml,'Cuerpo a cuerpo')
    && str_contains($statsHtml,'A distancia')
    && str_contains($statsHtml,'Hechizos');
$checks['armory_character_stats_formats_real_values_and_percentages'] =
    str_contains($statsHtml,'1,589,201,912')
    && str_contains($statsHtml,'1,716,668,793')
    && str_contains($statsHtml,'22.00%')
    && str_contains($statsHtml,'38,591.20%')
    && str_contains($statsHtml,'286,149.00%');
$checks['armory_character_stats_preserves_existing_honor_gold_and_playtime'] =
    str_contains($statsHtml,'Bajas con honor')
    && str_contains($statsHtml,'Puntos Arena')
    && str_contains($statsHtml,'Oro Actual')
    && str_contains($statsHtml,'Tiempo Jugado');
$checks['armory_stats_repository_uses_optional_character_stats_table'] =
    str_contains($repositorySource,'hasTable($characters, \'character_stats\')')
    && str_contains($repositorySource,'maxpower1')
    && str_contains($repositorySource,'spellCritPct');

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
