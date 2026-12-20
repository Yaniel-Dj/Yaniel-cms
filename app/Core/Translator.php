<?php
declare(strict_types=1);
namespace Yaniel\Core;

use Yaniel\Models\AccountProfileRepository;
use Throwable;

final class Translator
{
    private const STRINGS = [
        'es' => ['home'=>'Inicio','account'=>'Mi cuenta','my_account'=>'Mi Cuenta','my_account_subtitle'=>'Gestiona tu cuenta y personajes desde aquí.','my_characters'=>'Mis Personajes','change_password'=>'Cambiar Contraseña','purchase_history'=>'Historial de Compras','redeem_code'=>'Canjear Código','current_raffle'=>'Rifa Actual','shop'=>'Tienda','armory'=>'Armería','news'=>'Noticias','rules'=>'Reglas','guides'=>'Guías','ranking'=>'Ranking','sanctions'=>'Sanciones','raffle'=>'Rifa','redeem'=>'Canjear código','admin'=>'Panel GM','login'=>'Iniciar sesión','register'=>'Crear cuenta','logout'=>'Cerrar sesión','username'=>'Usuario','password'=>'Contraseña','confirm_password'=>'Confirmar contraseña','select_character'=>'Selecciona un personaje','buy'=>'Comprar','save'=>'Guardar','delete'=>'Eliminar','online'=>'En línea','offline'=>'Desconectado','gold'=>'oro','welcome'=>'Bienvenido','empty'=>'No hay contenido disponible.','csrf'=>'La sesión del formulario caducó. Recarga la página.','error'=>'Ha ocurrido un error. Inténtalo de nuevo.','login_invalid'=>'Usuario o contraseña incorrectos.','register_ok'=>'Cuenta creada correctamente. Ya puedes iniciar sesión.','register_exists'=>'Ese nombre de usuario ya está registrado.','register_invalid'=>'Revisa el usuario y la contraseña.','need_login'=>'Debes iniciar sesión para acceder.','need_admin'=>'No tienes permisos de administrador.','purchase_ok'=>'Compra registrada correctamente.','purchase_fail'=>'No se pudo completar la compra.','raffle_no_active'=>'No hay ninguna rifa activa.','raffle_ok'=>'Boletos comprados correctamente.','code_ok'=>'Código canjeado correctamente.','code_invalid'=>'El código no existe, está inactivo o ha caducado.','code_used'=>'Este código ya fue utilizado por tu cuenta.','admin_saved'=>'Cambios guardados.'],
        'en' => ['home'=>'Home','account'=>'My account','my_account'=>'My Account','my_account_subtitle'=>'Manage your account and characters here.','my_characters'=>'My Characters','change_password'=>'Change Password','purchase_history'=>'Purchase History','redeem_code'=>'Redeem Code','current_raffle'=>'Current Raffle','shop'=>'Shop','armory'=>'Armory','news'=>'News','rules'=>'Rules','guides'=>'Guides','ranking'=>'Ranking','sanctions'=>'Sanctions','raffle'=>'Raffle','redeem'=>'Redeem code','admin'=>'GM Panel','login'=>'Log in','register'=>'Create account','logout'=>'Log out','username'=>'Username','password'=>'Password','confirm_password'=>'Confirm password','select_character'=>'Select a character','buy'=>'Buy','save'=>'Save','delete'=>'Delete','online'=>'Online','offline'=>'Offline','gold'=>'gold','welcome'=>'Welcome','empty'=>'No content available.','csrf'=>'The form session expired. Reload the page.','error'=>'An error occurred. Please try again.','login_invalid'=>'Invalid username or password.','register_ok'=>'Account created. You can now log in.','register_exists'=>'That username is already registered.','register_invalid'=>'Check the username and password.','need_login'=>'Please log in to continue.','need_admin'=>'Administrator permission required.','purchase_ok'=>'Purchase recorded successfully.','purchase_fail'=>'The purchase could not be completed.','raffle_no_active'=>'There is no active raffle.','raffle_ok'=>'Tickets purchased successfully.','code_ok'=>'Code redeemed successfully.','code_invalid'=>'The code does not exist, is inactive, or has expired.','code_used'=>'This code has already been used by your account.','admin_saved'=>'Changes saved.']
    ];
    public static function lang(): string { return ($_SESSION['lang'] ?? 'es') === 'en' ? 'en' : 'es'; }
    public static function setLanguageFromRequest(): void
    {
        if (isset($_GET['lang'])) {
            $_SESSION['lang'] = $_GET['lang'] === 'en' ? 'en' : 'es';
            return;
        }

        if (!isset($_SESSION['lang']) && Auth::check()) {
            try {
                $_SESSION['lang'] = (new AccountProfileRepository())->languageFor((int) Auth::id());
            } catch (Throwable $error) {
                error_log('[translator:profile-language] ' . $error->getMessage());
                $_SESSION['lang'] = 'es';
            }
        }
    }
    public static function t(string $key): string { $lang = self::lang(); return self::STRINGS[$lang][$key] ?? $key; }
}
