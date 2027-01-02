<?php
declare(strict_types=1);

namespace Yaniel\Services;

use Yaniel\Core\Env;

final class AccountMailService
{
    public function sendActivationLink(string $email, string $username, string $token): void
    {
        $url = $this->absoluteUrl('/activar?token=' . rawurlencode($token));
        $safeName = htmlspecialchars($username, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $html = $this->template(
            'Activa tu cuenta',
            '<p>Hola <strong>' . $safeName . '</strong>.</p><p>Tu cuenta de YanielCMS está casi lista. Confirma tu dirección para completar la activación.</p><p>El enlace es válido durante 24 horas y solo puede utilizarse una vez.</p>',
            $url,
            'Activar mi cuenta',
            'Si no solicitaste esta cuenta, puedes ignorar este mensaje.'
        );
        $plain = "Hola {$username}.\n\nPara activar tu cuenta de YanielCMS, abre este enlace antes de 24 horas:\n{$url}\n\nEl enlace solo puede utilizarse una vez. Si no solicitaste esta cuenta, ignora este mensaje.";
        (new MailService())->send($email, 'Activa tu cuenta · YanielCMS', $html, $plain);
    }

    public function sendEmailChangeConfirmation(string $email, string $username, string $url): void
    {
        $safeName = htmlspecialchars($username, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $html = $this->template(
            'Confirma tu nuevo correo',
            '<p>Hola <strong>' . $safeName . '</strong>.</p><p>Recibimos una solicitud para vincular esta dirección a tu cuenta de YanielCMS.</p><p>Tu correo de juego no cambiará hasta que confirmes el enlace. El enlace caduca en 30 minutos y solo puede utilizarse una vez.</p>',
            $url,
            'Confirmar mi correo',
            'Si no solicitaste este cambio, ignora el mensaje. Tu correo actual seguirá sin cambios.'
        );
        $plain = "Hola {$username}.\n\nConfirma que controlas esta dirección de Yaniel Mail abriendo el enlace antes de 30 minutos:\n{$url}\n\nTu correo de AzerothCore no cambiará hasta que confirmes el enlace.";
        (new MailService())->send($email, 'Confirma tu correo · YanielCMS', $html, $plain);
    }

    public function sendPendingApproval(string $email, string $username): void
    {
        $safeName = htmlspecialchars($username, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $html = $this->template('Cuenta creada', '<p>Hola <strong>' . $safeName . '</strong>.</p><p>Tu cuenta está pendiente de revisión administrativa.</p>');
        $plain = "Hola {$username}.\n\nTu cuenta está pendiente de revisión administrativa.";
        (new MailService())->send($email, 'Cuenta creada · YanielCMS', $html, $plain);
    }

    public function sendStatusChanged(string $email, string $username, string $status): void
    {
        $active = $status === 'active';
        $safeName = htmlspecialchars($username, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $message = $active
            ? 'Tu cuenta de YanielCMS está activa. Ya puedes iniciar sesión.'
            : 'Tu acceso a YanielCMS ha sido desactivado. Contacta con la administración si necesitas más información.';
        $html = $this->template($active ? 'Cuenta activada' : 'Cuenta desactivada', '<p>Hola <strong>' . $safeName . '</strong>.</p><p>' . $message . '</p>');
        (new MailService())->send($email, $active ? 'Tu cuenta está activa' : 'Aviso sobre tu cuenta', $html, "Hola {$username}.\n\n{$message}");
    }

    private function absoluteUrl(string $path): string
    {
        $base = trim((string) Env::get('APP_URL', ''));
        if ($base !== '') return rtrim($base, '/') . $path;
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        if (!preg_match('/^[A-Za-z0-9.-]+(?::[0-9]{1,5})?$/', $host)) $host = 'localhost';
        $scheme = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off' ? 'https' : 'http';
        return $scheme . '://' . $host . $path;
    }

    private function template(string $title, string $content, ?string $actionUrl = null, string $actionLabel = 'Abrir YanielCMS', string $footer = 'Mensaje automático. No respondas.'): string
    {
        $notice = $actionUrl !== null
            ? 'Por seguridad, este enlace es personal y solo puede utilizarse una vez dentro del plazo indicado.'
            : '';
        return EmailTemplateService::render($title, $content, $actionUrl, $actionLabel, $notice, $footer);

    }
}
