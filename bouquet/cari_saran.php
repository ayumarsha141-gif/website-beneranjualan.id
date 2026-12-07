<?php
/**
 * Saran pencarian produk (autocomplete). GET saja, hanya baca data.
 * Contoh: cari_saran.php?q=su  ->  Suflosha, ...
 */
require_once __DIR__ . '/includes/config.php';

header('Cache-Control: no-store');

$q = trim(clean_text($_GET['q'] ?? '', 60));
if (mb_strlen($q) < 1) {
    json_response(['results' => []]);
}

$like = addcslashes($q, '%_\\');
$stmt = $pdo->prepare(
    "SELECT id, nama, kategori, harga, pricing_mode, gambar
     FROM produk
     WHERE is_active = 1 AND is_demo = 0
       AND (nama LIKE :contains OR kategori LIKE :contains2)
     ORDER BY (nama LIKE :prefix) DESC, (nama LIKE :word) DESC, nama ASC
     LIMIT 6"
);
$stmt->execute([
    ':contains' => '%' . $like . '%',
    ':contains2' => '%' . $like . '%',
    ':prefix' => $like . '%',
    ':word' => '% ' . $like . '%',
]);

$results = [];
foreach ($stmt->fetchAll() as $p) {
    $set = product_image_srcset($p['gambar']);
    $thumb = product_image_url($p['gambar']);
    if ($set !== '') {
        $first = trim(explode(',', $set)[0]);
        $thumb = trim(explode(' ', $first)[0]);
    }
    $results[] = [
        'id' => (int) $p['id'],
        'nama' => $p['nama'],
        'kategori' => $p['kategori'],
        'harga' => product_price_label($p),
        'gambar' => $thumb,
        'url' => site_url('produk.php?id=' . (int) $p['id']),
    ];
}

json_response(['results' => $results]);
