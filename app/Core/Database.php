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
        } catch (PDOException $exception) {
            // No se propagan credenciales, host ni detalles del servidor al navegador.
            error_log(sprintf('[database:%s] %s', $name, $exception->getMessage()));
            throw new RuntimeException('No se pudo conectar con la base de datos.');
        }

        return self::$connections[$name];
    }

    public static function closeAll(): void
    {
        self::$connections = [];
    }
}
