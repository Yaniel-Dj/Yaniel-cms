<?php
declare(strict_types=1);
require dirname(__DIR__) . '/storage/yaniel-mail/app/bootstrap.php';
$user = require_auth();
ensure_mail_trash_schema();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$folder = strtolower(trim((string) ($_GET['folder'] ?? 'inbox')));
if (!in_array($folder, ['inbox', 'sent', 'trash'], true)) $folder = 'inbox';
$userId = (int) $user['id'];
if (!$id) { http_response_code(404); exit('Mensaje no encontrado.'); }

$side = $folder === 'sent' ? 'sender' : 'recipient';
if ($folder === 'trash') {
    $q = db()->prepare(
        'SELECT m.*, s.username AS sender_username, s.display_name AS sender_name,
                s.email_address AS sender_email, r.username AS recipient_username,
                r.display_name AS recipient_name, r.email_address AS recipient_email
         FROM yaniel_mail_messages m
         JOIN yaniel_mail_users s ON s.id = m.sender_id
         JOIN yaniel_mail_users r ON r.id = m.recipient_id
         WHERE m.id = ? AND (
             (m.recipient_id = ? AND m.recipient_deleted_at IS NOT NULL AND m.recipient_purged_at IS NULL)
             OR (m.sender_id = ? AND m.sender_deleted_at IS NOT NULL AND m.sender_purged_at IS NULL)
         ) LIMIT 1'
    );
    $q->execute([$id, $userId, $userId]);
} elseif ($side === 'sender') {
    $q = db()->prepare(
        'SELECT m.*, s.username AS sender_username, s.display_name AS sender_name,
                s.email_address AS sender_email, r.username AS recipient_username,
                r.display_name AS recipient_name, r.email_address AS recipient_email
         FROM yaniel_mail_messages m
         JOIN yaniel_mail_users s ON s.id = m.sender_id
         JOIN yaniel_mail_users r ON r.id = m.recipient_id
         WHERE m.id = ? AND m.sender_id = ? AND m.sender_deleted_at IS NULL AND m.sender_purged_at IS NULL LIMIT 1'
    );
    $q->execute([$id, $userId]);
} else {
    $q = db()->prepare(
        'SELECT m.*, s.username AS sender_username, s.display_name AS sender_name,
                s.email_address AS sender_email, r.username AS recipient_username,
                r.display_name AS recipient_name, r.email_address AS recipient_email
         FROM yaniel_mail_messages m
         JOIN yaniel_mail_users s ON s.id = m.sender_id
         JOIN yaniel_mail_users r ON r.id = m.recipient_id
         WHERE m.id = ? AND m.recipient_id = ? AND m.recipient_deleted_at IS NULL AND m.recipient_purged_at IS NULL LIMIT 1'
    );
    $q->execute([$id, $userId]);
}
$message = $q->fetch();
if (!$message) { http_response_code(404); exit('Mensaje no encontrado.'); }

$isSender = (int) $message['sender_id'] === $userId;
$isSystemMessage = str_starts_with(strtolower((string) $message['sender_email']), 'noreply@');
if (!$isSender && $message['read_at'] === null && $folder !== 'trash') {
    db()->prepare('UPDATE yaniel_mail_messages SET read_at = NOW() WHERE id = ? AND recipient_id = ?')->execute([$id, $userId]);
    $message['read_at'] = date('Y-m-d H:i:s');
}
$htmlBody = trim((string) ($message['html_body'] ?? ''));
$safeHtmlBody = $htmlBody !== '' ? sanitize_message_html($htmlBody) : '';
$title = (string) $message['subject'];
$backFolder = $folder;
layout_start($title, $user);
?>
<main class="reading-card">
    <div class="reading-actions">
        <a class="text-link" href="mailbox.php?folder=<?= e($backFolder) ?>">← Volver a <?= e(['inbox'=>'Recibidos','sent'=>'Enviados','trash'=>'Papelera'][$backFolder]) ?></a>
        <div class="reading-action-group">
            <form method="post" action="message_action.php">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="id" value="<?= (int) $message['id'] ?>">
                <input type="hidden" name="action" value="<?= $folder === 'trash' ? 'restore' : 'trash' ?>">
                <button class="button secondary small-button" type="submit"><?= $folder === 'trash' ? 'Restaurar' : 'Mover a papelera' ?></button>
            </form>
            <?php if ($folder === 'trash'): ?>
            <form method="post" action="message_action.php">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="id" value="<?= (int) $message['id'] ?>">
                <input type="hidden" name="action" value="purge">
                <input type="hidden" name="folder" value="trash">
                <button class="button danger-button small-button" type="submit">Eliminar definitivamente</button>
            </form>
            <?php endif; ?>
        </div>
    </div>
    <p class="eyebrow"><?= $isSender ? 'MENSAJE ENVIADO' : ($isSystemMessage ? 'NOTIFICACIÓN DE YANIELCMS' : 'MENSAJE RECIBIDO') ?></p>
    <h1><?= e($title) ?></h1>
    <div class="message-meta">
        <strong>De: <?= e((string) ($message['sender_name'] ?: $message['sender_username'])) ?></strong>
        <span><?= e((string) $message['sender_email']) ?></span>
        <span>Para: <?= e((string) $message['recipient_email']) ?></span>
        <time><?= e(date('d/m/Y H:i', strtotime((string) $message['sent_at']))) ?></time>
    </div>
    <section class="message-html-view" aria-label="Contenido del mensaje">
        <div class="message-html-content"><?= $safeHtmlBody !== '' ? $safeHtmlBody : nl2br(e((string) $message['body'])) ?></div>
    </section>
</main>
<?php layout_end(); ?>
