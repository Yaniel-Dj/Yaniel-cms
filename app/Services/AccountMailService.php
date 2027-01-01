<?php
declare(strict_types=1);

namespace Yaniel\Services;

use Yaniel\Core\Env;

final class AccountMailService
{
    public function sendActivationLink(string $email, string $username, string $token): void
    {
        $url = $this->absoluteUrl('/activar?token=' . rawurlencode($token));
        $plain = "Hola {$username}.\n\nPara activar tu cuenta de YanielCMS, abre este enlace antes de 24 horas:\n{$url}\n\nSi no solicitaste esta cuenta, ignora este mensaje.";
        (new MailService())->send($email, 'Activa tu cuenta · YanielCMS', '<p>Activa tu cuenta desde el enlace seguro.</p>', $plain);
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

    private function template(string $title, string $content): string
    {
        $safeTitle = htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        return '<!doctype html><html lang="es"><head><meta charset="utf-8"></head><body style="margin:0;padding:32px;background:#0b1420;color:#edf2f7;font-family:Arial,sans-serif"><div style="max-width:560px;margin:auto;padding:28px;border:1px solid #34465d;border-radius:14px;background:#142337"><div style="color:#d8b46f;font-size:12px;font-weight:bold;letter-spacing:2px">YANIEL CMS</div><h1 style="margin:18px 0 10px;color:#fff">' . $safeTitle . '</h1><div style="line-height:1.7;color:#c5d0dd">' . $content . '</div><p style="margin-top:24px;color:#91a4ba;font-size:12px">Mensaje automático. No respondas.</p></div></body></html>';
    }
}
