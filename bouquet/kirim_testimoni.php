<?php
/**
 * Pelanggan mengirim kesan & pesan. Masuk sebagai "menunggu" (tidak tampil)
 * sampai admin menayangkannya di Admin -> Testimoni.
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/testimonials.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php#cerita-pelanggan');
}
requireCsrf();

// Honeypot: kolom ini disembunyikan dari manusia, bot biasanya mengisinya.
if (trim((string) ($_POST['website'] ?? '')) !== '') {
    redirect('index.php#cerita-pelanggan', 'Terima kasih! Ceritamu sudah kami terima.', 'success');
}

// Batas kirim: 1 kali per 60 detik dan maksimal 3 kali per sesi.
$now = time();
$sent = $_SESSION['testi_sent'] ?? [];
$sent = array_values(array_filter($sent, fn ($t) => $now - (int) $t < 3600));
if ($sent && $now - max($sent) < 60) {
    redirect('index.php#cerita-pelanggan', 'Mohon tunggu sebentar sebelum mengirim lagi.', 'error');
}
if (count($sent) >= 3) {
    redirect('index.php#cerita-pelanggan', 'Kamu sudah mengirim beberapa cerita. Terima kasih!', 'error');
}

$nama = clean_text($_POST['nama'] ?? '', 100);
$kota = clean_text($_POST['kota'] ?? '', 100);
$momen = clean_text($_POST['momen'] ?? '', 100);
$kontak = clean_text($_POST['kontak'] ?? '', 120);
$isi = clean_text($_POST['isi'] ?? '', 1000);
$rating = min(5, max(1, (int) ($_POST['rating'] ?? 5)));

if (mb_strlen($nama) < 2 || mb_strlen($isi) < 10) {
    redirect('index.php#cerita-pelanggan', 'Isi nama dan ceritamu (minimal 10 karakter).', 'error');
}
if (preg_match('#https?://|www\.#i', $isi)) {
    redirect('index.php#cerita-pelanggan', 'Mohon tidak menyertakan tautan pada cerita.', 'error');
}

try {
    testimonials_ensure_table($pdo);
    $dup = $pdo->prepare('SELECT 1 FROM testimonials WHERE nama = ? AND isi = ? LIMIT 1');
    $dup->execute([$nama, $isi]);
    if (!$dup->fetchColumn()) {
        $pdo->prepare(
            "INSERT INTO testimonials (nama, kota, momen, isi, rating, kontak, source, is_active, sort_order, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, 'customer', 0, 0, NOW(), NOW())"
        )->execute([$nama, $kota, $momen, $isi, $rating, $kontak]);
    }
} catch (Throwable $e) {
    error_log('kirim_testimoni: ' . $e->getMessage());
    redirect('index.php#cerita-pelanggan', 'Maaf, ceritamu belum bisa dikirim. Coba lagi nanti.', 'error');
}

$sent[] = $now;
$_SESSION['testi_sent'] = $sent;
redirect('index.php#cerita-pelanggan', 'Terima kasih! Ceritamu sudah kami terima dan akan tampil setelah ditinjau admin.', 'success');
