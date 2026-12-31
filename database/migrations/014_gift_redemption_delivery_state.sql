-- Persist the delivery outcome for each gift-code redemption.
-- Historical redemptions are treated as completed; new redemptions start processing.
ALTER TABLE web_gift_redemptions
    ADD COLUMN delivery_state ENUM('processing','pending','completed') NOT NULL DEFAULT 'completed' AFTER character_guid,
    ADD KEY idx_web_gift_redemptions_delivery (delivery_state, fecha_canje);
