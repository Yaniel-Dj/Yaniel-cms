<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use Yaniel\Models\MountCatalog;

$root = dirname(__DIR__);
$mounts = MountCatalog::all();
$spellIds = MountCatalog::spellIds();
$controller = (string) file_get_contents($root . '/app/Controllers/ArmoryController.php');
$repository = (string) file_get_contents($root . '/app/Models/ArmoryRepository.php');
$partial = (string) file_get_contents($root . '/app/Views/armory/partials/character.php');
$mountView = (string) file_get_contents($root . '/app/Views/armory/partials/mounts.php');
$css = (string) file_get_contents($root . '/assets/css/armory-mounts.css');
$js = (string) file_get_contents($root . '/assets/js/armory-mounts.js');
$metadata = (string) file_get_contents($root . '/app/Models/ArmoryCollectionMetadata.php');
$mountCatalogSource = (string) file_get_contents($root . '/app/Models/MountCatalog.php');
$mountAdminSource = (string) file_get_contents($root . '/app/Services/MountAdminService.php');
$adminMountView = (string) file_get_contents($root . '/app/Views/admin/index.php');
$customMounts = array_values(array_filter($mounts, static fn(array $mount): bool => !empty($mount['custom'])));
$customItemEntries = [];
foreach ($customMounts as $mount) foreach ((array) ($mount['item_entries'] ?? []) as $itemEntry) $customItemEntries[] = (int) $itemEntry;

$keys = array_column($mounts, 'key');
$flatSpellIds = [];
foreach ($mounts as $mount) {
    foreach ($mount['spell_ids'] as $spellId) $flatSpellIds[] = $spellId;
}

$checks = [
    'local_catalog_loads_at_least_240_wotlk_mounts' => count($mounts) >= 240,
    'catalog_contains_acherus_deathcharger' => in_array(48778, $spellIds, true),
    'world_metadata_resolver_exists' => str_contains($repository, 'ArmoryCollectionMetadata::enrichMounts'),
    'shared_world_metadata_uses_persistent_cache' => str_contains($metadata, 'CACHE_TTL_SECONDS') && str_contains($metadata, 'storage/cache') && str_contains($metadata, 'flock'),
    'shared_world_metadata_cache_expires_after_twelve_hours' => str_contains($metadata, 'private const CACHE_TTL_SECONDS = 43200'),
    'metadata_cache_is_invalidated_when_local_catalogue_changes' => str_contains($metadata, 'catalogueFingerprint') && str_contains($metadata, 'hash_equals'),
    'metadata_cache_does_not_persist_failed_database_lookups' => str_contains($metadata, 'buildEnrichedCatalogue') && str_contains($metadata, '$result !== null'),
    'world_metadata_reads_wotlk_mount_items' => str_contains($metadata, 'FROM item_template WHERE class = 15') && str_contains($metadata, '$kind === \'mount\' ? [5]'),
    'world_metadata_reads_vendor_loot_and_quests' => str_contains($metadata, 'FROM npc_vendor') && str_contains($metadata, 'FROM creature_loot_template') && str_contains($metadata, 'FROM quest_template'),
    'world_metadata_reads_shared_loot_references' => str_contains($metadata, 'JOIN reference_loot_template rl ON rl.Entry = cl.Reference') && str_contains($metadata, 'JOIN reference_loot_template rl ON rl.Entry = gl.Reference'),
    'world_metadata_reads_quest_choice_rewards' => str_contains($metadata, 'RewardChoiceItemID{$i}'),
    'world_metadata_reads_achievement_rewards' => str_contains($metadata, 'FROM achievement_reward'),
    'world_metadata_resolves_npc_spawn_zones' => str_contains($metadata, 'FROM creature WHERE id IN') && str_contains($metadata, 'npc_locations'),
    'world_metadata_uses_verified_faction_flags' => str_contains($metadata, 'FlagsExtra bit 1 = Horde and bit 2 = Alliance'),
    'catalog_excludes_riding_skill_as_mount' => !in_array(828, $spellIds, true),
    'catalog_groups_spell_variants_into_one_mount' => count(array_filter($mounts, static fn(array $m): bool => $m['key'] === 'argentwarhorse' && count($m['spell_ids']) === 2)) === 1,
    'catalog_has_unique_mount_keys' => count($keys) === count(array_unique($keys)),
    'yaniel_custom_seed_is_loaded_separately' => str_contains($mountCatalogSource, 'mounts_custom_yaniel.json'),
    'catalog_contains_all_115_yaniel_custom_mounts' => count($customMounts) === 115,
    'custom_mounts_include_exact_learned_spell_range' => in_array(123456, $spellIds, true) && in_array(150054, $spellIds, true) && in_array(150167, $spellIds, true),
    'custom_mount_item_entries_are_unique_and_complete' => count($customItemEntries) === 115 && count(array_unique($customItemEntries)) === 115 && min($customItemEntries) === 445081 && max($customItemEntries) === 445195,
    'custom_mounts_preserve_confirmed_requirements_without_inventing_speed' => count(array_filter($customMounts, static fn(array $m): bool => $m['type'] === 'flying' && $m['required_level'] === 70 && $m['riding_skill'] === 300 && $m['speed_percent'] === null)) === 115 && str_contains($metadata, "empty(\$entry['custom'])"),
    'custom_mounts_are_available_to_local_image_admin' => str_contains($mountAdminSource, 'MountCatalog::all()') && str_contains($adminMountView, 'mount_update'),
    'catalog_has_spanish_names_for_mounts' => count(array_filter($mounts, static fn(array $m): bool => trim((string) ($m['name_es'] ?? '')) !== '')) >= 200,
    'catalog_does_not_expose_english_mount_names' => count(array_filter($mounts, static fn(array $m): bool => array_key_exists('name_en', $m))) === 0,
    'catalog_has_unique_spell_ids' => count($flatSpellIds) === count(array_unique($flatSpellIds)),
    'catalog_uses_only_supported_mount_types' => count(array_filter($mounts, static fn(array $m): bool => !in_array($m['type'], ['ground', 'flying', 'aquatic'], true))) === 0,
    'catalog_contains_sea_turtle_as_aquatic' => count(array_filter($mounts, static fn(array $m): bool => $m['key'] === 'seaturtle' && $m['type'] === 'aquatic')) === 1,
    'armory_accepts_mount_tab' => str_contains($controller, "'reputacion', 'talentos', 'monturas'"),
    'mount_tab_loads_its_own_styles_and_script' => str_contains($controller, '/assets/css/armory-mounts.css') && str_contains($controller, '/assets/js/armory-mounts.js'),
    'mounts_are_read_from_character_spell' => str_contains($repository, 'FROM character_spell') && str_contains($repository, 'specMask > 0'),
    'mount_list_is_scoped_to_character_guid' => str_contains($repository, 'WHERE guid = ? AND specMask > 0'),
    'mounts_tab_is_linked_inside_armory' => str_contains($partial, 'tab=monturas') && str_contains($partial, "require __DIR__ . '/mounts.php'"),
    'view_displays_collected_and_missing_states' => str_contains($mountView, "data-mount-status") && str_contains($mountView, 'is-owned') && str_contains($mountView, 'is-missing'),
    'view_shows_local_mount_category_art' => str_contains($mountView, '/assets/images/mounts/') && str_contains($mountView, '/uploads/monturas/'),
    'view_has_wotlk_riding_requirements_guide' => str_contains($mountView, 'mount-riding-guide') && str_contains($mountView, '310%'),
    'view_has_advanced_wiki_filters' => str_contains($mountView, 'id="mount-source"') && str_contains($mountView, 'id="mount-faction"') && str_contains($mountView, 'id="mount-speed"') && str_contains($mountView, 'id="mount-reputation"'),
    'view_exposes_custom_mount_source_and_item_ids' => str_contains($mountView, "'custom'=>'Personalizada'") && str_contains($mountView, 'Objeto de aprendizaje'),
    'view_has_mount_detail_dialog_and_acquisition_fields' => str_contains($mountView, 'mount-detail-dialog') && str_contains($mountView, 'Probabilidad de botín') && str_contains($mountView, 'Vendedor / jefe / NPC'),
    'filters_support_search_status_and_type' => str_contains($mountView, 'id="mount-search"') && str_contains($mountView, 'id="mount-status"') && str_contains($mountView, 'id="mount-type"'),
    'javascript_applies_advanced_filters_and_detail_dialog' => str_contains($js, "'source'") && str_contains($js, "'reputation'") && str_contains($js, 'showModal') && str_contains($js, 'applyFilters'),
    'css_includes_responsive_cards_and_detail_dialog' => str_contains($css, '@media(max-width:520px)') && str_contains($css, '.mount-collection-card[hidden]') && str_contains($css, '.mount-detail-dialog'),
    'local_artwork_files_exist' => is_file($root . '/assets/images/mounts/ground.svg') && is_file($root . '/assets/images/mounts/flying.svg') && is_file($root . '/assets/images/mounts/aquatic.svg'),
];

$adminController=(string)file_get_contents($root.'/app/Controllers/AdminController.php');
$adminView=(string)file_get_contents($root.'/app/Views/admin/index.php');
$mountAdmin=(string)file_get_contents($root.'/app/Services/MountAdminService.php');
$checks['admin_has_mount_management_tab']=str_contains($adminController,"'monturas'")&&str_contains($adminView,'mount_update');
$checks['mount_admin_supports_local_image_upload_and_spanish_name']=str_contains($mountAdmin,'uploads/monturas')&&str_contains($mountAdmin,'name_es');
$checks['catalog_merges_admin_mount_overrides']=str_contains((string)file_get_contents($root.'/app/Models/MountCatalog.php'),'mounts_overrides.json');
$mountOverrides=json_decode((string)file_get_contents($root.'/storage/data/mounts_overrides.json'),true) ?: [];
$uploadedMountImages=[];
foreach($mountOverrides as $override){
    foreach((array)($override['images'] ?? [$override['image'] ?? '']) as $image){
        if(is_string($image) && preg_match('/^IMG_(?:3859|386[0-9]|387[0-9]|388[0-8]|389[1-8])\\.webp$/',$image)) $uploadedMountImages[$image]=is_file($root.'/uploads/monturas/'.$image);
    }
}
$checks['new_mount_uploads_are_all_assigned_and_exist']=count($uploadedMountImages)===38 && !in_array(false,$uploadedMountImages,true);
$checks['catalog_exposes_multiple_mount_images_for_detail_gallery']=str_contains((string)file_get_contents($root.'/app/Models/MountCatalog.php'),"'images'=>") && str_contains($mountView,'mount-detail-gallery');
$failed = array_keys(array_filter($checks, static fn(bool $passed): bool => !$passed));
foreach ($checks as $name => $passed) echo ($passed ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
if ($failed !== []) {
    echo 'Failed checks: ' . implode(', ', $failed) . PHP_EOL;
    exit(1);
}
echo 'OK: local WotLK mount collection checks passed.' . PHP_EOL;
