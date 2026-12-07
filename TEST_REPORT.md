# Test report

## V3.3 → V6 implementation checks — 2026-11-10

### Database protection and migration

- Created valid ignored SQL dump `backups/phase0/beneranjualan-before-v3-20261110-095855.sql` before DDL. Dump uses `--no-tablespaces` because application DB user lacks PROCESS privilege. Dump contains schema/data inserts and migration ledger. The first attempt that produced a PROCESS warning was discarded.
- Applied `003_operations_and_personalization.sql` with `php scripts/setup_db.php`; 1 additive migration applied. Re-run reported all 3 migrations already applied and no changes.
- Took a second current-schema dump before index DDL, then applied `004_catalog_query_indexes.sql`; it adds three catalog query indexes only. Migrations now report all 4 files applied.
- Took a third dump before `005_customization_options.sql`; migrations 001–005 then reran safely.
- Added V4/V5/V6 migrations `006_bouquet_builder.sql`, `007_recommendation_traits.sql`, `008_subscription_system.sql`, and `009_builder_quote_to_order.sql`, each after a fresh SQL backup. They are additive; no product/user/order rows were removed or overwritten. Final setup verified all nine migrations are applied.
- Before migration 009, created ignored SQL snapshot `backups/phase0/beneranjualan-before-v4-quote-to-order-20261110-142114.sql`.
- Post-change database rows: users 2, categories 20, products 90, orders/order lines/status history/stock movements 0. Product category/count data retained; no real transactions existed or were altered.
- Catalog availability audit: 72 active non-demo products; 0 currently eligible for fixed-price cart checkout. Existing active offers remain inquiry/WhatsApp until owner verifies direct-sale price and stock.
- `php tests/run.php`: **60 read-only assertions passed**, including delivery, payment groundwork, builder, recommendation and subscription schema tables, order columns, greeting-card boundaries, and fulfillment transitions.

### Functional checks

- Temporary local QA slot/date tested through the real availability HTTP endpoint: available slot returned with remaining capacity; after a temporary order consumed capacity, slot was omitted; adding a temporary closure made the date unavailable. QA order/slot/closure rows were removed.
- Concurrent capacity test used two independent PHP/MySQL transactions against one date/slot with capacity 1: exactly one transaction created a temporary order and the other was rejected as full. Temporary order and slot were removed.
- Temporary fixed-price QA product + configured slot passed actual HTTP flow: CSRF cart add, checkout delivery slot lookup, greeting text, recipient fields, checkout POST, receipt redirect, and database snapshot verification. Receipt showed the initial fulfillment status `baru` and payment status `menunggu_pembayaran`; no payment was marked paid. The greeting payload containing `<script>` was HTML-escaped in the receipt response. QA order, linked movements/details/history, product and slot were cleaned.
- Wrapping/ribbon checkout E2E passed with temporary admin-configured options: cross-type tampering (ribbon ID posted as wrapping) was rejected; valid wrapping+ribbon selection stored snapshots, added server-derived Rp3.000 to the total (QA product Rp12.345 → order Rp15.345), and remained `menunggu_pembayaran`. All temporary options/order/product/slot/movements/history were removed.
- Checkout preview test at 390px confirmed the swatches, labels, personalization fee and desktop/mobile totals update to Rp3.000 / Rp15.345 after selecting both options; no horizontal overflow. All fixtures were removed.
- Browser/CDP responsive audit at 320×568, 320×720, 360, 375, 390, 430, 768, 1024, 1366 and 1440 px covered homepage/catalog/recommendation/builder; follow-up audits covered product, checkout, cart, login, register, policy and tracking. No unintended document-width overflow. Catalog at phone widths uses two columns and a collapsed filter; desktop filter remains open.
- Authenticated checkout with a temporary product/slot was also rendered at 320, 360, 390 and 768 px: no document-width overflow; greeting and slot controls were present. Temporary catalog/slot fixtures were removed.
- Home page now renders three database-derived price bands from active non-demo prices; HTTP homepage and combined `kategori=wisuda&min=1` catalog route returned 200. Admin delivery/settings/dashboard pages returned 200 using an authorized local QA session.
- V3.3 visual evidence saved in `visual-evidence/v3.3-mobile/`: desktop before/after at 1440×900, mobile before/after at 390×844, and 320×568 scene-two before/after. Desktop story composition/camera navigation remained; mobile title/skip control no longer clips, scene is reframed and scroll track shortened. Short-height scene 2 no longer overlaps sticky header or WhatsApp action.
- V4 builder E2E: temporary admin-configured preset/components rendered an actual Three.js WebGL canvas in headless Edge; mobile builder had no horizontal overflow. One procedural preview sample reported 11 draw calls/7,176 triangles (SwiftShader only, not a physical-device FPS result). Customer selection was validated against preset compatibility and current inventory, stored as a quote snapshot, and linked to WhatsApp; stocks were not reserved or decremented until acceptance. Temporary product/components/inventory/preset/config/audit rows were removed.
- V4 empty-state root cause fixed: storefront queried only active presets whose active compatible components joined to active inventory rows with quantity >0, then rendered the editor only when the filtered result was non-empty. Production had no builder presets/components, so no editor was rendered. Added a separate, explicit Preview Only mode with no product, price, stock, or order IDs; the commercial query and its eligibility checks remain unchanged.
- V4 preview browser E2E in headless Edge/SwiftShader: WebGL2 canvas initialized at 1366×900, 360×800, 390×844, 430×932, and 1440×900; 23 draw calls/32,524 triangles at initial composition. Initial rose/tulip/daisy geometry and 3 arrangements tested; rose add/remove changed triangle count (32,524→39,620→11,236); color change produced a screenshot pixel diff; wrapping/ribbon colors and selection, preset change, drag rotation, Ctrl+wheel zoom, ordinary wheel page scrolling, save/reopen, undo/redo, and reset passed. No console warnings/errors or JS exceptions. Commercial fixture route rendered with `data-preview-only=0`; `?mode=preview` stayed isolated with `data-preview-only=1`. Captures are under `visual-evidence/v4-builder-preview/`. SwiftShader metrics are not physical-device FPS/memory benchmarks.
- Current after-instancing capture is `visual-evidence/v4-builder/builder-mobile-390x844-qa-fixture.png`; it is explicitly a temporary QA fixture, not a shop offer. Flower petals/stems now use instanced meshes; physical-device render time remains unmeasured.
- V4 interaction/reopen E2E: flower quantity changed the saved configuration, camera drag changed azimuth, side-view/zoom/reset controls updated camera state, and wheel zoom did not scroll the page. A saved quote reopened with its preset/components and an edit updated the same configuration rather than creating a duplicate. All fixtures cleaned.
- V4 quote acceptance/cancellation E2E: admin entered final price, customer accepted once, duplicate acceptance returned the same receipt, and order detail stored the component snapshot. Product/material stock decremented on conversion and restored once on cancellation; payment stayed manual/pending until cancellation. All QA order/component/inventory rows were cleaned.
- V4 fixed-price cart E2E: a QA-only preset with fixed DB prices was added to cart; checkout recomputed Rp14,845 from current base/component prices, created one order on repeated submit, stored the configuration snapshot and deducted base-product/flower/wrapping stock (1/2/1). Order remained `menunggu_pembayaran`; all QA fixtures/orders were removed afterward.
- V4 bouquet wrap visual fix: reversed the prior pot-like taper using four overlapping custom `BufferGeometry` paper panels (upper opening radius 0.88, neck 0.235), scalloped upper edges, layered offsets, and crease/rim folds. Flower stems now angle from a clustered binding point to each head; ribbon band follows the narrow wrap neck, with a visible front knot, two loops, and hanging tails. Real WebGL2/Edge stage captures verified front, side, back, top, desktop 1440px, and mobile 390px for Garden Round (3 roses, 2 daisies, Natural, Berry). Preview geometry ratio 3.74:1; 45,540 triangles. Commercial fixture rendered at 390px with 33 draw calls/19,160 triangles, quote submission passed, and QA rows were cleaned. No JS exceptions; physical-device FPS/memory is not measured.
- V4 mobile UX: scoped mobile layout for <768px and short-landscape windows with compact builder header/intro, 300–380px viewport (250px on 320×568/short landscape), dedicated toolbar below canvas, accessible Bunga/Wrapping/Pita/Susunan tabs, one-row controls at 320px, quick “Lihat buket” action, and hidden floating WhatsApp shortcut while dedicated builder contact/quote CTAs remain. Desktop split layout and original icon/rotate controls are retained. Edge emulation passed 320×568, 360×800, 375×667, 390×844, 430×932, 768×900, 1024×900, and 1440×900 with no horizontal overflow and 0 CLS on phone viewports. 390×844→844×390 resize updated WebGL canvas from 356×352 to 810×238. One-finger drag, two-finger pinch zoom, page scrolling outside the canvas, tab/quantity changes, undo/redo, and local save/reopen passed; browser console and JS exception lists were empty. Evidence in `visual-evidence/v4-builder-mobile/`; actual devices were unavailable.
- V4 quote conversion E2E passed: admin set final quote, customer explicitly accepted, server created one standard order with `Menunggu Pembayaran`, duplicate acceptance reused the same order, and admin cancellation restored the linked product/material stock exactly once. All builder quote/order/component/inventory QA data was cleaned.
- V5 manual recommendations: temporary owner-curated tags were filtered with real category, budget, mood, color, style, and recipient inputs; an untagged mood produced an explicit note and did not pretend to use a model. Camera access was not requested. Temporary product/tags removed.
- V6 subscription E2E: authenticated plan enrollment stored one capacity reservation; scheduler generated one order with payment pending; a second scheduler run generated no duplicate. Stock was decremented once. All temporary subscription, cycle, order/history/movement, product and slot rows were cleaned.
- V6 `--dry-run` against an empty plan table completed without writes.
- Homepage hash target `#cara-pesan` remained aligned 100px below the sticky header at 390px. Mobile pinned world fit below the header; story CTA did not intersect fixed WhatsApp CTA in measured top/scroll/scene states.
- PHP lint passed for changed PHP and new endpoint/admin pages; `node --check` passed `main.js` and `admin.js`; `git diff --check` passed (only expected Windows LF/CRLF notices).

### Not measured / incomplete

- Admin notification E2E passed in headless Edge: authenticated dashboard bootstrap, temporary order event, visible toast with order number, badge increment, and default sound-off state. Endpoint unauthorized request returned 403. Temporary order removed. Actual audio playback remains untested; sound requires opt-in/browser permission policy.
- Material inventory HTTP E2E passed: add actual QA material with opening balance, reject an adjustment that would make it negative, accept valid decimal adjustment, verify movement records and resulting balance. QA material, movements and audit log were removed.
- Quick reorder HTTP E2E passed from an authenticated order-detail route: temporary historical quantity 3 was clamped to current stock 1, item was added to cart, and temporary customer-linked order/product/slot were removed.
- No payment provider/merchant sandbox credentials were supplied; QRIS/webhook behavior is not implemented or claimed as tested. Each subscription cycle remains manual WhatsApp/transfer verification; no autodebit.
- No real delivery schedule, builder components/presets, recommendation traits, or subscription plans are configured in the owner database. Those customer pages correctly avoid sample offers; relevant E2E used temporary QA fixtures only. Slot capacity mutex was tested with two concurrent DB transactions, but a simultaneous full HTTP checkout race remains untested.
- No test of saved-address ownership/save/reuse yet; no persistent test customer was created.
- Builder's quote path works, but customized fixed-price add-to-cart/checkout conversion is not implemented. BOM/material-to-product coupling, add-on picker, wishlist, saved-address ownership/privacy E2E, and complete accessibility review remain pending.
- Lighthouse is not installed (`npx --no-install lighthouse --version` confirmed no local package); no package was downloaded. A manual Chromium/Edge CDP sample was run instead (not equivalent to Lighthouse):
  - Final mobile catalog, 360px, 1.6 Mbps download, 150 ms RTT, 4x CPU, new browser profile: cold/reload LCP 1,604/1,340 ms; FCP 1,332/1,100 ms; CLS 0; transfer 447,434/445,392 bytes (~437 KiB); cold page load 3.42 s.
  - Final desktop catalog, 1440px, 10 Mbps/40 ms, CPU unthrottled, cold profile: LCP 352 ms, FCP 296 ms, CLS 0.0007, transfer 532,752 bytes (~520 KiB), load event 739 ms.
  - Largest reported mobile resources were product WebP variants around 50–61 KB and the storefront stylesheet around 62 KB. Same-session reload was faster, but transfer sizes did not establish a cache hit; warm-cache performance is NOT claimed. TBT was not measured in the final run.
- Physical devices, deployed hosting, and Lighthouse/Core Web Vitals remain unverified; the lab numbers above do not guarantee real-world performance.
- Production HTTPS, live gateway webhooks, physical mobile devices, hosting deployment, and production backup-restore drill remain outstanding.

Date: 2026-11-06

## Executed

- `php -l` passed for all 65 PHP files in the project.
- `git diff --check` passed (Git displayed only expected LF/CRLF working-copy notices).
- `php scripts/setup_db.php --seed-demo` connected to the configured local MySQL database; migration `001_initial.sql` was already applied and the demo seed completed.
- Database verification reported 6 products, 4 categories, and 0 users, orders, order lines, stock movements, or order status history rows.
- PHP CLI has PDO MySQL, mbstring, and fileinfo extensions available.
- `node --check` passed for storefront and admin JavaScript.
- `php tests/run.php` passed all 31 read-only regression checks.
- Local PHP server smoke test: `/`, `/katalog.php`, `/produk.php?id=1`, `/cart.php`, `/kebijakan.php`, `/login.php`, `/register.php`, `/lupa-password.php`, and `/lacak-pesanan.php` returned HTTP 200; empty-cart `/checkout.php`, unauthenticated `/pesanan-saya.php`, and `/admin/dashboard.php` correctly redirected (HTTP 302).
- Storefront/admin CSS and JS plus placeholder and demo image assets returned HTTP 200. `/pesanan-saya.php` correctly redirected for an unauthenticated visitor.
- Guest checkout E2E created one test order with a deliberately tampered posted `total=1`; its saved order total was read back from MySQL and matched the server-calculated product total. Resubmitting the same checkout token redirected to the same order rather than creating another. The temporary test order, movements/history and stock decrement were cleaned up; database returned to 6 demo products and zero orders.
- A separate guest checkout fetched the protected-by-token receipt and confirmed it rendered the order reference; the temporary order and stock change were cleaned up.
- Customer registration → login → authenticated profile → POST logout passed; the temporary customer and test login-attempt records were removed.
- Temporary admin authentication passed, and dashboard, orders, products, product form, categories, inventory, customers, reports and settings pages each returned HTTP 200. The temporary admin account was removed; no customer accounts or test orders remain.
- Admin multipart product creation with a valid image passed; the product's public detail used `/assets/uploads/...` and the uploaded asset returned HTTP 200. The test product, upload, movement logs and temporary admin were removed afterward.
- Admin order lifecycle passed via HTTP: payment verification, cancellation, one-time stock restore, and payment refund status. Temporary order/admin data and test auth logs were removed.
- CSRF/legacy-cart checks passed: AJAX cart mutation without CSRF returned HTTP 419, and GET to the legacy add route redirected without changing the empty cart.
- Concurrent MySQL row-lock/conditional-decrement test used two independent PHP processes against one unit of temporary stock; exactly one transaction succeeded, one was rejected, remaining stock was zero, and the temporary product was removed. This validates the database primitive used by checkout, but is not a simultaneous full HTTP checkout test.
- Sitemap and robots PHP endpoints, product canonical/Open Graph metadata and demo `noindex` were smoke-checked successfully. Apache `.htaccess` rewrite behavior was not exercised by PHP's built-in server.
- Responsive WebP derivative generation completed for six bundled raster photos: 12 variants (480px/960px), about 1.05 MB total versus 4.83 MB of source photos; PHP uses WebP when present and retains original fallbacks.
- Post-optimization HTTP smoke test confirmed both WebP sizes and source JPEG return HTTP 200, storefront emits `<picture>` WebP sources with original-image fallback, and account pages emit `noindex`.
- Local backup/restore drill passed: dumped the configured DB and restored it into a newly created isolated scratch database; table counts matched (4 categories, 6 products, 0 users/orders), then the scratch database was dropped.

## Not executed / not claimed

- Browser-based visual/responsive accessibility audit and simultaneous full HTTP checkout test against final stock.
- Complete login/register/CSRF/role-guard attack test suite, image upload validation exercise, automated broken-link crawl, or visual/accessibility audit.
- Scheduled/offsite backup operations, HTTPS/deployed-host verification, Lighthouse/Core Web Vitals, or production security review.

No temporary test admin/customer or order remains, and no real business order/payment was generated. Six demo products remain in the local database.

## Follow-up verification — 2026-11-07

- MySQL was available. `php scripts/setup_db.php` connected, verified expected tables, and safely skipped `001_initial.sql` because its migration ledger entry already existed (0 new migrations).
- Regression suite rerun: **31 checks passed**.
- Archived the six explicitly marked demo products with `is_active=0`; no products were deleted. Verified 0 active demo products, 0 active real products, 0 orders, and 0 temporary QA products after cleanup.
- Full guest HTTP checkout smoke test with a temporary non-demo product passed: CSRF-protected add-to-cart, checkout receipt, server-derived total (`Rp 12.345`), one-unit stock decrement, pending-payment state, retry idempotency (one order), and rejection of archived demo product. All temporary order/product/stock rows were removed afterward.
- Local browser smoke: homepage and catalog returned HTTP 200; archived demo product detail returned 404. Homepage was reviewed at desktop/mobile widths and catalog empty state reviewed at desktop/mobile widths. This does not replace a complete accessibility or production-host audit.
- The three-chapter scroll story was rendered with original photos from Petite/Clawsha, Signature/Nasha, and Grand/Suflosha. Responsive 480/960 WebP derivatives, sticky image scene and drawn botanical path on desktop, and non-sticky chapter/photo sequence on mobile were visually checked in full-page screenshots. Customer navigation uses a floating pill, and the story now precedes the collection in the homepage sequence.
- PHP lint (47 files), JS syntax checks, and `git diff --check` passed.
- Cleanup verification: legacy static routes now return 404; `/`, `/index.php`, and `/katalog.php` still return 200. `php tests/run.php` remains at 31 passing checks. Unique source photos, backups, and database fragments were preserved.

## Design V2 visual verification — 2026-11-08

- A three-scene florist prototype was rendered in the existing PHP homepage, then expanded to six connected scenes A–F. Three.js 0.187.0 is self-hosted in `bouquet/assets/vendor/`; the renderer is orthographic and the blush tube route is Three.js world geometry.
- Playwright/Edge/WebGL/SwiftShader scrolled the pinned homepage at 0%, 20%, 40%, 60%, 80%, and 100% on 1440×900 and 390×844. All six states reached different camera X/Z values; no browser page errors occurred. 768×1024 was also tested at 0/50/100 with no horizontal overflow. See `VISUAL_ACCEPTANCE.md` and `visual-evidence/v2-six-scenes/`.
- Updated desktop renderer samples at the checkpoints: 306/69,224; 468/106,880; 419/96,758; 243/53,180; 157/34,566; 140/34,706 draw calls/triangles. These are SwiftShader stats, not FPS or device performance measurements.
- Reduced-motion and WebGL-disabled mobile tests showed the six-step static fallback, owner-photo content, and working catalogue link. Canvas is not a commerce prerequisite.
- No SQL writes, transaction fixtures, or user records were changed during the V2 3D implementation. Current active real-product count and orders remain zero; all six seeded demo products remain archived.
- No benchmark was run on a physical GPU/device. Scene modeling is procedural primitive geometry; bespoke polished GLB assets could improve art fidelity.
- Admin alignment: a temporary QA admin rendered the real PHP dashboard at 1440px and 390px. Forest/ivory palette applied, mobile menu visible, no horizontal overflow, no page errors; QA user and login rows were deleted after capture.
