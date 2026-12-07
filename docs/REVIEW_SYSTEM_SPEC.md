# Spesifikasi ulasan pelanggan

Status 17 November 2026: implementasi lokal tersedia; migrasi 010 dan 011 diterapkan lokal. **Belum deploy publik; QA ulang setelah hardening belum lengkap.**

## Pengalaman pelanggan

- Beranda: **Cerita dari Pelanggan**, “Setiap rangkaian punya ceritanya.”, setelah katalog/rentang harga dan sebelum cara pesan. Grid editorial statis, bukan carousel/autoplay.
- Produk: ulasan terbit untuk produk tersebut dan tautan formulir ber-konteks.
- Empty state: “Belum ada cerita yang dibagikan. Jadilah yang pertama mengulas pengalamanmu.” Tidak menampilkan average, orang rekaan, atau testimoni seed.
- Hanya status `published` ditampilkan. Average/count dihitung dari baris terbit, bukan dari pending/rejected. Beranda menampilkan enam terbaru, halaman produk tiga terbaru; belum ada arsip publik berhalaman.
- Form `ulasan.php` tanpa login: nama tampilan 2–60 karakter, rating integer 1–5, teks 20–1.500 karakter, produk opsional, bukti order opsional, foto kondisional, dan persetujuan publik wajib. Tidak meminta alamat/telepon.
- Pilihan rating tidak diisi otomatis. Backend menolak nilai tidak valid, bukan memotong teks panjang agar terlihat valid. Isian tetap ada bila gagal; file harus dipilih ulang oleh pengguna.
- Berhasil hanya setelah INSERT sukses, dengan redirect dan konfirmasi session sekali pakai; URL `?terkirim=1` sendiri tidak membuktikan kiriman tersimpan.

## Pembelian terverifikasi

Pencocokan server membutuhkan nomor pesanan + email yang sama dengan `pesanan`, status **selesai**, dan payment_status **dibayar**. Bila produk dipilih, harus ditemukan pada `detail_pesanan` milik order itu. Bukti tidak cocok tidak mengungkap isi/identitas order; ulasan bisa tersimpan **tanpa badge**. Ini verifikasi kecocokan catatan order, bukan verifikasi identitas hukum pelanggan.

Email/nomor yang dimasukkan tidak disalin menjadi identitas publik pada review; hanya FK `pesanan_id` disimpan bila cocok. Flag tidak dapat diaktifkan dari form pelanggan/admin. Template tidak menampilkan badge bila FK order sudah hilang. Tidak ada perubahan payment status oleh fitur ulasan.

## Keamanan dan pembatasan

- Semua mutasi POST dengan CSRF session; prepared statements PDO; semua output pelanggan escaped (`e()`, termasuk `nl2br(e(...))`). Tidak mengizinkan rich HTML.
- Honeypot + timestamp bertanda HMAC session: umur 2 detik–2 jam. Gagal tidak lagi diberi pesan sukses palsu.
- Rate limit: **3 percobaan/jam dan 10/hari per HMAC IP**. Shared Wi-Fi kelas dapat berbagi kuota; jangan menghapus proteksi demi demonstrasi publik. Percobaan valid-CSRF memakai slot sebelum validasi konten/upload/order.
- Row guard InnoDB di `review_submission_guards` menserialkan admission lintas session; pencatatan + keputusan dalam transaksi. Bila DB throttle gagal, kiriman tidak diterima (fail closed).
- Unique fingerprint nama/rating/teks/produk menolak kiriman identik. Unique order-scope melindungi order+produk termasuk ulasan umum tanpa produk, tidak hanya FK nullable.
- IP mentah tidak disimpan di tabel ulasan/throttle; salt acak di `store_settings`. Ini **pseudonimisasi**, bukan anonimitas absolut dan bukan proteksi terhadap spam terdistribusi.
- Housekeeping probabilistik 1/100 admission menghapus maksimal 500 log/guard >30 hari dan menganonimkan submitter_hash review lama per query. Pada trafik kecil jalankan maintenance manual terjadwal; 30 hari adalah target retensi, bukan janji penghapusan persis pada menit tertentu.

## Foto: opt-in dan privat

Default `REVIEW_PHOTOS_ENABLED=0`; ulasan teks tetap berfungsi tanpa GD. Untuk mengaktifkan:

1. Pastikan GD dengan dukungan codec yang dibutuhkan, fileinfo, dan memory PHP memadai.
2. Buat direktori writable privat **di luar `bouquet/` dan document root server sebenarnya**; set `REVIEW_PHOTO_DIR` absolut. Jangan memakai permissions 777.
3. Set `REVIEW_PHOTOS_ENABLED=1`, lakukan QA privat dulu.

Server memeriksa upload HTTP asli, byte aktual <=3 MB, MIME fileinfo + getimagesize yang cocok, JPG/PNG/WebP saja (bukan SVG), minimal 200×200 dan maksimal 6 megapiksel serta perkiraan headroom memory. GD mendecode, resize maksimal sisi 1.600, dan encode ulang JPEG; metadata asli/trailing content tidak disalin. Nama acak, permissions privat.

Foto tidak mempunyai URL file statis. `review-photo.php` mengecek status+consent setiap request; hanya foto published untuk pengunjung, foto pending untuk admin session **yang akunnya masih aktif**. Respons `no-store`, nosniff, MIME JPEG tetap; file/path invalid atau tak berizin menghasilkan 404. Penarikan/penghapusan mencabut akses endpoint; salinan yang telah diunduh orang lain tentu tidak bisa ditarik kembali.

Rejection menghapus foto, bukan rating/teks. Delete menghapus row+foto; audit menyimpan jenis tindakan/alasan, bukan salinan teks review. Foto upload versi awal di `assets/uploads/review-*` sekarang ditolak Apache; jika pernah ada file selain QA, pemilik perlu memindahkan/menghapusnya secara terkontrol. Jangan pindahkan file pelanggan tanpa backup dan izin.

**InfinityFree:** dokumen resmi menyebut file di luar htdocs dihapus. Karena implementasi tidak menurunkan standar dengan menyimpan foto pending di folder publik, **biarkan foto mati** pada demo InfinityFree.

## Moderasi dan laporan

Menu **Ulasan Pelanggan**: filter status, rating, produk, pencarian (termasuk ID ulasan dan nomor order), pagination 15, teks/foto/detail, tautan order, approve/reject/unpublish/delete dan riwayat audit. Tidak ada kontrol untuk mengubah rating atau teks. Jangan menolak keluhan asli hanya karena rating rendah.

Alasan minimal lima karakter untuk reject/unpublish/delete. Audit memakai `admin_audit_logs` dan helper logging yang sudah ada (best effort; pantau kegagalan log server). Riwayat review yang masih ada ditampilkan pada kartu; log review yang sudah dihapus tetap di database, belum ada layar arsip audit khusus.

Laporan/permintaan penghapusan menggunakan WhatsApp toko dengan referensi `#ID` dari kartu beranda (jika nomor toko tersedia). Admin mencari ID, memeriksa keabsahan permintaan secara privat, menarik bila perlu, lalu menolak/menghapus dan mencatat alasan. **Tidak ada helpdesk/report inbox database baru**, SLA otomatis, atau bukti kepemilikan berbasis OTP. Kebijakan ini juga ada di `kebijakan.php`.

## Perubahan database

| Objek | Isi |
|---|---|
| 010 `product_reviews` | Nullable `produk_id` (=product_id), `pesanan_id` (=order_id), `user_id`; nama/rating/teks, snapshot nama produk, `photo_filename` (=referensi gambar privat), status, verified, consent+timestamp, HMAC submitter, created/updated/published/moderated timestamp, moderator dan alasan |
| Constraint/index 010 | FK produk/order/user/moderator ON DELETE SET NULL; CHECK rating/status/consent/panjang; index status/publik/produk/throttle; unique order+produk |
| 010 `review_submission_log` | HMAC, outcome percobaan, timestamp; index koneksi+waktu |
| 011 | Nullable unique `submission_fingerprint`, `order_review_key`, index filename foto, tabel `review_submission_guards` dengan PK HMAC |

FK sengaja mengikuti nama tabel Indonesia yang sudah ada. Tidak mengubah isi order, produk, stok, atau transaksi lama. Migrasi 011 tidak mengedit migrasi 010 yang sudah diterapkan. Data review lama punya guard nullable; backfill unique guard pada instalasi yang sudah memiliki pelanggan harus ditinjau dahulu. Lokal masih nol review pada penerapan 011.

## Backup, pemasangan, rollback

- Backup full DB konsisten dan file upload privat sebelum migrasi; simpan di luar document root dan Git, dengan akses terbatas. Uji restore di database terpisah.
- CLI: `php scripts/setup_db.php` sesudah konfigurasi/backup. Tanpa SSH: impor SQL berurutan dan catat `schema_migrations` sesuai panduan hosting.
- DDL MySQL auto-commit; kegagalan di tengah migrasi **tidak otomatis rollback**. Periksa struktur sebelum mencoba ulang, jangan hapus catatan migrasi untuk memaksa replay.
- Rollback aplikasi paling aman: hentikan penerimaan ulasan, pulihkan versi PHP sebelumnya, **biarkan tabel baru** agar kiriman/audit tidak hilang.
- Jika rollback schema sungguh diperlukan, ekspor review+throttle+audit terkait dan backup file dulu. Operator dapat menghapus tiga tabel review (tidak menyentuh pesanan/produk), lalu menghapus catatan 010/011 dari `schema_migrations` hanya bila aplikasi review juga sudah ditarik. Ini menghapus review dan memerlukan persetujuan pemilik; tidak dijalankan otomatis.
- Untuk rollback hanya 011: hentikan writer, ekspor data; drop index `uq_review_fingerprint`, `uq_review_order_scope`, `idx_review_photo`, dua kolom baru dan tabel guards, lalu hapus catatan 011. Source PHP yang memerlukan 011 juga harus ditarik. Jangan jalankan rollback hanya karena form menampilkan error konfigurasi.

File inti: `bouquet/ulasan.php`, `bouquet/review-photo.php`, `bouquet/admin/ulasan.php`, helper reviews di `bouquet/includes/functions.php`, `bouquet/assets/reviews.js`, homepage/produk/header/footer/admin navigation/dashboard/styles, `.env.example`, `.gitignore`, dua migration, proteksi storage/uploads, kebijakan, dan `tests/run.php`.
