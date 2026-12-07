<?php
require_once __DIR__ . '/includes/config.php';

$page_title = 'Buket Bunga untuk Momen yang Berarti';
$meta_description = 'Katalog buket bunga Beneranjualan.id. Pilih buket, cek stok, dan pesan dengan konfirmasi admin.';
$current_page = 'home';
$body_class = 'home-page';
$canonical_url = site_url();

/* Semua produk aktif (bukan demo) diambil sekali, lalu dikelompokkan di PHP. */
$all_products = $pdo->query(
    "SELECT p.*, c.slug AS category_slug
     FROM produk p LEFT JOIN categories c ON c.id = p.category_id
     WHERE p.is_active = 1 AND p.is_demo = 0
     ORDER BY p.is_featured DESC, p.created_at DESC, p.id DESC LIMIT 200"
)->fetchAll();

$featured = array_slice($all_products, 0, 8);
ensure_product_categories_table($pdo);

$categories = $pdo->query(
    "SELECT c.*, COUNT(p.id) AS product_count
     FROM categories c
     LEFT JOIN produk p ON (p.category_id = c.id OR EXISTS (SELECT 1 FROM product_categories pc WHERE pc.produk_id = p.id AND pc.category_id = c.id))
          AND p.is_active = 1 AND p.is_demo = 0
     WHERE c.is_active = 1
     GROUP BY c.id
     HAVING COUNT(p.id) > 0
     ORDER BY c.sort_order, c.nama"
)->fetchAll();

/* Produk per kategori untuk tab + gambar tile kategori. */
$by_category = group_products_by_category($pdo, $all_products);

$store_name = setting($pdo, 'store_name', SITE_NAME);
$tagline = trim(setting($pdo, 'tagline'));
$store_wa = whatsapp_url($pdo, 'Halo, saya ingin bertanya tentang buket.');
$contact_email = trim(setting($pdo, 'contact_email'));
$contact_phone = trim(setting($pdo, 'contact_phone'));
$contact_address = trim(setting($pdo, 'address'));
$contact_hours = trim(setting($pdo, 'operating_hours'));
$has_contact = $store_wa !== '' || $contact_email !== '' || $contact_phone !== '' || $contact_address !== '';
$shipping_note = trim(setting($pdo, 'shipping_note'));

/* Produk terbaru yang dimasukkan admin (urut tanggal input, bukan featured). */
$new_ids = home_new_ids($pdo);
if ($new_ids) {
    $in = implode(',', array_fill(0, count($new_ids), '?'));
    $stmt = $pdo->prepare("SELECT p.*, c.slug AS category_slug FROM produk p LEFT JOIN categories c ON c.id = p.category_id WHERE p.id IN ($in) AND p.is_active = 1 AND p.is_demo = 0 ORDER BY p.created_at DESC, p.id DESC");
    $stmt->execute($new_ids);
    $latest = $stmt->fetchAll();
} else {
    $latest = [];
}
if (!$latest) {
    $latest = $pdo->query(
        "SELECT p.*, c.slug AS category_slug
         FROM produk p LEFT JOIN categories c ON c.id = p.category_id
         WHERE p.is_active = 1 AND p.is_demo = 0
         ORDER BY p.created_at DESC, p.id DESC LIMIT 8"
    )->fetchAll();
}

/* Hero: satu foto latar penuh. Ganti file assets/images/hero-bg.jpg untuk mengubahnya. */
$hero_file = trim(setting($pdo, 'hero_image')) ?: 'hero-bg.jpg';
$hero_slides = [
    ['file' => $hero_file, 'alt' => 'Buket Beneranjualan.id'],
];
$hero_style = sprintf(
    '--hero-x: %s%%; --hero-y: %s%%; --hero-zoom: %s;',
    (float) setting($pdo, 'hero_pos_x', '50'),
    (float) setting($pdo, 'hero_pos_y', '46'),
    max(1.0, (float) setting($pdo, 'hero_zoom', '1'))
);

/* Hero video (opsional): taruh file di assets/videos/hero.mp4 (+ hero.webm bila ada). */
$hero_video_mp4 = is_file(__DIR__ . '/assets/videos/hero.mp4') ? asset_url('videos/hero.mp4') . '?v=' . filemtime(__DIR__ . '/assets/videos/hero.mp4') : '';
$hero_video_webm = is_file(__DIR__ . '/assets/videos/hero.webm') ? asset_url('videos/hero.webm') . '?v=' . filemtime(__DIR__ . '/assets/videos/hero.webm') : '';
$has_hero_video = $hero_video_mp4 !== '' || $hero_video_webm !== '';

/* Mosaic momen. Foto & tautan diambil otomatis dari kategori/produk yang cocok. */
require_once __DIR__ . '/includes/occasions.php';
$occasion_defs = occasion_defs();
$occasion_fallbacks = ['story-signature-nasha.jpg', 'story-grand-suflosha.jpg', 'story-petite-clawsha.jpg'];
$occasions = [];
$tab_groups = [];
$used_cat_ids = [];
$cover_rows = occasion_cover_rows($pdo);
foreach ($occasion_defs as $oi => $def) {
    $match_cat = occasion_match_category($categories, $def);
    $items = [];
    if ($match_cat) {
        $items = $by_category[(int) $match_cat['id']] ?? [];
    } else {
        foreach ($all_products as $p) {
            $hay = mb_strtolower($p['nama'] . ' ' . $p['kategori']);
            foreach ($def['keys'] as $k) {
                if (str_contains($hay, $k)) { $items[] = $p; break; }
            }
        }
    }
    $occasions[] = [
        'label' => $def['label'],
        'url' => occasion_catalog_url($match_cat, $def),
        'image' => $cover_rows[$def['label']]['image'] ?? ($items ? $items[0]['gambar'] : $occasion_fallbacks[$oi % count($occasion_fallbacks)]),
        'style' => isset($cover_rows[$def['label']])
            ? sprintf('--cx: %d%%; --cy: %d%%; --cz: %s;', $cover_rows[$def['label']]['x'], $cover_rows[$def['label']]['y'], $cover_rows[$def['label']]['zoom'])
            : '',
    ];
    /* Tab koleksi: ketujuh momen selalu ada, walau belum ada produknya. */
    $tab_groups[] = [
        'key' => 'o-' . $def['slug'],
        'label' => $match_cat ? $match_cat['nama'] : $def['label'],
        'items' => $items,
        'url' => occasion_catalog_url($match_cat, $def),
        'more' => 'Lihat semua ' . ($match_cat ? $match_cat['nama'] : $def['label']),
    ];
    if ($match_cat) {
        $used_cat_ids[(int) $match_cat['id']] = true;
    }
}
/* Kategori lain (di luar tujuh momen) tetap ikut sebagai tab. */
foreach ($categories as $cat) {
    if (isset($used_cat_ids[(int) $cat['id']])) {
        continue;
    }
    $tab_groups[] = [
        'key' => (string) (int) $cat['id'],
        'label' => $cat['nama'],
        'items' => $by_category[(int) $cat['id']] ?? [],
        'url' => site_url('katalog.php?kategori=' . urlencode($cat['slug'])),
        'more' => 'Lihat semua ' . $cat['nama'],
    ];
}

require_once __DIR__ . '/includes/testimonials.php';
$testimonials = testimonials_active($pdo, 6);

include __DIR__ . '/includes/header.php';
?>

<section class="bw-hero<?= $has_hero_video ? ' has-video' : '' ?>" aria-label="Pengantar toko" style="<?= e($hero_style) ?>">
    <div class="bw-hero-bg" aria-hidden="true">
        <?php if ($has_hero_video): ?>
            <?php $hp0 = product_image_url($hero_slides[0]['file']); ?>
            <video class="bw-hero-video" autoplay muted loop playsinline preload="metadata" poster="<?= e($hp0) ?>" data-hero-video>
                <?php if ($hero_video_webm !== ''): ?><source src="<?= e($hero_video_webm) ?>" type="video/webm"><?php endif; ?>
                <?php if ($hero_video_mp4 !== ''): ?><source src="<?= e($hero_video_mp4) ?>" type="video/mp4"><?php endif; ?>
            </video>
        <?php else: ?>
            <?php foreach ($hero_slides as $i => $slide): ?>
                <?php $hs = product_image_srcset($slide['file']); ?>
                <picture class="bw-hero-panel bw-hero-panel-<?= $i + 1 ?>">
                    <?php if ($hs !== ''): ?><source type="image/webp" srcset="<?= e($hs) ?>" sizes="(min-width: 861px) 34vw, 100vw"><?php endif; ?>
                    <img src="<?= e(product_image_url($slide['file'])) ?>" alt="" <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?> decoding="async">
                </picture>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <div class="bw-hero-overlay"></div>
    <div class="container bw-hero-content">
        <p class="eyebrow"><?= e($tagline !== '' ? $tagline : 'Toko buket online') ?></p>
        <h1>Buket untuk setiap <em>momen berharga.</em></h1>
        <p class="bw-hero-sub">
            <?= e($store_name) ?> menyediakan buket untuk ulang tahun, wisuda, anniversary,
            dan hadiah spesial. Pilih dari katalog, atau minta rangkaian sesuai warna dan budget Anda.
        </p>
        <div class="bw-hero-actions">
            <a class="btn btn-light btn-lg" href="#baru-masuk">
                Lihat yang terbaru <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"></use></svg>
            </a>
            <a class="btn btn-ghost-light btn-lg" href="<?= e(site_url('katalog.php')) ?>">Semua koleksi</a>
        </div>
    </div>
    <?php if ($has_hero_video): ?>
    <button class="bw-hero-toggle" type="button" data-hero-toggle aria-pressed="false" aria-label="Jeda video latar">
        <span data-hero-toggle-label>Jeda</span>
    </button>
    <?php endif; ?>
</section>

<section class="bw-services" aria-label="Layanan toko">
    <div class="container bw-services-grid">
        <div class="bw-service">
            <span class="bw-service-icon"><svg class="icon" aria-hidden="true"><use href="#i-truck"></use></svg></span>
            <div>
                <h3>Pengiriman terkonfirmasi</h3>
                <p>Jadwal dan ongkos kirim dipastikan admin sebelum pesanan diproses.</p>
            </div>
        </div>
        <div class="bw-service">
            <span class="bw-service-icon"><svg class="icon" aria-hidden="true"><use href="#i-flower"></use></svg></span>
            <div>
                <h3>Bisa request custom</h3>
                <p>Sampaikan warna, ukuran, dan budget untuk dikonfirmasi toko.</p>
            </div>
        </div>
        <div class="bw-service">
            <span class="bw-service-icon"><svg class="icon" aria-hidden="true"><use href="#i-whatsapp"></use></svg></span>
            <div>
                <h3>Dibantu admin</h3>
                <p>Admin membantu memilih buket dan mengecek ketersediaan sebelum Anda membayar.</p>
            </div>
        </div>
    </div>
</section>

<section class="bw-occasions" id="momen" aria-labelledby="occ-h">
    <div class="container">
        <div class="bw-occ-panel">
            <div class="bw-occ-grid">
                <div class="bw-occ-head">
                    <h2 id="occ-h">Temukan buket yang pas untuk setiap momen</h2>
                </div>
                <?php foreach ($occasions as $oi => $occ): ?>
                <a class="bw-occ-tile bw-occ-tile--<?= $oi + 1 ?>" href="<?= e($occ['url']) ?>">
                    <picture>
                        <?php $os = product_image_srcset($occ['image']); if ($os !== ''): ?><source type="image/webp" srcset="<?= e($os) ?>" sizes="(min-width: 861px) 25vw, 50vw"><?php endif; ?>
                        <img src="<?= e(product_image_url($occ['image'])) ?>" alt="" loading="lazy" decoding="async"<?= $occ['style'] !== '' ? ' style="' . e($occ['style']) . '"' : '' ?>>
                    </picture>
                    <span class="bw-occ-label"><?= e($occ['label']) ?></span>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<?php if ($latest): ?>
<section class="bw-section" id="baru-masuk">
    <div class="container">
        <div class="bw-head">
            <span class="bw-kicker">Baru masuk</span>
            <h2>Baru saja ditambahkan</h2>
            <p>Buket terbaru yang masuk ke katalog kami.</p>
        </div>
        <div class="bw-row-wrap" data-bw-row aria-roledescription="carousel" aria-label="Produk terbaru">
            <button class="bw-row-btn is-prev" type="button" data-row-prev aria-label="Geser ke kiri"><svg class="icon" aria-hidden="true" style="transform:rotate(180deg)"><use href="#i-arrow-right"></use></svg></button>
            <div class="bw-row" data-row-track tabindex="0" role="group" aria-label="Daftar produk terbaru">
                <?php $card_is_new = true; foreach ($latest as $index => $product): ?>
                    <div class="bw-row-item" role="group" aria-roledescription="slide" aria-label="<?= $index + 1 ?> dari <?= count($latest) ?>"><?php include __DIR__ . '/includes/product-card.php'; ?></div>
                <?php endforeach; $card_is_new = false; ?>
            </div>
            <button class="bw-row-btn is-next" type="button" data-row-next aria-label="Geser ke kanan"><svg class="icon" aria-hidden="true"><use href="#i-arrow-right"></use></svg></button>
            <p class="visually-hidden" data-row-status role="status" aria-live="polite"></p>
        </div>
        <div class="bw-more"><a class="btn btn-outline" href="<?= e(site_url('katalog.php')) ?>">Lihat semua produk</a></div>
    </div>
</section>
<?php endif; ?>

<?php if ($all_products): ?>
<section class="bw-section" id="koleksi">
    <div class="container" data-bw-tabs>
        <div class="bw-head">
            <span class="bw-kicker">Koleksi kami</span>
            <h2>Pilihan produk terbaru</h2>
            <p>Lihat koleksi berdasarkan kategori.</p>
        </div>

        <ul class="bw-tabs" role="tablist" aria-label="Kategori produk">
            <li role="presentation">
                <button class="bw-tab" type="button" role="tab" id="bw-tab-all" aria-controls="bw-panel-all" aria-selected="true">Semua</button>
            </li>
            <?php foreach ($tab_groups as $tg): ?>
            <li role="presentation">
                <button class="bw-tab" type="button" role="tab" id="bw-tab-<?= e($tg['key']) ?>" aria-controls="bw-panel-<?= e($tg['key']) ?>" aria-selected="false" tabindex="-1"><?= e($tg['label']) ?></button>
            </li>
            <?php endforeach; ?>
        </ul>

        <div class="bw-panel" role="tabpanel" id="bw-panel-all" aria-labelledby="bw-tab-all" data-collapsible>
            <div class="bw-grid">
                <?php foreach ($all_products as $product): ?>
                    <?php include __DIR__ . '/includes/product-card.php'; ?>
                <?php endforeach; ?>
            </div>
            <div class="bw-more">
                <a class="btn btn-primary" href="<?= e(site_url('katalog.php')) ?>">Lihat semua produk</a>
            </div>
        </div>

        <?php foreach ($tab_groups as $tg): ?>
        <div class="bw-panel" role="tabpanel" id="bw-panel-<?= e($tg['key']) ?>" aria-labelledby="bw-tab-<?= e($tg['key']) ?>" data-collapsible hidden>
            <?php if ($tg['items']): ?>
            <div class="bw-grid">
                <?php foreach ($tg['items'] as $product): ?>
                    <?php include __DIR__ . '/includes/product-card.php'; ?>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <p class="bw-panel-empty">Buket untuk momen <?= e($tg['label']) ?> belum tersedia. Lihat koleksi lainnya di katalog.</p>
            <?php endif; ?>
            <div class="bw-more">
                <a class="btn btn-primary" href="<?= e($tg['items'] ? $tg['url'] : site_url('katalog.php')) ?>"><?= e($tg['items'] ? $tg['more'] : 'Lihat semua produk') ?></a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>
<?php else: ?>
<section class="bw-section" id="koleksi">
    <div class="container">
        <div class="empty-state">
            <svg class="icon icon-lg" aria-hidden="true"><use href="#i-flower"></use></svg>
            <h3>Belum ada produk yang ditampilkan</h3>
            <p>Admin perlu menambahkan produk aktif terlebih dahulu.</p>
        </div>
    </div>
</section>
<?php endif; ?>

<?php include __DIR__ . '/includes/size-guide.php'; ?>

<section class="bw-section is-soft" id="cara-pesan">
    <div class="container">
        <div class="bw-head">
            <span class="bw-kicker">Cara pesan</span>
            <h2>Empat langkah mudah</h2>
        </div>
        <ol class="bw-steps">
            <li class="bw-step">
                <span class="bw-step-icon"><svg class="icon" aria-hidden="true"><use href="#i-flower"></use></svg><b>1</b></span>
                <h3>Pilih buket</h3>
                <p>Lihat katalog per momen, buka detail produk, lalu tekan <strong>Tambah</strong> ke keranjang.</p>
            </li>
            <li class="bw-step">
                <span class="bw-step-icon"><svg class="icon" aria-hidden="true"><use href="#i-cart"></use></svg><b>2</b></span>
                <h3>Checkout</h3>
                <p>Isi data penerima, alamat, tanggal, dan pesan kartu. Total dihitung dari harga terbaru.</p>
            </li>
            <li class="bw-step">
                <span class="bw-step-icon"><svg class="icon" aria-hidden="true"><use href="#i-whatsapp"></use></svg><b>3</b></span>
                <h3>Konfirmasi admin</h3>
                <p>Admin mengecek ketersediaan, jadwal, dan ongkos kirim, lalu menghubungi Anda.</p>
            </li>
            <li class="bw-step">
                <span class="bw-step-icon"><svg class="icon" aria-hidden="true"><use href="#i-truck"></use></svg><b>4</b></span>
                <h3>Bayar &amp; terima</h3>
                <p>Bayar lewat QRIS sesuai total akhir dari admin. Setelah diverifikasi, pesanan diproses dan dikirim.</p>
            </li>
        </ol>
        <div class="bw-more"><a class="btn btn-primary" href="<?= e(site_url('katalog.php')) ?>">Mulai pilih buket</a></div>
    </div>
</section>

<section class="bw-section is-soft" id="cerita-pelanggan">
    <div class="container">
        <div class="bw-head">
            <span class="bw-kicker">Cerita pelanggan</span>
            <h2>Stories from our happy customers</h2>
            <p>Kata mereka yang sudah mengirim dan menerima buket dari kami.</p>
        </div>
        <?php $story_flash = !empty($_SESSION['flash']); showFlash(); ?>
        <?php if ($testimonials): ?>
        <div class="bw-stories">
            <?php foreach ($testimonials as $t): ?>
            <figure class="bw-story">
                <div class="bw-stars" role="img" aria-label="Rating <?= (int) $t['rating'] ?> dari 5"><?= str_repeat('★', (int) $t['rating']) ?><span><?= str_repeat('★', 5 - (int) $t['rating']) ?></span></div>
                <blockquote><p><?= nl2br(e((string) $t['isi'])) ?></p></blockquote>
                <figcaption>
                    <span class="bw-story-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) $t['nama'], 0, 1))) ?></span>
                    <span>
                        <strong><?= e($t['nama']) ?></strong>
                        <small><?= e(trim($t['momen'] . ($t['momen'] !== '' && $t['kota'] !== '' ? ' · ' : '') . $t['kota'])) ?></small>
                    </span>
                </figcaption>
            </figure>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="bw-stories-empty">
            <p>Belum ada cerita yang ditayangkan. Jadilah yang pertama berbagi!</p>
        </div>
        <?php endif; ?>

        <details class="bw-story-form" id="tulis-cerita"<?= $story_flash ? ' open' : '' ?>>
            <summary class="btn btn-primary">Tulis ceritamu</summary>
            <form method="post" action="<?= e(site_url('kirim_testimoni.php')) ?>" class="bw-story-fields" aria-label="Kirim cerita pelanggan">
                <?= csrfField() ?>
                <div class="bw-hp" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                <label>Nama
                    <input type="text" name="nama" required maxlength="100" autocomplete="name" placeholder="Nama kamu">
                </label>
                <label>Kota <small>(opsional)</small>
                    <input type="text" name="kota" maxlength="100" placeholder="Denpasar">
                </label>
                <label>Momen
                    <select name="momen">
                        <?php foreach ($occasion_defs as $od): ?><option><?= e($od['label']) ?></option><?php endforeach; ?>
                        <option>Lainnya</option>
                    </select>
                </label>
                <label>Penilaian
                    <select name="rating">
                        <option value="5">★★★★★ Sangat puas</option>
                        <option value="4">★★★★ Puas</option>
                        <option value="3">★★★ Cukup</option>
                    </select>
                </label>
                <label class="bw-field-full">Kesan &amp; pesan
                    <textarea name="isi" rows="4" required minlength="10" maxlength="1000" placeholder="Ceritakan pengalamanmu memesan buket kami…"></textarea>
                </label>
                <label class="bw-field-full">WhatsApp / email <small>(opsional, hanya untuk admin, tidak ditampilkan)</small>
                    <input type="text" name="kontak" maxlength="120">
                </label>
                <p class="bw-field-full bw-form-note">Ceritamu akan ditinjau admin lebih dulu sebelum tampil di sini.</p>
                <button class="btn btn-primary bw-field-full" type="submit">Kirim cerita</button>
            </form>
        </details>
    </div>
</section>

<?php
$ig_url = trim(setting($pdo, 'instagram'));
if ($ig_url === '') { $ig_url = 'https://instagram.com/beneranjualan.id'; }
$ig_handle = '@' . trim((string) (parse_url($ig_url, PHP_URL_PATH) ?? ''), '/');
if ($ig_handle === '@') { $ig_handle = '@beneranjualan.id'; }
?>
<section class="bw-section" id="kontak">
    <div class="container">
        <div class="bw-head">
            <span class="bw-kicker">Kontak</span>
            <h2>Hubungi kami</h2>
            <p>Tanya produk, jadwal, atau request custom. Admin siap membantu.</p>
        </div>
        <div class="bw-contact-cards">
            <?php if ($store_wa !== ''): ?>
            <a class="bw-contact-card is-wa" href="<?= e($store_wa) ?>" target="_blank" rel="noopener noreferrer">
                <span class="bw-contact-icon"><svg class="icon" aria-hidden="true"><use href="#i-whatsapp"></use></svg></span>
                <span><strong>WhatsApp</strong><small><?= e(store_whatsapp_display($pdo)) ?></small></span>
                <svg class="icon bw-contact-go" aria-hidden="true"><use href="#i-arrow-right"></use></svg>
            </a>
            <?php endif; ?>
            <a class="bw-contact-card is-ig" href="<?= e($ig_url) ?>" target="_blank" rel="noopener noreferrer">
                <span class="bw-contact-icon"><svg class="icon" aria-hidden="true"><use href="#i-instagram"></use></svg></span>
                <span><strong>Instagram</strong><small><?= e($ig_handle) ?></small></span>
                <svg class="icon bw-contact-go" aria-hidden="true"><use href="#i-arrow-right"></use></svg>
            </a>
        </div>
        <?php if ($contact_address !== '' || $contact_hours !== '' || $contact_email !== ''): ?>
        <ul class="bw-contact-info">
            <?php if ($contact_address !== ''): ?><li><svg class="icon" aria-hidden="true"><use href="#i-pin"></use></svg><span><?= nl2br(e($contact_address)) ?></span></li><?php endif; ?>
            <?php if ($contact_hours !== ''): ?><li><svg class="icon" aria-hidden="true"><use href="#i-clock"></use></svg><span><?= e($contact_hours) ?></span></li><?php endif; ?>
            <?php if ($contact_email !== ''): ?><li><svg class="icon" aria-hidden="true"><use href="#i-mail"></use></svg><a href="mailto:<?= e($contact_email) ?>"><?= e($contact_email) ?></a></li><?php endif; ?>
        </ul>
        <?php endif; ?>
    </div>
</section>

<section class="bw-section is-soft section-faq">
    <div class="container faq-grid">
        <div class="faq-intro">
            <span class="bw-kicker" style="display:block;font-size:.78rem;letter-spacing:.22em;text-transform:uppercase;color:var(--bw-accent);font-weight:700;margin-bottom:10px">FAQ</span>
            <h2 class="section-title">Pertanyaan yang sering diajukan</h2>
            <p class="muted">Jawaban mengikuti pengaturan toko saat ini. Hubungi admin untuk detail pesanan tertentu.</p>
        </div>
        <div class="faq-list">
            <details class="faq-item">
                <summary>Apakah bisa request buket custom?</summary>
                <p>Bisa. Sampaikan warna, ukuran, atau budget lewat WhatsApp. Permintaan khusus menunggu konfirmasi toko sebelum diproses.</p>
            </details>
            <details class="faq-item">
                <summary>Bisa pesan untuk tanggal tertentu atau mendadak?</summary>
                <p>Sebutkan tanggal dan jam yang diinginkan di catatan saat checkout atau lewat WhatsApp. Admin akan mengonfirmasi apakah jadwal itu bisa dipenuhi.</p>
            </details>
            <details class="faq-item">
                <summary>Bisa tambah kartu ucapan?</summary>
                <p>Bisa. Tulis pesanmu di kolom <strong>Pesan kartu atau catatan untuk admin</strong> pada halaman checkout.</p>
            </details>
            <details class="faq-item">
                <summary>Bagaimana cara membayar?</summary>
                <p>Pembayaran hanya melalui QRIS. Admin mengirim QRIS beserta total akhir (termasuk ongkir) lewat WhatsApp setelah pesanan dikonfirmasi. Pesanan berstatus menunggu pembayaran sampai admin memverifikasi pembayaranmu.</p>
            </details>
            <details class="faq-item">
                <summary>Bagaimana ongkos kirim dihitung?</summary>
                <p><?= e($shipping_note !== '' ? $shipping_note : 'Ongkos kirim dikonfirmasi admin sebelum pengiriman.') ?></p>
            </details>
            <details class="faq-item">
                <summary>Bisa kirim ke luar kota atau area tertentu?</summary>
                <p>Tanyakan area pengiriman ke admin lewat WhatsApp sebelum memesan. Jadwal dan ongkos kirim dikonfirmasi sebelum pesanan diproses.</p>
            </details>
            <details class="faq-item">
                <summary>Apakah buket sama persis dengan foto?</summary>
                <p>Foto di katalog adalah acuan. Jika ada detail warna atau bunga yang harus sama persis, sampaikan ke admin sebelum memesan.</p>
            </details>
            <details class="faq-item">
                <summary>Bagaimana kalau ada kendala dengan pesanan?</summary>
                <p>Hubungi admin lewat WhatsApp secepatnya dengan menyebutkan nomor pesanan. Ketentuan lengkap ada di halaman <a href="<?= e(site_url('kebijakan.php')) ?>">Kebijakan</a>.</p>
            </details>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
