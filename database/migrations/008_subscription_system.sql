-- V6 recurring bouquet schedules. All generated orders use existing manual
-- payment verification; no payment token/autodebit/card data is stored.
CREATE TABLE subscription_plans (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    description VARCHAR(500) NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    frequency VARCHAR(20) NOT NULL,
    quantity SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    is_active TINYINT(1) NOT NULL DEFAULT 0,
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_subscription_plan_name (name),
    KEY idx_subscription_plan_active (is_active, frequency),
    CONSTRAINT fk_subscription_plan_product FOREIGN KEY (product_id) REFERENCES produk (id) ON DELETE RESTRICT,
    CONSTRAINT fk_subscription_plan_admin FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT chk_subscription_plan_frequency CHECK (frequency IN ('weekly', 'biweekly', 'monthly')),
    CONSTRAINT chk_subscription_plan_quantity CHECK (quantity BETWEEN 1 AND 50)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bouquet_subscriptions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    subscription_token CHAR(48) NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    plan_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    product_name_snapshot VARCHAR(160) NOT NULL,
    frequency VARCHAR(20) NOT NULL,
    quantity SMALLINT UNSIGNED NOT NULL,
    unit_price DECIMAL(12,2) NOT NULL,
    recipient_name VARCHAR(120) NOT NULL,
    recipient_phone VARCHAR(30) NOT NULL,
    address TEXT NOT NULL,
    preferred_slot_label VARCHAR(80) NOT NULL,
    next_delivery_date DATE NOT NULL,
    next_cycle_number INT UNSIGNED NOT NULL DEFAULT 1,
    status VARCHAR(20) NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_bouquet_subscription_token (subscription_token),
    KEY idx_subscription_user (user_id, status, created_at),
    KEY idx_subscription_due (status, next_delivery_date),
    CONSTRAINT fk_bouquet_subscription_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE RESTRICT,
    CONSTRAINT fk_bouquet_subscription_plan FOREIGN KEY (plan_id) REFERENCES subscription_plans (id) ON DELETE RESTRICT,
    CONSTRAINT fk_bouquet_subscription_product FOREIGN KEY (product_id) REFERENCES produk (id) ON DELETE RESTRICT,
    CONSTRAINT chk_bouquet_subscription_frequency CHECK (frequency IN ('weekly', 'biweekly', 'monthly')),
    CONSTRAINT chk_bouquet_subscription_status CHECK (status IN ('active', 'paused', 'cancelled')),
    CONSTRAINT chk_bouquet_subscription_amount CHECK (unit_price >= 0 AND quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE subscription_cycles (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    subscription_id BIGINT UNSIGNED NOT NULL,
    cycle_number INT UNSIGNED NOT NULL,
    due_date DATE NOT NULL,
    idempotency_key CHAR(64) NOT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'awaiting_capacity',
    order_id BIGINT UNSIGNED NULL,
    last_attempt_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_subscription_cycle_number (subscription_id, cycle_number),
    UNIQUE KEY uq_subscription_cycle_idempotency (idempotency_key),
    UNIQUE KEY uq_subscription_cycle_order (order_id),
    KEY idx_subscription_cycle_due (status, due_date),
    CONSTRAINT fk_subscription_cycle_subscription FOREIGN KEY (subscription_id) REFERENCES bouquet_subscriptions (id) ON DELETE RESTRICT,
    CONSTRAINT fk_subscription_cycle_order FOREIGN KEY (order_id) REFERENCES pesanan (id) ON DELETE RESTRICT,
    CONSTRAINT chk_subscription_cycle_status CHECK (status IN ('awaiting_capacity', 'awaiting_stock', 'order_created', 'cancelled'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO store_settings (setting_key, setting_value) VALUES
    ('subscription_generation_lead_hours', '72')
ON DUPLICATE KEY UPDATE setting_key = VALUES(setting_key);
