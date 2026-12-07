# Panduan demo PHP di hosting gratis

Target utama: **InfinityFree, bersyarat**, untuk demo dosen berbasis browser dan ulasan teks. Panduan ini belum dijalankan di akun hosting publik. Lihat `DEPLOYMENT_AUDIT.md` untuk sumber dan `DEPLOYMENT_LIMITATIONS.md` untuk batasan.

## 0. Persetujuan dan bahan dari pemilik

Sebelum upload/push/DNS, pemilik perlu menyetujui tujuan demo dan menyediakan akun hosting/subdomain, akses panel/FTP secara privat, kredensial DB hosting, dan keputusan apakah custom domain dipakai. Tidak memerlukan merchant key karena pembayaran otomatis tidak diaktifkan.

Gunakan DB demo **baru dan terpisah**, tanpa data pelanggan nyata. Jangan mempublikasikan dump DB lokal, akun admin-preview/QA, `.env` lokal, stok/harga yang belum disahkan, atau order berstatus paid buatan. Buat backup DB dan kode yang sedang dipakai sebelum mengganti apa pun.

## 1. Verifikasi akun dan runtime dahulu

Di panel catat (jangan masukkan rahasia ke laporan publik):

- Domain/subdomain, document root yang benar, versi PHP aktual >=8.1 dan host DB yang diberikan panel.
- DB engine/version: utamakan MySQL >=8.0.16. Bila MariaDB, uji semua migration dahulu; 009 lama memakai `DROP CHECK` dan belum divalidasi untuk MariaDB.
- PDO MySQL, mbstring, ctype, fileinfo, session; izin CREATE/ALTER/INDEX/REFERENCES/SELECT/INSERT/UPDATE/DELETE di DB sendiri.
- Session bertahan setelah login dan refresh, PHP memory/upload/post limit, kapasitas DB/per-file/inode/hits dari panel. Jangan menafsirkan “400 databases” sebagai 400 database tanpa batas ukuran.
- Sertifikat SSL valid dan URL HTTPS bisa dibuka tanpa peringatan.

Pakai diagnostic panel atau pemeriksaan sementara terbatas lalu hapus. Jangan meninggalkan `phpinfo()` publik. Jika requirement inti tidak tersedia, **berhenti**; jangan mematikan CSRF, prepared statements, atau FK agar instalasi terlihat sukses.

## 2. Persiapkan salinan staging, jangan ubah source lama

Upload **isi** `bouquet/` ke `htdocs/` untuk domain yang dipilih, bukan seluruh repository dan bukan nested `htdocs/bouquet` tanpa penyesuaian. Pada shared hosting lain, atur document root ke `bouquet/`.

File `.htaccess` harus ikut: root, `assets/uploads/.htaccess`, dan `storage/.htaccess`. Jangan menyertakan `.git`, tests, scripts, SQL, backups, visual-evidence, ui-preview, atau `.env` lokal.

### Penghalang Three.js wajib ditangani

`assets/vendor/three.core.js` sumber berukuran **1.474.799 byte**; InfinityFree membatasi JS 1 MB dan dapat menghapus file oversized. Jangan mengganti ekstensi untuk mengakali kebijakan.

Minifikasi hanya pada **salinan staging** dengan tool tepercaya dan lisensi tetap utuh. Contoh perintah yang dijalankan pemilik secara lokal (ganti path output dengan direktori staging sebenarnya):

```powershell
npx terser "bouquet/assets/vendor/three.core.js" --module --compress --mangle --comments all --output "<staging>/assets/vendor/three.core.js"
```

Ini bukan dependency PHP/hosting; belum dijalankan pada pekerjaan ini. Pertahankan `THREE-LICENSE.txt`, filename dan relative import. Periksa ukuran **hasil** benar-benar <1.000.000 byte dan semua file staging mematuhi limit. Jika tidak, gunakan build minified resmi dengan **versi yang persis sama** dan uji ulang; jangan mengambil versi lain sembarangan.

Jalankan staging lokal, pastikan WebGL ready, rotasi/zoom/fallback poster normal, tidak ada import 404 atau console error. Jangan klaim hero 3D didukung sampai ini lolos. Poster fallback membantu kegagalan WebGL, bukan alasan mengunggah vendor yang melanggar limit.

## 3. Database melalui phpMyAdmin (tanpa SSH)

1. Buat database di panel; gunakan hostname/user/database **persis** dari panel (biasanya bukan localhost). Jangan mengandalkan remote MySQL dari laptop.
2. Di database kosong buat tabel pencatat:

```sql
CREATE TABLE schema_migrations (
    migration VARCHAR(190) NOT NULL PRIMARY KEY,
    applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

3. Impor file `database/migrations/*.sql` dalam urutan **001 sampai 011**, satu per satu. Jangan import legacy fragments atau seed demo sebagai data toko nyata.
4. Setelah **satu file sukses seluruhnya**, catat nama lengkapnya, misalnya:

```sql
INSERT INTO schema_migrations (migration) VALUES ('010_customer_reviews.sql');
INSERT INTO schema_migrations (migration) VALUES ('011_review_privacy_guards.sql');
```

Contoh tersebut hanya untuk 010/011; catat 001–009 dengan basename masing-masing setelah sukses juga. Jangan mencatat file yang gagal. DDL bisa auto-commit sebagian; jangan replay buta. Untuk DB hosting yang sudah berisi data, backup dulu dan impor hanya migration yang belum tercatat setelah inspeksi schema.

5. Untuk katalog demo, masukkan hanya data/foto/harga milik pemilik yang sudah disahkan. Jangan menyalin akun/order/alamat pelanggan dari DB lokal.
6. Buat admin khusus demo dengan password panjang unik. Tanpa CLI hosting: buat akun admin pada DB lokal disposable menggunakan `scripts/create_admin.php` (password interaktif), lalu ekspor **hanya baris akun yang baru dibuat** beserta hash-nya melalui phpMyAdmin. Impor dengan kolom eksplisit, role admin dan is_active=1; jangan bentrok primary key, jangan membawa user lain, dan segera hapus file SQL setelah impor. Alternatif: operator menghasilkan `password_hash(..., PASSWORD_DEFAULT)` secara lokal dan memasukkan hash ke kolom `users.password`; jangan memakai password teks biasa atau default bersama.

## 4. Konfigurasi production/demo

Sediakan `.env` berdasarkan `.env.example`, **bukan menyalin `.env` lokal**:

```dotenv
APP_ENV=production
APP_DEBUG=0
APP_URL=https://subdomain-anda.example
DB_HOST=hostname-dari-panel
DB_PORT=3306
DB_NAME=nama-dari-panel
DB_USER=user-dari-panel
DB_PASS=rahasia-dari-panel
SESSION_COOKIE_SECURE=1
REVIEW_PHOTOS_ENABLED=0
```

Pada hosting normal, simpan `.env` di parent document root. Namun InfinityFree mendokumentasikan file di luar `htdocs` akan dihapus. Bila harus memakai `htdocs/.env`, **buktikan denial HTTP pada file konfigurasi dummy dahulu**, baru isi rahasia nyata. Akses `.env`, `/storage/`, log, dan listing folder harus ditolak. Jika perlindungan tidak efektif, hentikan deployment; jangan membuka admin.

Untuk demo, tambahkan pemberitahuan yang jelas bahwa situs bukan transaksi operasional. Biarkan transfer manual/konfirmasi WA sesuai flow yang ada; jangan memasukkan merchant/sandbox gateway dan menganggap transaksi nyata dibayar. Jangan memberikan kredensial admin kepada publik/teman kelas.

## 5. Upload dan izin

- FTP/file manager ke htdocs domain yang benar, termasuk dotfiles. Typical permissions file 644/directory 755; pakai izin writable minimum yang benar untuk pemilik proses server, jangan 777.
- `storage/logs` writable tetapi tidak dapat diunduh; `assets/uploads` wajib menolak eksekusi script. Nginx memerlukan aturan ekuivalen, bukan `.htaccess`.
- Foto review **tetap mati**: implementasi membutuhkan direktori privat di luar document root, sementara InfinityFree menghapus file di luar htdocs. Jangan mengubah backend menjadi direct public upload agar checkbox foto muncul.
- Jangan menimpa upload pelanggan saat redeploy. Backup DB dan file persisten **sebelum** upload ulang.

## 6. Checklist browser di hosting (dikerjakan pemilik setelah izin deploy)

- [ ] HTTPS, PHP/DB, katalog, detail produk, pencarian dan gambar normal.
- [ ] Hero Three.js bekerja, atau fallback yang disengaja jelas; seluruh vendor ada dan di bawah limit.
- [ ] `.env`, log, private files dan directory listing tidak terbuka; debug tidak tampil.
- [ ] Login admin bertahan, CSRF valid, akun biasa tidak dapat membuka moderasi.
- [ ] Kiriman ulasan teks menunggu moderasi dan tidak muncul publik.
- [ ] Approve menampilkan teks/rating asli; reject/unpublish menghilangkannya dari beranda/produk; audit tercatat.
- [ ] Average/count hanya baris published; kosong tetap menarik tanpa rating rekaan.
- [ ] Tidak ada label verified tanpa order selesai+dibayar yang benar. **Jangan membuat order paid palsu untuk demo publik.**
- [ ] Form menolak rating/teks/consent invalid, duplicate, token invalid, dan percobaan berlebih. Gunakan QA disposable, jangan menghabiskan kuota akun/live customer.
- [ ] Foto tidak ditawarkan ketika disabled; upload yang dipaksakan tetap ditolak server.
- [ ] Layout 360/390/768/1440 px, keyboard, Android/iPhone fisik, dan font fallback diperiksa.
- [ ] Cart/checkout/stock/payment tidak berubah tanpa transaksi yang sengaja diizinkan pemilik.
- [ ] Setelah sesi demo, hapus data uji yang ditandai, tutup session admin dan simpan hanya evidence tanpa identitas/rahasia.

InfinityFree memerlukan browser dengan JS+cookie. Curl 200 dapat berisi browser challenge, bukan halaman aplikasi; jangan menjadikannya satu-satunya bukti sehat. Same-origin polling admin menggunakan hits; tutup tab admin yang tidak dipakai.

## 7. Pemeliharaan, redeploy, fallback

- Ekspor backup DB berkala melalui phpMyAdmin dan unduh ke penyimpanan privat/offsite; jangan berharap backup penyedia selalu ada. Ukur restore di DB terpisah.
- Maintenance minimal bulanan untuk target retensi 30 hari (atau lebih sering agar target terpenuhi):

```sql
DELETE FROM review_submission_log WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY);
DELETE FROM review_submission_guards WHERE touched_at < DATE_SUB(NOW(), INTERVAL 30 DAY);
UPDATE product_reviews SET submitter_hash = NULL
WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY);
```

- Redeploy: backup → maintenance singkat → migration yang baru → source staging teruji → verifikasi browser → buka akses. Jika gagal, pulihkan code sebelumnya dan pertahankan tabel review; jangan drop data.
- Siapkan demo lokal/offline dan snapshot Vercel sebagai cadangan presentasi. Beri tahu dosen bahwa snapshot tidak menyimpan ulasan, bukan backend alternatif.
- Jangan aktifkan gateway, webhook, subscription cron, QRIS otomatis atau transaksi asli di free host tanpa pekerjaan/izin terpisah.
