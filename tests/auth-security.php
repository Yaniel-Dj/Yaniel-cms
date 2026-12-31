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


expect(str_contains($authSource, 'return !empty($_SESSION[\'web_logueado\'])'), 'La validación de navegación debe reutilizar la sesión ya autenticada sin consultar auth en cada página.');
expect(str_contains($authSource, 'return self::check() && !empty($_SESSION[\'es_admin\']);'), 'El acceso GM debe usar el nivel verificado al iniciar sesión.');
expect(!str_contains($authSource, '_yaniel_auth_ban_check_error') && !str_contains($guardSource, '_yaniel_auth_ban_check_error'), 'La navegación normal no debe crear avisos repetidos por verificaciones de base de datos.');
expect(str_contains($authControllerSource, '$this->accounts->isBanned((int) $account[\'id\'])'), 'El estado de baneo debe seguir comprobándose al iniciar sesión.');
expect(str_contains($authControllerSource, '$gmLevel >= 4'), 'Solo GM 4 o superior debe conservar acceso de administrador.');
expect(str_contains($databaseSource, 'public static function close(string $name): void') && str_contains($databaseSource, 'unset(self::$connections[$name])'), 'La capa de base de datos debe poder reiniciar conexiones aisladas cuando una consulta lo necesite.');
expect(str_contains($adminControllerSource, '$level>3'), 'El panel GM no debe asignar nivel administrador a través del selector normal.');
expect(str_contains($publicPagesSource, "COALESCE(NULLIF(c.name,''),CONCAT('Personaje #',cb.guid))"), 'Las sanciones de personaje deben mostrar el nombre y usar GUID como respaldo.');
expect(str_contains($publicPagesSource, 'Cuenta (nombre privado)'), 'La página pública de sanciones no debe revelar nombres de cuenta.');
expect(str_contains($sanctionsViewSource, "['display_name']"), 'La vista pública debe mostrar el nombre del personaje baneado.');
session_destroy();
echo "Pruebas de CAPTCHA y limitador superadas.\n";
