-- Yaniel CMS: gold-paid offline character teleport.
-- Additive and safe for an existing acore_shop database.
CREATE TABLE IF NOT EXISTS web_teleport_destinations (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name_es VARCHAR(80) NOT NULL,
  name_en VARCHAR(80) DEFAULT NULL,
  slug VARCHAR(80) NOT NULL,
  map_id SMALLINT UNSIGNED NOT NULL,
  position_x DOUBLE NOT NULL,
  position_y DOUBLE NOT NULL,
  position_z DOUBLE NOT NULL,
  orientation FLOAT NOT NULL DEFAULT 0,
  price_copper INT UNSIGNED NOT NULL,
  faction TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0=todas, 1=Alianza, 2=Horda',
  active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order SMALLINT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_web_teleport_destinations_slug (slug),
  KEY idx_web_teleport_destinations_active (active,faction,sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS web_teleport_orders (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  account_id INT UNSIGNED NOT NULL,
  character_guid INT UNSIGNED NOT NULL,
  character_name VARCHAR(50) NOT NULL,
  destination_id INT UNSIGNED NOT NULL,
  destination_name VARCHAR(80) NOT NULL,
  price_copper INT UNSIGNED NOT NULL,
  map_id SMALLINT UNSIGNED NOT NULL,
  status ENUM('programado','completado','cancelado') NOT NULL DEFAULT 'programado',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_web_teleport_orders_account (account_id,created_at),
  KEY idx_web_teleport_orders_character (character_guid,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO web_teleport_destinations
(name_es,name_en,slug,map_id,position_x,position_y,position_z,orientation,price_copper,faction,sort_order,active) VALUES
('Ventormenta','Stormwind','ventormenta',0,-8913.23,554.633,93.794,0,100000,1,10,1),
('Forjaz','Ironforge','forjaz',0,-4981.25,-881.542,501.66,0,100000,1,20,1),
('Darnassus','Darnassus','darnassus',1,9945.13,2482.73,1316.21,0,150000,1,30,1),
('El Exodar','The Exodar','el-exodar',530,-3864.92,-11643.7,-137.644,0,200000,1,40,1),
('Orgrimmar','Orgrimmar','orgrimmar',1,1633.33,-4439.77,15.7588,0,100000,2,50,1),
('Entrañas','Undercity','entranas',0,1633.33,240.0,-43.1,0,150000,2,60,1),
('Cima del Trueno','Thunder Bluff','cima-del-trueno',1,-1277.34,124.804,131.287,0,150000,2,70,1),
('Lunargenta','Silvermoon City','lunargenta',530,9487.69,-7279.2,14.2866,0,200000,2,80,1),
('Shattrath','Shattrath City','shattrath',530,-1887.62,5359.09,-12.4279,0,300000,0,90,1),
('Dalaran','Dalaran','dalaran',571,5804.15,624.771,647.767,0,400000,0,100,1);
