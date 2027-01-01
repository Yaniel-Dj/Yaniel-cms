USE yaniel_mail;

-- Asegura el único remitente técnico oficial.
INSERT IGNORE INTO users
  (username, email_address, password_hash, display_name, role, status)
VALUES
  ('noreply', 'noreply@yaniel.mail', '!disabled-system-mailbox!', 'Yaniel Mail', 'user', 'active');

-- Bloquea los buzones técnicos antiguos sin borrar sus mensajes ni sus datos.
-- Las cuentas antiguas quedan suspendidas y con una contraseña no utilizable.
UPDATE users
SET password_hash = '!disabled-system-mailbox!',
    role = 'user',
    status = 'suspended'
WHERE email_address IN ('yanielcms@yaniel.mail', 'yanielgm@yaniel.mail');

UPDATE users
SET password_hash = '!disabled-system-mailbox!',
    role = 'user',
    status = 'active',
    display_name = 'Yaniel Mail'
WHERE email_address = 'noreply@yaniel.mail';
