-- Follow-up to 010: serialize rate-limit admission and reject duplicate posts.
-- Nullable unique keys leave existing reviews untouched. No testimonials seeded.
ALTER TABLE product_reviews
    ADD COLUMN submission_fingerprint CHAR(64) NULL,
    ADD COLUMN order_review_key CHAR(64) NULL,
    ADD UNIQUE KEY uq_review_fingerprint (submission_fingerprint),
    ADD UNIQUE KEY uq_review_order_scope (order_review_key),
    ADD KEY idx_review_photo (photo_filename);

CREATE TABLE review_submission_guards (
    submitter_hash CHAR(64) NOT NULL,
    touched_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (submitter_hash),
    KEY idx_review_guard_touched (touched_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
