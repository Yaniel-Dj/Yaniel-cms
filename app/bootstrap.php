<?php
declare(strict_types=1);

use Yaniel\Core\Env;
use Yaniel\Core\Session;

if (!defined('YANIEL_ROOT')) {
    define('YANIEL_ROOT', dirname(__DIR__));
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'Yaniel\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file = YANIEL_ROOT . '/app/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

Env::load(YANIEL_ROOT . '/.env');

date_default_timezone_set(Env::get('APP_TIMEZONE', 'America/Havana') ?? 'America/Havana');

$environment = Env::get('APP_ENV', 'production');
$debug = Env::bool('APP_DEBUG', false) && $environment !== 'production';
ini_set('display_errors', $debug ? '1' : '0');
ini_set('display_startup_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');

$logDirectory = Env::get('LOG_DIRECTORY', YANIEL_ROOT . '/storage/logs');
if (!is_dir($logDirectory)) {
    mkdir($logDirectory, 0770, true);
}
ini_set('error_log', rtrim($logDirectory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'app.log');

set_exception_handler(static function (Throwable $exception) use ($debug): void {
    $errorId = 'YNL-' . strtoupper(substr(bin2hex(random_bytes(6)), 0, 10));
    error_log('[exception:' . $errorId . '] ' . (string) $exception);

    // Discard partial template output. A failed view must not leave a half-rendered
    // page or a blank screen before the controlled error document.
    for ($bufferLevel = ob_get_level(); $bufferLevel > 0; $bufferLevel--) {
        if (!@ob_end_clean()) {
            break;
        }
    }

    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('X-Content-Type-Options: nosniff');
    }

    if ($debug) {
        echo '<!doctype html><html lang="es"><meta charset="utf-8"><title>Error de desarrollo</title><body><pre>'
            . htmlspecialchars((string) $exception, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '</pre></body></html>';
        return;
    }

    echo '<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="dark">
<title>Error temporal · Yaniel CMS</title>
<style>
:root{color-scheme:dark;font-family:system-ui,-apple-system,Segoe UI,sans-serif;background:#080f19;color:#e9eef5}
*{box-sizing:border-box}
body{min-height:100vh;margin:0;display:grid;place-items:center;padding:24px;background:radial-gradient(ellipse at 50% 0,rgba(61,91,126,.28),transparent 55%),#080f19}
main{width:min(100%,620px);padding:clamp(24px,5vw,44px);border:1px solid rgba(191,211,232,.18);border-radius:20px;background:linear-gradient(155deg,rgba(20,36,55,.98),rgba(9,18,30,.98));box-shadow:0 24px 70px rgba(0,0,0,.38)}
.mark{display:inline-flex;align-items:center;gap:8px;color:#dfbd77;font-size:12px;font-weight:800;letter-spacing:.16em}
.code{margin:22px 0 8px;color:#dfbd77;font-size:clamp(44px,9vw,68px);font-weight:900;line-height:1}
h1{margin:12px 0;color:#f3ead8;font-size:clamp(24px,5vw,34px)}
p{color:#aab8c8;line-height:1.7}
.note{margin-top:22px;padding:13px 15px;border-left:3px solid #bd9551;border-radius:6px;background:rgba(189,149,81,.09);font-size:13px}
.actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:26px}
a{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:0 18px;border:1px solid rgba(223,189,119,.35);border-radius:9px;color:#f1dfb5;text-decoration:none;font-weight:700}
a.primary{background:linear-gradient(135deg,#d6b36d,#a87934);color:#171b22;border-color:transparent}
small{display:block;margin-top:24px;color:#77889d;font-size:11px;overflow-wrap:anywhere}
</style>
</head>
<body>
<main>
<div class="mark">YANIEL CMS · SERVIDOR</div>
<div class="code">500</div>
<h1>La página no pudo cargarse</h1>
<p>Ha ocurrido un problema interno al procesar esta solicitud. No se ha perdido tu cuenta ni tus datos por mostrar este aviso. Vuelve a intentarlo dentro de un momento.</p>
<div class="note">Si el problema continúa, envía al administrador este código de referencia. El detalle técnico está guardado en el registro del servidor.</div>
<div class="actions"><a class="primary" href="/">Volver al inicio</a></div>
<small>Referencia: ' . htmlspecialchars($errorId, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</small>
</main>
</body>
</html>';
});

// Yaniel Mail reutiliza el autoload y .env, pero inicia exclusivamente su propia sesión.
if (!defined('YANIEL_MAIL_SKIP_CMS_SESSION')) {
    Session::start();
}

