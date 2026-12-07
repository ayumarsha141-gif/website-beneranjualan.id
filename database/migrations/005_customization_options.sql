-- Owner-configured 2D wrapping/ribbon choices. No choices or prices are seeded.
ALTER TABLE pesanan
    ADD COLUMN customization_fee DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER shipping_cost;

CREATE TABLE customization_options (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    option_type VARCHAR(20) NOT NULL,
    label VARCHAR(80) NOT NULL,
    color_code CHAR(7) NULL,
    additional_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_customization_active (option_type, is_active, sort_order),
    CONSTRAINT chk_customization_type CHECK (option_type IN ('wrapping', 'ribbon')),
    CONSTRAINT chk_customization_price CHECK (additional_price >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
