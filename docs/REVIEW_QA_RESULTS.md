# Hasil QA ulasan pelanggan

Tanggal: 17 November 2026. **Status: implementasi + lint selesai; QA ulang final hardening belum lengkap. Bukan sign-off produksi.**

## Bukti yang benar-benar dijalankan

| Pemeriksaan | Hasil aktual | Batas bukti |
|---|---|---|
| PHP syntax, implementasi awal | File PHP review/home/product/admin lulus | Sebelum hardening lanjutan |
| `php tests/run.php` awal | **72 read-only checks PASS** | Bukan hitungan suite final setelah tambahan test/kolom 011 |
| GET localhost `/`, `/ulasan.php` | HTTP 200 | Sebelum hardening, bukan hosting publik |
| Playwright Chromium desktop 1440×1000 | **38/39 checks PASS** pada putaran terakhir | Satu check console-error gagal dengan resource 404; URL penyebab belum dipastikan |
| Lint final source | **13 file PHP PASS**, `node --check bouquet/assets/reviews.js` exit 0 | Parsing saja; tidak membuktikan alur HTTP/SQL/render final |
| Migrasi 010 | Applied lokal, tidak seed ulasan | Sudah dicatat schema_migrations |
| Migrasi 011 | Applied lokal melalui MySQL CLI setelah full backup; dua migration tercatat | DDL berhasil, belum membuktikan concurrent request behavior |
| Pembersihan QA | Ulasan 0; order `QA-REVIEW-20261117` 0; akun `qa-review-admin` 0; guards baru 0 | Tidak menghapus akun/order pengguna lain; log throttle temporer lama bisa tersisa sampai retensi |

Lint final dijalankan dengan `php -n -l` (tanpa menjalankan aplikasi) untuk:
`ulasan.php`, `review-photo.php`, `admin/ulasan.php`, `index.php`, `produk.php`, `kebijakan.php`, `includes/functions.php`, `includes/header.php`, `includes/footer.php`, `includes/icons.php`, `admin/includes/admin_header.php`, `admin/dashboard.php`, dan `tests/run.php`.

Backup lokal sebelum 011: `backups/before-review-011-20261117-095129.sql` (ignored, di luar document root; jangan upload/share). Restore backup ini **belum diuji**. Backup tersebut dapat memuat fixture QA sebelum cleanup; bukan dataset untuk hosting/demo publik.

Tidak ada bukti backup sebelum penerapan 010 pada sesi awal; jangan menyatakan rollback pra-010 telah dibuktikan. Backup penuh yang dipastikan pada pekerjaan lanjutan adalah backup sebelum 011 di atas.

## Alur yang lulus pada browser sebelum hardening terakhir

- Empty state asli dan form nama/rating/consent.
- Guest submission masuk pending, tidak langsung tampil.
- Matching order/email + produk yang ada pada order menghasilkan verified flag.
- Duplicate order+produk ditolak.
- Payload `<script>` pada nama/teks ditampilkan literal di admin; tidak ada alert XSS.
- Login admin, daftar pending, tautan order, approve, public card, rating asli empat bintang, produk dan foto tampil.
- Review muncul pada halaman produk.
- Reject dengan alasan, filter rejected, alasan tersimpan, delete, dan penghapusan public card kembali ke empty state.
- Putaran terakhir: tidak ada failed request atau HTTP-error response yang teramati Playwright, **tetapi console masih melaporkan satu 404**. Putaran sebelumnya punya poll `ERR_ABORTED` saat navigasi cepat; tidak muncul pada putaran terakhir.

Data ini **fixture QA lokal**, bukan testimoni pembelian nyata. Order sementara dibuat selesai/dibayar untuk menguji pencocokan tanpa gateway atau uang berpindah, lalu dihapus. Tidak ada review/order itu di publik, dan semua review QA dibersihkan. Jangan menyalin fixture ke hosting.

Screenshot sementara sesi (bukan bukti final setelah hardening) tersimpan di direktori temp OpenCode: `qa-home-empty.png`, `qa-review-form.png`, `qa-admin-pending.png`, `qa-home-published.png`. Tidak dipublikasikan atau dipakai sebagai materi testimoni. Screenshot empty state ditinjau; tidak ada screenshot mobile final.

## Perubahan setelah pengujian browser tersebut

Hasil 38/39 **tidak boleh dianggap** menandatangani perubahan berikut:

1. Foto pindah dari direct public upload menjadi privat di luar document root, endpoint status-gated/no-store dan re-encode GD; default uploads mati.
2. Throttle berubah dari count-then-log/fail-open ke transactional admission per HMAC, fail-closed; migrasi 011 menambah guards dan unique fingerprint/order scope.
3. Backend menolak rating malformed, tidak memotong panjang teks ke valid, dan menampilkan error nyata untuk form kadaluwarsa/honeypot.
4. Konfirmasi memakai session, native no-JS constraints, rating DOM 1→5 tanpa visual reorder, fokus error, font control/tap target, BFCache submit reset.
5. Filter “semua” admin dipertahankan, pencarian ID/report contact ditambah, consent publishing dicek, foto legacy/log download ditolak Apache, cache version diperbarui.
6. Admin memakai favicon SVG eksplisit. Ini menangani kemungkinan permintaan favicon default, **bukan bukti bahwa console 404 tadi sudah selesai**.

## QA wajib berikutnya (belum dijalankan)

| Skenario | Harapan |
|---|---|
| Jalankan suite terbaru | `php tests/run.php` lulus sesudah 010+011; hasil baru dicatat, jangan memakai angka 72 lama |
| Guest teks sah / tanpa produk | Satu pending row, consent tersimpan, no badge palsu, PRG sekali |
| CSRF hilang/array/salah | Tidak insert, error jelas, tidak 500 |
| Rating 0/6/float/array; teks 19/1501; consent kosong/0 | Ditolak backend, teks tidak dipotong menjadi seolah valid |
| Honeypot/timestamp <2s/>2h/tampered | Tidak insert dan tidak ada pesan “diterima” palsu |
| Tiga percobaan lintas session/IP sama | Batas 3/jam, berikutnya ditolak; request paralel tidak melewati slot; DB guard gagal menutup admission |
| Duplicate non-order dan order tanpa produk | Unique guard menolak pengiriman ulang/concurrent insert |
| Order salah email/belum selesai/belum dibayar/produk lain | Tidak verified; tidak mengungkap identitas/order detail |
| Foto disabled namun multipart dipaksakan | Ditolak; tidak ditulis ke disk |
| Foto enabled di staging GD+private dir | MIME spoof/PHP/SVG/oversize/decode gagal ditolak; valid direencode, metadata dibuang, nama acak |
| Foto pending/rejected/withdrawn: tamu vs admin | Tamu 404; hanya admin aktif dapat preview pending; deleted URL 404; no-store/nosniff |
| Consent/published filter dan 1-star sah | Tidak auto-publish; teks/rating tidak berubah; rating rendah tidak disembunyikan hanya karena nilainya |
| Semua action admin / CSRF salah / nonadmin | Mutasi hanya admin+token benar; reason/audit tepat; failure tidak menghapus record lain |
| Report/penghapusan | ID dapat dicari, alasan tercatat, konten/foto ditarik, kontak pemilik benar |
| No-JS, Tab/arrow/space, submit invalid, BFCache | Native form tetap bekerja; urutan rating konsisten; fokus terlihat; tombol kembali aktif |
| 360/390/768/1440, iOS/Android fisik | Tidak overflow; teks/control terbaca; keyboard tidak menjebak; CLS/field CWV belum diukur |
| Regression komersial | Katalog/WA/cart/checkout/stok/status pembayaran tidak berubah oleh fitur ulasan |
| Hosting publik setelah izin | PHP/DB/SSL/session/uploads/asset cap diuji browser; ulang QA tanpa data pelanggan asli |

Pengujian adversarial final memerlukan lingkungan disposable dengan isolasi jaringan (loopback saja), env tanpa secret ambient, filesystem terbatas, serta batas resource/waktu. Harness Windows sesi ini belum memberikan semua kontrol OS tersebut; **tidak dilakukan eksekusi security test final tambahan tanpa isolasi itu**. Lint/source review dan operasi migrasi/cleanup lokal di atas bukan pengganti test tersebut.

## Daftar perubahan scope review

- Baru: `bouquet/ulasan.php`, `bouquet/review-photo.php`, `bouquet/admin/ulasan.php`, `bouquet/assets/reviews.js`, `bouquet/storage/.htaccess`, migrasi 010/011.
- Integrasi: `bouquet/index.php`, `bouquet/produk.php`, `bouquet/kebijakan.php`, helpers/header/footer/icons, admin header/dashboard, CSS storefront/admin, proteksi upload, `.env.example`, `.gitignore`, dan `tests/run.php`.
- Dokumentasi: lima dokumen audit/spec/QA/deployment ini, `README.md`, `database/README.md`.
- Banyak perubahan lain sudah ada sebelum tugas review; tidak di-reset atau dianggap hasil pekerjaan ini. Snapshot Vercel tidak diubah/deploy ulang.

## Keputusan rilis

**HOLD public deployment** sampai QA final dan staging host lulus, minifikasi vendor memenuhi limit, serta pemilik memberi izin/akun hosting. Tidak ada bukti yang mengizinkan klaim “sudah berjalan publik di InfinityFree” atau “semua pengujian final lulus”.
