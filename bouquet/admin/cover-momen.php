<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/occasions.php';
requireAdmin();
occasion_covers_ensure($pdo);

$defs = occasion_defs();
$labels = array_column($defs, 'label');
/** Momen dengan kotak lebar di beranda (rasio bingkai pratinjau). */
$wideLabels = ['Hand Bouquet', "Teacher's Day", "Mother's Day"];

/** Hapus file cover lama bila memang diunggah khusus untuk cover (bukan foto produk). */
function cover_delete_old(?string $filename): void
{
    $filename = (string) $filename;
    if ($filename !== '' && str_starts_with($filename, 'cover-') && basename($filename) === $filename) {
        $path = APP_ROOT . '/assets/uploads/' . $filename;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $label = (string) ($_POST['label'] ?? '');
    $action = (string) ($_POST['action'] ?? 'save');
    if (!in_array($label, $labels, true)) {
        redirect('admin/cover-momen.php', 'Momen tidak dikenal.', 'error');
    }

    $current = $pdo->prepare('SELECT image FROM occasion_covers WHERE label = ?');
    $current->execute([$label]);
    $old = $current->fetchColumn() ?: null;

    if ($action === 'reset') {
        $pdo->prepare('DELETE FROM occasion_covers WHERE label = ?')->execute([$label]);
        cover_delete_old($old);
        log_admin_action($pdo, 'occasion_cover_reset', 'occasion', null, ['label' => $label]);
        redirect('admin/cover-momen.php', 'Cover ' . $label . ' dikembalikan ke otomatis.', 'success');
    }

    $newImage = null;
    $upload = handle_product_upload($_FILES['cover'] ?? [], 'cover');
    if (!$upload['success']) {
        redirect('admin/cover-momen.php', $upload['message'], 'error');
    }
    if ($upload['filename']) {
        $newImage = $upload['filename'];
    } else {
        $pid = (int) ($_POST['from_product'] ?? 0);
        if ($pid > 0) {
            $stmt = $pdo->prepare('SELECT gambar FROM produk WHERE id = ?');
            $stmt->execute([$pid]);
            $newImage = $stmt->fetchColumn() ?: null;
        }
    }
    // Tanpa foto baru: tetap boleh menyimpan geser/zoom untuk foto yang sudah ada.
    if (!$newImage) {
        $newImage = $old;
    }
    if (!$newImage) {
        redirect('admin/cover-momen.php', 'Pilih foto untuk diunggah, atau pilih salah satu produk.', 'error');
    }
    $posX = (int) max(0, min(100, (int) ($_POST['pos_x'] ?? 50)));
    $posY = (int) max(0, min(100, (int) ($_POST['pos_y'] ?? 50)));
    $zoom = max(1.0, min(2.5, (float) ($_POST['zoom'] ?? 1)));

    $pdo->prepare(
        'INSERT INTO occasion_covers (label, image, pos_x, pos_y, zoom, updated_at) VALUES (?, ?, ?, ?, ?, NOW())
         ON DUPLICATE KEY UPDATE image = VALUES(image), pos_x = VALUES(pos_x), pos_y = VALUES(pos_y), zoom = VALUES(zoom), updated_at = NOW()'
    )->execute([$label, $newImage, $posX, $posY, $zoom]);
    if ($old && $old !== $newImage) {
        cover_delete_old($old);
    }
    log_admin_action($pdo, 'occasion_cover_update', 'occasion', null, ['label' => $label]);
    redirect('admin/cover-momen.php', 'Cover ' . $label . ' diperbarui.', 'success');
}

$covers = occasion_cover_rows($pdo);
$products = $pdo->query('SELECT id, nama, kategori, gambar FROM produk WHERE is_active = 1 AND is_demo = 0 ORDER BY nama LIMIT 300')->fetchAll();

$admin_title = 'Cover Momen';
$admin_page = 'occasion_covers';
include __DIR__ . '/includes/admin_header.php';
?>

<?php showFlash(); ?>

<div class="admin-page-head">
    <div>
        <p class="admin-eyebrow">Tampilan beranda</p>
        <h2>Cover Momen</h2>
        <p class="admin-muted">Atur foto di kotak Valentine, Birthday, dan seterusnya. Pilih foto, lalu geser dan perbesar di pratinjau sampai pas. Bingkai pratinjau berbentuk sama dengan kotak di beranda.</p>
    </div>
</div>

<div class="cover-admin-grid">
<?php foreach ($defs as $def):
    $label = $def['label'];
    $row = $covers[$label] ?? null;
    $custom = $row['image'] ?? null;
    $auto = $custom ? null : occasion_auto_image($pdo, $def);
    $shown = $custom ?? $auto;
    $isWide = in_array($label, $wideLabels, true);
    $px = $row['x'] ?? 50; $py = $row['y'] ?? 50; $pz = $row['zoom'] ?? 1.0;
?>
    <section class="admin-card cover-admin-card<?= $isWide ? ' is-wide' : '' ?>">
        <form method="post" enctype="multipart/form-data" class="admin-crop-form admin-crop-form-compact" data-crop-form>
            <?= csrfField() ?>
            <input type="hidden" name="label" value="<?= e($label) ?>">
            <div class="admin-crop-frame <?= $isWide ? 'is-tile-wide' : 'is-tile' ?>" data-crop-frame>
                <img src="<?= e(product_image_url($shown)) ?>" alt="Pratinjau cover <?= e($label) ?>" data-crop-img>
                <span class="admin-crop-overlay"><?= e($label) ?></span>
            </div>
            <p class="admin-muted cover-admin-status">
                <?= $custom ? 'Cover diatur manual.' : ($auto ? 'Otomatis, dari produk yang cocok.' : 'Belum ada produk yang cocok, memakai foto cadangan.') ?>
            </p>
            <div class="admin-crop-controls">
                <label>Unggah foto baru
                    <input type="file" name="cover" accept="image/jpeg,image/png,image/webp" data-crop-file>
                </label>
                <label>atau pakai foto dari produk
                    <select name="from_product" data-crop-product>
                        <option value="">— pilih produk —</option>
                        <?php foreach ($products as $p): ?>
                            <option value="<?= (int) $p['id'] ?>" data-src="<?= e(product_image_url($p['gambar'])) ?>"><?= e($p['nama']) ?> (<?= e($p['kategori']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Geser kiri–kanan <output data-out="pos_x"><?= (int) $px ?>%</output>
                    <input type="range" name="pos_x" min="0" max="100" value="<?= (int) $px ?>" data-crop-x>
                </label>
                <label>Geser atas–bawah <output data-out="pos_y"><?= (int) $py ?>%</output>
                    <input type="range" name="pos_y" min="0" max="100" value="<?= (int) $py ?>" data-crop-y>
                </label>
                <label>Perbesar <output data-out="zoom"><?= e(number_format($pz, 2)) ?>×</output>
                    <input type="range" name="zoom" min="1" max="2.5" step="0.05" value="<?= e((string) $pz) ?>" data-crop-zoom>
                </label>
                <div class="cover-admin-actions">
                    <button class="btn btn-primary" type="submit" name="action" value="save">Simpan cover</button>
                    <?php if ($custom): ?>
                        <button class="btn btn-outline" type="submit" name="action" value="reset" formnovalidate>Kembalikan otomatis</button>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </section>
<?php endforeach; ?>
</div>

<script src="<?= e(asset_url('admin-crop.js')) ?>?v=1" defer></script>
<?php include __DIR__ . '/includes/admin_footer.php'; ?>
