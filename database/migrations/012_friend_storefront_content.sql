-- Owner-approved storefront additions: moderated customer stories and custom
-- occasion cover images. Existing verified product reviews remain unchanged.
CREATE TABLE IF NOT EXISTS testimonials (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama VARCHAR(100) NOT NULL,
    kota VARCHAR(100) NOT NULL DEFAULT '',
    momen VARCHAR(100) NOT NULL DEFAULT '',
    isi TEXT NOT NULL,
    rating TINYINT UNSIGNED NOT NULL DEFAULT 5,
    foto VARCHAR(255) NOT NULL DEFAULT '',
    kontak VARCHAR(120) NOT NULL DEFAULT '',
    source VARCHAR(20) NOT NULL DEFAULT 'admin',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_testimonials_active (is_active, sort_order),
    KEY idx_testimonials_source_status (source, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS occasion_covers (
    label VARCHAR(60) NOT NULL,
    image VARCHAR(255) NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (label)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
