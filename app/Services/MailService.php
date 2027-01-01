<?php
declare(strict_types=1);

namespace Yaniel\Services;

use RuntimeException;
use Yaniel\Core\Env;

/** SMTP transport shared by YanielCMS. Uses Mailpit automatically on local hosts. */
final class MailService
{
    /** @return array<string, string|bool|int> */
    public function configurationSummary(): array
    {
        $settings = $this->settings();
        $enabled = $this->isEnabled($settings);
        $isMailpit = $settings['host'] === '127.0.0.1'
            && $settings['port'] === 1025
            && $settings['encryption'] === 'none';

        return [
            'enabled' => $enabled,
            'provider' => $isMailpit ? 'Mailpit local' : 'Servidor SMTP',
            'host' => $settings['host'] !== '' ? $settings['host'] : 'No configurado',
            'port' => $settings['port'],
            'encryption' => $settings['encryption'],
            'from' => $settings['from'],
            'from_name' => $settings['from_name'],
            'authenticated' => $settings['username'] !== '',
            'local_host' => $this->isLocalHost(),
        ];
    }

    public function sendTest(string $recipient): void
    {
        $siteName = Env::get('SERVER_NAME', 'Yaniel CMS') ?? 'Yaniel CMS';
        $safeName = htmlspecialchars($siteName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $html = '<!doctype html><html lang="es"><head><meta charset="utf-8"></head>'
            . '<body style="margin:0;padding:32px;background:#0b1420;color:#edf2f7;font-family:Arial,sans-serif">'
            . '<div style="max-width:560px;margin:auto;padding:28px;border:1px solid #34465d;border-radius:14px;background:#142337">'
            . '<div style="color:#d8b46f;font-size:12px;font-weight:bold;letter-spacing:2px">YANIEL CMS</div>'
            . '<h1 style="margin:18px 0 10px;color:#fff">Correo de prueba correcto</h1>'
            . '<p style="line-height:1.6;color:#c5d0dd">El envío SMTP de <strong>' . $safeName . '</strong> funciona.</p>'
            . '<p style="color:#91a4ba;font-size:13px">Mensaje generado desde el panel GM para comprobar Mailpit.</p>'
            . '</div></body></html>';
        $plain = "Correo de prueba correcto\n\nEl envío SMTP de {$siteName} funciona.\nMensaje generado desde el panel GM.";

        $this->send($recipient, 'Prueba de correo · ' . $siteName, $html, $plain);
    }

    public function send(string $recipient, string $subject, string $html, string $plain): void
    {
        $settings = $this->settings();
        if (!$this->isEnabled($settings)) {
            throw new RuntimeException('El envío de correo está desactivado o el servidor SMTP no está configurado.');
        }
        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Dirección de destino no válida.');
        }
        if (!filter_var($settings['from'], FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('MAIL_FROM_ADDRESS no contiene una dirección válida.');
        }
        if (($settings['username'] === '') !== ($settings['password'] === '')) {
            throw new RuntimeException('Configura juntos MAIL_USERNAME y MAIL_PASSWORD, o deja ambos vacíos.');
        }

        $socket = $this->connect($settings);
        try {
            $this->expect($socket, [220]);
            $this->command($socket, 'EHLO yanielcms.local', [250]);

            if ($settings['encryption'] === 'starttls') {
                $this->command($socket, 'STARTTLS', [220]);
                $crypto = @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                if ($crypto !== true) {
                    throw new RuntimeException('No se pudo negociar TLS con el servidor SMTP.');
                }
                $this->command($socket, 'EHLO yanielcms.local', [250]);
            }

            if ($settings['username'] !== '') {
                $this->command($socket, 'AUTH LOGIN', [334]);
                $this->command($socket, base64_encode($settings['username']), [334]);
                $this->command($socket, base64_encode($settings['password']), [235]);
            }

            $this->command($socket, 'MAIL FROM:<' . $settings['from'] . '>', [250]);
            $this->command($socket, 'RCPT TO:<' . $recipient . '>', [250, 251]);
            $this->command($socket, 'DATA', [354]);

            $message = $this->buildMessage($settings, $recipient, $subject, $html, $plain);
            $message = preg_replace('/(^|\r\n)\./', '$1..', $message) ?? $message;
            $this->write($socket, $message . "\r\n.\r\n");
            $this->expect($socket, [250]);
            $this->command($socket, 'QUIT', [221]);
        } finally {
            fclose($socket);
        }
    }

    /** @return array{enabled:bool,host:string,port:int,encryption:string,username:string,password:string,from:string,from_name:string,timeout:int} */
    private function settings(): array
    {
        $local = $this->isLocalHost();
        $defaultHost = $local ? '127.0.0.1' : '';
        return [
            'enabled' => Env::bool('MAIL_ENABLED', $local),
            'host' => trim((string) Env::get('MAIL_HOST', $defaultHost)),
            'port' => max(1, min(65535, (int) Env::get('MAIL_PORT', $local ? '1025' : '587'))),
            'encryption' => strtolower(trim((string) Env::get('MAIL_ENCRYPTION', $local ? 'none' : 'starttls'))),
            'username' => (string) Env::get('MAIL_USERNAME', ''),
            'password' => (string) Env::get('MAIL_PASSWORD', ''),
            'from' => trim((string) Env::get('MAIL_FROM_ADDRESS', $local ? 'noreply@yanielcms.local' : '')),
            'from_name' => trim((string) Env::get('MAIL_FROM_NAME', Env::get('SERVER_NAME', 'Yaniel CMS') ?? 'Yaniel CMS')),
            'timeout' => max(3, min(30, (int) Env::get('MAIL_TIMEOUT', '8'))),
        ];
    }

    /** @param array<string, mixed> $settings */
    private function isEnabled(array $settings): bool
    {
        return $settings['enabled'] === true
            && $settings['host'] !== ''
            && in_array($settings['encryption'], ['none', 'starttls', 'ssl'], true);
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

    /** @param array<string, mixed> $settings */
    private function connect(array $settings)
    {
        $host = $settings['host'];
        $transport = $settings['encryption'] === 'ssl' ? 'ssl://' : 'tcp://';
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'SNI_enabled' => true,
            ],
        ]);
        $errorCode = 0;
        $errorMessage = '';
        $socket = @stream_socket_client(
            $transport . $host . ':' . $settings['port'],
            $errorCode,
            $errorMessage,
            $settings['timeout'],
            STREAM_CLIENT_CONNECT,
            $context
        );
        if ($socket === false) {
            throw new RuntimeException('No se pudo conectar con SMTP (' . $errorCode . '): ' . $errorMessage);
        }
        stream_set_timeout($socket, $settings['timeout']);
        return $socket;
    }

    /** @param resource $socket @param int[] $expected */
    private function command($socket, string $command, array $expected): string
    {
        $this->write($socket, $command . "\r\n");
        return $this->expect($socket, $expected);
    }

    /** @param resource $socket @param int[] $expected */
    private function expect($socket, array $expected): string
    {
        $response = '';
        do {
            $line = fgets($socket, 2048);
            if ($line === false) {
                $meta = stream_get_meta_data($socket);
                throw new RuntimeException(!empty($meta['timed_out']) ? 'Tiempo de espera agotado en SMTP.' : 'El servidor SMTP cerró la conexión inesperadamente.');
            }
            $response .= $line;
            if (strlen($response) > 8192) {
                throw new RuntimeException('Respuesta SMTP demasiado larga.');
            }
        } while (preg_match('/^\d{3}-/', $line) === 1);

        $code = (int) substr($response, 0, 3);
        if (!in_array($code, $expected, true)) {
            $safeResponse = trim(preg_replace('/[\r\n]+/', ' ', $response) ?? $response);
            throw new RuntimeException('Respuesta SMTP inesperada (' . $code . '): ' . substr($safeResponse, 0, 500));
        }
        return $response;
    }

    /** @param resource $socket */
    private function write($socket, string $data): void
    {
        $length = strlen($data);
        $offset = 0;
        while ($offset < $length) {
            $written = fwrite($socket, substr($data, $offset));
            if ($written === false || $written === 0) {
                throw new RuntimeException('No se pudo escribir en la conexión SMTP.');
            }
            $offset += $written;
        }
    }

    /** @param array<string, mixed> $settings */
    private function buildMessage(array $settings, string $recipient, string $subject, string $html, string $plain): string
    {
        $boundary = 'yaniel_' . bin2hex(random_bytes(16));
        $fromName = $this->encodeHeader($settings['from_name']);
        $subjectHeader = $this->encodeHeader($subject);
        $domain = substr(strrchr($settings['from'], '@') ?: '@localhost', 1);
        $headers = [
            'Date: ' . date(DATE_RFC2822),
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $domain . '>',
            'From: ' . $fromName . ' <' . $settings['from'] . '>',
            'To: <' . $recipient . '>',
            'Subject: ' . $subjectHeader,
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
            'X-Mailer: YanielCMS SMTP',
        ];
        $body = '--' . $boundary . "\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($plain), 76, "\r\n")
            . '--' . $boundary . "\r\n"
            . "Content-Type: text/html; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($html), 76, "\r\n")
            . '--' . $boundary . "--";
        return implode("\r\n", $headers) . "\r\n\r\n" . $body;
    }

    private function encodeHeader(string $value): string
    {
        $value = str_replace(["\r", "\n"], '', $value);
        return '=?UTF-8?B?' . base64_encode($value) . '?=';
    }
}
