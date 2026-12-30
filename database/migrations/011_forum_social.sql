-- Funciones sociales del foro: notificaciones, reacciones e imágenes adjuntas.
CREATE TABLE IF NOT EXISTS web_forum_attachments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    target_type ENUM('topic', 'reply') NOT NULL,
    target_id BIGINT UNSIGNED NOT NULL,
    uploader_account_id INT UNSIGNED NOT NULL,
    filename VARCHAR(53) NOT NULL,
    mime_type VARCHAR(40) NOT NULL,
    file_size INT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_web_forum_attachments_filename (filename),
    KEY idx_web_forum_attachments_target (target_type, target_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS web_forum_reactions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    entity_type ENUM('topic', 'reply') NOT NULL,
    entity_id BIGINT UNSIGNED NOT NULL,
    account_id INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_web_forum_reaction_user (entity_type, entity_id, account_id),
    KEY idx_web_forum_reactions_target (entity_type, entity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS web_forum_notifications (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    recipient_account_id INT UNSIGNED NOT NULL,
    actor_account_id INT UNSIGNED NOT NULL,
    type ENUM('reply', 'reaction') NOT NULL,
    topic_id BIGINT UNSIGNED NOT NULL,
    reply_id BIGINT UNSIGNED NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_web_forum_notifications_recipient (recipient_account_id, is_read, created_at, id),
    KEY idx_web_forum_notifications_topic (topic_id, created_at),
    CONSTRAINT fk_web_forum_notifications_topic FOREIGN KEY (topic_id)
        REFERENCES web_forum_topics (id) ON DELETE CASCADE,
    CONSTRAINT fk_web_forum_notifications_reply FOREIGN KEY (reply_id)
        REFERENCES web_forum_replies (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
