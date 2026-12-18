-- Tabla de puntos de cuenta utilizada por el sistema de tienda.
-- Migración aditiva: no elimina ni modifica los puntos existentes.
CREATE TABLE IF NOT EXISTS web_account_points (
    account_id INT UNSIGNED NOT NULL,
    points INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (account_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
