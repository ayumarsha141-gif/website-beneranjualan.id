<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/testimonials.php';
requireAdmin();
testimonials_ensure_table($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $action = $_POST['action'] ?? 'save';
    $id = (int) ($_POST['testimonial_id'] ?? 0);

    if ($action === 'toggle' && $id > 0) {
        $pdo->prepare('UPDATE testimonials SET is_active = 1 - is_active, updated_at = NOW() WHERE id = ?')->execute([$id]);
        redirect('admin/testimoni.php', 'Status testimoni diubah.', 'success');
    }
    if ($action === 'delete' && $id > 0) {
        $pdo->prepare('DELETE FROM testimonials WHERE id = ?')->execute([$id]);
        log_admin_action($pdo, 'testimonial_delete', 'testimonial', $id, []);
        redirect('admin/testimoni.php', 'Testimoni dihapus.', 'success');
    }

    $nama = clean_text($_POST['nama'] ?? '', 100);
    $kota = clean_text($_POST['kota'] ?? '', 100);
    $momen = clean_text($_POST['momen'] ?? '', 100);
    $isi = clean_text($_POST['isi'] ?? '', 1000);
    $rating = min(5, max(1, (int) ($_POST['rating'] ?? 5)));
    $sort = (int) ($_POST['sort_order'] ?? 0);
    $active = !empty($_POST['is_active']) ? 1 : 0;

    if (mb_strlen($nama) < 2 || mb_strlen($isi) < 10) {
        flash('Nama dan isi testimoni (min. 10 karakter) wajib diisi.', 'error');
        redirect('admin/testimoni.php' . ($id ? '?edit=' . $id : ''));
    }

    if ($id > 0) {
        $pdo->prepare('UPDATE testimonials SET nama=?, kota=?, momen=?, isi=?, rating=?, sort_order=?, is_active=?, updated_at=NOW() WHERE id=?')
            ->execute([$nama, $kota, $momen, $isi, $rating, $sort, $active, $id]);
        log_admin_action($pdo, 'testimonial_update', 'testimonial', $id, ['nama' => $nama]);
        redirect('admin/testimoni.php', 'Testimoni diperbarui.', 'success');
    }
    $pdo->prepare('INSERT INTO testimonials (nama, kota, momen, isi, rating, sort_order, is_active, created_at, updated_at) VALUES (?,?,?,?,?,?,?,NOW(),NOW())')
        ->execute([$nama, $kota, $momen, $isi, $rating, $sort, $active]);
    log_admin_action($pdo, 'testimonial_create', 'testimonial', (int) $pdo->lastInsertId(), ['nama' => $nama]);
    redirect('admin/testimoni.php', 'Testimoni ditambahkan.', 'success');
}

$editId = (int) ($_GET['edit'] ?? 0);
$edit = null;
if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM testimonials WHERE id = ?');
    $stmt->execute([$editId]);
    $edit = $stmt->fetch() ?: null;
}
$rows = $pdo->query("SELECT * FROM testimonials ORDER BY (source = 'customer' AND is_active = 0) DESC, sort_order, id DESC")->fetchAll();
$pending = testimonials_pending_count($pdo);

$admin_title = 'Testimoni';
$admin_page = 'testimonials';
include __DIR__ . '/includes/admin_header.php';
?>

<?php showFlash(); ?>

<div class="admin-page-head">
    <div>
        <p class="admin-eyebrow">Konten</p>
        <h2>Testimoni pelanggan <span class="admin-count"><?= count($rows) ?></span></h2>
        <p class="admin-muted">Pelanggan bisa mengirim cerita lewat form di beranda. Kiriman baru berstatus <strong>Menunggu</strong> dan belum tampil. Klik <strong>Tampilkan</strong> pada yang ingin ditayangkan, atau <strong>Hapus</strong> bila tidak layak.<?= $pending > 0 ? ' <strong>' . (int) $pending . ' menunggu ditinjau.</strong>' : '' ?></p>
    </div>
</div>

<div class="admin-two-col admin-two-col-form">
    <section class="admin-card">
        <div class="admin-card-head">
            <h3><?= $edit ? 'Edit testimoni' : 'Testimoni baru' ?></h3>
            <?php if ($edit): ?><a class="admin-link" href="<?= e(site_url('admin/testimoni.php')) ?>">Batal edit</a><?php endif; ?>
        </div>
        <form method="post" class="admin-form-stack">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="testimonial_id" value="<?= (int) ($edit['id'] ?? 0) ?>">
            <label>Nama pelanggan
                <input type="text" name="nama" required maxlength="100" value="<?= e($edit['nama'] ?? '') ?>">
            </label>
            <label>Kota
                <input type="text" name="kota" maxlength="100" value="<?= e($edit['kota'] ?? '') ?>">
            </label>
            <label>Momen (mis. Wisuda)
                <input type="text" name="momen" maxlength="100" value="<?= e($edit['momen'] ?? '') ?>">
            </label>
            <label>Isi testimoni
                <textarea name="isi" rows="5" required minlength="10" maxlength="1000"><?= e($edit['isi'] ?? '') ?></textarea>
            </label>
            <label>Rating (1–5)
                <input type="number" name="rating" min="1" max="5" value="<?= (int) ($edit['rating'] ?? 5) ?>">
            </label>
            <label>Urutan
                <input type="number" name="sort_order" step="1" value="<?= (int) ($edit['sort_order'] ?? 0) ?>">
            </label>
            <label class="admin-check-inline"><input type="checkbox" name="is_active" value="1" <?= !$edit || (int) $edit['is_active'] ? 'checked' : '' ?>> Tampil di beranda</label>
            <button class="btn btn-primary btn-block" type="submit"><?= $edit ? 'Simpan perubahan' : 'Tambah testimoni' ?></button>
        </form>
    </section>

    <section class="admin-card">
        <div class="admin-card-head"><h3>Daftar testimoni</h3></div>
        <?php if ($rows): ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Pelanggan</th><th>Isi</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><strong><?= e($r['nama']) ?></strong><br><span class="admin-muted"><?= e(trim($r['momen'] . ' ' . ($r['kota'] !== '' ? '· ' . $r['kota'] : ''))) ?></span><?php if (($r['source'] ?? '') === 'customer' && ($r['kontak'] ?? '') !== ''): ?><br><span class="admin-muted">Kontak: <?= e($r['kontak']) ?></span><?php endif; ?></td>
                        <td><?= e(excerpt((string) $r['isi'], 90)) ?></td>
                        <td><?php if ((int) $r['is_active']): ?>Tampil<?php elseif (($r['source'] ?? '') === 'customer'): ?><strong>Menunggu</strong><?php else: ?>Disembunyikan<?php endif; ?></td>
                        <td>
                            <a class="admin-link" href="<?= e(site_url('admin/testimoni.php?edit=' . (int) $r['id'])) ?>">Edit</a>
                            <form method="post" style="display:inline">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="testimonial_id" value="<?= (int) $r['id'] ?>">
                                <button class="admin-link" type="submit"><?= (int) $r['is_active'] ? 'Sembunyikan' : 'Tampilkan' ?></button>
                            </form>
                            <form method="post" style="display:inline" onsubmit="return confirm('Hapus testimoni ini?')">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="testimonial_id" value="<?= (int) $r['id'] ?>">
                                <button class="admin-link" type="submit">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
            <p class="admin-muted">Belum ada testimoni.</p>
        <?php endif; ?>
    </section>
</div>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
