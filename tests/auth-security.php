<?php
declare(strict_types=1);

define('YANIEL_ROOT', dirname(__DIR__));

$authSource = (string) file_get_contents(YANIEL_ROOT . '/app/Core/Auth.php');
$databaseSource = (string) file_get_contents(YANIEL_ROOT . '/app/Core/Database.php');
$guardSource = (string) file_get_contents(YANIEL_ROOT . '/app/Core/Guard.php');
$authControllerSource = (string) file_get_contents(YANIEL_ROOT . '/app/Controllers/AuthController.php');
$layoutSource = (string) file_get_contents(YANIEL_ROOT . '/app/Views/layouts/main.php');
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

expect(
    str_contains($authSource, "return !empty(\$_SESSION['web_logueado'])"),
    'La navegación debe reutilizar la sesión sin consultar auth en cada página.'
);
expect(
    str_contains($authSource, "return self::check() && !empty(\$_SESSION['es_admin']);"),
    'El acceso GM debe usar el nivel verificado al iniciar sesión.'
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
    !str_contains($authControllerSource, 'Captcha::verify')
        && !str_contains($authControllerSource, 'LoginThrottle::hit')
        && !str_contains($layoutSource, 'Captcha::question')
        && !str_contains($layoutSource, 'Captcha::tokenField'),
    'El acceso y el registro no deben exigir CAPTCHA ni limitador añadidos.'
);
expect(
    str_contains($authControllerSource, '$this->srp->verify(')
        && str_contains($authControllerSource, "['locked'] ?? 0"),
    'El inicio de sesión debe seguir verificando la contraseña y el estado locked.'
);
expect(
    str_contains($authControllerSource, '$gmLevel >= 3'),
    'Debe conservarse el umbral GM 3 del acceso original.'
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

echo "Pruebas de acceso al CMS y tienda superadas.\n";
