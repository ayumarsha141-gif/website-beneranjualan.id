# Open decisions & operational blockers

Tidak ada keputusan di bawah ini yang boleh diisi dengan nilai contoh seolah data toko nyata.

| ID | Keputusan yang diperlukan | Default/kondisi source saat ini | Risiko jika tidak diputuskan | Pemilik keputusan |
|---|---|---|---|---|
| OD-01 | Apakah semua pesanan harus disepakati di WhatsApp sebelum order formal/pembayaran? | Product inquiry WA tidak membuat order; fixed-stock cart checkout dapat membuat pending-payment order dan menampilkan instruksi transfer | Pelanggan dapat membayar sebelum percakapan WA; stok berkurang saat order tercipta | Owner toko; blocker finalisasi urutan sales |
| OD-02 | Apakah admin harus membuat order setelah konfirmasi WA atau customer boleh checkout sendiri? Status “Dikonfirmasi” perlu definisi | Status sekarang `baru`, lalu proses; tidak ada `dikonfirmasi` | Status dan metrik operasional tidak merefleksikan proses | Owner + admin |
| OD-03 | Kebijakan unpaid order: reserve stock berapa lama, kapan expire, siapa melepas, apa dampak refund? | Stock decrement dalam transaction saat checkout order dibuat. Tidak ada expiry otomatis. Cancel admin merestore satu kali | Oversell/kekurangan stok tertahan oleh order tak dibayar | Owner; blocker aktivasi checkout live |
| OD-04 | Slot valid: hari/jam, kapasitas per slot, min lead, libur khusus, slot reservation saat unpaid, cancel/release | Admin configurable; tidak ada bukti nilai real pada database sesi ini. Code defaults: lead 24h | Kalender dapat menjanjikan kapasitas/jam yang tidak disanggupi | Owner + fulfillment |
| OD-05 | Zona waktu untuk Mataram | Data/default historis `Asia/Jakarta`; yang diperlukan Mataram adalah `Asia/Makassar` | Tanggal/lead bisa beda satu jam dan batas hari salah | Owner/admin harus set dan verifikasi sebelum aktifkan slot |
| OD-06 | Pembagian kategori: product type (Signature/Hampers) vs occasion (wisuda/ulang tahun/pernikahan); tiap produk bisa banyak momen? | `produk.category_id` satu FK dan legacy `kategori`; categories bukan type-safe taxonomy; rec traits bukan occasion relation | Filter momen salah atau kategori campur; data migration/mapping perlu owner approval | Owner katalog |
| OD-07 | Apakah deskripsi bebas cukup atau perlu komposisi, ukuran, variasi substitusi? | `deskripsi` TEXT dan `pricing_note`; tidak ada composition/variation table generik | Informasi produk tidak konsisten; jangan tampilkan field kosong/fiktif | Owner florist |
| OD-08 | Stok produk jadi vs stok bahan: produk mana yang dibuat per pesanan dan material mana yang dibatasi? Perlu BOM? | `produk.stok` untuk produk jadi; `inventory_items` terpisah; builder punya relasi komponen, katalog biasa tidak | Mengurangi stok bahan atau mengarang availability | Owner operasional |
| OD-09 | Metode bayar manual tepatnya: transfer, QRIS manual, atau WhatsApp invoice; kapan rekening diberikan? | Source default transfer manual; admin payment verification manual. User states WhatsApp confirmation before payment | Instruksi bayar bisa dikirim terlalu cepat/tidak konsisten | Owner finance |
| OD-10 | Gateway QRIS: provider/acquirer, merchant account, sandbox credentials, webhook URL/secret, refund/reconciliation | Migration 003 hanya menyimpan groundwork; payment gateway disabled, tidak ada endpoint/provider credentials | Status Dibayar palsu, kehilangan dana, secret exposure | Owner + provider; hard blocker F2 |
| OD-11 | Tanpa COD—setuju menonaktifkan checkbox, backend acceptance untuk order baru, tetapi pertahankan order historis? | Toggle `cod_enabled` masih ada dan backend menerima COD bila enabled | Customer bisa memilih COD | Owner; requirement menyatakan no COD, safe implementation should disable |
| OD-12 | Pelacakan perkembangan dibuka lewat akun, link token, atau WhatsApp? | Account/order token routes ada; akses shareable bearer token perlu review | PII/order status terlihat pemegang link | Owner + privacy reviewer |
| OD-13 | Penyimpanan data pelanggan: berapa lama, hapus alamat, hapus account/request? | Address opt-in untuk account dan terikat user; edit/delete UX/privacy E2E belum terverifikasi | Data berlebih/perangkat bersama | Owner + privacy review |
| OD-14 | Data kontak: email resmi dan nomor WA publik | Email `beneranjualan.id@gmail.com`; WA `+6285945883981` owner-confirmed. WA fallback ada di helper; setting admin override | Kontak stale jika admin override salah | Owner/admin |
| OD-15 | Add-on aktif: wrapping/ribbon list/price/photo/stock; chocolate/snacks/boneka/balon? | wrapping/ribbon tables & checkout, no general add-on catalog/line items | Customer memilih barang yang tidak bisa dipenuhi/dihitung | Owner katalog/ops |

## Keputusan yang sudah diterima dari pemilik dalam chat

- WhatsApp resmi adalah `+6285945883981`.
- Katalog/foto/harga/stok sudah dicek pemilik.
- Konfirmasi melalui WhatsApp perlu dilakukan sebelum pembayaran.
- COD tidak diperlukan berdasarkan requirement terbaru.

Pengakuan ini belum membuktikan bahwa admin setting database sudah sinkron; nilai setting bisnis tidak dibaca dalam audit read-only ini. WA fallback di source sudah memakai nomor yang disampaikan.
