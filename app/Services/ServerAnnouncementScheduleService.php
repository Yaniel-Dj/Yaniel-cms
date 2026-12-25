<?php
declare(strict_types=1);

namespace Yaniel\Services;

use PDO;
use RuntimeException;
use Yaniel\Core\Database;

final class ServerAnnouncementScheduleService
{
    private const TABLE = 'yaniel_server_announcement_schedule';
    private const STATE_TABLE = 'yaniel_global_bridge_state';
    private const MAX_MESSAGES = 50;
    private const MAX_MESSAGE_LENGTH = 240;

    private function charactersDb(): PDO
    {
        return Database::connection('characters');
    }

    private function assertScheduleTable(PDO $pdo): void
    {
        $statement = $pdo->query("SHOW TABLES LIKE '" . self::TABLE . "'");
        if (!$statement->fetchColumn()) {
            throw new RuntimeException(
                'El programador todavía no está creado en Worldserver. Instala la versión actualizada de yaniel_global_chat.lua y reinicia Worldserver.'
            );
        }
    }

    private function assertBridgeOnline(PDO $pdo): void
    {
        $statement = $pdo->query(
            "SELECT CASE
                WHEN heartbeat_at >= DATE_SUB(NOW(), INTERVAL 35 SECOND)
                 AND heartbeat_at <= DATE_ADD(NOW(), INTERVAL 60 SECOND)
                THEN 1 ELSE 0 END
             FROM " . self::STATE_TABLE . "
             WHERE id = 1
             LIMIT 1"
        );

        if ((int) $statement->fetchColumn() !== 1) {
            throw new RuntimeException('El puente de Worldserver está desconectado. No se puede programar la secuencia.');
        }
    }

    public function dashboard(): array
    {
        $pdo = $this->charactersDb();
        $this->assertScheduleTable($pdo);

        $bridgeStatement = $pdo->query(
            "SELECT CASE
                WHEN heartbeat_at >= DATE_SUB(NOW(), INTERVAL 35 SECOND)
                 AND heartbeat_at <= DATE_ADD(NOW(), INTERVAL 60 SECOND)
                THEN 1 ELSE 0 END
             FROM " . self::STATE_TABLE . "
             WHERE id = 1
             LIMIT 1"
        );

        $rows = $pdo->query(
            'SELECT id, batch_id, sequence_no, message, interval_seconds,
                    send_at, status, created_at, sent_at
             FROM ' . self::TABLE . '
             ORDER BY CASE WHEN status = 0 THEN 0 ELSE 1 END ASC,
                      send_at ASC, id DESC
             LIMIT 100'
        )->fetchAll();

        return [
            'bridgeOnline' => (int) $bridgeStatement->fetchColumn() === 1,
            'rows' => $rows,
        ];
    }

    /**
     * Schedule one message per non-empty line.
     * Messages are appended to the active rotation. Worldserver moves each
     * delivered row to the end of the queue, so a single message repeats at
     * its interval and multiple messages rotate in order until cancelled.
     */
    public function schedule(string $rawMessages, int $intervalSeconds, int $accountId): int
    {
        if ($accountId <= 0) {
            throw new RuntimeException('No se pudo identificar la cuenta autorizada.');
        }
        if ($intervalSeconds < 1 || $intervalSeconds > 3600) {
            throw new RuntimeException('El intervalo debe estar entre 1 y 3600 segundos.');
        }
        if (mb_strlen($rawMessages, 'UTF-8') > 15000) {
            throw new RuntimeException('El texto de anuncios supera el tamaño permitido.');
        }

        $lines = preg_split('/\R/u', $rawMessages);
        if (!is_array($lines)) {
            throw new RuntimeException('No se pudo interpretar la lista de anuncios.');
        }

        $messages = [];
        foreach ($lines as $line) {
            $message = trim((string) $line);
            if ($message === '') {
                continue;
            }
            if (mb_strlen($message, 'UTF-8') > self::MAX_MESSAGE_LENGTH) {
                throw new RuntimeException('Cada anuncio admite como máximo 240 caracteres.');
            }
            if (preg_match('/[\x00-\x1F\x7F]/u', $message) === 1) {
                throw new RuntimeException('Un anuncio contiene caracteres de control no permitidos.');
            }
            $messages[] = $message;
            if (count($messages) > self::MAX_MESSAGES) {
                throw new RuntimeException('Puedes programar como máximo 50 anuncios por envío.');
            }
        }

        if ($messages === []) {
            throw new RuntimeException('Escribe al menos un anuncio. Cada línea será un mensaje independiente.');
        }

        $pdo = $this->charactersDb();
        $this->assertScheduleTable($pdo);
        $this->assertBridgeOnline($pdo);

        $pdo->beginTransaction();
        try {
            // Append this batch after the last pending announcement instead of
            // letting batches overlap or send two messages at the same time.
            $lastPending = $pdo->query(
                'SELECT send_at, interval_seconds
                 FROM ' . self::TABLE . '
                 WHERE status = 0
                 ORDER BY send_at DESC, id DESC
                 LIMIT 1
                 FOR UPDATE'
            )->fetch();

            if (is_array($lastPending)) {
                $baseStatement = $pdo->prepare('SELECT DATE_ADD(?, INTERVAL ? SECOND)');
                $baseStatement->execute([
                    (string) $lastPending['send_at'],
                    (int) $lastPending['interval_seconds'],
                ]);
                $baseTime = (string) $baseStatement->fetchColumn();
            } else {
                // Keep spacing between separate batches as well, even when
                // the previous batch has just finished and no pending rows remain.
                $lastSent = $pdo->query(
                    'SELECT sent_at, interval_seconds
                     FROM ' . self::TABLE . '
                     WHERE status = 1 AND sent_at IS NOT NULL
                     ORDER BY sent_at DESC, id DESC
                     LIMIT 1'
                )->fetch();

                if (is_array($lastSent)) {
                    $baseStatement = $pdo->prepare(
                        'SELECT GREATEST(NOW(), DATE_ADD(?, INTERVAL ? SECOND))'
                    );
                    $baseStatement->execute([
                        (string) $lastSent['sent_at'],
                        (int) $lastSent['interval_seconds'],
                    ]);
                    $baseTime = (string) $baseStatement->fetchColumn();
                } else {
                    $baseTime = (string) $pdo->query('SELECT NOW()')->fetchColumn();
                }
            }

            $batchId = bin2hex(random_bytes(16));
            foreach ($messages as $index => $message) {
                $offsetSeconds = $index * $intervalSeconds;
                $insert = $pdo->prepare(
                    'INSERT INTO ' . self::TABLE . '
                        (batch_id, sequence_no, message, created_by, interval_seconds,
                         send_at, status, created_at)
                     VALUES (?, ?, ?, ?, ?, DATE_ADD(?, INTERVAL ' . $offsetSeconds . ' SECOND), 0, NOW())'
                );
                $insert->execute([
                    $batchId,
                    $index + 1,
                    $message,
                    $accountId,
                    $intervalSeconds,
                    $baseTime,
                ]);
            }

            $pdo->commit();
            return count($messages);
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }
    }

    /**
     * Delete one sent or cancelled announcement from the admin history.
     * Pending entries must be cancelled first to avoid removing a live schedule.
     */
    public function deleteAnnouncement(int $announcementId): void
    {
        if ($announcementId <= 0) {
            throw new RuntimeException('Identificador de anuncio no válido.');
        }

        $pdo = $this->charactersDb();
        $this->assertScheduleTable($pdo);

        $statement = $pdo->prepare(
            'DELETE FROM ' . self::TABLE . '
             WHERE id = ? AND status IN (1, 2)'
        );
        $statement->execute([$announcementId]);

        if ($statement->rowCount() < 1) {
            throw new RuntimeException(
                'No se pudo eliminar el anuncio. Si está pendiente, cancela primero su secuencia.'
            );
        }
    }

    public function cancelBatch(string $batchId): int
    {
        if (!preg_match('/^[a-f0-9]{32}$/D', $batchId)) {
            throw new RuntimeException('Identificador de secuencia no válido.');
        }

        $pdo = $this->charactersDb();
        $this->assertScheduleTable($pdo);
        $statement = $pdo->prepare(
            'UPDATE ' . self::TABLE . '
             SET status = 2
             WHERE batch_id = ? AND status = 0'
        );
        $statement->execute([$batchId]);

        if ($statement->rowCount() < 1) {
            throw new RuntimeException('La secuencia ya no tiene anuncios pendientes o no existe.');
        }

        return $statement->rowCount();
    }
}
