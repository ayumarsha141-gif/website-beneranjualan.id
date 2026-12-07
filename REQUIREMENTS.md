# Requirements — Beneranjualan.id V3

Status: working implementation, not production-ready. This is a traceable requirements record; `INCOMPLETE` means the acceptance criteria have not all been implemented and verified.

## System objective and actors

Provide a reliable florist storefront and PHP/MySQL operational system using the existing application. Customers browse and filter real catalog records, create/track orders, and reuse their own profile/address data. Authorized administrators manage catalog, delivery slots, order/payment status, inventory, and store settings. The application must not invent product data, payment success, delivery availability, testimonials, or courier locations.

## MoSCoW scope

| Priority | Requirements |
|---|---|
| MUST | US-01 database-backed event categories and combined catalog search/price filters; US-02 configured delivery dates/slots, holidays, lead time, capacity locking; US-03 greeting card up to 200 characters; US-04 real gateway/QRIS and verified idempotent webhooks; US-09 admin order notification and authorized status progression. |
| SHOULD | US-05 wrapping/ribbon choices; US-06 truthful customer order progress; US-10 flower/material inventory. |
| COULD | US-07 database-priced add-ons; US-08 account wishlist. |
| WON'T HAVE NOW | WH-01 customer-facing 3D bouquet editor; WH-02 face/mood inference; WH-03 recurring subscription/autodebit; plus native apps, loyalty, marketplace, AI chatbot, and unintegrated courier GPS. |

**Roadmap scope update:** the academic V3 baseline retains WH-01/02/03 as `Won't Have (Now)`. A later explicit V3.3 product authorization expands the roadmap and authorizes implementation in V4/V5/V6. The historical V3 scope is not rewritten. See `PRODUCT_ROADMAP.md` for release gates and separate payment/privacy constraints.

## User stories and acceptance criteria

### MUST

**US-01 — Event catalog.** As a customer, I can browse real products by occasion. Acceptance: categories are database-managed; homepage/catalog expose category navigation; selecting an occasion only returns that category; search and min/max price combine with category; admins assign categories; unavailable products cannot be added to cart; mobile controls remain usable. Existing database categories include Wisuda and Ulang Tahun; Pernikahan was added by migration. Product-to-category accuracy still depends on owner verification. Homepage price bands are computed from live non-demo product prices and link to database filters; no fixed or invented price thresholds are used.

**US-02 — Delivery schedule.** As a customer, I choose an available date and time slot. Acceptance: date and configured slots are shown at checkout; past/closed dates, lead-time violations, and full slots are rejected server-side; remaining capacity is displayed; order stores selected date/slot; admin configures weekly slots, capacities, holidays, timezone, and minimum lead; concurrent bookings serialize on the configured slot row and recheck capacity inside the order transaction. Store timezone defaults to Asia/Jakarta but must be confirmed by the owner. Schedule remains unavailable until real slots are configured.

**US-03 — Greeting card.** As a customer, I add a personal message. Acceptance: input and server enforce 200 characters; counter and text-only preview are shown; value stays in the multi-stage form; value is saved in order, customer receipt/tracking detail and admin detail; output is escaped. Existing free-text admin note remains separate.

**US-04 — Payment methods / QRIS.** As a customer, I pay using a method actually available to the merchant. Acceptance: QRIS/integrated methods only appear when an approved provider is configured; amount is server-derived; success requires verified provider callback/server check; pending, expired, and failed are not paid; callback is idempotent; admin/customer status is consistent. Current verified flow is manual transfer/COD (only if enabled); gateway credentials, merchant account, provider choice, and webhook endpoint registration are missing. Automated payment is INCOMPLETE and must not be represented as production-ready.

**US-09 — Admin order operations.** As an authorized admin, I receive new-order alerts and move orders through valid fulfillment states. Acceptance: new order appears in database/dashboard; admin UI polls for changes and shows a toast; optional sound is opt-in after a user gesture; admin-only endpoint; transition is server-validated and persisted with actor/time history; customers see the same persisted status. Implemented notification polling interval is 25 seconds (not push/SSE); sound depends on browser policy.

### SHOULD

**US-05 — Wrapping/ribbon.** Acceptance: only admin-configured choices are offered; 2D color swatch/preview; selected label and server-calculated price are saved to order/receipt/admin; no 3D editor. Admin options support optional color hex and additional charge, which is calculated per order. No choices are seeded; owner must add real variants before customers see selectors.

**US-06 — Order progress.** Acceptance: customer sees persisted milestone/time history; payment and fulfillment remain distinct; access requires account ownership or order token/contact verification; never show fabricated courier GPS. Existing token-protected order receipt/status history is present; explicit “Sedang Dirangkai” and “Buket Selesai” transitions are added. Dedicated milestone UX and full verification remain INCOMPLETE.

**US-10 — Materials inventory.** Acceptance: admin maintains flower/wrapping/ribbon materials and movements; low-stock alert; no negative stock/overselling; bill-of-material decrement only when configured. Product stock and its movement ledger exist. Admin material CRUD, row-locked adjustments, nonnegative validation, movement history and dashboard low-stock count are implemented. Product composition/BOM consumption is not configured, so availability of bouquet SKUs is not automatically derived from raw materials; PARTIAL.

### COULD

**US-07 — Extra gifts.** Acceptance: add-on catalog, database prices/stocks, backend total validation, and order snapshot. Existing products can be sold as products; dedicated add-on selection in bouquet checkout is not implemented.

**US-08 — Wishlist.** Acceptance: per-customer save/remove, private account access, and unavailable-product state. Not implemented.

### Initial V3 Won't Have (historical classification)

WH-01 3D bouquet editor, WH-02 facial mood detection, and WH-03 subscriptions/autodebit remain excluded from the original V3 release acceptance. The newly authorized roadmap continues these as V4 builder, V5 recommendation, and V6 subscription projects; see below. Do not infer facial mood, collect biometric data, or create recurring charges unless the separate privacy/authorization/payment gates pass.

### V3.3 → V6 advanced requirements

- **V4 Builder:** interactive Three.js component composition using only admin-configured real components, prices, compatibility and stock; server validation and saved quote configuration; quote/WhatsApp when custom pricing applies; no fabricated default stock. Existing home story remains separate. See `PRODUCT_ROADMAP.md`.
- **V5 Recommendations:** always-available manual preference/occasion/budget mode; explainable real-product results. Camera is optional/off, local-first, explicit-consent, and disabled until a validated model and privacy review exist. Never claim expression as certain mood.
- **V6 Subscription:** admin-managed frequency/plans, recurring schedule generation with idempotency and delivery-capacity checks, pause/resume/cancel, customer history, and a pending manual WhatsApp payment per cycle. No autodebit or stored card credentials in this phase.

## Order and security requirements

Order snapshots retain unique order number, creation time, buyer/contact, recipient/contact, delivery address/date/time/slot, item names/quantities/prices, subtotal/shipping/discount/total, payment method/status, fulfillment status/history, greeting card, and admin notes. Existing checkout derives totals from MySQL, uses CSRF, transaction/row locks, conditional stock decrement, and idempotency token. Existing session/auth/role/escaping controls remain required. Payment secrets belong in protected environment configuration, not source or settings tables. No historical order/customer rows may be dropped.

Returning customer support: authenticated profile fields prefill checkout; owner-only saved recipient addresses can be selected and optionally saved during a successful order; order detail provides a per-item reorder action only if the product is still active, non-demo, fixed-price and stocked. Saved-address ownership/reuse still needs a focused security E2E.

## Non-functional requirements

Mobile-first layouts at 320–430px, tablet 768px, laptop 1366px, desktop 1440px; no unintended horizontal scroll, overlaps, or inaccessible controls. NFR-01 target: catalog LCP under 2 seconds in an agreed mobile-network/cold-cache profile. A final Chromium headless simulation at 360px, 1.6 Mbps/150 ms and 4x CPU recorded cold/reload LCP 1.58/1.34s, CLS 0. This is not Lighthouse, a physical-device benchmark, or a production-host result; warm-cache hits are unverified. WebP/srcset, lazy loading, pagination, local assets, database indexes, and deferred JS are used. Production Lighthouse/physical-device tests remain required.

## Assumptions and constraints

- Existing PHP/PDO/MySQL system is retained; no replacement application/framework.
- Catalog, category assignment, operating timezone, slots/capacities, holidays, wrapping choices, materials, prices, shipping and business policies must be owner-verified.
- No payment provider credentials or merchant account were supplied. Payment gateway remains disabled; no fake QR is generated.
- Current local database has 72 active non-demo products but no fixed-price/in-stock checkout-eligible product; their commerce flow is inquiry/WhatsApp until the owner verifies a fixed offer and stock.
- Existing demo products stay archived; transactions/data are preserved.
- Hosted deployment, HTTPS, backups, mail delivery, and live provider webhook configuration are external launch dependencies.

## Requirements traceability matrix

| ID | Existing / changed implementation | Evidence | State |
|---|---|---|---|
| US-01 | `bouquet/katalog.php`, category admin, `index.php`; migrations 003/004 add Pernikahan and catalog indexes | Existing category DB, combined filters, database-derived homepage price bands; HTTP category+price filter smoke | PARTIAL — category assignment correctness is owner data |
| US-02 | Migration 003; `includes/delivery.php`, `api/delivery-slots.php`, `admin/pengiriman.php`, checkout/process | API and transactional checks; no production slots configured | PARTIAL |
| US-03 | Checkout/process, order/receipt/admin views; `pesanan.greeting_card` | Character-boundary, XSS-output and order-flow tests pending | PARTIAL |
| US-04 | Existing manual verification; payment tables in migration 003 | No merchant/provider credentials; no gateway/webhook integration | INCOMPLETE |
| US-05 | Migration 005; `admin/kustomisasi.php`; checkout/process/order views | Admin option CRUD, color preview and temporary HTTP checkout test with tampered type rejected and fee recomputed | IMPLEMENTED — owner must configure actual options/prices |
| US-06 | Existing order token/history pages; new fulfillment states | Order status/history tests | PARTIAL |
| US-07 | Existing catalog items and server pricing | No add-on picker on bouquet checkout | INCOMPLETE |
| US-08 | None | None | NOT STARTED |
| US-09 | `admin/api/order-notifications.php`, admin JS/topbar, existing order detail workflow | Browser/admin endpoint tests | PARTIAL |
| US-10 | Existing product stock; migration 003 material ledgers; admin inventory/dashboard | Material creation/adjustment and negative-stock rejection HTTP test; BOM/availability coupling absent | PARTIAL |
| Returning customer | `checkout.php`, `customer_addresses`, `pesanan-detail.php` | Own-address selection/save code; quick reorder HTTP test verifies order ownership route and current stock clamp; saved-address privacy E2E pending | PARTIAL |
| NFR-01 | responsive CSS, WebP/srcset, JS refinements | Browser viewport audit and throttled Chromium LCP sample; Lighthouse/warm-cache/physical-device profiles pending | PARTIAL |
| WH-01 / V4 builder | `builder.php`, `bouquet-builder.js`, component/preset/compatibility/configuration tables, admin pricing/preview, fixed-price cart/checkout and quote acceptance/order conversion | Three.js browser test, save/reopen, fixed-price cart checkout, quote-to-order E2E, stock deduction and quote cancellation restore passed with temporary fixtures. No real component catalog is configured | PARTIAL / ACTIVE ROADMAP |
| WH-02 / V5 recommendation | `rekomendasi.php`, owner-curated product traits in admin product editor | Manual category/budget/tag recommendations tested; camera stays disabled, no validated AI model or facial inference | MANUAL MODE IMPLEMENTED / CAMERA BLOCKED |
| WH-03 / V6 subscription | Admin/customer plan flows, subscription tables, `scripts/generate_subscription_cycles.php` | Temporary active fixed-stock plan generated one pending-payment order; second run created no duplicate. No live plans/products/slots configured; no autodebit | CORE WORKFLOW IMPLEMENTED / OWNER DATA GATE |
