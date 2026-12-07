-- Supports database-backed category/range filters and recent-item ordering
-- as the verified catalog grows. No rows are changed.
ALTER TABLE produk
    ADD INDEX idx_produk_catalog_price (is_active, is_demo, harga),
    ADD INDEX idx_produk_catalog_recent (is_active, is_demo, created_at),
    ADD INDEX idx_produk_category_catalog (category_id, is_active, is_demo, harga);
