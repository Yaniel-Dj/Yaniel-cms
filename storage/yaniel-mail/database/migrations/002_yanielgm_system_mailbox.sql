USE yaniel_mail;

-- Migra el remitente técnico anterior a la dirección administrativa elegida.
-- Si el buzón nuevo ya existe, se conserva y no se pisa ningún usuario.
UPDATE users AS old_mailbox
SET
  username = 'yanielgm',
  email_address = 'yanielgm@yaniel.mail',
  display_name = 'Yaniel GM',
  role = 'admin',
  status = 'active'
WHERE old_mailbox.email_address = 'yanielcms@yaniel.mail'
  AND NOT EXISTS (
    SELECT 1
    FROM (
      SELECT id
      FROM users
      WHERE email_address = 'yanielgm@yaniel.mail'
    ) AS existing_mailbox
    WHERE existing_mailbox.id <> old_mailbox.id
  );

-- Garantiza que exista el buzón remitente en instalaciones nuevas o parciales.
INSERT IGNORE INTO users
  (username, email_address, password_hash, display_name, role, status)
VALUES
  ('yanielgm', 'yanielgm@yaniel.mail', '!disabled-system-mailbox!', 'Yaniel GM', 'admin', 'active');
