<?php
declare(strict_types=1);

define('YANIEL_ROOT', dirname(__DIR__));
require YANIEL_ROOT . '/app/Core/Env.php';
require YANIEL_ROOT . '/app/Core/Session.php';
require YANIEL_ROOT . '/app/Core/Captcha.php';

use Yaniel\Core\Captcha;

$authSource = (string) file_get_contents(YANIEL_ROOT . '/app/Core/Auth.php');
$databaseSource = (string) file_get_contents(YANIEL_ROOT . '/app/Core/Database.php');
$guardSource = (string) file_get_contents(YANIEL_ROOT . '/app/Core/Guard.php');
$authControllerSource = (string) file_get_contents(YANIEL_ROOT . '/app/Controllers/AuthController.php');
$layoutSource = (string) file_get_contents(YANIEL_ROOT . '/app/Views/layouts/main.php');
// Header profile lookups must be combined and cached instead of being repeated on every navigation.
$profileRepositorySource = (string) file_get_contents(YANIEL_ROOT . '/app/Models/AccountProfileRepository.php');
$accountControllerSource = (string) file_get_contents(YANIEL_ROOT . '/app/Controllers/AccountController.php');
$accountRepositorySource = (string) file_get_contents(YANIEL_ROOT . '/app/Models/AccountRepository.php');
$shopControllerSource = (string) file_get_contents(YANIEL_ROOT . '/app/Controllers/ShopController.php');
$adminControllerSource = (string) file_get_contents(YANIEL_ROOT . '/app/Controllers/AdminController.php');
$publicPagesSource = (string) file_get_contents(YANIEL_ROOT . '/app/Controllers/PublicPageController.php');
$sanctionsViewSource = (string) file_get_contents(YANIEL_ROOT . '/app/Views/content/sanctions.php');

function expect(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, $message . PHP_EOL);
        exit(1);
    }
}

session_save_path(sys_get_temp_dir());
session_id('yaniel-auth-captcha-' . bin2hex(random_bytes(8)));
session_start();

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

expect(
    str_contains($authSource, "return !empty(\$_SESSION['web_logueado'])"),
    'La navegación debe reutilizar la sesión sin consultar auth en cada página.'
);
expect(
    str_contains($authSource, "(int) (\$_SESSION['gm_admin_policy'] ?? 0) === 4")
        && str_contains($authSource, "\$_SESSION['gm_admin_policy'] = 4;"),
    'El acceso GM debe usar el nivel verificado al iniciar sesión.'
);
expect(
    !str_contains($authSource, 'AccountRepository')
        && !str_contains($authSource, 'isBanned(')
        && !str_contains($authSource, 'gmLevel('),
    'La navegación autenticada no debe volver a consultar las bases de datos auth para validar cada página.'
);
expect(
    str_contains($profileRepositorySource, 'SELECT avatar, display_name FROM web_account_profiles')
        && str_contains($layoutSource, 'headerProfileFor($headerAccountId)')
        && str_contains($layoutSource, '_yaniel_header_profile_cache')
        && !str_contains($layoutSource, '->avatarFor(')
        && !str_contains($layoutSource, '->displayNameFor('),
    'La cabecera debe cargar el perfil en una sola consulta y reutilizarlo desde la sesión.'
);
expect(
    str_contains($accountControllerSource, "unset(\$_SESSION['_yaniel_header_profile_cache']);")
        && str_contains($accountControllerSource, "headerProfileCache['avatar']"),
    'Los cambios de perfil deben invalidar la caché y la imagen privada debe reutilizarla.'
);
expect(
    !str_contains($authSource, '_yaniel_auth_ban_check_error')
        && !str_contains($guardSource, '_yaniel_auth_ban_check_error'),
    'La navegación normal no debe crear avisos repetidos por comprobaciones de base de datos.'
);
expect(
    !str_contains($authControllerSource, 'isBanned('),
    'Una cuenta baneada en el juego debe poder iniciar sesión y usar el CMS.'
);
expect(
    str_contains($authControllerSource, "Captcha::verify('login'")
        && str_contains($authControllerSource, "Captcha::verify('register'")
        && str_contains($layoutSource, "Captcha::question('login')")
        && str_contains($layoutSource, "Captcha::question('register')")
        && str_contains($layoutSource, "Captcha::tokenField('login')")
        && str_contains($layoutSource, "Captcha::tokenField('register')"),
    'El CAPTCHA debe aparecer y validarse tanto al entrar como al registrarse.'
);
expect(
    !str_contains($authControllerSource, 'LoginThrottle::'),
    'No debe aplicarse el limitador de intentos que se quitó a petición del usuario.'
);
expect(
    str_contains($authControllerSource, '$this->srp->verify(')
        && str_contains($authControllerSource, "['locked'] ?? 0"),
    'El inicio de sesión debe seguir verificando la contraseña y el estado locked.'
);
$gmLookupStart = strpos($accountRepositorySource, 'public function gmLevel(int $accountId): int');
$gmLookupEnd = strpos($accountRepositorySource, 'public function listUsers(', $gmLookupStart ?: 0);
$gmLookupSource = ($gmLookupStart !== false && $gmLookupEnd !== false)
    ? substr($accountRepositorySource, $gmLookupStart, $gmLookupEnd - $gmLookupStart)
    : '';
expect(
    str_contains($authControllerSource, '$gmLevel >= 3')
        && str_contains($authControllerSource, 'SEC_ADMINISTRATOR is level 3')
        && str_contains($gmLookupSource, 'FROM account_access WHERE')
        && str_contains($gmLookupSource, 'MAX(')
        && str_contains($gmLookupSource, '$accountColumn')
        && !str_contains($gmLookupSource, "['realm']")
        && !str_contains($gmLookupSource, 'activeRealmId'),
    'AzerothCore permite el Panel GM desde SEC_ADMINISTRATOR (GM3) y consulta account_access por ID de cuenta sin excluir grants por RealmID.'
);
expect(
    str_contains($databaseSource, 'public static function close(string $name): void')
        && str_contains($databaseSource, 'unset(self::$connections[$name])'),
    'La capa de base de datos debe poder reiniciar conexiones aisladas.'
);
expect(
    str_contains($adminControllerSource, '$level>3'),
    'El selector normal del panel GM no debe asignar permisos de administrador.'
);
expect(
    str_contains($publicPagesSource, "COALESCE(NULLIF(c.name,''),CONCAT('Personaje #',cb.guid))"),
    'Las sanciones de personaje deben mostrar el nombre y usar GUID como respaldo.'
);
expect(
    str_contains($publicPagesSource, 'Cuenta (nombre privado)'),
    'La página pública de sanciones no debe revelar nombres de cuenta.'
);
expect(
    str_contains($sanctionsViewSource, "['display_name']"),
    'La vista pública debe mostrar el nombre del personaje baneado.'
);
expect(
    str_contains($shopControllerSource, '[shop:categories]')
        && str_contains($shopControllerSource, '[shop:items]')
        && str_contains($shopControllerSource, '[shop:characters]')
        && !str_contains($shopControllerSource, "Flash::set('error', Translator::t('error'))"),
    'Una consulta de la tienda o personajes no debe lanzar el aviso genérico ni impedir las demás consultas.'
);

session_destroy();
echo "Pruebas de CAPTCHA, acceso al CMS y tienda superadas.\n";
