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

    public function createTopic(int $sectionId, int $authorId, string $title, string $content, array $attachments = []): int
    {
        $this->pdo->beginTransaction();
        try {
            $statement = $this->pdo->prepare(
                'INSERT INTO web_forum_topics (forum_id, author_account_id, title, content)
                 VALUES (?, ?, ?, ?)'
            );
            $statement->execute([$sectionId, $authorId, $title, $content]);
            $topicId = (int) $this->pdo->lastInsertId();
            $this->insertAttachments('topic', $topicId, $authorId, $attachments);
            $this->pdo->commit();
            return $topicId;
        } catch (\Throwable $error) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $error;
        }
    }

    public function addReply(int $topicId, int $authorId, string $content, array $attachments = []): void
    {
        $this->pdo->beginTransaction();
        try {
            $lock = $this->pdo->prepare('SELECT author_account_id, is_locked FROM web_forum_topics WHERE id = ? FOR UPDATE');
            $lock->execute([$topicId]);
            $topic = $lock->fetch();
            if (!is_array($topic)) {
                throw new \RuntimeException('El tema ya no existe.');
            }
            if ((int) $topic['is_locked'] === 1) {
                throw new \RuntimeException('Este tema está cerrado y no admite nuevas respuestas.');
            }

            $insert = $this->pdo->prepare(
                'INSERT INTO web_forum_replies (topic_id, author_account_id, content) VALUES (?, ?, ?)'
            );
            $insert->execute([$topicId, $authorId, $content]);
            $replyId = (int) $this->pdo->lastInsertId();
            $this->insertAttachments('reply', $replyId, $authorId, $attachments);

            $update = $this->pdo->prepare('UPDATE web_forum_topics SET updated_at = NOW() WHERE id = ?');
            $update->execute([$topicId]);

            $recipientId = (int) $topic['author_account_id'];
            if ($recipientId > 0 && $recipientId !== $authorId) {
                $notice = $this->pdo->prepare(
                    "INSERT INTO web_forum_notifications (recipient_account_id, actor_account_id, type, topic_id, reply_id)
                     VALUES (?, ?, 'reply', ?, ?)"
                );
                $notice->execute([$recipientId, $authorId, $topicId, $replyId]);
            }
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
        $this->pdo->beginTransaction();
        try {
            $cleanup = $this->pdo->prepare("DELETE FROM web_forum_reactions WHERE entity_type = 'reply' AND entity_id = ?");
            $cleanup->execute([$replyId]);
            $cleanup = $this->pdo->prepare("DELETE FROM web_forum_attachments WHERE target_type = 'reply' AND target_id = ?");
            $cleanup->execute([$replyId]);
            $statement = $this->pdo->prepare('DELETE FROM web_forum_replies WHERE id = ?');
            $statement->execute([$replyId]);
            $this->pdo->commit();
        } catch (\Throwable $error) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $error;
        }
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
        $this->pdo->beginTransaction();
        try {
            $cleanup = $this->pdo->prepare(
                "DELETE FROM web_forum_reactions
                 WHERE (entity_type = 'topic' AND entity_id = ?)
                    OR (entity_type = 'reply' AND entity_id IN
                        (SELECT id FROM web_forum_replies WHERE topic_id = ?))"
            );
            $cleanup->execute([$topicId, $topicId]);
            $cleanup = $this->pdo->prepare(
                "DELETE FROM web_forum_attachments
                 WHERE (target_type = 'topic' AND target_id = ?)
                    OR (target_type = 'reply' AND target_id IN
                        (SELECT id FROM web_forum_replies WHERE topic_id = ?))"
            );
            $cleanup->execute([$topicId, $topicId]);
            $statement = $this->pdo->prepare('DELETE FROM web_forum_topics WHERE id = ?');
            $statement->execute([$topicId]);
            $this->pdo->commit();
        } catch (\Throwable $error) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $error;
        }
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
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $accountIds),
            static fn(int $id): bool => $id > 0
        )));
        if ($ids === []) return [];

        $missing = array_values(array_filter($ids, fn(int $id): bool => !isset($this->authorCache[$id])));
        if ($missing !== []) {
            $accounts = [];
            $profiles = [];
            $ranks = [];

            // One query per source for the entire visible page, instead of
            // multiple auth/shop queries for every topic and reply author.
            try {
                $accounts = $this->accounts->publicSummariesFor($missing);
            } catch (\Throwable $error) {
                error_log('[forum:authors:accounts] ' . $error->getMessage());
            }
            try {
                $profiles = $this->profiles->publicProfilesFor($missing);
            } catch (\Throwable $error) {
                error_log('[forum:authors:profiles] ' . $error->getMessage());
            }
            $ranks = \Yaniel\Services\SocialRank::storedKeysFor($missing);

            foreach ($missing as $id) {
                $account = $accounts[$id] ?? [];
                $profile = $profiles[$id] ?? [];
                $accountName = trim((string) ($account['username'] ?? ''));
                $displayName = is_string($profile['display_name'] ?? null)
                    ? $profile['display_name']
                    : ($accountName !== '' ? $accountName : 'Jugador #' . $id);
                $gmLevel = (int) ($account['gm_level'] ?? 0);
                $storedAvatar = is_string($profile['avatar'] ?? null) ? $profile['avatar'] : null;
                $avatarUrl = $this->profiles->avatarUrlFor($id, $storedAvatar);
                $avatarFrame = is_string($profile['avatar_frame'] ?? null)
                    ? $profile['avatar_frame']
                    : 'marco-legendario';

                $badges = \\Yaniel\\Services\\SocialRank::allFromResolvedData($gmLevel, (string) ($ranks[$id] ?? 'player'));
                $this->authorCache[$id] = [
                    'id' => $id,
                    'name' => $displayName,
                    'gm_level' => $gmLevel,
                    'is_staff' => $gmLevel > 0,
                    'rank' => $badges[0] ?? null,
                    'ranks' => $badges,
                    'avatar_url' => $avatarUrl,
                    'avatar_frame' => $avatarFrame,
                ];
            }
        }

        return array_intersect_key($this->authorCache, array_fill_keys($ids, true));
    }

    public function unreadNotificationCount(int $accountId): int
    {
        if ($accountId <= 0) return 0;
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) FROM web_forum_notifications WHERE recipient_account_id = ? AND is_read = 0'
        );
        $statement->execute([$accountId]);
        return (int) $statement->fetchColumn();
    }

    public function notificationsForAccount(int $accountId, int $limit = 50): array
    {
        $statement = $this->pdo->prepare(
            'SELECT n.id, n.type, n.actor_account_id, n.topic_id, n.reply_id, n.is_read, n.created_at,
                    t.title AS topic_title
             FROM web_forum_notifications n
             INNER JOIN web_forum_topics t ON t.id = n.topic_id
             WHERE n.recipient_account_id = ?
             ORDER BY n.created_at DESC, n.id DESC
             LIMIT ?'
        );
        $statement->bindValue(1, $accountId, PDO::PARAM_INT);
        $statement->bindValue(2, max(1, min(100, $limit)), PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    public function markNotificationsRead(int $accountId): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE web_forum_notifications SET is_read = 1 WHERE recipient_account_id = ? AND is_read = 0'
        );
        $statement->execute([$accountId]);
    }

    public function reactionSummaries(string $entityType, array $entityIds, int $accountId): array
    {
        if (!in_array($entityType, ['topic', 'reply'], true)) {
            throw new \InvalidArgumentException('Tipo de publicación no válido.');
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', $entityIds), static fn(int $id): bool => $id > 0)));
        if ($ids === []) return [];
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $statement = $this->pdo->prepare(
            'SELECT entity_id, COUNT(*) AS total, MAX(account_id = ?) AS reacted
             FROM web_forum_reactions
             WHERE entity_type = ? AND entity_id IN (' . $marks . ')
             GROUP BY entity_id'
        );
        $statement->execute(array_merge([$accountId, $entityType], $ids));
        $result = [];
        foreach ($statement->fetchAll() as $row) {
            $result[(int) $row['entity_id']] = [
                'count' => (int) $row['total'],
                'reacted' => (bool) $row['reacted'],
            ];
        }
        foreach ($ids as $id) {
            $result[$id] ??= ['count' => 0, 'reacted' => false];
        }
        return $result;
    }

    public function toggleReaction(string $entityType, int $entityId, int $accountId): array
    {
        if (!in_array($entityType, ['topic', 'reply'], true) || $entityId <= 0 || $accountId <= 0) {
            throw new \InvalidArgumentException('La reacción solicitada no es válida.');
        }

        $this->pdo->beginTransaction();
        try {
            if ($entityType === 'topic') {
                $targetQuery = $this->pdo->prepare(
                    'SELECT author_account_id, id AS topic_id FROM web_forum_topics WHERE id = ? FOR UPDATE'
                );
            } else {
                $targetQuery = $this->pdo->prepare(
                    'SELECT r.author_account_id, r.topic_id FROM web_forum_replies r
                     INNER JOIN web_forum_topics t ON t.id = r.topic_id WHERE r.id = ? FOR UPDATE'
                );
            }
            $targetQuery->execute([$entityId]);
            $target = $targetQuery->fetch();
            if (!is_array($target)) {
                throw new \RuntimeException('La publicación ya no existe.');
            }

            $existing = $this->pdo->prepare(
                'SELECT id FROM web_forum_reactions WHERE entity_type = ? AND entity_id = ? AND account_id = ? FOR UPDATE'
            );
            $existing->execute([$entityType, $entityId, $accountId]);
            $existingId = $existing->fetchColumn();
            if ($existingId !== false) {
                $delete = $this->pdo->prepare('DELETE FROM web_forum_reactions WHERE id = ?');
                $delete->execute([(int) $existingId]);
                $reacted = false;
            } else {
                $insert = $this->pdo->prepare(
                    'INSERT IGNORE INTO web_forum_reactions (entity_type, entity_id, account_id) VALUES (?, ?, ?)'
                );
                $insert->execute([$entityType, $entityId, $accountId]);
                $reacted = $insert->rowCount() > 0;
                $recipientId = (int) $target['author_account_id'];
                if ($reacted && $recipientId > 0 && $recipientId !== $accountId) {
                    $notice = $this->pdo->prepare(
                        "INSERT INTO web_forum_notifications (recipient_account_id, actor_account_id, type, topic_id, reply_id)
                         VALUES (?, ?, 'reaction', ?, ?)"
                    );
                    $notice->execute([
                        $recipientId,
                        $accountId,
                        (int) $target['topic_id'],
                        $entityType === 'reply' ? $entityId : null,
                    ]);
                }
            }
            $this->pdo->commit();
        } catch (\Throwable $error) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $error;
        }

        $count = $this->pdo->prepare(
            'SELECT COUNT(*) FROM web_forum_reactions WHERE entity_type = ? AND entity_id = ?'
        );
        $count->execute([$entityType, $entityId]);
        return ['reacted' => $reacted, 'count' => (int) $count->fetchColumn(), 'topic_id' => (int) $target['topic_id']];
    }

    public function attachmentsForTarget(string $targetType, int $targetId): array
    {
        if (!in_array($targetType, ['topic', 'reply'], true) || $targetId <= 0) return [];
        $statement = $this->pdo->prepare(
            'SELECT id, target_type, target_id, uploader_account_id, filename, mime_type, file_size, created_at
             FROM web_forum_attachments WHERE target_type = ? AND target_id = ? ORDER BY id ASC'
        );
        $statement->execute([$targetType, $targetId]);
        return $statement->fetchAll();
    }

    public function attachmentsForTopic(int $topicId): array
    {
        $statement = $this->pdo->prepare(
            "SELECT a.id, a.target_type, a.target_id, a.uploader_account_id, a.filename, a.mime_type, a.file_size, a.created_at
             FROM web_forum_attachments a
             WHERE a.target_type = 'topic' AND a.target_id = ?
             UNION ALL
             SELECT a.id, a.target_type, a.target_id, a.uploader_account_id, a.filename, a.mime_type, a.file_size, a.created_at
             FROM web_forum_attachments a
             INNER JOIN web_forum_replies r ON r.id = a.target_id
             WHERE a.target_type = 'reply' AND r.topic_id = ?
             ORDER BY created_at ASC, id ASC"
        );
        $statement->execute([$topicId, $topicId]);
        return $statement->fetchAll();
    }

    public function attachmentById(int $attachmentId): ?array
    {
        $statement = $this->pdo->prepare(
            "SELECT id, target_type, target_id, filename, mime_type, file_size,
                    CASE WHEN target_type = 'topic' THEN target_id
                         ELSE (SELECT topic_id FROM web_forum_replies WHERE id = target_id LIMIT 1)
                    END AS topic_id
             FROM web_forum_attachments WHERE id = ? LIMIT 1"
        );
        $statement->execute([$attachmentId]);
        $attachment = $statement->fetch();
        return is_array($attachment) ? $attachment : null;
    }

    public function profileSummary(int $accountId): ?array
    {
        $account = $this->accounts->findById($accountId);
        if (!is_array($account)) return null;

        $author = $this->author($accountId);
        $topics = $this->pdo->prepare('SELECT COUNT(*) FROM web_forum_topics WHERE author_account_id = ?');
        $topics->execute([$accountId]);
        $replies = $this->pdo->prepare('SELECT COUNT(*) FROM web_forum_replies WHERE author_account_id = ?');
        $replies->execute([$accountId]);
        $reactions = $this->pdo->prepare(
            "SELECT COUNT(*) FROM web_forum_reactions r
             WHERE (r.entity_type = 'topic' AND EXISTS
                    (SELECT 1 FROM web_forum_topics t WHERE t.id = r.entity_id AND t.author_account_id = ?))
                OR (r.entity_type = 'reply' AND EXISTS
                    (SELECT 1 FROM web_forum_replies p WHERE p.id = r.entity_id AND p.author_account_id = ?))"
        );
        $reactions->execute([$accountId, $accountId]);

        return [
            'author' => $author,
            'registered_at' => $account['joindate'] ?? null,
            'topics' => (int) $topics->fetchColumn(),
            'replies' => (int) $replies->fetchColumn(),
            'reactions_received' => (int) $reactions->fetchColumn(),
        ];
    }

    private function insertAttachments(string $targetType, int $targetId, int $accountId, array $attachments): void
    {
        if ($attachments === []) return;
        $statement = $this->pdo->prepare(
            'INSERT INTO web_forum_attachments
                (target_type, target_id, uploader_account_id, filename, mime_type, file_size)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        foreach ($attachments as $attachment) {
            $filename = (string) ($attachment['filename'] ?? '');
            if (!preg_match('/^[a-f0-9]{48}\.(?:jpg|png|gif|webp)$/', $filename)) {
                throw new \InvalidArgumentException('El nombre de una imagen adjunta no es válido.');
            }
            $statement->execute([
                $targetType,
                $targetId,
                $accountId,
                $filename,
                (string) ($attachment['mime_type'] ?? ''),
                (int) ($attachment['file_size'] ?? 0),
            ]);
        }
    }

    private function author(int $accountId): array
    {
        $authors = $this->authors([$accountId]);
        return $authors[$accountId] ?? [
            'id' => $accountId,
            'name' => 'Jugador #' . $accountId,
            'gm_level' => 0,
            'is_staff' => false,
            'rank' => \Yaniel\Services\SocialRank::fromResolvedData(0, 'player'),
            'avatar_url' => '/assets/images/profiles/' . ProfileAvatarCatalog::DEFAULT_FILENAME,
            'avatar_frame' => 'marco-legendario',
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
