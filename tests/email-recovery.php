<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$read = static fn(string $path): string => (string) file_get_contents($root . '/' . $path);
$auth = $read('app/Controllers/AuthController.php');
$recovery = $read('app/Controllers/PasswordRecoveryController.php');
$recoveryService = $read('app/Services/PasswordRecoveryService.php');
$activation = $read('app/Models/AccountActivationRepository.php');
$registerView = $read('app/Views/layouts/main.php');
$accountView = $read('app/Views/account/index.php');
$adminView = $read('app/Views/admin/index.php');
$router = $read('index.php');
$install = $read('install.php');
$mail = $read('app/Services/MailService.php');
$accountRepository = $read('app/Models/AccountRepository.php');
$migration = $read('database/migrations/017_account_activation_and_recovery.sql');

$checks = [
    [str_contains($auth, "Captcha::verify('register'") && str_contains($auth, '$email') && str_contains($auth, 'registerPending') && str_contains($auth, 'verifyMailbox'), 'El registro debe validar un buzón Yaniel Mail existente y crear la cuenta pendiente de revisión.'],
    [str_contains($auth, "statusFor((int) \$account['id'])") && str_contains($auth, "'pending'"), 'El inicio de sesión debe rechazar las cuentas pendientes o desactivadas.'],
    [str_contains($recovery, 'function forgotForm') && str_contains($recovery, 'function resetForm'), 'La recuperación debe exponer el formulario y el restablecimiento.'],
    [str_contains($recoveryService, "hash('sha256'") && str_contains($recoveryService, 'INTERVAL 30 MINUTE') && str_contains($recoveryService, 'FOR UPDATE'), 'Los enlaces deben almacenarse como hash, caducar y consumirse bajo bloqueo.'],
    [str_contains($recoveryService, "new MailService())->send") && str_contains($mail, 'hash_hmac') && str_contains($mail, 'YANIEL_MAIL_API_URL'), 'Los mensajes deben utilizar la API autenticada de Yaniel Mail.'],
    [str_contains($accountRepository, "isset(\$columns['reg_mail'])") && str_contains($accountRepository, 'updateEmail'), 'El cambio de correo debe mantener sincronizados email y reg_mail cuando exista el segundo campo.'],
    [str_contains($activation, "['pending', 'active', 'disabled']") && str_contains($adminView, 'user_account_status'), 'La activación debe estar gestionada desde el panel GM.'],
    [str_contains($registerView, 'He olvidado mi contraseña') || str_contains($registerView, 'recuperar'), 'El inicio de sesión debe enlazar a recuperación.'],
    [str_contains($accountView, 'action="/cuenta/correo"') && str_contains($accountView, 'Correo actual:'), 'Mi cuenta debe permitir mantener el correo de recuperación.'],
    [str_contains($router, "get('/recuperar'") && str_contains($router, "post('/restablecer'"), 'Las rutas de recuperación deben estar conectadas.'],
    [str_contains($install, "017_account_activation_and_recovery.sql") && str_contains($migration, 'web_password_reset_tokens'), 'La migración debe estar registrada en el instalador.'],
];

foreach ($checks as [$ok, $message]) {
    if (!$ok) {
        fwrite(STDERR, $message . PHP_EOL);
        exit(1);
    }
}

echo "OK: Yaniel Mail, recuperación de contraseña y aprobación GM4 presentes.\n";
