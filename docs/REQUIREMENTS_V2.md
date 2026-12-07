# Requirements V2 — Beneranjualan.id

Tanggal audit: 16 Nov 2026. Audit awal gagal terhubung ke MySQL; kemudian `php tests/run.php` berhasil menjalankan 60 pemeriksaan read-only. Nilai konfigurasi dan data bisnis live tidak diekspor/diperiksa. Status “sudah ada dan teruji” mengacu pada bukti test historis dan ditandai demikian, bukan klaim bahwa keseluruhan browser/E2E diuji ulang pada sesi ini.

## Status

- **SUDAH ADA DAN TERUJI** — implementasi dan pengujian historis tercatat pada test report; retest wajib sebelum rilis.
- **ADA TETAPI BELUM TERUJI** — kode ditemukan, tetapi bukti pengujian aktual sesi ini tidak ada.
- **SEBAGIAN** — hanya sebagian acceptance criteria tersedia.
- **BELUM ADA** — tidak ditemukan implementasi yang memenuhi requirement.
- **TERBLOKIR KEPUTUSAN OPERASIONAL** — perlu aturan/data pemilik sebelum dapat diaktifkan dengan benar.
- **DITUNDA** — secara eksplisit tidak dikerjakan dalam fase ini.

## Must — customer storefront dan katalog

| ID | Kebutuhan / acceptance criteria | Status dan bukti |
|---|---|---|
| H-01 | Hero tanpa intro wajib/scroll trap; katalog dan CTA cepat dicapai; foto berizin. | **ADA TETAPI BELUM TERUJI** — hero statis telah menggantikan story di `bouquet/index.php`; CTA katalog dan WhatsApp memakai aset/nomor resmi. Belum uji browser setelah revisi. |
| CAT-01 | Koleksi/kategori memakai data DB nyata dan tautan filter aktual. | **SEBAGIAN** — `categories` dan `produk.category_id` menyediakan satu kategori per produk; kategori di `index.php`/`katalog.php` berasal dari DB dan filter SQL. Pemisahan tipe koleksi vs momen dan satu produk di banyak momen belum tersedia. |
| CAT-02 | Wisuda/ulang tahun/pernikahan menampilkan produk yang benar-benar ditandai dengan momen itu. | **SEBAGIAN / TERBLOKIR KEPUTUSAN OPERASIONAL** — kategori per produk tersedia, tetapi belum ada relasi momen terpisah many-to-many. Harus ada definisi data dan pemetaan owner sebelum klaim filter momen. |
| CAT-03 | Filter harga min/max aktif dan dapat dikombinasikan dengan kategori; empty state. | **SUDAH ADA DAN TERUJI (historis)** — `bouquet/katalog.php`, SQL range/category, empty state. Uji historis dicatat pada `TEST_REPORT.md`; database sekarang tidak tersedia untuk retest. |
| CAT-04 | Kartu/detail berisi foto, nama, harga, deskripsi, koleksi, availability, pesan. | **SEBAGIAN** — reusable `includes/product-card.php`; detail `produk.php`; DB punya `deskripsi`, harga, `stok`, mode inquiry/fixed dan galeri foto. Tidak ada model variasi umum/komposisi terstruktur; jangan mengarang isi. Kartu tidak saat ini menampilkan deskripsi/momen terpisah. |
| CAT-05 | Foto responsif, LCP image eager, gambar bawah viewport lazy, dimensi stabil. | **SUDAH ADA DAN TERUJI (historis)** — responsive WebP srcset di template, dimensi eksplisit, hero `fetchpriority=high`, produk lazy; catatan metrik lab ada di `TEST_REPORT.md`. Belum ukur revisi ini/Core Web Vitals lapangan. |
| CAT-06 | Add-ons bergambar, berharga dan dapat dipesan hanya jika alur mendukung. | **SEBAGIAN** — wrapping/ribbon admin-configured tersimpan di `customization_options`, tervalidasi harga server dan punya checkout E2E historis. Add-ons katalog seperti snack/boneka/balon sebagai line item belum ada. |
| CAT-07 | Hapus promosi builder dan rekomendasi; jangan aktifkan UI semu. | **SEBAGIAN** — promosi builder/rekomendasi/langganan telah dikeluarkan dari navigasi; route/kode tetap ada. Langganan juga tidak dipromosikan. Langsung mengakses route tetap mungkin dan tidak dihapus. |
| H-02 | Cara pesan 4 langkah sesuai proses aktual; footer kontak resmi. | **SEBAGIAN** — homepage memiliki step, email/lokasi tetap; WA fallback `+6285945883981`. Step baru menyebut inquiry via WhatsApp, tetapi perlu uji copy terhadap proses order final. Nomor diberikan/dianggap terverifikasi oleh pemilik; belum dites klik browser. |

## Must — order, pengiriman, pembayaran

| ID | Kebutuhan / acceptance criteria | Status dan bukti |
|---|---|---|
| ORD-01 | Catat pemesan, kontak, penerima, alamat, produk, qty, opsi, tanggal/slot, custom card, catatan dan total DB. | **SUDAH ADA DAN TERUJI (historis)** — `checkout.php`, `proses_checkout.php`, schema order/detail, transaksi/idempotensi. Field yang tak tersedia karena mode operasional bisa opsional. Uji historis di `TEST_REPORT.md`. |
| DEL-01 | Kalender; tanggal lampau/penuh tidak bisa dipilih; server revalidate; concurrent capacity tidak terlampaui. | **SEBAGIAN** — native `input type=date` + API slots, tanggal tertutup, lead-time, lock row, capacity check, dan concurrency DB-level diuji historis (`includes/delivery.php`, `api/delivery-slots.php`, `proses_checkout.php`). UI bukan calendar picker khusus; full concurrent HTTP checkout belum diuji. |
| DEL-02 | Zona waktu dan aturan jam/hari, kuota, lead, libur, expiry/cancel, definisi reservasi akurat. | **TERBLOKIR KEPUTUSAN OPERASIONAL** — konfigurasi tersedia. Default historis `Asia/Jakarta`, lead 24 jam; tidak boleh dianggap kebijakan owner untuk Mataram. Default harus disetujui/diubah ke `Asia/Makassar` sebelum slot produksi dipakai. Slot dianggap terisi oleh order non-cancel; pending payment tidak auto-expire. Kebijakan ini perlu persetujuan. |
| ORD-02 | Greeting card max 200 char, counter, server validation, tersimpan dan tampil invoice. | **SUDAH ADA DAN TERUJI (historis)** — input `maxlength=200`, JS counter/preview, validasi backend dan kolom order; receipt/order detail mendukung. E2E dan escaping tercatat historis. |
| PAY-01 | Mode manual: order Menunggu Pembayaran, admin saja konfirmasi, payment status terpisah. | **SUDAH ADA DAN TERUJI (historis)** — default payment pending, `payment_transition_allowed`, admin POST+CSRF dan history. Checkout menyimpan stok saat order dibuat, bukan saat WA inquiry. Tidak ada pembayaran otomatis. |
| PAY-02 | COD tidak tersedia. | **ADA TETAPI BELUM TERUJI** — opsi checkout dihapus, server hanya menerima `transfer`, dan admin tidak lagi dapat mengaktifkan COD lewat form setting. Nilai lama di database tidak dihapus; order historis tetap terbaca. Runtime POST rejection belum dapat diuji tanpa DB. |
| PAY-03 | QRIS gateway otomatis dengan webhook signature/idempotency/nominal/order validation. | **BELUM ADA (produksi) / TERBLOKIR** — migrasi 003 memiliki tabel groundwork transaksi/webhook; tidak ada provider aktif, credentials, endpoint/signature/reconciliation. Tidak boleh klaim otomatis atau aktifkan. |
| CUST-01 | Guest order tanpa wajib akun; data tersimpan hanya dengan persetujuan, bisa edit/hapus aman. | **SEBAGIAN** — guest checkout ada; pelanggan login dapat simpan/reuse alamat bound-to-user dan opt-in. Hapus/edit address dan skenario shared-device/privacy E2E belum dibuktikan. Jangan auto-save data guest. |

## Must — admin, stok, audit

| ID | Kebutuhan / acceptance criteria | Status dan bukti |
|---|---|---|
| ADM-01 | CRUD produk/kategori, foto upload, aktif/nonaktif, harga, deskripsi, stok; admin role only. | **SUDAH ADA DAN TERUJI (historis)** — `admin/produk.php`, `produk-edit.php`, `kategori.php`; `requireAdmin`, CSRF, validation/upload helper. Admin image/product E2E historis. Uji tidak diulang. |
| ADM-02 | Stok model transparan, nonnegative, movement audit; tidak dikurangi saat klik WA. | **SEBAGIAN** — produk jadi (`produk.stok`) dan material (`inventory_items`) terpisah; tidak ada BOM umum yang menjembatani produk fixed dengan bahan. Inquiry WA tidak memesan/kurangi stok; standard checkout mengurangi stok saat order dibuat pending. Cancellation mengembalikan stok satu kali. Tidak ada expiry/release otomatis untuk unpaid orders. |
| ADM-03 | Pesanan tersimpan terlihat/detail, status sah, tanggal/prioritas, status persist & audit. | **SEBAGIAN** — list/detail/admin status transitions/history/audit ada dan E2E historis. Daftar sort created date, bukan prioritas delivery date; status `dikonfirmasi` belum ada, transisi perlu selaras aturan WA-first. Perubahan status sempat teruji historis. |
| ADM-04 | Notifikasi order tersimpan, indikator/popup, audio opt-in/izin browser. | **SUDAH ADA DAN TERUJI (historis)** untuk endpoint/toast/badge/unauthorized per test report; suara default off/izin belum uji actual audio. |
| ADM-05 | Audit pelaku/tindakan/waktu/entity/reference aman; termasuk stok/harga/payment/cancel. | **SEBAGIAN** — `admin_audit_logs` dan `order_status_history` dicatat pada operasi penting; login audit dan review cakupan event lengkap perlu verifikasi. Jangan menyimpan secret/password. |

## Should / Could / Won't

| ID | Kebutuhan | Status |
|---|---|---|
| SHOULD-01 | Wrapping/pita nyata dengan harga, pilihan dan stok relevan. | **SEBAGIAN** — pilihan checkout dan biaya dapat dikelola admin; belum ada stok opsi/persediaan untuk wrapping/ribbon. |
| SHOULD-02 | Pelanggan melihat perkembangan order dengan akses aman. | **SEBAGIAN** — tracking lewat order token/email dan akun; akses dan retest privacy diperlukan. |
| COULD-01 | Add-on snack/boneka/balon, line item/wishlist. | **BELUM ADA**, menunggu data katalog dan model transaksi; wishlist ditunda. |
| WONT-01 | Interactive 3D bouquet builder. | **DITUNDA untuk alur aktif** — route/kode tetap dipertahankan, tidak dipromosikan. |
| WONT-02 | AI expression/mood, autodebit subscription, AR preview. | **DITUNDA** — jangan bangun/iklankan pada fase sekarang. |

## Performa, accessibility, user testing

- Target LCP ≤2 s: **ADA DATA HISTORIS LAB, BELUM DIJAMIN**; nilai mobile/desktop dan keterbatasan ada di `TEST_REPORT.md`. Tidak ada benchmark sesi ini.
- Viewport 320×568, 375×667, 390×844, 430×932, 768×1024, 1366×768: **SUDAH ADA BUKTI HISTORIS sebagian**; revisi V2 final belum diuji browser. Jangan menyamakan bukti lama dengan build terbaru.
- Keyboard, focus, contrast, tap target dan screen reader menyeluruh: **SEBAGIAN / BELUM DIAUDIT LENGKAP**.
- User test tanpa pendamping: **BELUM ADA**. Tidak ada metrik waktu/keberhasilan atau wawancara yang dapat dilaporkan.

## Dependensi dan keputusan yang memblokir

Kebijakan pemesanan WA sebelum bayar vs checkout transfer yang tersedia; aturan kapasitas/expiry untuk unpaid; timezone Asia/Makassar; klasifikasi koleksi vs momen; approval model stok/BOM; detail transition/status order; nomor merchant/provider + sandbox untuk QRIS; metode komunikasi buyer status; dan kebijakan data pelanggan. Rinci di `OPEN_DECISIONS.md`.
