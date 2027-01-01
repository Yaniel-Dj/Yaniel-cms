-- Estado de aprobación administrado por GM4 y tokens de recuperación.
-- Solo afecta a la base web acore_shop; no modifica las tablas originales del emulador.

CREATE TABLE IF NOT EXISTS web_account_activation (
    account_id INT UNSIGNED NOT NULL,
    status ENUM('pending','active','disabled') NOT NULL DEFAULT 'pending',
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (account_id),
    KEY idx_account_activation_status_created (status, created_at),
    KEY idx_account_activation_reviewed_by (reviewed_by)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS web_password_reset_tokens (
    token_hash CHAR(64) NOT NULL,
    account_id INT UNSIGNED NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (token_hash),
    KEY idx_password_reset_account_created (account_id, created_at),
    KEY idx_password_reset_expiry (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
