# PORTFOLIO AUDIT — Beneranjualan.id

- **Tanggal audit:** 13 November 2026
- **Auditor:** audit teknis independen untuk RIKIRA
- **Lokasi proyek:** `D:\SEMESTER 5\E-BUSINESS\website-beneranjualan.id`
- **Commit yang diperiksa:** `f1f424c` (`main`), working tree memiliki perubahan yang belum di-commit
- **Metode:** pengujian lokal langsung, analisis source code, pemeriksaan database, dan pemeriksaan repository/remote
- **Batas:** tidak ada perubahan kode, tidak ada deployment, tidak ada penghapusan/pemindahan file

---

## 1. Ringkasan eksekutif

Beneranjualan.id adalah **storefront florist PHP/MySQL**, bukan katalog UMKM generik. Kekuatan utamanya ada pada tampilan visual, katalog produk, dan **handoff pemesanan ke WhatsApp**. Jalur yang benar-benar berfungsi dengan data saat ini adalah:

**home → katalog → detail produk → WhatsApp**

Bukan:

**home → keranjang → checkout → pembayaran → pesanan**

Sebab, pada database yang diperiksa:

- 72 produk aktif non-demo,
- **0 produk yang memenuhi syarat checkout langsung**,
- 72 produk berstatus *inquiry/request*,
- 0 pesanan,
- data bank, alamat, email, dan telepon toko kosong.

Kualitas visual dan responsivitas tergolong kuat. Namun ada tiga penghambat besar untuk portofolio publik:

1. **Repository GitHub-nya publik** dan berisi aset bisnis: 111 foto produk, PDF katalog harga 72 MB, video referensi, dan fragmen tabel `users`.
2. **Belum ada bukti izin publikasi** untuk brand, foto, harga, nomor WhatsApp, dan aset lain.
3. **Homepage mengirim ±9,7 MB** pada mobile maupun desktop, terutama karena tiga foto JPG berukuran 1,9–3,4 MB yang sebenarnya sudah punya versi WebP.

**Keputusan:** **BELUM LAYAK untuk publikasi sebagai portofolio publik/client work.** Layak untuk demo terbatas setelah perbaikan P1 dan izin tertulis. Layak tampil publik hanya setelah tiga gerbang wajib: izin, repo bersih, dan klaim yang jujur.

---

## 2. Ruang lingkup dan jenis bukti

| Jenis bukti | Yang dilakukan | Tingkat keyakinan |
|---|---|---|
| **Uji langsung** | PHP lint 57 file; `tests/run.php`; HTTP endpoint; browser headless Edge via CDP pada 320/390/768/1440 px; interaksi menu, pencarian, filter; query database; cek link WhatsApp; cek GitHub | Tinggi untuk kondisi lokal |
| **Analisis source code** | Auth, CSRF, checkout, upload, session, SQL, XSS, redirect, performa, aksesibilitas | Tinggi untuk alur yang dibaca |
| **Dokumen proyek** | `README.md`, `AUDIT_REPORT.md`, `TEST_REPORT.md`, `REMAINING_RISKS.md`, `IMPLEMENTATION_PROGRESS.md` | Konteks, bukan bukti independen |
| **Asumsi** | Perilaku produksi, pengiriman WhatsApp, perangkat fisik, Lighthouse/axe, payment gateway | **BELUM DIVERIFIKASI** |

**Tidak diuji langsung:**

- pengiriman pesan WhatsApp sungguhan (hanya link `wa.me` yang diuji),
- checkout end-to-end (tidak ada produk yang memenuhi syarat),
- login admin (tidak ada kredensial),
- perangkat fisik iOS/Android,
- Lighthouse, axe, dan screen reader nyata,
- hosting produksi, DNS, HTTPS, dan payment gateway.

Catatan: PHP built-in server bersifat single-thread. Pada pengujian paralel pertama, beberapa gambar sempat timeout. Setelah diuji ulang secara berurutan, tidak ada gambar rusak. Timeout itu **artefak server lokal**, bukan bug produksi.

---

## 3. Stack, struktur, dan dependensi

| Komponen | Temuan |
|---|---|
| Bahasa | PHP 8.3.33 |
| Database | MySQL 8.4.3, PDO, `utf8mb4`, prepared statements, `EMULATE_PREPARES=false` |
| Frontend | HTML server-rendered, CSS vanilla, JavaScript vanilla |
| 3D | Three.js **0.187.0** lokal, lisensi MIT |
| Font | Cormorant Garamond + DM Sans via Google Fonts (OFL) |
| Build tool | Tidak ada Composer/npm/build step |
| Web server | Apache `.htaccess`; dokumentasi menyarankan `bouquet/` sebagai document root |
| File PHP | 57 file, 0 error lint |
| Migrasi | 9 migrasi, semua tercatat di `schema_migrations` |
| Remote | `https://github.com/ayumarsha141-gif/website-beneranjualan.id.git` — **publik** |

Struktur penting:

| Path | Isi |
|---|---|
| `bouquet/` | Aplikasi aktif; document root |
| `database/` | Skema, migrasi, seed demo, panduan backup |
| `scripts/`, `tests/` | Setup admin, optimasi gambar, regression checks |
| `catalog-source/` | 111 foto sumber (74 JPG/PNG/WebP + 37 HEIC) + PDF katalog harga 72 MB |
| `references/` | Video referensi dan rekaman website |
| `ui-preview/` | Pratinjau statis 30,5 MB; bukan aplikasi PHP |
| `archive/legacy-database-fragments/` | Fragmen `users.frm`, `users.ibd`, `db.opt` |
| `backups/` | Backup lama; tidak tracked |
| `.env` | Kredensial lokal; **gitignored**, berada di luar document root |

Konfigurasi lokal: `APP_ENV=local`, `APP_DEBUG=1`, `SESSION_COOKIE_SECURE=0`. Ini wajar untuk lokal, tetapi **tidak boleh** dibawa ke produksi.

---

## 4. Kondisi data saat audit

| Metrik | Nilai |
|---|---:|
| Total produk | 90 |
| Produk aktif non-demo | 72 |
| Produk demo aktif | 0 |
| Produk checkout-eligible (`fixed` + `stock>0`) | **0** |
| Produk inquiry-only | **72** |
| Distribusi | 59 `fixed/request`, 13 `from/request` |
| Kategori | 20 |
| Baris `product_images` | 22 |
| Produk tanpa gambar | 0 |
| Deskripsi produk kosong | **72 dari 72** |
| Nama produk duplikat | 1 grup |
| Stok > 0 | **0** |
| Pesanan | **0** |
| Delivery slot | 0 |
| Builder component/preset/config | 0 / 0 / 0 |
| Subscription plan | 0 |
| Recommendation trait | 0 |
| User | 2 (1 admin, 1 customer) |

Pengaturan toko:

| Setting | Status |
|---|---|
| `contact_whatsapp` | terisi (14 digit, format `62…`) |
| `contact_email`, `contact_phone`, `address` | **kosong** |
| `bank_name`, `bank_account_number`, `bank_account_name` | **kosong** |
| `terms`, `privacy` | **kosong** |
| `shipping_flat` | 0 |
| `cod_enabled` | 0 |
| `payment_gateway_enabled` | 0 |
| `payment_note` | diarahkan ke WhatsApp |

Implikasi: **jangan klaim toko ini menerima pesanan online, pembayaran transfer, atau pengiriman terintegrasi.** Yang nyata adalah katalog dan percakapan WhatsApp.

---

## 5. Fitur dan status

| Fitur | Status | Bukti/catatan |
|---|---|---|
| Homepage + 3D scroll story | **Berfungsi** (headless) | Enam scene (dokumen proyek), fallback gambar, tanpa error JS; FPS tidak diukur |
| Katalog | **Berfungsi** | 72 produk, 12 per halaman, 20 kategori, filter harga/kategori/urutan |
| Pencarian | **Berfungsi terbatas** | `q=siera` → 2 produk; `q=buket` → 0 karena semua deskripsi kosong |
| Filter “tersedia” | **Tidak bermakna** | `stok=1` → 0 produk; semua produk `request`, bukan `stock` |
| Detail produk | **Berfungsi** | Harga, kategori, CTA WhatsApp; deskripsi kosong; CTA utama 20 px di bawah lipatan |
| WhatsApp inquiry | **Berfungsi sebagai handoff** | Link `wa.me` dibuat, pesan memuat nama + “Harga katalog”; pengiriman pesan belum diuji |
| Keranjang | **Ada kode, tidak relevan** | Selalu kosong dalam praktik karena semua produk inquiry-only |
| Checkout | **Ada kode, tidak dapat diuji** | 0 produk eligible; bank/alamat kosong; 0 pesanan |
| Pembayaran | **Belum aktif** | Transfer manual, data bank kosong, gateway mati |
| Pengiriman | **Belum terintegrasi** | Flat 0, tanpa kurir/route pricing |
| Login/register | **Ada kode** | Tanpa verifikasi email; reset password manual |
| Lacak pesanan | **Ada kode** | Tidak ada pesanan untuk diuji |
| Admin | **Ada kode** | `requireAdmin()` + CSRF; tidak login, tidak diuji |
| Builder 3D | **Belum siap demo** | 0 komponen/preset/config |
| Langganan | **Belum siap demo** | 0 paket |
| Rekomendasi | **Belum siap demo** | 0 trait |
| SEO | **Sebagian** | Sitemap, robots, canonical, OG; domain `beneranjualan.id` **NXDOMAIN** |
| Keamanan dasar | **Cukup baik** | PDO prepared, CSRF pada POST, session httponly/samesite, upload dibatasi |
| CSP/HSTS | **Belum ada** | CSP sengaja di server; HSTS belum terlihat |

---

## 6. Temuan berdasarkan prioritas

### P0 — Harus diselesaikan sebelum apa pun

#### P0-1. Repository publik memuat aset bisnis dan fragmen database

**Dampak:** kebocoran aset, harga, foto, video, dan potensi sisa data pengguna. Ini bukan hanya risiko portofolio; ini risiko privasi dan kepemilikan.

**Bukti:**

```powershell
curl.exe -s -o NUL -w "%{http_code}" https://github.com/ayumarsha141-gif/website-beneranjualan.id
# 200
git ls-tree -r --name-only origin/main | Select-String "price-list|references/|legacy-database"
```

Yang ada di remote publik:

- `catalog-source/` — 111 foto produk,
- `catalog-source/price-list/FULL CATALOG BENERANJUALAN.ID.pdf` — 72 MB,
- `references/*.mp4` — video referensi dan rekaman website,
- `archive/legacy-database-fragments/users.frm` dan `users.ibd`,
- `visual-evidence/` — 24 screenshot.

**Catatan:** tidak ditemukan `.env` yang tracked, dan tidak ditemukan hardcoded API key/private key di file tracked. Namun fragmen `users` tetap berpotensi memuat sisa data tabel pengguna. Isinya **BELUM DIVERIFIKASI**.

**Tindakan:**

1. Jadikan repo **private sekarang**, sebelum verifikasi kepemilikan.
2. Jika repo pernah publik dan berisi data sensitif: purge history atau buat repo baru yang bersih.
3. Jangan push `.env`, `backups/`, `catalog-source/price-list/`, `references/`, dan `archive/` ke repo portofolio.
4. Jika ada kredensial yang pernah ikut ter-commit, rotasi. (Saat audit, `.env` tidak tracked.)
5. Konfirmasi apakah akun GitHub `ayumarsha141-gif` memang milik pemilik proyek.

**Estimasi:** 2–4 jam + koordinasi.

---

#### P0-2. Izin publikasi dan kepemilikan aset belum ada

**Dampak:** tidak boleh menampilkan proyek sebagai “client work”, “studi kasus”, atau “portofolio” tanpa izin tertulis.

**Yang harus dikonfirmasi — semuanya `BELUM DIVERIFIKASI`:**

- [ ] Kepemilikan domain `beneranjualan.id` dan brand “Beneranjualan.id”
- [ ] Kepemilikan/izin kode aplikasi
- [ ] Izin 111 foto produk
- [ ] Izin PDF katalog harga
- [ ] Izin nomor WhatsApp dan akun Instagram/TikTok
- [ ] Izin data pelanggan/pesanan (jika ada)
- [ ] Izin rekaman layar dan video referensi
- [ ] Izin aset 3D dan copywriting
- [ ] Status hubungan RIKIRA dengan pemilik: pemilik, vendor, atau pihak ketiga

**Catatan hukum:** repo tidak memiliki file `LICENSE` untuk kode proyek. Tanpa lisensi, kode berstatus *all rights reserved*. Three.js berlisensi MIT; font berlisensi OFL. Kode aplikasi **tidak otomatis boleh** dipakai ulang untuk template RIKIRA.

**Estimasi:** 1–3 jam koordinasi, bukan pekerjaan teknis.

---

### P1 — Harus diselesaikan agar layak demo

#### P1-1. Homepage 9,7 MB; tiga foto JPG menyumbang 7,5 MB

**Dampak:** loading lambat di mobile, kuota terbuang, pengalaman pertama buruk. Untuk portofolio, ini bertentangan dengan citra “rapi dan mudah”.

**Bukti langsung (Edge headless, 390×844 dan 1440×900):**

| Resource | Ukuran |
|---|---:|
| `story-petite-clawsha.jpg` | 3.447 KB |
| `story-grand-suflosha.jpg` | 2.146 KB |
| `story-signature-nasha.jpg` | 1.967 KB |
| `three.core.js` | 1.441 KB |
| `three.module.js` | 644 KB |
| **Total transfer homepage** | **9.775 KB** |

**Akar masalah:** `bouquet/index.php` baris 158–160 memakai JPG asli. Padahal sudah tersedia varian WebP 480/960:

- `story-petite-clawsha-480.webp` 52 KB / `-960.webp` 181 KB
- `story-signature-nasha-480.webp` 31 KB / `-960.webp` 95 KB
- `story-grand-suflosha-480.webp` 38 KB / `-960.webp` 117 KB

**Perbaikan:**

1. Ganti `<img>` fallback menjadi `<picture>` dengan `srcset` WebP 480/960.
2. Turunkan `loading="lazy"` untuk gambar yang benar-benar di bawah lipatan.
3. Pertimbangkan memuat Three.js hanya jika WebGL tersedia dan viewport cukup besar; sediakan fallback statis.
4. Target awal: **< 1,5 MB** untuk initial load mobile; **< 2,5 MB** total.

**Estimasi:** 2–4 jam. Dampak besar, biaya kecil.

---

#### P1-2. Klaim commerce tidak sesuai dengan kondisi aplikasi

**Dampak:** calon klien bisa mengira ini toko online lengkap, padahal checkout tidak berjalan. Ini melanggar prinsip “jangan mengklaim yang belum terbukti”.

**Fakta:**

- 0 produk checkout-eligible.
- 0 pesanan.
- Bank, alamat, email, dan telepon kosong.
- Semua produk `request`; `cart_add()` menolak produk request (`includes/functions.php` baris 539–541), sehingga cart selalu kosong.
- Halaman produk menampilkan `Rp 24.000` (contoh: Siera), tetapi juga “Ketersediaan dan harga akhir dikonfirmasi via WhatsApp”.

**Yang boleh diklaim:**

> “Katalog produk responsif dengan alur inquiry ke WhatsApp.”

**Yang tidak boleh diklaim:**

> “Toko online dengan checkout dan pembayaran.”
> “Sistem pesanan otomatis.”
> “Live client work.”
> “Meningkatkan penjualan klien.”

**Perbaikan:**

1. Posisikan sebagai **catalog + WhatsApp inquiry**.
2. Sembunyikan atau nonaktifkan cart/checkout/akun sampai benar-benar siap.
3. Beri label harga “Harga katalog” atau “Mulai dari”, bukan harga final.
4. Isi data toko atau jangan tampilkan halaman yang membutuhkannya.
5. Jika ingin mempertahankan checkout, sediakan minimal satu produk uji dengan harga tetap, stok, dan data bank; uji end-to-end; baru klaim.

**Estimasi:** 3–5 jam untuk repositioning UI; 1–2 jam jika hanya menyembunyikan fitur.

---

#### P1-3. Semua deskripsi produk kosong; pencarian inti gagal

**Dampak:** katalog hanya berupa nama dan foto. Pengguna yang mencari “buket” mendapat 0 hasil. Ini masalah konten dan UX, bukan sekadar bug.

**Bukti:**

| Uji | Hasil |
|---|---|
| Deskripsi kosong | **72 / 72** |
| `q=buket` | **0 produk** |
| `q=siera` | 2 produk |
| `stok=1` | **0 produk** |
| Nama duplikat | 1 grup |

`bouquet/katalog.php` baris 32–38 mencari `p.nama`, `p.deskripsi`, dan `p.kategori` (kolom teks lama), bukan nama/slug kategori relasional. Karena deskripsi kosong, pencarian praktis hanya mengenai nama produk.

**Perbaikan:**

1. Isi deskripsi 72 produk: bahan, ukuran, isi, cocok untuk momen apa, catatan personalisasi.
2. Tambahkan sinonim/kata kunci (“buket”, “bunga”, “hadiah”, “valentine”, “wisuda”).
3. Ubah pencarian agar ikut mencari nama kategori dan slug.
4. Perjelas arti filter “tersedia”: untuk produk `request`, tampilkan “bisa dipesan” bukan “stok 0”.
5. Perbaiki nama duplikat.

**Estimasi:** 8–12 jam konten (sebagian besar dari pemilik) + 2–3 jam kode.

---

#### P1-4. CTA WhatsApp utama berada 20 px di bawah lipatan

**Dampak:** pada layar 390×844, tombol “Hubungi WhatsApp” pertama berada di `top: 864 px`, sehingga tidak terlihat saat halaman pertama dibuka. Ada tombol floating WhatsApp, tetapi CTA utama tetap kurang menonjol.

**Bukti:** pengukuran DOM pada `/produk.php?id=12` di 390×844.

**Catatan:** halaman produk memiliki 7 tautan `wa.me` (produk terkait, footer, floating, CTA utama). Terlalu banyak CTA duplikat bisa mengaburkan aksi utama.

**Perbaikan:**

1. Naikkan CTA utama ke atas, dekat harga/status.
2. Tambahkan sticky bar mobile: “Tanya via WhatsApp”.
3. Kurangi CTA duplikat di area yang sama.
4. Pastikan pesan WhatsApp memuat nama produk, harga katalog, dan URL produk.

**Estimasi:** 1–2 jam.

---

### P2 — Perbaikan kualitas

| ID | Temuan | Bukti | Estimasi |
|---|---|---|---|
| P2-1 | **Dua `<h1>` di homepage** — satu terlihat, satu di fallback tersembunyi | `index.php` baris 79 dan 152; DOM count = 2 | 15 menit |
| P2-2 | **Kontras teks gagal AA** — `.page-lede`/`.result-count` 4,39:1; `.product-category` 3,30:1 pada 10,4 px | Perhitungan kontras di browser | 30–60 menit |
| P2-3 | **Focus drawer tidak dipindah/ditrap** — `aria-expanded` berubah, body overflow hidden, Esc menutup, tetapi fokus tetap di body | Uji keyboard/CDP | 1–2 jam |
| P2-4 | **N+1 query di product card** — query kategori per kartu | `includes/product-card.php` baris 8–14; 12 query/halaman | 1 jam |
| P2-5 | **Konfigurasi produksi belum aman** — `APP_DEBUG=1`, `SESSION_COOKIE_SECURE=0`, tanpa CSP/HSTS | `.env` lokal; `config.php` | 2–4 jam |
| P2-6 | **Domain tidak aktif** — `beneranjualan.id` NXDOMAIN; tidak ada demo live | `Resolve-DnsName`, curl | 1–2 jam + DNS |
| P2-7 | **Dead code** — `produk.php` masih memeriksa `is_demo=1` setelah query mengecualikan demo | `produk.php` baris 58, 105, 210 | 15 menit |
| P2-8 | **Artefak ganda** — `ui-preview/` 30,5 MB, statis, untracked; menduplikasi aset | 126 file, 30,5 MB | 30 menit dokumentasi |

Catatan P2-2: `.product-category` adalah label kecil (10,4 px) berwarna pink di atas krem. Jika dianggap dekoratif, naikkan ukuran/berat atau ganti warna; jika informatif, harus memenuhi 4,5:1.

Catatan P2-8: `ui-preview/index.html` secara jujur menyatakan “Pratinjau statis… Login, keranjang, checkout, dan pemesanan tidak aktif.” Ini bagus untuk demo visual, tetapi **bukan bukti aplikasi berjalan**.

---

## 7. Bukti pengujian langsung

### 7.1 Lint dan test

```text
php -l: 57 file, 0 failure
php tests/run.php: PASS 60 read-only checks
```

### 7.2 HTTP endpoint

| Endpoint | Status |
|---|---|
| `/` | 200, 58.343 byte |
| `/katalog.php` | 200, 47.687 byte |
| `/produk.php?id=12` | 200, 28.509 byte |
| `/cart.php` | 200, 17.826 byte (empty state) |
| `/checkout.php` | 302 → `/cart.php` |
| `/login.php` | 200 |
| `/admin/dashboard.php` | 302 → `/login.php` |
| `/sitemap.php` | 200, XML |
| `/robots.php` | 200, text |
| `/produk.php?id=999999` | 404 |

### 7.3 Responsif

Diuji pada 320, 390, 768, dan 1440 px:

- tidak ada horizontal overflow,
- menu mobile membuka/menutup dengan benar,
- Esc menutup drawer dan mengembalikan fokus ke tombol,
- filter mobile terlipat otomatis,
- pencarian dan pagination berjalan.

**Tidak diuji:** perangkat fisik, orientasi landscape, zoom 200%, dan screen reader nyata.

### 7.4 Performa

| Halaman | Transfer |
|---|---:|
| Homepage | **9.775 KB** |
| Katalog (`q=siera`) | 216 KB |
| Katalog kosong (`q=buket`) | 89 KB |
| Detail produk | 323 KB |

Homepage adalah outlier yang harus diperbaiki.

### 7.5 Keamanan

Yang sudah baik:

- PDO prepared statements; tidak ditemukan SQL injection pada parameter yang diuji.
- CSRF pada POST (`requireCsrf`), termasuk admin.
- Session `httponly`, `samesite=Lax`, `use_strict_mode`.
- Upload dibatasi dan `.htaccess` melarang eksekusi skrip di folder upload.
- `requireAdmin()` pada halaman/admin API.
- Order tracking memakai token; detail pesanan customer memakai `user_id`.
- Tidak ditemukan hardcoded secret di file tracked; `.env` tidak tracked.
- XSS pada query `q` di-escape (`&lt;img …&gt;`), bukan dirender mentah.

Yang masih menjadi risiko:

- repo publik (P0-1),
- `APP_DEBUG=1` jika terbawa produksi,
- belum ada CSP/HSTS,
- registrasi tanpa verifikasi email/rate limit,
- login rate limit per IP, bukan per akun,
- tidak ada audit log admin yang terlihat,
- `ui-preview` dan `catalog-source` dapat tersebar tanpa kontrol.

---

## 8. Kelayakan portofolio

### 8.1 Fitur yang layak didemonstrasikan

- Katalog responsif dengan 72 produk, filter, pencarian, dan pagination.
- Detail produk yang bersih dengan harga, kategori, dan CTA WhatsApp.
- Handoff WhatsApp yang memuat konteks produk.
- Empty state dan 404 yang rapi.
- Menu mobile, focus state, dan layout 320–1440 px.
- Visual 3D sebagai **kemampuan craft**, bukan sebagai fitur utama katalog.

### 8.2 Fitur yang tidak boleh diklaim sudah berfungsi

- Checkout, pembayaran, dan manajemen pesanan.
- Keranjang sebagai alur nyata.
- Builder 3D, langganan, dan rekomendasi.
- Pengiriman terintegrasi.
- Akun pelanggan dengan verifikasi email.
- “Live client”, “meningkatkan penjualan”, atau “digunakan pelanggan”.
- Performa cepat (homepage 9,7 MB).
- Keamanan produksi yang sudah teruji.

### 8.3 Screenshot dan video yang perlu disiapkan

**Screenshot minimal (6):**

1. Homepage mobile 390 px — hero dan kesan pertama.
2. Katalog mobile — grid, filter tertutup.
3. Katalog desktop — grid dan filter.
4. Detail produk mobile — harga, status, CTA WhatsApp.
5. Preview pesan WhatsApp — **nomor dan data pribadi disamarkan**.
6. Empty state / 404.

**Video 30–45 detik:**

- rekaman 390 px,
- alur: katalog → filter → detail → tekan WhatsApp → preview pesan,
- tanpa data pelanggan nyata,
- tanpa klaim checkout,
- tanpa musik yang tidak berlisensi.

**Jika hanya ingin tampil visual:** gunakan 3–5 screenshot dari `ui-preview/`, beri label **“Eksplorasi UI/UX”**, bukan “live client”.

### 8.4 Risiko keamanan dan privasi

| Risiko | Tingkat | Tindakan |
|---|---|---|
| Repo publik berisi foto, PDF harga, video, fragmen `users` | **Kritis** | Private + purge/sanitasi |
| Nomor WhatsApp terekspos | Sedang | Samarkan di screenshot; pastikan izin |
| Data pelanggan/pesanan | **Tinggi jika ada** | Jangan pernah tampilkan; gunakan data dummy |
| PDF harga 72 MB | Tinggi | Jangan publikasikan tanpa izin |
| Domain/brand milik pihak lain | Tinggi | Konfirmasi tertulis |
| Tidak ada lisensi kode | Sedang | Jangan reuse sebelum izin |
| Google Fonts eksternal | Rendah | Pertimbangkan self-host |

### 8.5 Aset dan kepemilikan yang harus dikonfirmasi

Semua item di bawah ini **BELUM DIVERIFIKASI**:

- domain dan brand,
- kode aplikasi,
- 111 foto produk,
- PDF katalog harga,
- nomor WhatsApp, Instagram, TikTok,
- copywriting,
- aset 3D dan scene,
- video referensi/rekaman,
- data pelanggan dan pesanan,
- izin menampilkan nama bisnis di portofolio.

### 8.6 Inspirasi untuk template katalog RIKIRA — clean-room

Yang boleh dijadikan **pola**, bukan salinan:

- information architecture: katalog → detail → WhatsApp,
- filter kategori/harga dan pagination 12 item,
- anatomi kartu: foto, nama, harga, status, CTA,
- template pesan WhatsApp yang memuat nama produk dan harga katalog,
- empty state dan 404 yang membantu,
- status pesanan di admin (jika nanti dibangun),
- sticky CTA mobile.

Yang **tidak boleh** disalin tanpa izin:

- foto, copy, warna, tata letak khas florist,
- scene 3D dan asetnya,
- kode mentah (repo tidak berlisensi),
- nama “Beneranjualan.id” dan identitas visualnya.

Jika pemilik memberikan izin kode, tetap tulis ulang untuk RIKIRA; jangan copy-paste. Untuk template RIKIRA, gunakan stack dan komponen sendiri.

---

## 9. Estimasi pekerjaan

| Pekerjaan | Prioritas | Estimasi |
|---|---|---:|
| Privatkan + sanitasi repo, purge jika perlu | P0 | 2–4 jam |
| Konfirmasi izin dan kepemilikan | P0 | 1–3 jam koordinasi |
| Optimasi homepage (WebP, lazy, 3D) | P1 | 2–4 jam |
| Reposisi catalog + WhatsApp, sembunyikan checkout | P1 | 3–5 jam |
| Isi 72 deskripsi + kata kunci | P1 | 8–12 jam konten |
| Perbaiki pencarian + filter ketersediaan | P1 | 2–3 jam |
| CTA above the fold + kurangi duplikasi | P1 | 1–2 jam |
| Aksesibilitas (H1, kontras, focus trap) | P2 | 2–3 jam |
| N+1 query + minor cleanup | P2 | 1–2 jam |
| Konfigurasi produksi + CSP/HSTS | P2 | 2–4 jam |
| DNS/domain/demo live | P2 | 1–2 jam + eksternal |
| **Total teknis** | | **±17–28 jam** |
| **Total konten** | | **±8–12 jam** |

Pada kapasitas 3 jam/minggu, total ini setara **8–13 minggu**. Untuk versi portofolio-minimum (P0 + performa + reposisi + CTA + aksesibilitas dasar), siapkan **±10–17 jam** atau **4–6 minggu**, belum termasuk konten dan izin.

---

## 10. Keputusan

### **BELUM LAYAK untuk publikasi publik sebagai portofolio/client work saat ini.**

Alasannya bukan karena kode jelek. Kodenya cukup disiplin, dan tampilannya kuat. Alasannya adalah:

1. **Izin belum ada** — ini gerbang yang tidak bisa diselesaikan dengan coding.
2. **Repo publik membocorkan aset bisnis** — harus ditutup lebih dulu.
3. **Klaim commerce akan menyesatkan** — checkout tidak berjalan dengan data saat ini.
4. **Homepage 9,7 MB** — bertentangan dengan citra produk yang rapi dan cepat.
5. **Katalog belum punya deskripsi** — pencarian “buket” gagal.

### Layak untuk:

- **Demo internal/terbatas** setelah P1 dan dengan data contoh.
- **Studi kasus visual** setelah izin, dengan label “eksplorasi UI/UX”, bukan “live client”.
- **Portofolio publik** hanya setelah:
  - [ ] izin tertulis,
  - [ ] repo bersih/privat,
  - [ ] P0 + P1 selesai,
  - [ ] klaim ditulis ulang secara akurat,
  - [ ] screenshot/video disamarkan dari data pribadi.

Jika ingin tampil cepat tanpa perbaikan besar: **tampilkan 3–5 screenshot katalog/detail sebagai eksplorasi desain**, bukan sebagai bukti toko online yang berjalan. Itu jujur dan tetap menunjukkan kemampuan.

---

## 11. Batasan audit

- Tidak ada kode yang diubah; hanya laporan ini yang ditambahkan.
- Tidak ada deployment, penghapusan, atau pemindahan file.
- MySQL, PHP server, dan Edge dijalankan sementara untuk pengujian lokal; data tidak diubah.
- Tidak dilakukan login admin, checkout end-to-end, pengiriman WhatsApp, uji perangkat fisik, Lighthouse, axe, atau uji produksi.
- Temuan performa diukur dengan resource timing di Edge headless, bukan Lighthouse.
- Temuan kontras dihitung dari computed style, bukan audit WCAG penuh.
- Dokumen proyek (`TEST_REPORT.md`, dll.) dibaca sebagai konteks, bukan bukti independen.
- Status kepemilikan, izin, dan perilaku produksi tetap **BELUM DIVERIFIKASI**.

---

## 12. Lampiran — perintah reproduksi utama

```powershell
# Lint dan test
php -l bouquet/*.php
php tests/run.php

# Jalankan lokal
php -S 127.0.0.1:8000 -t bouquet

# Cek endpoint
curl.exe -s -o NUL -w "%{http_code} %{size_download}" http://127.0.0.1:8000/
curl.exe -s -o NUL -w "%{http_code}" http://127.0.0.1:8000/produk.php?id=999999

# Cek repo publik
curl.exe -s -o NUL -w "%{http_code}" https://github.com/ayumarsha141-gif/website-beneranjualan.id
git ls-tree -r --name-only origin/main | Select-String "price-list|references/|legacy-database"

# Cek domain
Resolve-DnsName beneranjualan.id

# Cek bobot homepage: buka DevTools > Network, atau
# performance.getEntriesByType('resource') di console
```

**Artefak pengujian sementara** (di luar repo, boleh dihapus):

- `C:\Users\ASUS\AppData\Local\Temp\opencode\audit-shots\`
- `C:\Users\ASUS\AppData\Local\Temp\opencode\*.mjs`
- `C:\Users\ASUS\AppData\Local\Temp\opencode\*.php`

---

**Status akhir: BELUM LAYAK — layak setelah perbaikan P0/P1 dan izin tertulis.**
