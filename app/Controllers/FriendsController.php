<?php
declare(strict_types=1);

namespace Yaniel\\Controllers;

use Throwable;
use Yaniel\\Core\\{Auth, Flash, Guard, Http, View};
use Yaniel\\Models\\SocialRepository;

final class FriendsController
{
    public function index(): void
    {
        Guard::login();

        $accountId = (int) Auth::id();
        $term = trim((string) ($_GET['buscar'] ?? ''));
        $friends = [];
        $incoming = [];
        $results = [];
        $pageError = null;

        try {
            $repository = new SocialRepository();
            $friends = $repository->friendsFor($accountId);
            $incoming = $repository->incomingFor($accountId);
            $results = $term !== '' ? $repository->search($term, $accountId) : [];
        } catch (Throwable $error) {
            error_log('[friends:index] ' . $error);
            http_response_code(503);
            $pageError = 'No se pudo cargar tu lista de amigos. Comprueba que las migraciones 012 (amistades y rangos) y 005–008 (perfiles) estén aplicadas en la base de datos de la tienda. El detalle técnico quedó guardado en storage/logs/app.log.';
            $friends = [];
            $incoming = [];
            $results = [];
        }

        View::render('social/friends', [
            'pageTitle' => 'Amigos',
            'pageStylesheets' => ['/assets/css/social-friends.css'],
            'friends' => $friends,
            'incoming' => $incoming,
            'results' => $results,
            'search' => $term,
            'pageError' => $pageError,
            'flash' => Flash::take(),
        ]);
    }

    public function action(): void
    {
        Guard::login();
        Guard::post();

        $accountId = (int) Auth::id();
        $target = max(0, (int) ($_POST['friend_id'] ?? 0));
        $action = (string) ($_POST['social_action'] ?? '');

        try {
            $repository = new SocialRepository();
            if ($action === 'add') {
                $repository->send($accountId, $target);
                $message = 'Solicitud de amistad enviada.';
            } elseif ($action === 'accept') {
                $repository->accept($accountId, $target);
                $message = 'Ahora son amigos.';
            } elseif ($action === 'reject') {
                $repository->reject($accountId, $target);
                $message = 'Solicitud rechazada.';
            } elseif ($action === 'remove') {
                $repository->remove($accountId, $target);
                $message = 'Amistad eliminada.';
            } else {
                throw new \\RuntimeException('Acción no válida.');
            }
            Flash::set('success', $message);
        } catch (Throwable $error) {
            error_log('[friends:action] ' . $error->getMessage());
            Flash::set('error', $error instanceof \\RuntimeException && !$error instanceof \\PDOException
                ? $error->getMessage()
                : 'No se pudo completar la acción. Inténtalo de nuevo.');
        }

        Http::redirect('/amigos');
    }
}
