-- Customer reviews ("Cerita dari Pelanggan").
-- Additive only. No testimonials, ratings or customer identities are seeded.
-- Every review starts as pending and becomes public only after admin moderation.

CREATE TABLE IF NOT EXISTS product_reviews (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    produk_id BIGINT UNSIGNED NULL,
    pesanan_id BIGINT UNSIGNED NULL,
    user_id BIGINT UNSIGNED NULL,
    display_name VARCHAR(80) NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    review_text VARCHAR(2000) NOT NULL,
    product_name_snapshot VARCHAR(160) NULL,
    photo_filename VARCHAR(255) NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    verified_purchase TINYINT(1) NOT NULL DEFAULT 0,
    consent_public TINYINT(1) NOT NULL DEFAULT 0,
    consent_at DATETIME NULL,
    submitter_hash CHAR(64) NULL COMMENT 'HMAC of requester IP; never the raw IP',
    moderation_reason VARCHAR(500) NULL,
    moderated_by BIGINT UNSIGNED NULL,
    moderated_at DATETIME NULL,
    published_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_review_order_product (pesanan_id, produk_id),
    KEY idx_reviews_public (status, published_at, id),
    KEY idx_reviews_product (produk_id, status, published_at),
    KEY idx_reviews_status_created (status, created_at),
    KEY idx_reviews_submitter (submitter_hash, created_at),
    CONSTRAINT fk_reviews_product FOREIGN KEY (produk_id) REFERENCES produk (id) ON DELETE SET NULL,
    CONSTRAINT fk_reviews_order FOREIGN KEY (pesanan_id) REFERENCES pesanan (id) ON DELETE SET NULL,
    CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_reviews_moderator FOREIGN KEY (moderated_by) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5),
    CONSTRAINT chk_reviews_status CHECK (status IN ('pending', 'published', 'rejected')),
    CONSTRAINT chk_reviews_consent CHECK (consent_public = 1),
    CONSTRAINT chk_reviews_name CHECK (CHAR_LENGTH(display_name) BETWEEN 2 AND 80),
    CONSTRAINT chk_reviews_text CHECK (CHAR_LENGTH(review_text) BETWEEN 20 AND 2000)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Privacy-preserving, short-lived throttle log. Rows older than 30 days can be
-- deleted by the application; no raw IP address or email address is stored.
CREATE TABLE IF NOT EXISTS review_submission_log (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    submitter_hash CHAR(64) NOT NULL,
    outcome VARCHAR(24) NOT NULL DEFAULT 'accepted',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_review_submission_rate (submitter_hash, created_at),
    KEY idx_review_submission_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
