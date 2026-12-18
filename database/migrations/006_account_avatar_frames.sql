-- Añade la selección persistente del marco de avatar en la base acore_shop.
ALTER TABLE web_account_profiles
    ADD COLUMN avatar_frame VARCHAR(40) NOT NULL DEFAULT 'marco-legendario' AFTER avatar;
