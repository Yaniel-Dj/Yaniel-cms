<?php
declare(strict_types=1);

namespace Yaniel\Services;

use PDO;
use RuntimeException;
use Throwable;
use Yaniel\Core\Database;

final class GlobalChatService
{
    private function charactersDb(): PDO
    {
        return Database::connection('characters');
    }

    public function snapshot(int $limit = 60): array
    {
        $limit = max(1, min(100, $limit));

        try {
            $pdo = $this->charactersDb();
            $status = $pdo->query(
                "SELECT CASE
                    WHEN heartbeat_at >= DATE_SUB(NOW(), INTERVAL 35 SECOND)
                     AND heartbeat_at <= DATE_ADD(NOW(), INTERVAL 60 SECOND)
                    THEN 1 ELSE 0 END AS online
                 FROM yaniel_global_bridge_state
                 WHERE id = 1
                 LIMIT 1"
            )->fetch();

            $statement = $pdo->query(
                'SELECT id, channel_name, character_name, message, created_at
                 FROM yaniel_global_chat_messages
                 ORDER BY id DESC
                 LIMIT ' . $limit
            );
            $messages = array_reverse($statement->fetchAll());

            return [
                'schemaReady' => true,
                'bridgeOnline' => is_array($status) && (int) ($status['online'] ?? 0) === 1,
                'messages' => $messages,
            ];
        } catch (Throwable $error) {
            error_log('[global-chat:snapshot] ' . $error->getMessage());
            return [
                'schemaReady' => false,
                'bridgeOnline' => false,
                'messages' => [],
            ];
        }
    }

    public function enqueueServerAnnouncement(string $message, int $accountId): void
    {
        if ($accountId <= 0 || (new \\Yaniel\\Models\\AccountRepository())->gmLevel($accountId) < 4) {
            throw new RuntimeException('Solo un administrador GM de nivel 4 puede enviar anuncios globales.');
        }

        $message = trim($message);
        if ($message === '' || mb_strlen($message, 'UTF-8') > 240) {
            throw new RuntimeException('El anuncio debe contener entre 1 y 240 caracteres.');
        }

        if (preg_match('/[\x00-\x1F\x7F]/u', $message) === 1) {
            throw new RuntimeException('El anuncio no puede contener saltos de línea ni caracteres de control.');
        }

        $pdo = $this->charactersDb();

        $bridge = $pdo->query(
            "SELECT CASE
                WHEN heartbeat_at >= DATE_SUB(NOW(), INTERVAL 35 SECOND)
                 AND heartbeat_at <= DATE_ADD(NOW(), INTERVAL 60 SECOND)
                THEN 1 ELSE 0 END
             FROM yaniel_global_bridge_state
             WHERE id = 1
             LIMIT 1"
        )->fetchColumn();

        if ((int) $bridge !== 1) {
            throw new RuntimeException('El puente del servidor está desconectado. No se ha enviado el anuncio.');
        }

        $rateLimit = $pdo->prepare(
            'SELECT TIMESTAMPDIFF(SECOND, created_at, NOW())
             FROM yaniel_server_announcement_queue
             WHERE created_by = ?
             ORDER BY id DESC
             LIMIT 1'
        );
        $rateLimit->execute([$accountId]);
        $elapsed = $rateLimit->fetchColumn();

        if ($elapsed !== false && (int) $elapsed < 8) {
            throw new RuntimeException('Espera unos segundos antes de publicar otro anuncio.');
        }

        $insert = $pdo->prepare(
            'INSERT INTO yaniel_server_announcement_queue
                (message, created_by, status, created_at)
             VALUES (?, ?, 0, NOW())'
        );
        $insert->execute([$message, $accountId]);
    }
}
