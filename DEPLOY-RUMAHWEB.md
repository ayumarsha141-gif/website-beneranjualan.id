# Deploy ulang ke Rumahweb — sisa langkah

Status per paket `deploy-rumahweb-teman-safe.zip` (diperbarui 7 Des 2026 — sudah termasuk merge Panduan Ukuran, perbaikan simbol hamburger, dan Catatan Admin):

- Database hosting: migrasi `001`–`013` sudah tercatat, katalog asli sudah diimpor. Untuk mengaktifkan penyimpanan **Catatan Admin** pada produk, jalankan 1 baris SQL di `database/migrations/014_product_admin_notes.sql` lewat phpMyAdmin (Panduan Ukuran tidak butuh migrasi tabel; jika `014` belum dijalankan, edit produk tetap aman dan tidak error).
- File web: **belum diganti** (atau jika paket 4 Des sudah terpasang, cukup ekstrak `patch-20261207.zip` berukuran **179.584 bytes / 19 file** langsung ke `public_html` untuk menimpa & menambah semua perubahan terbaru).
- Paket ZIP sudah diverifikasi: 424 file, isi identik dengan folder `bouquet/`, tidak berisi `.env` atau `storage/logs/*.log`, dan ketiga `.htaccess` proteksi ada.

## A. Ganti isi `public_html` (aman, bisa dibatalkan)

1. File Manager → **Settings** → centang **Show Hidden Files** → Save.
2. Di `/home/benm8275` buat folder `public_html_new`.
3. Upload `deploy-rumahweb-teman-safe.zip` ke `public_html_new`; ukuran harus **79.605.479 bytes (75,9 MB)**.
4. Klik kanan ZIP → **Extract** → path `/home/benm8275/public_html_new`. Isi folder harus langsung `index.php`, `.htaccess`, `admin/`, `assets/`, `includes/`, `storage/` (bukan folder `bouquet/`).
5. Hapus ZIP dari `public_html_new` (isinya jangan).
6. Di `/home/benm8275` buat folder `public_html_lama_20261204`.
7. Masuk `public_html` → **Select All** → hilangkan centang `.well-known`, `.user.ini`, `php.ini`, `cgi-bin` → **Move** ke `public_html_lama_20261204`.
8. Pastikan `public_html` hanya berisi 4 item tadi.
9. Masuk `public_html_new` → **Select All** → **Move** ke `/home/benm8275/public_html`.
10. Hapus folder kosong `public_html_new`.
11. Buka `https://beneranjualan.my.id` dengan **Ctrl+Shift+R**.

Jangan sentuh `.well-known/` (SSL), `.user.ini`, `php.ini`. Jangan hapus `public_html_lama_20261204` sebelum situs dinyatakan normal.

## B. Akun admin (tanpa SSH)

Di komputer, dari folder proyek:

```powershell
php scripts/make_admin_sql.php --username=marsha --email=EMAIL_MARSHA --name="Marsha" --generate --out=admin-marsha.sql
php scripts/make_admin_sql.php --username=rifqy --email=EMAIL_RIFQY --name="Rifqy" --generate --out=admin-rifqy.sql
```

Perintah ini menulis dua file SQL (hash password dibuat lokal; password sementara tampil sekali di terminal). Impor keduanya lewat phpMyAdmin, lalu **hapus file SQL-nya**. Akun yang sudah ada tidak diduplikasi (aman diimpor ulang).

## C. Setelah file terpasang

1. Login admin → **QRIS**: unggah gambar QRIS toko dan isi catatan pembayaran.
2. **Atur Beranda**: atur hero dan bagian "Baru saja ditambahkan" bila perlu.
3. **Cover Momen**: unggah/geser/zoom cover tiap momen.
4. Uji satu pesanan nyata: tambah ke keranjang → checkout → admin buka detail pesanan → ubah harga akhir/ongkir/diskon → kirim teks konfirmasi + QRIS via WhatsApp.
5. Cek `storage/logs/php-error.log`; abaikan baris lama, catat hanya error dengan waktu setelah deploy.

## Verifikasi database (phpMyAdmin → SQL)

```sql
SELECT COUNT(*) AS total, SUM(is_active = 1) AS aktif FROM produk WHERE is_demo = 0;
SELECT COUNT(*) FROM categories WHERE is_active = 1;
SELECT id, nama, email, role, is_active FROM users;
SELECT migration FROM schema_migrations ORDER BY migration;
```

Harapan: 86 produk (72 aktif; 14 sengaja nonaktif karena foto belum ada/promo kedaluwarsa), 15 kategori katalog + 1 kategori bawaan, `schema_migrations` berisi 13 baris.

## Rollback

Pindahkan isi `public_html_lama_20261204` kembali ke `public_html` (timpa), atau ekstrak `well-known-backup.zip` dari folder Home. Database tidak diubah oleh penggantian file, jadi rollback file tidak perlu menyentuh DB.
