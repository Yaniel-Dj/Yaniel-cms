<?php
declare(strict_types=1);

namespace Yaniel\Services;

final class AccountMailService
{
    public function sendPendingApproval(string $email, string $username): void
    {
        $safeName = htmlspecialchars($username, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $html = $this->template(
            'Cuenta creada',
            '<p>Hola <strong>' . $safeName . '</strong>.</p>'
            . '<p>Tu cuenta de YanielCMS se creó correctamente y está pendiente de revisión.</p>'
            . '<p>Un GM de nivel 4 debe confirmar y activar la cuenta antes de que puedas iniciar sesión en la web.</p>'
        );
        $plain = "Hola {$username}.\n\nTu cuenta de YanielCMS se creó y está pendiente de revisión. Un GM de nivel 4 debe activarla antes de que puedas iniciar sesión en la web.";
        (new MailService())->send($email, 'Cuenta creada · pendiente de activación', $html, $plain);
    }

    public function sendStatusChanged(string $email, string $username, string $status): void
    {
        $active = $status === 'active';
        $safeName = htmlspecialchars($username, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $message = $active
            ? 'Un GM de nivel 4 ha confirmado tu cuenta. Ya puedes iniciar sesión en YanielCMS.'
            : 'Un GM de nivel 4 ha desactivado tu acceso a YanielCMS. Contacta con la administración si necesitas más información.';
        $html = $this->template(
            $active ? 'Cuenta activada' : 'Cuenta desactivada',
            '<p>Hola <strong>' . $safeName . '</strong>.</p><p>' . $message . '</p>'
        );
        $plain = "Hola {$username}.\n\n{$message}";
        (new MailService())->send($email, $active ? 'Tu cuenta de YanielCMS está activa' : 'Aviso sobre tu cuenta de YanielCMS', $html, $plain);
    }

    private function template(string $title, string $content): string
    {
        $safeTitle = htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        return '<!doctype html><html lang="es"><head><meta charset="utf-8"></head>'
            . '<body style="margin:0;padding:32px;background:#0b1420;color:#edf2f7;font-family:Arial,sans-serif">'
            . '<div style="max-width:560px;margin:auto;padding:28px;border:1px solid #34465d;border-radius:14px;background:#142337">'
            . '<div style="color:#d8b46f;font-size:12px;font-weight:bold;letter-spacing:2px">YANIEL CMS</div>'
            . '<h1 style="margin:18px 0 10px;color:#fff">' . $safeTitle . '</h1>'
            . '<div style="line-height:1.7;color:#c5d0dd">' . $content . '</div>'
            . '<p style="margin-top:24px;color:#91a4ba;font-size:12px">Mensaje automático. No respondas a este correo.</p>'
            . '</div></body></html>';
    }
}
