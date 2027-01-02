<?php
declare(strict_types=1);
require dirname(__DIR__) . '/storage/yaniel-mail/app/bootstrap.php';
$user = require_auth();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$systemEmail = 'noreply@' . strtolower((string) app_config('app.mail_domain', 'yaniel.mail'));
if (!$id) { http_response_code(404); exit('Mensaje no encontrado.'); }
$q = db()->prepare(
    "SELECT m.*, s.username AS sender_username, s.display_name AS sender_name,
            s.email_address AS sender_email, r.email_address AS recipient_email
     FROM yaniel_mail_messages m
     JOIN yaniel_mail_users s ON s.id = m.sender_id
     JOIN yaniel_mail_users r ON r.id = m.recipient_id
     WHERE m.id = ? AND m.recipient_id = ? AND m.recipient_deleted_at IS NULL
       AND s.email_address = ?"
);
$q->execute([$id, $user['id'], $systemEmail]);
$message = $q->fetch();
if (!$message) { http_response_code(404); exit('Mensaje no encontrado.'); }
if ($message['read_at'] === null) {
    db()->prepare('UPDATE yaniel_mail_messages SET read_at = NOW() WHERE id = ? AND recipient_id = ?')->execute([$id, $user['id']]);
    $message['read_at'] = date('Y-m-d H:i:s');
}

$htmlBody = trim((string)($message['html_body'] ?? ''));
$safeHtmlBody = $htmlBody !== '' ? sanitize_message_html($htmlBody) : '';
layout_start((string) $message['subject'], $user);
?>
<main class="reading-card">
<div class="reading-actions"><a class="text-link" href="mailbox.php">← Volver al buzón</a></div>
<h1><?= e((string) $message['subject']) ?></h1>
<div class="message-meta"><strong>YanielCMS</strong><span><?= e((string) $message['sender_email']) ?></span><span>Para: <?= e((string) $message['recipient_email']) ?></span><time><?= e(date('d/m/Y H:i', strtotime($message['sent_at']))) ?></time></div>
<section class="message-html-view" aria-label="Contenido del mensaje">
<div class="message-html-content"><?= $safeHtmlBody !== '' ? $safeHtmlBody : nl2br(e((string) $message['body'])) ?></div>
</section>
</main>
<style>
.message-html-view{margin-top:22px;border:1px solid #dce3ed;border-radius:14px;overflow:hidden;background:#fff;color:#172033}
.message-html-content{padding:clamp(14px,4vw,30px);font:15px/1.65 Arial,sans-serif;overflow-wrap:anywhere;white-space:normal}
.message-html-content a{color:#245bd7}
.message-html-content img{max-width:100%;height:auto}
</style>
<?php layout_end(); ?>
