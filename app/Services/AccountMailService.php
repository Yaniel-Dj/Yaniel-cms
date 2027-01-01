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
        $safeTitle = htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $action = '';
        if ($actionUrl !== null) {
            $safeUrl = htmlspecialchars($actionUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $safeLabel = htmlspecialchars($actionLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $action = '<p style="margin:28px 0;text-align:center"><a href="' . $safeUrl . '" style="display:inline-block;padding:14px 24px;border-radius:9px;background:#d8b46f;color:#171b22;text-decoration:none;font-weight:bold">' . $safeLabel . '</a></p>'
                . '<p style="font-size:12px;line-height:1.6;color:#91a4ba;word-break:break-all">Si el botón no funciona, copia este enlace:<br><a href="' . $safeUrl . '" style="color:#9db9ff">' . $safeUrl . '</a></p>';
        }
        $safeFooter = htmlspecialchars($footer, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        return '<!doctype html><html lang="es"><head><meta charset="utf-8"></head><body style="margin:0;padding:24px;background:#eef2f7;color:#172033;font-family:Arial,sans-serif">'
            . '<div style="max-width:580px;margin:0 auto;padding:30px;border:1px solid #dbe3ed;border-radius:16px;background:#fff">'
            . '<div style="color:#9a7535;font-size:12px;font-weight:bold;letter-spacing:2px">YANIEL CMS</div>'
            . '<h1 style="margin:18px 0 12px;color:#172033;font-size:26px;line-height:1.25">' . $safeTitle . '</h1>'
            . '<div style="font-size:15px;line-height:1.75;color:#435166">' . $content . '</div>'
            . $action
            . '<p style="margin-top:28px;color:#8491a3;font-size:12px;line-height:1.6">' . $safeFooter . '</p>'
            . '</div></body></html>';
    }
}
