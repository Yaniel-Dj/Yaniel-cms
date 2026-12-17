-- Yaniel CMS MVC - idempotency and audit ledger
-- Run against the existing acore_shop database. Does not alter or drop existing tables.
CREATE TABLE IF NOT EXISTS web_operation_requests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    account_id INT UNSIGNED NOT NULL,
    operation VARCHAR(40) NOT NULL,
    request_key CHAR(48) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    state ENUM('processing','completed','rejected','refunded','failed') NOT NULL DEFAULT 'processing',
    detail VARCHAR(240) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_operation_account_key (account_id, request_key),
    KEY idx_operation_created (operation, created_at),
    KEY idx_operation_state (state, updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
