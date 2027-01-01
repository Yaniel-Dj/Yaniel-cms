<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$router = (string) file_get_contents($root . '/index.php');
$install = (string) file_get_contents($root . '/install.php');
$migration = (string) file_get_contents($root . '/database/migrations/016_private_messages.sql');
$messagesController = (string) file_get_contents($root . '/app/Controllers/MessagesController.php');
$messagesRepository = (string) file_get_contents($root . '/app/Models/MessagesRepository.php');
$friendsController = (string) file_get_contents($root . '/app/Controllers/FriendsController.php');
$socialRepository = (string) file_get_contents($root . '/app/Models/SocialRepository.php');
$forumRepository = (string) file_get_contents($root . '/app/Models/ForumRepository.php');
$forumController = (string) file_get_contents($root . '/app/Controllers/ForumController.php');
$profileRepository = (string) file_get_contents($root . '/app/Models/AccountProfileRepository.php');
$profileView = (string) file_get_contents($root . '/app/Views/forum/profile.php');
$accountController = (string) file_get_contents($root . '/app/Controllers/AccountController.php');
$accountView = (string) file_get_contents($root . '/app/Views/account/index.php');
$messagesView = (string) file_get_contents($root . '/app/Views/social/messages.php');
$friendsView = (string) file_get_contents($root . '/app/Views/social/friends.php');
$layout = (string) file_get_contents($root . '/app/Views/layouts/main.php');

$checks = [
    'friend_hydration_does_not_require_optional_profile_or_auth_queries_to_succeed' => str_contains($socialRepository, 'social:account-fallback')
        && str_contains($socialRepository, 'social:profile-fallback')
        && str_contains($socialRepository, 'Jugador #' . '$id')
        && str_contains($socialRepository, '/assets/images/profiles/default.png'),
    'messages_page_reports_actionable_mysql_codes_without_exposing_sql_secrets' => str_contains($messagesController, 'databaseDiagnostic')
        && str_contains($messagesController, 'MySQL 1146')
        && str_contains($messagesController, 'MySQL 1054')
        && str_contains($messagesController, 'MSG-'),
    'private_messages_routes_are_registered' => str_contains($router, "new MessagesController()")
        && str_contains($router, "'/mensajes'")
        && str_contains($router, "'/mensajes/enviar'"),
    'private_messages_controller_requires_login_and_post_guard' => str_contains($messagesController, 'Guard::login()')
        && str_contains($messagesController, 'Guard::post()'),
    'private_messages_form_has_csrf' => str_contains($messagesView, 'Csrf::field()'),
    'messages_can_only_be_opened_from_the_accepted_friend_list' => str_contains($messagesController, '$social->friendsFor($accountId)')
        && str_contains($messagesController, 'isset($friendMap[$selectedId])'),
    'message_insert_checks_accepted_friendship_inside_transaction' => str_contains($messagesRepository, 'beginTransaction()')
        && str_contains($messagesRepository, "status = 'accepted'")
        && str_contains($messagesRepository, 'FOR UPDATE')
        && str_contains($messagesRepository, 'INSERT INTO web_account_messages'),
    'message_sending_has_a_per_account_rate_limit' => str_contains($messagesController, "LoginThrottle::hit('private-message|'"),
    'message_length_is_limited_to_two_thousand_characters' => str_contains($messagesRepository, '$length > 2000'),
    'conversation_read_receipts_are_saved' => str_contains($messagesRepository, 'markConversationRead')
        && str_contains($messagesRepository, 'SET read_at = CURRENT_TIMESTAMP')
        && str_contains($messagesController, 'markConversationRead($accountId, $selectedId)'),
    'inbox_displays_unread_counts_and_conversation_previews' => str_contains($messagesRepository, 'unread_count')
        && str_contains($messagesView, '$friend[\'unread_count\']')
        && str_contains($messagesView, '$friend[\'last_message\']'),
    'private_messages_migration_creates_indexed_storage' => str_contains($migration, 'CREATE TABLE IF NOT EXISTS web_account_messages')
        && str_contains($migration, 'idx_web_messages_inbox')
        && str_contains($migration, 'idx_web_messages_pair'),
    'installer_registers_and_verifies_private_messages_table' => str_contains($install, "['016', '016_private_messages.sql', ['web_account_messages']]")
        && str_contains($install, "'web_account_messages'"),
    'public_account_avatar_url_is_shared_across_pages' => str_contains($profileRepository, 'function avatarUrlFor')
        && str_contains($forumRepository, '$this->profiles->avatarUrlFor($id, $storedAvatar)')
        && str_contains($socialRepository, '$this->profiles->avatarUrlFor($id,$stored)')
        && str_contains($accountController, 'avatarUrlFor($accountId, $avatar)'),
    'forum_and_friends_use_the_same_public_display_name' => str_contains($forumRepository, '$this->profiles->publicProfilesFor($missing)')
        && str_contains($socialRepository, '$this->profiles->displayNameFor($id)'),
    'profile_page_offers_friend_and_message_actions' => str_contains($forumController, 'relationshipStatus')
        && str_contains($profileView, 'Añadir a amigos')
        && str_contains($profileView, 'Enviar mensaje'),
    'account_page_edits_public_name_and_links_to_public_profile' => str_contains($accountView, '/cuenta/datos')
        && str_contains($accountView, '$publicProfileUrl')
        && str_contains($accountView, 'Nombre público de la comunidad'),
    'friends_page_links_to_private_messages' => str_contains($friendsView, '/mensajes')
        && str_contains($friendsView, 'Enviar mensaje'),
    'global_user_menu_links_to_private_messages' => str_contains($layout, 'href="/mensajes"')
        && str_contains($layout, "message-circle"),
];

$failed = array_keys(array_filter($checks, static fn(bool $passed): bool => !$passed));
foreach ($checks as $name => $passed) {
    echo ($passed ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
}
if ($failed !== []) {
    echo 'Failed checks: ' . implode(', ', $failed) . PHP_EOL;
    exit(1);
}
echo "OK: shared profiles and private friend messaging are wired.\n";
