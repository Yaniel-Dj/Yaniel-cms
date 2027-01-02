<?php
declare(strict_types=1);

namespace Yaniel\Services;

use PDO;
use RuntimeException;
use Throwable;

final class YanielMailInstaller
{
    /**
     * Instala únicamente las tablas de Yaniel Mail en la conexión shop del CMS.
     * La operación es idempotente y no toca auth, characters ni world.
     *
     * @return array{tables_verified:int,legacy_imported:bool}
     */
    public static function install(PDO $pdo, string $root): array
    {
        $migration = rtrim($root, DIRECTORY_SEPARATOR) . '/database/migrations/019_yaniel_mail.sql';
        if (!is_file($migration) || !is_readable($migration)) {
            throw new RuntimeException('No se encuentra database/migrations/019_yaniel_mail.sql.');
        }

        if (!self::tableExists($pdo, 'web_schema_migrations')) {
            throw new RuntimeException('YanielCMS todavía no tiene su tabla de migraciones. Instala primero YanielCMS.');
        }

        self::executeSqlFile($pdo, $migration);

        $record = $pdo->prepare(
            'INSERT IGNORE INTO web_schema_migrations (version, migration_name) VALUES (?, ?)'
        );
        $record->execute(['019', '019_yaniel_mail.sql']);

        // Add per-user permanent-delete markers without removing the other person's copy.
        self::ensureTrashColumns($pdo);
        $record->execute(['020', '020_yaniel_mail_trash.sql']);

        $legacyImported = self::importLegacyDatabase($pdo);

        $required = ['yaniel_mail_users', 'yaniel_mail_messages'];
        foreach (['sender_purged_at', 'recipient_purged_at'] as $column) {
            $columnCheck = $pdo->prepare(
                'SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
            );
            $columnCheck->execute(['yaniel_mail_messages', $column]);
            if ((int) $columnCheck->fetchColumn() !== 1) {
                throw new RuntimeException('Falta la columna de papelera personal ' . $column . '.');
            }
        }
        $marks = implode(',', array_fill(0, count($required), '?'));
        $verify = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ($marks) AND TABLE_TYPE = 'BASE TABLE'"
        );
        $verify->execute($required);
        $found = (int) $verify->fetchColumn();

        if ($found !== count($required)) {
            throw new RuntimeException('No se pudieron verificar todas las tablas de Yaniel Mail en la base de datos de YanielCMS.');
        }

        return ['tables_verified' => $found, 'legacy_imported' => $legacyImported];
    }

    private static function ensureTrashColumns(PDO $pdo): void
    {
        foreach (['sender_purged_at', 'recipient_purged_at'] as $column) {
            $check = $pdo->prepare(
                'SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
            );
            $check->execute(['yaniel_mail_messages', $column]);
            if ((int) $check->fetchColumn() === 0) {
                $pdo->exec('ALTER TABLE yaniel_mail_messages ADD COLUMN ' . $column . ' TIMESTAMP NULL DEFAULT NULL');
            }
        }
    }

    private static function tableExists(PDO $pdo, string $table): bool
    {
        $query = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND TABLE_TYPE = 'BASE TABLE'"
        );
        $query->execute([$table]);
        return (int) $query->fetchColumn() > 0;
    }

    private static function executeSqlFile(PDO $pdo, string $path): void
    {
        $sql = file_get_contents($path);
        if ($sql === false) {
            throw new RuntimeException('No se pudo leer la migración de Yaniel Mail.');
        }

        foreach (self::splitSqlStatements($sql) as $statement) {
            if (trim($statement) !== '') {
                $pdo->exec($statement);
            }
        }
    }

    /** @return list<string> */
    private static function splitSqlStatements(string $sql): array
    {
        $statements = [];
        $buffer = '';
        $quote = null;
        $lineComment = false;
        $blockComment = false;
        $length = strlen($sql);

        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];
            $next = $i + 1 < $length ? $sql[$i + 1] : '';

            if ($lineComment) {
                if ($char === "\n") {
                    $lineComment = false;
                    $buffer .= "\n";
                }
                continue;
            }
            if ($blockComment) {
                if ($char === '*' && $next === '/') {
                    $blockComment = false;
                    $i++;
                }
                continue;
            }
            if ($quote !== null) {
                $buffer .= $char;
                if ($char === '\\' && $quote !== chr(96) && $i + 1 < $length) {
                    $buffer .= $sql[++$i];
                    continue;
                }
                if ($char === $quote) {
                    if ($next === $quote) {
                        $buffer .= $sql[++$i];
                    } else {
                        $quote = null;
                    }
                }
                continue;
            }

            if ($char === '-' && $next === '-' && ($i + 2 >= $length || ctype_space($sql[$i + 2]))) {
                $lineComment = true;
                $i++;
                continue;
            }
            if ($char === '#') {
                $lineComment = true;
                continue;
            }
            if ($char === '/' && $next === '*') {
                $blockComment = true;
                $i++;
                continue;
            }
            if ($char === "'" || $char === '"' || $char === chr(96)) {
                $quote = $char;
                $buffer .= $char;
                continue;
            }
            if ($char === ';') {
                $statement = trim($buffer);
                if ($statement !== '') {
                    $statements[] = $statement;
                }
                $buffer = '';
                continue;
            }
            $buffer .= $char;
        }

        $statement = trim($buffer);
        if ($statement !== '') {
            $statements[] = $statement;
        }

        return $statements;
    }

    /**
     * Importa el buzón antiguo, cuando existe, sin borrar ni modificar esa base.
     * Las tablas nuevas ya están preparadas y la marca evita repetir la importación.
     */
    private static function importLegacyDatabase(PDO $pdo): bool
    {
        $schema = 'yaniel_mail';
        $schemaCheck = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?'
        );
        $schemaCheck->execute([$schema]);
        if ((int) $schemaCheck->fetchColumn() === 0) {
            return false;
        }

        $tableCheck = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME IN ('users', 'messages') AND TABLE_TYPE = 'BASE TABLE'"
        );
        $tableCheck->execute([$schema]);
        if ((int) $tableCheck->fetchColumn() !== 2) {
            return false;
        }

        if (!self::tableExists($pdo, 'web_install_state')) {
            throw new RuntimeException('Falta web_install_state; no se puede registrar la importación de Mail.');
        }

        $state = $pdo->prepare(
            "SELECT state FROM web_install_state WHERE install_key = 'yaniel_mail_legacy_import' LIMIT 1"
        );
        $state->execute();
        if ($state->fetchColumn() === 'imported') {
            return false;
        }

        $pdo->beginTransaction();
        try {
            $pdo->exec(
                "INSERT IGNORE INTO yaniel_mail_users
                 (id, username, email_address, password_hash, display_name, role, status, created_at, updated_at)
                 SELECT id, username, email_address, password_hash, display_name, role, status, created_at, updated_at
                 FROM yaniel_mail.users"
            );

            $htmlColumnCheck = $pdo->prepare(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'messages' AND COLUMN_NAME = 'html_body'"
            );
            $htmlColumnCheck->execute([$schema]);
            $htmlColumn = (int) $htmlColumnCheck->fetchColumn() > 0 ? 'm.html_body' : 'NULL';

            $pdo->exec(
                "INSERT IGNORE INTO yaniel_mail_messages
                 (id, sender_id, recipient_id, subject, body, html_body, sent_at, read_at, sender_deleted_at, recipient_deleted_at)
                 SELECT m.id, new_sender.id, new_recipient.id, m.subject, m.body, {$htmlColumn},
                        m.sent_at, m.read_at, m.sender_deleted_at, m.recipient_deleted_at
                 FROM yaniel_mail.messages m
                 INNER JOIN yaniel_mail.users old_sender ON old_sender.id = m.sender_id
                 INNER JOIN yaniel_mail.users old_recipient ON old_recipient.id = m.recipient_id
                 INNER JOIN yaniel_mail_users new_sender ON new_sender.email_address = old_sender.email_address
                 INNER JOIN yaniel_mail_users new_recipient ON new_recipient.email_address = old_recipient.email_address"
            );

            $mark = $pdo->prepare(
                "INSERT INTO web_install_state (install_key, state)
                 VALUES ('yaniel_mail_legacy_import', 'imported')
                 ON DUPLICATE KEY UPDATE state = 'imported'"
            );
            $mark->execute();
            $pdo->commit();
            return true;
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw new RuntimeException(
                'No se pudieron importar los buzones antiguos. La base yaniel_mail original se conserva sin cambios.',
                0,
                $error
            );
        }
    }
}
