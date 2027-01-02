<?php
declare(strict_types=1);
require dirname(__DIR__) . '/storage/yaniel-mail/app/bootstrap.php';
$user = require_auth();
ensure_mail_trash_schema();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Método no permitido.');
}
verify_csrf();
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
$action = (string) ($_POST['action'] ?? '');
if (!$id || !in_array($action, ['trash', 'restore', 'purge'], true)) {
    flash('La acción solicitada no es válida.', 'error');
    redirect('mailbox.php');
}

$q = db()->prepare('SELECT id, sender_id, recipient_id, sender_deleted_at, recipient_deleted_at, sender_purged_at, recipient_purged_at FROM yaniel_mail_messages WHERE id = ? LIMIT 1');
$q->execute([$id]);
$message = $q->fetch();
if (!$message) {
    flash('El mensaje ya no existe.', 'error');
    redirect('mailbox.php');
}
$userId = (int) $user['id'];
$isSender = (int) $message['sender_id'] === $userId;
$isRecipient = (int) $message['recipient_id'] === $userId;
if (!$isSender && !$isRecipient) {
    http_response_code(404);
    exit('Mensaje no encontrado.');
}

$deletedColumn = $isSender ? 'sender_deleted_at' : 'recipient_deleted_at';
$purgedColumn = $isSender ? 'sender_purged_at' : 'recipient_purged_at';
if ($action === 'trash') {
    if ($message[$purgedColumn] !== null) {
        flash('Ese mensaje ya fue eliminado definitivamente de tu buzón.', 'error');
    } else {
        $update = db()->prepare('UPDATE yaniel_mail_messages SET ' . $deletedColumn . ' = NOW() WHERE id = ? AND ' . $purgedColumn . ' IS NULL');
        $update->execute([$id]);
        flash('El mensaje se movió a la papelera.');
    }
    redirect('mailbox.php?folder=trash');
}
if ($action === 'restore') {
    if ($message[$deletedColumn] === null || $message[$purgedColumn] !== null) {
        flash('El mensaje no se puede restaurar.', 'error');
        redirect('mailbox.php?folder=trash');
    }
    $update = db()->prepare('UPDATE yaniel_mail_messages SET ' . $deletedColumn . ' = NULL WHERE id = ? AND ' . $purgedColumn . ' IS NULL');
    $update->execute([$id]);
    flash('El mensaje volvió a tu buzón.');
    redirect('mailbox.php?folder=' . ($isSender ? 'sent' : 'inbox'));
}

if ($message[$deletedColumn] === null || $message[$purgedColumn] !== null) {
    flash('Solo puedes eliminar definitivamente mensajes que estén en tu papelera.', 'error');
    redirect('mailbox.php?folder=trash');
}
$update = db()->prepare('UPDATE yaniel_mail_messages SET ' . $purgedColumn . ' = NOW() WHERE id = ? AND ' . $deletedColumn . ' IS NOT NULL AND ' . $purgedColumn . ' IS NULL');
$update->execute([$id]);
$check = db()->prepare('SELECT sender_purged_at, recipient_purged_at FROM yaniel_mail_messages WHERE id = ?');
$check->execute([$id]);
$remaining = $check->fetch();
if ($remaining && $remaining['sender_purged_at'] !== null && $remaining['recipient_purged_at'] !== null) {
    db()->prepare('DELETE FROM yaniel_mail_messages WHERE id = ?')->execute([$id]);
}
flash('El mensaje se eliminó definitivamente de tu papelera. La otra cuenta conserva su copia.');
redirect('mailbox.php?folder=trash');
