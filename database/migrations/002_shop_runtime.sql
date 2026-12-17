-- Yaniel CMS safe runtime schema.
-- All statements are additive: CREATE TABLE IF NOT EXISTS and INSERT IGNORE only.
-- Does not DROP, truncate, overwrite or delete existing game/shop data.

CREATE TABLE IF NOT EXISTS web_shop_categories (
  id INT NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(100) NOT NULL,
  nombre_en VARCHAR(100) DEFAULT NULL,
  slug VARCHAR(100) NOT NULL,
  icono VARCHAR(50) DEFAULT 'fa-box',
  PRIMARY KEY (id),
  UNIQUE KEY uq_web_shop_categories_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS web_shop_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  item_entry MEDIUMINT UNSIGNED NOT NULL,
  nombre VARCHAR(100) NOT NULL,
  nombre_en VARCHAR(120) DEFAULT NULL,
  imagen VARCHAR(255) DEFAULT NULL,
  precio INT UNSIGNED NOT NULL DEFAULT 0,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  categoria_id INT DEFAULT 1,
  PRIMARY KEY (id),
  KEY idx_web_shop_items_entry (item_entry),
  KEY idx_web_shop_items_active_category (activo, categoria_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS web_shop_purchases (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  account_id INT UNSIGNED NOT NULL,
  character_guid INT UNSIGNED NOT NULL,
  item_entry MEDIUMINT UNSIGNED NOT NULL,
  cantidad INT UNSIGNED NOT NULL DEFAULT 1,
  precio_pagado INT UNSIGNED NOT NULL,
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  estado ENUM('pendiente','enviado','fallido') NOT NULL DEFAULT 'pendiente',
  fecha_compra DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_web_shop_purchases_account (account_id),
  KEY idx_web_shop_purchases_character (character_guid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS web_operation_requests (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  account_id INT UNSIGNED NOT NULL,
  operation VARCHAR(40) NOT NULL,
  request_key CHAR(48) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  state ENUM('processing','completed','rejected','refunded','failed') NOT NULL DEFAULT 'processing',
  detail VARCHAR(240) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_operation_account_key (account_id, request_key),
  KEY idx_operation_created (operation, created_at),
  KEY idx_operation_state (state, updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS web_gift_codes (
  id INT NOT NULL AUTO_INCREMENT,
  codigo VARCHAR(50) NOT NULL,
  tipo VARCHAR(20) NOT NULL,
  valor INT NOT NULL,
  usos_maximos INT DEFAULT 1,
  usos_actuales INT DEFAULT 0,
  fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
  fecha_expiracion DATETIME DEFAULT NULL,
  activo TINYINT DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_web_gift_codes_code (codigo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS web_gift_redemptions (
  id INT NOT NULL AUTO_INCREMENT,
  codigo_id INT NOT NULL,
  account_id INT NOT NULL,
  character_guid INT NOT NULL,
  fecha_canje DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_web_gift_redemption (codigo_id, account_id),
  KEY idx_web_gift_redemptions_account (account_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS web_rifas (
  id INT NOT NULL AUTO_INCREMENT,
  item_entry INT NOT NULL,
  item_nombre VARCHAR(100) NOT NULL,
  item_nombre_en VARCHAR(100) DEFAULT NULL,
  precio_boleto INT NOT NULL,
  fecha_inicio DATETIME DEFAULT CURRENT_TIMESTAMP,
  fecha_fin DATETIME NOT NULL,
  estado VARCHAR(20) DEFAULT 'activa',
  ganador_guid INT DEFAULT NULL,
  ganador_nombre VARCHAR(50) DEFAULT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS web_rifas_boletos (
  id INT NOT NULL AUTO_INCREMENT,
  rifa_id INT NOT NULL,
  account_id INT NOT NULL,
  character_guid INT NOT NULL,
  character_name VARCHAR(50) NOT NULL,
  cantidad INT DEFAULT 1,
  fecha_compra DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_web_rifas_boletos_raffle (rifa_id),
  KEY idx_web_rifas_boletos_account (account_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO web_shop_categories (nombre, nombre_en, slug, icono) VALUES
('Monturas', 'Mounts', 'monturas', 'fa-horse'),
('Armas', 'Weapons', 'armas', 'fa-sword'),
('Armaduras', 'Armor', 'armaduras', 'fa-shield'),
('Consumibles', 'Consumables', 'consumibles', 'fa-flask'),
('Mascotas', 'Pets', 'mascotas', 'fa-paw'),
('Juguetes', 'Toys', 'juguetes', 'fa-gamepad');
