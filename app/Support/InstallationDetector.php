<?php
declare(strict_types=1);

namespace Yaniel\Support;

use PDO;
use Throwable;

final class InstallationDetector
{
    /**
     * BlizzCMS-style first-run gate: an .env file alone is not proof that the
     * CMS has been installed. Confirm the real shop schema and final migration.
     */
    public static function isInstalled(string $root): bool
    {
        $root = rtrim($root, DIRECTORY_SEPARATOR);
        $envFile = $root . '/.env';
        $lockFile = $root . '/storage/.installed';

        if (!is_file($envFile) || !is_readable($envFile)) {
            return false;
        }

        if (is_file($lockFile)) {
            return true;
        }

        try {
            $config = self::readEnv($envFile);
            $requiredValues = [
                'DB_HOST', 'DB_PORT', 'DB_USERNAME', 'DB_PASSWORD',
                'DB_AUTH_DATABASE', 'DB_CHARACTERS_DATABASE', 'DB_WORLD_DATABASE', 'DB_SHOP_DATABASE',
                'GAME_CORE', 'GAME_HOST', 'GAME_PORT', 'GAME_TIMEOUT', 'GAME_EXPANSION',
                'SOAP_HOST', 'SOAP_PORT', 'SOAP_URI', 'SOAP_USERNAME', 'SOAP_PASSWORD',
                'SERVER_NAME', 'APP_TIMEZONE',
            ];
            foreach ($requiredValues as $key) {
                if (!array_key_exists($key, $config)) {
                    return false;
                }
                if ($key !== 'DB_PASSWORD' && trim($config[$key]) === '') {
                    return false;
                }
            }
            if (!in_array($config['GAME_CORE'], ['azerothcore', 'trinitycore'], true)) {
                return false;
            }
            if (!in_array($config['APP_TIMEZONE'], timezone_identifiers_list(), true)) {
                return false;
            }

            $database = (string) $config['DB_SHOP_DATABASE'];
            if (!preg_match('/^[A-Za-z0-9_]+$/', $database)) {
                return false;
            }
            $port = (int) ($config['DB_PORT'] ?? 3306);
            if ($port < 1 || $port > 65535) {
                return false;
            }

            $pdo = new PDO(
                sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $config['DB_HOST'], $port, $database),
                (string) $config['DB_USERNAME'],
                (string) ($config['DB_PASSWORD'] ?? ''),
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_TIMEOUT => 3,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );

            $tables = $pdo->prepare(
                "SELECT COUNT(*) FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = ? AND TABLE_NAME IN ('web_schema_migrations', 'web_install_state')
                 AND TABLE_TYPE = 'BASE TABLE'"
            );
            $tables->execute([$database]);
            if ((int) $tables->fetchColumn() !== 2) {
                return false;
            }

            $migrations = $pdo->query(
                "SELECT COUNT(*) FROM web_schema_migrations WHERE version IN ('001', '018')"
            );
            if ((int) $migrations->fetchColumn() !== 2) {
                return false;
            }

            $directory = dirname($lockFile);
            if (is_dir($directory) && is_writable($directory)) {
                @file_put_contents($lockFile, 'installed=' . date(DATE_ATOM) . "\n", LOCK_EX);
                @chmod($lockFile, 0640);
            }

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private static function readEnv(string $file): array
    {
        $values = [];
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            if ($value !== '' && strlen($value) >= 2
                && (($value[0] === '"' && str_ends_with($value, '"')) || ($value[0] === "'" && str_ends_with($value, "'")))) {
                $value = substr($value, 1, -1);
            }
            if (preg_match('/^[A-Z][A-Z0-9_]*$/', $key)) {
                $values[$key] = $value;
            }
        }
        return $values;
    }
}
