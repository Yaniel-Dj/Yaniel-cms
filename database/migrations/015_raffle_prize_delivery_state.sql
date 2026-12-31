-- Track raffle prize delivery so an uncertain SOAP response remains visible for GM review.
-- Existing finalized raffles are considered completed to avoid resending historical prizes.
ALTER TABLE web_rifas
    ADD COLUMN premio_estado ENUM('pendiente','completado') NOT NULL DEFAULT 'completado' AFTER ganador_nombre,
    ADD COLUMN premio_actualizado_en DATETIME NULL DEFAULT NULL AFTER premio_estado;
