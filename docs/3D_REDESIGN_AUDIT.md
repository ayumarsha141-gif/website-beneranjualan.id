# Audit 3D redesign — Beneranjualan.id

Tanggal: 16 Nov 2026. Audit dilakukan sebelum perubahan source pada tugas Premium Minimalist 3D ini.

## Stack dan batas implementasi

- Storefront aktif `bouquet/` menggunakan PHP server-rendered, PDO/MySQL, vanilla JavaScript dan CSS. Tidak ada React, Vite, npm manifest, atau React Three Fiber.
- Three.js `0.187.0` tersedia lokal di `bouquet/assets/vendor/three.module.js` (MIT, menurut `README.md`); `three.module.js` mengimpor `three.core.js`. Pada kondisi awal audit, global `.gitignore` mengabaikan semua folder `vendor/`, termasuk dua file tersebut dan lisensinya. Source lokal dapat dirender tetapi bisa tidak ikut saat clone/deploy dari Git.
- PHP bootstrap/route, header/footer, homepage, katalog, detail, cart dan admin tetap terpisah. Scene hero adalah dekorasi presentasi, bukan add-to-cart/custom builder.

## Hero dan 3D yang ditemukan

- `bouquet/index.php` saat ini: hero copy + tombol katalog/WhatsApp; sisi kanan adalah foto JPEG `story-signature-nasha.jpg` di frame tinggi. Terdapat overlay `<canvas data-home-bouquet-canvas>` berukuran kecil (92–136 px).
- `bouquet/assets/home-bouquet.js` (perubahan uncommitted yang sudah ada sebelum tugas ini) menggambar buket dengan `SphereGeometry` kelopak, satu cone terbuka sebagai wrapper, batang cylinder dan daun sphere. Itu bukan model 3D premium dan bukan bagian dari foto produk.
- `bouquet/assets/florist-world.js` adalah story 3D procedural enam scene yang dipicu scroll; versi historis berada pada commit `f1f424c`. File masih tersedia, tetapi homepage sekarang tidak memuatnya. Mengaktifkannya kembali akan mengembalikan perjalanan scroll panjang, jadi tidak dipakai untuk hero baru.
- `bouquet/assets/bouquet-builder.js` membangun bouquet preview terpisah. Terdapat geometri wrapping panel, ribbon, dan layout petal yang lebih terstruktur. Hasil visual historis di `visual-evidence/v4-builder-preview/bouquet-front-1440.png` dan `bouquet-side-1440.png` sudah dibuka saat audit; tetap terlihat sebagai prototype procedural sederhana dan builder tidak dipanggil oleh hero.

## Aset / history / dependency

- Pencarian glob project untuk `.glb`, `.gltf`, `.obj`, `.fbx`, `.stl`, `.hdr`, `.exr`, `.ktx2` tidak menemukan aset model/environment 3D. Aset yang ada berupa foto katalog, screenshot QA, WebP dan ikon SVG.
- Git saat audit berada pada branch `main`, dengan banyak file tracked modified dan untracked (termasuk `home-bouquet.js`, Three story, builder, DB migrations, dan UI docs). Tidak checkout/reset/branch-switch dilakukan; perubahan tersebut diperlakukan sebagai kerja yang harus dipertahankan.
- Git history yang diperiksa menunjukkan commit `f1f424c` berisi hero story enam scene. `git show` mengonfirmasi `addFlower`, `addBouquet`, dan ribbon route procedural; tidak ada file model eksternal.
- Tidak ada package manifest; tidak memasang paket. `bouquet/assets/vendor/three.module.js` tetap satu-satunya runtime 3D.
- Implementasi menambahkan allowlist terbatas di `.gitignore` untuk mempertahankan Three.js/core/license dan endpoint yang dipakai; folder vendor lain tetap diabaikan.

## Sistem visual dan hubungan UX

- Token/CSS utama ada di `bouquet/assets/styles.css`; font Cormorant Garamond + DM Sans, palet botanical/ivory dan komponen CTA/katalog sudah ada. Hero dikelola oleh `.home-hero`, `.hero-grid`, `.hero-copy`, `.hero-visual`.
- Header/footer memakai `includes/header.php` dan `includes/footer.php`; modul halaman homepage dimuat dari footer. Katalog dan detail tetap PHP/database; CTA scene harus tetap `<a>` HTML biasa dan tidak menunggu WebGL.
- Homepage foto saat ini bukan sumber data katalog; produk nyata tampil pada kartu DB di bagian berikutnya. Redesign menghapus foto besar hanya dari hero, bukan dari kartu/galeri produk.
- Builder, rekomendasi, dan langganan adalah route terpisah; tidak akan diaktifkan/dipromosikan ulang oleh tugas ini.

## Gap yang akan diperbaiki

1. Foto 2D menempati visual hero utama dan WebGL hanya badge dekoratif kecil.
2. Mesh bunga saat ini adalah bola gepeng identik; wrapping hanya silinder-cone polos; tidak ada pita/bow yang terbaca sebagai kain.
3. Scene tidak memiliki presentasi produk (grounding/contact shadow, bentuk asimetris yang dikurasi, geometri kelopak/daun yang dibentuk) yang cukup untuk focal point editorial.
4. Hero CSS berasal dari iterasi responsif sebelumnya dan perlu komposisi/camera framing desktop-mobile khusus untuk visual besar.

## Yang dipertahankan

- Stack PHP, Three.js lokal, CTA/navigation routes, katalog query, filter, product cards, detail, foto asli katalog, manual payment dan admin tidak ditulis ulang.
- No scroll trap/story track; no real stock/product claims pada model 3D. Renderer dekoratif punya fallback, reduced-motion path, low pixel ratio dan pause lifecycle.
- Perubahan pengguna lain dalam working tree tidak direset atau ditimpa.
