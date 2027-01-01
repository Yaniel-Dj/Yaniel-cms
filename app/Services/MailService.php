<?php
declare(strict_types=1);

namespace Yaniel\Services;

use RuntimeException;
use Yaniel\Core\Env;

/**
 * Internal message transport from YanielCMS to private Yaniel Mail inboxes.
 * Requests are authenticated with a timestamped HMAC-SHA256 signature.
 */
final class MailService
{
    /** @return array<string, string|bool|int> */
    public function configurationSummary(): array
    {
        $settings = $this->apiSettings();
        $parts = $settings['url'] !== '' ? parse_url($settings['url']) : false;
        return [
            'enabled' => $settings['url'] !== '' && strlen($settings['secret']) >= 32,
            'provider' => 'Yaniel Mail',
            'host' => is_array($parts) ? (string) ($parts['host'] ?? 'URL no válida') : 'No configurado',
            'port' => is_array($parts) ? (int) ($parts['port'] ?? (($parts['scheme'] ?? '') === 'https' ? 443 : 80)) : 0,
            'encryption' => is_array($parts) ? strtoupper((string) ($parts['scheme'] ?? '')) . ' + HMAC-SHA256' : 'HMAC-SHA256',
            'from' => 'noreply@' . $settings['domain'],
            'from_name' => 'YanielCMS',
            'authenticated' => strlen($settings['secret']) >= 32,
            'local_host' => $this->isLocalHost(),
        ];
    }

    public function verifyMailbox(string $email): bool
    {
        $email = strtolower(trim($email));
        $settings = $this->apiSettings();
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !str_ends_with($email, '@' . $settings['domain'])) {
            return false;
        }
        $result = $this->request(['action' => 'verify', 'email' => $email]);
        return !empty($result['exists']);
    }

    public function sendTest(string $recipient): void
    {
        $siteName = Env::get('SERVER_NAME', 'YanielCMS') ?? 'YanielCMS';
        $safeName = htmlspecialchars($siteName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $plain = "Correo de prueba correcto\n\nEl servicio interno de Yaniel Mail recibió este mensaje de {$siteName}.";
        $html = '<!doctype html><html lang="es"><body style="margin:0;padding:28px;background:#eef2f7;font-family:Arial,sans-serif;color:#172033">'
            . '<div style="max-width:560px;margin:auto;padding:28px;border-radius:16px;background:#fff;border:1px solid #dbe3ef">'
            . '<div style="font-size:12px;font-weight:bold;letter-spacing:2px;color:#64748b">YANIEL CMS</div>'
            . '<h1 style="font-size:25px">Correo de prueba correcto</h1>'
            . '<p>El servicio interno de <strong>' . $safeName . '</strong> recibió este mensaje de prueba.</p>'
            . '</div></body></html>';
        $this->send($recipient, 'Prueba de correo · ' . $siteName, $html, $plain);
    }

    public function send(string $recipient, string $subject, string $html, string $plain): void
    {
        $recipient = strtolower(trim($recipient));
        $settings = $this->apiSettings();
        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL) || !str_ends_with($recipient, '@' . $settings['domain'])) {
            throw new RuntimeException('El destinatario debe ser una dirección activa de Yaniel Mail.');
        }
        if (trim($subject) === '' || mb_strlen($subject) > 200
            || trim($plain) === '' || mb_strlen($plain) > 50000
            || trim($html) === '' || mb_strlen($html) > 80000) {
            throw new RuntimeException('El mensaje no cumple los límites permitidos.');
        }
        $this->request([
            'action' => 'send',
            'to' => $recipient,
            'subject' => trim($subject),
            'body' => trim($plain),
            'html_body' => trim($html),
        ]);
    }

    /** @return array{url:string,secret:string,domain:string} */
    private function apiSettings(): array
    {
        $url = trim((string) Env::get('YANIEL_MAIL_API_URL', ''));
        $secret = trim((string) Env::get('YANIEL_MAIL_API_SECRET', ''));
        $domain = strtolower(trim((string) Env::get('YANIEL_MAIL_DOMAIN', 'yaniel.mail')));
        if ($domain === '' || str_contains($domain, '@')) {
            $domain = 'yaniel.mail';
        }
        return ['url' => $url, 'secret' => $secret, 'domain' => $domain];
    }

    /** @param array<string, scalar> $payload @return array<string, mixed> */
    private function request(array $payload): array
    {
        $settings = $this->apiSettings();
        $parts = parse_url($settings['url']);
        if ($settings['url'] === '' || strlen($settings['secret']) < 32
            || !is_array($parts)
            || !in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)
            || empty($parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])) {
            throw new RuntimeException('Configura YANIEL_MAIL_API_URL y un YANIEL_MAIL_API_SECRET de al menos 32 caracteres.');
        }

        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($body)) {
            throw new RuntimeException('No se pudo preparar la solicitud a Yaniel Mail.');
        }
        $timestamp = (string) time();
        $signature = hash_hmac('sha256', $timestamp . "\n" . $body, $settings['secret']);
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\nAccept: application/json\r\n"
                    . "X-Yaniel-Timestamp: {$timestamp}\r\nX-Yaniel-Signature: {$signature}\r\n",
                'content' => $body,
                'timeout' => 8,
                'ignore_errors' => true,
                'follow_location' => 0,
                'max_redirects' => 0,
                'protocol_version' => 1.1,
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);
        $response = @file_get_contents($settings['url'], false, $context);
        $headers = $http_response_header ?? [];
        $status = 0;
        if (isset($headers[0]) && preg_match('/\s([0-9]{3})\s/', $headers[0], $match)) {
            $status = (int) $match[1];
        }
        if (!is_string($response) || $status < 200 || $status >= 300) {
            throw new RuntimeException('Yaniel Mail no pudo procesar la solicitud (HTTP ' . $status . ').');
        }
        $decoded = json_decode($response, true);
        if (!is_array($decoded) || empty($decoded['ok'])) {
            throw new RuntimeException('Yaniel Mail rechazó la solicitud.');
        }
        return $decoded;
    }

    private function isLocalHost(): bool
    {
        $host = strtolower(trim((string) ($_SERVER['HTTP_HOST'] ?? 'localhost')));
        $host = preg_replace('/:\d+$/', '', $host) ?? $host;
        return in_array($host, ['localhost', '127.0.0.1', '::1'], true)
            || str_ends_with($host, '.test')
            || str_ends_with($host, '.localhost')
            || str_ends_with($host, '.local');
    }
}
