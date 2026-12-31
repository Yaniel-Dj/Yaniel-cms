<?php
declare(strict_types=1);
namespace Yaniel\Core;
final class Guard
{
    public static function login(): void
    {
        if (Auth::check()) {
            return;
        }

        if (!empty($_SESSION['_yaniel_auth_ban_check_error'])) {
            unset($_SESSION['_yaniel_auth_ban_check_error']);
            Flash::set('error', 'No se pudo verificar el estado de seguridad de la cuenta. Tu sesión se conserva; vuelve a intentarlo. Si el problema continúa, revisa la conexión y las tablas de la base auth.');
        } else {
            Flash::set('error', Translator::t('need_login'));
        }
        Http::redirect('/');
    }
    public static function admin(): void { self::login(); if (!Auth::isAdmin()) { http_response_code(403); View::render('errors/403', ['pageTitle'=>'Acceso denegado']); exit; } }
    public static function post(): void { if (!Http::isPost()) { http_response_code(405); header('Allow: POST'); exit('Método no permitido.'); } Csrf::requireValid($_POST['_csrf'] ?? null); }
}
