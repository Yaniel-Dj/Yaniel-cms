<?php
declare(strict_types=1);

namespace Yaniel\Core;

final class Auth
{
    public static function login(int $accountId, string $username, bool $isAdmin): void
    {
        if ($accountId <= 0) {
            throw new \InvalidArgumentException('Identificador de cuenta no válido.');
        }

        Session::regenerate();
        $_SESSION['web_user_id'] = $accountId;
        $_SESSION['web_username'] = strtoupper(trim($username));
        $_SESSION['web_logueado'] = true;
        $_SESSION['es_admin'] = $isAdmin;
        Csrf::rotate();
    }

    public static function logout(): void
    {
        Session::destroy();
    }

    public static function check(): bool
    {
        if (empty($_SESSION['web_logueado']) || (int) ($_SESSION['web_user_id'] ?? 0) <= 0) {
            return false;
        }

        // Revalidate active bans once per request so a session opened before a
        // ban cannot continue using the shop, forum or account pages.
        static $banVerified = [];
        static $banCheckFailed = [];
        $accountId = (int) $_SESSION['web_user_id'];

        // Avoid repeating the same failed database check several times in one request.
        if (isset($banCheckFailed[$accountId])) {
            return false;
        }

        if (!array_key_exists($accountId, $banVerified)) {
            try {
                $isBanned = (new \\Yaniel\\Models\\AccountRepository())->isBanned($accountId);
                $banVerified[$accountId] = !$isBanned;
            } catch (\\Throwable $error) {
                // A database/schema failure is not proof that the account is banned.
                // Deny this request, but preserve the session so a temporary outage
                // does not force the user to authenticate again.
                error_log('[auth:ban-check] ' . $error->getMessage());
                $banCheckFailed[$accountId] = true;
                $_SESSION['_yaniel_auth_ban_check_error'] = true;
                return false;
            }
        }

        // Only a confirmed active ban destroys the session.
        if (!$banVerified[$accountId]) {
            self::logout();
            return false;
        }

        unset($_SESSION['_yaniel_auth_ban_check_error']);
        return true;
    }

    public static function isAdmin(): bool
    {
        if (!self::check() || empty($_SESSION['es_admin'])) {
            return false;
        }

        // Verifica el rango GM en la base auth en cada petición; si la BD falla, deniega.
        static $verified = [];
        $accountId = (int) $_SESSION['web_user_id'];
        if (!array_key_exists($accountId, $verified)) {
            try {
                $verified[$accountId] = (new \Yaniel\Models\AccountRepository())->gmLevel($accountId) >= 4;
            } catch (\Throwable $error) {
                error_log('[auth:gm-check] ' . $error->getMessage());
                $verified[$accountId] = false;
            }
        }

        return $verified[$accountId];
    }

    public static function id(): ?int
    {
        return self::check() ? (int) $_SESSION['web_user_id'] : null;
    }

    public static function username(): ?string
    {
        return self::check() ? (string) ($_SESSION['web_username'] ?? '') : null;
    }
}
