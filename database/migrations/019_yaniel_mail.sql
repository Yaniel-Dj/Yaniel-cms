CREATE TABLE IF NOT EXISTS yaniel_mail_users (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, username VARCHAR(32) NOT NULL,
 email_address VARCHAR(190) NOT NULL, password_hash VARCHAR(255) NOT NULL,
 display_name VARCHAR(80) DEFAULT NULL, role ENUM('user','admin') NOT NULL DEFAULT 'user',
 status ENUM('active','suspended') NOT NULL DEFAULT 'active',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY(id), UNIQUE KEY uq_yaniel_mail_username(username), UNIQUE KEY uq_yaniel_mail_email(email_address)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS yaniel_mail_messages (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, sender_id BIGINT UNSIGNED NOT NULL, recipient_id BIGINT UNSIGNED NOT NULL,
 subject VARCHAR(200) NOT NULL DEFAULT '(Sin asunto)', body MEDIUMTEXT NOT NULL, html_body MEDIUMTEXT NULL,
 sent_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, read_at TIMESTAMP NULL DEFAULT NULL,
 sender_deleted_at TIMESTAMP NULL DEFAULT NULL, recipient_deleted_at TIMESTAMP NULL DEFAULT NULL,
 PRIMARY KEY(id), KEY idx_yaniel_mail_recipient(recipient_id,sent_at), KEY idx_yaniel_mail_sender(sender_id,sent_at),
 CONSTRAINT fk_yaniel_mail_sender FOREIGN KEY(sender_id) REFERENCES yaniel_mail_users(id) ON DELETE CASCADE,
 CONSTRAINT fk_yaniel_mail_recipient FOREIGN KEY(recipient_id) REFERENCES yaniel_mail_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT IGNORE INTO yaniel_mail_users(username,email_address,password_hash,display_name,role,status)
VALUES('noreply','noreply@yaniel.mail','!disabled-system-mailbox!','Yaniel Mail','user','active');
