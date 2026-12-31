<?php
declare(strict_types=1);

namespace Yaniel\Controllers;

use Throwable;
use Yaniel\Core\Auth;
use Yaniel\Core\Csrf;
use Yaniel\Core\Env;
use Yaniel\Core\Flash;
use Yaniel\Core\Guard;
use Yaniel\Core\Http;
use Yaniel\Core\View;
use Yaniel\Services\GlobalChatService;

final class GlobalChatController
{
    public function __construct(
        private readonly GlobalChatService $chat = new GlobalChatService()
    ) {}

    private function canSendAnnouncements(): bool
    {
        if (!Auth::check() || !Auth::isAdmin()) {
            return false;
        }

        $allowedUsername = strtoupper(trim((string) Env::get('GLOBAL_ANNOUNCE_USERNAME', 'YANIEL')));
        return $allowedUsername !== ''
            && strtoupper(trim((string) Auth::username())) === $allowedUsername;
    }

    public function index(): void
    {
        $snapshot = $this->chat->snapshot();

        View::render('global-chat/index', [
            'pageTitle' => 'Chat Global',
            'pageStylesheets' => ['/assets/css/global-chat.css'],
            'pageScripts' => ['/assets/js/global-chat.js'],
            'messages' => $snapshot['messages'],
            'schemaReady' => $snapshot['schemaReady'],
            'bridgeOnline' => $snapshot['bridgeOnline'],
            'canSendAnnouncements' => $this->canSendAnnouncements(),
            'flash' => Flash::take(),
        ]);
    }

    public function data(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('X-Content-Type-Options: nosniff');

        $snapshot = $this->chat->snapshot();
        echo json_encode([
            'ok' => true,
            'schemaReady' => $snapshot['schemaReady'],
            'bridgeOnline' => $snapshot['bridgeOnline'],
            'messages' => array_map(static function (array $message): array {
                return [
                    'id' => (int) ($message['id'] ?? 0),
                    'channelName' => (string) ($message['channel_name'] ?? 'Global'),
                    'characterName' => (string) ($message['character_name'] ?? ''),
                    'message' => (string) ($message['message'] ?? ''),
                    'createdAt' => (string) ($message['created_at'] ?? ''),
                ];
            }, $snapshot['messages']),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    public function announce(): void
    {
        Guard::post();

        if (!$this->canSendAnnouncements()) {
            http_response_code(403);
            View::render('errors/403', ['pageTitle' => 'Acceso denegado']);
            return;
        }

        $message = trim((string) ($_POST['message'] ?? ''));
        if ($message === '' || mb_strlen($message, 'UTF-8') > 240) {
            Flash::set('error', 'Escribe un anuncio de entre 1 y 240 caracteres.');
            Http::redirect('/chat-global');
        }

        try {
            $this->chat->enqueueServerAnnouncement($message, (int) Auth::id());
            Flash::set('success', 'Anuncio añadido a la cola. El servidor lo difundirá en unos instantes.');
        } catch (Throwable $error) {
            error_log('[global-chat:announce] ' . $error->getMessage());
            Flash::set('error', $error instanceof \RuntimeException && !$error instanceof \PDOException
                ? $error->getMessage()
                : 'No se pudo publicar el anuncio. Inténtalo de nuevo.');
        }

        Http::redirect('/chat-global');
    }
}
