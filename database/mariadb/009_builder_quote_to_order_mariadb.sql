-- MariaDB-compatible variant of database/migrations/009_builder_quote_to_order.sql.
-- Import this file manually via phpMyAdmin only; record the original migration name
-- (009_builder_quote_to_order.sql) in schema_migrations after successful import.
-- Admin-priced custom quotes can be accepted into a normal pending-payment order.
ALTER TABLE bouquet_configurations
    DROP CONSTRAINT chk_bouquet_configuration_status,
    ADD COLUMN approved_price DECIMAL(12,2) NULL AFTER estimated_total,
    ADD COLUMN quote_note VARCHAR(500) NULL AFTER customer_note,
    ADD COLUMN quote_sent_at DATETIME NULL AFTER quote_note,
    ADD COLUMN approved_by BIGINT UNSIGNED NULL AFTER quote_sent_at,
    ADD COLUMN accepted_at DATETIME NULL AFTER approved_by,
    ADD KEY idx_bouquet_configuration_order (order_id),
    ADD CONSTRAINT fk_bouquet_configuration_approver FOREIGN KEY (approved_by) REFERENCES users (id) ON DELETE SET NULL,
    ADD CONSTRAINT chk_bouquet_configuration_status CHECK (status IN ('draft', 'quote_requested', 'quote_sent', 'added_to_cart', 'converted', 'cancelled')),
    ADD CONSTRAINT chk_bouquet_configuration_approved_price CHECK (approved_price IS NULL OR approved_price >= 0);

ALTER TABLE detail_pesanan
    ADD COLUMN builder_configuration_id BIGINT UNSIGNED NULL AFTER produk_id,
    ADD COLUMN builder_snapshot JSON NULL AFTER builder_configuration_id,
    ADD KEY idx_detail_builder_config (builder_configuration_id),
    ADD CONSTRAINT fk_detail_builder_configuration FOREIGN KEY (builder_configuration_id) REFERENCES bouquet_configurations (id) ON DELETE SET NULL;
