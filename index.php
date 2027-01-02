<?php
declare(strict_types=1);

// Front controller for shared hosting (public_html / document root).
// Keep app/, storage/, database/ and tests/ blocked by .htaccess.
require_once __DIR__ . '/app/Support/InstallationDetector.php';
if (PHP_SAPI !== 'cli' && !\\Yaniel\\Support\\InstallationDetector::isInstalled(__DIR__)) {
    header('Location: /install.php', true, 302);
    exit;
}
require __DIR__ . '/app/bootstrap.php';

use Yaniel\Core\{Router,Http};
use Yaniel\Controllers\{AccountController, AchievementsController, AdminController, ArmoryController, AuthController, HomeController, ProfessionsController, PublicPageController, RaffleController, RedeemController, ShopController, TeleportController, TalentCalculatorController, TalentBuildController, XpCalculatorController, ZonesByLevelController, TransportRoutesController, GlobalChatController, ForumController, FriendsController, MessagesController, PasswordRecoveryController};

$router = new Router();
$home = new HomeController();
$auth = new AuthController();
$account = new AccountController();
$shop = new ShopController();
$raffle = new RaffleController();
$redeem = new RedeemController();
$pages = new PublicPageController();
$armory = new ArmoryController();
$professions = new ProfessionsController();
$teleport = new TeleportController();
$talentCalculator = new TalentCalculatorController();
$talentBuilds = new TalentBuildController();
$xpCalculator = new XpCalculatorController();
$zonesByLevel = new ZonesByLevelController();
$transportRoutes = new TransportRoutesController();
$admin = new AdminController();
$globalChat = new GlobalChatController();
$forum = new ForumController();
$achievements = new AchievementsController();
$friends = new FriendsController();
$messages = new MessagesController();
$passwordRecovery = new PasswordRecoveryController();

$router->get('/', [$home, 'index']);
$router->post('/login', [$auth, 'login']);
$router->post('/register', [$auth, 'register']);
$router->get('/recuperar', [$passwordRecovery, 'forgotForm']);
$router->post('/recuperar', [$passwordRecovery, 'request']);
$router->get('/restablecer', [$passwordRecovery, 'resetForm']);
$router->post('/restablecer', [$passwordRecovery, 'reset']);
$router->post('/logout', [$auth, 'logout']);
$router->get('/cuenta', [$account, 'index']);
$router->get('/cuenta/avatar', [$account, 'avatarImageAction']);
$router->post('/cuenta/accion', [$account, 'action']);
$router->post('/cuenta/perfil', [$account, 'avatarAction']);
$router->post('/cuenta/datos', [$account, 'profileAction']);
$router->post('/cuenta/correo', [$account, 'emailAction']);
$router->get('/cuenta/correo/confirmar', [$account, 'emailConfirmForm']);
$router->post('/cuenta/correo/confirmar', [$account, 'emailConfirmAction']);
$router->get('/activar', [$auth, 'activateForm']);
$router->post('/activar', [$auth, 'activateAction']);
$router->get('/tienda', [$shop, 'index']);
$router->post('/tienda/comprar', [$shop, 'purchase']);
$router->get('/rifa', [$raffle, 'index']);
$router->post('/rifa/comprar', [$raffle, 'buy']);
$router->get('/canjear', [$redeem, 'index']);
$router->post('/canjear', [$redeem, 'redeem']);
$router->get('/noticias', [$pages, 'news']);
$router->get('/reglas', [$pages, 'rules']);
$router->get('/guias', [$pages, 'guides']);
$router->get('/guias/macros', [$pages, 'macroGuides']);
$router->get('/guias/profesiones', [$pages, 'professionGuides']);
$router->get('/guias/campos-de-batalla', [$pages, 'battlegroundGuides']);
$router->get('/guias/elegir-clase', [$pages, 'chooseClass']);
$router->get('/facciones', [$pages, 'factions']);
$router->get('/ranking', [$pages, 'ranking']);
$router->get('/pvp', [$pages, 'pvp']);
$router->get('/mapa', [$pages, 'worldMap']);
$router->get('/mapa/datos', [$pages, 'worldMapData']);
$router->get('/hermandades', [$pages, 'guilds']);
$router->get('/hermandad', [$pages, 'guild']);
$router->get('/sanciones', [$pages, 'sanctions']);
$router->get('/perfil', [$pages, 'profile']);
$router->get('/armeria', [$armory, 'index']);
$router->get('/logros', [$achievements, 'index']);
$router->get('/calculador-talentos', [$talentCalculator, 'index']);
$router->get('/talentos-populares', [$talentBuilds, 'index']);
$router->get('/talentos-populares/build', [$talentBuilds, 'detail']);
$router->get('/admin/builds', [$talentBuilds, 'admin']);
$router->post('/admin/builds/guardar', [$talentBuilds, 'save']);
$router->post('/admin/builds/eliminar', [$talentBuilds, 'delete']);
$router->get('/calculador-xp', [$xpCalculator, 'index']);
$router->get('/zonas-por-nivel', [$zonesByLevel, 'index']);
$router->get('/barcos-zepelines-portales', [$transportRoutes, 'index']);
$router->get('/profesiones', [$professions, 'index']);
$router->get('/teletransporte', [$teleport, 'index']);
$router->post('/teletransporte/comprar', [$teleport, 'purchase']);

// Ruleta: controladores PHP con vistas MVC y acciones protegidas por CSRF.
$router->get('/ruleta', static function (): void { require __DIR__ . '/ruleta.php'; });
$router->post('/ruleta', static function (): void { require __DIR__ . '/ruleta.php'; });
$router->get('/ruleta-admin', static function (): void { Http::redirect('/admin?tab=ruleta', 302); });
$router->post('/ruleta-admin', static function (): void { Http::redirect('/admin?tab=ruleta', 303); });

// Compatibility for bookmarks and links from the original standalone PHP website.
$legacyPages = [
    '/index.php' => '/', '/cuenta.php' => '/cuenta', '/tienda.php' => '/tienda',
    '/rifa.php' => '/rifa', '/canjear.php' => '/canjear', '/noticias.php' => '/noticias',
    '/reglas.php' => '/reglas', '/guias.php' => '/guias', '/facciones.php' => '/facciones',
    '/ranking.php' => '/ranking', '/sanciones.php' => '/sanciones', '/armeria.php' => '/armeria',
    '/perfil.php' => '/perfil', '/profesiones.php' => '/profesiones', '/teletransporte.php' => '/teletransporte',
];
foreach ($legacyPages as $legacyPath => $newPath) {
    $router->get($legacyPath, static function () use ($newPath): void {
        $query = (string)($_SERVER['QUERY_STRING'] ?? '');
        Http::redirect($newPath . ($query !== '' ? '?' . $query : ''), 302);
    });
}
$legacyAdminTabs = [
    '/admin/index.php' => 'items', '/admin/items.php' => 'items',
    '/admin/noticias.php' => 'noticias', '/admin/reglas.php' => 'reglas',
    '/admin/usuarios.php' => 'usuarios', '/admin/codigos.php' => 'codigos',
    '/admin/rifas.php' => 'rifas',
];
foreach ($legacyAdminTabs as $legacyPath => $tabName) {
    $router->get($legacyPath, static function () use ($tabName): void {
        Http::redirect('/admin?tab=' . rawurlencode($tabName), 302);
    });
}
$router->get('/admin', [$admin, 'index']);
$router->get('/admin/consultas/resumen', [$admin, 'ticketSummaryAction']);
$router->get('/admin/consultas/mapa', [$admin, 'ticketMapAction']);
$router->post('/admin/accion', [$admin, 'action']);
$router->get('/chat-global', [$globalChat, 'index']);
$router->get('/chat-global/datos', [$globalChat, 'data']);
$router->post('/chat-global/anuncio', [$globalChat, 'announce']);
$router->get('/amigos', [$friends, 'index']);
$router->post('/amigos/accion', [$friends, 'action']);
$router->get('/mensajes', [$messages, 'index']);
$router->post('/mensajes/enviar', [$messages, 'send']);
$router->get('/foro', [$forum, 'index']);
$router->get('/foro/seccion', [$forum, 'section']);
$router->get('/foro/tema', [$forum, 'topic']);
$router->get('/foro/crear', [$forum, 'create']);
$router->post('/foro/crear', [$forum, 'create']);
$router->post('/foro/responder', [$forum, 'reply']);
$router->get('/foro/editar', [$forum, 'editTopic']);
$router->post('/foro/editar', [$forum, 'editTopic']);
$router->post('/foro/respuesta/eliminar', [$forum, 'deleteReply']);
$router->post('/foro/moderar', [$forum, 'moderate']);
$router->get('/foro/avatar', [$forum, 'avatar']);
$router->get('/foro/notificaciones', [$forum, 'notifications']);
$router->post('/foro/notificaciones/leer', [$forum, 'markNotificationsRead']);
$router->post('/foro/reaccion', [$forum, 'react']);
$router->get('/foro/usuario', [$forum, 'profile']);
$router->get('/foro/imagen', [$forum, 'image']);
$router->get('/salud', static function (): void {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['application' => 'Yaniel CMS MVC', 'status' => 'ok'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
});

$router->dispatch();
