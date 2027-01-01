<?php
declare(strict_types=1);
require dirname(__DIR__) . '/storage/yaniel-mail/app/bootstrap.php';
require_guest();
$domain = (string) app_config('app.mail_domain', 'yaniel.mail');
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = strtolower(trim((string) ($_POST['username'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirm'] ?? '');
    if (!preg_match('/^[a-z0-9][a-z0-9._-]{2,31}$/', $username)) $errors[] = 'El nombre debe tener 3–32 caracteres: letras, números, punto, guion o guion bajo.';
    if (strlen($password) < 6 || strlen($password) > 12) $errors[] = 'La contraseña debe tener entre 6 y 12 caracteres.';
    if ($password !== $confirm) $errors[] = 'Las contraseñas no coinciden.';
    if (!$errors) {
        $email = $username . '@' . $domain;
        $q = db()->prepare('SELECT id FROM yaniel_mail_users WHERE username = ? OR email_address = ?');
        $q->execute([$username, $email]);
        if ($q->fetch()) {
            $errors[] = 'Ese nombre ya está registrado. Elige otro.';
        } else {
            $q = db()->prepare('INSERT INTO yaniel_mail_users(username, email_address, password_hash, display_name) VALUES(?,?,?,?)');
            $q->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT), $username]);
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int) db()->lastInsertId(), 'username' => $username, 'email_address' => $email, 'display_name' => $username, 'role' => 'user'];
            flash('Tu buzón ya está creado. ¡Bienvenido!');
            redirect('mailbox.php');
        }
    }
}
layout_start('Crear cuenta');
?>
<main class="auth-card">
<p class="eyebrow">NUEVA CUENTA</p><h1>Crea tu buzón</h1>
<p class="muted">Elige tu nombre de usuario. Yaniel Mail añadirá automáticamente <strong>@<?= e($domain) ?></strong> a tu dirección.</p>
<?php foreach ($errors as $error): ?><div class="notice error"><?= e($error) ?></div><?php endforeach; ?>
<form method="post" class="form-stack">
<input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
<label>Nombre de usuario<div class="email-input"><input name="username" required minlength="3" maxlength="32" pattern="[A-Za-z0-9._-]+" autocomplete="username" placeholder="Tu nombre" value="<?= e($_POST['username'] ?? '') ?>"><span>@<?= e($domain) ?></span></div></label>
<label>Contraseña<input type="password" name="password" minlength="6" maxlength="12" autocomplete="new-password" required></label>
<label>Repite la contraseña<input type="password" name="password_confirm" minlength="6" maxlength="12" autocomplete="new-password" required></label>
<button class="button primary full" type="submit">Crear mi buzón</button>
</form>
<p class="form-foot">¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a></p>
</main>
<?php layout_end(); ?>