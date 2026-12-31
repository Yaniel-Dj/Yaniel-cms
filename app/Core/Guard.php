<?php
declare(strict_types=1);
namespace Yaniel\Core;
final class Guard
{
    public static function login(): void { if (!Auth::check()) { Flash::set('error', Translator::t('need_login')); Http::redirect('/'); } }
    public static function admin(): void { self::login(); if (!Auth::isAdmin()) { http_response_code(403); View::render('errors/403', ['pageTitle'=>'Acceso denegado']); exit; } }
    public static function post(): void { if (!Http::isPost()) { http_response_code(405); header('Allow', 'POST'); exit('Método no permitido.'); } Csrf::requireValid($_POST['_csrf'] ?? null); }
}
