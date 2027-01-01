USE yaniel_mail;

-- Buzón técnico utilizado como remitente de los mensajes automáticos de YanielCMS.
-- La contraseña no es utilizable para iniciar sesión desde la web.
INSERT IGNORE INTO users (username, email_address, password_hash, display_name, role, status)
VALUES ('yanielcms', 'yanielcms@yaniel.mail', '!disabled-system-mailbox!', 'YanielCMS', 'admin', 'active');
