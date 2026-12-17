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
    error_log((string) $exception);

    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
    }

    if ($debug) {
        echo '<pre>' . htmlspecialchars((string) $exception, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</pre>';
        return;
    }

    echo 'Ha ocurrido un error interno. Inténtalo de nuevo más tarde.';
});

Session::start();
\Yaniel\Core\Translator::setLanguageFromRequest();
