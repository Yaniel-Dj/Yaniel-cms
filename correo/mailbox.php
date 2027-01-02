<?php
declare(strict_types=1);
require dirname(__DIR__) . '/storage/yaniel-mail/app/bootstrap.php';
$user = require_auth();
$systemEmail = 'noreply@' . strtolower((string) app_config('app.mail_domain', 'yaniel.mail'));
$sql = "SELECT m.id, m.subject, m.sent_at, m.read_at,
               u.username AS sender_username, u.display_name AS sender_name,
               u.email_address AS sender_email
        FROM yaniel_mail_messages m
        JOIN yaniel_mail_users u ON u.id = m.sender_id
        WHERE m.recipient_id = ?
          AND m.recipient_deleted_at IS NULL
          AND u.email_address = ?
        ORDER BY m.sent_at DESC
        LIMIT 100";
$q = db()->prepare($sql);
$q->execute([$user['id'], $systemEmail]);
$messages = $q->fetchAll();
$unread = db()->prepare(
    "SELECT COUNT(*) FROM yaniel_mail_messages m
     JOIN yaniel_mail_users u ON u.id = m.sender_id
     WHERE m.recipient_id = ? AND m.recipient_deleted_at IS NULL
       AND m.read_at IS NULL AND u.email_address = ?"
);
$unread->execute([$user['id'], $systemEmail]);
$unreadCount = (int) $unread->fetchColumn();
layout_start('Buzón de entrada', $user);
?>
<main class="mail-layout" style="grid-template-columns:minmax(0,1fr)">
<section class="mail-panel">
<div class="panel-heading"><div><p class="eyebrow">YANIEL MAIL</p><h1>Buzón de entrada</h1><p class="muted">Aquí llegan únicamente los mensajes automáticos de YanielCMS.</p></div><span class="count-pill"><?= count($messages) ?> mensajes · <?= $unreadCount ?> sin leer</span></div>
<?php if (!$messages): ?>
<div class="empty-state"><div class="empty-icon">✉</div><h2>Tu buzón está vacío</h2><p class="muted">Cuando YanielCMS envíe un enlace de activación, recuperación o una notificación, aparecerá aquí.</p></div>
<?php else: ?>
<div class="message-list">
<?php foreach ($messages as $message): ?>
<a class="message-row <?= !$message['read_at'] ? 'unread' : '' ?>" href="message.php?id=<?= (int) $message['id'] ?>">
<span class="message-avatar">Y</span>
<span class="message-main"><strong>YanielCMS</strong><span><?= e($message['subject']) ?></span><small><?= e($message['sender_email']) ?></small></span>
<time><?= e(date('d/m/Y H:i', strtotime($message['sent_at']))) ?></time>
</a>
<?php endforeach; ?>
</div>
<?php endif; ?>
</section></main>
<?php layout_end(); ?>