-- Friend's follow-up update: multiple product categories, product dimensions,
-- admin-confirmed final prices, and adjustable hero/occasion cover crops.
-- Apply after 012_friend_storefront_content.sql.
CREATE TABLE IF NOT EXISTS product_categories (
    produk_id BIGINT UNSIGNED NOT NULL,
    category_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (produk_id, category_id),
    KEY idx_pc_category (category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE produk
    ADD COLUMN panjang_cm DECIMAL(6,1) NULL DEFAULT NULL,
    ADD COLUMN lebar_cm DECIMAL(6,1) NULL DEFAULT NULL,
    ADD COLUMN tinggi_cm DECIMAL(6,1) NULL DEFAULT NULL;

ALTER TABLE pesanan
    ADD COLUMN price_confirmed_at DATETIME NULL DEFAULT NULL;

ALTER TABLE detail_pesanan
    ADD COLUMN harga_katalog DECIMAL(12,2) NULL DEFAULT NULL;

ALTER TABLE occasion_covers
    ADD COLUMN pos_x TINYINT UNSIGNED NOT NULL DEFAULT 50,
    ADD COLUMN pos_y TINYINT UNSIGNED NOT NULL DEFAULT 50,
    ADD COLUMN zoom DECIMAL(3,2) NOT NULL DEFAULT 1.00;
