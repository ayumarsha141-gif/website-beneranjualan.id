# Changelog

## 2026-11-10 — V3 requirements audit and operational foundation

- Audited existing routes/schema/admin and preserved the existing local changes; created a pre-migration MySQL dump under ignored `backups/phase0/`.
- Added additive migration `003_operations_and_personalization.sql`: delivery slots/closures, recipient and greeting-card snapshots, saved addresses, payment transaction/webhook event storage, material inventory ledgers, and the requested Pernikahan category. Existing products, users and order history were retained.
- Added migration `004_catalog_query_indexes.sql` for catalog status/category/price and recent-product filtering as the real catalog grows.
- Added migration `005_customization_options.sql`, admin-configured wrapping/ribbon options, color preview, and server-derived per-order fees with order/receipt/admin snapshots. No colors or prices are seeded.
- Added migrations `006_bouquet_builder.sql`, `007_recommendation_traits.sql`, and `008_subscription_system.sql` for real component inventory/presets/quote snapshots, curated recommendation tags, recurring plans/cycles and idempotency.
- Added `009_builder_quote_to_order.sql` and admin-set quote finalization; customer acceptance creates one pending-payment order with component snapshot, and cancellation restores the linked component/product stock.
- Added separate procedural Three.js bouquet builder and admin-compatible configuration/quote routes. Custom configurations are saved and sent to WhatsApp; no fixed-price cart integration is claimed.
- Added a camera-free manual recommendation page using actual category, budget and admin-curated traits. No AI model or camera access is represented as active.
- Added admin subscription plans, authenticated customer lifecycle controls and a CLI cycle scheduler. Generated orders remain pending manual payment; no autodebit.
- Preserved desktop home composition and captured before/after mobile evidence. Refined 3D mobile crop/headline/story length, plus short-height scene 2 and safe-area positioning.
- Added configurable weekly delivery slots, per-date availability API, store timezone/minimum lead-time settings, holiday management, capacity recheck under a serialized database row lock, and checkout recipient/date/slot selection.
- Added greeting card limit/counter/text preview, separate server-side 200-character validation, receipt/admin display, and authenticated customers' saved recipient addresses.
- Added profile-prefilled checkout, own-address selection/save, and stock-aware per-item `Pesan lagi` from authenticated order detail.
- Added bouquet assembly status transitions and admin order notification polling with visible toast, count badge, and opt-in browser sound.
- Extended admin inventory for flower/wrapping/ribbon material balances, row-locked nonnegative adjustments, movement history and low-stock dashboard counts; no BOM/automatic raw-material deduction is enabled.
- Corrected mobile catalog minimum widths/pagination, collapsed filters on narrow screens, and adjusted the mobile pinned-story viewport/navigation to avoid action overlap.
- Added homepage price-range links derived from active non-demo product prices; no fixed prices or artificial bands are presented. Measured local Chromium catalog performance under mobile/desktop throttling and documented exact limitations; reduced scene minimum height on short viewports.
- Added `REQUIREMENTS.md` and expanded regression checks. Payment gateway credentials/merchant account are absent; no QR is generated and automated payments remain explicitly disabled/incomplete.

## 2026-11-06 — Storefront and integration continuation

- Added an honest store policy/terms information route and wired it into existing navigation.
- Replaced legacy cart aliases that performed GET mutations with POST/CSRF-compatible endpoints.
- Replaced outdated storefront JS with progressive enhancement for the current POST forms, gallery, navigation drawer, quantity controls, reveal motion, toast feedback and reduced-motion behavior.
- Rebuilt storefront CSS to match the botanical editorial design across mobile, tablet and desktop; added admin CSS/JS for operational pages and responsive navigation.
- Added canonical/Open Graph metadata, a sitemap of active non-demo catalog pages, and `robots.php` with Apache rewrite instructions.
- Connected admin-managed terms/privacy text to the public policy page and added keyboard focus trapping to the mobile navigation drawer.
- Fixed public image resolution for admin-uploaded files and made image replacement/deletion safer around DB commits; added 30 read-only PHP regression checks.
- Generated responsive WebP variants for the bundled bouquet photos and added fallback-aware `srcset` support plus a reproducible Pillow-based asset script.
- Reworked the full admin visual system to a cream/dusty-rose palette, restored the desktop sidebar, fixed settings checkbox/status-list layout, and added restrained flower/petal motion with reduced-motion support.
- Hid the SVG symbol sprite from normal page flow to eliminate the large blank space above storefront/admin headers; bumped asset versions to bypass stale browser cache.
- Updated the entire customer storefront to the requested soft blush/cream palette too, including CTA, forms, catalog, account pages, WhatsApp action treatment and footer; kept success/error cues readable and motion restrained.
- Expanded HTTP verification to customer auth/logout, uploaded product images, and admin payment/cancel/refund/stock-restoration flow.
- Verified guest receipt rendering by fetching the receipt URL after checkout; marked account, cart, checkout and tracking pages `noindex` by default.
- Added project and database setup documentation and audit/test/risk reports.
- Ran PHP syntax checks and local MySQL schema/seed verification; see `TEST_REPORT.md`.

## Earlier implementation

See Git changes for the ongoing PHP/MySQL rebuild: environment config, schema/migration, demo catalog, checkout, account/order routes and admin operations.
