<?php
declare(strict_types=1);
require dirname(__DIR__) . '/storage/yaniel-mail/app/bootstrap.php';
$user = require_auth();
$domain = strtolower((string) app_config('app.mail_domain', 'yaniel.mail'));
$errors = [];
$recipient = strtolower(trim((string) ($_POST['recipient'] ?? '')));
$subject = trim((string) ($_POST['subject'] ?? ''));
$body = trim((string) ($_POST['body'] ?? ''));

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();
    if (!filter_var($recipient, FILTER_VALIDATE_EMAIL) || !str_ends_with($recipient, '@' . $domain) || $recipient === strtolower((string) app_config('integration.system_email', 'noreply@' . $domain))) {
        $errors[] = 'Escribe una dirección válida de otra cuenta de Yaniel Mail (@' . $domain . ').';
    }
    if ($subject === '' || mb_strlen($subject) > 200) {
        $errors[] = 'El asunto es obligatorio y no puede superar 200 caracteres.';
    }
    if ($body === '' || mb_strlen($body) > 50000) {
        $errors[] = 'El mensaje es obligatorio y no puede superar 50 000 caracteres.';
    }

    if (!$errors) {
        $recipientQuery = db()->prepare(
            "SELECT id, email_address FROM yaniel_mail_users
             WHERE LOWER(email_address) = LOWER(?) AND status = 'active' LIMIT 1"
        );
        $recipientQuery->execute([$recipient]);
        $destination = $recipientQuery->fetch();

        $senderQuery = db()->prepare("SELECT id FROM yaniel_mail_users WHERE id = ? AND status = 'active' LIMIT 1");
        $senderQuery->execute([(int) $user['id']]);
        $senderIsActive = (bool) $senderQuery->fetchColumn();

        if (!$senderIsActive) {
            $errors[] = 'Tu buzón no está activo. Contacta con el administrador.';
        } elseif (!$destination || (int) $destination['id'] === (int) $user['id']) {
            $errors[] = 'No existe una cuenta de destino activa con esa dirección.';
        } else {
            $insert = db()->prepare(
                'INSERT INTO yaniel_mail_messages (sender_id, recipient_id, subject, body, html_body)
                 VALUES (?, ?, ?, ?, NULL)'
            );
            $insert->execute([(int) $user['id'], (int) $destination['id'], $subject, $body]);
            flash('Correo enviado correctamente a ' . $destination['email_address'] . '.');
            redirect('mailbox.php?folder=sent');
        }
    }
}

layout_start('Redactar correo', $user);
?>
<main class="compose-card">
    <div class="reading-actions"><a class="text-link" href="mailbox.php?folder=inbox">← Volver a Recibidos</a></div>
    <p class="eyebrow">NUEVO MENSAJE</p><h1>Redactar correo</h1>
    <p class="muted">Envía un mensaje privado a otra cuenta de Yaniel Mail.</p>
    <?php foreach ($errors as $error): ?><div class="notice error"><?= e($error) ?></div><?php endforeach; ?>
    <form method="post" class="form-stack">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <label>De<input value="<?= e((string) $user['email_address']) ?>" readonly></label>
        <label>Para<input type="email" name="recipient" maxlength="190" required placeholder="usuario@<?= e($domain) ?>" value="<?= e($recipient) ?>"></label>
        <label>Asunto<input type="text" name="subject" maxlength="200" required value="<?= e($subject) ?>" placeholder="Asunto del mensaje"></label>
        <label>Mensaje<textarea name="body" rows="12" maxlength="50000" required placeholder="Escribe tu mensaje..."><?= e($body) ?></textarea></label>
        <div class="form-actions"><button class="button primary" type="submit">Enviar correo</button><a class="button secondary" href="mailbox.php?folder=inbox">Cancelar</a></div>
    </form>
</main>
<?php layout_end(); ?>
