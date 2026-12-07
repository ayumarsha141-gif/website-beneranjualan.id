# Changelog V2

## 16 Nov 2026 — requirements, traceability, QA planning

- Added requirements inventory with honest implementation/test status, traceability matrix, operational decision register, implementation sequence, database change plan, QA plan, and session QA results.
- Re-audited product/order/delivery/payment/admin source and historic evidence. Correctly distinguished payment-gateway database groundwork from an active gateway.
- Menonaktifkan COD untuk pesanan baru pada `checkout.php` (tidak ditampilkan), `proses_checkout.php` (allowlist transfer-only), dan `admin/pengaturan.php` (toggle removed). Nilai setting lama dan catatan pesanan historis tidak dihapus. Lint pass; POST runtime test menunggu database.
- No database changes, migrations, provider credentials, real transactions, branch switch, deployment or user testing performed.
- Existing session changes included before this request: static homepage hero; hidden promoted builder/recommendation/subscription navigation; footer location/email and official WhatsApp fallback; product payment note sourced from store setting. See `REVISION_CHANGELOG.md` for file-level history.
- New COD orders are rejected; historical COD records remain. Order list/detail retain display support for legacy COD records.

## Required next work

1. Owner confirms operational answers in `OPEN_DECISIONS.md`, particularly WA-first order creation, WITA, unpaid reservation/cancel and slot rules.
2. Implement and test no-COD server enforcement and clear payment-before/after-WhatsApp wording.
3. Model occasion/type taxonomy only after data owner mapping; additive migration plan and backup approval required.
4. Test on reachable staging DB/browser; then conduct unmoderated user study.
5. QRIS remains sandbox-only after merchant/provider readiness and explicit authorization.

## 16 Nov 2026 — storefront refinement follow-up

- Added one small, low-power, lazy-loaded Three.js bouquet accent to the static homepage hero (`assets/home-bouquet.js`); no scroll-story or interaction-blocking intro is loaded.
- Added static SVG fallback and reduced-motion, tab-visibility, and offscreen pause handling. Real product photography/CTA remain visible and authoritative.
- Replaced broken `?` step markers with existing accessible SVG sprite icons.
