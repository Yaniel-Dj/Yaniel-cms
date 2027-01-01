<?php
declare(strict_types=1);

/**
 * Instalador de Yaniel Mail.
 * Apache/Nginx DocumentRoot debe apuntar a public/.
 * No crea usuarios personales: únicamente el remitente técnico noreply.
 */
$root = dirname(__DIR__) . '/storage/yaniel-mail';
$configPath = $root . '/config/config.php';
$lockPath = $root . '/storage/installed.lock';
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
if (!preg_match('/^[A-Za-z0-9.\-]+(?::[0-9]{1,5})?$/', $host)) $host = 'localhost';
$baseUrl = rtrim(trim((string)($_POST['base_url'] ?? ($scheme . '://' . $host . '/correo'))), '/');

// Traslada la configuración de la instalación independiente anterior sin tocar
// la base de datos ni eliminar la carpeta original.
$legacyRoot = dirname(__DIR__) . '/Yaniel-Mail';
$legacyConfigPath = $legacyRoot . '/config/config.php';
$legacyLockPath = $legacyRoot . '/storage/installed.lock';
$migrationNotice = '';
$migrationError = '';
if (!is_file($configPath) && is_file($legacyConfigPath)) {
    try {
        $legacyConfig = require $legacyConfigPath;
        if (!is_array($legacyConfig)) {
            throw new RuntimeException('La configuración anterior no es válida.');
        }
        if (!isset($legacyConfig['app']) || !is_array($legacyConfig['app'])) {
            $legacyConfig['app'] = [];
        }
        $legacyConfig['app']['base_url'] = $scheme . '://' . $host . '/correo';
        $legacyConfig['app']['name'] = 'Yaniel Mail';

        $configDir = dirname($configPath);
        $storageDir = dirname($lockPath);
        if (!is_dir($configDir) && !mkdir($configDir, 0750, true) && !is_dir($configDir)) {
            throw new RuntimeException('No se pudo crear el directorio privado de configuración.');
        }
        if (!is_dir($storageDir) && !mkdir($storageDir, 0750, true) && !is_dir($storageDir)) {
            throw new RuntimeException('No se pudo crear el directorio privado de almacenamiento.');
        }

        $configSource = "<?php\ndeclare(strict_types=1);\n\nreturn " . var_export($legacyConfig, true) . ";\n";
        $tmpConfig = $configPath . '.migration.tmp';
        if (file_put_contents($tmpConfig, $configSource, LOCK_EX) === false || !rename($tmpConfig, $configPath)) {
            @unlink($tmpConfig);
            throw new RuntimeException('No se pudo copiar la configuración anterior.');
        }
        @chmod($configPath, 0640);
        if (is_file($legacyLockPath)) {
            if (!copy($legacyLockPath, $lockPath)) {
                throw new RuntimeException('No se pudo copiar el bloqueo anterior.');
            }
        } else {
            if (file_put_contents($lockPath, "Yaniel Mail migrado: " . gmdate('c') . "\n", LOCK_EX) === false) {
                throw new RuntimeException('No se pudo crear el bloqueo de instalación.');
            }
        }

        // Actualiza solo la URL de la API en el .env del CMS y conserva el resto.
        $cmsEnvPath = dirname(__DIR__) . '/.env';
        if (is_file($cmsEnvPath)) {
            $envContents = file_get_contents($cmsEnvPath);
            if (!is_string($envContents)) throw new RuntimeException('No se pudo leer el .env de YanielCMS.');
            $apiUrlLine = 'YANIEL_MAIL_API_URL=' . $scheme . '://' . $host . '/correo/api.php';
            if (preg_match('/^[ \t]*YANIEL_MAIL_API_URL[ \t]*=.*$/m', $envContents)) {
                $envContents = preg_replace('/^[ \t]*YANIEL_MAIL_API_URL[ \t]*=.*$/m', $apiUrlLine, $envContents);
            } else {
                $envContents = rtrim($envContents) . "\n" . $apiUrlLine . "\n";
            }
            $envBackup = $storageDir . '/yanielcms-env-before-mail-migration.bak';
            if (!is_file($envBackup) && !copy($cmsEnvPath, $envBackup)) {
                throw new RuntimeException('No se pudo crear una copia de respaldo del .env.');
            }
            if (file_put_contents($cmsEnvPath, (string)$envContents, LOCK_EX) === false) {
                throw new RuntimeException('No se pudo actualizar la URL de la API en el .env de YanielCMS.');
            }
        }
        $migrationNotice = 'La configuración existente se trasladó a storage/yaniel-mail. Se conservó el secreto, la conexión MySQL, la base de datos y los mensajes. La carpeta antigua queda como respaldo.';
    } catch (Throwable $migrationException) {
        $migrationError = 'No se pudo completar la migración de configuración. Conserva la carpeta Yaniel-Mail y revisa los permisos de storage/.';
        error_log('[yaniel-mail:migration] ' . $migrationException->getMessage());
    }
}
$blocked = is_file($lockPath) || is_file($configPath);
$installed = false;
$errors = [];
$success = '';
$apiSecret = '';
$systemEmail = 'noreply@yaniel.mail';
$dbHost = trim((string)($_POST['db_host'] ?? '127.0.0.1'));
$dbPort = (int)($_POST['db_port'] ?? 3306);
$dbName = trim((string)($_POST['db_name'] ?? 'yaniel_mail'));
$dbUser = trim((string)($_POST['db_user'] ?? 'root'));
$dbPass = (string)($_POST['db_pass'] ?? 'admin');


if (!$blocked) {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_name('yaniel_mail_installer');
        session_set_cookie_params(['httponly' => true, 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'samesite' => 'Lax']);
        session_start();
    }
    if (empty($_SESSION['installer_csrf'])) {
        $_SESSION['installer_csrf'] = bin2hex(random_bytes(32));
    }

    $requirements = [
        'PHP 8.2 o superior' => PHP_VERSION_ID >= 80200,
        'Extensión PDO' => extension_loaded('PDO'),
        'Controlador PDO MySQL' => extension_loaded('pdo_mysql'),
        'Extensión mbstring' => extension_loaded('mbstring'),
    ];
    $requirementsOk = !in_array(false, $requirements, true);
    $configDir = dirname($configPath);
    $storageDir = dirname($lockPath);
    $permissions = [
        'Carpeta config/ escribible' => (is_dir($configDir) && is_writable($configDir)) || (!file_exists($configDir) && is_writable($root)),
        'Carpeta storage/ escribible' => (is_dir($storageDir) && is_writable($storageDir)) || (!file_exists($storageDir) && is_writable($root)),
        'Esquema database/schema.sql disponible' => is_file($root . '/database/schema.sql') && is_readable($root . '/database/schema.sql'),
    ];
    $permissionsOk = !in_array(false, $permissions, true);

    $validateInput = static function () use (&$errors, $dbHost, $dbPort, $dbName, $dbUser, $baseUrl): void {
        if ($dbHost === '' || $dbPort < 1 || $dbPort > 65535) $errors[] = 'Comprueba el host y el puerto de MySQL.';
        if (!preg_match('/^[A-Za-z0-9_]+$/', $dbName)) $errors[] = 'El nombre de la base de datos solo puede contener letras, números y guion bajo.';
        if ($dbUser === '') $errors[] = 'Indica el usuario de MySQL.';
        $parts = parse_url($baseUrl);
        if (!filter_var($baseUrl, FILTER_VALIDATE_URL) || !is_array($parts) || !in_array($parts['scheme'] ?? '', ['http', 'https'], true) || empty($parts['host']) || isset($parts['query']) || isset($parts['fragment'])) {
            $errors[] = 'Indica una URL válida (http o https), sin parámetros ni fragmentos.';
        }
    };

    $connect = static function () use ($dbHost, $dbPort, $dbUser, $dbPass): PDO {
        $dsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $dbHost, $dbPort);
        return new PDO($dsn, $dbUser, $dbPass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 5,
        ]);
    };

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $token = (string)($_POST['_csrf'] ?? '');
        if (!hash_equals((string)$_SESSION['installer_csrf'], $token)) {
            $errors[] = 'La sesión del instalador expiró. Recarga la página e inténtalo de nuevo.';
        } elseif (!$requirementsOk || !$permissionsOk) {
            $errors[] = 'Corrige primero los requisitos y permisos marcados como pendientes.';
        } else {
            $validateInput();
            $action = (string)($_POST['action'] ?? 'install');
            if (!$errors && $action === 'check_db') {
                try {
                    $pdo = $connect();
                    $pdo->query('SELECT 1')->fetchColumn();
                    $success = 'Conexión MySQL correcta. Ya puedes continuar con la instalación.';
                } catch (Throwable $e) {
                    $errors[] = 'No se pudo conectar con MySQL: ' . $e->getMessage();
                    error_log('[yaniel-mail:installer-check] ' . $e->getMessage());
                }
            } elseif (!$errors && $action === 'install') {
                try {
                    $pdo = $connect();
                    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . $dbName . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
                    $pdo->exec('USE `' . $dbName . '`');

                    $schemaPath = $root . '/database/schema.sql';
                    $schema = file_get_contents($schemaPath);
                    if (!is_string($schema) || trim($schema) === '') throw new RuntimeException('No se pudo leer database/schema.sql.');
                    $schema = preg_replace('/^\s*CREATE\s+DATABASE\s+IF\s+NOT\s+EXISTS[^;]+;\s*/im', '', $schema);
                    $schema = preg_replace('/^\s*USE\s+[^;]+;\s*/im', '', (string)$schema);
                    $statements = preg_split('/;\s*(?:\r?\n|$)/', (string)$schema);
                    foreach ($statements as $statement) {
                        $statement = trim($statement);
                        if ($statement !== '') $pdo->exec($statement);
                    }

                    // Verifica que las tablas esenciales y el remitente técnico estén presentes.
                    foreach (['users', 'messages'] as $table) {
                        $check = $pdo->prepare('SHOW TABLES LIKE ?');
                        $check->execute([$table]);
                        if (!$check->fetchColumn()) throw new RuntimeException('No se pudo verificar la tabla ' . $table . '.');
                    }
                    $checkSender = $pdo->prepare('SELECT id FROM users WHERE email_address = ? LIMIT 1');
                    $checkSender->execute([$systemEmail]);
                    if (!$checkSender->fetchColumn()) throw new RuntimeException('No se encontró el remitente técnico noreply@yaniel.mail después de importar el esquema.');

                    $apiSecret = bin2hex(random_bytes(32));
                    $config = [
                        'app' => ['name' => 'Yaniel Mail', 'base_url' => $baseUrl, 'mail_domain' => 'yaniel.mail', 'environment' => 'production'],
                        'database' => ['host' => $dbHost, 'port' => $dbPort, 'name' => $dbName, 'username' => $dbUser, 'password' => $dbPass, 'charset' => 'utf8mb4'],
                        'integration' => ['api_secret' => $apiSecret, 'system_email' => $systemEmail],
                    ];
                    if (!is_dir($configDir) && !mkdir($configDir, 0750, true) && !is_dir($configDir)) throw new RuntimeException('No se pudo crear config/.');
                    if (!is_writable($configDir)) throw new RuntimeException('La carpeta config/ no permite escritura.');
                    if (!is_dir($storageDir) && !mkdir($storageDir, 0750, true) && !is_dir($storageDir)) throw new RuntimeException('No se pudo crear storage/.');
                    if (!is_writable($storageDir)) throw new RuntimeException('La carpeta storage/ no permite escritura.');

                    $configSource = "<?php\ndeclare(strict_types=1);\n\nreturn " . var_export($config, true) . ";\n";
                    $tmpConfig = $configPath . '.tmp';
                    if (file_put_contents($tmpConfig, $configSource, LOCK_EX) === false || !rename($tmpConfig, $configPath)) {
                        @unlink($tmpConfig);
                        throw new RuntimeException('No se pudo guardar config/config.php. Comprueba los permisos de config/.');
                    }
                    $lockContents = "Yaniel Mail instalado: " . gmdate('c') . "\n";
                    if (file_put_contents($lockPath, $lockContents, LOCK_EX) === false) {
                        @unlink($configPath);
                        throw new RuntimeException('No se pudo crear el bloqueo de instalación. Revisa permisos de storage/.');
                    }
                    $installed = true;
                    unset($_SESSION['installer_csrf']);
                } catch (Throwable $e) {
                    $errors[] = 'No se pudo completar la instalación: ' . $e->getMessage();
                    error_log('[yaniel-mail:installer] ' . $e->getMessage());
                }
            }
        }
    }
}

function h(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#0b1020"><title>Instalar Yaniel Mail</title>
<style>
:root{color-scheme:dark;--bg:#0b1020;--panel:#141d31;--line:#293750;--muted:#aab7cc;--accent:#7c9cff;--text:#f4f7ff;--good:#72d6ad;--bad:#ff9da8}
*{box-sizing:border-box}body{margin:0;background:radial-gradient(ellipse at top,#1a2b4a 0,#0b1020 55%);color:var(--text);font:15px/1.55 system-ui,-apple-system,Segoe UI,sans-serif;min-height:100vh;padding:36px 16px}main{max-width:820px;margin:0 auto}.brand{display:flex;align-items:center;gap:12px;font-weight:800;font-size:21px;margin-bottom:24px}.mark{display:grid;place-items:center;width:42px;height:42px;border-radius:14px;background:linear-gradient(135deg,#7295ff,#8b65d6);font-size:22px}.card{background:rgba(20,29,49,.97);border:1px solid var(--line);border-radius:20px;padding:clamp(20px,4vw,34px);box-shadow:0 24px 80px #0005}h1{font-size:clamp(27px,5vw,36px);line-height:1.15;margin:5px 0 10px}.muted,.hint{color:var(--muted)}.eyebrow{color:#9db3ff;font-size:12px;font-weight:800;letter-spacing:.13em}.steps{display:flex;gap:8px;flex-wrap:wrap;margin:22px 0}.step{border:1px solid var(--line);border-radius:999px;padding:7px 12px;color:var(--muted);font-size:12px}.step strong{color:var(--text);margin-right:5px}.section{margin-top:25px;padding-top:20px;border-top:1px solid var(--line)}h2{font-size:17px;margin:0 0 14px}.grid{display:grid;grid-template-columns:1fr 1fr;gap:15px}label{display:block;font-size:13px;font-weight:650;margin-bottom:13px}input{display:block;width:100%;margin-top:6px;background:#0c1425;color:var(--text);border:1px solid #34435e;border-radius:10px;padding:12px;font:inherit;outline:none}input:focus{border-color:var(--accent);box-shadow:0 0 0 3px #7c9cff22}.full{grid-column:1/-1}.button{display:inline-flex;justify-content:center;align-items:center;border:0;border-radius:11px;padding:13px 18px;background:linear-gradient(100deg,#688bff,#8d70dc);color:white;font:700 14px system-ui;cursor:pointer;text-decoration:none}.button.secondary{background:#24344f;border:1px solid #3b4d6b}.actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:20px}.actions .button{flex:1}.notice{padding:12px 14px;border-radius:10px;margin:12px 0;background:#45242b;border:1px solid #85434d;color:#ffdce1}.notice.success{background:#153b32;border-color:#28745f;color:#d5fff0}.checks{list-style:none;padding:0;margin:0;display:grid;gap:9px}.checks li{display:flex;justify-content:space-between;gap:12px;padding:10px 12px;border:1px solid var(--line);border-radius:10px}.ok{color:var(--good);font-weight:700}.fail{color:var(--bad);font-weight:700}.secret{overflow-wrap:anywhere;padding:13px;background:#0a1324;border:1px solid #34435e;border-radius:10px;font-family:ui-monospace,monospace}.small{font-size:13px}.hint{font-size:13px}@media(max-width:580px){body{padding:20px 12px}.grid{grid-template-columns:1fr}.full{grid-column:auto}.actions{flex-direction:column}}
</style></head>
<body><main><div class="brand"><span class="mark">Y</span> Yaniel Mail · Instalador</div><section class="card">
<?php if ($blocked): ?>
<p class="eyebrow">INSTALACIÓN PROTEGIDA</p><h1>Yaniel Mail ya está configurado</h1><div class="notice success">Se encontró la configuración o el bloqueo de instalación.</div><?php if ($migrationNotice): ?><div class="notice success"><?=h($migrationNotice)?></div><?php endif; ?><?php if ($migrationError): ?><div class="notice"><?=h($migrationError)?></div><?php endif; ?><p class="muted">Por seguridad, el instalador no permite reinstalar ni sobrescribir los buzones o mensajes existentes.</p><p class="small">Abre Yaniel Mail. Para reinstalar, realiza primero una copia de seguridad y sigue el procedimiento manual documentado.</p><div class="actions"><a class="button" href="index.php">Abrir Yaniel Mail</a></div>
<?php elseif ($installed): ?>
<p class="eyebrow">PASO 4 · FINALIZADO</p><h1>¡Yaniel Mail está instalado!</h1><div class="notice success">La conexión MySQL, las tablas y el remitente técnico se verificaron correctamente.</div>
<h2>Clave API privada para YanielCMS</h2><p class="muted small">Cópiala ahora y guárdala de forma segura. No volverá a mostrarse.</p><div class="secret" id="api-secret"><?=h($apiSecret)?></div><div class="actions"><button class="button secondary" type="button" onclick="navigator.clipboard.writeText(document.getElementById('api-secret').textContent).then(()=>this.textContent='Copiada')">Copiar clave API</button></div>
<div class="section"><h2>Configuración de YanielCMS</h2><p class="small">Configura <strong>YANIEL_MAIL_API_URL</strong> con <code><?=h($baseUrl)?>/api.php</code> y <strong>YANIEL_MAIL_API_SECRET</strong> con la clave anterior. Usa exactamente la misma clave en ambos proyectos.</p><ul class="checks"><li><span>Remitente automático</span><span class="ok"><?=h($systemEmail)?></span></li><li><span>Base de datos y tablas</span><span class="ok">Verificadas</span></li><li><span>Bloqueo del instalador</span><span class="ok">Activado</span></li><li><span>Usuarios personales</span><span class="ok">Ninguno creado</span></li></ul></div>
<p class="hint">Yaniel Mail se publica bajo /correo. Su configuración privada se guarda en storage/yaniel-mail, fuera del acceso web.</p><div class="actions"><a class="button" href="index.php">Abrir Yaniel Mail</a></div>
<?php else: ?>
<p class="eyebrow">ASISTENTE DE CONFIGURACIÓN</p><h1>Instala tu servidor Yaniel Mail</h1><p class="muted">Vamos a comprobar los requisitos, validar MySQL y preparar la conexión privada con YanielCMS.</p>
<div class="steps"><span class="step"><strong>1</strong>Requisitos</span><span class="step"><strong>2</strong>Base de datos</span><span class="step"><strong>3</strong>Instalación</span><span class="step"><strong>4</strong>Finalización</span></div>
<?php foreach($errors as $error): ?><div class="notice"><?=h($error)?></div><?php endforeach; ?><?php if($success): ?><div class="notice success"><?=h($success)?></div><?php endif; ?>
<div class="section"><h2>1. Comprobación del servidor</h2><ul class="checks"><?php foreach($requirements as $label=>$ok): ?><li><span><?=h($label)?></span><span class="<?=$ok?'ok':'fail'?>"><?=$ok?'Correcto':'Falta'?></span></li><?php endforeach; ?></ul><h2 style="margin-top:18px">Permisos y archivos</h2><ul class="checks"><?php foreach($permissions as $label=>$ok): ?><li><span><?=h($label)?></span><span class="<?=$ok?'ok':'fail'?>"><?=$ok?'Correcto':'Revisar'?></span></li><?php endforeach; ?></ul><?php if(!$requirementsOk || !$permissionsOk): ?><div class="notice">El instalador se habilitará cuando todos los requisitos y permisos estén correctos.</div><?php endif; ?></div>
<form method="post" autocomplete="off"><input type="hidden" name="_csrf" value="<?=h((string)$_SESSION['installer_csrf'])?>">
<div class="section"><h2>2. Conexión MySQL</h2><div class="grid">
<label>Host<input name="db_host" required value="<?=h($dbHost)?>"></label><label>Puerto<input name="db_port" type="number" min="1" max="65535" required value="<?=h((string)$dbPort)?>"></label>
<label>Base de datos<input name="db_name" required pattern="[A-Za-z0-9_]+" value="<?=h($dbName)?>"></label><label>Usuario MySQL<input name="db_user" required value="<?=h($dbUser)?>"></label>
<label class="full">Contraseña MySQL<input name="db_pass" type="password" autocomplete="new-password" value="<?=h($dbPass)?>"><span class="hint">Por defecto root / admin para tu Laragon local. En producción utiliza un usuario MySQL dedicado y una contraseña segura.</span></label>
</div></div>
<div class="section"><h2>3. Dirección de Yaniel Mail</h2><label>URL local o pública<input name="base_url" type="url" required placeholder="https://localhost/correo" value="<?=h($baseUrl)?>"></label><p class="hint">Usa la dirección terminada en /correo. No incluyas /install.php ni /api.php.</p></div>
<div class="section"><h2>4. Buzón técnico</h2><p class="hint">Se creará únicamente <strong>noreply@yaniel.mail</strong> para los mensajes automáticos de YanielCMS (activación, recuperación y notificaciones). No puede iniciar sesión. Los usuarios personales se registran después desde la página; no se crea una cuenta administradora.</p></div>
<div class="actions"><button class="button secondary" type="submit" name="action" value="check_db" <?=$requirementsOk&&$permissionsOk?'':'disabled'?>>Probar conexión MySQL</button><button class="button" type="submit" name="action" value="install" <?=$requirementsOk&&$permissionsOk?'':'disabled'?>>Instalar Yaniel Mail</button></div>
</form>
<?php endif; ?>
</section></main></body></html>
