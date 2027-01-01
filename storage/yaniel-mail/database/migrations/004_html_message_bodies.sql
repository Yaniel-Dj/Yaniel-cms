-- Añade soporte para contenido HTML sin perder los mensajes de texto existentes.
ALTER TABLE messages
  ADD COLUMN html_body MEDIUMTEXT NULL AFTER body;
