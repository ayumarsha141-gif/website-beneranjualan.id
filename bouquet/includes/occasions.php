<?php
/** Tujuh momen utama toko. Dipakai menu "Momen" dan mosaic beranda. */
function occasion_defs(): array
{
    return [
        ['slug' => 'valentine',    'label' => 'Valentine',     'keys' => ['valentine']],
        ['slug' => 'birthday',     'label' => 'Birthday',      'keys' => ['birthday', 'ulang tahun']],
        ['slug' => 'hand-bouquet', 'label' => 'Hand Bouquet',  'keys' => ['hand bouquet', 'handbouquet', 'buket tangan']],
        ['slug' => 'graduation',   'label' => 'Graduation',    'keys' => ['graduation', 'wisuda']],
        ['slug' => 'anniversary',  'label' => 'Anniversary',   'keys' => ['anniversary']],
        ['slug' => 'teachers-day', 'label' => "Teacher's Day", 'keys' => ['teacher', 'guru']],
        ['slug' => 'mothers-day',  'label' => "Mother's Day",  'keys' => ['mother', 'hari ibu']],
    ];
}

/** Cari kategori yang cocok dengan satu momen (berdasarkan nama/slug). */
function occasion_match_category(array $categories, array $def): ?array
{
    foreach ($categories as $cat) {
        $hay = mb_strtolower(($cat['nama'] ?? '') . ' ' . ($cat['slug'] ?? ''));
        foreach ($def['keys'] as $k) {
            if (str_contains($hay, $k)) {
                return $cat;
            }
        }
    }
    return null;
}

/** Nilai filter katalog untuk momen yang belum punya kategori: "momen-birthday". */
function occasion_value(array $def): string
{
    return 'momen-' . $def['slug'];
}

/** Kebalikan occasion_value(): "momen-birthday" -> definisi momennya, atau null. */
function occasion_def_by_value(string $value): ?array
{
    foreach (occasion_defs() as $def) {
        if (occasion_value($def) === $value) {
            return $def;
        }
    }
    return null;
}

/** Tautan katalog untuk satu momen: kategori bila ada, bila tidak filter momen. */
function occasion_catalog_url(?array $cat, array $def): string
{
    return site_url('katalog.php?kategori=' . urlencode($cat ? (string) $cat['slug'] : occasion_value($def)));
}

/** Potongan WHERE (nama/kategori produk mengandung salah satu kata kunci momen) + parameternya. */
function occasion_keys_where(array $def): array
{
    $parts = [];
    $params = [];
    foreach ($def['keys'] as $k) {
        $like = '%' . addcslashes($k, '%_\\') . '%';
        $parts[] = '(p.nama LIKE ? OR p.kategori LIKE ?)';
        $params[] = $like;
        $params[] = $like;
    }
    return ['(' . implode(' OR ', $parts) . ')', $params];
}

/**
 * Daftar pilihan "Momen" untuk filter katalog: ketujuh momen utama SELALU tampil
 * (walau belum ada produk / kategorinya), lalu kategori lain yang berisi produk.
 * Tiap item: ['label', 'value', 'count'].
 */
function occasion_filter_options(PDO $pdo): array
{
    ensure_product_categories_table($pdo);
    $cats = $pdo->query('SELECT id, nama, slug FROM categories WHERE is_active = 1 ORDER BY sort_order, nama')->fetchAll();
    $countCat = $pdo->prepare(
        'SELECT COUNT(*) FROM produk p LEFT JOIN categories c ON c.id = p.category_id
         WHERE p.is_active = 1 AND p.is_demo = 0 AND (c.slug = ? OR p.kategori = ?
            OR EXISTS (SELECT 1 FROM product_categories pc JOIN categories c2 ON c2.id = pc.category_id WHERE pc.produk_id = p.id AND c2.slug = ?))'
    );
    $options = [];
    $used = [];
    foreach (occasion_defs() as $def) {
        $cat = occasion_match_category($cats, $def);
        if ($cat) {
            $countCat->execute([$cat['slug'], $cat['nama'], $cat['slug']]);
            $options[] = ['label' => $cat['nama'], 'value' => (string) $cat['slug'], 'count' => (int) $countCat->fetchColumn()];
            $used[(int) $cat['id']] = true;
            continue;
        }
        [$sql, $params] = occasion_keys_where($def);
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM produk p WHERE p.is_active = 1 AND p.is_demo = 0 AND ' . $sql);
        $stmt->execute($params);
        $options[] = ['label' => $def['label'], 'value' => occasion_value($def), 'count' => (int) $stmt->fetchColumn()];
    }
    foreach ($cats as $cat) {
        if (isset($used[(int) $cat['id']])) {
            continue;
        }
        $countCat->execute([$cat['slug'], $cat['nama'], $cat['slug']]);
        $n = (int) $countCat->fetchColumn();
        if ($n > 0) {
            $options[] = ['label' => $cat['nama'], 'value' => (string) $cat['slug'], 'count' => $n];
        }
    }
    return $options;
}

/** [label, url] untuk menu navigasi. */
function occasion_nav_links(PDO $pdo): array
{
    static $links = null;
    if ($links !== null) {
        return $links;
    }
    try {
        $cats = $pdo->query('SELECT nama, slug FROM categories WHERE is_active = 1')->fetchAll();
    } catch (Throwable $e) {
        $cats = [];
    }
    $links = [];
    foreach (occasion_defs() as $def) {
        $cat = occasion_match_category($cats, $def);
        $links[] = [
            'label' => $def['label'],
            'url' => occasion_catalog_url($cat, $def),
        ];
    }
    return $links;
}

/** Pastikan migration 013 sudah memasang tabel/kolom cover momen. */
function occasion_covers_ensure(PDO $pdo): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $pdo->query('SELECT 1 FROM occasion_covers LIMIT 0');
    ensure_columns($pdo, 'occasion_covers', [
        'pos_x' => 'TINYINT UNSIGNED NOT NULL DEFAULT 50',
        'pos_y' => 'TINYINT UNSIGNED NOT NULL DEFAULT 50',
        'zoom' => 'DECIMAL(3,2) NOT NULL DEFAULT 1.00',
    ]);
    $done = true;
}

/** [label => [image, pos_x, pos_y, zoom]] untuk beranda & admin. */
function occasion_cover_rows(PDO $pdo): array
{
    try {
        occasion_covers_ensure($pdo);
        $out = [];
        foreach ($pdo->query('SELECT label, image, pos_x, pos_y, zoom FROM occasion_covers')->fetchAll() as $row) {
            $out[$row['label']] = ['image' => $row['image'], 'x' => (int) $row['pos_x'], 'y' => (int) $row['pos_y'], 'zoom' => (float) $row['zoom']];
        }
        return $out;
    } catch (Throwable $e) {
            error_log('occasion_cover_rows: ' . $e->getMessage());
        return [];
    }
}

/** [label => nama file] untuk cover yang diatur admin. */
function occasion_covers(PDO $pdo): array
{
    try {
        occasion_covers_ensure($pdo);
        $out = [];
        foreach ($pdo->query('SELECT label, image FROM occasion_covers')->fetchAll() as $row) {
            $out[$row['label']] = $row['image'];
        }
        return $out;
    } catch (Throwable $e) {
        error_log('occasion_covers: ' . $e->getMessage());
        return [];
    }
}

/** Foto otomatis (dari produk yang cocok) untuk satu momen, atau null. */
function occasion_auto_image(PDO $pdo, array $def): ?string
{
    $cats = $pdo->query('SELECT id, nama, slug FROM categories WHERE is_active = 1')->fetchAll();
    $cat = occasion_match_category($cats, $def);
    if ($cat) {
        $stmt = $pdo->prepare('SELECT gambar FROM produk WHERE is_active = 1 AND is_demo = 0 AND category_id = ? ORDER BY is_featured DESC, created_at DESC, id DESC LIMIT 1');
        $stmt->execute([(int) $cat['id']]);
        $img = $stmt->fetchColumn();
        if ($img) {
            return (string) $img;
        }
    }
    foreach ($def['keys'] as $k) {
        $like = '%' . addcslashes($k, '%_\\') . '%';
        $stmt = $pdo->prepare('SELECT gambar FROM produk WHERE is_active = 1 AND is_demo = 0 AND (nama LIKE ? OR kategori LIKE ?) ORDER BY is_featured DESC, created_at DESC LIMIT 1');
        $stmt->execute([$like, $like]);
        $img = $stmt->fetchColumn();
        if ($img) {
            return (string) $img;
        }
    }
    return null;
}
