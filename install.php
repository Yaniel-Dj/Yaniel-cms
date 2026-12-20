<?php
declare(strict_types=1);

/**
 * Instalador local de Yaniel CMS MVC.
 * Genera .env, valida extensiones PHP y comprueba las bases seleccionadas del emulador.
 * No crea ni elimina tablas del servidor del juego.
 */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Strict',
        'path' => '/',
    ]);
    session_start();
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function validIdentifier(string $value): bool
{
    return (bool) preg_match('/^[A-Za-z0-9_]+$/', $value);
}

function envValue(string $value): string
{
    if (str_contains($value, "\n") || str_contains($value, "\r")) {
        throw new RuntimeException('Los valores de configuración no pueden contener saltos de línea.');
    }
    return $value;
}


function readEnvFile(string $file): array
{
    if (!is_file($file) || !is_readable($file)) throw new RuntimeException('No se pudo leer la configuración .env existente.');
    $values = [];
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if ($value !== '' && strlen($value) >= 2 && (($value[0] === '"' && str_ends_with($value, '"')) || ($value[0] === "'" && str_ends_with($value, "'")))) {
            $value = substr($value, 1, -1);
        }
        if (preg_match('/^[A-Z][A-Z0-9_]*$/', $key)) $values[$key] = $value;
    }
    return $values;
}

function splitSqlStatements(string $sql): array
{
    $statements = [];
    $buffer = '';
    $quote = null;
    $lineComment = false;
    $blockComment = false;
    $length = strlen($sql);

    for ($i = 0; $i < $length; $i++) {
        $char = $sql[$i];
        $next = $i + 1 < $length ? $sql[$i + 1] : '';

        if ($lineComment) {
            if ($char === "\n") {
                $lineComment = false;
                $buffer .= "\n";
            }
            continue;
        }
        if ($blockComment) {
            if ($char === '*' && $next === '/') {
                $blockComment = false;
                $i++;
            }
            continue;
        }
        if ($quote !== null) {
            $buffer .= $char;
            if ($char === '\\' && $quote !== '`' && $i + 1 < $length) {
                $buffer .= $sql[++$i];
                continue;
            }
            if ($char === $quote) {
                if ($next === $quote) {
                    $buffer .= $sql[++$i];
                } else {
                    $quote = null;
                }
            }
            continue;
        }

        if ($char === '-' && $next === '-' && ($i + 2 >= $length || ctype_space($sql[$i + 2]))) {
            $lineComment = true;
            $i++;
            continue;
        }
        if ($char === '#') {
            $lineComment = true;
            continue;
        }
        if ($char === '/' && $next === '*') {
            $blockComment = true;
            $i++;
            continue;
        }
        if ($char === "'" || $char === '"' || $char === '`') {
            $quote = $char;
            $buffer .= $char;
            continue;
        }
        if ($char === ';') {
            $statement = trim($buffer);
            if ($statement !== '') $statements[] = $statement;
            $buffer = '';
            continue;
        }
        $buffer .= $char;
    }

    $statement = trim($buffer);
    if ($statement !== '') $statements[] = $statement;
    return $statements;
}

function executeSqlFile(PDO $pdo, string $path, bool $ignoreInsertDuplicates = false): void
{
    $sql = file_get_contents($path);
    if ($sql === false) throw new RuntimeException('No se pudo leer el archivo SQL: ' . basename($path));

    foreach (splitSqlStatements($sql) as $statement) {
        $normalized = ltrim($statement);
        if (preg_match('/^(DROP\\s+(?:TABLE|DATABASE)|TRUNCATE\\s+TABLE|CREATE\\s+DATABASE|USE\\s+|SET\\s+|LOCK\\s+TABLES|UNLOCK\\s+TABLES|DELIMITER\\s+)/i', $normalized)) {
            continue;
        }
        if ($ignoreInsertDuplicates) {
            $statement = preg_replace('/^\\s*INSERT\\s+INTO\\s+/i', 'INSERT IGNORE INTO ', $statement, 1) ?? $statement;
        }
        $pdo->exec($statement);
    }
}

/**
 * Instala exclusivamente acore_shop. Nunca crea ni modifica las bases del reino.
 * El dump histórico solo se importa en una base recién creada o completamente vacía.
 * En bases existentes se ejecutan migraciones aditivas e idempotentes.
 */
function runShopMigrations(array $cfg, string $root): array
{
    foreach (['DB_HOST','DB_USERNAME','DB_SHOP_DATABASE'] as $key) {
        if (!isset($cfg[$key]) || trim((string)$cfg[$key]) === '') {
            throw new RuntimeException('La configuración no contiene ' . $key . '.');
        }
    }
    $database = (string) $cfg['DB_SHOP_DATABASE'];
    if (!validIdentifier($database)) throw new RuntimeException('El nombre de la base de datos de tienda no es válido.');
    $host = (string) $cfg['DB_HOST'];
    $port = (int) ($cfg['DB_PORT'] ?? 3306);
    if ($port < 1 || $port > 65535) throw new RuntimeException('El puerto MySQL no es válido.');
    $username = (string) $cfg['DB_USERNAME'];
    $password = (string) ($cfg['DB_PASSWORD'] ?? '');
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 8,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    // Conexión al servidor sin seleccionar una base que quizá todavía no exista.
    $server = new PDO(sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $host, $port), $username, $password, $options);
    $check = $server->prepare('SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?');
    $check->execute([$database]);
    $databaseExists = (int) $check->fetchColumn() > 0;
    $createdDatabase = false;
    if (!$databaseExists) {
        $server->exec('CREATE DATABASE `' . $database . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $createdDatabase = true;
    }

    $pdo = new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $database), $username, $password, $options);
    $tableCheck = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE'");
    $tableCheck->execute([$database]);
    $tablesBeforeInstall = (int) $tableCheck->fetchColumn();
    $stateExistsQuery = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'web_install_state'");
    $stateExistsQuery->execute([$database]);
    $hasInstallState = (int) $stateExistsQuery->fetchColumn() > 0;
    $resumeOriginalImport = false;
    if ($hasInstallState) {
        $stateQuery = $pdo->query("SELECT state FROM web_install_state WHERE install_key = 'acore_shop_original' LIMIT 1");
        $resumeOriginalImport = $stateQuery && $stateQuery->fetchColumn() === 'importing';
    }
    $importedOriginal = false;
    $pdo->exec("CREATE TABLE IF NOT EXISTS web_install_state (
        install_key VARCHAR(60) NOT NULL,
        state VARCHAR(20) NOT NULL,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (install_key)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Se marca la importación antes de empezar para poder reanudarla si PHP/MySQL se interrumpe.
    // Una base preexistente con tablas y sin esta marca jamás recibe el dump histórico.
    if ($tablesBeforeInstall === 0 || $resumeOriginalImport) {
        $stateUpsert = $pdo->prepare("INSERT INTO web_install_state (install_key, state) VALUES ('acore_shop_original', 'importing') ON DUPLICATE KEY UPDATE state = 'importing'");
        $stateUpsert->execute();
        $dump = $root . '/database/install/acore_shop.sql';
        if (!is_file($dump)) throw new RuntimeException('Falta database/install/acore_shop.sql. No se puede instalar la tienda nueva.');
        executeSqlFile($pdo, $dump, true);
        $done = $pdo->prepare("UPDATE web_install_state SET state = 'imported' WHERE install_key = 'acore_shop_original'");
        $done->execute();
        $importedOriginal = true;
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS web_schema_migrations (
        version VARCHAR(40) NOT NULL,
        migration_name VARCHAR(190) NOT NULL,
        applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (version)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $migrations = [
        ['001', '001_operation_ledger.sql', ['web_operation_requests']],
        ['002', '002_shop_runtime.sql', ['web_shop_categories', 'web_shop_items', 'web_shop_purchases', 'web_gift_codes', 'web_gift_redemptions', 'web_rifas', 'web_rifas_boletos']],
        ['003', '003_shop_account_points.sql', ['web_account_points']],
        ['004', '004_teleport_service.sql', ['web_teleport_destinations', 'web_teleport_orders']],
        ['005', '005_account_profiles.sql', ['web_account_profiles']],
        ['006', '006_account_avatar_frames.sql', ['web_account_profiles']],
        ['007', '007_account_display_name.sql', ['web_account_profiles']],
        ['008', '008_account_profile_language.sql', ['web_account_profiles']],
        ['009', '009_account_security_logs.sql', ['web_account_security_logs']],
    ];
    $migrationCheck = $pdo->prepare('SELECT 1 FROM web_schema_migrations WHERE version = ? LIMIT 1');
    $migrationInsert = $pdo->prepare('INSERT IGNORE INTO web_schema_migrations (version, migration_name) VALUES (?, ?)');
    foreach ($migrations as [$version, $migration, $migrationTables]) {
        $migrationCheck->execute([$version]);
        $wasApplied = (bool) $migrationCheck->fetchColumn();
        $tableMarks = implode(',', array_fill(0, count($migrationTables), '?'));
        $existingTablesQuery = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME IN ($tableMarks)");
        $existingTablesQuery->execute(array_merge([$database], $migrationTables));
        $allMigrationTablesExist = (int) $existingTablesQuery->fetchColumn() === count($migrationTables);
        if ($wasApplied && $allMigrationTablesExist) continue;
        $path = $root . '/database/migrations/' . $migration;
        if (!is_file($path)) throw new RuntimeException('Falta la migración ' . $migration . '.');
        executeSqlFile($pdo, $path);
        $migrationInsert->execute([$version, $migration]);
    }

    $requiredTables = [
        'web_account_points', 'web_gift_codes', 'web_gift_redemptions',
        'web_rifas', 'web_rifas_boletos', 'web_shop_categories',
        'web_shop_items', 'web_shop_purchases', 'web_operation_requests',
        'web_schema_migrations', 'web_install_state', 'web_teleport_destinations', 'web_teleport_orders', 'web_account_profiles', 'web_account_security_logs',
    ];
    $placeholders = implode(',', array_fill(0, count($requiredTables), '?'));
    $verify = $pdo->prepare("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME IN ($placeholders)");
    $verify->execute(array_merge([$database], $requiredTables));
    $foundTables = $verify->fetchAll(PDO::FETCH_COLUMN);
    $missing = array_values(array_diff($requiredTables, $foundTables));
    if ($missing !== []) {
        throw new RuntimeException('La instalación de acore_shop quedó incompleta. Faltan: ' . implode(', ', $missing));
    }

    return [
        'database_created' => $createdDatabase,
        'original_imported' => $importedOriginal,
        'existing_database' => !$createdDatabase,
        'tables_verified' => count($foundTables),
    ];
}

function iniBytes(string $value): int
{
    $value = trim($value);
    if ($value === '') return 0;
    $unit = strtolower(substr($value, -1));
    $number = (float) $value;
    return (int) match ($unit) { 'g' => $number * 1024 * 1024 * 1024, 'm' => $number * 1024 * 1024, 'k' => $number * 1024, default => $number };
}

function testSoapConnection(array $cfg): string
{
    if (!class_exists(SoapClient::class)) throw new RuntimeException('La extensión SOAP de PHP no está habilitada.');
    foreach (['SOAP_HOST','SOAP_USERNAME','SOAP_PASSWORD'] as $key) {
        if (empty($cfg[$key])) throw new RuntimeException('Falta el dato ' . $key . ' en .env.');
    }
    $host = (string) $cfg['SOAP_HOST'];
    $port = (int) ($cfg['SOAP_PORT'] ?? 7878);
    if ($port < 1 || $port > 65535) throw new RuntimeException('Puerto SOAP no válido.');
    $defaultUri = (($cfg['GAME_CORE'] ?? 'azerothcore') === 'trinitycore') ? 'urn:TC' : 'urn:AC';
    $client = new SoapClient(null, [
        'location' => sprintf('http://%s:%d/', $host, $port),
        'uri' => (string) ($cfg['SOAP_URI'] ?? $defaultUri),
        'style' => SOAP_RPC,
        'login' => (string) $cfg['SOAP_USERNAME'],
        'password' => (string) $cfg['SOAP_PASSWORD'],
        'connection_timeout' => 5,
        'exceptions' => true,
        'trace' => false,
        'cache_wsdl' => WSDL_CACHE_NONE,
    ]);
    $result = $client->executeCommand(new SoapParam('server info', 'command'));
    $result = trim((string) $result);
    if ($result === '') throw new RuntimeException('SOAP respondió sin texto de estado.');
    return substr($result, 0, 1200);
}

function phpChecks(): array
{
    $checks = [
        'PHP 8.1 o superior' => version_compare(PHP_VERSION, '8.1.0', '>='),
        'PDO' => extension_loaded('pdo'),
        'PDO MySQL' => extension_loaded('pdo_mysql'),
        'GMP (autenticación SRP6 WoW 3.3.5a)' => extension_loaded('gmp'),
        'SOAP (integración con el emulador)' => extension_loaded('soap'),
        'GD (imágenes)' => extension_loaded('gd'),
        'Mbstring' => extension_loaded('mbstring'),
        'Fileinfo' => extension_loaded('fileinfo'),
        'JSON' => extension_loaded('json'),
        'Sesiones' => extension_loaded('session'),
    ];
    return $checks;
}

function testDatabaseConnections(array $cfg, bool $includeShop = true): array
{
    $results = [];
    $names = [
        'Autenticación' => $cfg['DB_AUTH_DATABASE'],
        'Personajes' => $cfg['DB_CHARACTERS_DATABASE'],
        'Mundo' => $cfg['DB_WORLD_DATABASE'],
    ];
    if ($includeShop) $names['Tienda'] = $cfg['DB_SHOP_DATABASE'];

    foreach ($names as $label => $database) {
        if (!validIdentifier($database)) {
            $results[$label] = false;
            continue;
        }
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $cfg['DB_HOST'], (int) $cfg['DB_PORT'], $database);
        try {
            $pdo = new PDO($dsn, $cfg['DB_USERNAME'], $cfg['DB_PASSWORD'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 5,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            $pdo->query('SELECT 1')->fetchColumn();
            $results[$label] = true;
        } catch (Throwable $e) {
            error_log('[Yaniel installer][' . $label . '] ' . $e->getMessage());
            $results[$label] = false;
        }
    }
    return $results;
}

$root = __DIR__;
require_once $root . '/app/Services/ContentSeedService.php';
\Yaniel\Services\ContentSeedService::ensure($root);
$lockFile = $root . '/storage/.installed';
$envFile = $root . '/.env';
$alreadyInstalled = is_file($lockFile) || is_file($envFile);
$requirements = phpChecks();
$errors = [];
$dbResults = [];
$installed = false;
$schemaMigrated = false;
$shopInstallResult = null;
$updateMessage = '';
$updateOk = false;
$soapTestMessage = '';
$soapTestOk = false;
$dbTestResults = [];

if (empty($_SESSION['yaniel_install_csrf'])) {
    $_SESSION['yaniel_install_csrf'] = bin2hex(random_bytes(32));
}

$defaults = [
    'APP_ENV' => 'production',
    'APP_DEBUG' => 'false',
    'APP_TIMEZONE' => 'America/Havana',
    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => '3306',
    'DB_USERNAME' => '',
    'DB_PASSWORD' => '',
    'DB_AUTH_DATABASE' => 'acore_auth',
    'DB_CHARACTERS_DATABASE' => 'acore_characters',
    'DB_WORLD_DATABASE' => 'acore_world',
    'DB_SHOP_DATABASE' => 'acore_shop',
    'GAME_CORE' => 'azerothcore',
    'GAME_HOST' => '127.0.0.1',
    'GAME_PORT' => '8085',
    'GAME_TIMEOUT' => '1',
    'GAME_EXPANSION' => '2',
    'SOAP_HOST' => '127.0.0.1',
    'SOAP_PORT' => '7878',
    'SOAP_URI' => 'urn:AC',
    'SOAP_USERNAME' => '',
    'SOAP_PASSWORD' => '',
    'SERVER_NAME' => 'Yaniel CMS',
];
$values = $defaults;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $alreadyInstalled && (isset($_POST['test_soap']) || isset($_POST['test_connections']))) {
    $token = (string) ($_POST['csrf'] ?? '');
    if (!hash_equals((string) $_SESSION['yaniel_install_csrf'], $token)) {
        $updateMessage = 'La sesión expiró. Recarga esta página y vuelve a intentarlo.';
    } else {
        try {
            $existingConfig = readEnvFile($envFile);
            if (isset($_POST['test_connections'])) {
                $dbTestResults = testDatabaseConnections($existingConfig);
                $allOk = !in_array(false, $dbTestResults, true);
                $updateMessage = $allOk ? 'Las cuatro conexiones MySQL respondieron correctamente.' : 'Una o más bases de datos no respondieron. Revisa host, permisos y nombres en .env.';
                $updateOk = $allOk;
            } else {
                $soapOutput = testSoapConnection($existingConfig);
                $soapTestOk = true;
                $coreLabel = (($existingConfig['GAME_CORE'] ?? 'azerothcore') === 'trinitycore') ? 'TrinityCore LK' : 'AzerothCore';
                $soapTestMessage = 'Conexión SOAP correcta. Respuesta de ' . $coreLabel . ': ' . $soapOutput;
            }
        } catch (Throwable $e) {
            error_log('[Yaniel installer][diagnostic] ' . $e->getMessage());
            if (isset($_POST['test_soap'])) $soapTestMessage = 'No se pudo probar SOAP: ' . $e->getMessage();
            else $updateMessage = 'No se pudieron probar las conexiones MySQL. Revisa las extensiones y el registro del servidor.';
        }
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $alreadyInstalled && isset($_POST['upgrade_schema'])) {
    $token = (string)($_POST['csrf'] ?? '');
    if (!hash_equals((string)$_SESSION['yaniel_install_csrf'], $token)) {
        $updateMessage = 'La sesión expiró. Recarga esta página y vuelve a intentarlo.';
    } else {
        try {
            $existingConfig = readEnvFile($envFile);
            $shopResult = runShopMigrations($existingConfig, $root);
            $updateOk = true;
            if (!empty($shopResult['original_imported'])) {
                $updateMessage = 'acore_shop se instaló con el SQL original y se verificaron ' . (int)$shopResult['tables_verified'] . ' tablas.';
            } else {
                $updateMessage = 'acore_shop ya existía. No se volvió a importar el SQL original; se verificaron ' . (int)$shopResult['tables_verified'] . ' tablas y se aplicaron solo las migraciones pendientes.';
            }
        } catch (Throwable $e) {
            error_log('[Yaniel installer][schema update] ' . $e->getMessage());
            $updateMessage = 'No se pudo actualizar la base de datos. Comprueba los permisos MySQL de CREATE/ALTER y revisa el registro del servidor.';
        }
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !$alreadyInstalled) {
    $token = (string) ($_POST['csrf'] ?? '');
    if (!hash_equals((string) $_SESSION['yaniel_install_csrf'], $token)) {
        $errors[] = 'La sesión del instalador expiró. Recarga la página y vuelve a intentarlo.';
    } else {
        foreach ($defaults as $key => $default) {
            $values[$key] = trim((string) ($_POST[$key] ?? $default));
        }

        try {
            if (!in_array($values['GAME_CORE'], ['azerothcore', 'trinitycore'], true)) {
                throw new RuntimeException('Selecciona un emulador válido.');
            }
            if ($values['SOAP_URI'] === 'urn:AC' && $values['GAME_CORE'] === 'trinitycore') {
                $values['SOAP_URI'] = 'urn:TC';
            } elseif ($values['SOAP_URI'] === 'urn:TC' && $values['GAME_CORE'] === 'azerothcore') {
                $values['SOAP_URI'] = 'urn:AC';
            }
            if (in_array(false, $requirements, true)) {
                throw new RuntimeException('El servidor no tiene todos los requisitos PHP obligatorios. Activa las extensiones indicadas y vuelve a cargar el instalador.');
            }
            foreach (['DB_HOST','DB_PORT','DB_USERNAME','DB_PASSWORD','DB_AUTH_DATABASE','DB_CHARACTERS_DATABASE','DB_WORLD_DATABASE','DB_SHOP_DATABASE','SOAP_HOST','SOAP_PORT','SOAP_URI','SOAP_USERNAME','SOAP_PASSWORD','GAME_HOST','GAME_PORT','SERVER_NAME'] as $key) {
                if ($values[$key] === '') {
                    throw new RuntimeException('Completa el campo ' . $key . '.');
                }
            }
            foreach (['DB_AUTH_DATABASE','DB_CHARACTERS_DATABASE','DB_WORLD_DATABASE','DB_SHOP_DATABASE'] as $key) {
                if (!validIdentifier($values[$key])) {
                    throw new RuntimeException('El nombre de base de datos ' . $key . ' solo puede contener letras, números y guion bajo.');
                }
            }
            foreach (['DB_PORT','GAME_PORT','SOAP_PORT','GAME_TIMEOUT','GAME_EXPANSION'] as $key) {
                if (!ctype_digit($values[$key])) {
                    throw new RuntimeException('El campo ' . $key . ' debe ser numérico.');
                }
            }
            if ((int) $values['DB_PORT'] < 1 || (int) $values['DB_PORT'] > 65535 || (int) $values['SOAP_PORT'] < 1 || (int) $values['SOAP_PORT'] > 65535 || (int) $values['GAME_PORT'] < 1 || (int) $values['GAME_PORT'] > 65535) {
                throw new RuntimeException('Los puertos deben estar entre 1 y 65535.');
            }
            if (!in_array($values['APP_TIMEZONE'], timezone_identifiers_list(), true)) {
                throw new RuntimeException('Selecciona una zona horaria válida.');
            }
            if (empty($_POST['skip_db_test'])) {
                $dbResults = testDatabaseConnections($values, false);
                if (in_array(false, $dbResults, true)) {
                    throw new RuntimeException('No se pudo conectar con una de las bases del emulador (auth, characters o world). Revisa los nombres, permisos y credenciales.');
                }
                // acore_shop es propia del CMS: se crea si falta y se instala sin tocar las otras tres.
                $shopInstallResult = runShopMigrations($values, $root);
                $schemaMigrated = true;
            }
            foreach ([$root . '/storage', $root . '/storage/logs', $root . '/storage/cache', $root . '/storage/content', $root . '/uploads/tienda'] as $writableDirectory) {
                if (!is_dir($writableDirectory) || !is_writable($writableDirectory)) {
                    throw new RuntimeException('La carpeta ' . basename($writableDirectory) . ' debe existir y tener permisos de escritura para PHP.');
                }
            }
            if (!is_dir($root . '/uploads/tienda') || !is_writable($root . '/uploads/tienda')) {
                throw new RuntimeException('La carpeta uploads/tienda debe existir y tener permisos de escritura para PHP.');
            }
            if (is_file($envFile)) {
                throw new RuntimeException('Ya existe .env. No se sobrescribió para proteger la configuración anterior.');
            }

            $env = "# Generado por el instalador de Yaniel CMS MVC\n";
            foreach ($values as $key => $value) {
                $env .= $key . '=' . envValue($value) . "\n";
            }
            $env .= "SESSION_COOKIE_PATH=/\nSESSION_COOKIE_DOMAIN=\n";
            $temporary = $envFile . '.tmp.' . bin2hex(random_bytes(4));
            if (file_put_contents($temporary, $env, LOCK_EX) === false || !rename($temporary, $envFile)) {
                @unlink($temporary);
                throw new RuntimeException('No se pudo guardar .env. Comprueba los permisos de la carpeta raíz.');
            }
            @chmod($envFile, 0640);
            if (!is_file($lockFile)) {
                file_put_contents($lockFile, 'installed=' . date(DATE_ATOM) . "\n", LOCK_EX);
                @chmod($lockFile, 0640);
            }
            $installed = true;
            $alreadyInstalled = true;
            unset($_SESSION['yaniel_install_csrf']);
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
        }
    }
}
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Instalador · Yaniel CMS</title>
<style>
:root{color-scheme:dark}*{box-sizing:border-box}body{margin:0;padding:28px;background:radial-gradient(circle at top,#172c4c,#071225 60%);font:15px/1.5 Segoe UI,Arial,sans-serif;color:#dce7f7}.wrap{max-width:1000px;margin:auto;background:#0b1930;border:1px solid #79652b;border-radius:14px;padding:28px;box-shadow:0 20px 70px #0009}h1,h2{color:#f0c94a}h1{margin:0 0 6px}.muted{color:#9db4d8}.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.field label{display:block;margin-bottom:5px;color:#cdd9eb}.field input{width:100%;padding:11px;border:1px solid #425775;border-radius:7px;background:#061126;color:#fff}.field small{display:block;color:#8297b7;margin-top:4px}.full{grid-column:1/-1}.box{padding:14px;border:1px solid #344764;border-radius:9px;margin:18px 0;background:#07152a}.ok{color:#8fe6a0}.bad{color:#ff9aa4}.warn{color:#f0c94a}.err{padding:12px;margin:12px 0;border:1px solid #b94b59;background:#4b1824;border-radius:8px}button{margin-top:20px;padding:14px 22px;border:0;border-radius:8px;background:linear-gradient(135deg,#e6c65b,#a77d14);color:#171000;font-weight:800;cursor:pointer}button:disabled{opacity:.45;cursor:not-allowed}.check{display:flex;gap:8px;align-items:flex-start;margin:10px 0}.actions{display:flex;gap:10px;align-items:center;flex-wrap:wrap}.tag{display:inline-block;padding:3px 8px;border:1px solid #425775;border-radius:6px;color:#9db4d8;font-size:12px}code{color:#ffd77b}@media(max-width:680px){body{padding:10px}.wrap{padding:18px}.grid{grid-template-columns:1fr}}
</style>
</head><body><main class="wrap">
<h1>Yaniel CMS · Instalación MVC</h1>
<p class="muted">Configura las conexiones de AzerothCore o TrinityCore LK. El instalador crea e instala únicamente <code>acore_shop</code>; las bases auth, characters y world solo se comprueban.</p>
<?php if ($installed): ?>
<div class="box"><h2>Instalación configurada</h2><p class="ok">Se guardó la configuración y el instalador quedó protegido contra una segunda instalación.</p><?php if($schemaMigrated): ?><p class="ok">✓ Se verificó acore_shop y se aplicaron las migraciones necesarias sin borrar datos anteriores.</p><?php if(!empty($shopInstallResult['original_imported'])): ?><p class="ok">Se importó el SQL original porque la base estaba nueva o vacía.</p><?php else: ?><p class="ok">Se detectó una base existente: no se volvió a importar el SQL original.</p><?php endif; ?><?php else: ?><p class="warn">La prueba de base de datos fue omitida. Ejecuta ahora la instalación segura de <code>acore_shop</code>.</p><?php endif; ?><p>Abre la página principal desde <a href="/">el sitio web</a>.</p></div>
<?php if(!$schemaMigrated): ?><div class="box"><h2>Actualizar tablas del CMS</h2><?php if($updateMessage!==''): ?><p class="<?= $updateOk?'ok':'bad' ?>"><?= h($updateMessage) ?></p><?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?= h($_SESSION['yaniel_install_csrf']) ?>"><button type="submit" name="upgrade_schema" value="1">Aplicar actualización segura</button></form></div><?php endif; ?>
<div class="box"><h2>Diagnóstico de conexiones</h2><p class="muted">Comprueba MySQL y SOAP sin modificar cuentas, personajes ni monedas.</p><?php if($updateMessage!==''): ?><p class="<?= $updateOk?'ok':'bad' ?>"><?= h($updateMessage) ?></p><?php endif; ?><?php foreach($dbTestResults as $label=>$ok): ?><div class="<?= $ok?'ok':'bad' ?>"><?= $ok?'✓':'✗' ?> <?= h($label) ?></div><?php endforeach; ?><?php if($soapTestMessage!==''): ?><p class="<?= $soapTestOk?'ok':'bad' ?>"><?= h($soapTestMessage) ?></p><?php endif; ?><div class="actions"><form method="post"><input type="hidden" name="csrf" value="<?= h($_SESSION['yaniel_install_csrf']) ?>"><button type="submit" name="test_connections" value="1">Probar bases MySQL</button></form><form method="post"><input type="hidden" name="csrf" value="<?= h($_SESSION['yaniel_install_csrf']) ?>"><button type="submit" name="test_soap" value="1">Probar SOAP</button></form></div><p class="muted">El emulador debe tener SOAP habilitado, permitir la IP del hosting y usar una cuenta GM con permisos suficientes.</p></div>
<?php elseif ($alreadyInstalled): ?>
<div class="box"><h2>Yaniel CMS ya está instalado</h2><p class="warn">La configuración .env existente se conserva. Esta herramienta no permite sobrescribir contraseñas ni datos del servidor.</p><p>El instalador detecta si <code>acore_shop</code> ya tiene tablas. Si está instalada, no vuelve a importar el SQL original: solo aplica migraciones aditivas pendientes. No elimina ni reinicia compras, códigos, puntos o artículos.</p><?php if($updateMessage!==''): ?><p class="<?= $updateOk?'ok':'bad' ?>"><?= h($updateMessage) ?></p><?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?= h($_SESSION['yaniel_install_csrf']) ?>"><button type="submit" name="upgrade_schema" value="1">Actualizar tablas del CMS</button></form><p><a href="/">Ir a Yaniel CMS</a></p></div>
<div class="box"><h2>Diagnóstico de conexiones</h2><p class="muted">Comprueba MySQL y SOAP sin modificar datos del reino.</p><?php if($updateMessage!==''): ?><p class="<?= $updateOk?'ok':'bad' ?>"><?= h($updateMessage) ?></p><?php endif; ?><?php foreach($dbTestResults as $label=>$ok): ?><div class="<?= $ok?'ok':'bad' ?>"><?= $ok?'✓':'✗' ?> <?= h($label) ?></div><?php endforeach; ?><?php if($soapTestMessage!==''): ?><p class="<?= $soapTestOk?'ok':'bad' ?>"><?= h($soapTestMessage) ?></p><?php endif; ?><div class="actions"><form method="post"><input type="hidden" name="csrf" value="<?= h($_SESSION['yaniel_install_csrf']) ?>"><button type="submit" name="test_connections" value="1">Probar bases MySQL</button></form><form method="post"><input type="hidden" name="csrf" value="<?= h($_SESSION['yaniel_install_csrf']) ?>"><button type="submit" name="test_soap" value="1">Probar SOAP</button></form></div><p class="muted">Para compras y envíos, SOAP debe estar habilitado, permitir la IP del hosting y usar una cuenta GM con permisos suficientes.</p></div>
<?php else: ?>
<div class="box"><strong>Comprobaciones del servidor</strong>
<?php foreach ($requirements as $label=>$ok): ?><div class="<?= $ok?'ok':'bad' ?>"><?= $ok?'✓':'✗' ?> <?= h($label) ?></div><?php endforeach; ?>
<div class="<?= iniBytes((string) ini_get('upload_max_filesize')) >= 5*1024*1024 && iniBytes((string) ini_get('post_max_size')) >= 5*1024*1024 ? 'ok':'warn' ?>">ℹ Límite de fotos: upload_max_filesize <?= h((string)ini_get('upload_max_filesize')) ?> · post_max_size <?= h((string)ini_get('post_max_size')) ?>. Configura ambos a 5 MB o más para aceptar fotos grandes.</div>
</div>
<?php foreach($errors as $error): ?><div class="err"><?= h($error) ?></div><?php endforeach; ?>
<form method="post" autocomplete="off">
<input type="hidden" name="csrf" value="<?= h($_SESSION['yaniel_install_csrf']) ?>">
<h2>Emulador del servidor</h2><div class="grid"><div class="field full"><label for="GAME_CORE">Selecciona el emulador</label><select id="GAME_CORE" name="GAME_CORE" required style="width:100%;padding:11px;border:1px solid #425775;border-radius:7px;background:#061126;color:#fff"><option value="azerothcore" <?= $values['GAME_CORE']==='azerothcore'?'selected':'' ?>>AzerothCore</option><option value="trinitycore" <?= $values['GAME_CORE']==='trinitycore'?'selected':'' ?>>TrinityCore LK 3.3.5a</option></select><small>La selección activa las consultas compatibles con AzerothCore o TrinityCore LK 3.3.5a.</small></div></div>
<h2>Conexión MySQL</h2><div class="grid">
<?php
$fields = [
 ['DB_HOST','Host MySQL','127.0.0.1','text'],['DB_PORT','Puerto MySQL','3306','number'],['DB_USERNAME','Usuario MySQL','','text'],['DB_PASSWORD','Contraseña MySQL','','password'],
 ['DB_AUTH_DATABASE','Base de autenticación','acore_auth','text'],['DB_CHARACTERS_DATABASE','Base de personajes','acore_characters','text'],['DB_WORLD_DATABASE','Base del mundo','acore_world','text'],['DB_SHOP_DATABASE','Base de la tienda','acore_shop','text'],
];
foreach($fields as [$key,$label,$placeholder,$type]): ?><div class="field"><label for="<?= h($key) ?>"><?= h($label) ?></label><input id="<?= h($key) ?>" name="<?= h($key) ?>" type="<?= h($type) ?>" value="<?= h($values[$key]) ?>" placeholder="<?= h($placeholder) ?>" <?= in_array($key,['DB_HOST','DB_PORT','DB_USERNAME','DB_AUTH_DATABASE','DB_CHARACTERS_DATABASE','DB_WORLD_DATABASE','DB_SHOP_DATABASE'],true)?'required':'' ?>></div><?php endforeach; ?>
</div>
<h2>Servidor de juego</h2><div class="grid">
<?php foreach([['GAME_HOST','IP del servidor','127.0.0.1','text'],['GAME_PORT','Puerto del reino','8085','number'],['GAME_TIMEOUT','Tiempo de espera (segundos)','1','number'],['GAME_EXPANSION','Expansión (2 = WotLK)','2','number'],['SERVER_NAME','Nombre del servidor','Yaniel CMS','text']] as [$key,$label,$placeholder,$type]): ?><div class="field"><label for="<?= h($key) ?>"><?= h($label) ?></label><input id="<?= h($key) ?>" name="<?= h($key) ?>" type="<?= h($type) ?>" value="<?= h($values[$key]) ?>" placeholder="<?= h($placeholder) ?>"></div><?php endforeach; ?>
</div>
<h2>Conexión SOAP</h2><p class="muted">Introduce el usuario y la contraseña de la cuenta GM que utilizará el CMS para ejecutar comandos del servidor.</p><div class="grid">
<?php foreach([['SOAP_HOST','Host SOAP','127.0.0.1','text'],['SOAP_PORT','Puerto SOAP','7878','number'],['SOAP_URI','URI SOAP','urn:AC','text'],['SOAP_USERNAME','Usuario GM SOAP','','text'],['SOAP_PASSWORD','Contraseña GM SOAP','','password']] as [$key,$label,$placeholder,$type]): ?><div class="field"><label for="<?= h($key) ?>"><?= h($label) ?></label><input id="<?= h($key) ?>" name="<?= h($key) ?>" type="<?= h($type) ?>" value="<?= h($values[$key]) ?>" placeholder="<?= h($placeholder) ?>" <?= in_array($key,['SOAP_HOST','SOAP_PORT','SOAP_URI','SOAP_USERNAME','SOAP_PASSWORD'],true)?'required':'' ?>></div><?php endforeach; ?>
<div class="field"><label for="APP_TIMEZONE">Zona horaria</label><input id="APP_TIMEZONE" name="APP_TIMEZONE" value="<?= h($values['APP_TIMEZONE']) ?>" required></div>
</div>
<div class="box"><label class="check"><input type="checkbox" name="skip_db_test" value="1"> Guardar sin probar conexiones MySQL (solo para hosting donde las bases aún no están accesibles).</label><p class="muted">Solo se crea o actualiza <code>acore_shop</code>. Las bases auth, characters y world del emulador no se crean ni modifican. Si omites la prueba, podrás ejecutar la instalación segura después.</p></div>
<div class="actions"><button type="submit" <?= in_array(false,$requirements,true)?'disabled':'' ?>>Guardar configuración e instalar</button><span class="tag">PHP <?= h(PHP_VERSION) ?></span></div>
</form>
<script>
(() => {
 const core = document.getElementById('GAME_CORE');
 const uri = document.getElementById('SOAP_URI');
 if (!core || !uri) return;
 core.addEventListener('change', () => {
   if (uri.value === 'urn:AC' || uri.value === 'urn:TC') {
     uri.value = core.value === 'trinitycore' ? 'urn:TC' : 'urn:AC';
   }
 });
})();
</script>
<?php endif; ?>
</main></body></html>
