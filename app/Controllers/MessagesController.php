<?php
declare(strict_types=1);

namespace Yaniel\Controllers;

use Throwable;
use Yaniel\Core\{Auth, Flash, Guard, Http, LoginThrottle, View};
use Yaniel\Models\{MessagesRepository, SocialRepository};

final class MessagesController
{
    public function index(): void
    {
        Guard::login();

        $accountId = (int) Auth::id();
        $friends = [];
        $selectedFriend = null;
        $conversation = [];
        $unreadMessageCount = 0;
        $pageError = null;

        try {
            $social = new SocialRepository();
            $messages = new MessagesRepository();
            $friends = $social->friendsFor($accountId);
            $friendMap = [];
            foreach ($friends as $friend) {
                $friendMap[(int) $friend['id']] = $friend;
            }

            $selectedId = max(0, (int) ($_GET['id'] ?? 0));
            if ($selectedId > 0) {
                if (!isset($friendMap[$selectedId])) {
                    Flash::set('error', 'Los mensajes privados solo están disponibles entre amigos aceptados.');
                    Http::redirect('/mensajes');
                }
                $selectedFriend = $friendMap[$selectedId];
                $messages->markConversationRead($accountId, $selectedId);
                $conversation = $messages->conversation($accountId, $selectedId);
            }

            $summaries = $messages->summariesFor($accountId, array_keys($friendMap));
            foreach ($friends as &$friend) {
                $summary = $summaries[(int) $friend['id']] ?? ['last_message' => null, 'unread_count' => 0];
                $friend['last_message'] = $summary['last_message'];
                $friend['unread_count'] = (int) $summary['unread_count'];
            }
            unset($friend);

            usort($friends, static function (array $left, array $right): int {
                $leftId = (int) ($left['last_message']['id'] ?? 0);
                $rightId = (int) ($right['last_message']['id'] ?? 0);
                return $rightId <=> $leftId;
            });
            $unreadMessageCount = $messages->unreadCount($accountId);
        } catch (Throwable $error) {
            error_log('[messages:index] ' . $error);
            http_response_code(503);
            $pageError = 'No se pudieron cargar tus mensajes ni la lista de amigos. Comprueba que las migraciones 012 (amistades y rangos) y 016 (mensajes privados) estén aplicadas en la base de datos de la tienda. El detalle técnico quedó guardado en storage/logs/app.log.';
            $friends = [];
            $selectedFriend = null;
            $conversation = [];
            $unreadMessageCount = 0;
        }

        View::render('social/messages', [
            'pageTitle' => 'Mensajes privados',
            'pageStylesheets' => ['/assets/css/social-messages.css'],
            'friends' => $friends,
            'selectedFriend' => $selectedFriend,
            'conversation' => $conversation,
            'currentAccountId' => $accountId,
            'unreadMessageCount' => $unreadMessageCount,
            'pageError' => $pageError,
            'flash' => Flash::take(),
        ]);
    }

    public function send(): void
    {
        Guard::login();
        Guard::post();

        $accountId = (int) Auth::id();
        $friendId = max(0, (int) ($_POST['recipient_id'] ?? 0));
        $body = trim((string) ($_POST['body'] ?? ''));

        try {
            if (!LoginThrottle::hit('private-message|' . $accountId, 20, 60)) {
                throw new \RuntimeException('Has enviado demasiados mensajes. Espera un minuto antes de volver a intentarlo.');
            }
            (new MessagesRepository())->send($accountId, $friendId, $body);
            Flash::set('success', 'Mensaje enviado.');
        } catch (Throwable $error) {
            error_log('[messages:send] ' . $error->getMessage());
            Flash::set('error', $error instanceof \RuntimeException && !$error instanceof \PDOException
                ? $error->getMessage()
                : 'No se pudo enviar el mensaje. Inténtalo de nuevo.');
        }

        Http::redirect('/mensajes?id=' . $friendId);
    }
}
