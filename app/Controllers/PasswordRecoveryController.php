<?php
declare(strict_types=1);

namespace Yaniel\Controllers;

use Throwable;
use Yaniel\Core\{Auth, Captcha, Flash, Guard, Http, View};
use Yaniel\Services\PasswordRecoveryService;

final class PasswordRecoveryController
{
    public function forgotForm(): void
    {
        if (Auth::check()) {
            Http::redirect('/cuenta?tab=seguridad');
            return;
        }

        View::render('auth/forgot-password', [
            'pageTitle' => 'Recuperar contraseña',
            'flash' => Flash::take(),
            'captchaQuestion' => Captcha::question('password-recovery'),
            'captchaTokenField' => Captcha::tokenField('password-recovery'),
        ]);
    }

    public function request(): void
    {
        Guard::post();
        if (!Captcha::verify(
            'password-recovery',
            $_POST['captcha_token'] ?? null,
            $_POST['captcha_answer'] ?? null
        )) {
            Flash::set('error', 'La verificación matemática no es correcta. Resuelve el nuevo cálculo e inténtalo otra vez.');
            Http::redirect('/recuperar');
            return;
        }

        $email = trim((string) ($_POST['email'] ?? ''));
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Flash::set('error', 'Escribe una dirección de correo válida.');
            Http::redirect('/recuperar');
            return;
        }

        $lastRequest = (int) ($_SESSION['_yaniel_recovery_last_request'] ?? 0);
        if ($lastRequest > 0 && time() - $lastRequest < 10) {
            Flash::set('success', 'Si el correo está asociado a una cuenta activa, recibirás un enlace para restablecer la contraseña.');
            Http::redirect('/recuperar');
            return;
        }

        try {
            (new PasswordRecoveryService())->requestReset($email);
        } catch (Throwable $error) {
            error_log('[password-recovery:request] ' . $error->getMessage());
        }

        $_SESSION['_yaniel_recovery_last_request'] = time();
        Flash::set('success', 'Si el correo está asociado a una cuenta activa, recibirás un enlace para restablecer la contraseña. El enlace tiene una validez de 30 minutos.');
        Http::redirect('/recuperar');
    }

    public function resetForm(): void
    {
        $token = trim((string) ($_GET['token'] ?? ''));
        $valid = false;
        try {
            $valid = (new PasswordRecoveryService())->isValidToken($token);
        } catch (Throwable $error) {
            error_log('[password-recovery:validate] ' . $error->getMessage());
        }

        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Referrer-Policy: no-referrer');
        View::render('auth/reset-password', [
            'pageTitle' => 'Crear nueva contraseña',
            'flash' => Flash::take(),
            'token' => $valid ? $token : '',
            'tokenValid' => $valid,
        ]);
    }

    public function reset(): void
    {
        Guard::post();
        $token = trim((string) ($_POST['token'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirmation = (string) ($_POST['password_confirm'] ?? '');

        if (strlen($password) < 6 || strlen($password) > 16 || $password !== $confirmation) {
            Flash::set('error', 'La contraseña debe tener entre 6 y 16 caracteres y ambas entradas deben coincidir.');
            Http::redirect('/restablecer?token=' . rawurlencode($token));
            return;
        }

        try {
            if (!(new PasswordRecoveryService())->resetPassword($token, $password, $confirmation)) {
                Flash::set('error', 'El enlace ha caducado, ya se utilizó o la cuenta ya no está activa. Solicita uno nuevo.');
                Http::redirect('/recuperar');
                return;
            }
            Flash::set('success', 'Contraseña restablecida. Ya puedes iniciar sesión con la nueva contraseña.');
            Http::redirect('/#login');
        } catch (Throwable $error) {
            error_log('[password-recovery:reset] ' . $error->getMessage());
            Flash::set('error', 'No se pudo restablecer la contraseña. Solicita un enlace nuevo o contacta con un GM.');
            Http::redirect('/recuperar');
        }
    }
}
