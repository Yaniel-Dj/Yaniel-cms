-- Tokens de activación y vinculación de correo verificado.
-- Solo crea tablas en la base web del CMS; no modifica las bases del emulador.

CREATE TABLE IF NOT EXISTS web_account_activation_tokens (
    token_hash CHAR(64) NOT NULL,
    account_id INT UNSIGNED NOT NULL,
    email_address VARCHAR(254) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (token_hash),
    KEY idx_activation_token_account (account_id),
    KEY idx_activation_token_expiry (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS web_account_email_tokens (
    token_hash CHAR(64) NOT NULL,
    account_id INT UNSIGNED NOT NULL,
    email_address VARCHAR(254) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (token_hash),
    KEY idx_email_token_account (account_id),
    KEY idx_email_token_expiry (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
