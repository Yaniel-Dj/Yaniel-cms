-- Datos de presentación del perfil web; no modifica la cuenta de juego.
ALTER TABLE web_account_profiles
    ADD COLUMN display_name VARCHAR(24) NULL AFTER avatar_frame;
