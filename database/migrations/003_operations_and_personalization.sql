-- Additive operational schema for delivery scheduling, order personalization,
-- customer address reuse, inventory materials and payment-gateway groundwork.
-- Existing customers, products and orders are retained.

ALTER TABLE pesanan
    ADD COLUMN penerima_nama VARCHAR(120) NULL AFTER nama,
    ADD COLUMN penerima_telepon VARCHAR(30) NULL AFTER telepon,
    ADD COLUMN greeting_card VARCHAR(200) NULL AFTER catatan,
    ADD COLUMN wrapping_option VARCHAR(80) NULL AFTER greeting_card,
    ADD COLUMN ribbon_option VARCHAR(80) NULL AFTER wrapping_option,
    ADD COLUMN delivery_slot_id BIGINT UNSIGNED NULL AFTER delivery_time;

CREATE TABLE delivery_slots (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    weekday TINYINT UNSIGNED NOT NULL COMMENT 'ISO weekday: Monday=1 through Sunday=7',
    label VARCHAR(80) NOT NULL,
    starts_at TIME NOT NULL,
    ends_at TIME NOT NULL,
    capacity INT UNSIGNED NOT NULL DEFAULT 1,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_delivery_slot_day_label (weekday, label),
    KEY idx_delivery_slot_active (is_active, weekday),
    CONSTRAINT chk_delivery_slot_weekday CHECK (weekday BETWEEN 1 AND 7),
    CONSTRAINT chk_delivery_slot_capacity CHECK (capacity > 0),
    CONSTRAINT chk_delivery_slot_time CHECK (ends_at > starts_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE delivery_closed_dates (
    closed_date DATE NOT NULL,
    label VARCHAR(120) NOT NULL DEFAULT '',
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (closed_date),
    KEY idx_closed_date_future (closed_date),
    CONSTRAINT fk_delivery_closed_admin FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE pesanan
    ADD KEY idx_order_delivery_slot (delivery_date, delivery_slot_id, status),
    ADD CONSTRAINT fk_order_delivery_slot FOREIGN KEY (delivery_slot_id) REFERENCES delivery_slots (id) ON DELETE SET NULL;

CREATE TABLE customer_addresses (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    label VARCHAR(60) NOT NULL DEFAULT 'Alamat',
    recipient_name VARCHAR(120) NOT NULL,
    recipient_phone VARCHAR(30) NOT NULL,
    address TEXT NOT NULL,
    is_default TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_customer_addresses_user (user_id, is_default, updated_at),
    CONSTRAINT fk_customer_addresses_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payment_transactions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    pesanan_id BIGINT UNSIGNED NOT NULL,
    provider VARCHAR(40) NOT NULL,
    provider_reference VARCHAR(190) NULL,
    idempotency_key VARCHAR(100) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'pending',
    checkout_url TEXT NULL,
    expires_at DATETIME NULL,
    provider_payload JSON NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_payment_idempotency (provider, idempotency_key),
    UNIQUE KEY uq_payment_provider_reference (provider, provider_reference),
    KEY idx_payment_order_status (pesanan_id, status),
    CONSTRAINT fk_payment_order FOREIGN KEY (pesanan_id) REFERENCES pesanan (id) ON DELETE RESTRICT,
    CONSTRAINT chk_payment_amount CHECK (amount >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payment_webhook_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    provider VARCHAR(40) NOT NULL,
    provider_event_id VARCHAR(190) NOT NULL,
    payment_transaction_id BIGINT UNSIGNED NULL,
    signature_valid TINYINT(1) NOT NULL DEFAULT 0,
    processing_status VARCHAR(30) NOT NULL DEFAULT 'received',
    payload JSON NOT NULL,
    received_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    processed_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_payment_webhook_event (provider, provider_event_id),
    KEY idx_payment_webhook_status (processing_status, received_at),
    CONSTRAINT fk_webhook_payment FOREIGN KEY (payment_transaction_id) REFERENCES payment_transactions (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE inventory_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    item_type VARCHAR(30) NOT NULL,
    unit VARCHAR(30) NOT NULL DEFAULT 'unit',
    quantity DECIMAL(12,3) NOT NULL DEFAULT 0,
    low_stock_threshold DECIMAL(12,3) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    notes VARCHAR(500) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_inventory_active_low (is_active, quantity, low_stock_threshold),
    CONSTRAINT chk_inventory_quantity CHECK (quantity >= 0),
    CONSTRAINT chk_inventory_threshold CHECK (low_stock_threshold >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE inventory_movements (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    inventory_item_id BIGINT UNSIGNED NOT NULL,
    quantity_change DECIMAL(12,3) NOT NULL,
    movement_type VARCHAR(30) NOT NULL,
    note VARCHAR(255) NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_inventory_movement_item_date (inventory_item_id, created_at),
    CONSTRAINT fk_inventory_movement_item FOREIGN KEY (inventory_item_id) REFERENCES inventory_items (id) ON DELETE RESTRICT,
    CONSTRAINT fk_inventory_movement_user FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO store_settings (setting_key, setting_value) VALUES
    ('store_timezone', 'Asia/Jakarta'),
    ('delivery_min_lead_hours', '24'),
    ('payment_gateway_provider', ''),
    ('payment_gateway_enabled', '0'),
    ('payment_gateway_environment', 'sandbox')
ON DUPLICATE KEY UPDATE setting_key = VALUES(setting_key);

INSERT INTO categories (nama, slug, deskripsi, sort_order, is_active)
SELECT 'Pernikahan', 'pernikahan', '', 3, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'pernikahan');
