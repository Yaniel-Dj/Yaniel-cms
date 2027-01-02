<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$read = static fn(string $path): string => (string) file_get_contents($root . '/' . $path);
$auth = $read('app/Controllers/AuthController.php');
$recovery = $read('app/Controllers/PasswordRecoveryController.php');
$recoveryService = $read('app/Services/PasswordRecoveryService.php');
$activation = $read('app/Models/AccountActivationRepository.php');
$mail = $read('app/Services/MailService.php');
$emailTemplate = $read('app/Services/EmailTemplateService.php');
$accountMail = $read('app/Services/AccountMailService.php');
$accountService = $read('app/Services/AccountService.php');
$accountController = $read('app/Controllers/AccountController.php');
$accountView = $read('app/Views/account/index.php');
$confirmView = $read('app/Views/account/confirm-email.php');
$activationView = $read('app/Views/auth/activate.php');
$router = $read('index.php');
$install = $read('install.php');
$migration = $read('database/migrations/018_email_activation_and_linking.sql');
$resetMethodStart = strpos($recoveryService, 'public function resetPassword');
$resetMethod = $resetMethodStart === false ? '' : substr($recoveryService, $resetMethodStart);
$schemaPreparePosition = strpos($resetMethod, '$this->activation->ensureSchema();');
$transactionStartPosition = strpos($resetMethod, '$pdo->beginTransaction();');

$checks = [
    [str_contains($auth, 'registerPending($accountId, $email)') && str_contains($auth, 'sendActivationLink') && str_contains($auth, 'function activateForm') && str_contains($auth, 'function activateAction'), 'El registro debe enviar un enlace de activación de Yaniel Mail y permitir activación automática.'],
    [str_contains($activation, 'web_account_activation_tokens') && str_contains($activation, 'activateByToken') && str_contains($activation, 'isActivationTokenValid') && str_contains($activation, 'INTERVAL 24 HOUR') && str_contains($activationView, 'Activar mi cuenta'), 'Los tokens de activación deben ser de un solo uso y caducar en 24 horas.'],
    [str_contains($auth, 'Debes confirmar el enlace enviado a tu buzón de Yaniel Mail.'), 'El inicio de sesión debe indicar que falta verificar el correo, no aprobación GM4.'],
    [str_contains($recovery, 'function forgotForm') && str_contains($recovery, 'function resetForm'), 'La recuperación debe exponer el formulario y el restablecimiento.'],
    [str_contains($recoveryService, "hash('sha256'") && str_contains($recoveryService, 'INTERVAL 30 MINUTE') && str_contains($recoveryService, 'FOR UPDATE'), 'Los enlaces de recuperación deben almacenarse como hash, caducar y consumirse bajo bloqueo.'],
    [$resetMethod !== '' && $schemaPreparePosition !== false && $transactionStartPosition !== false && $schemaPreparePosition < $transactionStartPosition && str_contains($resetMethod, '$this->rollbackIfActive($pdo);') && str_contains($recoveryService, 'private function rollbackIfActive(PDO $pdo)'), 'El esquema de activación debe prepararse antes de la transacción y las reversiones deben comprobar que siga activa.'],
    [str_contains($recoveryService, "new MailService())->send") && str_contains($mail, 'hash_hmac') && str_contains($mail, 'YANIEL_MAIL_API_URL') && str_contains($mail, "'html_body' => trim(\$html)"), 'Los mensajes deben enviar HTML y texto plano por la API HMAC de Yaniel Mail.'],
    [str_contains($mail, "'from' => 'noreply@'"), 'El remitente técnico debe ser noreply@yaniel.mail.'],
    [str_contains($recoveryService, 'EmailTemplateService::render') && str_contains($accountMail, 'EmailTemplateService::render') && str_contains($mail, 'EmailTemplateService::render'), 'Las notificaciones automáticas deben compartir una plantilla HTML de YanielCMS.'],
    [str_contains($emailTemplate, 'background-color:#142238') && str_contains($emailTemplate, 'display:inline-block') && str_contains($emailTemplate, 'max-width:610px'), 'La plantilla debe tener cabecera de marca, tarjeta adaptable y botón HTML.'],
    [str_contains($accountService, 'web_account_email_tokens') && str_contains($accountService, 'confirmEmailChange') && str_contains($accountService, 'isEmailChangeTokenValid') && str_contains($accountService, 'sendEmailChangeConfirmation'), 'El cambio de correo debe enviar un mensaje HTML con botón de confirmación.'],
    [str_contains($accountController, 'emailConfirmForm') && str_contains($accountController, 'emailConfirmAction') && str_contains($confirmView, 'Confirmar y vincular correo'), 'Mi cuenta debe ofrecer el flujo de confirmación de correo.'],
    [str_contains($accountView, 'Sin correo vinculado') && str_contains($accountView, 'Enviar enlace para vincular'), 'Una cuenta sin correo debe mostrar la opción Vincular correo.'],
    [str_contains($router, "get('/activar'") && str_contains($router, "post('/activar'") && str_contains($router, "get('/cuenta/correo/confirmar'") && str_contains($router, "post('/cuenta/correo/confirmar'"), 'Las rutas de activación y vinculación deben estar conectadas.'],
    [str_contains($install, "018_email_activation_and_linking.sql") && str_contains($migration, 'web_account_activation_tokens') && str_contains($migration, 'web_account_email_tokens'), 'El instalador debe aplicar la migración de los nuevos tokens.'],
];

foreach ($checks as [$ok, $message]) {
    if (!$ok) {
        fwrite(STDERR, $message . PHP_EOL);
        exit(1);
    }
}

echo "OK: activación automática, vinculación verificada y recuperación por Yaniel Mail con contenido HTML y texto plano.\n";
