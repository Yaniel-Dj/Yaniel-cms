<?php
declare(strict_types=1);

namespace Yaniel\Services;

use RuntimeException;
use Throwable;
use Yaniel\Core\Database;
use Yaniel\Core\Env;
use Yaniel\Models\AccountActivationRepository;
use Yaniel\Models\AccountRepository;
use Yaniel\Models\AccountSecurityLogRepository;
use PDO;

final class PasswordRecoveryService
{
    private static bool $schemaReady = false;

    public function __construct(
        private readonly AccountRepository $accounts = new AccountRepository(),
        private readonly AccountActivationRepository $activation = new AccountActivationRepository(),
        private readonly Srp6Service $srp = new Srp6Service()
    ) {}

    private function db(): PDO
    {
        $pdo = Database::connection('shop');
        if (!self::$schemaReady) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS web_password_reset_tokens (
                token_hash CHAR(64) NOT NULL,
                account_id INT UNSIGNED NOT NULL,
                expires_at DATETIME NOT NULL,
                used_at DATETIME NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (token_hash),
                KEY idx_password_reset_account_created (account_id, created_at),
                KEY idx_password_reset_expiry (expires_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            self::$schemaReady = true;
        }
        return $pdo;
    }

    /**
     * Does not reveal whether an account exists, is active, or has an email.
     * The caller always displays the same response for a valid email address.
     */
    public function requestReset(string $email): void
    {
        $email = trim($email);
        $account = $this->accounts->findByEmail($email);
        if (!$account
            || trim((string) ($account['email'] ?? '')) === ''
            || (int) ($account['locked'] ?? 0) === 1
            || $this->activation->statusFor((int) $account['id']) !== 'active') {
            return;
        }

        $pdo = $this->db();
        $pdo->beginTransaction();
        try {
            $rate = $pdo->prepare(
                'SELECT COUNT(*) FROM web_password_reset_tokens
                 WHERE account_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)'
            );
            $rate->execute([(int) $account['id']]);
            if ((int) $rate->fetchColumn() >= 3) {
                $pdo->commit();
                return;
            }

            $cleanup = $pdo->prepare(
                'DELETE FROM web_password_reset_tokens
                 WHERE account_id = ? AND (used_at IS NOT NULL OR expires_at < NOW())'
            );
            $cleanup->execute([(int) $account['id']]);

            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);
            $insert = $pdo->prepare(
                'INSERT INTO web_password_reset_tokens (token_hash, account_id, expires_at)
                 VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))'
            );
            $insert->execute([$tokenHash, (int) $account['id']]);
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $this->rollbackIfActive($pdo);
            }
            throw $error;
        }

        $url = $this->absoluteUrl('/restablecer?token=' . rawurlencode($token));
        $safeName = htmlspecialchars((string) $account['username'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeUrl = htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $html = '<!doctype html><html lang="es"><head><meta charset="utf-8"></head>'
            . '<body style="margin:0;padding:32px;background:#0b1420;color:#edf2f7;font-family:Arial,sans-serif">'
            . '<div style="max-width:560px;margin:auto;padding:28px;border:1px solid #34465d;border-radius:14px;background:#142337">'
            . '<div style="color:#d8b46f;font-size:12px;font-weight:bold;letter-spacing:2px">YANIEL CMS</div>'
            . '<h1 style="margin:18px 0 10px;color:#fff">Restablecer contraseña</h1>'
            . '<p style="line-height:1.7;color:#c5d0dd">Hola <strong>' . $safeName . '</strong>. Recibimos una solicitud para cambiar la contraseña de tu cuenta.</p>'
            . '<p style="margin:26px 0"><a href="' . $safeUrl . '" style="display:inline-block;padding:13px 20px;border-radius:8px;background:#d6b36d;color:#171b22;text-decoration:none;font-weight:bold">Crear nueva contraseña</a></p>'
            . '<p style="line-height:1.7;color:#c5d0dd">El enlace caduca en 30 minutos y solo puede utilizarse una vez.</p>'
            . '<p style="color:#91a4ba;font-size:12px;word-break:break-all">Si el botón no funciona, copia este enlace:<br>' . $safeUrl . '</p>'
            . '<p style="color:#91a4ba;font-size:12px">Si no solicitaste este cambio, ignora el mensaje. Tu contraseña no cambiará.</p>'
            . '</div></body></html>';
        $plain = "Hola {$account['username']}.\n\nRecibimos una solicitud para cambiar la contraseña de tu cuenta.\nAbre este enlace antes de 30 minutos: {$url}\n\nEl enlace solo puede utilizarse una vez. Si no solicitaste este cambio, ignora el mensaje.";

        try {
            (new MailService())->send((string) $account['email'], 'Restablecer contraseña · YanielCMS', $html, $plain);
        } catch (Throwable $error) {
            $invalidate = $pdo->prepare('UPDATE web_password_reset_tokens SET used_at = NOW() WHERE token_hash = ?');
            $invalidate->execute([$tokenHash]);
            throw $error;
        }
    }

    public function isValidToken(string $token): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/i', $token)) {
            return false;
        }
        $tokenHash = hash('sha256', $token);
        $stmt = $this->db()->prepare(
            'SELECT account_id FROM web_password_reset_tokens
             WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1'
        );
        $stmt->execute([$tokenHash]);
        $accountId = (int) $stmt->fetchColumn();
        if ($accountId <= 0) {
            return false;
        }
        $account = $this->accounts->findById($accountId);
        return $account !== null
            && (int) ($account['locked'] ?? 0) === 0
            && $this->activation->statusFor($accountId) === 'active';
    }

    public function resetPassword(string $token, string $password, string $confirmation): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/i', $token)
            || strlen($password) < 6
            || strlen($password) > 16
            || $password !== $confirmation) {
            return false;
        }
        if (!$this->srp->available()) {
            throw new RuntimeException('La extensión GMP necesaria para SRP6 no está disponible.');
        }

        $pdo = $this->db();
        // AccountActivationRepository lazily creates its tables with DDL.
        // MySQL implicitly commits DDL, so prepare them before opening this transaction.
        $this->activation->ensureSchema();
        $tokenHash = hash('sha256', $token);
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'SELECT account_id FROM web_password_reset_tokens
                 WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()
                 LIMIT 1 FOR UPDATE'
            );
            $stmt->execute([$tokenHash]);
            $accountId = (int) $stmt->fetchColumn();
            if ($accountId <= 0) {
                $this->rollbackIfActive($pdo);
                return false;
            }

            $account = $this->accounts->findById($accountId);
            if (!$account
                || (int) ($account['locked'] ?? 0) === 1
                || $this->activation->statusFor($accountId) !== 'active') {
                $this->rollbackIfActive($pdo);
                return false;
            }

            $pair = $this->srp->createVerifier((string) $account['username'], $password);
            $this->accounts->updateVerifier($accountId, $pair['salt'], $pair['verifier']);

            $consume = $pdo->prepare(
                'UPDATE web_password_reset_tokens SET used_at = NOW()
                 WHERE account_id = ? AND used_at IS NULL'
            );
            $consume->execute([$accountId]);
            $pdo->commit();

            try {
                (new AccountSecurityLogRepository())->record(
                    $accountId,
                    'password_change',
                    'success',
                    'Contraseña restablecida mediante correo electrónico.'
                );
            } catch (Throwable $logError) {
                error_log('[password-reset:audit] ' . $logError->getMessage());
            }
            return true;
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $this->rollbackIfActive($pdo);
            }
            throw $error;
        }
    }

    private function rollbackIfActive(PDO $pdo): void
    {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }

    private function absoluteUrl(string $path): string
    {
        $configured = trim((string) Env::get('APP_URL', ''));
        if ($configured !== '') {
            $parts = parse_url($configured);
            if (is_array($parts) && in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)
                && isset($parts['host'])) {
                $base = strtolower((string) $parts['scheme']) . '://' . (string) $parts['host'];
                if (isset($parts['port'])) {
                    $base .= ':' . (int) $parts['port'];
                }
                return rtrim($base, '/') . $path;
            }
        }

        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        if (!preg_match('/^[A-Za-z0-9.-]+(?::[0-9]{1,5})?$/', $host)) {
            $host = 'localhost';
        }
        $https = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
        $scheme = $https ? 'https' : 'http';
        return $scheme . '://' . $host . $path;
    }
}
