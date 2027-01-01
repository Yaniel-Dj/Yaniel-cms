<?php
declare(strict_types=1);

namespace Yaniel\Models;

use PDO;
use RuntimeException;
use Yaniel\Core\Database;

final class MessagesRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::connection('shop');
    }

    /**
     * Return the latest message and unread count for each accepted friend.
     *
     * @return array<int, array{last_message:?array, unread_count:int}>
     */
    public function summariesFor(int $accountId, array $friendIds): array
    {
        $friendIds = array_values(array_unique(array_filter(
            array_map('intval', $friendIds),
            static fn(int $id): bool => $id > 0 && $id !== $accountId
        )));
        if ($accountId <= 0 || $friendIds === []) {
            return [];
        }

        $in = implode(',', array_fill(0, count($friendIds), '?'));
        $sql = "SELECT id, sender_account_id, recipient_account_id, body, created_at,
                       CASE WHEN sender_account_id = ? THEN recipient_account_id ELSE sender_account_id END AS partner_id
                FROM web_account_messages
                WHERE (sender_account_id = ? AND recipient_account_id IN ($in))
                   OR (recipient_account_id = ? AND sender_account_id IN ($in))
                ORDER BY id DESC
                LIMIT 1000";
        $statement = $this->pdo->prepare($sql);
        $statement->execute(array_merge([$accountId, $accountId], $friendIds, [$accountId], $friendIds));

        $summaries = [];
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $message) {
            $friendId = (int) $message['partner_id'];
            if ($friendId <= 0 || isset($summaries[$friendId])) {
                continue;
            }
            $summaries[$friendId] = [
                'last_message' => $message,
                'unread_count' => 0,
            ];
        }

        $unread = $this->pdo->prepare(
            "SELECT sender_account_id, COUNT(*) AS total
             FROM web_account_messages
             WHERE recipient_account_id = ? AND read_at IS NULL
               AND sender_account_id IN ($in)
             GROUP BY sender_account_id"
        );
        $unread->execute(array_merge([$accountId], $friendIds));
        foreach ($unread->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $friendId = (int) $row['sender_account_id'];
            if (isset($summaries[$friendId])) {
                $summaries[$friendId]['unread_count'] = (int) $row['total'];
            } else {
                $summaries[$friendId] = ['last_message' => null, 'unread_count' => (int) $row['total']];
            }
        }

        return $summaries;
    }

    /** @return list<array<string, mixed>> */
    public function conversation(int $accountId, int $friendId, int $limit = 100): array
    {
        $limit = max(1, min(200, $limit));
        $statement = $this->pdo->prepare(
            'SELECT id, sender_account_id, recipient_account_id, body, created_at, read_at
             FROM web_account_messages
             WHERE (sender_account_id = ? AND recipient_account_id = ?)
                OR (sender_account_id = ? AND recipient_account_id = ?)
             ORDER BY id DESC
             LIMIT ' . $limit
        );
        $statement->execute([$accountId, $friendId, $friendId, $accountId]);
        return array_reverse($statement->fetchAll(PDO::FETCH_ASSOC));
    }

    public function markConversationRead(int $accountId, int $friendId): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE web_account_messages
             SET read_at = CURRENT_TIMESTAMP
             WHERE sender_account_id = ? AND recipient_account_id = ? AND read_at IS NULL'
        );
        $statement->execute([$friendId, $accountId]);
    }

    public function unreadCount(int $accountId): int
    {
        if ($accountId <= 0) {
            return 0;
        }
        $statement = $this->pdo->prepare(
            "SELECT COUNT(*)
             FROM web_account_messages m
             WHERE m.recipient_account_id = ? AND m.read_at IS NULL
               AND EXISTS (
                   SELECT 1 FROM web_account_friendships f
                   WHERE f.status = 'accepted'
                     AND ((f.requester_account_id = m.sender_account_id AND f.recipient_account_id = m.recipient_account_id)
                       OR (f.requester_account_id = m.recipient_account_id AND f.recipient_account_id = m.sender_account_id))
               )"
        );
        $statement->execute([$accountId]);
        return (int) $statement->fetchColumn();
    }

    public function send(int $senderId, int $recipientId, string $body): int
    {
        $body = trim($body);
        $length = mb_strlen($body, 'UTF-8');
        if ($senderId <= 0 || $recipientId <= 0 || $senderId === $recipientId) {
            throw new RuntimeException('El destinatario no es válido.');
        }
        if ($length < 1 || $length > 2000) {
            throw new RuntimeException('El mensaje debe tener entre 1 y 2 000 caracteres.');
        }

        $this->pdo->beginTransaction();
        try {
            $friendship = $this->pdo->prepare(
                "SELECT id FROM web_account_friendships
                 WHERE status = 'accepted'
                   AND ((requester_account_id = ? AND recipient_account_id = ?)
                     OR (requester_account_id = ? AND recipient_account_id = ?))
                 LIMIT 1 FOR UPDATE"
            );
            $friendship->execute([$senderId, $recipientId, $recipientId, $senderId]);
            if (!$friendship->fetchColumn()) {
                throw new RuntimeException('Solo puedes enviar mensajes a tus amigos aceptados.');
            }

            $insert = $this->pdo->prepare(
                'INSERT INTO web_account_messages (sender_account_id, recipient_account_id, body)
                 VALUES (?, ?, ?)'
            );
            $insert->execute([$senderId, $recipientId, $body]);
            $messageId = (int) $this->pdo->lastInsertId();
            $this->pdo->commit();
            return $messageId;
        } catch (\Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }
}
