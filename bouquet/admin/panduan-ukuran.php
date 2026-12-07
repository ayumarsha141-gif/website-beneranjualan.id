<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();

    if (($_POST['action'] ?? '') === 'reset') {
        setting_set($pdo, 'size_guide', '');
        log_admin_action($pdo, 'size_guide_reset', 'settings', null, []);
        redirect('admin/panduan-ukuran.php', 'Panduan ukuran dikembalikan ke bawaan.', 'success');
    }

    $note = clean_text($_POST['note'] ?? '', 500);
    $modelCm = is_numeric($_POST['model_cm'] ?? '') ? max(100.0, min(220.0, (float) $_POST['model_cm'])) : 155.0;
    $num = static function ($v): ?float {
        $v = str_replace(',', '.', trim((string) $v));
        return ($v !== '' && is_numeric($v) && (float) $v > 0 && (float) $v <= 999) ? round((float) $v, 1) : null;
    };

    $tiers = [];
    foreach ((array) ($_POST['name'] ?? []) as $i => $name) {
        $name = clean_text($name, 40);
        if ($name === '') {
            continue;
        }
        $min = $num($_POST['min'][$i] ?? '');
        $max = $num($_POST['max'][$i] ?? '');
        if ($min === null && $max === null) {
            redirect('admin/panduan-ukuran.php', 'Ukuran "' . $name . '" butuh minimal satu angka (dari atau sampai).', 'error');
        }
        if ($min !== null && $max !== null && $min > $max) {
            redirect('admin/panduan-ukuran.php', 'Pada "' . $name . '", angka "dari" tidak boleh lebih besar dari "sampai".', 'error');
        }
        $tiers[] = ['name' => $name, 'min' => $min, 'max' => $max, 'desc' => clean_text($_POST['desc'][$i] ?? '', 160)];
    }
    if (count($tiers) < 2) {
        redirect('admin/panduan-ukuran.php', 'Isi minimal dua ukuran.', 'error');
    }
    setting_set($pdo, 'size_guide', json_encode(['model_cm' => $modelCm, 'note' => $note, 'tiers' => array_slice($tiers, 0, 5)], JSON_UNESCAPED_UNICODE));
    log_admin_action($pdo, 'size_guide_update', 'settings', null, ['tiers' => count($tiers)]);
    redirect('admin/panduan-ukuran.php', 'Panduan ukuran disimpan.', 'success');
}

$sg = size_guide_data($pdo);
$rows = $sg['tiers'];
while (count($rows) < 5) {
    $rows[] = ['name' => '', 'min' => null, 'max' => null, 'desc' => ''];
}

$admin_title = 'Panduan Ukuran';
$admin_page = 'size_guide';
include __DIR__ . '/includes/admin_header.php';
?>

<?php showFlash(); ?>

<div class="admin-page-head">
    <div>
        <p class="admin-eyebrow">Tampilan beranda</p>
        <h2>Panduan Ukuran</h2>
        <p class="admin-muted">Cukup ubah angkanya. Gambar tidak berubah. Angka ini juga dipakai untuk menentukan ukuran produk dari kolom "Tinggi" di form produk (misalnya tinggi 32 cm &rarr; masuk ukuran yang kisarannya cocok). <a class="admin-link" href="<?= e(site_url('index.php#panduan-ukuran')) ?>" target="_blank" rel="noopener">Lihat di beranda</a></p>
    </div>
</div>

<form method="post" class="admin-form-stack admin-guide-form">
    <?= csrfField() ?>
    <section class="admin-card">
        <div class="admin-card-head"><h3>Ukuran</h3><span class="admin-table-sub">2–5 ukuran, urut dari kecil ke besar</span></div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Nama ukuran</th><th>Tinggi dari (cm)</th><th>Sampai (cm)</th><th>Tampil sebagai</th><th>Keterangan (opsional)</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $i => $row): ?>
                    <tr>
                        <td data-label="Nama"><input type="text" name="name[<?= $i ?>]" maxlength="40" value="<?= e($row['name']) ?>" placeholder="mis. Petite"></td>
                        <td data-label="Dari (cm)"><input type="number" name="min[<?= $i ?>]" min="0" max="999" step="0.5" inputmode="decimal" value="<?= e($row['min'] === null ? '' : (string) $row['min']) ?>" placeholder="kosong = tanpa batas bawah"></td>
                        <td data-label="Sampai (cm)"><input type="number" name="max[<?= $i ?>]" min="0" max="999" step="0.5" inputmode="decimal" value="<?= e($row['max'] === null ? '' : (string) $row['max']) ?>" placeholder="kosong = tanpa batas atas"></td>
                        <td data-label="Tampil sebagai"><strong class="admin-guide-label"><?= e($row['name'] !== '' ? size_guide_range_label($row) : '—') ?></strong></td>
                        <td data-label="Keterangan"><input type="text" name="desc[<?= $i ?>]" maxlength="160" value="<?= e($row['desc']) ?>" placeholder="mis. Mungil dan praktis"></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="admin-hint">Contoh: Petite dari <em>kosong</em> sampai 30 &rarr; tampil "&lt; 30 cm". Signature dari 30 sampai 50 &rarr; "± 30 – 50 cm". Grand dari 50 sampai <em>kosong</em> &rarr; "&gt; 50 cm". Mau Petite jadi "&lt; 40 cm"? Ganti "sampai" jadi 40 dan "dari" Signature jadi 40.</p>
    </section>

    <section class="admin-card">
        <div class="admin-card-head"><h3>Catatan</h3></div>
        <div class="admin-form-stack admin-pad">
            <label>Tinggi model di gambar (cm) <small>(tampil sebagai "Perkiraan pada model setinggi … cm")</small>
                <input type="number" name="model_cm" min="100" max="220" step="1" inputmode="numeric" value="<?= e(format_cm((float) $sg['model_cm'])) ?>">
            </label>
            <label>Catatan di samping judul <small>(satu baris = satu poin)</small>
                <textarea name="note" rows="4" maxlength="500"><?= e($sg['note']) ?></textarea>
            </label>
            <div class="admin-form-actions">
                <button class="btn btn-primary" type="submit">Simpan panduan ukuran</button>
                <button class="btn btn-ghost" type="submit" name="action" value="reset" formnovalidate onclick="return confirm('Kembalikan ke ukuran bawaan?')">Kembalikan bawaan</button>
            </div>
        </div>
    </section>
</form>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
