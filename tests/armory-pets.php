<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
use Yaniel\Models\PetCatalog;
$root = dirname(__DIR__);
$pets = PetCatalog::all();
$ids = PetCatalog::spellIds();
$c = (string) file_get_contents($root . '/app/Controllers/ArmoryController.php');
$r = (string) file_get_contents($root . '/app/Models/ArmoryRepository.php');
$v = (string) file_get_contents($root . '/app/Views/armory/partials/character.php');
$p = (string) file_get_contents($root . '/app/Views/armory/partials/pets.php');
$m = (string) file_get_contents($root . '/app/Models/ArmoryCollectionMetadata.php');
$checks = [
 'catalog_has_companion_pets' => count($pets) >= 7,
 'catalog_contains_mechanical_squirrel' => in_array(4055, $ids, true),
 'catalog_contains_phoenix_hatchling' => in_array(46599, $ids, true),
 'catalog_has_unique_keys' => count(array_column($pets, 'key')) === count(array_unique(array_column($pets, 'key'))),
 'armory_accepts_pet_tab' => str_contains($c, "'mascotas'"),
 'collection_reads_character_spell' => str_contains($r, 'findPetCollection') && str_contains($r, 'FROM character_spell'),
 'collection_discovers_pet_items_from_world' => str_contains($r, 'ArmoryCollectionMetadata::discoverPets') && str_contains($m, '$kind === \'mount\' ? [5] : [2, 3]'),
 'metadata_reads_pet_vendor_loot_and_quest_sources' => str_contains($m, 'FROM npc_vendor') && str_contains($m, 'FROM creature_loot_template') && str_contains($m, 'FROM quest_template'),
 'collection_is_scoped_to_guid' => str_contains($r, 'WHERE guid = ? AND specMask > 0'),
 'pet_tab_is_linked' => str_contains($v, 'tab=mascotas') && str_contains($v, "require __DIR__ . '/pets.php'"),
 'pet_view_has_progress_and_filters' => str_contains($p, 'petCounts') && str_contains($p, 'id="mount-search"') && str_contains($p, 'id="mount-status"') && str_contains($p, 'id="mount-type"'),
 'pet_view_opens_shared_detail_dialog' => str_contains($p, 'data-mount-detail') && str_contains($p, 'data-mount-detail-content') && str_contains($p, 'mount-detail-dialog'),
 'pet_detail_shows_acquisition_fields' => str_contains($p, 'Vendedor / jefe / NPC') && str_contains($p, 'Zona / ubicación') && str_contains($p, 'Probabilidad de botín') && str_contains($p, 'Hechizo'),
 'local_pet_art_exists' => is_file($root . '/assets/images/pets/companion.svg'),
];
$failed = array_keys(array_filter($checks, static fn(bool $ok): bool => !$ok));
foreach ($checks as $name => $ok) echo ($ok ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
if ($failed) { fwrite(STDERR, 'Failed: ' . implode(', ', $failed) . PHP_EOL); exit(1); }
echo "OK: companion pet collection checks passed." . PHP_EOL;
