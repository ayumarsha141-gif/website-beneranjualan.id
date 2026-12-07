<?php
/**
 * Lightweight, read-only regression checks for shared business rules.
 * Run with: php tests/run.php
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

require_once dirname(__DIR__) . '/bouquet/includes/config.php';
require_once dirname(__DIR__) . '/bouquet/includes/occasions.php';
require_once dirname(__DIR__) . '/bouquet/includes/testimonials.php';

$checks = 0;
$failures = [];
$assert = static function (bool $condition, string $label) use (&$checks, &$failures): void {
    $checks++;
    if (!$condition) {
        $failures[] = $label;
    }
};

$assert(slugify('Ulang Tahun Bahagia!') === 'ulang-tahun-bahagia', 'slug generation');
$assert(clean_text("Nama\0\nBuket", 20) === "Nama\nBuket", 'control-character cleaning');
$assert(valid_email('shopper@example.test'), 'valid email accepted');
$assert(!valid_email('invalid-email'), 'invalid email rejected');
$assert(valid_phone('+62 812-3456-7890'), 'valid phone accepted');
$assert(!valid_phone('123'), 'short phone rejected');
$assert(count(occasion_defs()) === 7, 'seven curated occasion filters are available');
$assert(occasion_def_by_value('momen-birthday')['label'] === 'Birthday', 'occasion filter resolves its label');
[$occasionSql, $occasionParams] = occasion_keys_where(occasion_def_by_value('momen-birthday'));
$assert(substr_count($occasionSql, '?') === count($occasionParams), 'occasion filter placeholders match parameters');
$assert(function_exists('testimonials_active'), 'moderated customer-story renderer is available');
$assert(parse_rupiah_input('50rb') === 50000.0, 'flexible rupiah parser accepts rb shorthand');
$assert(parse_rupiah_input('1,5jt') === 1500000.0, 'flexible rupiah parser accepts decimal jt shorthand');
$assert(parse_rupiah_input('bukan harga') === null, 'flexible rupiah parser rejects invalid input');
$assert(product_size_label(['panjang_cm' => 30, 'lebar_cm' => 20, 'tinggi_cm' => 45]) === '30 × 20 × 45 cm', 'product dimensions format consistently');

$assert(order_transition_allowed('baru', 'diproses'), 'new order can be processed');
$assert(order_transition_allowed('diproses', 'dibatalkan'), 'unpaid in-process order can be cancelled');
$assert(order_transition_allowed('selesai', 'diproses'), 'completed order can be reverted by admin');
$assert(!order_transition_allowed('diproses', 'diproses'), 'order cannot transition to same status');
$assert(!order_transition_allowed('diproses', 'tidak_valid'), 'invalid order status rejected');
$assert(payment_transition_allowed('menunggu_pembayaran', 'dibayar'), 'pending payment can be verified');
$assert(payment_transition_allowed('dibayar', 'menunggu_pembayaran'), 'payment status can be reverted by admin');
$assert(payment_transition_allowed('dibayar', 'refund'), 'verified payment can be refunded');
$assert(!payment_transition_allowed('dibayar', 'dibayar'), 'payment cannot transition to same status');

$page = paginate(25, 12, 2);
$assert($page['page'] === 2 && $page['pages'] === 3 && $page['offset'] === 12, 'pagination calculation');
$assert(badge_class('menunggu_pembayaran') === 'badge badge-menunggu_pembayaran', 'status badge class');
$assert(str_contains(product_image_url('Valencia.png'), '/assets/images/Valencia.png'), 'original image remains a compatibility fallback');
$assert((bool) preg_match('#/assets/images/Valencia\.png\?v=\d+$#', product_image_url('Valencia.png')), 'product image URL is cache-busted');
$assert(product_image_srcset('Valencia.png') === '' || str_contains(product_image_srcset('Valencia.png'), '480w'), 'responsive image srcset');
$assert(str_ends_with(product_image_url('../secret.php'), '/assets/images/placeholder.svg'), 'unsafe image name falls back to placeholder');

$csrf = csrf_token();
$assert(strlen($csrf) === 64 && validateCsrf($csrf), 'CSRF token is generated and validates');
$assert(!validateCsrf(str_repeat('0', 64)), 'invalid CSRF token is rejected');

$requiredTables = [
    'users', 'categories', 'produk', 'product_images', 'pesanan', 'detail_pesanan',
    'order_status_history', 'stock_movements', 'store_settings', 'admin_audit_logs',
    'login_attempts', 'schema_migrations', 'delivery_slots', 'delivery_closed_dates',
    'customer_addresses', 'payment_transactions', 'payment_webhook_events',
    'inventory_items', 'inventory_movements', 'customization_options',
    'bouquet_builder_components', 'bouquet_builder_presets', 'bouquet_builder_compatibility',
    'bouquet_configurations', 'product_recommendation_traits', 'subscription_plans',
    'bouquet_subscriptions', 'subscription_cycles',
    'product_reviews', 'review_submission_log', 'review_submission_guards',
    'testimonials', 'occasion_covers', 'product_categories',
];
$tableStmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
foreach ($requiredTables as $table) {
    $tableStmt->execute([$table]);
    $assert((int) $tableStmt->fetchColumn() === 1, 'required database table: ' . $table);
}

$requiredColumns = [
    'produk' => ['panjang_cm', 'lebar_cm', 'tinggi_cm'],
    'pesanan' => ['penerima_nama', 'penerima_telepon', 'greeting_card', 'delivery_slot_id', 'customization_fee', 'price_confirmed_at'],
    'detail_pesanan' => ['harga_katalog'],
    'occasion_covers' => ['pos_x', 'pos_y', 'zoom'],
    'product_reviews' => ['produk_id', 'pesanan_id', 'display_name', 'rating', 'review_text',
        'photo_filename', 'status', 'verified_purchase', 'consent_public', 'published_at',
        'moderated_by', 'moderation_reason', 'submission_fingerprint', 'order_review_key'],
];
$columnStmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?');
foreach ($requiredColumns as $table => $columns) {
    foreach ($columns as $column) {
        $columnStmt->execute([$table, $column]);
        $assert((int) $columnStmt->fetchColumn() === 1, 'required database column: ' . $table . '.' . $column);
    }
}
$assert((string) $pdo->query("SELECT slug FROM categories WHERE slug = 'pernikahan' LIMIT 1")->fetchColumn() === 'pernikahan', 'wedding category exists in database');

if ($failures !== []) {
    fwrite(STDERR, "FAIL ({$checks} checks):\n - " . implode("\n - ", $failures) . "\n");
    exit(1);
}

fwrite(STDOUT, "PASS: {$checks} read-only checks.\n");
