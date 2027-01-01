-- Mensajes privados entre cuentas que ya tienen amistad aceptada.
CREATE TABLE IF NOT EXISTS web_account_messages (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    sender_account_id INT UNSIGNED NOT NULL,
    recipient_account_id INT UNSIGNED NOT NULL,
    body TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    read_at DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_web_messages_inbox (recipient_account_id, read_at, id),
    KEY idx_web_messages_sender (sender_account_id, id),
    KEY idx_web_messages_pair (sender_account_id, recipient_account_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
