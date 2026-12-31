<?php
declare(strict_types=1);

namespace Yaniel\\Core;

final class Auth
{
    public static function login(int $accountId, string $username, bool $isAdmin): void
    {
        if ($accountId <= 0) {
            throw new \\InvalidArgumentException('Identificador de cuenta no válido.');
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

    /**
     * The login controller validates the account and active ban before creating
     * the session. Keep page rendering session-based so every navigation does not
     * perform another auth-database round trip or interrupt an existing session
     * during a temporary database hiccup.
     */
    public static function check(): bool
    {
        return !empty($_SESSION['web_logueado']) && (int) ($_SESSION['web_user_id'] ?? 0) > 0;
    }

    /**
     * GM access is derived from the GM level verified at login (level 4+).
     * This avoids re-querying auth for every menu render and page navigation.
     */
    public static function isAdmin(): bool
    {
        return self::check() && !empty($_SESSION['es_admin']);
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
