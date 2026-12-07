<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $action = (string) ($_POST['action'] ?? 'save');
    $old = qris_image_file($pdo);

    if ($action === 'remove') {
        setting_set($pdo, 'qris_image', '');
        if ($old !== '' && str_starts_with($old, 'qris-')) {
            @unlink(APP_ROOT . '/assets/uploads/' . basename($old));
        }
        log_admin_action($pdo, 'qris_remove', 'settings', null, []);
        redirect('admin/qris.php', 'Gambar QRIS dihapus.', 'success');
    }

    setting_set($pdo, 'qris_note', clean_text($_POST['qris_note'] ?? '', 500));
    if (!empty($_FILES['qris']['name'])) {
        $upload = handle_product_upload($_FILES['qris'], 'qris');
        if (!$upload['success']) {
            redirect('admin/qris.php', $upload['message'], 'error');
        }
        if ($upload['filename']) {
            setting_set($pdo, 'qris_image', $upload['filename']);
            if ($old !== '' && str_starts_with($old, 'qris-')) {
                @unlink(APP_ROOT . '/assets/uploads/' . basename($old));
            }
        }
    }
    log_admin_action($pdo, 'qris_update', 'settings', null, []);
    redirect('admin/qris.php', 'Pengaturan QRIS disimpan.', 'success');
}

$qris = qris_image_file($pdo);
$admin_title = 'QRIS Pembayaran';
$admin_page = 'qris';
include __DIR__ . '/includes/admin_header.php';
?>

<?php showFlash(); ?>

<div class="admin-page-head">
    <div>
        <p class="admin-eyebrow">Pembayaran</p>
        <h2>QRIS Pembayaran</h2>
        <p class="admin-muted">Toko hanya menerima pembayaran lewat QRIS. Unggah gambar QRIS sekali di sini; gambarnya ikut tersedia di tombol salin pada halaman detail pesanan.</p>
    </div>
</div>

<div class="admin-two-col admin-two-col-form">
    <section class="admin-card">
        <div class="admin-card-head"><h3>Gambar QRIS</h3></div>
        <form method="post" enctype="multipart/form-data" class="admin-form-stack">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="save">
            <label>Unggah gambar QRIS (JPG / PNG / WebP)
                <input type="file" name="qris" accept="image/jpeg,image/png,image/webp">
            </label>
            <label>Catatan tambahan di teks konfirmasi <small>(opsional)</small>
                <textarea name="qris_note" rows="3" maxlength="500" placeholder="Contoh: Pembayaran maksimal 1x24 jam setelah pesan ini dikirim."><?= e(setting($pdo, 'qris_note')) ?></textarea>
            </label>
            <button class="btn btn-primary" type="submit">Simpan</button>
        </form>
    </section>
    <section class="admin-card">
        <div class="admin-card-head"><h3>QRIS saat ini</h3></div>
        <?php if ($qris !== ''): ?>
            <div class="admin-qris-big"><img src="<?= e(upload_url($qris)) ?>" alt="QRIS pembayaran" loading="lazy"></div>
            <form method="post" class="admin-form-stack" data-confirm-form="Hapus gambar QRIS?">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="remove">
                <button class="btn btn-ghost" type="submit">Hapus QRIS</button>
            </form>
        <?php else: ?>
            <p class="admin-muted">Belum ada gambar QRIS.</p>
        <?php endif; ?>
    </section>
</div>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
