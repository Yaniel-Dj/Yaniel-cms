-- Preferencia de idioma individual de la cuenta web.
ALTER TABLE web_account_profiles
    ADD COLUMN preferred_language CHAR(2) NOT NULL DEFAULT 'es' AFTER display_name;
