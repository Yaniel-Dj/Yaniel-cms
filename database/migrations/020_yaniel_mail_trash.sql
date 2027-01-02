-- Papelera individual: permite eliminar una copia sin borrar la del otro participante.
ALTER TABLE yaniel_mail_messages
    ADD COLUMN sender_purged_at TIMESTAMP NULL DEFAULT NULL,
    ADD COLUMN recipient_purged_at TIMESTAMP NULL DEFAULT NULL;
