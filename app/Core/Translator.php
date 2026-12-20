<?php
declare(strict_types=1);

namespace Yaniel\\Core;

final class Translator
{
    private const STRINGS = [
        'home'=>'Inicio',
        'account'=>'Mi cuenta',
        'my_account'=>'Mi cuenta',
        'my_account_subtitle'=>'Gestiona tu cuenta y personajes desde aquí.',
        'my_characters'=>'Mis personajes',
        'change_password'=>'Cambiar contraseña',
        'purchase_history'=>'Historial de compras',
        'redeem_code'=>'Canjear código',
        'current_raffle'=>'Rifa actual',
        'shop'=>'Tienda',
        'armory'=>'Armería',
        'news'=>'Noticias',
        'rules'=>'Reglas',
        'guides'=>'Guías',
        'ranking'=>'Ranking',
        'sanctions'=>'Sanciones',
        'raffle'=>'Rifa',
        'redeem'=>'Canjear código',
        'admin'=>'Panel GM',
        'login'=>'Iniciar sesión',
        'register'=>'Crear cuenta',
        'logout'=>'Cerrar sesión',
        'username'=>'Usuario',
        'password'=>'Contraseña',
        'confirm_password'=>'Confirmar contraseña',
        'select_character'=>'Selecciona un personaje',
        'buy'=>'Comprar',
        'save'=>'Guardar',
        'delete'=>'Eliminar',
        'online'=>'En línea',
        'offline'=>'Desconectado',
        'gold'=>'oro',
        'welcome'=>'Bienvenido',
        'empty'=>'No hay contenido disponible.',
        'csrf'=>'La sesión del formulario caducó. Recarga la página.',
        'error'=>'Ha ocurrido un error. Inténtalo de nuevo.',
        'login_invalid'=>'Usuario o contraseña incorrectos.',
        'register_ok'=>'Cuenta creada correctamente. Ya puedes iniciar sesión.',
        'register_exists'=>'Ese nombre de usuario ya está registrado.',
        'register_invalid'=>'Revisa el usuario y la contraseña.',
        'need_login'=>'Debes iniciar sesión para acceder.',
        'need_admin'=>'No tienes permisos de administrador.',
        'purchase_ok'=>'Compra registrada correctamente.',
        'purchase_fail'=>'No se pudo completar la compra.',
        'raffle_no_active'=>'No hay ninguna rifa activa.',
        'raffle_ok'=>'Boletos comprados correctamente.',
        'code_ok'=>'Código canjeado correctamente.',
        'code_invalid'=>'El código no existe, está inactivo o ha caducado.',
        'code_used'=>'Este código ya fue utilizado por tu cuenta.',
        'admin_saved'=>'Cambios guardados.',
    ];

    public static function lang(): string
    {
        return 'es';
    }

    public static function setLanguageFromRequest(): void
    {
        // Compatibilidad con sesiones antiguas: el sitio ya no admite inglés.
        $_SESSION['lang'] = 'es';
    }

    public static function t(string $key): string
    {
        return self::STRINGS[$key] ?? $key;
    }
}
