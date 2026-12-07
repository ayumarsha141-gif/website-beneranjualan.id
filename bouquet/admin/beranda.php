<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

/** Batas posisi/zoom agar nilai selalu masuk akal. */
function clamp_num(mixed $v, float $min, float $max, float $default): float
{
    return is_numeric($v) ? max($min, min($max, (float) $v)) : $default;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'hero_reset') {
        $old = trim(setting($pdo, 'hero_image'));
        foreach (['hero_image' => '', 'hero_pos_x' => '50', 'hero_pos_y' => '46', 'hero_zoom' => '1'] as $k => $v) {
            setting_set($pdo, $k, $v);
        }
        if ($old !== '' && str_starts_with($old, 'hero-')) {
            @unlink(APP_ROOT . '/assets/uploads/' . basename($old));
        }
        log_admin_action($pdo, 'home_hero_reset', 'settings', null, []);
        redirect('admin/beranda.php', 'Foto hero dikembalikan ke bawaan.', 'success');
    }

    if ($action === 'hero_save') {
        $old = trim(setting($pdo, 'hero_image'));
        $new = null;
        $upload = handle_product_upload($_FILES['hero'] ?? [], 'hero');
        if (!$upload['success']) {
            redirect('admin/beranda.php', $upload['message'], 'error');
        }
        if ($upload['filename']) {
            $new = $upload['filename'];
        } elseif ((int) ($_POST['from_product'] ?? 0) > 0) {
            $stmt = $pdo->prepare('SELECT gambar FROM produk WHERE id = ?');
            $stmt->execute([(int) $_POST['from_product']]);
            $new = $stmt->fetchColumn() ?: null;
        }
        if ($new !== null) {
            setting_set($pdo, 'hero_image', $new);
            if ($old !== '' && $old !== $new && str_starts_with($old, 'hero-')) {
                @unlink(APP_ROOT . '/assets/uploads/' . basename($old));
            }
        }
        setting_set($pdo, 'hero_pos_x', (string) clamp_num($_POST['pos_x'] ?? 50, 0, 100, 50));
        setting_set($pdo, 'hero_pos_y', (string) clamp_num($_POST['pos_y'] ?? 46, 0, 100, 46));
        setting_set($pdo, 'hero_zoom', (string) clamp_num($_POST['zoom'] ?? 1, 1, 2.5, 1));
        log_admin_action($pdo, 'home_hero_update', 'settings', null, []);
        redirect('admin/beranda.php', 'Foto hero disimpan.', 'success');
    }

    if ($action === 'new_save') {
        $mode = ($_POST['mode'] ?? 'auto') === 'manual' ? 'manual' : 'auto';
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['ids'] ?? [])))));
        $ids = array_slice($ids, 0, 12);
        if ($mode === 'manual' && !$ids) {
            redirect('admin/beranda.php', 'Pilih minimal satu produk, atau gunakan mode otomatis.', 'error');
        }
        setting_set($pdo, 'home_new_mode', $mode);
        setting_set($pdo, 'home_new_ids', implode(',', $ids));
        log_admin_action($pdo, 'home_new_update', 'settings', null, ['mode' => $mode, 'count' => count($ids)]);
        redirect('admin/beranda.php', 'Pilihan "Baru saja ditambahkan" disimpan.', 'success');
    }
    redirect('admin/beranda.php', 'Aksi tidak dikenal.', 'error');
}

$hero = trim(setting($pdo, 'hero_image'));
$heroX = (float) setting($pdo, 'hero_pos_x', '50');
$heroY = (float) setting($pdo, 'hero_pos_y', '46');
$heroZoom = max(1.0, (float) setting($pdo, 'hero_zoom', '1'));
$heroShown = $hero !== '' ? $hero : 'story-signature-nasha.jpg';
$products = $pdo->query('SELECT id, nama, kategori, gambar, created_at FROM produk WHERE is_active = 1 AND is_demo = 0 ORDER BY created_at DESC, id DESC LIMIT 300')->fetchAll();
$mode = setting($pdo, 'home_new_mode', 'auto');
$picked = home_new_ids($pdo);

$admin_title = 'Atur Beranda';
$admin_page = 'home';
include __DIR__ . '/includes/admin_header.php';
?>

<?php showFlash(); ?>

<div class="admin-page-head">
    <div>
        <p class="admin-eyebrow">Tampilan toko</p>
        <h2>Atur Beranda</h2>
        <p class="admin-muted">Ganti foto di bagian paling atas beranda dan pilih produk yang tampil di "Baru saja ditambahkan". Cover tiap momen diatur di <a class="admin-link" href="<?= e(site_url('admin/cover-momen.php')) ?>">Cover Momen</a>.</p>
    </div>
</div>

<section class="admin-card">
    <div class="admin-card-head"><h3>Foto hero (bagian "Buket untuk setiap momen berharga")</h3></div>
    <form method="post" enctype="multipart/form-data" class="admin-crop-form" data-crop-form>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="hero_save">
        <div class="admin-crop-previews">
            <figure>
                <div class="admin-crop-frame is-desktop" data-crop-frame>
                    <img src="<?= e(product_image_url($heroShown)) ?>" alt="Pratinjau hero desktop" data-crop-img>
                    <span class="admin-crop-overlay">Buket untuk setiap momen berharga.</span>
                </div>
                <figcaption>Pratinjau laptop / desktop (16:9)</figcaption>
            </figure>
            <figure>
                <div class="admin-crop-frame is-mobile" data-crop-frame>
                    <img src="<?= e(product_image_url($heroShown)) ?>" alt="Pratinjau hero HP" data-crop-img>
                    <span class="admin-crop-overlay">Buket untuk setiap momen berharga.</span>
                </div>
                <figcaption>Pratinjau HP</figcaption>
            </figure>
        </div>
        <div class="admin-crop-controls">
            <label>Unggah foto baru
                <input type="file" name="hero" accept="image/jpeg,image/png,image/webp" data-crop-file>
            </label>
            <label>atau pakai foto dari produk
                <select name="from_product" data-crop-product>
                    <option value="">— pilih produk —</option>
                    <?php foreach ($products as $p): ?>
                        <option value="<?= (int) $p['id'] ?>" data-src="<?= e(product_image_url($p['gambar'])) ?>"><?= e($p['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Geser kiri–kanan <output data-out="pos_x"><?= (int) $heroX ?>%</output>
                <input type="range" name="pos_x" min="0" max="100" step="1" value="<?= e((string) $heroX) ?>" data-crop-x>
            </label>
            <label>Geser atas–bawah <output data-out="pos_y"><?= (int) $heroY ?>%</output>
                <input type="range" name="pos_y" min="0" max="100" step="1" value="<?= e((string) $heroY) ?>" data-crop-y>
            </label>
            <label>Perbesar (zoom) <output data-out="zoom"><?= e(number_format($heroZoom, 2)) ?>×</output>
                <input type="range" name="zoom" min="1" max="2.5" step="0.05" value="<?= e((string) $heroZoom) ?>" data-crop-zoom>
            </label>
            <p class="admin-muted">Foto di-crop mengikuti bingkai pratinjau, sama seperti yang tampil di beranda. Geser dan perbesar sampai buketnya pas, lalu simpan.</p>
            <div class="admin-form-actions">
                <button class="btn btn-primary" type="submit">Simpan foto hero</button>
                <?php if ($hero !== ''): ?>
                    <button class="btn btn-ghost" type="submit" name="action" value="hero_reset" formnovalidate>Kembalikan bawaan</button>
                <?php endif; ?>
            </div>
        </div>
    </form>
</section>

<section class="admin-card">
    <div class="admin-card-head"><h3>Produk di "Baru saja ditambahkan"</h3><span class="admin-table-sub">Maksimal 12 produk</span></div>
    <form method="post" class="admin-form-stack" data-new-form>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="new_save">
        <div class="admin-radio-row">
            <label class="admin-check-inline"><input type="radio" name="mode" value="auto" <?= $mode !== 'manual' ? 'checked' : '' ?>> <span><strong>Otomatis</strong> — 8 produk terbaru yang ditambahkan</span></label>
            <label class="admin-check-inline"><input type="radio" name="mode" value="manual" <?= $mode === 'manual' ? 'checked' : '' ?>> <span><strong>Pilih sendiri</strong> — centang produk di bawah</span></label>
        </div>
        <div class="admin-pick" data-pick>
            <input type="search" class="admin-pick-search" placeholder="Cari produk…" data-pick-search aria-label="Cari produk">
            <p class="admin-muted"><span data-pick-count><?= count($picked) ?></span>/12 dipilih</p>
            <div class="admin-pick-list">
                <?php foreach ($products as $p): ?>
                <label class="admin-pick-item" data-pick-item data-name="<?= e(mb_strtolower($p['nama'])) ?>">
                    <input type="checkbox" name="ids[]" value="<?= (int) $p['id'] ?>" <?= in_array((int) $p['id'], $picked, true) ? 'checked' : '' ?>>
                    <img src="<?= e(product_image_url($p['gambar'])) ?>" alt="" width="44" height="55" loading="lazy">
                    <span><strong><?= e($p['nama']) ?></strong><small><?= e($p['kategori']) ?> · ditambahkan <?= e(format_date($p['created_at'], 'd M Y')) ?></small></span>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
        <button class="btn btn-primary" type="submit">Simpan pilihan</button>
    </form>
</section>

<script src="<?= e(asset_url('admin-crop.js')) ?>?v=1" defer></script>
<?php include __DIR__ . '/includes/admin_footer.php'; ?>
