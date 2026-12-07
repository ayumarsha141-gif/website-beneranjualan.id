# Hasil QA revisi

Tanggal: 16 Nov 2026

## Pemeriksaan yang dilakukan

- Audit source PHP, skema/migrasi, dokumen audit/testing, navigasi, homepage, katalog, detail produk, checkout, admin produk, settings, dan helper WhatsApp.
- `php -v`: PHP 8.3.33 tersedia.
- `php tests/run.php`: **tidak dapat dijalankan sampai selesai**. Bootstrap mencoba terhubung ke MySQL dan koneksi ditolak (`SQLSTATE[HY000] [2002] No connection could be made because the target machine actively refused it`). Tidak ada perubahan database yang dilakukan.
- Memeriksa helper WhatsApp memakai nomor resmi pemilik `+6285945883981` sebagai fallback, sementara nilai `store_settings.contact_whatsapp` yang diisi admin tetap meng-override fallback tersebut. Runtime link belum diuji karena database tidak tersedia.
- Tidak tersedia browser automation yang dijalankan pada sesi ini; tidak mengklaim hasil visual desktop/mobile.

## Belum diverifikasi / langkah manual

1. Jalankan MySQL lokal yang memang dimaksud, kemudian `php tests/run.php`. Jangan gunakan produksi atau jalankan migrasi untuk QA ini.
2. Jalankan PHP built-in server lokal dengan database staging/local yang berisi data valid. Uji homepage pada 1440px, 390px, dan 320px: CTA katalog tampil, hero tidak meminta scroll, gambar tidak overflow.
3. Klik CTA kategori dan uji kategori + harga + stok, reset filter, keyboard tab/enter/space, fokus terlihat, serta empty state. Pastikan hasil sesuai database.
4. Buka detail produk aktif dan nonaktif: cek deskripsi, harga, status stok, payment note, ongkir, gambar, serta WA hanya pada nomor uji/nomor resmi yang sudah disetujui.
5. Dengan admin lokal terautentikasi, uji tambah/edit/arsip/aktif produk, kategori, unggah format valid/tidak valid, batas ukuran, dan catatan pergerakan stok. Pastikan akun customer mendapat penolakan.
6. Uji cart/checkout dengan produk fixture lokal, harga/total server, ketersediaan stok, idempotensi, pembayaran tetap pending, dan cancel/restore sesuai aturan. Klik WA inquiry tidak boleh membuat order atau mengurangi stok.
7. Periksa console browser, layout/tombol bertumpuk, kontras, dan tap target di device/browser nyata sebelum rilis.

## Catatan QA

Laporan `TEST_REPORT.md` terdahulu memuat hasil pengujian historis, bukan hasil pengujian atas revisi sesi ini. Tidak ada hasil historis yang dinyatakan ulang sebagai eksekusi baru. Pemeriksaan produksi/deployment tidak dilakukan.
