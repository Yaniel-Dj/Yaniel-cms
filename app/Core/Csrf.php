<?php
declare(strict_types=1);

namespace Yaniel\Core;

final class Csrf
{
    private const SESSION_KEY = '_csrf_token';

    public static function token(): string
    {
        Session::start();
        if (empty($_SESSION[self::SESSION_KEY]) || !is_string($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::SESSION_KEY];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . htmlspecialchars(self::token(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">';
    }

    public static function validate(?string $submittedToken): bool
    {
        Session::start();
        $storedToken = $_SESSION[self::SESSION_KEY] ?? null;
        return is_string($storedToken)
            && is_string($submittedToken)
            && $submittedToken !== ''
            && hash_equals($storedToken, $submittedToken);
    }

    public static function requireValid(?string $submittedToken): void
    {
        if (!self::validate($submittedToken)) {
            http_response_code(419);
            throw new \RuntimeException('La sesión del formulario ha caducado. Recarga la página e inténtalo de nuevo.');
        }
    }

    public static function rotate(): void
    {
        Session::start();
        $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
    }
}
