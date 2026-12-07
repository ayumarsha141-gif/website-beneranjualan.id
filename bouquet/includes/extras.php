<?php
/**
 * Fungsi tambahan: skema otomatis, kategori ganda, ukuran produk, harga akhir,
 * teks konfirmasi pesanan, dan pembacaan harga fleksibel ("50rb", "1,5jt").
 */

/** Pastikan migration 013 sudah memasang kolom yang diperlukan. */
function ensure_columns(PDO $pdo, string $table, array $columns): void
{
    static $seen = [];
    $allowed = [
        'produk' => ['panjang_cm', 'lebar_cm', 'tinggi_cm'],
        'pesanan' => ['penerima_nama', 'penerima_telepon', 'price_confirmed_at'],
        'detail_pesanan' => ['harga_katalog'],
        'occasion_covers' => ['pos_x', 'pos_y', 'zoom'],
    ];
    if (!isset($allowed[$table]) || array_diff(array_keys($columns), $allowed[$table]) !== []) {
        throw new InvalidArgumentException('Pemeriksaan skema tidak diizinkan untuk tabel/kolom tersebut.');
    }
    $key = $table . '|' . implode(',', array_keys($columns));
    if (isset($seen[$key])) {
        return;
    }
    $existing = [];
    foreach ($pdo->query('SHOW COLUMNS FROM `' . str_replace('`', '', $table) . '`')->fetchAll() as $row) {
        $existing[$row['Field']] = true;
    }
    foreach ($columns as $name => $_definition) {
        if (!isset($existing[$name])) {
            throw new RuntimeException('Kolom ' . $table . '.' . $name . ' belum ada. Terapkan migration 013 sebelum memakai fitur ini.');
        }
    }
    $seen[$key] = true;
}

function ensure_product_columns(PDO $pdo): void
{
    ensure_columns($pdo, 'produk', [
        'panjang_cm' => 'DECIMAL(6,1) NULL DEFAULT NULL',
        'lebar_cm' => 'DECIMAL(6,1) NULL DEFAULT NULL',
        'tinggi_cm' => 'DECIMAL(6,1) NULL DEFAULT NULL',
    ]);
}

function ensure_order_columns(PDO $pdo): void
{
    ensure_columns($pdo, 'pesanan', [
        'penerima_nama' => 'VARCHAR(120) NULL DEFAULT NULL',
        'penerima_telepon' => 'VARCHAR(30) NULL DEFAULT NULL',
        'price_confirmed_at' => 'DATETIME NULL DEFAULT NULL',
    ]);
    ensure_columns($pdo, 'detail_pesanan', [
        'harga_katalog' => 'DECIMAL(12,2) NULL DEFAULT NULL',
    ]);
}

// ---- Kategori ganda --------------------------------------------------------

function ensure_product_categories_table(PDO $pdo): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $pdo->query('SELECT 1 FROM product_categories LIMIT 0');
    $done = true;
}

/** ID semua kategori sebuah produk (kategori utama + tambahan). */
function product_category_ids(PDO $pdo, int $productId, ?int $primary = null): array
{
    $ids = [];
    try {
        ensure_product_categories_table($pdo);
        $stmt = $pdo->prepare('SELECT category_id FROM product_categories WHERE produk_id = ?');
        $stmt->execute([$productId]);
        $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    } catch (Throwable $e) {
        error_log('product_category_ids: ' . $e->getMessage());
    }
    if ($primary) {
        $ids[] = (int) $primary;
    }
    return array_values(array_unique($ids));
}

/** Simpan daftar kategori produk. Kategori pertama = kategori utama. */
function product_set_categories(PDO $pdo, int $productId, array $categoryIds): void
{
    ensure_product_categories_table($pdo);
    $pdo->prepare('DELETE FROM product_categories WHERE produk_id = ?')->execute([$productId]);
    $insert = $pdo->prepare('INSERT IGNORE INTO product_categories (produk_id, category_id) VALUES (?, ?)');
    foreach (array_unique(array_map('intval', $categoryIds)) as $cid) {
        if ($cid > 0) {
            $insert->execute([$productId, $cid]);
        }
    }
}

/** Peta [category_id => [produk,...]] termasuk keanggotaan kategori tambahan. */
function group_products_by_category(PDO $pdo, array $products): array
{
    $byCat = [];
    $byId = [];
    foreach ($products as $p) {
        $byId[(int) $p['id']] = $p;
        $byCat[(int) ($p['category_id'] ?? 0)][(int) $p['id']] = $p;
    }
    try {
        ensure_product_categories_table($pdo);
        foreach ($pdo->query('SELECT produk_id, category_id FROM product_categories')->fetchAll() as $row) {
            $pid = (int) $row['produk_id'];
            if (isset($byId[$pid])) {
                $byCat[(int) $row['category_id']][$pid] = $byId[$pid];
            }
        }
    } catch (Throwable $e) {
        error_log('group_products_by_category: ' . $e->getMessage());
    }
    foreach ($byCat as $cid => $list) {
        $byCat[$cid] = array_values($list);
    }
    return $byCat;
}

// ---- Ukuran produk ---------------------------------------------------------

function product_size_parts(array $p): array
{
    $out = [];
    foreach (['panjang_cm' => 'Panjang', 'lebar_cm' => 'Lebar', 'tinggi_cm' => 'Tinggi'] as $key => $label) {
        $v = $p[$key] ?? null;
        if ($v !== null && $v !== '' && (float) $v > 0) {
            $out[$label] = (float) $v;
        }
    }
    return $out;
}

function format_cm(float $v): string
{
    return rtrim(rtrim(number_format($v, 1, ',', ''), '0'), ',');
}

/** Contoh: "30 × 20 × 45 cm". Kosong bila ukuran belum diisi. */
function product_size_label(array $p): string
{
    $parts = product_size_parts($p);
    if (!$parts) {
        return '';
    }
    return implode(' × ', array_map('format_cm', $parts)) . ' cm';
}

// ---- Input harga fleksibel -------------------------------------------------

/** "50000", "50.000", "Rp 50rb", "50k", "1,5jt" -> angka rupiah. null bila tidak terbaca. */
function parse_rupiah_input(mixed $raw): ?float
{
    $s = mb_strtolower(trim((string) $raw));
    if ($s === '') {
        return null;
    }
    $s = preg_replace('/rp\.?|\s+/u', '', $s);
    $mult = 1;
    if (preg_match('/(juta|jt)$/u', $s)) {
        $mult = 1000000;
        $s = preg_replace('/(juta|jt)$/u', '', $s);
    } elseif (preg_match('/(ribu|rb|k)$/u', $s)) {
        $mult = 1000;
        $s = preg_replace('/(ribu|rb|k)$/u', '', $s);
    }
    if ($s === '' || !preg_match('/^[0-9.,]+$/', $s)) {
        return null;
    }
    if ($mult > 1) {
        // "1,5" atau "1.5" = satu setengah; "50" = lima puluh.
        $s = str_replace(',', '.', $s);
        if (substr_count($s, '.') > 1) {
            $s = str_replace('.', '', $s);
        }
        return max(0, round((float) $s * $mult));
    }
    // Tanpa satuan: titik/koma dianggap pemisah ribuan.
    $digits = preg_replace('/\D+/', '', $s);
    return $digits === '' ? null : (float) $digits;
}

// ---- Harga akhir & konfirmasi pesanan --------------------------------------

function qris_image_file(PDO $pdo): string
{
    return trim(setting($pdo, 'qris_image'));
}

/** Teks konfirmasi yang siap disalin admin dan dikirim ke pelanggan. */
function order_confirmation_text(PDO $pdo, array $order, array $items): string
{
    $store = setting($pdo, 'store_name', defined('SITE_NAME') ? SITE_NAME : 'toko kami');
    $penerima = trim((string) ($order['penerima_nama'] ?? '')) ?: (string) $order['nama'];
    $hp = trim((string) ($order['penerima_telepon'] ?? '')) ?: (string) $order['telepon'];

    $lines = [];
    $lines[] = 'Halo kak ' . $order['nama'] . ' 👋';
    $lines[] = 'Terima kasih sudah memesan di ' . $store . '. Berikut rincian pesananmu, mohon dicek lagi ya 🙏';
    $lines[] = '';
    $lines[] = '🧾 No. Pesanan : ' . $order['order_number'];
    $lines[] = '';
    $lines[] = '🌸 Pesanan';
    foreach ($items as $i => $it) {
        $row = ($i + 1) . '. ' . $it['nama_produk'] . ' x' . (int) $it['qty'] . ' — ' . formatRupiah($it['subtotal']);
        $cat = $it['harga_katalog'] ?? null;
        if ($cat !== null && (float) $cat > 0 && abs((float) $cat - (float) $it['harga']) > 0.009) {
            $row .= ' (harga final ' . formatRupiah($it['harga']) . '/pcs, harga katalog ' . formatRupiah($cat) . ')';
        } elseif ((int) $it['qty'] > 1) {
            $row .= ' (@' . formatRupiah($it['harga']) . ')';
        }
        $lines[] = $row;
    }
    $lines[] = '';
    $lines[] = 'Subtotal : ' . formatRupiah($order['subtotal']);
    $lines[] = 'Ongkir : ' . ((float) $order['shipping_cost'] > 0 ? formatRupiah($order['shipping_cost']) : 'Rp 0 / belum dibebankan');
    if ((float) $order['discount'] > 0) {
        $lines[] = 'Potongan : -' . formatRupiah($order['discount']);
    }
    $lines[] = '💰 Total yang dibayar : ' . formatRupiah($order['total']);
    $lines[] = '';
    $lines[] = '📦 Data Pengantaran';
    $lines[] = 'Nama Penerima : ' . $penerima;
    $lines[] = '📌 Alamat lengkap : ' . preg_replace('/\s*\R\s*/u', ', ', trim((string) $order['alamat']));
    $lines[] = '📱 No HP : ' . $hp;
    if (!empty($order['delivery_date'])) {
        $lines[] = '📅 Tanggal kirim : ' . format_date($order['delivery_date'], 'd M Y');
    }
    if (!empty($order['delivery_time'])) {
        $lines[] = '⏰ Jam : ' . $order['delivery_time'];
    }
    if (!empty($order['catatan'])) {
        $noteText = trim((string) $order['catatan']);
        if (str_contains($noteText, "\n")) {
            $lines[] = '📝 Catatan / pesan kartu :';
            $lines[] = $noteText;
        } else {
            $lines[] = '📝 Catatan / pesan kartu : ' . $noteText;
        }
    }
    $lines[] = '';
    $lines[] = '💳 Pembayaran';
    $lines[] = 'Pembayaran hanya melalui QRIS. Silakan scan QRIS yang kami kirim bersama pesan ini, bayar sesuai total di atas, lalu kirim bukti pembayarannya ke chat ini ya.';
    $extra = trim(setting($pdo, 'qris_note'));
    if ($extra !== '') {
        $lines[] = $extra;
    }
    $lines[] = '';
    $lines[] = 'Kalau semua data di atas sudah benar, balas "Sudah benar" ya kak. Kalau ada yang perlu diubah (nama penerima, alamat, jadwal), kabari kami sebelum melakukan pembayaran. Terima kasih 🌷';
    return implode("\n", $lines);
}

/** Teks format pemesanan siap salin untuk Joki Jasa Kurir (bisa diedit admin). */
function order_courier_text(array $order, array $items = []): string
{
    $penerima = trim((string) ($order['penerima_nama'] ?? '')) ?: trim((string) ($order['nama'] ?? ''));
    $hp = trim((string) ($order['penerima_telepon'] ?? '')) ?: trim((string) ($order['telepon'] ?? ''));
    $alamat = preg_replace('/\s*\R\s*/u', ', ', trim((string) ($order['alamat'] ?? '')));
    $total = formatRupiah((float) ($order['total'] ?? 0));

    $lines = [
        'Terimakasih sudah menghubungi JOKI JASA KURIR..',
        '',
        '✍🏻Format Pemesanan ',
        'Nama Pengirim : beneranjualan.id',
        '📌Alamat lengkap : Gedung D Arsitektur Fakultas Teknik Universitas Mataram',
        'https://maps.app.goo.gl/HniCgXW56LEMau5y7?g_st=ic',
        '📱No HP : 081949454862',
        '🛍️Barang yg diantar/dipesan : bouquet bunga',
        '',
        '',
        '💵Total belanja: ' . $total,
        'Nama Penerima : ' . $penerima,
        '📌Alamat lengkap : ' . $alamat,
        '',
        '📱 No HP  : ' . $hp,
        '',
        '',
        '💳Cash/TF: cash',
        '',
        'Mohon di isi dengan jelas ya kak😊',
    ];
    return implode("\n", $lines);
}

/** Nomor HP -> format wa.me (62...). */
function phone_to_wa(string $phone): string
{
    $d = preg_replace('/\D+/', '', $phone);
    if ($d === '') {
        return '';
    }
    if (str_starts_with($d, '0')) {
        $d = '62' . substr($d, 1);
    }
    return $d;
}

// ---- Pilihan "Baru saja ditambahkan" --------------------------------------

/** Daftar ID produk pilihan admin (kosong = otomatis). */
function home_new_ids(PDO $pdo): array
{
    if (setting($pdo, 'home_new_mode', 'auto') !== 'manual') {
        return [];
    }
    $ids = array_filter(array_map('intval', explode(',', setting($pdo, 'home_new_ids'))));
    return array_values(array_unique($ids));
}

// ---- Panduan ukuran & catatan admin ----------------------------------------

/** Cek aman apakah kolom produk.catatan_admin sudah ada (migration 014). */
function has_product_admin_note_column(PDO $pdo): bool
{
    static $has = null;
    if ($has !== null) {
        return $has;
    }
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM `produk` LIKE 'catatan_admin'");
        $has = (bool) $stmt->fetch();
    } catch (Throwable $e) {
        $has = false;
    }
    return $has;
}

function size_guide_defaults(): array
{
    return [
        'model_cm' => 155,
        'note' => "Ukuran bersifat perkiraan (range) karena setiap produk dibuat handmade.\nBentuk dan volume dapat menyesuaikan isi bouquet (bunga, jajanan, foto, dll).",
        'tiers' => [
            ['name' => 'Petite',    'min' => null, 'max' => 30,   'desc' => ''],
            ['name' => 'Signature', 'min' => 30,   'max' => 50,   'desc' => ''],
            ['name' => 'Grand',     'min' => 50,   'max' => null, 'desc' => ''],
        ],
    ];
}

/** Teks kisaran dari angka admin: "< 30 cm", "± 30 – 50 cm", "> 50 cm". */
function size_guide_range_label(array $t): string
{
    $min = $t['min'] ?? null;
    $max = $t['max'] ?? null;
    if ($min === null && $max === null) {
        return '';
    }
    if ($min === null) {
        return '< ' . format_cm((float) $max) . ' cm';
    }
    if ($max === null) {
        return '> ' . format_cm((float) $min) . ' cm';
    }
    return '± ' . format_cm((float) $min) . ' – ' . format_cm((float) $max) . ' cm';
}

/** Panduan ukuran dari Admin > Panduan Ukuran (atau bawaan). */
function size_guide_data(PDO $pdo): array
{
    $data = size_guide_defaults();
    $saved = json_decode(trim(setting($pdo, 'size_guide')), true);
    if (!is_array($saved)) {
        return $data;
    }
    if (isset($saved['note'])) {
        $data['note'] = (string) $saved['note'];
    }
    if (isset($saved['model_cm']) && is_numeric($saved['model_cm']) && (float) $saved['model_cm'] >= 100 && (float) $saved['model_cm'] <= 220) {
        $data['model_cm'] = (float) $saved['model_cm'];
    }
    $num = static fn ($v): ?float => ($v === null || $v === '' || !is_numeric($v) || (float) $v <= 0) ? null : round((float) $v, 1);
    $tiers = [];
    foreach ((array) ($saved['tiers'] ?? []) as $t) {
        $name = trim((string) ($t['name'] ?? ''));
        if ($name === '' || (!array_key_exists('min', $t) && !array_key_exists('max', $t))) {
            continue;
        }
        $tiers[] = [
            'name' => mb_substr($name, 0, 40),
            'min' => $num($t['min'] ?? null),
            'max' => $num($t['max'] ?? null),
            'desc' => mb_substr(trim((string) ($t['desc'] ?? '')), 0, 160),
        ];
    }
    if (count($tiers) >= 2) {
        $data['tiers'] = array_slice($tiers, 0, 5);
    }
    return $data;
}

/** Indeks ukuran yang cocok untuk tinggi tertentu (cm), atau null. */
function size_guide_match(array $tiers, float $cm): ?int
{
    foreach ($tiers as $i => $t) {
        $min = $t['min'] ?? null;
        $max = $t['max'] ?? null;
        if ($min === null && $max !== null && $cm < $max) {
            return $i;
        }
        if ($min !== null && $max !== null && $cm >= $min && $cm <= $max) {
            return $i;
        }
        if ($min !== null && $max === null && $cm > $min) {
            return $i;
        }
    }
    return null;
}

/** Ilustrasi model memegang buket. Ukuran gambar buket tetap (kecil -> besar), tidak mengikuti angka admin. */
function size_guide_figure_svg(int $index, int $count, string $class = 'sg-svg'): string
{
    $count = max(2, $count);
    $h = 90 + (178 - 90) * ($index / ($count - 1));
    $w = $h * (420 / 544);
    $x = 81 - $w / 2;
    $y = 190 - 0.35 * $h;
    $f = static fn (float $v): string => number_format($v, 1, '.', '');
    return '<svg class="' . e($class) . '" viewBox="0 0 190 430" aria-hidden="true" focusable="false">'
        . '<g class="sg-body">'
        . '<image href="' . e(asset_url('images/size-model.webp')) . '" x="0" y="0" width="216" height="679"/>'
        . '<g class="sg-bq" style="transform-origin: 81px 205px"><image href="' . e(asset_url('images/size-bouquet.webp')) . '" x="' . $f($x) . '" y="' . $f($y) . '" width="' . $f($w) . '" height="' . $f($h) . '"/></g>'
        . '<image href="' . e(asset_url('images/size-hands.webp')) . '" x="34" y="160" width="94" height="40"/>'
        . '</g></svg>';
}
