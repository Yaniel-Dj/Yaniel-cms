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
        ['010', '010_forum.sql', ['web_forum_categories', 'web_forums', 'web_forum_topics', 'web_forum_replies']],
        ['011', '011_forum_social.sql', ['web_forum_attachments', 'web_forum_reactions', 'web_forum_notifications']],
        ['012', '012_social_friends_ranks.sql', ['web_account_social_profiles', 'web_account_friendships']],
        ['013', '013_operation_pending_state.sql', ['web_operation_requests']],
        ['014', '014_gift_redemption_delivery_state.sql', ['web_gift_redemptions']],
        ['015', '015_raffle_prize_delivery_state.sql', ['web_rifas']],
        ['016', '016_private_messages.sql', ['web_account_messages']],
        ['017', '017_account_activation_and_recovery.sql', ['web_account_activation', 'web_password_reset_tokens']],
        ['018', '018_email_activation_and_linking.sql', ['web_account_activation_tokens', 'web_account_email_tokens']],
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
        'web_schema_migrations', 'web_install_state', 'web_teleport_destinations', 'web_teleport_orders', 'web_account_profiles', 'web_account_security_logs', 'web_forum_categories', 'web_forums', 'web_forum_topics', 'web_forum_replies', 'web_forum_attachments', 'web_forum_reactions', 'web_forum_notifications', 'web_account_social_profiles', 'web_account_friendships', 'web_account_messages', 'web_account_activation', 'web_password_reset_tokens', 'web_account_activation_tokens', 'web_account_email_tokens',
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


function yanielMailTablesInstalled(array $cfg): bool
{
    foreach (['DB_HOST', 'DB_USERNAME', 'DB_SHOP_DATABASE'] as $key) {
        if (!isset($cfg[$key]) || trim((string) $cfg[$key]) === '') {
            return false;
        }
    }
    $apiUrl = trim((string) ($cfg['YANIEL_MAIL_API_URL'] ?? ''));
    $apiParts = $apiUrl !== '' ? parse_url($apiUrl) : false;
    $apiSecret = trim((string) ($cfg['YANIEL_MAIL_API_SECRET'] ?? ''));
    $mailDomain = strtolower(trim((string) ($cfg['YANIEL_MAIL_DOMAIN'] ?? '')));
    $apiHost = is_array($apiParts) ? strtolower(trim((string) ($apiParts['host'] ?? ''), '[]')) : '';
    $requestHostParts = parse_url('http://' . (string) ($_SERVER['HTTP_HOST'] ?? ''));
    $requestHost = is_array($requestHostParts) ? strtolower(trim((string) ($requestHostParts['host'] ?? ''), '[]')) : '';
    $apiUsesLocalPlaceholder = in_array($apiHost, ['localhost', '127.0.0.1', '::1'], true)
        && $requestHost !== ''
        && $requestHost !== $apiHost;
    if (!is_array($apiParts)
        || !in_array(strtolower((string) ($apiParts['scheme'] ?? '')), ['http', 'https'], true)
        || empty($apiParts['host'])
        || $apiUsesLocalPlaceholder
        || strlen($apiSecret) < 32
        || stripos($apiSecret, 'CAMBIAR') !== false
        || !preg_match('/^[a-z0-9.-]+$/', $mailDomain)
        || str_contains($mailDomain, '..')) {
        return false;
    }

    $database = (string) $cfg['DB_SHOP_DATABASE'];
    if (!validIdentifier($database)) {
        return false;
    }
    $host = (string) $cfg['DB_HOST'];
    $port = (int) ($cfg['DB_PORT'] ?? 3306);
    if ($port < 1 || $port > 65535) {
        return false;
    }
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $database),
        (string) $cfg['DB_USERNAME'],
        (string) ($cfg['DB_PASSWORD'] ?? ''),
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    $query = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = ? AND TABLE_NAME IN ('yaniel_mail_users', 'yaniel_mail_messages')
         AND TABLE_TYPE = 'BASE TABLE'"
    );
    $query->execute([$database]);
    return (int) $query->fetchColumn() === 2;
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
require_once $root . '/app/Support/InstallationDetector.php';
require_once $root . '/app/Services/ContentSeedService.php';
\Yaniel\Services\ContentSeedService::ensure($root);
$lockFile = $root . '/storage/.installed';
$envFile = $root . '/.env';
$alreadyInstalled = \Yaniel\Support\InstallationDetector::isInstalled($root);

// El instalador no queda disponible públicamente después de la instalación.
// Para mantenimiento, el propietario debe crear storage/.allow-installer y eliminarlo al terminar.
if ($alreadyInstalled && !is_file($root . '/storage/.allow-installer')) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Instalador bloqueado. Para mantenimiento, crea storage/.allow-installer en el servidor y bórralo al terminar.');
}
$requirements = phpChecks();
// Crea las carpetas de trabajo que pueden faltar en una instalación local nueva.
// Los permisos del sistema operativo siguen siendo respetados: si PHP no puede
// crearlas o escribir en ellas, el diagnóstico inferior las marcará como pendientes.
foreach (['storage', 'storage/logs', 'storage/cache', 'storage/content', 'uploads/tienda', 'uploads/foro'] as $relativeDirectory) {
    $directoryPath = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeDirectory);
    if (!is_dir($directoryPath)) {
        @mkdir($directoryPath, 0770, true);
    }
}
$directoryRequirements = [
    'Permisos de storage/' => $root . '/storage',
    'Permisos de storage/logs/' => $root . '/storage/logs',
    'Permisos de storage/cache/' => $root . '/storage/cache',
    'Permisos de storage/content/' => $root . '/storage/content',
    'Permisos de uploads/tienda/' => $root . '/uploads/tienda',
    'Permisos de uploads/foro/' => $root . '/uploads/foro',
];
foreach ($directoryRequirements as $label => $directory) {
    $requirements[$label] = is_dir($directory) && is_writable($directory);
}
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

// Reuse preconfigured values on an incomplete first install instead of treating .env as an install lock.
if (is_file($envFile)) {
    try {
        $preconfigured = readEnvFile($envFile);
        $defaults = array_replace($defaults, array_intersect_key($preconfigured, $defaults));
    } catch (Throwable $configError) {
        error_log('[Yaniel installer][prefill] ' . $configError->getMessage());
    }
}
if (!isset($_SESSION['yaniel_install_step'])) {
    $_SESSION['yaniel_install_step'] = 1;
}
$storedWizardValues = $_SESSION['yaniel_install_values'] ?? [];
$values = array_replace($defaults, is_array($storedWizardValues) ? $storedWizardValues : []);
$availableWizardStep = max(1, min(4, (int) $_SESSION['yaniel_install_step']));
$requestedWizardStep = isset($_GET['step']) ? (int) $_GET['step'] : $availableWizardStep;
$wizardStep = max(1, min($availableWizardStep, $requestedWizardStep));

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
        $action = (string) ($_POST['wizard_action'] ?? '');
        $postedStep = (int) ($_POST['wizard_step'] ?? $wizardStep);

        try {
            if ($postedStep < 1 || $postedStep > $availableWizardStep) {
                throw new RuntimeException('Completa los pasos anteriores antes de continuar.');
            }
            if ($action === 'next' && $postedStep === 1) {
                if (in_array(false, $requirements, true)) {
                    throw new RuntimeException('Antes de continuar, corrige los requisitos PHP y los permisos indicados.');
                }
                $_SESSION['yaniel_install_step'] = 2;
                header('Location: install.php?step=2');
                exit;
            }

            if ($action === 'next' && $postedStep === 2) {
                $databaseKeys = [
                    'DB_HOST','DB_PORT','DB_USERNAME','DB_PASSWORD',
                    'DB_AUTH_DATABASE','DB_CHARACTERS_DATABASE','DB_WORLD_DATABASE','DB_SHOP_DATABASE',
                ];
                foreach ($databaseKeys as $key) {
                    $values[$key] = trim((string) ($_POST[$key] ?? $values[$key] ?? ''));
                }

                foreach ($databaseKeys as $key) {
                    if ($values[$key] === '') {
                        throw new RuntimeException('Completa el campo ' . $key . '.');
                    }
                }
                if (!ctype_digit($values['DB_PORT']) || (int) $values['DB_PORT'] < 1 || (int) $values['DB_PORT'] > 65535) {
                    throw new RuntimeException('El puerto MySQL debe estar entre 1 y 65535.');
                }
                foreach (['DB_AUTH_DATABASE','DB_CHARACTERS_DATABASE','DB_WORLD_DATABASE','DB_SHOP_DATABASE'] as $key) {
                    if (!validIdentifier($values[$key])) {
                        throw new RuntimeException('El nombre de base de datos ' . $key . ' solo puede contener letras, números y guion bajo.');
                    }
                }

                $_SESSION['yaniel_install_values'] = $values;
                $_SESSION['yaniel_install_step'] = 3;
                header('Location: install.php?step=3');
                exit;
            }

            if ($action === 'next' && $postedStep === 3) {
                $serverKeys = [
                    'GAME_CORE','GAME_HOST','GAME_PORT','GAME_TIMEOUT','GAME_EXPANSION',
                    'SOAP_HOST','SOAP_PORT','SOAP_URI','SOAP_USERNAME','SOAP_PASSWORD',
                    'SERVER_NAME','APP_TIMEZONE',
                ];
                foreach ($serverKeys as $key) {
                    $values[$key] = trim((string) ($_POST[$key] ?? $values[$key] ?? ''));
                }

                if (!in_array($values['GAME_CORE'], ['azerothcore','trinitycore'], true)) {
                    throw new RuntimeException('Selecciona un emulador válido.');
                }
                if ($values['SOAP_URI'] === 'urn:AC' && $values['GAME_CORE'] === 'trinitycore') {
                    $values['SOAP_URI'] = 'urn:TC';
                } elseif ($values['SOAP_URI'] === 'urn:TC' && $values['GAME_CORE'] === 'azerothcore') {
                    $values['SOAP_URI'] = 'urn:AC';
                }

                foreach (['GAME_HOST','GAME_PORT','GAME_TIMEOUT','GAME_EXPANSION','SOAP_HOST','SOAP_PORT','SOAP_URI','SOAP_USERNAME','SOAP_PASSWORD','SERVER_NAME','APP_TIMEZONE'] as $key) {
                    if ($values[$key] === '') {
                        throw new RuntimeException('Completa el campo ' . $key . '.');
                    }
                }
                foreach (['GAME_PORT','GAME_TIMEOUT','GAME_EXPANSION','SOAP_PORT'] as $key) {
                    if (!ctype_digit($values[$key])) {
                        throw new RuntimeException('El campo ' . $key . ' debe ser numérico.');
                    }
                }
                foreach (['GAME_PORT','SOAP_PORT'] as $key) {
                    if ((int) $values[$key] < 1 || (int) $values[$key] > 65535) {
                        throw new RuntimeException('Los puertos de juego y SOAP deben estar entre 1 y 65535.');
                    }
                }
                if ((int) $values['GAME_TIMEOUT'] < 1 || (int) $values['GAME_TIMEOUT'] > 30) {
                    throw new RuntimeException('El tiempo de espera debe estar entre 1 y 30 segundos.');
                }
                if (!in_array($values['APP_TIMEZONE'], timezone_identifiers_list(), true)) {
                    throw new RuntimeException('Selecciona una zona horaria válida.');
                }

                $_SESSION['yaniel_install_values'] = $values;
                $_SESSION['yaniel_install_step'] = 4;
                header('Location: install.php?step=4');
                exit;
            }

            if ($action === 'install' && $postedStep === 4) {
                $values = array_replace($defaults, (array) ($_SESSION['yaniel_install_values'] ?? []));
                if ((int) ($_SESSION['yaniel_install_step'] ?? 1) < 4) {
                    throw new RuntimeException('Completa primero los pasos de configuración.');
                }
                foreach (['DB_HOST','DB_PORT','DB_USERNAME','DB_PASSWORD','DB_AUTH_DATABASE','DB_CHARACTERS_DATABASE','DB_WORLD_DATABASE','DB_SHOP_DATABASE','GAME_HOST','GAME_PORT','SOAP_HOST','SOAP_PORT','SOAP_URI','SOAP_USERNAME','SOAP_PASSWORD','SERVER_NAME','APP_TIMEZONE'] as $key) {
                    if (!isset($values[$key]) || trim((string) $values[$key]) === '') {
                        throw new RuntimeException('Falta el dato obligatorio ' . $key . '. Vuelve al paso correspondiente y complétalo.');
                    }
                }
                foreach (['DB_AUTH_DATABASE','DB_CHARACTERS_DATABASE','DB_WORLD_DATABASE','DB_SHOP_DATABASE'] as $key) {
                    if (!validIdentifier((string) $values[$key])) {
                        throw new RuntimeException('El nombre de base de datos ' . $key . ' no es válido.');
                    }
                }
                if (!ctype_digit((string) $values['DB_PORT']) || (int) $values['DB_PORT'] < 1 || (int) $values['DB_PORT'] > 65535) {
                    throw new RuntimeException('El puerto MySQL no es válido.');
                }
                if (!in_array($values['GAME_CORE'], ['azerothcore','trinitycore'], true)) {
                    throw new RuntimeException('Selecciona un emulador válido.');
                }
                if (!in_array($values['APP_TIMEZONE'], timezone_identifiers_list(), true)) {
                    throw new RuntimeException('Selecciona una zona horaria válida.');
                }
                if (in_array(false, $requirements, true)) {
                    throw new RuntimeException('El servidor no tiene todos los requisitos PHP y permisos obligatorios.');
                }
                foreach ([$root . '/storage', $root . '/storage/logs', $root . '/storage/cache', $root . '/storage/content', $root . '/uploads/tienda'] as $writableDirectory) {
                    if (!is_dir($writableDirectory) || !is_writable($writableDirectory)) {
                        throw new RuntimeException('La carpeta ' . basename($writableDirectory) . ' debe existir y tener permisos de escritura para PHP.');
                    }
                }

                // La validación de las tres bases del emulador se realiza en el último paso.
                // El instalador nunca crea, altera ni importa datos en auth, characters o world.
                $dbResults = testDatabaseConnections($values, false);
                if (in_array(false, $dbResults, true)) {
                    throw new RuntimeException('No se pudo conectar con una de las bases del emulador (auth, characters o world). Revisa host, nombres, usuario y permisos antes de instalar.');
                }

                // Solo la base propia del CMS se crea y migra. El import histórico está protegido
                // por web_install_state y no se repite sobre una instalación existente.
                $shopInstallResult = runShopMigrations($values, $root);
                $schemaMigrated = true;

                $envValues = array_replace(is_file($envFile) ? readEnvFile($envFile) : [], $values);
                $envValues['SESSION_COOKIE_PATH'] = '/';
                $envValues['SESSION_COOKIE_DOMAIN'] = '';
                $env = "# Generado por el instalador de Yaniel CMS MVC\n";
                foreach ($envValues as $key => $value) {
                    $env .= $key . '=' . envValue((string) $value) . "\n";
                }
                $temporary = $envFile . '.tmp.' . bin2hex(random_bytes(4));
                if (file_put_contents($temporary, $env, LOCK_EX) === false || !rename($temporary, $envFile)) {
                    @unlink($temporary);
                    throw new RuntimeException('No se pudo guardar .env. Comprueba los permisos de la carpeta raíz.');
                }
                @chmod($envFile, 0640);

                if (!is_file($lockFile)) {
                    if (file_put_contents($lockFile, 'installed=' . date(DATE_ATOM) . "\n", LOCK_EX) === false) {
                        throw new RuntimeException('La configuración se guardó, pero no se pudo crear el bloqueo de instalación. Protege install.php y revisa storage/.');
                    }
                    @chmod($lockFile, 0640);
                }

                $installed = true;
                $alreadyInstalled = true;
                $updateOk = true;
                $updateMessage = 'Instalación completada. Se verificaron auth, characters y world; las tablas propias del CMS quedaron instaladas y migradas.';
                $dbTestResults = array_merge($dbResults, ['Tienda' => true]);
                unset($_SESSION['yaniel_install_values'], $_SESSION['yaniel_install_step']);
                $_SESSION['yaniel_install_mail_pending'] = true;
                $_SESSION['yaniel_install_csrf'] = bin2hex(random_bytes(32));
            } else {
                if (!in_array($action, ['next','install'], true)) {
                    throw new RuntimeException('La acción del instalador no es válida. Recarga la página.');
                }
            }
        } catch (Throwable $e) {
            error_log('[Yaniel installer][wizard] ' . $e->getMessage());
            $errors[] = $e->getMessage();
            if (!$alreadyInstalled) {
                $_SESSION['yaniel_install_values'] = $values;
                $_SESSION['yaniel_install_step'] = $wizardStep;
            }
        }
    }
}


$mailInstalled = false;
if ($alreadyInstalled && is_file($envFile)) {
    try {
        $mailInstalled = yanielMailTablesInstalled(readEnvFile($envFile));
    } catch (Throwable $mailCheckError) {
        error_log('[Yaniel installer][mail status] ' . $mailCheckError->getMessage());
    }
}

?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="color-scheme" content="dark">
<title>Instalador · Yaniel CMS</title>
<style>
:root{color-scheme:dark;--bg:#070d18;--panel:#0e1929;--panel2:#122138;--line:rgba(213,174,67,.25);--gold:#e7bd54;--gold2:#a77c29;--text:#e9edf4;--muted:#98a8bd;--red:#d45b60;--green:#54c38b}
*{box-sizing:border-box}
body{margin:0;min-height:100vh;padding:34px 16px;background:radial-gradient(ellipse at 14% 0%,#1b3454 0,transparent 38%),linear-gradient(180deg,#08111e,#060a12 75%);color:var(--text);font:14px/1.6 "Segoe UI",Arial,sans-serif}
a{color:#e9c76f;text-decoration:none}
a:hover{color:#ffe6a1}
.installer-wrap{width:min(980px,100%);margin:0 auto}
.installer-brand{display:flex;align-items:center;justify-content:center;gap:12px;margin:0 0 21px;text-align:center}
.installer-brand-mark{width:45px;height:45px;display:grid;place-items:center;border:1px solid rgba(231,189,84,.5);border-radius:13px;background:linear-gradient(145deg,rgba(231,189,84,.18),rgba(15,27,44,.9));color:#f4d47d;font-size:23px;font-weight:1000;box-shadow:0 8px 25px #0005}
.installer-brand h1{margin:0;color:#f5f7fb;font-size:clamp(22px,4vw,29px);font-weight:950;letter-spacing:1.2px;line-height:1.2}
.installer-brand h1 span{color:var(--gold)}
.installer-brand p{margin:4px 0 0;color:var(--muted);font-size:11px}
.installer-card{overflow:hidden;border:1px solid rgba(213,174,67,.3);border-radius:19px;background:linear-gradient(145deg,rgba(15,29,47,.98),rgba(7,15,26,.99));box-shadow:0 24px 75px #0008,inset 0 1px rgba(255,255,255,.035)}
.installer-card-head{padding:clamp(18px,4vw,28px) clamp(18px,4vw,30px) 18px;border-bottom:1px solid rgba(255,255,255,.06);background:radial-gradient(ellipse at 92% 0%,rgba(231,189,84,.09),transparent 33%),rgba(7,13,22,.32)}
.eyebrow{color:#e8c76f;font-size:10px;font-weight:900;letter-spacing:1.7px;text-transform:uppercase}
.installer-card-head h2{margin:5px 0 4px;color:#f5f7fb;font-size:clamp(20px,3vw,25px);font-weight:900}
.muted{color:var(--muted)}
.installer-card-head p{max-width:720px;margin:5px 0 0;color:#aab9cd;font-size:12px}
.stepper{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin-top:22px}
.step{position:relative;display:flex;align-items:center;gap:9px;min-width:0;padding:9px 10px;border:1px solid rgba(152,168,189,.14);border-radius:10px;background:rgba(5,12,21,.44);color:#8394aa}
.step-number{width:25px;height:25px;flex:0 0 25px;display:grid;place-items:center;border:1px solid rgba(152,168,189,.25);border-radius:50%;font-size:11px;font-weight:900}
.step-copy{display:grid;min-width:0;line-height:1.25}
.step-copy strong{overflow:hidden;font-size:10px;text-overflow:ellipsis;white-space:nowrap}
.step-copy small{margin-top:3px;color:#71839a;font-size:9px}
.step.active{border-color:rgba(231,189,84,.62);background:linear-gradient(135deg,rgba(231,189,84,.13),rgba(143,101,32,.08));color:#f2d889}
.step.active .step-number,.step.done .step-number{border-color:rgba(231,189,84,.6);background:rgba(231,189,84,.16);color:#f5d780}
.step.done{color:#c6d2e1}
.installer-body{padding:clamp(18px,4vw,30px)}
.requirement-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}
.requirement{display:flex;align-items:flex-start;gap:10px;padding:11px 12px;border:1px solid rgba(255,255,255,.07);border-radius:10px;background:rgba(0,0,0,.14)}
.requirement-icon{width:21px;height:21px;flex:0 0 21px;display:grid;place-items:center;border-radius:50%;font-size:11px;font-weight:900}
.requirement.ok .requirement-icon{background:rgba(84,195,139,.13);color:#75d9a7}
.requirement.bad .requirement-icon{background:rgba(212,91,96,.14);color:#ff9da3}
.requirement strong{display:block;color:#dce5f1;font-size:11px}
.requirement small{display:block;margin-top:2px;color:#8294ac;font-size:10px;overflow-wrap:anywhere}
.section-title{display:flex;align-items:center;gap:10px;margin:0 0 7px;color:#f0d27c;font-size:15px;font-weight:900}
.section-title::before{content:"";width:4px;height:19px;border-radius:4px;background:linear-gradient(#f5da8c,#9e7429)}
.section-note{margin:0 0 17px;color:#9baec5;font-size:11px}
.form-section{margin-top:23px}
.form-section:first-child{margin-top:0}
.form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:13px}
.form-grid.three{grid-template-columns:repeat(3,minmax(0,1fr))}
.field{display:grid;gap:6px;min-width:0}
.field.full{grid-column:1/-1}
.field label{color:#cbd6e4;font-size:11px;font-weight:800}
.field input,.field select{width:100%;min-width:0;min-height:42px;padding:10px 12px;border:1px solid rgba(160,180,210,.22);border-radius:9px;outline:none;background:linear-gradient(180deg,#0b1727,#081321);color:#e8edf5;font:inherit;font-size:12px;transition:border-color .16s,box-shadow .16s}
.field input:focus,.field select:focus{border-color:rgba(231,189,84,.75);box-shadow:0 0 0 3px rgba(231,189,84,.1)}
.field input::placeholder{color:#73859d}
.field small{color:#8092aa;font-size:10px;line-height:1.45}
.info-box{margin:16px 0 0;padding:13px 14px;border:1px solid rgba(231,189,84,.18);border-radius:11px;background:rgba(231,189,84,.045);color:#b6c4d7;font-size:11px}
.info-box strong{color:#f0d27c}
.notice{margin:0 0 14px;padding:12px 14px;border:1px solid rgba(212,91,96,.4);border-radius:10px;background:rgba(130,32,42,.2);color:#ffd1d4;font-size:12px}
.notice p{margin:4px 0}
.notice.success{border-color:rgba(84,195,139,.4);background:rgba(38,120,82,.14);color:#b5f1d0}
.notice.warning{border-color:rgba(231,189,84,.34);background:rgba(231,189,84,.07);color:#f0d58e}
.actions{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:24px;padding-top:18px;border-top:1px solid rgba(255,255,255,.065)}
.actions-right{display:flex;align-items:center;gap:9px;margin-left:auto}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:42px;padding:10px 17px;border:1px solid rgba(231,189,84,.44);border-radius:9px;background:linear-gradient(135deg,#f0d17b,#b48732);color:#151006;font:inherit;font-size:11px;font-weight:950;cursor:pointer;transition:transform .16s,filter .16s,box-shadow .16s}
.btn:hover{transform:translateY(-1px);filter:brightness(1.08);box-shadow:0 7px 18px #0004;color:#151006}
.btn:disabled{opacity:.45;cursor:not-allowed;transform:none}
.btn-secondary{border-color:rgba(160,180,210,.22);background:rgba(19,34,52,.8);color:#c4d0df}
.btn-secondary:hover{border-color:rgba(231,189,84,.42);background:rgba(231,189,84,.08);color:#ffe39a}
.tag{display:inline-flex;align-items:center;padding:5px 9px;border:1px solid rgba(160,180,210,.18);border-radius:7px;color:#9db0c8;font-size:10px}
.summary-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.summary-item{min-width:0;padding:12px;border:1px solid rgba(255,255,255,.075);border-radius:10px;background:rgba(0,0,0,.15)}
.summary-item small{display:block;color:#8396af;font-size:9px;font-weight:800;letter-spacing:.6px;text-transform:uppercase}
.summary-item strong{display:block;margin-top:4px;color:#e8edf5;font-size:12px;overflow-wrap:anywhere}
.summary-item.wide{grid-column:1/-1}
.summary-item .sub{display:block;color:#9eafc4;font-size:10px;font-weight:400}
.install-actions{display:grid;gap:13px}
.status-line{display:flex;align-items:flex-start;gap:10px;padding:12px 13px;border:1px solid rgba(84,195,139,.28);border-radius:10px;background:rgba(38,120,82,.12);color:#b5f1d0;font-size:12px}
.status-line .mark{font-size:16px;font-weight:900}
.status-line strong{display:block;color:#d4ffe5}
.status-line p{margin:3px 0 0;color:#9ed8b8}
.diagnostic-result{display:flex;align-items:center;gap:8px;padding:7px 0;border-bottom:1px solid rgba(255,255,255,.055);color:#bdcadd;font-size:11px}
.diagnostic-result:last-child{border-bottom:0}
.diagnostic-result.ok{color:#9de5bb}
.diagnostic-result.bad{color:#ffadb2}
.card{margin-top:15px;padding:17px;border:1px solid rgba(213,174,67,.19);border-radius:13px;background:rgba(5,12,21,.35)}
.card h3{margin:0 0 7px;color:#f0d27c;font-size:15px}
.card p{margin:6px 0;color:#aab9cd;font-size:11px}
.card form{margin-top:12px}
.footer-note{padding:17px 10px 0;text-align:center;color:#61738c;font-size:10px}
code{color:#f0d27c}
@media(max-width:680px){
 body{padding:17px 10px}
 .installer-brand{margin-bottom:15px}
 .stepper{grid-template-columns:repeat(4,minmax(0,1fr));gap:5px}
 .step{justify-content:center;padding:8px 4px}
 .step-number{width:23px;height:23px;flex-basis:23px}
 .step-copy{display:none}
 .requirement-list,.form-grid,.form-grid.three,.summary-grid{grid-template-columns:1fr}
 .summary-item.wide,.field.full{grid-column:auto}
 .actions{align-items:stretch}
 .actions-right{width:100%;flex-direction:column-reverse;align-items:stretch}
 .actions-right .btn{width:100%}
 .actions>.btn{flex:1}
}
</style>
</head>
<body>
<div class="installer-wrap">
  <header class="installer-brand">
    <div class="installer-brand-mark">Y</div>
    <div><h1>YANIEL <span>CMS</span></h1><p>Asistente de instalación · AzerothCore / TrinityCore LK</p></div>
  </header>

  <main class="installer-card">
    <?php if ($alreadyInstalled): ?>
      <div class="installer-card-head">
        <div class="eyebrow">YANIEL CMS · MANTENIMIENTO</div>
        <h2><?= $installed ? 'Instalación completada' : 'Yaniel CMS ya está instalado' ?></h2>
        <p><?= $installed ? 'La configuración se guardó y la conexión con las bases de datos quedó comprobada.' : 'Tu archivo .env se conserva. Desde aquí puedes revisar las conexiones y aplicar nuevas migraciones cuando actualices Yaniel CMS.' ?></p>
      </div>
      <div class="installer-body">
        <?php if($installed): ?>
          <div class="status-line"><span class="mark">✓</span><div><strong>Instalación inicial finalizada</strong><p>Se comprobaron las bases auth, characters y world. La base propia del CMS fue creada si era necesario y sus migraciones pendientes se aplicaron.</p></div></div>
        <?php else: ?>
          <div class="info-box"><strong>Protección de datos:</strong> esta herramienta no modifica las bases auth, characters ni world. Las migraciones se ejecutan únicamente en la base propia del CMS. El volcado histórico no se vuelve a importar sobre una base existente.</div>
        <?php endif; ?>

        <?php if (!$mailInstalled): ?>
        <section class="card">
          <div class="eyebrow">SEGUNDO PASO · CORREO</div>
          <h3>Instalar Yaniel Mail</h3>
          <p>YanielCMS ya está instalado. Ahora instala el servicio de correo por separado. Yaniel Mail reutilizará este mismo archivo .env y la conexión a acore_shop; tendrá sus propias tablas y su propia sesión. No se modificarán las bases auth, characters ni world.</p>
          <form method="post" action="install-mail.php" class="actions">
            <input type="hidden" name="csrf" value="<?= h($_SESSION['yaniel_install_csrf']) ?>">
            <span class="muted">Este paso no vuelve a instalar YanielCMS.</span>
            <button class="btn" type="submit">✉ Instalar Yaniel Mail</button>
          </form>
        </section>
        <?php else: ?>
        <section class="card">
          <div class="eyebrow">YANIEL MAIL</div>
          <h3>Correo instalado</h3>
          <p>Yaniel Mail ya comparte la conexión acore_shop con YanielCMS y mantiene separadas sus tablas y su sesión. Ejecuta esta actualización después de instalar una versión que añada funciones nuevas al correo; no borra mensajes ni buzones.</p>
          <div class="actions"><a class="btn btn-secondary" href="/correo/">Abrir Yaniel Mail</a></div>
          <form method="post" action="install-mail.php" class="actions">
            <input type="hidden" name="csrf" value="<?= h($_SESSION['yaniel_install_csrf']) ?>">
            <span class="muted">Verifica y aplica las mejoras pendientes de Yaniel Mail.</span>
            <button class="btn" type="submit">↻ Actualizar tablas de Yaniel Mail</button>
          </form>
        </section>
        <?php endif; ?>

        <section class="card">
          <div class="eyebrow">ACTUALIZACIONES</div>
          <h3>Actualizar tablas del CMS</h3>
          <p>Usa esta opción después de subir una versión nueva de Yaniel CMS que incluya migraciones. El instalador detecta las versiones pendientes, las aplica de forma segura y comprueba las tablas requeridas.</p>
          <?php if($updateMessage!==''): ?><div class="notice <?= $updateOk?'success':'' ?>"><?= h($updateMessage) ?></div><?php endif; ?>
          <form method="post" class="actions">
            <input type="hidden" name="csrf" value="<?= h($_SESSION['yaniel_install_csrf']) ?>">
            <input type="hidden" name="upgrade_schema" value="1">
            <span class="muted">No sobrescribe compras ni datos existentes.</span>
            <button class="btn" type="submit">↻ Verificar y aplicar migraciones</button>
          </form>
        </section>

        <section class="card">
          <div class="eyebrow">DIAGNÓSTICO</div>
          <h3>Conexiones MySQL y SOAP</h3>
          <p>Comprueba que el CMS todavía puede acceder a las bases configuradas y al servicio SOAP del emulador.</p>
          <?php foreach($dbTestResults as $label=>$ok): ?><div class="diagnostic-result <?= $ok?'ok':'bad' ?>"><?= $ok?'✓':'✕' ?> <?= h($label) ?> <?= $ok?'· Conectada':'· Sin conexión' ?></div><?php endforeach; ?>
          <?php if($soapTestMessage!==''): ?><div class="notice <?= $soapTestOk?'success':'' ?>"><?= h($soapTestMessage) ?></div><?php endif; ?>
          <div class="actions">
            <form method="post">
              <input type="hidden" name="csrf" value="<?= h($_SESSION['yaniel_install_csrf']) ?>">
              <button class="btn btn-secondary" type="submit" name="test_connections" value="1">Probar bases MySQL</button>
            </form>
            <form method="post">
              <input type="hidden" name="csrf" value="<?= h($_SESSION['yaniel_install_csrf']) ?>">
              <button class="btn btn-secondary" type="submit" name="test_soap" value="1">Probar SOAP</button>
            </form>
          </div>
          <p>SOAP debe estar habilitado en el worldserver, permitir la IP del hosting y utilizar una cuenta GM de servicio con permisos suficientes.</p>
        </section>
        <div class="actions">
          <?php if ($mailInstalled): ?>
            <a class="btn" href="/">Iniciar Yaniel CMS</a>
            <a class="btn btn-secondary" href="/correo/">Abrir Yaniel Mail</a>
          <?php else: ?>
            <span class="muted">Instala Yaniel Mail para terminar el asistente.</span>
          <?php endif; ?>
          <span class="tag">PHP <?= h(PHP_VERSION) ?></span>
        </div>
      </div>

    <?php else: ?>
      <div class="installer-card-head">
        <div class="eyebrow">ASISTENTE DE CONFIGURACIÓN</div>
        <h2><?= ['','Requisitos del servidor','Conexión MySQL','Servidor y SOAP','Confirmar instalación'][$wizardStep] ?></h2>
        <p>Completa los pasos para conectar Yaniel CMS con tu reino. La configuración se guarda al finalizar, no mientras avanzas entre pantallas.</p>
        <div class="stepper" aria-label="Progreso de instalación">
          <?php foreach([1=>'Requisitos',2=>'MySQL',3=>'Servidor',4=>'Finalizar'] as $number=>$label): ?>
            <div class="step <?= $wizardStep===$number?'active':($wizardStep>$number?'done':'') ?>">
              <span class="step-number"><?= $wizardStep>$number?'✓':$number ?></span>
              <span class="step-copy"><strong><?= h($label) ?></strong><small>Paso <?= $number ?> de 4</small></span>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="installer-body">
        <?php foreach($errors as $error): ?><div class="notice"><strong>No se pudo continuar</strong><p><?= h($error) ?></p></div><?php endforeach; ?>

        <?php if($wizardStep===1): ?>
          <section class="form-section">
            <h3 class="section-title">Comprobación del hosting</h3>
            <p class="section-note">Verifica que PHP y las carpetas del CMS tengan los requisitos necesarios antes de configurar la conexión.</p>
            <div class="requirement-list">
              <?php foreach($requirements as $label=>$ok): ?>
                <div class="requirement <?= $ok?'ok':'bad' ?>">
                  <span class="requirement-icon"><?= $ok?'✓':'✕' ?></span>
                  <div><strong><?= h($label) ?></strong><small><?= $ok?'Disponible':'Necesita atención' ?></small></div>
                </div>
              <?php endforeach; ?>
            </div>
            <div class="info-box">Límite actual de subida: <strong><?= h((string)ini_get('upload_max_filesize')) ?></strong> · POST: <strong><?= h((string)ini_get('post_max_size')) ?></strong>. Para fotos de perfil se recomiendan al menos 5 MB en ambos valores.</div>
          </section>
          <form method="post" class="actions">
            <input type="hidden" name="csrf" value="<?= h($_SESSION['yaniel_install_csrf']) ?>">
            <input type="hidden" name="wizard_step" value="1">
            <input type="hidden" name="wizard_action" value="next">
            <span class="tag">PHP <?= h(PHP_VERSION) ?></span>
            <button class="btn" type="submit" <?= in_array(false,$requirements,true)?'disabled':'' ?>>Continuar a MySQL →</button>
          </form>

        <?php elseif($wizardStep===2): ?>
          <form method="post" autocomplete="off">
            <input type="hidden" name="csrf" value="<?= h($_SESSION['yaniel_install_csrf']) ?>">
            <input type="hidden" name="wizard_step" value="2">
            <input type="hidden" name="wizard_action" value="next">
            <section class="form-section">
              <h3 class="section-title">Servidor MySQL</h3>
              <p class="section-note">Introduce el acceso MySQL que utilizará Yaniel CMS para consultar el reino y mantener su propia base de datos.</p>
              <div class="form-grid">
                <div class="field"><label for="DB_HOST">Host MySQL</label><input id="DB_HOST" name="DB_HOST" type="text" value="<?= h($values['DB_HOST']) ?>" placeholder="127.0.0.1" required></div>
                <div class="field"><label for="DB_PORT">Puerto MySQL</label><input id="DB_PORT" name="DB_PORT" type="number" min="1" max="65535" value="<?= h($values['DB_PORT']) ?>" required></div>
                <div class="field"><label for="DB_USERNAME">Usuario MySQL</label><input id="DB_USERNAME" name="DB_USERNAME" type="text" value="<?= h($values['DB_USERNAME']) ?>" autocomplete="username" required></div>
                <div class="field"><label for="DB_PASSWORD">Contraseña MySQL</label><input id="DB_PASSWORD" name="DB_PASSWORD" type="password" value="<?= h($values['DB_PASSWORD']) ?>" autocomplete="new-password" required></div>
              </div>
            </section>
            <section class="form-section">
              <h3 class="section-title">Bases de datos</h3>
              <p class="section-note">Escribe los nombres exactos de las bases de datos que tienes creadas en MySQL.</p>
              <div class="form-grid">
                <div class="field"><label for="DB_AUTH_DATABASE">Autenticación (auth)</label><input id="DB_AUTH_DATABASE" name="DB_AUTH_DATABASE" value="<?= h($values['DB_AUTH_DATABASE']) ?>" placeholder="acore_auth" required></div>
                <div class="field"><label for="DB_CHARACTERS_DATABASE">Personajes (characters)</label><input id="DB_CHARACTERS_DATABASE" name="DB_CHARACTERS_DATABASE" value="<?= h($values['DB_CHARACTERS_DATABASE']) ?>" placeholder="acore_characters" required></div>
                <div class="field"><label for="DB_WORLD_DATABASE">Mundo (world)</label><input id="DB_WORLD_DATABASE" name="DB_WORLD_DATABASE" value="<?= h($values['DB_WORLD_DATABASE']) ?>" placeholder="acore_world" required></div>
                <div class="field"><label for="DB_SHOP_DATABASE">Base propia de Yaniel CMS</label><input id="DB_SHOP_DATABASE" name="DB_SHOP_DATABASE" value="<?= h($values['DB_SHOP_DATABASE']) ?>" placeholder="acore_shop" required></div>
              </div>
              <div class="info-box"><strong>Importante:</strong> auth, characters y world solo se consultan; el instalador no crea ni altera esas bases. La base propia del CMS sí puede crearse y recibir sus tablas y migraciones.</div>
            </section>
            <div class="actions"><a class="btn btn-secondary" href="install.php?step=1">← Atrás</a><button class="btn" type="submit">Continuar al servidor →</button></div>
          </form>

        <?php elseif($wizardStep===3): ?>
          <form method="post" autocomplete="off">
            <input type="hidden" name="csrf" value="<?= h($_SESSION['yaniel_install_csrf']) ?>">
            <input type="hidden" name="wizard_step" value="3">
            <input type="hidden" name="wizard_action" value="next">
            <section class="form-section">
              <h3 class="section-title">Emulador y reino</h3>
              <p class="section-note">Selecciona el core de tu servidor y configura la dirección que verán los jugadores.</p>
              <div class="form-grid">
                <div class="field full"><label for="GAME_CORE">Emulador del servidor</label><select id="GAME_CORE" name="GAME_CORE" required><option value="azerothcore" <?= $values['GAME_CORE']==='azerothcore'?'selected':'' ?>>AzerothCore · WotLK</option><option value="trinitycore" <?= $values['GAME_CORE']==='trinitycore'?'selected':'' ?>>TrinityCore · LK 3.3.5a</option></select><small>La selección ajusta automáticamente el namespace SOAP.</small></div>
                <div class="field"><label for="GAME_HOST">IP o host del servidor</label><input id="GAME_HOST" name="GAME_HOST" value="<?= h($values['GAME_HOST']) ?>" placeholder="127.0.0.1" required></div>
                <div class="field"><label for="GAME_PORT">Puerto del reino</label><input id="GAME_PORT" name="GAME_PORT" type="number" min="1" max="65535" value="<?= h($values['GAME_PORT']) ?>" required></div>
                <div class="field"><label for="GAME_TIMEOUT">Tiempo de espera (segundos)</label><input id="GAME_TIMEOUT" name="GAME_TIMEOUT" type="number" min="1" max="30" value="<?= h($values['GAME_TIMEOUT']) ?>" required></div>
                <div class="field"><label for="GAME_EXPANSION">Expansión (2 = WotLK)</label><input id="GAME_EXPANSION" name="GAME_EXPANSION" type="number" min="0" max="10" value="<?= h($values['GAME_EXPANSION']) ?>" required></div>
                <div class="field"><label for="SERVER_NAME">Nombre del servidor</label><input id="SERVER_NAME" name="SERVER_NAME" value="<?= h($values['SERVER_NAME']) ?>" placeholder="Yaniel CMS" required></div>
                <div class="field"><label for="APP_TIMEZONE">Zona horaria</label><input id="APP_TIMEZONE" name="APP_TIMEZONE" value="<?= h($values['APP_TIMEZONE']) ?>" placeholder="America/Havana" required><small>Ejemplo: America/Havana, Europe/Madrid.</small></div>
              </div>
            </section>
            <section class="form-section">
              <h3 class="section-title">Conexión SOAP</h3>
              <p class="section-note">Credenciales de la cuenta GM de servicio que ejecutará comandos del servidor desde la web.</p>
              <div class="form-grid">
                <div class="field"><label for="SOAP_HOST">Host SOAP</label><input id="SOAP_HOST" name="SOAP_HOST" value="<?= h($values['SOAP_HOST']) ?>" placeholder="127.0.0.1" required></div>
                <div class="field"><label for="SOAP_PORT">Puerto SOAP</label><input id="SOAP_PORT" name="SOAP_PORT" type="number" min="1" max="65535" value="<?= h($values['SOAP_PORT']) ?>" required></div>
                <div class="field"><label for="SOAP_USERNAME">Usuario GM SOAP</label><input id="SOAP_USERNAME" name="SOAP_USERNAME" value="<?= h($values['SOAP_USERNAME']) ?>" autocomplete="username" required></div>
                <div class="field"><label for="SOAP_PASSWORD">Contraseña GM SOAP</label><input id="SOAP_PASSWORD" name="SOAP_PASSWORD" type="password" value="<?= h($values['SOAP_PASSWORD']) ?>" autocomplete="new-password" required></div>
                <div class="field full"><label for="SOAP_URI">URI SOAP</label><input id="SOAP_URI" name="SOAP_URI" value="<?= h($values['SOAP_URI']) ?>" required><small>AzerothCore usa urn:AC. TrinityCore LK usa urn:TC.</small></div>
              </div>
              <div class="info-box">SOAP debe estar habilitado en el worldserver, permitir conexiones desde la IP del hosting y utilizar una cuenta GM con permisos suficientes. No uses 127.0.0.1 si el CMS y el worldserver están en máquinas distintas.</div>
            </section>
            <div class="actions"><a class="btn btn-secondary" href="install.php?step=2">← Atrás</a><button class="btn" type="submit">Revisar instalación →</button></div>
          </form>
          <script>
          (() => {
            const core=document.getElementById('GAME_CORE');
            const uri=document.getElementById('SOAP_URI');
            if(!core||!uri)return;
            core.addEventListener('change',()=>{
              if(uri.value==='urn:AC'||uri.value==='urn:TC'){
                uri.value=core.value==='trinitycore'?'urn:TC':'urn:AC';
              }
            });
          })();
          </script>

        <?php else: ?>
          <section class="form-section">
            <h3 class="section-title">Revisa los datos de conexión</h3>
            <p class="section-note">Comprueba los nombres y servidores antes de guardar la configuración e instalar las tablas de Yaniel CMS.</p>
            <div class="summary-grid">
              <div class="summary-item"><small>Servidor MySQL</small><strong><?= h($values['DB_HOST']) ?>:<?= h($values['DB_PORT']) ?></strong><span class="sub">Usuario: <?= h($values['DB_USERNAME']) ?></span></div>
              <div class="summary-item"><small>Emulador</small><strong><?= $values['GAME_CORE']==='trinitycore'?'TrinityCore LK 3.3.5a':'AzerothCore WotLK' ?></strong><span class="sub"><?= h($values['SERVER_NAME']) ?></span></div>
              <div class="summary-item"><small>Autenticación</small><strong><?= h($values['DB_AUTH_DATABASE']) ?></strong></div>
              <div class="summary-item"><small>Personajes</small><strong><?= h($values['DB_CHARACTERS_DATABASE']) ?></strong></div>
              <div class="summary-item"><small>Mundo</small><strong><?= h($values['DB_WORLD_DATABASE']) ?></strong></div>
              <div class="summary-item"><small>Base propia del CMS</small><strong><?= h($values['DB_SHOP_DATABASE']) ?></strong></div>
              <div class="summary-item"><small>Servidor del reino</small><strong><?= h($values['GAME_HOST']) ?>:<?= h($values['GAME_PORT']) ?></strong></div>
              <div class="summary-item"><small>SOAP</small><strong><?= h($values['SOAP_HOST']) ?>:<?= h($values['SOAP_PORT']) ?></strong><span class="sub">Usuario: <?= h($values['SOAP_USERNAME']) ?> · <?= h($values['SOAP_URI']) ?></span></div>
            </div>
            <div class="info-box"><strong>Qué hará el instalador:</strong> comprobará el acceso a auth, characters y world; creará la base <?= h($values['DB_SHOP_DATABASE']) ?> solo si falta; importará su estructura inicial si está vacía y aplicará las migraciones pendientes. No escribirá en las bases del emulador.</div>
          </section>
          <form method="post" class="actions">
            <input type="hidden" name="csrf" value="<?= h($_SESSION['yaniel_install_csrf']) ?>">
            <input type="hidden" name="wizard_step" value="4">
            <input type="hidden" name="wizard_action" value="install">
            <a class="btn btn-secondary" href="install.php?step=3">← Volver a configuración</a>
            <button class="btn" type="submit">✓ Comprobar conexiones e instalar</button>
          </form>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </main>
  <footer class="footer-note">© <?= date('Y') ?> Yaniel CMS · Instalación y mantenimiento de AzerothCore / TrinityCore LK</footer>
</div>
</body>
</html>