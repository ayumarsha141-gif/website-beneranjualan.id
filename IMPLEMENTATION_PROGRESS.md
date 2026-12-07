# Implementation progress

## V3.3 → V6 execution — 2026-11-10

### Phase 0 — audit and backup

- [x] Reviewed repository status before changes; preserved existing local UI edits and did not reset/checkout/push.
- [x] Read `README.md`, `desain.md`, audit/test/progress reports, current schema/migrations, checkout, catalog, customer order, admin orders/dashboard/settings/category, and shared JS/CSS.
- [x] Created valid `mysqldump --single-transaction --routines --triggers --hex-blob --no-tablespaces` backup at `backups/phase0/beneranjualan-before-v3-20261110-095855.sql` (ignored by git, outside public root). First dump attempt lacked PROCESS permission and was discarded; the final dump succeeded.
- [x] Created a second valid pre-index migration backup at `backups/phase0/beneranjualan-before-v3-indexes-20261110-111125.sql`.
- [x] Created a third valid pre-customization migration backup under `backups/phase0/` before applying migration 005.
- [x] Created pre-V4 and pre-V5/V6 database dumps before migrations 006–008.
- [x] Created `backups/phase0/beneranjualan-before-v4-quote-to-order-20261110-142114.sql` before migration 009.
- [x] Database baseline before migration: 2 users, 19 categories, 90 products (72 active real catalog products), 0 orders, 0 order lines/history/stock movement rows. Existing migrations 001 and 002 were applied.
- [x] Added requirements traceability in `REQUIREMENTS.md`; identifies omitted gateway credentials/configuration and all incomplete criteria.

### Completed in this work period

- [x] Applied additive migrations 003–009. In addition to V3 operations, they add 3D builder component/preset/configuration and quote-to-order snapshots, owner-curated recommendation traits, and manual subscription plan/cycle records. No defaults seed fictional products, components, traits, plans, or prices. No pre-existing product/user/order row was deleted or rewritten.
- [x] Added admin weekly slot/capacity and closure management (`admin/pengiriman.php`), timezone/minimum lead configuration, public slot-availability endpoint, and transaction-time capacity recheck after locking the recurring slot row.
- [x] Checkout now accepts recipient name/phone, configured delivery slot, greeting card (200-char server/client limit, counter and escaped text preview), and optional saving of recipient address for authenticated customers. Receipt, tracking details and admin order detail show recipient/greeting information.
- [x] Added persisted `sedang_dirangkai` and `buket_selesai` fulfillment transitions; payment remains distinct and pending until existing manual admin verification.
- [x] Added admin-only 25-second new-order polling endpoint, notification toast, badge update, and opt-in sound control.
- [x] Added wrapping/ribbon option management, optional 2D color preview, server-side option/type/active validation and per-order price calculation, plus order/receipt/admin snapshots. No option is seeded; owner must configure real choices.
- [x] Additional mobile adjustments: catalog filters collapse at <=760px, catalog layout minimum width fixed, pagination wraps; pinned story uses actual space below header and mobile scene controls no longer conflict with fixed CTAs.
- [x] Added homepage price-range links using quantile thresholds computed from active non-demo catalog prices; no hard-coded price bands or prices are introduced. Migration 004 adds query indexes for status/category/price and newest-product access.
- [x] Expanded read-only regression suite to **60 assertions** across the additive schemas and existing business rules.
- [x] Tested two independent concurrent transactions against one date/slot/capacity unit; the serialized current-read check accepted exactly one and rejected one. Temporary order and slot were removed.
- [x] Tested admin notification endpoint bootstrapping, newly inserted order event response, and unauthenticated 403. Temporary notification order was removed.
- [x] Added admin material inventory creation/adjustment, movement history, underflow rejection, and dashboard low-stock count/link; HTTP E2E tested opening balance 5.5, rejected -6 adjustment, accepted -1.5 adjustment, and two movement records. All QA material/audit/movement rows were cleaned.
- [x] V3.3 mobile QA: approved desktop homepage baseline preserved; mobile scene framing increased, six-scene scroll length shortened, headings/shortcut/safe-area refined, and 320×568 scene-two overlap fixed. Before/after screenshots are in `visual-evidence/v3.3-mobile/`; no overflow at 10 target viewport sizes.
- [x] V4 builder: admin-configured product presets/components and compatibility, procedural Three.js instanced meshes, isolated preview-only mode, and mobile-specific toolbar/tabs/touch layout (<768px plus short landscape). Drag/pinch zoom, normal page scroll outside canvas, view/reset, and WebGL fallback are active. Fixed-price stock-backed configurations enter cart; checkout recalculates prices and deducts product/material stock with an order snapshot. Quote conversion/cancellation and fixed-cart checkout E2E passed. Production has no commercial presets/components configured.
- [x] V5 manual recommendation: actual catalog/category/budget and owner-curated traits; missing mood tags are explained. Camera access is not requested and no AI model is claimed. Temporary tag/filter E2E passed; no production traits are configured.
- [x] V6 subscriptions: admin plans require fixed-stock products; customer subscribe/pause/resume/cancel, recurring slot reservations and idempotent CLI generator create orders pending manual payment. HTTP enrollment and two scheduler runs created exactly one order; stock changed once; all QA rows were cleaned.

### Incomplete / blockers — do not present as production-ready

- [ ] **US-04 payment gateway/QRIS:** migration groundwork only. No merchant account, provider choice, API/webhook credentials, or callback URL supplied. Gateway is disabled, no QR is generated, and no automatic status changes occur. Need provider choice and sandbox credentials before implementing and verifying provider-specific signature/idempotency.
- [ ] **US-02 operations:** slot/holiday UI is implemented, but no real slots/holidays, owner timezone confirmation, or capacity values are configured. Orders use the scheduled date/slot when active slots exist; when none exist, legacy date/time remains a request for admin confirmation. Configure actual operations before accepting timed delivery commitments.
- [ ] **US-05 wrapping/ribbon:** checkout/admin implementation and server-side fee calculation are present; actual store choices/prices are not configured. Fee is per order and must be confirmed by owner before enabling options.
- [ ] **US-06 tracking:** existing owner-token/customer order views and history work; status transitions add bouquet milestones, but a dedicated milestone-oriented customer timeline/accessibility review is still needed.
- [x] **US-09 notification event:** authenticated headless Edge test showed the toast and badge update from a temporary database order; temporary order removed. [ ] Physical admin sound/browser-policy and live multi-admin tests remain. Polling is not push and requires an open, online admin browser.
- [ ] **US-10 materials:** admin material CRUD, movements, low-stock filter/dashboard count, nonnegative locking adjustments are implemented. No bouquet-to-material composition/BOM mapping or automatic raw material deduction exists; SKU availability is not tied to flower inventory.
- [ ] **Returning customer:** checkout prefills profile, selects/saves owner-bound addresses, and order detail supports quick reorder of current purchasable stock. Quick-reorder HTTP E2E passed with a temporary customer-linked order; saved-address ownership/reuse privacy test remains pending.
- [ ] **NFR-01 performance:** final throttled Chromium catalog samples recorded 360px cold/reload LCP 1.60/1.34s, FCP 1.33/1.10s, CLS0, ~447KB; desktop 1440px cold LCP352ms, CLS0.0007, ~533KB. TBT was not measured in the final sample. Not Lighthouse, physical devices, or deployed hosting; cache hit remains unverified.
- [ ] **US-07/08:** dedicated add-on picker and wishlist not implemented.
- [ ] Roadmap authorization V4–V6 has been recorded in `PRODUCT_ROADMAP.md`. V4 still needs fixed-price custom-config integration into cart; V5 remains manual/recommendation-tag based until a validated local model/privacy review exists; V6 requires owner plans/products/slots and production cron monitoring. Autodebit remains deferred.

## Audit dan perlindungan

- Aplikasi canonical yang diperiksa: `bouquet/` (PHP server-rendered, PDO/MySQL, vanilla JS/CSS); bukan proyek baru.
- Membaca penuh `desain.md` dan `PROMPT_OPENCODE.md`.
- Repo berada di branch `main` dengan banyak perubahan lokal/untracked yang sudah ada saat audit. Tidak ada perubahan tersebut yang di-reset.
- Target `references/video-referensi.mp4` dan current capture `references/current-recording-2026-11-07-235934.mp4` ditinjau. Target: 79,1 detik, 1024×576, 30 fps; current capture: 6,83 detik, 2454×1450, 30 fps. Nama current-file `20261107-1544-04.5897627.mp4` yang tertulis di brief tidak ditemukan; capture yang tersedia dipertahankan. Target menunjukkan hero isometrik, satu rute oranye dan kamera antar-scene yang dikendalikan scroll. Implementasi sebelumnya masih terlalu flat; lihat status prototipe V2 di bawah, jangan klaim parity sebelum kamera 3D lulus QA.
- Fragmen database lama dipindahkan utuh ke `archive/legacy-database-fragments/`; isinya tetap bukan dump SQL dan tidak dipulihkan.
- Inventaris foto ditulis di `asset-manifest.md`; relasi foto katalog massal ke SKU belum terverifikasi.
- Cleanup route: menghapus `bouquet/index.html`, `bouquet/page2.html`, dan `bouquet/style.css` setelah memastikan hanya dipakai oleh halaman statis legacy; menghapus salinan byte-identik `bouquet/images/Valencia.png`, menetapkan `DirectoryIndex index.php`, dan mempertahankan foto Suflosha unik serta semua folder foto/backup/database.
- Struktur proyek dirapikan: 14 folder katalog ke `catalog-source/`, video ke `references/`, fragmen DB ke `archive/legacy-database-fragments/`, dan foto Suflosha unik ke `catalog-source/legacy-app-photos/`.

## Status fase

- [x] Aplikasi yang ada dan alur utama ditinjau: katalog/detail, keranjang, checkout, login, halaman order, admin.
- [x] Skema DB baru versioned tersedia di `database/migrations/001_initial.sql`, dengan ledger migrasi, tabel order/item, history, stok, pengaturan, dan audit.
- [x] Setup CLI dan bootstrap admin tersedia (`scripts/setup_db.php`, `scripts/create_admin.php`); seed demo eksplisit.
- [x] MySQL tersambung. `php scripts/setup_db.php` memverifikasi tabel; migrasi `001_initial.sql` telah tercatat/applied sebelumnya dan di-skip aman, bukan dijalankan ulang.
- [x] Enam produk `is_demo=1` diarsipkan dengan `is_active=0` (tidak dihapus; tidak ada order historis). Query katalog/detail/beranda/dashboard dan fungsi cart/checkout juga menolak produk demo.
- [x] Checkout source implements harga dari DB, transaksi/row lock, conditional stock decrement, snapshot harga, CSRF, idempotency token, dan status pembayaran menunggu verifikasi.
- [x] Checkout storefront diperbarui menjadi 3 langkah progresif (kontak → pengantaran → pesan/pembayaran), dengan validasi browser per langkah, tombol kembali/lanjut, progress aksesibel, dan fallback tanpa JavaScript.
- [x] Ringkasan checkout dapat diciutkan di mobile, menampilkan total ketika tertutup, dan otomatis terbuka di tahap konfirmasi.
- [x] V2 mengganti hero foto 2D sebagai first viewport dengan canvas Three.js lokal dan pinned scroll story 6 scene; customer nav tetap floating pill dan `Langsung belanja` menaut ke katalog.
- [x] Dashboard admin dan komponen operasional diselaraskan ke canvas ivory, forest/sage, aksen blush hemat, dan font storefront; overflow tablet diperbaiki tanpa mengubah query atau aksi admin.
- [x] Kamera orthographic, enam set miniatur prosedural 3D, dan satu TubeGeometry ribbon pada satu world; progress scroll menginterpolasi camera position/look-at. Scene label/nav active tersinkron dan CTA tetap route PHP nyata.
- [x] Layout mobile mempertahankan WebGL story dengan DPR/kompleksitas lebih rendah; reduced-motion/WebGL fallback menampilkan story statis, foto owner, dan CTA katalog.
- [x] Token warna storefront diselaraskan ke canvas ivory, forest, sage, dan blush yang hemat; foto produk dan identitas tekstual toko tetap menjadi fokus.
- [x] Foto `[3] Grand Katalog/Suflosha.jpg` dan aset asli Petite/Clawsha serta Signature/Nasha tersedia pada sequence/fallback; tidak dipakai sebagai SKU atau diberi harga fiktif.
- [x] Halaman operasional admin yang ada mencakup produk, kategori, pesanan, inventaris, pelanggan, laporan, dan pengaturan.
- [x] Regression test dan checkout guest E2E berjalan setelah MySQL aktif.
- [x] Home dan katalog dirender via PHP built-in server dan diperiksa dengan browser pada desktop/mobile; produk demo lama menghasilkan 404 di detail publik.
- [x] Pinned story diuji di Edge/WebGL SwiftShader pada 0/20/40/60/80/100%; camera position berubah di semua titik (enam view berbeda), enam scene/ribbon terlihat, 0 page errors. Screenshot bukti ada di `visual-evidence/v2-six-scenes/`.
- [x] Reduced-motion dan `--disable-webgl` fallback diuji; story statis dan CTA katalog tampil.
- [x] Admin login/dashboard dirender pada browser desktop/mobile menggunakan akun QA sementara; menu seluler dan tidak adanya horizontal overflow diperiksa. Akun QA dan login log dibersihkan.
- [ ] Fresh install ke database kosong belum dijalankan; DB proyek yang ada sudah berisi schema/migrasi dan 2 akun owner/admin. Jangan overwrite DB ini. Setelah pengarsipan: 0 produk aktif (0 demo/0 real), 0 order.
- [ ] Live launch: tunggu produk/harga/stok tervalidasi dan konfigurasi owner/hosting.

## Pengujian yang benar-benar dijalankan pada sesi ini

- `php -l` untuk 47 file PHP (folder backup dikecualikan): **lulus**.
- `node --check bouquet/assets/main.js` dan `node --check bouquet/assets/admin.js`: **lulus**.
- `node --check bouquet/assets/florist-world.js`: **lulus**. Three.js 0.187.0 module/core served locally, no external CDN.
- Video target dan current capture: contact sheets ditinjau; target `video-referensi.mp4` berdurasi 79.1s, current capture tersedia sebagai `current-recording-2026-11-07-235934.mp4` 6.83s. Filename `20261107-1544-04.5897627.mp4` yang tertulis dalam brief tidak ditemukan.
- Checkout front-end: smoke test interaksi Chromium headless memakai fixture terisolasi lulus **9 assertion** pada mobile 390×844 dan **6 assertion** pada desktop 1440×1000 (tahap awal, submit terkunci, perpindahan tahap, nilai tersimpan saat kembali, ringkasan mobile collapse/expand). Screenshot fixture juga diperiksa pada kedua ukuran; ini **bukan** screenshot halaman PHP produksi.
- `git diff --check`: **lulus**; hanya peringatan normal konversi LF/CRLF pada working tree Windows.
- `php tests/run.php`: **lulus 31 pemeriksaan** setelah MySQL aktif.
- `php scripts/setup_db.php`: koneksi dan tabel terverifikasi; `001_initial.sql` **SKIP** karena telah diterapkan, 0 migrasi baru.
- Checkout guest E2E dengan produk uji lokal sementara: **5 pemeriksaan lulus** (CSRF add-to-cart, receipt checkout, harga server/stok/status pembayaran, retry idempotent, produk demo ditolak). Produk/order/movement uji dibersihkan setelah tes.
- Route browser: `/` dan `/katalog.php` HTTP 200; halaman detail produk demo dan ID acak HTTP 404 seperti yang diharapkan.
- Screenshot halaman PHP nyata dibuat dan diperiksa di desktop (1440px) dan mobile (390px). Katalog benar menampilkan empty state tanpa produk jual terverifikasi; harga/klaim demo tidak muncul.
- Camera probe desktop 1440×900: X/Z at 0/20/40/60/80/100% = `(11,16)`, `(2,3)`, `(37,15)`, `(27,2)`, `(64,15)`, `(55,3)`; mobile 390×844 also produced six distinct positions. Draw-count/triangle samples documented in `VISUAL_ACCEPTANCE.md`; FPS not claimed.
- `php -l` 47 file dan `node --check` storefront/admin JS: lulus.

`TEST_REPORT.md` menyimpan laporan historis dan hasil verifikasi ulang pada 2026-11-07 serta visual V2 pada 2026-11-08.

## Gate pemilik sebelum menerima order sungguhan

1. Nyalakan/konfigurasikan MySQL dan isi `.env` private; jalankan `php scripts/setup_db.php`, lalu buat admin dengan `php scripts/create_admin.php`.
2. Berikan mapping katalog tervalidasi (nama/foto/harga/stok/kategori/status) dan arsip/nonaktifkan seed demo.
3. Isi WhatsApp/kontak, rekening/metode bayar, area dan ongkir, jam operasional, alamat, serta tinjau kebijakan toko.
4. Konfigurasikan HTTPS, secret produksi, email reset password (fitur reset email belum aktif), backup offsite, dan document root yang aman.
5. Isi produk sungguhan melalui Admin → Produk (unggah foto dari folder katalog, lalu masukkan nama jual, harga, stok, kategori, dan status aktif yang benar). Alur unggah foto tersedia; file foto belum dibulk-import karena beberapa nama/HEIC/foto perlu dipilih dan dipetakan per SKU.
