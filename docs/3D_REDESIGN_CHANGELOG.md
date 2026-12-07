# 3D redesign changelog

Date: 16 Nov 2026

## Implemented

- Rebuilt the homepage right hero column as a full WebGL focal stage; removed the large 2D Signature Nasha hero photo. Real product photography remains in collection/catalog cards and detail pages.
- Replaced the earlier tiny sphere-petal badge with component-based procedural mesh work in `bouquet/assets/home-bouquet.js`:
  - six principal blooms (layered rose, cup/tulip and daisy forms) plus four filler florets;
  - curved, bevelled petal surfaces, tapered stems, shaped leaves, petal centers;
  - six overlapping folded wrapper panels, inner lining, scalloped rim, paper seams;
  - neck ribbon band, two ribbon loops, knot and tails;
  - soft procedural contact shadow, warm key/fill/rim lighting and matte/soft-satin material response.
- Added dedicated desktop/mobile perspective camera/framing, 1.35 desktop/1.1 mobile pixel-ratio caps, idle-only initialization, pause offscreen/background rendering, reduced-motion static render, context-loss SVG fallback and disposal on pagehide.
- Added `bouquet/assets/vendor/three.php`, a fixed-path same-origin compression/ETag endpoint for the existing Three.js source. Gzip response measured ~130,112 bytes vs 658,900 identity bytes; browser transparently decodes the module. No source package or vendor version was replaced.
- Added targeted `.gitignore` exceptions for the existing `three.module.js`, required `three.core.js`, MIT license and compression endpoint; other vendor directories remain ignored. This fixes the pre-existing risk that a fresh Git checkout lacked the local 3D source.
- Generated desktop/mobile WebP posters from the rendered WebGL canvas itself (about 19 KB / 10 KB). They are visible while the renderer is loading or unavailable and crossfade away after WebGL is ready; they are not catalog/product photos.
- Reworded storefront catalog labels from “momen” to “kategori produk” because the active schema contains a single product-category relation, not a separate occasion taxonomy.
- Corrected homepage category copy: it is product collections/categories, not an occasion taxonomy. Homepage shows four real database categories with the highest current product counts; full catalog/filter remains available.
- Corrected catalog search/filter language from “momen” to “kategori produk” because schema currently stores a single product category rather than a separate many-to-many occasion relation.
- Updated README's description of the active hero. Legacy six-scene story and business bouquet-builder routes/files remain untouched and are not loaded/promoted by this page.

## Preserved

- PHP routes, CTA destinations, actual database products/photos, search/filter/query/pagination, product details, cart, manual payment state, catalog admin and inventory code.
- The old `florist-world.js` story and `bouquet-builder.js` are not deleted or invoked by this new presentation-only scene.
- No schema/database writes, migrations, deployment, package installs, provider setup or external 3D asset downloads.

## Files changed by this visual pass

- `bouquet/index.php` — hero focal stage; truthful collection copy; WA order-intent message; four top data-backed categories.
- `bouquet/assets/home-bouquet.js` — custom 3D scene/model/material/lifecycle.
- `bouquet/assets/vendor/three.php` — same-origin gzip/ETag serving for bundled Three.js.
- `bouquet/assets/images/home-bouquet-poster-{desktop,mobile}.webp` — rendered-scene loading/failure posters.
- `bouquet/assets/styles.css` — editorial desktop/mobile hero composition and scene sizing.
- `bouquet/includes/header.php`, `bouquet/includes/footer.php` — cache version and page-local module loading/font display.
- `bouquet/katalog.php` — category taxonomy wording, no new data behavior.
- `README.md` and `docs/*` — audit/spec/changelog/QA evidence.

## Known limits

- This is stylized procedural 3D, not photogrammetry, a scan of an actual catalog bouquet, or a supplied licensed `.glb`. The project had no such model asset. Real products in catalog remain real photos.
- WebGL work is intentionally decorative and cannot affect product price/order state. Manual order, stock, checkout and payment processes are unchanged.
- A simulated 4G + 4× CPU profile delays Three initialization; the same-scene WebP poster and HTML CTAs remain available while loading. See `3D_REDESIGN_QA.md`.
- A standalone, clearly labeled static demo is published at <https://beneranjualan-premium-3d-preview.vercel.app/> so the owner can show the visual. It is not the PHP/MySQL storefront; see `docs/VERCEL_PREVIEW.md`.
- The standalone Vercel demo includes client-side filtering and static product-detail navigation from an existing catalog snapshot; cart/order/payment writes remain disabled.
