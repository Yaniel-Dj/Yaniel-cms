<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$controller = (string) file_get_contents($root . '/app/Controllers/ForumController.php');
$repository = (string) file_get_contents($root . '/app/Models/ForumRepository.php');
$router = (string) file_get_contents($root . '/index.php');
$layout = (string) file_get_contents($root . '/app/Views/layouts/main.php');
$installer = (string) file_get_contents($root . '/install.php');
$migration = (string) file_get_contents($root . '/database/migrations/010_forum.sql');
$indexView = (string) file_get_contents($root . '/app/Views/forum/index.php');
$sectionView = (string) file_get_contents($root . '/app/Views/forum/section.php');
$topicView = (string) file_get_contents($root . '/app/Views/forum/topic.php');

$checks = [
    'forum_controller_is_registered' => str_contains($router, 'ForumController')
        && str_contains($router, "new ForumController()"),
    'public_forum_index_route_exists' => str_contains($router, "'/foro'"),
    'section_and_topic_routes_exist' => str_contains($router, "'/foro/seccion'") && str_contains($router, "'/foro/tema'"),
    'posting_routes_exist' => str_contains($router, "'/foro/crear'") && str_contains($router, "'/foro/responder'"),
    'editing_and_moderation_routes_exist' => str_contains($router, "'/foro/editar'") && str_contains($router, "'/foro/moderar'"),
    'forum_is_in_main_navigation' => str_contains($layout, '<span>Foro</span>'),
    'forum_routes_are_registered_once' => substr_count($router, 'new ForumController()') === 1
        && substr_count($router, "$router->get('/foro'") === 1,
    'forum_author_avatar_does_not_link_to_unsupported_account_profile' => !str_contains($sectionView, '/perfil?account=')
        && str_contains($sectionView, 'forum-topic-author-avatar'),
    'forum_uses_csrf_and_login_guards' => str_contains($controller, 'Guard::login()') && str_contains($controller, 'Guard::post()'),
    'forum_uses_prepared_queries' => str_contains($repository, '$this->pdo->prepare('),
    'topic_and_reply_content_is_escaped' => str_contains($topicView, 'nl2br(Http::escape($topic[\'content\']))')
        && str_contains($topicView, 'nl2br(Http::escape($reply[\'content\']))'),
    'topics_and_replies_are_paginated' => str_contains($controller, 'TOPICS_PER_PAGE') && str_contains($controller, 'REPLIES_PER_PAGE'),
    'topic_creation_and_reply_permissions_are_checked' => str_contains($controller, 'topic_gm_level') && str_contains($controller, 'reply_gm_level'),
    'reply_deletion_is_limited_to_owner_window_or_staff' => str_contains($controller, 'time() <= $createdAt + 1800') && str_contains($controller, '$gmLevel < 1'),
    'moderation_supports_pin_lock_and_delete' => str_contains($controller, "'pin'") && str_contains($controller, "'lock'") && str_contains($controller, "'delete'"),
    'custom_profile_image_endpoint_checks_gm_level' => str_contains($controller, '$gmLevel < 3') && str_contains($controller, "ProfileAvatarCatalog::isUploadedFilename"),
    'migration_creates_four_forum_tables' => str_contains($migration, 'CREATE TABLE IF NOT EXISTS web_forum_categories')
        && str_contains($migration, 'CREATE TABLE IF NOT EXISTS web_forums')
        && str_contains($migration, 'CREATE TABLE IF NOT EXISTS web_forum_topics')
        && str_contains($migration, 'CREATE TABLE IF NOT EXISTS web_forum_replies'),
    'migration_seeds_initial_sections' => str_contains($migration, "'presentaciones'") && str_contains($migration, "'anuncios-oficiales'"),
    'official_announcements_are_gm_post_only' => str_contains($migration, "'anuncios-oficiales'") && str_contains($migration, 'SELECT id,')
        && str_contains($migration, "10, 3, 0"),
    'forum_index_has_categories_and_section_activity' => str_contains($indexView, '$sections[') && str_contains($indexView, '$section[\'last_activity\']'),
    'forum_section_has_topic_list_and_empty_state' => str_contains($sectionView, '$topics') && str_contains($sectionView, 'Esta sección todavía está vacía'),
    'installer_registers_forum_migration' => str_contains($installer, "'010', '010_forum.sql'"),
    'installer_verifies_forum_tables' => str_contains($installer, "'web_forum_categories'") && str_contains($installer, "'web_forum_replies'"),
];

$failed = array_keys(array_filter($checks, static fn(bool $passed): bool => !$passed));
foreach ($checks as $name => $passed) {
    echo ($passed ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
}
if ($failed !== []) {
    echo 'Failed checks: ' . implode(', ', $failed) . PHP_EOL;
    exit(1);
}
echo 'OK: forum routes, schema, permissions and views are wired.' . PHP_EOL;
