# Premium 3D design specification

## Arah

**Botanical atelier / editorial product sculpture**: satu arrangement 3D menjadi focal hero, dengan ruang kosong yang dikendalikan, warna botanical hangat dan material matte. Hero memperkenalkan craftsmanship; foto produk database tetap sumber kebenaran di katalog.

Palet scene: warm ivory `#F7F4EE`, botanical green `#29463A`, sage `#A9B7A4`, dusty rose `#BD8589`, champagne paper `#D8C5AB`, warm charcoal `#28312B`. Warna halaman lain tetap mengikuti token existing, kecuali penyesuaian scope hero.

## Komposisi

- **Desktop ≥ 900 px**: header normal; hero 2 kolom editorial. Copy kiri (eyebrow, headline, deskripsi ringkas, CTA katalog + WhatsApp), scene 3D di kanan tanpa foto/frame 2D dan tanpa kartu e-commerce di sekitar model. Tinggi scene maksimal sekitar 620 px.
- **Tablet**: copy dan scene menjaga rasio seimbang; scene/camera menyesuaikan lebar container.
- **Mobile ≤ 760 px**: copy dan dua CTA lebih dulu; scene berada setelah CTA dengan tinggi adaptif sekitar 270–340 px. Kamera/framing lebih frontal dan menempatkan keseluruhan buket dalam batas scene. Section kategori tidak dipaksa jauh ke bawah.
- Scene transparan dan menyatu pada warm ivory. Satu contact shadow lembut di bawah wrapping; tidak ada particle, neon/glow, text palsu, atau data harga/stok pada scene.

## Spesifikasi model prosedural (komponen terpisah)

- 6 bunga utama (rentang target 5–7), tidak identik/sejajar: 3 layered rose, 2 tulip/cup, 1 daisy/anemone accent; 3–5 filler florets kecil dan sekitar 7–9 foliage leaves.
- Kelopak memakai surface geometri bergrid yang taper ke ujung, cupped/cambered dan shaded smooth; distribusi kelopak/ring berbeda per jenis bunga. Bukan bola pipih yang diberi nama bunga.
- Batang berkumpul pada binding point dan menyebar alami ke flower heads; daun berprofil lancet, sedikit lengkung serta midrib/subtle relief.
- Wrapper: 5–6 paper panels dari neck sempit ke open flared rim, panel punya overlap/offset, scallop sangat halus dan ketebalan/inner lining yang masuk akal. Bukan cone terbalik polos. Stems berakhir tersembunyi di bawah neck.
- Ribbon: band lebar mengitari neck, bow dua loop berongga, knot, dan dua tails melipat turun. Tidak sekadar torus atau tali tipis.
- Arrangement asimetris namun bertumpu pada binding point; kepala bunga memiliki tinggi, kedalaman, skala, arah normal dan palette berbeda.
- Geometri/material dibuat sebagai factory terpisah (petal/flower/leaf/paper panel/ribbon) di `home-bouquet.js`, agar bisa direfine tanpa menyentuh builder bisnis.

## Material dan lighting

- `MeshStandardMaterial` roughness sedang-tinggi untuk kelopak/daun/kertas; satin ribbon roughness menengah dengan sheen subtle bila didukung versi Three, bukan plastik high-gloss.
- Hemisphere/ambient fill lembut, key directional dari kiri-atas, fill lembut dan rim halus dari belakang. Ground/contact shadow rendah kontras, tidak menutupi CTA.
- Shadow hanya di scene kecil; ukuran peta dibatasi dan mobile menggunakan kualitas lebih ringan. Semua mesh memakai smooth normals; detail tidak mengandalkan tekstur eksternal besar.

## Camera dan motion

- Perspective 30–38°; focal point kira-kira pada kepala bunga dan collar. Tidak ada orbit/scroll camera; keseluruhan model tidak boleh terpotong.
- Desktop camera menampilkan volume 3/4. Mobile uses separate position/FOV lebih frontal dan jarak terukur, bukan sekadar mengecilkan desktop canvas.
- Entrance maksimum sekitar 450–650 ms dengan CSS opacity/translate kecil; scene render segera dan CTA langsung aktif.
- Idle tilt maksimal sekitar ±2° pada 12–18 fps, hanya saat hero terlihat. Pointer parallax opsional dan tidak menangkap klik/scroll.
- `prefers-reduced-motion`: tidak ada idle/entrance motion; render statis. Pause ketika tab tersembunyi/scene offscreen; satu loop maksimal; lifecycle bersih pada pagehide/context-loss.

## Batas performa dan fallback

- Three.js lokal saja; loader dinamis setelah hero dekat viewport/idle, pixel ratio maksimal 1.35 desktop/1.1 mobile, tanpa HDR/large textures.
- Target desain: <120 draw calls dan <80k triangles. Ini acceptance budget, bukan hasil ukur sampai renderer stats/browser profiling dilakukan.
- Poster WebP desktop/mobile dibuat dari screenshot canvas scene yang sama dan menjadi preview/loading fallback; saat WebGL siap poster crossfade keluar. Jika poster juga gagal, ilustrasi SVG botanical statis menjadi fallback terakhir. Copy/CTA/katalog tidak menunggu scene.
- Uji minimum: reduced motion, WebGL context failure, resize/orientation, pause/resume, CTA/navigasi tetap HTML, no horizontal overflow.

## Acceptance visual

Scene 3D harus jelas menjadi fokus kanan hero desktop dan terlihat substansial (bukan badge). Pada mobile tetap mudah dikenali sebagai rangkaian bunga, namun CTA tidak tertutup dan tidak perlu scroll panjang. Bentuk mesh perlu dilihat di browser pada empat screenshot target sebelum acceptance dianggap lulus.
