-- Actividad de seguridad del panel de cuenta, independiente de las tablas del emulador.
CREATE TABLE IF NOT EXISTS web_account_security_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    account_id INT UNSIGNED NOT NULL,
    event VARCHAR(32) NOT NULL,
    status VARCHAR(12) NOT NULL,
    message VARCHAR(190) NOT NULL,
    ip VARCHAR(45) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_account_security_logs_account_created (account_id, created_at),
    KEY idx_account_security_logs_event (event)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
