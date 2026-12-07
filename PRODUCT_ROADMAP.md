# Product roadmap — Beneranjualan.id

## Historical requirements vs. newly authorized work

- **Academic V3 initial release:** WH-01 3D Bouquet Builder, WH-02 facial mood inference, and WH-03 subscription/autodebit were classified as `Won't Have (Now)`. That historical classification remains in requirements history.
- **V3.3 product authorization:** the owner now explicitly authorizes subsequent implementation of a bouquet builder, recommendation experience, and subscriptions. This is a roadmap expansion; it does not retroactively change the original V3 acceptance baseline.
- **Payment rule:** all phases continue to use manual WhatsApp payment confirmation. Do not enable QRIS/autodebit without a verified merchant/provider account, signatures, and explicit customer authorization.

## Sequence

### V3.3 — Mobile refinement and baseline QA

Preserve desktop storefront identity and connected 3D story. Refine phone typography/framing, safe-area handling, compact-height scenes, and journey length. Capture actual before/after screenshots. **Status:** desktop baseline preserved; phone title/scene/navigation refinements implemented; 320×568 short-scene overlap fixed and verified; responsive browser QA recorded under `visual-evidence/v3.3-mobile/`.

### V4 — Interactive 3D Bouquet Builder

Deliver a separate builder route; keep the homepage Three.js world unchanged. Use real admin-configured component options and stock only; no seed bouquet or invented prices. Build preview from procedural Three.js meshes/components, camera drag/zoom/presets/reset, server-side compatibility/stock validation, saved/reopenable configuration, admin pricing/preview, WhatsApp quote, customer acceptance, and idempotent pending-payment order conversion. **Status:** fixed-price and quote paths are implemented: stock-backed fixed configurations enter the standard cart; checkout recalculates DB prices, deducts product/material stock, and stores a configuration snapshot. Quote acceptance creates a regular pending-payment order, and cancellation restores linked product/material stock. Production DB has no configured builder presets/components, so storefront honestly shows the unconfigured state. No GLB assets or verified component data were supplied.

### V5 — Flower recommendation

First deliver a transparent, non-camera preference flow using real categories, price, stock, and owner-curated attributes. It must state that suggestions are based on customer-selected preferences, not inferred internal emotions. **Status:** manual occasion/budget/mood/tag filtering is implemented; color/style/mood/recipient filters depend on owner-curated product tags. Camera analysis remains disabled because there is no validated on-device model, consent/privacy review, accuracy test, or retention policy. This phase does not claim a deployed AI model.

### V6 — Bouquet subscriptions

Admin-configured fixed-stock plans, customer subscriptions, recurrence rules, upcoming cycle orders, pause/resume/cancel, idempotent manual scheduler, and per-cycle WhatsApp payment confirmation. **Status:** schema, admin/customer routes, and CLI scheduler are implemented; scheduler E2E proved one due order is created once and remains `Menunggu Pembayaran`. No real plans/products/slots are configured, so the live customer screen is empty until owner data exists. No card data or automatic charge. Autodebit remains a future integration gate requiring a provider that supports explicit recurring authorization.

## Release gates

- Every migration is additive, backed up, tested, and leaves existing order history intact.
- Any component/plan/catalog availability displayed to customers must come from owner-entered database rows.
- Quote-only configurations cannot silently enter fixed-price checkout.
- Each phase requires functional tests, mobile/desktop browser checks, and truthful documentation of external blockers.
