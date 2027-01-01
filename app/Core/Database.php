<?php
declare(strict_types=1);

namespace Yaniel\Core;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    /** @var array<string, PDO> */
    private static array $connections = [];

    /** @var array<string, PDOException> Failed connection attempts for this request. */
    private static array $connectionFailures = [];

    private const DATABASES = [
        'auth' => 'DB_AUTH_DATABASE',
        'characters' => 'DB_CHARACTERS_DATABASE',
        'world' => 'DB_WORLD_DATABASE',
        'shop' => 'DB_SHOP_DATABASE',
    ];

    public static function connection(string $name = 'auth'): PDO
    {
        if (!isset(self::DATABASES[$name])) {
            throw new RuntimeException('Conexión de base de datos no permitida.');
        }

        if (isset(self::$connections[$name])) {
            return self::$connections[$name];
        }
        if (isset(self::$connectionFailures[$name])) {
            throw new RuntimeException('No se pudo conectar con la base de datos.', 0, self::$connectionFailures[$name]);
        }

        $host = Env::required('DB_HOST');
        $port = Env::get('DB_PORT', '3306');
        $database = Env::required(self::DATABASES[$name]);
        $username = Env::required('DB_USERNAME');
        $password = Env::required('DB_PASSWORD');

        if (!preg_match('/^[A-Za-z0-9_]+$/', $database)) {
            throw new RuntimeException('Nombre de base de datos no válido en la configuración.');
        }

        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $database);

        try {
            self::$connections[$name] = new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => false,
                PDO::ATTR_TIMEOUT => 5,
            ]);
            unset(self::$connectionFailures[$name]);
        } catch (PDOException $exception) {
            // No se propagan credenciales, host ni detalles del servidor al navegador.
            error_log(sprintf('[database:%s] %s', $name, $exception->getMessage()));
            self::$connectionFailures[$name] = $exception;
            // Preserve the PDO exception internally so callers can distinguish a
            // transient connection failure from a missing table / invalid query.
            throw new RuntimeException('No se pudo conectar con la base de datos.', 0, $exception);
        }

        return self::$connections[$name];
    }

    /**
     * Detect only connection-level failures that may succeed after reconnecting.
     * SQL/schema errors (missing tables, unknown columns, permission errors) are excluded.
     */
    public static function isConnectionFailure(\Throwable $error): bool
    {
        $connectionDriverCodes = [1040, 2002, 2003, 2006, 2013, 2026, 2055];

        do {
            if ($error instanceof PDOException) {
                $state = (string) $error->getCode();
                $driverCode = (int) ($error->errorInfo[1] ?? 0);

                if (str_starts_with($state, '08')
                    || in_array((int) $state, $connectionDriverCodes, true)
                    || in_array($driverCode, $connectionDriverCodes, true)) {
                    return true;
                }
            }

            $error = $error->getPrevious();
        } while ($error !== null);

        return false;
    }

    /**
     * Discard one cached PDO handle so the next query opens a fresh connection.
     */
    public static function close(string $name): void
    {
        if (!isset(self::DATABASES[$name])) {
            throw new RuntimeException('Conexión de base de datos no permitida.');
        }

        unset(self::$connections[$name]);
        unset(self::$connectionFailures[$name]);
    }

    public static function closeAll(): void
    {
        self::$connections = [];
        self::$connectionFailures = [];
    }
}
