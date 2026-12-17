<?php
declare(strict_types=1);

namespace Yaniel\Core;

final class Http
{
    public static function method(): string
    {
        return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    }

    public static function isPost(): bool
    {
        return self::method() === 'POST';
    }

    public static function redirect(string $location, int $status = 303): never
    {
        if ($location === '' || preg_match('/^[\r\n]/', $location)) {
            throw new \InvalidArgumentException('Destino de redirección no válido.');
        }
        header('Location: ' . $location, true, $status);
        exit;
    }

    public static function escape(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
