-- Perfil web por cuenta. Solo afecta a la base acore_shop.
CREATE TABLE IF NOT EXISTS web_account_profiles (
    account_id INT UNSIGNED NOT NULL,
    avatar VARCHAR(80) NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (account_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
