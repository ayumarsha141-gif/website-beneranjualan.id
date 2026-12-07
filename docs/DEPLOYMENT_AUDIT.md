# Audit deployment Beneranjualan.id

Tanggal: 17 November 2026. **Audit source dan dokumentasi penyedia, bukan hasil deployment publik.** Tidak ada upload, push, perubahan DNS, atau perubahan database produksi dalam pekerjaan ulasan ini.

## Kesimpulan

- Aplikasi asli memerlukan **PHP 8.1+ dan MySQL**; bukan aplikasi static/Next.js. Document root adalah `bouquet/`, bukan root repository.
- InfinityFree adalah kandidat **bersyarat untuk demo kelas berbasis browser, ulasan teks, dan pembayaran manual**. Belum siap upload mentah: `three.core.js` melewati batas JS penyedia. Extension, session, SQL migration dan HTTPS akun nyata masih perlu verifikasi.
- Cloudflare Pages dan snapshot Vercel tidak menjalankan backend PHP/MySQL ini. Snapshot yang sudah ada tetap demonstrasi antarmuka; tidak menyimpan ulasan/order.
- Untuk toko operasional, shared hosting PHP berbayar yang sesuai lebih praktis daripada memaksakan free hosting. Rumahweb masuk kategori kandidat, bukan paket yang sudah dikonfirmasi.

## Peta aplikasi dan data

| Area | Source / tanggung jawab |
|---|---|
| Bootstrap | `includes/config.php`: environment, PDO native prepared statements, session, header dasar |
| Konfigurasi | `includes/env.php`: `.env` di parent app dan app; tidak memakai Composer |
| Beranda | `index.php`: hero Three.js lazy, koleksi, produk, harga, cerita pelanggan, cara pesan, FAQ |
| Belanja | `katalog.php`, `produk.php`, `cart.php`, `checkout.php`, `proses_checkout.php` |
| Pelacakan | `lacak-pesanan.php`, `pesanan-detail.php`, `pesanan-saya.php`, `terima-kasih.php` |
| Identitas | `login.php`, `proses_login.php`, register/profile; password reset masih informasional |
| Ulasan | `ulasan.php`, `review-photo.php`, `admin/ulasan.php` |
| Admin | Session role admin, POST+CSRF, dashboard, pesanan, katalog, stok, pengaturan, ulasan |
| Fitur tertunda | Builder, rekomendasi berbasis preferensi, langganan; tetap di source, bukan janji layanan utama |

Tabel inti: `users`, `categories`, `produk`, `product_images`, `pesanan`, `detail_pesanan`, `stock_movements`, `order_status_history`, `store_settings`, `admin_audit_logs`, `login_attempts`, `schema_migrations`. Migrasi 003–009 menambah operasional/builder/langganan; 010–011 menambah `product_reviews`, `review_submission_log`, `review_submission_guards` dan unique guards. Tidak ada seed testimoni.

## Kebutuhan runtime

| Kebutuhan | Keadaan / pemeriksaan sebelum deploy |
|---|---|
| PHP | 8.1+; lokal sebelumnya PHP CLI 8.3.33. Tidak ada build Node wajib di server |
| Extension | `pdo_mysql`, `mbstring`, `ctype`, session; `fileinfo` untuk pemeriksaan upload |
| SQL | Utamakan MySQL 8.0.16+ / InnoDB / utf8mb4 / foreign keys / CHECK / transaksi dan row locks |
| MariaDB | Jangan dianggap pasti kompatibel: migrasi lama 009 memakai `DROP CHECK`. Uji impor seluruh urutan pada versi penyedia sebelum memilihnya |
| Session | Penyimpanan session writable/persisten, cookie HttpOnly+SameSite=Lax; `SESSION_COOKIE_SECURE=1` di HTTPS |
| Foto ulasan | Opt-in, GD+fileinfo, direktori privat writable **di luar document root**. Default mati; ulasan teks tidak membutuhkan GD |
| Upload produk | Folder `assets/uploads/`, validasi gambar dan larangan eksekusi melalui Apache; perlindungan server wajib diverifikasi |
| Log | `storage/logs/`; `storage/.htaccess` menolak unduhan pada Apache. Nginx harus menolak `/storage/` secara eksplisit |
| Apache | `.htaccess` untuk deny dotfiles/uploads/storage dan pemetaan robots; PHP development server tidak menerapkan `.htaccess` |
| Cron/SSH | Tidak wajib untuk katalog, ulasan, moderasi, dan manual transfer. Generator langganan/operasional otomatis memerlukannya |
| Eksternal | Font Google; WhatsApp dibuka di browser. Pembayaran gateway/QRIS tidak aktif |

## Berat aset dan penghalang upload

Pengukuran file lokal saat audit: sekitar **81,0 MB / 423 berkas** di `bouquet/` (sebelum tambahan kecil dokumentasi/proteksi storage; bukan ukuran transfer homepage). Aset terbesar: `story-petite-clawsha.jpg` 3.528.916 byte; `three.core.js` 1.474.799 byte. Foto produk mempunyai derivative WebP dan fallback original. Asset lama tidak dihapus karena dapat dipakai source lain.

InfinityFree mendokumentasikan batas HTML/PHP/**JS 1 MB**, `.htaccess` 10 kB, lainnya 10 MB. **`three.core.js` tidak lolos.** Minifikasi pada salinan staging dengan lisensi tetap utuh dan uji modul/renderer diperlukan; tidak dilakukan perubahan vendor diam-diam. Kapasitas disk 5 GB cukup untuk source saat ini, tetapi bukan jaminan performa atau kapasitas DB. Klaim uptime pemasaran bukan pengukuran kami.

## Konfigurasi dan paparan rahasia

- Pemeriksaan daftar file Git: `.env` tidak tracked; `.env.example` tracked. Ini **bukan** pemeriksaan seluruh riwayat Git untuk secret.
- Lokal memakai `APP_ENV=local`, `APP_DEBUG=1`; **jangan upload konfigurasi itu**. Hosting wajib production/debug=0, HTTPS URL pasti, akun DB khusus.
- Jangan unggah `.git/`, `scripts/`, `database/`, backup, `tests/`, source katalog, atau snapshot ke document root.
- Pada host yang menghapus file di luar `htdocs`, `.env` mungkin harus di dalam `htdocs`. Hanya lanjut bila browser membuktikan aksesnya ditolak; jangan menganggap nama dotfile cukup aman.
- `requireAdmin()` mengikuti role session yang sudah ada, bukan sistem otorisasi baru. Revalidasi/revokasi session seluruh admin dan kebijakan retensi audit log masih pekerjaan operasional sebelum produksi.
- Review throttle tidak menyimpan IP mentah; **audit log admin lama tetap dapat menyimpan IP admin** sesuai pola aplikasi.

## Perbandingan hosting

| Pilihan | PHP/MySQL dan keputusan |
|---|---|
| InfinityFree Free | Situs resmi kini mengiklankan PHP 8.4, MySQL 8.0 / MariaDB 11.4, 5 GB, SSL dan `.htaccess`. Cocok bersyarat untuk demo browser/manual payment/ulasan teks; batas JS, extension, sesi dan SQL tetap harus dibuktikan di akun |
| HelioHost Johnny | Kandidat PHP/DB gratis untuk demo pendidikan, tergantung slot signup dan limit akun. Ketentuan Johnny/Tommy menarget non-komersial; microbusiness dapat ditinjau dan diminta pindah paket. Bukan rekomendasi toko komersial tanpa konfirmasi |
| AwardSpace Free | PHP/MySQL tersedia, tetapi halaman resmi yang diperiksa masih menyebut PHP 5/7 dan MySQL 5.7. Belum ada bukti PHP 8.1+, CHECK dan HTTPS yang dibutuhkan; **tidak direkomendasikan tanpa konfirmasi tertulis** |
| Cloudflare Pages / Vercel snapshot | Cocok antarmuka statis saja, tidak kompatibel sebagai runtime app PHP ini |
| Google Cloud Run + Cloud SQL | Secara teknis mungkin, bukan jaminan gratis: billing, DB, secret, persistent upload dan session harus dirancang. Filesystem container ephemeral |
| Shared PHP hosting berbayar | Pilihan paling langsung untuk toko sebenarnya; konfirmasi PHP/extension/DB/backup/docroot pada paket pemilik |

Browser security InfinityFree **memblokir webhook masuk, API client eksternal, curl/monitoring, cross-origin fetch dan link preview**; ini bukan larangan semua outbound API. Dokumentasi menyatakan outbound server-side dan AJAX same-origin dari browser tetap dapat bekerja. Jangan aktifkan QRIS otomatis di atas asumsi callback akan lolos.

## Sumber yang diperiksa

Semua diakses 17 November 2026; paket/limit dapat berubah:

- https://www.infinityfree.com/ — runtime/kapasitas/SSL yang diiklankan.
- https://forum.infinityfree.com/t/why-are-my-files-deleted-after-uploading-them/49310 — file size dan penghapusan file di luar htdocs.
- https://forum.infinityfree.com/t/browser-security-system-features-and-limitations/49353 — incoming webhook/API, same-origin, outbound.
- https://forum.infinityfree.com/t/what-does-the-hits-limit-mean/49330/1 — batas hits harian; cek panel akun aktual.
- https://heliohost.org/terms/ dan https://heliohost.org/signup/ — penggunaan dan slot.
- https://www.awardspace.com/free-hosting/ — penawaran dan FAQ runtime.

Lihat `FREE_HOSTING_DEPLOYMENT_GUIDE.md`, `DEPLOYMENT_LIMITATIONS.md`, dan status pengujian aktual di `REVIEW_QA_RESULTS.md`.
