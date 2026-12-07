# Rencana revisi pengalaman pelanggan & admin

## Audit kondisi saat ini (16 Nov 2026)

- Aplikasi aktif berada di `bouquet/`: PHP server-rendered, PDO dan MySQL/MariaDB; tidak ada frontend build system. `database/schema.sql` dan migrasi bernomor menjadi sumber skema.
- Homepage `bouquet/index.php` mengambil produk unggulan, kategori, dan rentang harga dari database. Hero sekarang merupakan scroll-story Three.js enam adegan (track 460–600 viewport tinggi), diikuti kategori, produk, rentang harga, cara pesan, FAQ, dan section bantuan. Gambar `story-*.jpg` dan foto/WebP katalog sudah tersedia. Kategori homepage ditautkan ke slug katalog.
- Katalog `bouquet/katalog.php` melakukan pencarian, filter kategori/harga/stok, pengurutan, paginasi, serta empty state melalui query database. Detail `bouquet/produk.php` menunjukkan foto, deskripsi, kategori, harga/mode quote, stok dan CTA. Produk aktif/non-demo saja yang dapat dipesan.
- Data produk/kategori/stok tersimpan di database. Admin terautentikasi (`requireAdmin`) memiliki CRUD produk/kategori, unggah foto, arsip/nonaktif, serta penyesuaian stok dan audit/movement (`bouquet/admin/produk*.php`, `kategori.php`, `inventaris.php`). Upload dibatasi helper dan penyimpanan upload.
- Cart/checkout sungguhan tersedia. Checkout menghitung harga dari DB, mengunci stok transaksional dan idempoten; status bayar dimulai `menunggu_pembayaran` dan harus diverifikasi admin. Checkout dapat mengurangi stok saat order dibuat (bukan saat klik WhatsApp); refund/cancel memiliki alur pemulihan terpisah. Pesanan standar bukan handoff WhatsApp; produk mode inquiry langsung ke WhatsApp jika nomor terkonfigurasi.
- Add-on pelanggan belum ada sebagai picker produk: wrapping/pita hanya pilihan admin-configured di checkout dan berbiaya dari database. Wishlist dan add-on umum belum diimplementasikan.
- Pembayaran transfer default manual, shipping belum terhubung carrier dan dikonfirmasi admin. Nomor WhatsApp resmi dikonfirmasi pemilik: `+6285945883981`; kode menggunakan nomor tersebut sebagai fallback dan nilai `store_settings.contact_whatsapp` yang dimasukkan admin tetap menjadi prioritas. Pesanan perlu dikonfirmasi melalui WhatsApp sebelum pembayaran sesuai arahan pemilik.
- `builder.php`, `rekomendasi.php`, dan `langganan.php` ada; builder/rekomendasi/langganan diimplementasikan dengan keterbatasan konfigurasi (bukan sekadar link mockup). Permintaan proyek adalah menunda/menyembunyikan dari promosi, bukan menghapus route/kode.
- Tidak ada database lokal yang dapat dijangkau pada audit ini (`php tests/run.php` berhenti saat koneksi ditolak); laporan test lama bukan verifikasi untuk perubahan sesi ini. Direktori kerja berisi banyak perubahan sebelum tugas ini—semuanya diperlakukan sebagai kerja pengguna dan tidak dibatalkan.
- Update QA V2: rerun `php tests/run.php` berikutnya berhasil dengan 60 read-only checks dan local HTTP smoke menghasilkan homepage/katalog 200; ini tidak mengubah batas bahwa belum ada browser test atau pemeriksaan data bisnis live.

## Pemetaan masukan → perubahan, risiko, kriteria penerimaan

| Area/masukan | File/komponen | Pekerjaan | Risiko/mitigasi | Kriteria penerimaan |
|---|---|---|---|---|
| Homepage: hilangkan intro/scroll panjang, CTA katalog & WhatsApp | `bouquet/index.php`, `includes/header.php`, `assets/styles.css`, `assets/florist-world.*` | Utamakan hero statis responsif dan produk/koleksi langsung terlihat; gunakan foto asli yang telah tersedia. Nonaktifkan pemuatan story di homepage tanpa menghapus implementasi lama. WhatsApp hanya memakai setting terverifikasi. | Perubahan urutan visual; simpan kode 3D untuk kemungkinan pemakaian masa depan. | Tanpa scroll wajib/animasi intro; CTA katalog tampak di mobile; CTA WA hanya punya tujuan nomor setting yang valid.
| Kategori nyata, fitur tertunda tidak dipromosikan | `includes/header.php`, `index.php` | Hapus link builder/rekomendasi/langganan dari nav customer dan gunakan kartu kategori DB aktif. Jangan hapus route atau fitur katalog. | Navigasi ke fitur lain berkurang; route langsung tetap ada untuk admin/masa depan. | Kategori menuju filter aktual; tidak ada kategori/produk palsu; menu tidak mempromosikan fitur tertunda.
| Produk, harga, stok dan foto | `includes/product-card.php`, `katalog.php`, `produk.php`, `admin/produk-edit.php` | Pertahankan sumber database dan status aktif; gunakan detail dan stok dari data toko. Pemilik mengonfirmasi katalog/foto/harga/stok sudah sesuai. | Perubahan operasional tetap perlu segera dicatat admin. | Produk nonaktif/demo tidak bisa dipesan; harga/status mengikuti DB; upload tetap admin-only tervalidasi.
| Add-ons/basket | `checkout.php`, `proses_checkout.php`, `admin/kustomisasi.php` | Pertahankan wrapping/pita konfigurasi admin yang sudah tervalidasi; jangan hidupkan add-on tanpa nama/harga; tidak membangun cart baru. | Terdapat dua konsep: add-on checkout vs custom option wrapping/pita. | Harga dihitung server; opsi nonaktif tidak muncul; pesan WhatsApp tidak mengklaim isi cart yang belum didukung.
| Cara pesan dan kontak | `index.php`, `includes/footer.php`, `includes/functions.php` | Selaraskan langkah dengan proses aktual; hilangkan section “Butuh bantuan sebelum memesan”; tampilkan email dan lokasi yang diberikan. WA mengikuti config saja. | Copy pembayaran WhatsApp belum sama dengan flow transfer manual existing; konfirmasi pemilik dibutuhkan. | Empat langkah tidak menjanjikan otomatis; email mailto benar; alamat hanya kota/provinsi yang diminta.
| Filter/detail katalog | `katalog.php`, `produk.php`, `assets/styles.css` | Filter sekarang query DB; pertahankan keyboard forms dan empty state; perbaiki fakta pembayaran/ongkir agar tidak mengarang. | Tidak ada test browser/database saat ini. | Filter mengubah hasil; fokus jelas; data detail sesuai setting toko.
| Admin & stok | `admin/produk*.php`, `admin/kategori.php`, `admin/inventaris.php`, schema | Pertahankan CRUD, auth, CSRF, validasi upload, stok movement. Jangan jalankan migrasi/DDL karena tidak dibutuhkan. | Checkout existing mengurangi stok saat order dibuat, walau pembayaran pending; itu perilaku reservation, bukan klik WA. | Perubahan terbatas admin; stok tak negatif; pembayaran tidak otomatis lunas; tidak ada data dihapus.
| Fitur ditunda | `includes/header.php`, `builder.php`, `rekomendasi.php`, `langganan.php` | Hilangkan promosi publik; jangan hapus kode/route. | Direct links lama masih dapat diakses; tambah notice/nonaktif terencana bila owner meminta. | Tidak tampak sebagai CTA promosi utama; kode tetap tersimpan.
| QA & dokumentasi | `tests/run.php`, dokumen `docs/` | Jalankan lint/test yang mungkin; catat database/browser yang tak tersedia secara eksplisit. | Jangan mengklaim browser atau DB sukses. | `REVISION_CHANGELOG.md`, `QA_RESULTS.md` memisahkan hasil aktual dan belum diuji.

## Dampak terhadap data/alur lama

Tidak ada migrasi, penghapusan data, perubahan skema, atau deployment dalam rencana ini. Data produk dan kategori tetap dari database. Cart/checkout yang ada dipertahankan; order dibuat melalui checkout menggunakan stok terkunci dalam transaksi. Klik WhatsApp inquiry tidak membuat order, menandai pembayaran, atau mengurangi stok. Lakukan backup oleh operator sebelum perubahan database di masa depan.

## Data/aset yang perlu diberikan pemilik

1. Nomor WhatsApp resmi telah dikonfirmasi pemilik. Admin dapat menggantinya melalui Pengaturan bila nomor berubah.
2. Pemilik menyatakan pesanan harus dikonfirmasi melalui WhatsApp sebelum pembayaran; ikuti urutan ini saat menerima pesanan.
3. Pemilik mengonfirmasi katalog, foto, harga, dan stok telah diverifikasi. Perbarui data melalui admin saat ada perubahan nyata.
4. Harga/label/penjelasan serta foto add-on jika bisnis ingin add-on selain wrapping/pita; jangan aktifkan tanpa data.
5. Konfirmasi kebijakan ongkir (sementara checkout menyebut dikonfirmasi admin). Tidak perlu alamat jalan atau jam buka kecuali pemilik menyediakannya.
