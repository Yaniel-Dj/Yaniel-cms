CREATE DATABASE IF NOT EXISTS yaniel_mail
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE yaniel_mail;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(32) NOT NULL,
  email_address VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  display_name VARCHAR(80) DEFAULT NULL,
  role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  status ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username),
  UNIQUE KEY uq_users_email_address (email_address)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS messages (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  sender_id BIGINT UNSIGNED NOT NULL,
  recipient_id BIGINT UNSIGNED NOT NULL,
  subject VARCHAR(200) NOT NULL DEFAULT '(Sin asunto)',
  body MEDIUMTEXT NOT NULL,
  html_body MEDIUMTEXT NULL,
  sent_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  read_at TIMESTAMP NULL DEFAULT NULL,
  sender_deleted_at TIMESTAMP NULL DEFAULT NULL,
  recipient_deleted_at TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_messages_recipient (recipient_id, sent_at),
  KEY idx_messages_sender (sender_id, sent_at),
  CONSTRAINT fk_messages_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_messages_recipient FOREIGN KEY (recipient_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Buzón técnico utilizado como remitente de los mensajes automáticos de YanielCMS.
-- La contraseña no es utilizable para iniciar sesión desde la web.
INSERT IGNORE INTO users (username, email_address, password_hash, display_name, role, status)
VALUES ('noreply', 'noreply@yaniel.mail', '!disabled-system-mailbox!', 'Yaniel Mail', 'user', 'active');
