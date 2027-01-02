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
if ($htmlBody !== '') {
    $document = '<!doctype html><html lang="es"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<meta http-equiv="Content-Security-Policy" content="default-src &#39;none&#39;; style-src &#39;unsafe-inline&#39;; img-src data:; base-uri &#39;none&#39;; form-action &#39;none&#39;">'
        . '<style>html,body{margin:0;padding:0;background:#fff;color:#172033;font:15px/1.65 Arial,sans-serif}body{padding:clamp(14px,4vw,30px);overflow-wrap:anywhere}a{color:#245bd7}</style>'
        . '</head><body>' . $htmlBody . '</body></html>';
} else {
    $document = '<!doctype html><html lang="es"><head><meta charset="utf-8"><style>body{font:15px/1.65 Arial,sans-serif;white-space:pre-wrap;overflow-wrap:anywhere}</style></head><body>'
        . e((string)$message['body']) . '</body></html>';
}
layout_start((string) $message['subject'], $user);
?>
<main class="reading-card">
<div class="reading-actions"><a class="text-link" href="mailbox.php">← Volver al buzón</a></div>
<h1><?= e((string) $message['subject']) ?></h1>
<div class="message-meta"><strong>YanielCMS</strong><span><?= e((string) $message['sender_email']) ?></span><span>Para: <?= e((string) $message['recipient_email']) ?></span><time><?= e(date('d/m/Y H:i', strtotime($message['sent_at']))) ?></time></div>
<section class="message-html-view" aria-label="Contenido del mensaje">
<iframe title="Contenido seguro del mensaje" sandbox="allow-popups allow-popups-to-escape-sandbox" referrerpolicy="no-referrer" loading="lazy" srcdoc="<?= e($document) ?>"></iframe>
</section>
</main>
<style>
.message-html-view{margin-top:22px;border:1px solid #dce3ed;border-radius:14px;overflow:hidden;background:#fff}
.message-html-view iframe{display:block;width:100%;height:620px;min-height:420px;border:0;background:#fff}
@media(max-width:600px){.message-html-view iframe{height:680px;min-height:520px}}
</style>
<?php layout_end(); ?>
