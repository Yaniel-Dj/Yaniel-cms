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
            $errorReference = 'MSG-' . strtoupper(substr(bin2hex(random_bytes(5)), 0, 10));
            error_log('[messages:index][' . $errorReference . '] ' . (string) $error);
            http_response_code(503);
            $diagnostic = self::databaseDiagnostic($error);
            $pageError = 'No se pudieron cargar tus mensajes ni la lista de amigos. '
                . $diagnostic
                . ' Verifica que DB_SHOP_DATABASE apunte a la base propia del CMS y que las migraciones 012 y 016 estén aplicadas allí. '
                . 'Referencia: ' . $errorReference . '. El detalle técnico está en storage/logs/app.log.';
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

    /**
     * Translate common MySQL failures into safe guidance without exposing SQL,
     * connection strings, usernames or server paths to the visitor.
     */
    private static function databaseDiagnostic(Throwable $error): string
    {
        $current = $error;
        while ($current !== null) {
            if ($current instanceof \\PDOException) {
                $sqlState = (string) $current->getCode();
                $driverCode = (int) ($current->errorInfo[1] ?? 0);
                return match ($driverCode) {
                    1146 => 'MySQL 1146: falta una tabla requerida. Revisa las migraciones 012 (amistades) y 016 (mensajes).',
                    1054 => 'MySQL 1054: falta una columna. Revisa las migraciones 005–008 de perfiles y 012 de rangos.',
                    1045 => 'MySQL 1045: el usuario de MySQL no tiene acceso a DB_SHOP_DATABASE o las credenciales no son correctas.',
                    1049 => 'MySQL 1049: el nombre configurado en DB_SHOP_DATABASE no existe.',
                    2002, 2003 => 'MySQL no responde en el host y puerto configurados para DB_SHOP_DATABASE.',
                    2006, 2013, 2055 => 'Se perdió la conexión con MySQL mientras se cargaban los mensajes.',
                    default => $sqlState !== ''
                        ? 'Error de base de datos SQLSTATE ' . $sqlState . ($driverCode > 0 ? ' / MySQL ' . $driverCode : '') . '.'
                        : 'La base de datos del CMS rechazó una consulta.',
                };
            }
            $current = $current->getPrevious();
        }

        return 'Se produjo un error de aplicación al preparar la lista de conversaciones.';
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
