<?php
declare(strict_types=1);

/**
 * Instalador local de Yaniel CMS MVC.
 * Genera .env, valida extensiones PHP y comprueba las cuatro bases AzerothCore.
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

function runShopMigrations(array $cfg, string $root): void
{
    foreach (['DB_HOST','DB_USERNAME','DB_AUTH_DATABASE','DB_CHARACTERS_DATABASE','DB_WORLD_DATABASE','DB_SHOP_DATABASE'] as $key) {
        if (empty($cfg[$key])) throw new RuntimeException('La configuración .env no contiene ' . $key . '.');
    }
    if (!validIdentifier((string)$cfg['DB_SHOP_DATABASE'])) throw new RuntimeException('El nombre de la base de datos de tienda no es válido.');
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $cfg['DB_HOST'], (int)($cfg['DB_PORT'] ?? 3306), $cfg['DB_SHOP_DATABASE']);
    $pdo = new PDO($dsn, $cfg['DB_USERNAME'], $cfg['DB_PASSWORD'] ?? '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 8,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    foreach (['001_operation_ledger.sql', '002_shop_runtime.sql'] as $migration) {
        $path = $root . '/database/migrations/' . $migration;
        $sql = file_get_contents($path);
        if ($sql === false) throw new RuntimeException('No se pudo leer la actualización ' . $migration . '.');
        foreach (array_filter(array_map('trim', explode(';', $sql)), static fn(string $statement): bool => $statement !== '') as $statement) {
            $pdo->exec($statement);
        }
    }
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
    $client = new SoapClient(null, [
        'location' => sprintf('http://%s:%d/', $host, $port),
        'uri' => (string) ($cfg['SOAP_URI'] ?? 'urn:AC'),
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
        'GMP (SRP6 AzerothCore)' => extension_loaded('gmp'),
        'SOAP (integración con AzerothCore)' => extension_loaded('soap'),
        'GD (imágenes)' => extension_loaded('gd'),
        'Mbstring' => extension_loaded('mbstring'),
        'Fileinfo' => extension_loaded('fileinfo'),
        'JSON' => extension_loaded('json'),
        'Sesiones' => extension_loaded('session'),
    ];
    return $checks;
}

function testDatabaseConnections(array $cfg): array
{
    $results = [];
    $names = [
        'Autenticación' => $cfg['DB_AUTH_DATABASE'],
        'Personajes' => $cfg['DB_CHARACTERS_DATABASE'],
        'Mundo' => $cfg['DB_WORLD_DATABASE'],
        'Tienda' => $cfg['DB_SHOP_DATABASE'],
    ];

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
                $soapTestMessage = 'Conexión SOAP correcta. Respuesta de AzerothCore: ' . $soapOutput;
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
            runShopMigrations($existingConfig, $root);
            $updateOk = true;
            $updateMessage = 'Las tablas de tienda y el registro de operaciones se actualizaron sin borrar datos existentes.';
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
                $dbResults = testDatabaseConnections($values);
                if (in_array(false, $dbResults, true)) {
                    throw new RuntimeException('No se pudo conectar con una o más bases. Revisa los nombres, permisos y credenciales. Puedes guardar la configuración sin probar y corregirla después.');
                }
                runShopMigrations($values, $root);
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
<p class="muted">Configura las conexiones de AzerothCore. El instalador no importa ni elimina tablas y guarda las credenciales en <code>.env</code>, protegido por .htaccess.</p>
<?php if ($installed): ?>
<div class="box"><h2>Instalación configurada</h2><p class="ok">Se guardó la configuración y el instalador quedó protegido contra una segunda instalación.</p><?php if($schemaMigrated): ?><p class="ok">✓ Se instalaron las tablas necesarias para compras, historial, códigos y rifas sin eliminar datos anteriores.</p><?php else: ?><p class="warn">La prueba de base de datos fue omitida. Ejecuta ahora la actualización segura del esquema para habilitar compras y el historial.</p><?php endif; ?><p>Abre la página principal desde <a href="/">el sitio web</a>.</p></div>
<?php if(!$schemaMigrated): ?><div class="box"><h2>Actualizar tablas del CMS</h2><?php if($updateMessage!==''): ?><p class="<?= $updateOk?'ok':'bad' ?>"><?= h($updateMessage) ?></p><?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?= h($_SESSION['yaniel_install_csrf']) ?>"><button type="submit" name="upgrade_schema" value="1">Aplicar actualización segura</button></form></div><?php endif; ?>
<div class="box"><h2>Diagnóstico de conexiones</h2><p class="muted">Comprueba MySQL y SOAP sin modificar cuentas, personajes ni monedas.</p><?php if($updateMessage!==''): ?><p class="<?= $updateOk?'ok':'bad' ?>"><?= h($updateMessage) ?></p><?php endif; ?><?php foreach($dbTestResults as $label=>$ok): ?><div class="<?= $ok?'ok':'bad' ?>"><?= $ok?'✓':'✗' ?> <?= h($label) ?></div><?php endforeach; ?><?php if($soapTestMessage!==''): ?><p class="<?= $soapTestOk?'ok':'bad' ?>"><?= h($soapTestMessage) ?></p><?php endif; ?><div class="actions"><form method="post"><input type="hidden" name="csrf" value="<?= h($_SESSION['yaniel_install_csrf']) ?>"><button type="submit" name="test_connections" value="1">Probar bases MySQL</button></form><form method="post"><input type="hidden" name="csrf" value="<?= h($_SESSION['yaniel_install_csrf']) ?>"><button type="submit" name="test_soap" value="1">Probar SOAP</button></form></div><p class="muted">Para SOAP, AzerothCore debe tener SOAP habilitado, permitir la IP del hosting y usar una cuenta GM con permisos de administrador y RealmID -1.</p></div>
<?php elseif ($alreadyInstalled): ?>
<div class="box"><h2>Yaniel CMS ya está instalado</h2><p class="warn">La configuración .env existente se conserva. Esta herramienta no permite sobrescribir contraseñas ni datos del servidor.</p><p>Aplica la actualización segura para crear únicamente las tablas que falten y habilitar compras, códigos e historial. No elimina ni reinicia objetos, cuentas o personajes.</p><?php if($updateMessage!==''): ?><p class="<?= $updateOk?'ok':'bad' ?>"><?= h($updateMessage) ?></p><?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?= h($_SESSION['yaniel_install_csrf']) ?>"><button type="submit" name="upgrade_schema" value="1">Actualizar tablas del CMS</button></form><p><a href="/">Ir a Yaniel CMS</a></p></div>
<div class="box"><h2>Diagnóstico de conexiones</h2><p class="muted">Comprueba MySQL y SOAP sin modificar datos del reino.</p><?php if($updateMessage!==''): ?><p class="<?= $updateOk?'ok':'bad' ?>"><?= h($updateMessage) ?></p><?php endif; ?><?php foreach($dbTestResults as $label=>$ok): ?><div class="<?= $ok?'ok':'bad' ?>"><?= $ok?'✓':'✗' ?> <?= h($label) ?></div><?php endforeach; ?><?php if($soapTestMessage!==''): ?><p class="<?= $soapTestOk?'ok':'bad' ?>"><?= h($soapTestMessage) ?></p><?php endif; ?><div class="actions"><form method="post"><input type="hidden" name="csrf" value="<?= h($_SESSION['yaniel_install_csrf']) ?>"><button type="submit" name="test_connections" value="1">Probar bases MySQL</button></form><form method="post"><input type="hidden" name="csrf" value="<?= h($_SESSION['yaniel_install_csrf']) ?>"><button type="submit" name="test_soap" value="1">Probar SOAP</button></form></div><p class="muted">Para compras y envíos, SOAP debe estar habilitado, permitir la IP del hosting y usar una cuenta GM con permisos de administrador y RealmID -1.</p></div>
<?php else: ?>
<div class="box"><strong>Comprobaciones del servidor</strong>
<?php foreach ($requirements as $label=>$ok): ?><div class="<?= $ok?'ok':'bad' ?>"><?= $ok?'✓':'✗' ?> <?= h($label) ?></div><?php endforeach; ?>
<div class="<?= iniBytes((string) ini_get('upload_max_filesize')) >= 5*1024*1024 && iniBytes((string) ini_get('post_max_size')) >= 5*1024*1024 ? 'ok':'warn' ?>">ℹ Límite de fotos: upload_max_filesize <?= h((string)ini_get('upload_max_filesize')) ?> · post_max_size <?= h((string)ini_get('post_max_size')) ?>. Configura ambos a 5 MB o más para aceptar fotos grandes.</div>
</div>
<?php foreach($errors as $error): ?><div class="err"><?= h($error) ?></div><?php endforeach; ?>
<form method="post" autocomplete="off">
<input type="hidden" name="csrf" value="<?= h($_SESSION['yaniel_install_csrf']) ?>">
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
<h2>SOAP AzerothCore</h2><div class="grid">
<?php foreach([['SOAP_HOST','Host SOAP','127.0.0.1','text'],['SOAP_PORT','Puerto SOAP','7878','number'],['SOAP_URI','URI SOAP','urn:AC','text'],['SOAP_USERNAME','Usuario GM SOAP','','text'],['SOAP_PASSWORD','Contraseña GM SOAP','','password']] as [$key,$label,$placeholder,$type]): ?><div class="field"><label for="<?= h($key) ?>"><?= h($label) ?></label><input id="<?= h($key) ?>" name="<?= h($key) ?>" type="<?= h($type) ?>" value="<?= h($values[$key]) ?>" placeholder="<?= h($placeholder) ?>" <?= in_array($key,['SOAP_HOST','SOAP_PORT','SOAP_URI','SOAP_USERNAME','SOAP_PASSWORD'],true)?'required':'' ?>></div><?php endforeach; ?>
<div class="field"><label for="APP_TIMEZONE">Zona horaria</label><input id="APP_TIMEZONE" name="APP_TIMEZONE" value="<?= h($values['APP_TIMEZONE']) ?>" required></div>
</div>
<div class="box"><label class="check"><input type="checkbox" name="skip_db_test" value="1"> Guardar sin probar conexiones MySQL (solo para hosting donde las bases aún no están accesibles).</label><p class="muted">La instalación no crea bases de AzerothCore, no importa el SQL histórico y no reinicia información de personajes o cuentas.</p></div>
<div class="actions"><button type="submit" <?= in_array(false,$requirements,true)?'disabled':'' ?>>Guardar configuración e instalar</button><span class="tag">PHP <?= h(PHP_VERSION) ?></span></div>
</form>
<?php endif; ?>
</main></body></html>
