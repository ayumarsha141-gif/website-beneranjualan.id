<?php
/**
 * Testimoni pelanggan ("Stories from our happy customers").
 * Schema is installed by database/migrations/012_friend_storefront_content.sql.
 * Only admin-approved customer stories are shown on the homepage.
 */

function testimonials_ensure_table(PDO $pdo): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $pdo->query('SELECT 1 FROM testimonials LIMIT 0');
    $done = true;
}

/** Jumlah testimoni dari pelanggan yang belum ditinjau (tersembunyi). */
function testimonials_pending_count(PDO $pdo): int
{
    try {
        testimonials_ensure_table($pdo);
        return (int) $pdo->query("SELECT COUNT(*) FROM testimonials WHERE source = 'customer' AND is_active = 0")->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

/** Testimoni aktif untuk beranda. Mengembalikan [] bila tabel belum bisa dibuat. */
function testimonials_active(PDO $pdo, int $limit = 6): array
{
    try {
        testimonials_ensure_table($pdo);
        $stmt = $pdo->prepare(
            'SELECT * FROM testimonials WHERE is_active = 1 ORDER BY sort_order, id DESC LIMIT ' . max(1, $limit)
        );
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('testimonials_active: ' . $e->getMessage());
        return [];
    }
}
