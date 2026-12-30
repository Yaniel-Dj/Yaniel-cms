<?php
declare(strict_types=1);

namespace Yaniel\Models;

use PDO;
use Yaniel\Core\Database;
use Yaniel\Services\ProfileAvatarCatalog;

final class ForumRepository
{
    private PDO $pdo;
    private array $authorCache = [];
    private AccountRepository $accounts;
    private AccountProfileRepository $profiles;

    public function __construct()
    {
        $this->pdo = Database::connection('shop');
        $this->accounts = new AccountRepository();
        $this->profiles = new AccountProfileRepository();
    }

    public function categories(): array
    {
        return $this->pdo->query(
            'SELECT id, slug, name, description
             FROM web_forum_categories
             WHERE is_active = 1
             ORDER BY sort_order ASC, id ASC'
        )->fetchAll();
    }

    public function sectionsForCategory(int $categoryId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, category_id, slug, name, description, min_gm_level, topic_gm_level, reply_gm_level
             FROM web_forums
             WHERE category_id = ? AND is_active = 1
             ORDER BY sort_order ASC, id ASC'
        );
        $statement->execute([$categoryId]);
        $sections = $statement->fetchAll();

        foreach ($sections as &$section) {
            $section['topic_count'] = $this->countTopics((int) $section['id']);
            $section['reply_count'] = $this->countRepliesInSection((int) $section['id']);
            $section['last_activity'] = $this->lastActivityForSection((int) $section['id']);
        }
        unset($section);

        return $sections;
    }

    public function section(int $sectionId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT f.id, f.category_id, f.slug, f.name, f.description,
                    f.min_gm_level, f.topic_gm_level, f.reply_gm_level,
                    c.name AS category_name, c.slug AS category_slug
             FROM web_forums f
             INNER JOIN web_forum_categories c ON c.id = f.category_id
             WHERE f.id = ? AND f.is_active = 1 AND c.is_active = 1
             LIMIT 1'
        );
        $statement->execute([$sectionId]);
        $section = $statement->fetch();

        return is_array($section) ? $section : null;
    }

    public function topics(int $sectionId, int $limit, int $offset): array
    {
        $limit = max(1, min(50, $limit));
        $offset = max(0, $offset);
        $statement = $this->pdo->prepare(
            'SELECT t.id, t.forum_id, t.author_account_id, t.title, t.content,
                    t.is_pinned, t.is_locked, t.created_at, t.updated_at,
                    (SELECT COUNT(*) FROM web_forum_replies r WHERE r.topic_id = t.id) AS replies_count,
                    COALESCE(
                        (SELECT MAX(r.created_at) FROM web_forum_replies r WHERE r.topic_id = t.id),
                        t.updated_at, t.created_at
                    ) AS last_activity_at,
                    COALESCE(
                        (SELECT r.author_account_id FROM web_forum_replies r
                         WHERE r.topic_id = t.id ORDER BY r.created_at DESC, r.id DESC LIMIT 1),
                        t.author_account_id
                    ) AS last_author_account_id
             FROM web_forum_topics t
             WHERE t.forum_id = ?
             ORDER BY t.is_pinned DESC, last_activity_at DESC, t.id DESC
             LIMIT ? OFFSET ?'
        );
        $statement->bindValue(1, $sectionId, PDO::PARAM_INT);
        $statement->bindValue(2, $limit, PDO::PARAM_INT);
        $statement->bindValue(3, $offset, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function countTopics(int $sectionId): int
    {
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM web_forum_topics WHERE forum_id = ?');
        $statement->execute([$sectionId]);
        return (int) $statement->fetchColumn();
    }

    public function topic(int $topicId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT t.id, t.forum_id, t.author_account_id, t.title, t.content,
                    t.is_pinned, t.is_locked, t.created_at, t.updated_at,
                    f.name AS forum_name, f.slug AS forum_slug,
                    f.min_gm_level, f.topic_gm_level, f.reply_gm_level,
                    c.name AS category_name
             FROM web_forum_topics t
             INNER JOIN web_forums f ON f.id = t.forum_id
             INNER JOIN web_forum_categories c ON c.id = f.category_id
             WHERE t.id = ? AND f.is_active = 1 AND c.is_active = 1
             LIMIT 1'
        );
        $statement->execute([$topicId]);
        $topic = $statement->fetch();

        return is_array($topic) ? $topic : null;
    }

    public function replies(int $topicId, int $limit, int $offset): array
    {
        $limit = max(1, min(50, $limit));
        $offset = max(0, $offset);
        $statement = $this->pdo->prepare(
            'SELECT id, topic_id, author_account_id, content, created_at, updated_at
             FROM web_forum_replies
             WHERE topic_id = ?
             ORDER BY created_at ASC, id ASC
             LIMIT ? OFFSET ?'
        );
        $statement->bindValue(1, $topicId, PDO::PARAM_INT);
        $statement->bindValue(2, $limit, PDO::PARAM_INT);
        $statement->bindValue(3, $offset, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function countReplies(int $topicId): int
    {
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM web_forum_replies WHERE topic_id = ?');
        $statement->execute([$topicId]);
        return (int) $statement->fetchColumn();
    }

    public function reply(int $replyId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, topic_id, author_account_id, created_at
             FROM web_forum_replies WHERE id = ? LIMIT 1'
        );
        $statement->execute([$replyId]);
        $reply = $statement->fetch();

        return is_array($reply) ? $reply : null;
    }

    public function createTopic(int $sectionId, int $authorId, string $title, string $content): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO web_forum_topics (forum_id, author_account_id, title, content)
             VALUES (?, ?, ?, ?)'
        );
        $statement->execute([$sectionId, $authorId, $title, $content]);

        return (int) $this->pdo->lastInsertId();
    }

    public function addReply(int $topicId, int $authorId, string $content): void
    {
        $this->pdo->beginTransaction();
        try {
            $lock = $this->pdo->prepare('SELECT is_locked FROM web_forum_topics WHERE id = ? FOR UPDATE');
            $lock->execute([$topicId]);
            $isLocked = $lock->fetchColumn();
            if ($isLocked === false) {
                throw new \RuntimeException('El tema ya no existe.');
            }
            if ((int) $isLocked === 1) {
                throw new \RuntimeException('Este tema está cerrado y no admite nuevas respuestas.');
            }

            $insert = $this->pdo->prepare(
                'INSERT INTO web_forum_replies (topic_id, author_account_id, content) VALUES (?, ?, ?)'
            );
            $insert->execute([$topicId, $authorId, $content]);

            $update = $this->pdo->prepare('UPDATE web_forum_topics SET updated_at = NOW() WHERE id = ?');
            $update->execute([$topicId]);
            $this->pdo->commit();
        } catch (\Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    public function updateTopic(int $topicId, string $title, string $content): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE web_forum_topics SET title = ?, content = ?, updated_at = NOW() WHERE id = ?'
        );
        $statement->execute([$title, $content, $topicId]);
    }

    public function deleteReply(int $replyId): void
    {
        $statement = $this->pdo->prepare('DELETE FROM web_forum_replies WHERE id = ?');
        $statement->execute([$replyId]);
    }

    public function moderateTopic(int $topicId, string $action, bool $enabled): void
    {
        $column = match ($action) {
            'pin' => 'is_pinned',
            'lock' => 'is_locked',
            default => throw new \InvalidArgumentException('Acción de moderación no válida.'),
        };
        $statement = $this->pdo->prepare("UPDATE web_forum_topics SET {$column} = ?, updated_at = NOW() WHERE id = ?");
        $statement->execute([$enabled ? 1 : 0, $topicId]);
    }

    public function deleteTopic(int $topicId): void
    {
        $statement = $this->pdo->prepare('DELETE FROM web_forum_topics WHERE id = ?');
        $statement->execute([$topicId]);
    }

    public function stats(): array
    {
        return [
            'topics' => (int) $this->pdo->query('SELECT COUNT(*) FROM web_forum_topics')->fetchColumn(),
            'replies' => (int) $this->pdo->query('SELECT COUNT(*) FROM web_forum_replies')->fetchColumn(),
            'members' => (int) $this->pdo->query('SELECT COUNT(DISTINCT author_account_id) FROM (SELECT author_account_id FROM web_forum_topics UNION SELECT author_account_id FROM web_forum_replies) forum_authors')->fetchColumn(),
        ];
    }

    public function authors(array $accountIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $accountIds), static fn(int $id): bool => $id > 0)));
        foreach ($ids as $id) {
            if (!isset($this->authorCache[$id])) {
                $this->authorCache[$id] = $this->author($id);
            }
        }

        return array_intersect_key($this->authorCache, array_fill_keys($ids, true));
    }

    private function author(int $accountId): array
    {
        $account = [];
        $displayName = 'Jugador #' . $accountId;
        $gmLevel = 0;
        $avatarUrl = '/assets/images/profiles/' . ProfileAvatarCatalog::DEFAULT_FILENAME;

        try {
            $account = $this->accounts->findById($accountId) ?? [];
            $displayName = (string) ($this->profiles->displayNameFor($accountId) ?? $account['username'] ?? $displayName);
            $gmLevel = $this->accounts->gmLevel($accountId);
            $storedAvatar = $this->profiles->avatarFor($accountId);

            $preset = ProfileAvatarCatalog::filenameFromStored($storedAvatar);
            if ($preset !== null && is_file(YANIEL_ROOT . '/assets/images/profiles/' . $preset)) {
                $avatarUrl = '/assets/images/profiles/' . rawurlencode($preset);
            } elseif ($gmLevel >= 3 && ProfileAvatarCatalog::isUploadedFilename($storedAvatar)) {
                $avatarUrl = '/foro/avatar?id=' . $accountId;
            }
        } catch (\Throwable $error) {
            error_log('[forum:author:' . $accountId . '] ' . $error->getMessage());
        }

        return [
            'id' => $accountId,
            'name' => $displayName,
            'gm_level' => $gmLevel,
            'is_staff' => $gmLevel > 0,
            'avatar_url' => $avatarUrl,
        ];
    }

    private function countRepliesInSection(int $sectionId): int
    {
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) FROM web_forum_replies r
             INNER JOIN web_forum_topics t ON t.id = r.topic_id
             WHERE t.forum_id = ?'
        );
        $statement->execute([$sectionId]);
        return (int) $statement->fetchColumn();
    }

    private function lastActivityForSection(int $sectionId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT t.id AS topic_id, t.title,
                    COALESCE(
                        (SELECT MAX(r.created_at) FROM web_forum_replies r WHERE r.topic_id = t.id),
                        t.updated_at, t.created_at
                    ) AS activity_at,
                    COALESCE(
                        (SELECT r.author_account_id FROM web_forum_replies r
                         WHERE r.topic_id = t.id ORDER BY r.created_at DESC, r.id DESC LIMIT 1),
                        t.author_account_id
                    ) AS author_account_id
             FROM web_forum_topics t
             WHERE t.forum_id = ?
             ORDER BY activity_at DESC, t.id DESC
             LIMIT 1'
        );
        $statement->execute([$sectionId]);
        $last = $statement->fetch();

        return is_array($last) ? $last : null;
    }
}
