-- Explicit owner-curated product traits for transparent manual recommendations.
-- No tags are seeded and no mood/face model is implied by this table.
CREATE TABLE product_recommendation_traits (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    produk_id BIGINT UNSIGNED NOT NULL,
    trait_type VARCHAR(20) NOT NULL,
    trait_value VARCHAR(60) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_product_recommendation_trait (produk_id, trait_type, trait_value),
    KEY idx_recommendation_trait_lookup (trait_type, trait_value, produk_id),
    CONSTRAINT fk_recommendation_trait_product FOREIGN KEY (produk_id) REFERENCES produk (id) ON DELETE CASCADE,
    CONSTRAINT chk_recommendation_trait_type CHECK (trait_type IN ('mood', 'color', 'style', 'recipient'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
