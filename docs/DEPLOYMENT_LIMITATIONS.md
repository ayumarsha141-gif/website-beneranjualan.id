# Batasan deployment dan persetujuan

Status: 17 November 2026. Tidak ada deployment publik untuk fitur ulasan ini.

## Didukung oleh source, perlu QA host

- PHP server-rendered storefront, katalog/detail, session, pembayaran transfer manual dengan verifikasi admin.
- Ulasan tamu pending, moderasi admin, public approved-only, count/average aktual, verifikasi dari order yang cocok, dan penanganan laporan via kontak toko.
- Ulasan teks tidak membutuhkan upload atau GD. Foto adalah fitur opt-in dengan storage privat dan re-encode GD, bukan syarat demo.

## Tidak dapat dijanjikan pada free hosting

| Batasan | Dampak / keputusan |
|---|---|
| InfinityFree JS 1 MB | Core Three.js sumber 1,47 MB. Minifikasi di staging dan uji renderer wajib; upload mentah belum layak |
| Browser challenge | Incoming webhook/API client eksternal/monitor/link preview bisa terblokir. Curl 200 bukan bukti aplikasi sehat; same-origin browser berbeda dari external webhook |
| File di luar htdocs dihapus | Tidak memenuhi storage privat foto review. Foto tetap disabled untuk InfinityFree; jangan menaruh pending foto di URL publik |
| DB/extension/session akun belum diperiksa | Klaim marketing PHP/DB tidak membuktikan extension, izin, SQL dialect, kapasitas DB atau sesi akun tertentu |
| Limit CPU/hits/inode/storage | Asset dan polling admin menghitung request. Ada risiko suspensi/akses lambat; tidak ada load test atau uptime lapangan yang kami klaim |
| Tidak mengandalkan SSH/cron/mail | Migrasi/admin bootstrap via langkah manual; password reset otomatis memang belum aktif; langganan otomatis tidak dijalankan |
| SQL lama | `009_builder_quote_to_order.sql` memakai `DROP CHECK`/`DROP CONSTRAINT` dinamis agar bisa diimpor di MySQL 8 dan MariaDB; varian manual ada di `database/mariadb/` sebagai cadangan |
| Apache vs Nginx/PHP built-in | `.htaccess` bukan kontrol universal. Host harus memberikan denial ekuivalen untuk env/log/uploads |

Angka 5 GB disk, PHP 8.4 dan MySQL 8/MariaDB 11.4 adalah penawaran situs resmi InfinityFree saat ditinjau, **bukan hasil inspeksi akun**. Limit database individual, PHP memory dan versi extension harus dicatat dari panel sebelum deployment.

## Tidak didukung / sengaja tidak aktif

- Cloudflare Pages/Vercel static sebagai runtime PHP/MySQL; review/order tidak persisten pada snapshot.
- QRIS otomatis, callback payment gateway, auto-paid, autodebit, COD, webhook eksternal yang diasumsikan lolos.
- Kamera/AR/facial emotion AI. Builder/rekomendasi/langganan tetap source tertunda, bukan fitur bisnis yang dipromosikan pada demo ini.
- Email reset password sungguhan, public report-ticket inbox, OTP bukti kepemilikan review, arsip publik seluruh ulasan, notifikasi email moderasi.
- Rate limit sebagai proteksi absolut: NAT dapat menggabungkan pengunjung; IP terdistribusi dapat melewatinya. Pembatas berbasis DB dan moderasi tetap diperlukan.
- Jaminan menghapus foto yang sudah diunduh orang lain; endpoint no-store hanya mengontrol respons berikutnya.
- Audit keamanan menyeluruh aplikasi atau sertifikasi keamanan produksi. Pemeriksaan ini berfokus pada implementasi review dan kecocokan deployment.

## Gate sebelum publik

1. **Izin pemilik** untuk akun/domain/deploy/DNS/push dan salinan DB terpisah, tanpa data pelanggan asli.
2. Selesaikan QA ulang final source (khususnya 011, throttle lintas sesi, private photo endpoint, no-JS/keyboard/mobile), lihat `REVIEW_QA_RESULTS.md`.
3. Buktikan runtime/HTTPS/SQL/secret denial di host; penuhi limit Three.js tanpa mengubah desain/versi secara sembarang.
4. Isi kontak/rekening/policy yang benar. Jangan mengarang stok/harga/review atau membuat order lunas buatan demi label verified.
5. Pemilik menetapkan zona waktu/jam/pengiriman/reservasi stok dalam `OPEN_DECISIONS.md`; aplikasi bootstrap masih Asia/Jakarta, keputusan operasional Mataram belum dianggap selesai.
6. Uji restore dan siapkan fallback presentasi; admin hanya melalui session pemilik, password unik dan rahasia.

## Yang tidak dilakukan

Tidak ada push, deployment/redeployment Vercel, perubahan DNS, penggunaan merchant key, transaksi nyata, pengujian publik fitur ulasan, atau perubahan DB produksi. Migrasi dan fixture yang disentuh hanya DB loopback lokal. Foto review default mati; tidak ada testimoni publik yang ditinggalkan.
