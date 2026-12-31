-- Add the pending state used when SOAP delivery cannot be confirmed.
-- This changes only the CMS operation ledger, never AzerothCore/TrinityCore databases.
ALTER TABLE web_operation_requests
    MODIFY COLUMN state ENUM('processing','pending','completed','rejected','refunded','failed')
    NOT NULL DEFAULT 'processing';
