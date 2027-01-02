<?php
declare(strict_types=1);

/**
 * Segundo paso del asistente: instala únicamente el módulo Yaniel Mail.
 * Requiere que YanielCMS ya esté instalado y una autorización de sesión
 * procedente del asistente inicial o el archivo temporal .allow-installer.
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

$root = __DIR__;
$envFile = $root . '/.env';
$installedFile = $root . '/storage/.installed';
$maintenancePermit = $root . '/storage/.allow-installer';
$initialWizardPermit = !empty($_SESSION['yaniel_install_mail_pending']);

function mailInstallEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function ensureYanielMailEnvironment(string $envFile): void
{
    if (!is_file($envFile) || !is_readable($envFile) || !is_writable($envFile)) {
        throw new RuntimeException('El archivo .env debe existir y permitir escritura para añadir la configuración que falte.');
    }

    $contents = file_get_contents($envFile);
    if ($contents === false) {
        throw new RuntimeException('No se pudo leer el archivo .env.');
    }

    $lines = preg_split('/\r\n|\r|\n/', $contents);
    if (!is_array($lines)) {
        throw new RuntimeException('No se pudo analizar el archivo .env.');
    }

    $current = [];
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $trimmed, 2);
        $current[trim($key)] = trim(trim($value), "\"'");
    }

    $rawHost = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $host = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', $rawHost) ?: 'localhost';
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    if (strtolower((string) ($_SERVER['REQUEST_SCHEME'] ?? '')) === 'https') {
        $scheme = 'https';
    }
    $derivedApiUrl = $scheme . '://' . $host . '/correo/api.php';

    $apiUrl = trim((string) ($current['YANIEL_MAIL_API_URL'] ?? ''));
    $apiParts = $apiUrl !== '' ? parse_url($apiUrl) : false;
    $apiUrlIsValid = is_array($apiParts)
        && in_array(strtolower((string) ($apiParts['scheme'] ?? '')), ['http', 'https'], true)
        && !empty($apiParts['host']);
    $apiHost = is_array($apiParts) ? strtolower(trim((string) ($apiParts['host'] ?? ''), '[]')) : '';
    $requestHostParts = parse_url($scheme . '://' . $host);
    $requestHost = is_array($requestHostParts) ? strtolower(trim((string) ($requestHostParts['host'] ?? ''), '[]')) : '';
    $apiUsesLocalPlaceholder = in_array($apiHost, ['localhost', '127.0.0.1', '::1'], true)
        && $requestHost !== ''
        && $requestHost !== $apiHost;
    if (!$apiUrlIsValid || stripos($apiUrl, 'CAMBIAR') !== false || $apiUsesLocalPlaceholder) {
        $apiUrl = $derivedApiUrl;
    }

    $secret = trim((string) ($current['YANIEL_MAIL_API_SECRET'] ?? ''));
    if (strlen($secret) < 32 || stripos($secret, 'CAMBIAR') !== false) {
        $secret = bin2hex(random_bytes(32));
    }

    $domain = strtolower(trim((string) ($current['YANIEL_MAIL_DOMAIN'] ?? '')));
    if ($domain === '' || !preg_match('/^[a-z0-9.-]+$/', $domain) || str_contains($domain, '..')) {
        $domain = 'yaniel.mail';
    }

    $values = [
        'YANIEL_MAIL_API_URL' => $apiUrl,
        'YANIEL_MAIL_API_SECRET' => $secret,
        'YANIEL_MAIL_DOMAIN' => $domain,
    ];

    foreach ($values as $key => $value) {
        $found = false;
        foreach ($lines as $index => $line) {
            if (preg_match('/^\s*' . preg_quote($key, '/') . '\s*=/', $line)) {
                $lines[$index] = $key . '=' . $value;
                $found = true;
            }
        }
        if (!$found) {
            $lines[] = $key . '=' . $value;
        }
    }

    $updated = rtrim(implode("\n", $lines)) . "\n";
    $temporary = $envFile . '.tmp.' . bin2hex(random_bytes(4));
    $permissions = @fileperms($envFile);
    if (file_put_contents($temporary, $updated, LOCK_EX) === false) {
        @unlink($temporary);
        throw new RuntimeException('No se pudo guardar la configuración de Yaniel Mail en .env.');
    }
    if ($permissions !== false) {
        @chmod($temporary, $permissions & 0777);
    }
    if (!rename($temporary, $envFile)) {
        @unlink($temporary);
        throw new RuntimeException('No se pudo actualizar .env de forma segura.');
    }
}

function renderMailInstallPage(bool $success, string $message, int $tables = 0): never
{
    http_response_code($success ? 200 : 500);
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    $title = $success ? 'Yaniel Mail instalado' : 'No se pudo instalar Yaniel Mail';
    $status = $success ? 'Instalación de correo completada' : 'La instalación necesita atención';
    $safeMessage = mailInstallEscape($message);
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="dark"><title>'
        . mailInstallEscape($title) . '</title><style>
:root{color-scheme:dark;font-family:Segoe UI,Arial,sans-serif;background:#080f19;color:#e9eef5}
*{box-sizing:border-box}body{min-height:100vh;margin:0;display:grid;place-items:center;padding:22px;background:radial-gradient(ellipse at 50% 0,rgba(61,91,126,.28),transparent 55%),#080f19}
main{width:min(100%,650px);padding:clamp(24px,5vw,42px);border:1px solid rgba(213,174,67,.3);border-radius:19px;background:linear-gradient(145deg,#101d2e,#080f19);box-shadow:0 24px 70px #0008}
.mark{color:#e8c76f;font-size:11px;font-weight:900;letter-spacing:2px}h1{margin:12px 0;color:#f5f7fb;font-size:clamp(23px,4vw,32px)}p{color:#aab9cd;font-size:14px;line-height:1.7}.status{margin:20px 0;padding:14px;border:1px solid '
        . ($success ? 'rgba(84,195,139,.35);background:rgba(38,120,82,.13);color:#b5f1d0' : 'rgba(212,91,96,.4);background:rgba(130,32,42,.2);color:#ffd1d4')
        . ';border-radius:11px}.actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:24px}.actions form{margin:0}button{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:0 18px;border:1px solid rgba(231,189,84,.42);border-radius:9px;color:#151006;font-size:13px;font-weight:800;cursor:pointer}a{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:0 18px;border:1px solid rgba(231,189,84,.42);border-radius:9px;color:#f1dfb5;text-decoration:none;font-size:13px;font-weight:800}a.primary{background:linear-gradient(135deg,#f0d17b,#b48732);color:#151006;border-color:transparent}small{display:block;margin-top:20px;color:#77889d;line-height:1.6}
</style></head><body><main><div class="mark">YANIEL CMS · SEGUNDO PASO</div><h1>' . mailInstallEscape($status) . '</h1><div class="status">' . $safeMessage . '</div>';

    if ($success) {
        echo '<p>Yaniel Mail utiliza el mismo archivo .env y la conexión <strong>acore_shop</strong> de YanielCMS. Sus tablas tienen nombres propios y la sesión de correo continúa separada.</p>';
        echo '<p>Tablas de correo verificadas: <strong>' . $tables . '</strong>. No se modificaron las bases auth, characters ni world.</p>';
        echo '<div class="actions"><a class="primary" href="/">Iniciar Yaniel CMS</a><a href="/correo/">Abrir Yaniel Mail</a></div>';
    } else {
        echo '<p>YanielCMS y los datos que ya tenía no se han eliminado. Corrige la configuración indicada y vuelve a pulsar «Instalar Yaniel Mail» desde el instalador.</p>';
        echo '<div class="actions"><form method="post" action="/install-mail.php"><input type="hidden" name="csrf" value="' . mailInstallEscape((string) ($_SESSION['yaniel_install_csrf'] ?? '')) . '"><button class="primary" type="submit">Reintentar instalación de correo</button></form><a href="/">Volver al CMS</a></div>';
        echo '<small>Comprueba que .env contiene DB_HOST, DB_USERNAME y DB_SHOP_DATABASE, y que el usuario MySQL puede crear tablas en acore_shop.</small>';
    }
    echo '</main></body></html>';
    exit;
}

if (!is_file($installedFile) && !is_file($envFile)) {
    http_response_code(403);
    exit('Primero debes instalar YanielCMS.');
}
if (!$initialWizardPermit && !is_file($maintenancePermit)) {
    http_response_code(403);
    exit('Instalación de Yaniel Mail no autorizada. Usa el botón del asistente inicial o habilita temporalmente storage/.allow-installer para mantenimiento.');
}
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Esta instalación debe iniciarse desde el botón del asistente de YanielCMS.');
}
$token = (string) ($_POST['csrf'] ?? '');
if (empty($_SESSION['yaniel_install_csrf']) || !hash_equals((string) $_SESSION['yaniel_install_csrf'], $token)) {
    http_response_code(419);
    exit('La sesión del instalador expiró. Vuelve al asistente e inténtalo de nuevo.');
}

try {
    ensureYanielMailEnvironment($envFile);

    require_once $root . '/app/bootstrap.php';
    require_once $root . '/app/Services/YanielMailInstaller.php';

    $pdo = \Yaniel\Core\Database::connection('shop');
    $result = \Yaniel\Services\YanielMailInstaller::install($pdo, $root);

    $_SESSION['yaniel_install_mail_pending'] = false;
    $_SESSION['yaniel_install_mail_completed'] = true;

    renderMailInstallPage(
        true,
        'Yaniel Mail quedó instalado y conectado correctamente a la base de datos compartida.',
        (int) $result['tables_verified']
    );
} catch (Throwable $error) {
    error_log('[Yaniel Mail installer] ' . $error->getMessage());
    renderMailInstallPage(
        false,
        'No se pudo completar la instalación. Revisa el registro storage/logs/app.log y comprueba los datos de conexión MySQL del .env.'
    );
}
