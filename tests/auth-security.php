<?php
declare(strict_types=1);

define('YANIEL_ROOT', dirname(__DIR__));
require YANIEL_ROOT . '/app/Core/Env.php';
require YANIEL_ROOT . '/app/Core/Session.php';
require YANIEL_ROOT . '/app/Core/Captcha.php';
require YANIEL_ROOT . '/app/Core/LoginThrottle.php';

use Yaniel\Core\Captcha;
use Yaniel\Core\LoginThrottle;

$authSource = file_get_contents(YANIEL_ROOT . '/app/Core/Auth.php');
$databaseSource = file_get_contents(YANIEL_ROOT . '/app/Core/Database.php');
$guardSource = file_get_contents(YANIEL_ROOT . '/app/Core/Guard.php');
$authControllerSource = file_get_contents(YANIEL_ROOT . '/app/Controllers/AuthController.php');
$adminControllerSource = file_get_contents(YANIEL_ROOT . '/app/Controllers/AdminController.php');
$publicPagesSource = file_get_contents(YANIEL_ROOT . '/app/Controllers/PublicPageController.php');
$sanctionsViewSource = file_get_contents(YANIEL_ROOT . '/app/Views/content/sanctions.php');

session_save_path(sys_get_temp_dir());
session_id('yaniel-auth-security-' . bin2hex(random_bytes(8)));
session_start();

function expect(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, $message . PHP_EOL);
        exit(1);
    }
}

$question = Captcha::question('test-login');
expect((bool) preg_match('/^(\d+) \+ (\d+) = \?$/', $question, $parts), 'El CAPTCHA debe generar una suma sencilla.');
$tokenField = Captcha::tokenField('test-login');
expect((bool) preg_match('/value="([a-f0-9]{48})"/', $tokenField, $token), 'El CAPTCHA debe generar un token de sesión.');
$answer = (string) ((int) $parts[1] + (int) $parts[2]);
expect(Captcha::verify('test-login', $token[1], $answer), 'El resultado correcto debe aceptarse.');
expect(!Captcha::verify('test-login', $token[1], $answer), 'El token del CAPTCHA no debe poder reutilizarse.');

$question = Captcha::question('test-register');
preg_match('/^(\d+) \+ (\d+) = \?$/', $question, $parts);
$tokenField = Captcha::tokenField('test-register');
preg_match('/value="([a-f0-9]{48})"/', $tokenField, $token);
$answer = (string) ((int) $parts[1] + (int) $parts[2]);
expect(!Captcha::verify('test-register', $token[1], (string) ($answer + 1)), 'Una respuesta incorrecta debe rechazarse.');

$key = 'test-' . bin2hex(random_bytes(12));
expect(LoginThrottle::hit($key, 1, 60), 'El primer intento debe permitirse.');
expect(!LoginThrottle::hit($key, 1, 60), 'El segundo intento debe bloquearse.');
LoginThrottle::clear($key);


$banCheckStart = strpos($authSource, 'static $banVerified = []');
$banCheckEnd = strpos($authSource, 'public static function isAdmin', $banCheckStart === false ? 0 : $banCheckStart);
$banCheckSource = ($banCheckStart !== false && $banCheckEnd !== false)
    ? substr($authSource, $banCheckStart, $banCheckEnd - $banCheckStart)
    : '';
$banCatchStart = strpos($banCheckSource, 'catch (');
$banCatchEnd = $banCatchStart === false ? false : strpos($banCheckSource, "\n            }", $banCatchStart);
$banCatchSource = ($banCatchStart !== false && $banCatchEnd !== false)
    ? substr($banCheckSource, $banCatchStart, $banCatchEnd - $banCatchStart)
    : '';

expect(str_contains($banCheckSource, 'static $banCheckFailed = [];'), 'La comprobación de baneos debe evitar consultas repetidas tras un fallo en una petición.');
expect(str_contains($banCheckSource, 'Database::isConnectionFailure($error)'), 'La comprobación de baneos debe distinguir una pérdida de conexión de un error de esquema.');
expect(str_contains($banCheckSource, "Database::close('auth')") && substr_count($banCheckSource, '$repository->isBanned($accountId)') >= 2, 'Una pérdida real de conexión debe provocar una reconexión y un único reintento.');
expect(str_contains($databaseSource, 'public static function close(string $name): void') && str_contains($databaseSource, 'unset(self::$connections[$name])'), 'La capa de base de datos debe poder descartar solo la conexión auth.');
expect(str_contains($banCatchSource, "_yaniel_auth_ban_check_error") && str_contains($banCatchSource, 'return false;'), 'Un fallo de consulta debe bloquear la petición y marcar un aviso.');
expect($banCatchSource !== '' && !str_contains($banCatchSource, 'self::logout()'), 'Un fallo de base de datos no debe destruir la sesión.');
expect(str_contains($banCheckSource, 'if (!$banVerified[$accountId])') && str_contains($banCheckSource, 'self::logout();'), 'Una cuenta confirmada como baneada debe seguir perdiendo la sesión.');
expect(str_contains($guardSource, 'Tu sesión se conserva') && str_contains($guardSource, "_yaniel_auth_ban_check_error"), 'El guard debe informar del fallo de verificación sin pedir otra autenticación.');
expect(!str_contains($guardSource, 'problema temporal de la base de datos'), 'El guard no debe atribuir a MySQL todos los posibles errores de esquema o permisos.');
expect(str_contains($authSource, 'gmLevel($accountId) >= 4'), 'Solo GM 4 o superior debe conservar acceso de administrador.');
expect(str_contains($authControllerSource, '$gmLevel >= 4'), 'El inicio de sesión debe asignar administrador desde GM 4.');
expect(str_contains($adminControllerSource, '$level>3'), 'El panel GM no debe asignar nivel administrador a través del selector normal.');
expect(str_contains($publicPagesSource, "COALESCE(NULLIF(c.name,''),CONCAT('Personaje #',cb.guid))"), 'Las sanciones de personaje deben mostrar el nombre y usar GUID como respaldo.');
expect(str_contains($publicPagesSource, 'Cuenta (nombre privado)'), 'La página pública de sanciones no debe revelar nombres de cuenta.');
expect(str_contains($sanctionsViewSource, "['display_name']"), 'La vista pública debe mostrar el nombre del personaje baneado.');
session_destroy();
echo "Pruebas de CAPTCHA y limitador superadas.\n";
