<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$controller = (string) file_get_contents($root . '/app/Controllers/ForumController.php');
$repository = (string) file_get_contents($root . '/app/Models/ForumRepository.php');
$accountRepository = (string) file_get_contents($root . '/app/Models/AccountRepository.php');
$socialRepository = (string) file_get_contents($root . '/app/Models/SocialRepository.php');
$messagesController = (string) file_get_contents($root . '/app/Controllers/MessagesController.php');
$friendsController = (string) file_get_contents($root . '/app/Controllers/FriendsController.php');
$messagesView = (string) file_get_contents($root . '/app/Views/social/messages.php');
$friendsView = (string) file_get_contents($root . '/app/Views/social/friends.php');
$bootstrap = (string) file_get_contents($root . '/app/bootstrap.php');
$profileRepository = (string) file_get_contents($root . '/app/Models/AccountProfileRepository.php');
$router = (string) file_get_contents($root . '/index.php');
$routerCore = (string) file_get_contents($root . '/app/Core/Router.php');
$layout = (string) file_get_contents($root . '/app/Views/layouts/main.php');
$installer = (string) file_get_contents($root . '/install.php');
$migration = (string) file_get_contents($root . '/database/migrations/010_forum.sql');
$indexView = (string) file_get_contents($root . '/app/Views/forum/index.php');
$sectionView = (string) file_get_contents($root . '/app/Views/forum/section.php');
$topicView = (string) file_get_contents($root . '/app/Views/forum/topic.php');
$forumStyles = (string) file_get_contents($root . '/assets/css/forum.css');
$visuals = (string) file_get_contents($root . '/app/Services/ForumVisuals.php');
$socialRank = (string) file_get_contents($root . '/app/Services/SocialRank.php');
$adminController = (string) file_get_contents($root . '/app/Controllers/AdminController.php');
$adminView = (string) file_get_contents($root . '/app/Views/admin/index.php');
$socialRankMigration = (string) file_get_contents($root . '/database/migrations/012_social_friends_ranks.sql');
$socialMigration = (string) file_get_contents($root . '/database/migrations/011_forum_social.sql');
$imageService = (string) file_get_contents($root . '/app/Services/ForumImageService.php');
$profileView = (string) file_get_contents($root . '/app/Views/forum/profile.php');
$notificationsView = (string) file_get_contents($root . '/app/Views/forum/notifications.php');
$toolbarView = (string) file_get_contents($root . '/app/Views/forum/toolbar.php');
$newTopicView = (string) file_get_contents($root . '/app/Views/forum/new-topic.php');
require_once $root . '/app/Services/ForumVisuals.php';

$checks = [
    'social_rank_uses_all_seven_local_animated_badges' => str_contains($socialRank, "'administrator' => '/assets/images/social-ranks/administrador-brillos.gif'")
        && str_contains($socialRank, "'gm-1' => '/assets/images/social-ranks/gm-nivel-1-brillos.gif'")
        && str_contains($socialRank, "'gm-2' => '/assets/images/social-ranks/gm-nivel-2-brillos.gif'")
        && str_contains($socialRank, "'gm-3' => '/assets/images/social-ranks/gm-nivel-3-brillos.gif'")
        && str_contains($socialRank, "'player' => '/assets/images/social-ranks/jugador-brillos.gif'")
        && str_contains($socialRank, "'vip' => '/assets/images/social-ranks/vip-brillos.gif'")
        && str_contains($socialRank, "'ultravip' => '/assets/images/social-ranks/ultravip-brillos.gif'"),
    'administrator_badge_keeps_gm_level_four_threshold' => str_contains($socialRank, '$gmLevel >= 4 => self::make(\'administrator\', \'ADMINISTRADOR\')')
        && str_contains($socialRank, "self::make('administrator', 'ADMINISTRADOR')"),
    'gm_badges_are_derived_from_emulator_account_access' => str_contains($socialRank, 'AccountRepository())->gmLevel($id)')
        && str_contains($socialRank, "self::make('gm-1', 'GM NIVEL 1')")
        && str_contains($socialRank, "self::make('gm-2', 'GM NIVEL 2')")
        && str_contains($socialRank, "self::make('gm-3', 'GM NIVEL 3')"),
    'normal_accounts_default_to_player_and_social_rank_is_whitelisted' => str_contains($socialRank, "self::make('player', 'JUGADOR')")
        && str_contains($socialRank, "['player', 'vip', 'ultravip']"),
    'vip_assignment_action_is_admin_guarded' => str_contains($adminController, "case 'user_social_rank'")
        && str_contains($adminController, 'Guard::admin(); Guard::post();')
        && str_contains($adminController, '\\Yaniel\\Services\\SocialRank::assign'),
    'gm_panel_exposes_vip_and_ultravip_for_normal_accounts' => str_contains($adminView, 'user_social_rank')
        && str_contains($adminView, "'vip'=>'VIP'")
        && str_contains($adminView, "'ultravip'=>'UltraVIP'")
        && str_contains($adminView, 'Insignia GM automática'),
    'social_rank_migration_creates_account_rank_storage' => str_contains($socialRankMigration, 'CREATE TABLE IF NOT EXISTS web_account_social_profiles')
        && str_contains($socialRankMigration, "ENUM('player','vip','ultravip')"),
    'forum_controller_is_registered' => str_contains($router, 'ForumController')
        && str_contains($router, "new ForumController()"),
    'public_forum_index_route_exists' => str_contains($router, "'/foro'"),
    'section_and_topic_routes_exist' => str_contains($router, "'/foro/seccion'") && str_contains($router, "'/foro/tema'"),
    'posting_routes_exist' => str_contains($router, "'/foro/crear'") && str_contains($router, "'/foro/responder'"),
    'editing_and_moderation_routes_exist' => str_contains($router, "'/foro/editar'") && str_contains($router, "'/foro/moderar'"),
    'forum_is_in_main_navigation' => str_contains($layout, '<span>Foro</span>'),
    'forum_routes_are_registered_once' => substr_count($router, 'new ForumController()') === 1
        && str_contains($router, "'/foro'"),
    'forum_author_avatar_does_not_link_to_unsupported_account_profile' => !str_contains($sectionView, '/perfil?account=')
        && str_contains($sectionView, 'forum-topic-author-avatar'),
    'forum_uses_csrf_and_login_guards' => str_contains($controller, 'Guard::login()') && str_contains($controller, 'Guard::post()'),
    'forum_uses_prepared_queries' => str_contains($repository, '$this->pdo->prepare('),
    'gm_and_ultravip_badges_are_independent_and_render_together' => str_contains($socialRank, 'public static function allFromResolvedData(int $gmLevel, string $storedKey)')
        && str_contains($socialRank, "\$key === 'vip' || \$key === 'ultravip'")
        && str_contains($repository, "'ranks' => \$badges")
        && str_contains($socialRepository, "'ranks'=>\$badges")
        && str_contains($profileView, 'foreach ($rankBadges as $rankBadge)')
        && str_contains($topicView, 'foreach ($topicAuthorBadges as $rankBadge)')
        && str_contains($friendsView, '$renderBadges($profile)')
        && str_contains($messagesView, '$renderBadges($friend)'),
    'messages_and_friends_show_actionable_schema_errors_instead_of_generic_blank_output' => str_contains($messagesController, 'MySQL 1146')
        && str_contains($messagesController, 'MySQL 1054')
        && str_contains($messagesController, 'migraciones 012 y 016')
        && str_contains($friendsController, 'migraciones 012')
        && str_contains($messagesView, 'SERVICIO TEMPORALMENTE NO DISPONIBLE')
        && str_contains($friendsView, 'No se pudo cargar Amigos'),
    'global_exceptions_show_a_controlled_500_and_unknown_routes_remain_404' => str_contains($bootstrap, 'La página no pudo cargarse')
        && str_contains($bootstrap, 'Referencia:')
        && str_contains($routerCore, 'http_response_code(404)'),
    'forum_account_names_survive_gm_metadata_lookup_failures' => str_contains($accountRepository, 'SELECT id, username FROM account WHERE id IN (')
        && str_contains($accountRepository, 'FROM account_access WHERE ')
        && str_contains($accountRepository, '[forum:authors:gm-level]'),
    'forum_shows_shared_public_display_name_with_game_username_fallback' => str_contains($repository, '$this->profiles->publicProfilesFor($missing)')
        && str_contains($repository, '$this->accounts->publicSummariesFor($missing)')
        && str_contains($repository, "\$account['username'] ?? ''"),
    'topic_and_reply_content_is_escaped' => str_contains($topicView, 'nl2br(Http::escape($topic[\'content\']))')
        && str_contains($topicView, 'nl2br(Http::escape($reply[\'content\']))'),
    'topic_pages_are_not_cached_between_visits_or_accounts' =>
        str_contains($controller, "header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0')")
        && str_contains($controller, "header('Pragma: no-cache')"),
    'topics_and_replies_are_paginated' => str_contains($controller, 'TOPICS_PER_PAGE') && str_contains($controller, 'REPLIES_PER_PAGE'),
    'topic_creation_and_reply_permissions_are_checked' => str_contains($controller, 'topic_gm_level') && str_contains($controller, 'reply_gm_level'),
    'reply_deletion_is_limited_to_owner_window_or_staff' => str_contains($controller, 'time() <= $createdAt + 1800') && str_contains($controller, '$gmLevel < 1'),
    'moderation_supports_pin_lock_and_delete' => str_contains($controller, "'pin'") && str_contains($controller, "'lock'") && str_contains($controller, "'delete'"),
    'forum_avatar_endpoint_serves_valid_uploaded_profiles_without_gm_level_gate' => str_contains($controller, 'ProfileAvatarCatalog::isUploadedFilename($storedAvatar)')
        && !str_contains($controller, '$gmLevel < 3')
        && str_contains($controller, "'/uploads/perfiles/' . \$storedAvatar"),
    'forum_profile_route_disables_personalized_page_cache' => str_contains($controller, "header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0')")
        && str_contains($controller, "header('Pragma: no-cache')"),
    'forum_avatar_route_verifies_mime_and_serves_animations_inline' => str_contains($controller, 'FILEINFO_MIME_TYPE')
        && str_contains($controller, 'Content-Disposition: inline; filename=')
        && str_contains($controller, 'image/gif')
        && str_contains($controller, 'image/webp'),
    'forum_profile_avatar_and_rank_are_loaded_without_lazy_delay' => str_contains($profileView, 'loading="eager"')
        && str_contains($profileView, 'fetchpriority="high"'),
    'forum_author_displays_uploaded_profile_image_through_shared_avatar_resolver' => str_contains($repository, '$this->profiles->avatarUrlFor($id, $storedAvatar)')
        && str_contains($profileRepository, 'ProfileAvatarCatalog::isUploadedFilename($storedAvatar)'),
    'forum_uploaded_avatar_requires_an_existing_file_and_uses_a_cache_busting_url' => str_contains($profileRepository, 'clearstatcache(true, $path)')
        && str_contains($profileRepository, 'is_file($path) && is_readable($path)')
        && str_contains($profileRepository, "'&v=' . rawurlencode(\$version)")
        && str_contains($profileRepository, 'filemtime($path)')
        && str_contains($profileRepository, 'filesize($path)'),
    'forum_rank_gif_is_not_cropped_or_circular' => str_contains($forumStyles, '.forum-post-author img.yaniel-rank-image')
        && str_contains($forumStyles, 'max-height:30px')
        && str_contains($forumStyles, 'border-radius:0'),
    'migration_creates_four_forum_tables' => str_contains($migration, 'CREATE TABLE IF NOT EXISTS web_forum_categories')
        && str_contains($migration, 'CREATE TABLE IF NOT EXISTS web_forums')
        && str_contains($migration, 'CREATE TABLE IF NOT EXISTS web_forum_topics')
        && str_contains($migration, 'CREATE TABLE IF NOT EXISTS web_forum_replies'),
    'migration_seeds_initial_sections' => str_contains($migration, "'presentaciones'") && str_contains($migration, "'anuncios-oficiales'"),
    'official_announcements_are_gm_post_only' => str_contains($migration, "'anuncios-oficiales'") && str_contains($migration, 'SELECT id,')
        && str_contains($migration, "10, 3, 0"),
    'forum_index_has_categories_and_section_activity' => str_contains($indexView, '$sections[') && str_contains($indexView, '$section[\'last_activity\']'),
    'forum_index_uses_original_blizzcms_artwork' => str_contains($indexView, 'ForumVisuals::categoryIcon') && str_contains($indexView, 'ForumVisuals::sectionIcon'),
    'forum_section_uses_original_blizzcms_artwork' => str_contains($sectionView, 'ForumVisuals::sectionIcon'),
    'forum_visuals_use_local_forum_asset_directory' => str_contains($visuals, "'/assets/images/forums/forums/'"),
    'forum_original_artwork_contains_twenty_png_files' => count(glob($root . '/assets/images/forums/forums/forum_*.png') ?: []) === 20,
    'forum_visual_map_returns_known_blizzcms_icons' => \Yaniel\Services\ForumVisuals::sectionIcon('mazmorras-y-bandas') === '/assets/images/forums/forums/forum_001.png'
        && \Yaniel\Services\ForumVisuals::sectionIcon('ayuda-en-el-juego') === '/assets/images/forums/forums/forum_018.png',
    'forum_section_has_topic_list_and_empty_state' => str_contains($sectionView, '$topics') && str_contains($sectionView, 'Esta sección todavía está vacía'),
    'installer_registers_forum_migration' => str_contains($installer, "'010', '010_forum.sql'"),
    'installer_verifies_forum_tables' => str_contains($installer, "'web_forum_categories'") && str_contains($installer, "'web_forum_replies'"),
    'social_migration_creates_notifications_reactions_and_attachments' => str_contains($socialMigration, 'web_forum_notifications')
        && str_contains($socialMigration, 'web_forum_reactions') && str_contains($socialMigration, 'web_forum_attachments'),
    'social_migration_is_registered_and_verified_by_installer' => str_contains($installer, "'011', '011_forum_social.sql'")
        && str_contains($installer, "'web_forum_notifications'") && str_contains($installer, "'web_forum_reactions'"),
    'forum_notifications_and_reactions_have_routes' => str_contains($router, "'/foro/notificaciones'")
        && str_contains($router, "'/foro/reaccion'") && str_contains($router, "'/foro/notificaciones/leer'"),
    'forum_public_profiles_and_images_have_routes' => str_contains($router, "'/foro/usuario'") && str_contains($router, "'/foro/imagen'"),
    'forum_image_uploads_are_limited_and_mime_checked' => str_contains($imageService, 'MAX_FILES = 3')
        && str_contains($imageService, 'MAX_BYTES = 5242880') && str_contains($imageService, "'image/webp'"),
    'forum_attachment_paths_support_legacy_upload_directories' => str_contains($imageService, "'/uploads/forum'")
        && str_contains($imageService, "'/public/uploads/foro'")
        && str_contains($imageService, "'/public_html/uploads/foro'")
        && str_contains($imageService, 'is_file($candidate) && is_readable($candidate)'),
    'forum_attachment_mime_comes_from_the_actual_image_file' => str_contains($controller, 'detectForumImageMime($path)')
        && str_contains($controller, 'getimagesize($path)')
        && str_contains($controller, 'Missing or unreadable attachment file'),
    'forum_profile_uses_bulk_shared_account_name_avatar_and_frame' => str_contains($repository, '$this->profiles->publicProfilesFor($missing)')
        && str_contains($repository, '$this->profiles->avatarUrlFor($id, $storedAvatar)')
        && str_contains($repository, "'avatar_frame' =>"),
    'forum_images_are_uploaded_as_multipart' => str_contains($newTopicView, 'enctype="multipart/form-data"')
        && str_contains($topicView, 'enctype="multipart/form-data"'),
    'forum_topic_and_reply_views_render_attachments_and_reactions' => str_contains($topicView, 'forum-attachments')
        && str_contains($topicView, 'forum-reaction-button'),
    'forum_author_links_open_public_profiles' => str_contains($sectionView, '/foro/usuario?id=')
        && str_contains($topicView, '/foro/usuario?id='),
    'forum_profile_and_notification_views_exist' => str_contains($profileView, 'reactions_received')
        && str_contains($notificationsView, 'Marcar todas como leídas')
        && str_contains($toolbarView, 'forum-unread-badge'),
    'forum_notification_delivery_avoids_self_notifications' => str_contains($repository, '$recipientId !== $authorId')
        && str_contains($repository, '$recipientId !== $accountId'),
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
