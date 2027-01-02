<?php
declare(strict_types=1);
require dirname(__DIR__) . '/storage/yaniel-mail/app/bootstrap.php';
$user = require_auth();
ensure_mail_trash_schema();
$folder = strtolower(trim((string) ($_GET['folder'] ?? 'inbox')));
if (!in_array($folder, ['inbox', 'sent', 'trash'], true)) $folder = 'inbox';
$userId = (int) $user['id'];

$where = '';
$params = [];
if ($folder === 'sent') {
    $where = 'm.sender_id = ? AND m.sender_deleted_at IS NULL AND m.sender_purged_at IS NULL';
    $params = [$userId];
} elseif ($folder === 'trash') {
    $where = '((m.recipient_id = ? AND m.recipient_deleted_at IS NOT NULL AND m.recipient_purged_at IS NULL)
        OR (m.sender_id = ? AND m.sender_deleted_at IS NOT NULL AND m.sender_purged_at IS NULL))';
    $params = [$userId, $userId];
} else {
    $where = 'm.recipient_id = ? AND m.recipient_deleted_at IS NULL AND m.recipient_purged_at IS NULL';
    $params = [$userId];
}

$query = db()->prepare(
    'SELECT m.id, m.sender_id, m.recipient_id, m.subject, m.sent_at, m.read_at,
            s.username AS sender_username, s.display_name AS sender_name, s.email_address AS sender_email,
            r.username AS recipient_username, r.display_name AS recipient_name, r.email_address AS recipient_email
     FROM yaniel_mail_messages m
     JOIN yaniel_mail_users s ON s.id = m.sender_id
     JOIN yaniel_mail_users r ON r.id = m.recipient_id
     WHERE ' . $where . '
     ORDER BY m.sent_at DESC
     LIMIT 150'
);
$query->execute($params);
$messages = $query->fetchAll();

$counts = ['inbox' => 0, 'sent' => 0, 'trash' => 0, 'unread' => 0];
$countQuery = db()->prepare('SELECT COUNT(*) FROM yaniel_mail_messages WHERE recipient_id = ? AND recipient_deleted_at IS NULL AND recipient_purged_at IS NULL');
$countQuery->execute([$userId]);
$counts['inbox'] = (int) $countQuery->fetchColumn();
$countQuery = db()->prepare('SELECT COUNT(*) FROM yaniel_mail_messages WHERE sender_id = ? AND sender_deleted_at IS NULL AND sender_purged_at IS NULL');
$countQuery->execute([$userId]);
$counts['sent'] = (int) $countQuery->fetchColumn();
$countQuery = db()->prepare(
    'SELECT COUNT(*) FROM yaniel_mail_messages
     WHERE (recipient_id = ? AND recipient_deleted_at IS NOT NULL AND recipient_purged_at IS NULL)
        OR (sender_id = ? AND sender_deleted_at IS NOT NULL AND sender_purged_at IS NULL)'
);
$countQuery->execute([$userId, $userId]);
$counts['trash'] = (int) $countQuery->fetchColumn();
$countQuery = db()->prepare('SELECT COUNT(*) FROM yaniel_mail_messages WHERE recipient_id = ? AND recipient_deleted_at IS NULL AND recipient_purged_at IS NULL AND read_at IS NULL');
$countQuery->execute([$userId]);
$counts['unread'] = (int) $countQuery->fetchColumn();

$titles = ['inbox' => 'Recibidos', 'sent' => 'Enviados', 'trash' => 'Papelera'];
$descriptions = [
    'inbox' => 'Mensajes que otras cuentas y YanielCMS te han enviado.',
    'sent' => 'Mensajes enviados desde tu dirección de Yaniel Mail.',
    'trash' => 'Mensajes que has apartado. Puedes restaurarlos o eliminarlos definitivamente de tu buzón.'
];
layout_start($titles[$folder], $user);
?>
<main class="mail-layout">
<aside class="sidebar">
    <a class="button primary compose-link" href="compose.php">＋ Redactar correo</a>
    <nav class="folder-nav" aria-label="Carpetas del correo">
        <a class="<?= $folder === 'inbox' ? 'selected' : '' ?>" href="mailbox.php?folder=inbox"><span aria-hidden="true">✉</span> Recibidos <b><?= $counts['unread'] ?: $counts['inbox'] ?></b></a>
        <a class="<?= $folder === 'sent' ? 'selected' : '' ?>" href="mailbox.php?folder=sent"><span aria-hidden="true">↗</span> Enviados <b><?= $counts['sent'] ?></b></a>
        <a class="<?= $folder === 'trash' ? 'selected' : '' ?>" href="mailbox.php?folder=trash"><span aria-hidden="true">▣</span> Papelera <b><?= $counts['trash'] ?></b></a>
    </nav>
    <div class="sidebar-note">Tu dirección<br><strong><?= e((string) $user['email_address']) ?></strong><br><br>Los mensajes eliminados de tu buzón no desaparecen de la copia del otro participante.</div>
</aside>
<section class="mail-panel">
    <div class="panel-heading">
        <div><p class="eyebrow">YANIEL MAIL</p><h1><?= e($titles[$folder]) ?></h1><p class="muted"><?= e($descriptions[$folder]) ?></p></div>
        <span class="count-pill"><?= count($messages) ?> mensajes<?= $folder === 'inbox' ? ' · ' . $counts['unread'] . ' sin leer' : '' ?></span>
    </div>
    <?php if (!$messages): ?>
        <div class="empty-state"><div class="empty-icon"><?= $folder === 'trash' ? '▣' : '✉' ?></div><h2><?= $folder === 'trash' ? 'La papelera está vacía' : ($folder === 'sent' ? 'Todavía no has enviado correos' : 'Tu bandeja está vacía') ?></h2><p class="muted"><?= $folder === 'trash' ? 'Los mensajes que elimines aparecerán aquí.' : ($folder === 'sent' ? 'Cuando redactes un mensaje, aparecerá en esta carpeta.' : 'Cuando recibas un mensaje, aparecerá aquí.') ?></p></div>
    <?php else: ?>
        <div class="message-list">
        <?php foreach ($messages as $message):
            $outgoing = (int) $message['sender_id'] === $userId;
            $counterpart = $outgoing ? (string) ($message['recipient_name'] ?: $message['recipient_username']) : (string) ($message['sender_name'] ?: $message['sender_username']);
            $address = $outgoing ? (string) $message['recipient_email'] : (string) $message['sender_email'];
            $unread = !$outgoing && $message['read_at'] === null && $folder !== 'trash';
            $action = $folder === 'trash' ? 'restore' : 'trash';
            $actionLabel = $folder === 'trash' ? 'Restaurar' : 'Papelera';
        ?>
            <div class="message-row <?= $unread ? 'unread' : '' ?>">
                <a class="message-open" href="message.php?id=<?= (int) $message['id'] ?>&amp;folder=<?= e($folder) ?>">
                    <span class="message-avatar"><?= e(strtoupper(substr($counterpart, 0, 1))) ?></span>
                    <span class="message-main"><strong><?= e($folder === 'sent' ? 'Para: ' . $counterpart : ($folder === 'trash' ? (($outgoing ? 'Enviado a: ' : 'De: ') . $counterpart) : 'De: ' . $counterpart)) ?></strong><span><?= e((string) $message['subject']) ?></span><small><?= e($address) ?></small></span>
                    <time><?= e(date('d/m/Y H:i', strtotime((string) $message['sent_at']))) ?></time>
                </a>
                <form method="post" action="message_action.php" class="row-action-form">
                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="id" value="<?= (int) $message['id'] ?>">
                    <input type="hidden" name="action" value="<?= e($action) ?>">
                    <input type="hidden" name="folder" value="<?= e($folder) ?>">
                    <button class="icon-action" type="submit" title="<?= e($actionLabel) ?>" aria-label="<?= e($actionLabel) ?>"><?= $folder === 'trash' ? '↶' : '▣' ?></button>
                </form>
                <?php if ($folder === 'trash'): ?>
                <form method="post" action="message_action.php" class="row-action-form">
                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="id" value="<?= (int) $message['id'] ?>">
                    <input type="hidden" name="action" value="purge">
                    <input type="hidden" name="folder" value="trash">
                    <button class="icon-action danger" type="submit" title="Eliminar definitivamente" aria-label="Eliminar definitivamente">×</button>
                </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        </div>
        <?php if ($folder === 'trash'): ?><p class="trash-note">Al eliminar definitivamente, solo se borra tu copia. La otra persona conserva su mensaje.</p><?php endif; ?>
    <?php endif; ?>
</section>
</main>
<?php layout_end(); ?>
