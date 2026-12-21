<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$repository = (string) file_get_contents($root . '/app/Models/CharacterRepository.php');
$controller = (string) file_get_contents($root . '/app/Controllers/PublicPageController.php');
$routes = (string) file_get_contents($root . '/index.php');
$layout = (string) file_get_contents($root . '/app/Views/layouts/main.php');
$listView = (string) file_get_contents($root . '/app/Views/guilds/index.php');
$detailView = (string) file_get_contents($root . '/app/Views/guilds/show.php');
$css = (string) file_get_contents($root . '/assets/css/guilds.css');

$checks = [
    'guild_queries_validate_core_tables_and_columns' => str_contains($repository, 'private function guildSchema()') && str_contains($repository, "GameCoreSchema::hasTable(" . '$pdo' . ", 'guild_member')"),
    'directory_lists_all_guilds_without_top_limit' => str_contains($repository, 'guildDirectoryCount') && str_contains($repository, 'guildDirectory(string $search') && str_contains($repository, 'SELECT COUNT(*) FROM guild'),
    'directory_search_and_pagination_are_parameterized' => str_contains($repository, 'g.name LIKE ?') && str_contains($repository, 'LIMIT {$offset},{$limit}'),
    'guild_detail_exposes_member_roster_fields' => str_contains($repository, 'guildMembers(int $guildId') && str_contains($repository, 'c.guid,c.name,c.level,c.race,c.class,c.gender,c.online'),
    'guild_controller_supports_listing_and_detail_pages' => str_contains($controller, "View::render('guilds/index'") && str_contains($controller, "View::render('guilds/show'") && str_contains($controller, 'guildMemberCount'),
    'public_guild_routes_and_navigation_are_registered' => str_contains($routes, "'/hermandades'") && str_contains($routes, "'/hermandad'") && str_contains($layout, 'href="/hermandades"'),
    'guild_views_link_to_character_armory_and_show_online_state' => str_contains($detailView, 'CharacterIcons::avatar') && str_contains($detailView, 'CharacterIcons::identity') && str_contains($detailView, '/armeria?guid=') && str_contains($detailView, 'En línea'),
    'guild_directory_has_search_and_member_links' => str_contains($listView, 'name="buscar"') && str_contains($listView, 'Ver participantes') && str_contains($listView, 'guild-pagination'),
    'guild_styles_are_responsive' => str_contains($css, '@media(max-width:640px)') && str_contains($css, '.guild-directory-grid'),
];

$failed = array_keys(array_filter($checks, static fn(bool $passed): bool => !$passed));
foreach ($checks as $name => $passed) {
    echo ($passed ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
}
if ($failed !== []) {
    echo 'Failed checks: ' . implode(', ', $failed) . PHP_EOL;
    exit(1);
}
echo "OK: public guild directory checks passed." . PHP_EOL;
