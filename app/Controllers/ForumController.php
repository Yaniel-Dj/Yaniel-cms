<?php
declare(strict_types=1);

namespace Yaniel\Controllers;

use Throwable;
use Yaniel\Core\{Auth, Csrf, Flash, Guard, Http, LoginThrottle, View};
use Yaniel\Models\{AccountProfileRepository, AccountRepository, ForumRepository, SocialRepository};
use Yaniel\Services\{ForumImageService, ProfileAvatarCatalog};

final class ForumController
{
    private const TOPICS_PER_PAGE = 20;
    private const REPLIES_PER_PAGE = 30;

    public function index(): void
    {
        $forum = new ForumRepository();
        $gmLevel = $this->currentGmLevel();
        $categories = $forum->categories();
        $sections = [];
        $authorIds = [];

        foreach ($categories as $category) {
            $categorySections = $forum->sectionsForCategory((int) $category['id']);
            $categorySections = array_values(array_filter(
                $categorySections,
                static fn(array $section): bool => (int) $section['min_gm_level'] <= $gmLevel
            ));
            foreach ($categorySections as $section) {
                if (!empty($section['last_activity']['author_account_id'])) {
                    $authorIds[] = (int) $section['last_activity']['author_account_id'];
                }
            }
            $sections[(int) $category['id']] = $categorySections;
        }

        $authors = $forum->authors($authorIds);
        View::render('forum/index', [
            'pageTitle' => 'Foro',
            'pageStylesheets' => ['/assets/css/forum.css'],
            'categories' => $categories,
            'sections' => $sections,
            'authors' => $authors,
            'stats' => $forum->stats(),
            'unreadNotificationCount' => Auth::check() ? $forum->unreadNotificationCount((int) Auth::id()) : 0,
            'flash' => Flash::take(),
        ]);
    }

    public function section(): void
    {
        $forum = new ForumRepository();
        $sectionId = max(0, (int) ($_GET['id'] ?? 0));
        $section = $forum->section($sectionId);
        if ($section === null) {
            $this->notFound();
            return;
        }

        $gmLevel = $this->currentGmLevel();
        if ($gmLevel < (int) $section['min_gm_level']) {
            $this->forbidden();
            return;
        }

        $page = max(1, (int) ($_GET['pagina'] ?? 1));
        $totalTopics = $forum->countTopics($sectionId);
        $pages = max(1, (int) ceil($totalTopics / self::TOPICS_PER_PAGE));
        $page = min($page, $pages);
        $topics = $forum->topics($sectionId, self::TOPICS_PER_PAGE, ($page - 1) * self::TOPICS_PER_PAGE);
        $authorIds = [];
        foreach ($topics as $topic) {
            $authorIds[] = (int) $topic['author_account_id'];
            $authorIds[] = (int) $topic['last_author_account_id'];
        }

        View::render('forum/section', [
            'pageTitle' => (string) $section['name'],
            'pageStylesheets' => ['/assets/css/forum.css'],
            'section' => $section,
            'topics' => $topics,
            'authors' => $forum->authors($authorIds),
            'currentPage' => $page,
            'totalPages' => $pages,
            'canCreateTopic' => $gmLevel >= (int) $section['topic_gm_level'],
            'unreadNotificationCount' => Auth::check() ? $forum->unreadNotificationCount((int) Auth::id()) : 0,
            'flash' => Flash::take(),
        ]);
    }

    public function topic(): void
    {
        header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');

        $forum = new ForumRepository();
        $topicId = max(0, (int) ($_GET['id'] ?? 0));
        $topic = $forum->topic($topicId);
        if ($topic === null) {
            $this->notFound();
            return;
        }

        $gmLevel = $this->currentGmLevel();
        if ($gmLevel < (int) $topic['min_gm_level']) {
            $this->forbidden();
            return;
        }

        $page = max(1, (int) ($_GET['pagina'] ?? 1));
        $totalReplies = $forum->countReplies($topicId);
        $pages = max(1, (int) ceil($totalReplies / self::REPLIES_PER_PAGE));
        $page = min($page, $pages);
        $replies = $forum->replies($topicId, self::REPLIES_PER_PAGE, ($page - 1) * self::REPLIES_PER_PAGE);
        $authorIds = [(int) $topic['author_account_id']];
        foreach ($replies as $reply) {
            $authorIds[] = (int) $reply['author_account_id'];
        }
        $authors = $forum->authors($authorIds);
        $currentAccountId = (int) (Auth::id() ?? 0);
        $attachmentRows = $forum->attachmentsForTopic($topicId);
        $attachmentsByTarget = ['topic' => [], 'reply' => []];
        foreach ($attachmentRows as $attachment) {
            $type = (string) $attachment['target_type'];
            $targetId = (int) $attachment['target_id'];
            $attachmentsByTarget[$type][$targetId][] = $attachment;
        }
        $topicReactionRows = $forum->reactionSummaries('topic', [$topicId], $currentAccountId);
        $replyReactionRows = $forum->reactionSummaries('reply', array_column($replies, 'id'), $currentAccountId);
        $replyPermissions = [];
        foreach ($replies as $reply) {
            $replyDate = strtotime((string) $reply['created_at']) ?: 0;
            $replyPermissions[(int) $reply['id']] = $gmLevel > 0
                || ((int) $reply['author_account_id'] === $currentAccountId && time() <= $replyDate + 1800);
        }

        View::render('forum/topic', [
            'pageTitle' => (string) $topic['title'],
            'pageStylesheets' => ['/assets/css/forum.css'],
            'topic' => $topic,
            'replies' => $replies,
            'authors' => $authors,
            'currentPage' => $page,
            'totalPages' => $pages,
            'totalReplies' => $totalReplies,
            'attachmentsByTarget' => $attachmentsByTarget,
            'topicReaction' => $topicReactionRows[$topicId] ?? ['count' => 0, 'reacted' => false],
            'replyReactions' => $replyReactionRows,
            'unreadNotificationCount' => Auth::check() ? $forum->unreadNotificationCount((int) Auth::id()) : 0,
            'canReply' => Auth::check() && $gmLevel >= (int) $topic['reply_gm_level'] && (int) $topic['is_locked'] === 0,
            'canEditTopic' => Auth::check()
                && ((int) $topic['author_account_id'] === $currentAccountId || $gmLevel > 0)
                && ((int) $topic['is_locked'] === 0 || $gmLevel > 0),
            'replyPermissions' => $replyPermissions,
            'isModerator' => $gmLevel >= 2,
            'flash' => Flash::take(),
        ]);
    }

    public function create(): void
    {
        Guard::login();
        $forum = new ForumRepository();
        $sectionId = max(0, (int) ($_GET['id'] ?? $_POST['forum_id'] ?? 0));
        $section = $forum->section($sectionId);
        if ($section === null) {
            $this->notFound();
            return;
        }

        $gmLevel = $this->currentGmLevel();
        if ($gmLevel < (int) $section['min_gm_level'] || $gmLevel < (int) $section['topic_gm_level']) {
            $this->forbidden();
            return;
        }

        if (Http::isPost()) {
            Guard::post();
            $title = trim((string) ($_POST['title'] ?? ''));
            $content = $this->cleanText((string) ($_POST['content'] ?? ''));
            if (mb_strlen($title, 'UTF-8') < 5 || mb_strlen($title, 'UTF-8') > 120) {
                Flash::set('error', 'El título debe tener entre 5 y 120 caracteres.');
                Http::redirect('/foro/crear?id=' . $sectionId);
            }
            if (!$this->validContent($content, 20, 12000)) {
                Flash::set('error', 'La publicación debe tener entre 20 y 12 000 caracteres.');
                Http::redirect('/foro/crear?id=' . $sectionId);
            }

            if (!LoginThrottle::hit('forum-topic|' . (int) Auth::id(), 3, 300)) {
                Flash::set('error', 'Has publicado demasiados temas. Espera unos minutos antes de intentarlo de nuevo.');
                Http::redirect('/foro/crear?id=' . $sectionId);
            }

            $stored = [];
            try {
                $stored = ForumImageService::storeUploads($_FILES['images'] ?? []);
                $topicId = $forum->createTopic($sectionId, (int) Auth::id(), $title, $content, $stored);
                Flash::set('success', 'Tu tema se ha publicado correctamente.');
                Http::redirect('/foro/tema?id=' . $topicId);
            } catch (Throwable $error) {
                ForumImageService::deleteStored($stored);
                error_log('[forum:create] ' . $error->getMessage());
                Flash::set('error', $error instanceof \RuntimeException && !$error instanceof \PDOException
                    ? $error->getMessage()
                    : 'No se pudo publicar el tema. Inténtalo de nuevo.');
                Http::redirect('/foro/crear?id=' . $sectionId);
            }
        }

        View::render('forum/new-topic', [
            'pageTitle' => 'Crear tema · ' . $section['name'],
            'pageStylesheets' => ['/assets/css/forum.css'],
            'section' => $section,
            'unreadNotificationCount' => $forum->unreadNotificationCount((int) Auth::id()),
            'flash' => Flash::take(),
        ]);
    }

    public function reply(): void
    {
        Guard::login();
        Guard::post();

        $forum = new ForumRepository();
        $topicId = max(0, (int) ($_POST['topic_id'] ?? 0));
        $topic = $forum->topic($topicId);
        if ($topic === null) {
            $this->notFound();
            return;
        }

        $gmLevel = $this->currentGmLevel();
        if ($gmLevel < (int) $topic['min_gm_level'] || $gmLevel < (int) $topic['reply_gm_level']) {
            $this->forbidden();
            return;
        }

        $content = $this->cleanText((string) ($_POST['content'] ?? ''));
        if (!$this->validContent($content, 2, 6000)) {
            Flash::set('error', 'La respuesta debe tener entre 2 y 6 000 caracteres.');
            Http::redirect('/foro/tema?id=' . $topicId);
        }

        if (!LoginThrottle::hit('forum-reply|' . (int) Auth::id(), 8, 300)) {
            Flash::set('error', 'Has publicado demasiadas respuestas. Espera unos minutos antes de intentarlo de nuevo.');
            Http::redirect('/foro/tema?id=' . $topicId);
        }

        $stored = [];
        try {
            $stored = ForumImageService::storeUploads($_FILES['images'] ?? []);
            $forum->addReply($topicId, (int) Auth::id(), $content, $stored);
            Flash::set('success', 'Tu respuesta se ha publicado.');
        } catch (Throwable $error) {
            ForumImageService::deleteStored($stored);
            error_log('[forum:reply] ' . $error->getMessage());
            Flash::set('error', $error instanceof \RuntimeException && !$error instanceof \PDOException
                ? $error->getMessage()
                : 'No se pudo publicar la respuesta. Inténtalo de nuevo.');
        }
        Http::redirect('/foro/tema?id=' . $topicId);
    }

    public function editTopic(): void
    {
        Guard::login();
        $forum = new ForumRepository();
        $topicId = max(0, (int) ($_GET['id'] ?? $_POST['topic_id'] ?? 0));
        $topic = $forum->topic($topicId);
        if ($topic === null) {
            $this->notFound();
            return;
        }

        $gmLevel = $this->currentGmLevel();
        $accountId = (int) Auth::id();
        if ($accountId !== (int) $topic['author_account_id'] && $gmLevel < 1) {
            $this->forbidden();
            return;
        }
        if ((int) $topic['is_locked'] === 1 && $gmLevel < 1) {
            $this->forbidden();
            return;
        }

        if (Http::isPost()) {
            Guard::post();
            $title = trim((string) ($_POST['title'] ?? ''));
            $content = $this->cleanText((string) ($_POST['content'] ?? ''));
            if (mb_strlen($title, 'UTF-8') < 5 || mb_strlen($title, 'UTF-8') > 120
                || !$this->validContent($content, 20, 12000)) {
                Flash::set('error', 'Revisa el título y el contenido. El título admite 5–120 caracteres y el texto 20–12 000.');
                Http::redirect('/foro/editar?id=' . $topicId);
            }
            $forum->updateTopic($topicId, $title, $content);
            Flash::set('success', 'El tema se ha actualizado.');
            Http::redirect('/foro/tema?id=' . $topicId);
        }

        View::render('forum/edit-topic', [
            'pageTitle' => 'Editar tema',
            'pageStylesheets' => ['/assets/css/forum.css'],
            'topic' => $topic,
            'flash' => Flash::take(),
        ]);
    }

    public function deleteReply(): void
    {
        Guard::login();
        Guard::post();

        $forum = new ForumRepository();
        $replyId = max(0, (int) ($_POST['reply_id'] ?? 0));
        $reply = $forum->reply($replyId);
        if ($reply === null) {
            $this->notFound();
            return;
        }
        $gmLevel = $this->currentGmLevel();
        $createdAt = strtotime((string) $reply['created_at']) ?: 0;
        $isOwnerInWindow = (int) $reply['author_account_id'] === (int) Auth::id()
            && time() <= $createdAt + 1800;
        if ($gmLevel < 1 && !$isOwnerInWindow) {
            $this->forbidden();
            return;
        }

        $attachments = $forum->attachmentsForTarget('reply', $replyId);
        $forum->deleteReply($replyId);
        ForumImageService::deleteStored($attachments);
        Flash::set('success', 'La respuesta se ha eliminado.');
        Http::redirect('/foro/tema?id=' . (int) $reply['topic_id']);
    }

    public function moderate(): void
    {
        Guard::login();
        Guard::post();

        $forum = new ForumRepository();
        $topicId = max(0, (int) ($_POST['topic_id'] ?? 0));
        $topic = $forum->topic($topicId);
        if ($topic === null) {
            $this->notFound();
            return;
        }
        if ($this->currentGmLevel() < 2) {
            $this->forbidden();
            return;
        }

        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'delete') {
            $attachments = $forum->attachmentsForTopic($topicId);
            $forum->deleteTopic($topicId);
            ForumImageService::deleteStored($attachments);
            Flash::set('success', 'El tema y sus respuestas se han eliminado.');
            Http::redirect('/foro/seccion?id=' . (int) $topic['forum_id']);
        }
        if (!in_array($action, ['pin', 'lock'], true)) {
            Flash::set('error', 'La acción de moderación no es válida.');
            Http::redirect('/foro/tema?id=' . $topicId);
        }

        $current = $action === 'pin' ? (int) $topic['is_pinned'] : (int) $topic['is_locked'];
        $forum->moderateTopic($topicId, $action, $current !== 1);
        Flash::set('success', $action === 'pin'
            ? ($current === 1 ? 'El tema ya no está fijado.' : 'El tema se ha fijado.')
            : ($current === 1 ? 'El tema se ha reabierto.' : 'El tema se ha cerrado.'));
        Http::redirect('/foro/tema?id=' . $topicId);
    }

    public function notifications(): void
    {
        Guard::login();
        $forum = new ForumRepository();
        $notifications = $forum->notificationsForAccount((int) Auth::id());
        $actorIds = array_map(static fn(array $item): int => (int) $item['actor_account_id'], $notifications);
        View::render('forum/notifications', [
            'pageTitle' => 'Notificaciones del foro',
            'pageStylesheets' => ['/assets/css/forum.css'],
            'notifications' => $notifications,
            'authors' => $forum->authors($actorIds),
            'unreadNotificationCount' => $forum->unreadNotificationCount((int) Auth::id()),
            'flash' => Flash::take(),
        ]);
    }

    public function markNotificationsRead(): void
    {
        Guard::login();
        Guard::post();
        (new ForumRepository())->markNotificationsRead((int) Auth::id());
        Flash::set('success', 'Has marcado tus notificaciones como leídas.');
        Http::redirect('/foro/notificaciones');
    }

    public function react(): void
    {
        Guard::login();
        Guard::post();
        $entityType = (string) ($_POST['entity_type'] ?? '');
        $entityId = max(0, (int) ($_POST['entity_id'] ?? 0));
        try {
            $result = (new ForumRepository())->toggleReaction($entityType, $entityId, (int) Auth::id());
            Flash::set('success', $result['reacted'] ? 'Has reaccionado a la publicación.' : 'Has retirado tu reacción.');
            Http::redirect('/foro/tema?id=' . (int) $result['topic_id']);
        } catch (Throwable $error) {
            error_log('[forum:reaction] ' . $error->getMessage());
            Flash::set('error', $error instanceof \RuntimeException && !$error instanceof \PDOException
                ? $error->getMessage()
                : 'No se pudo guardar la reacción. Inténtalo de nuevo.');
            Http::redirect('/foro');
        }
    }

    public function profile(): void
    {
        header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');

        $accountId = max(0, (int) ($_GET['id'] ?? 0));
        $forum = new ForumRepository();
        $profile = $accountId > 0 ? $forum->profileSummary($accountId) : null;
        if ($profile === null) {
            $this->notFound();
            return;
        }

        $currentAccountId = (int) (Auth::id() ?? 0);
        $relationshipStatus = 'guest';
        if ($currentAccountId > 0) {
            try {
                $relationshipStatus = (new SocialRepository())->relationshipStatus($currentAccountId, $accountId);
            } catch (Throwable $error) {
                error_log('[forum:profile-relationship] ' . $error->getMessage());
            }
        }

        View::render('forum/profile', [
            'pageTitle' => 'Perfil del foro · ' . $profile['author']['name'],
            'pageStylesheets' => ['/assets/css/forum.css'],
            'profile' => $profile,
            'currentAccountId' => $currentAccountId,
            'relationshipStatus' => $relationshipStatus,
            'unreadNotificationCount' => Auth::check() ? $forum->unreadNotificationCount((int) Auth::id()) : 0,
            'flash' => Flash::take(),
        ]);
    }

    public function image(): void
    {
        $attachmentId = max(0, (int) ($_GET['id'] ?? 0));
        $forum = new ForumRepository();
        $attachment = $attachmentId > 0 ? $forum->attachmentById($attachmentId) : null;
        if ($attachment === null) {
            http_response_code(404);
            exit;
        }

        $topic = $forum->topic((int) ($attachment['topic_id'] ?? 0));
        if ($topic === null) {
            http_response_code(404);
            exit;
        }
        if ($this->currentGmLevel() < (int) $topic['min_gm_level']) {
            http_response_code(403);
            exit;
        }

        $path = ForumImageService::path((string) $attachment['filename']);
        if ($path === null) {
            http_response_code(404);
            exit;
        }

        // El tipo MIME se obtiene del archivo real, no del valor histórico guardado
        // en la tabla. Así no se rompen adjuntos válidos por metadatos antiguos.
        $this->streamForumImage($path, 'imagen-adjunta', 86400, [
            'image/jpeg', 'image/png', 'image/gif', 'image/webp',
        ]);
    }

    public function avatar(): void
    {
        $accountId = max(0, (int) ($_GET['id'] ?? 0));
        if ($accountId <= 0) {
            http_response_code(404);
            exit;
        }

        try {
            // Las fotos de perfil guardadas son públicas dentro del foro.
            // La visualización no depende de la sesión ni del nivel GM del visitante.
            $storedAvatar = (new AccountProfileRepository())->avatarFor($accountId);
            if (!ProfileAvatarCatalog::isUploadedFilename($storedAvatar)) {
                http_response_code(404);
                exit;
            }

            $path = YANIEL_ROOT . '/uploads/perfiles/' . $storedAvatar;
            // Se permite GIF/WebP animado: se envían los bytes originales, sin GD
            // ni conversión a JPEG que pudiera eliminar los fotogramas.
            $this->streamForumImage($path, 'avatar', 300, [
                'image/jpeg', 'image/gif', 'image/webp',
            ]);
        } catch (Throwable $error) {
            error_log('[forum:avatar] ' . $error->getMessage());
            http_response_code(404);
            exit;
        }
    }

    /**
     * Serves a validated local image without altering it.
     *
     * Fileinfo is preferred, with getimagesize as a compatibility fallback for
     * hosts that report a generic MIME type for an otherwise valid image.
     * The database MIME value and filename extension are not used as the
     * authority for the response Content-Type.
     */
    private function streamForumImage(string $path, string $baseName, int $maxAge, array $allowedMimes): void
    {
        clearstatcache(true, $path);
        if (!is_file($path) || !is_readable($path)) {
            error_log('[forum:image] Missing or unreadable attachment file: ' . basename($path));
            http_response_code(404);
            exit;
        }

        $size = filesize($path);
        if (!is_int($size) || $size < 1) {
            http_response_code(404);
            exit;
        }

        $mime = $this->detectForumImageMime($path);
        if ($mime === null || !in_array($mime, $allowedMimes, true)) {
            http_response_code(404);
            exit;
        }

        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
        ];
        $lastModified = filemtime($path);
        header('Content-Type: ' . $mime);
        header('Content-Disposition: inline; filename="' . $baseName . '.' . ($extensions[$mime] ?? 'img') . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: public, max-age=' . max(0, $maxAge) . ', must-revalidate');
        if (is_int($lastModified) && $lastModified > 0) {
            header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $lastModified) . ' GMT');
        }
        header('Content-Length: ' . (string) $size);
        readfile($path);
        exit;
    }

    private function detectForumImageMime(string $path): ?string
    {
        $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

        if (extension_loaded('fileinfo')) {
            try {
                $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
                if (is_string($mime) && in_array($mime, $allowed, true)) {
                    return $mime;
                }
            } catch (Throwable $error) {
                error_log('[forum:image-mime:fileinfo] ' . $error->getMessage());
            }
        }

        if (function_exists('getimagesize')) {
            $info = @getimagesize($path);
            $mime = is_array($info) ? (string) ($info['mime'] ?? '') : '';
            if (in_array($mime, $allowed, true)) {
                return $mime;
            }
        }

        return null;
    }

    private function currentGmLevel(): int
    {
        if (!Auth::check()) {
            return 0;
        }
        try {
            return (new AccountRepository())->gmLevel((int) Auth::id());
        } catch (Throwable $error) {
            return Auth::isAdmin() ? 4 : 0;
        }
    }

    private function cleanText(string $value): string
    {
        $value = str_replace(["\r\n", "\r"], "\n", trim($value));
        return preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', $value) === 1 ? '' : $value;
    }

    private function validContent(string $content, int $minimum, int $maximum): bool
    {
        $length = mb_strlen($content, 'UTF-8');
        return $content !== '' && $length >= $minimum && $length <= $maximum;
    }

    private function notFound(): void
    {
        http_response_code(404);
        View::render('errors/404', ['pageTitle' => 'Tema o sección no encontrada']);
    }

    private function forbidden(): void
    {
        http_response_code(403);
        View::render('errors/403', ['pageTitle' => 'Acceso denegado']);
    }
}
