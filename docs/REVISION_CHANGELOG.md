# Changelog revisi customer & admin

## 16 Nov 2026 — penyederhanaan alur pelanggan

- Mengganti hero homepage scroll-story panjang dengan hero statis yang langsung menampilkan CTA katalog, foto Signature Nasha dari aset proyek, dan CTA WhatsApp hanya ketika nomor sudah dikonfigurasi.
- Menghentikan pemuatan CSS/JavaScript story Three.js di homepage. File 3D lama tidak dihapus.
- Menyembunyikan promosi builder, rekomendasi, dan langganan dari navigasi customer; route dan kode tetap dipertahankan.
- Menghapus section “Butuh bantuan sebelum memesan”; tautan kontak diarahkan ke footer.
- Footer menampilkan email pemilik yang diminta (`mailto:beneranjualan.id@gmail.com`) dan lokasi Mataram, NTB.
- Setelah pemilik mengonfirmasi nomor resmi `+6285945883981`, nomor tersebut dipasang sebagai fallback WhatsApp; nilai yang diisi admin tetap menjadi prioritas.
- Merapikan heading cara pesan, visualisasi angka langkah, serta copy yang tidak mengklaim pembayaran otomatis. Detail produk kini mengambil kebijakan pembayaran dari setting toko, bukan label tetap “Via WhatsApp”.
- Tidak ada perubahan skema, database, produk, stok, pembayaran, atau deployment.

## Batasan diketahui

- Pemilik mengonfirmasi katalog, foto, harga, dan stok sudah diverifikasi. Pesanan harus dikonfirmasi melalui WhatsApp sebelum pembayaran; urutan operasional ini perlu dipatuhi.
- Pengelolaan katalog admin sudah ada dan dipertahankan; add-on produk terpisah belum tersedia. Wrapping/pita checkout yang sudah dikonfigurasi tetap menjadi satu-satunya opsi personalisasi yang didukung.
- Pesanan checkout standar membuat order dan reservasi/pengurangan stok secara transaksional sebelum pembayaran diverifikasi. Ini berbeda dari klik WhatsApp inquiry yang tidak mengubah stok. Operator perlu menyepakati kebijakan reservasi/cancel sebelum menerima pesanan nyata.

## 16 Nov 2026 — aksen 3D ringan

- Menambahkan `bouquet/assets/home-bouquet.js`: satu buket 3D dekoratif memakai Three.js lokal yang sudah ada, dimuat hanya ketika mendekati viewport, resolusi/pixel ratio dibatasi, tanpa shadow, berhenti saat keluar viewport/tab tersembunyi, dan menghormati reduced motion.
- Fallback SVG selalu tersedia jika WebGL gagal; foto asli dan CTA tetap menjadi fokus hero. Tidak mengembalikan story 3D panjang/scroll scene.
- Mengganti tanda `?` pada ikon langkah dengan simbol SVG sprite yang telah digunakan situs.

## 16 Nov 2026 — Premium 3D reconstruction

- Mengganti aksen 3D kecil dan foto hero besar dengan scene bouquet WebGL prosedural sebagai focal point. Foto produk asli tetap muncul pada katalog/featured cards.
- Spesifikasi, audit, screenshot, dan batasan dicatat pada `3D_REDESIGN_AUDIT.md`, `PREMIUM_3D_DESIGN.md`, `3D_REDESIGN_CHANGELOG.md`, dan `3D_REDESIGN_QA.md`.
