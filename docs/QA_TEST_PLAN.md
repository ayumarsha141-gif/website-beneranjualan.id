# QA and unmoderated user-test plan V2

## Execution rules

- Use a local/staging database with synthetic, clearly labeled fixtures; never create fake sales/testimonials in public database.
- No production database writes, payment transactions, or live delivery claims.
- Record environment, commit/hash, PHP/MySQL/browser versions, fixture IDs, actual result, screenshots/logs and cleanup proof.
- Current status: plan only. Database connection is unavailable and no browser/user study ran in this session.

## Functional/security matrix

| ID | Scenario | Pass condition |
|---|---|---|
| QA-CAT-01 | Product query, category + min/max range + stock + pagination | SQL result exactly satisfies all filters; bounds come from active non-demo dataset; empty state and reset correct. |
| QA-CAT-02 | Occasion filter | Owner-mapped occasion displays only linked products; product may map to multiple occasions; no taxonomy fallback based on text guessing. |
| QA-PROD-01 | Product card/detail | DB photo/name/price/description/category/occasion/availability match; inactive/demo direct URLs cannot be purchased; missing details are not fabricated. |
| QA-ADMIN-01 | Customer/admin authorization | Customer/anonymous cannot mutate; admin CSRF missing/invalid fails; valid admin create/edit/archive/restore works. |
| QA-UPLOAD-01 | Image upload | Accept permitted JPEG/PNG/WebP under configured size; reject MIME spoof, oversized, corrupt, executable; path cannot escape uploads; replacement failure preserves old file. |
| QA-STOCK-01 | Inquiry WhatsApp | Clicking/launching inquiry creates no order, stock movement or payment state change. |
| QA-STOCK-02 | Cart checkout/cancel | Server prices authoritative; lock prevents oversell; payment pending; stock movement recorded; cancellation restores exactly once; negative impossible. |
| QA-STOCK-03 | Unpaid expiration | Only after approved TTL; race with payment/admin cancel is idempotent; expired reservation releases slot + stock exactly once and audit records it. (Currently not implemented.) |
| QA-DEL-01 | Date/slot | Past, closure, wrong weekday, insufficient lead, full capacity rejected server-side; client sees clear message. |
| QA-DEL-02 | Concurrency | Two full HTTP submissions racing for capacity=1 result in exactly one accepted order; same for last stock. Do not rely only on DB primitive test. |
| QA-TZ-01 | Mataram WITA | Admin slot dates, calendar minimum, API and persisted order render consistently in `Asia/Makassar`. |
| QA-CARD-01 | Greeting card | Test 0/1/200/201 Unicode chars, frontend count, backend rejects >200, survives validation/back navigation, receipt escaped and persisted. |
| QA-PAY-01 | Manual payment | Customer cannot mark paid; new order pending; authorized admin verifies valid transition; payment and fulfillment histories separate; audit actor/time. |
| QA-PAY-02 | COD | When removed, UI offers no COD and server rejects posted COD even if legacy setting enabled; historical COD order remains readable/reportable. |
| QA-PAY-03 | QRIS sandbox | Not run until provider. Test success, pending, failure, expiry, invalid signature, duplicate/replay, wrong amount/currency/order/reference, delayed webhook, reconciliation. |
| QA-ORDER-01 | State machine | Every allowed/forbidden edge tested; cannot ship unconfirmed/unpaid if business rule requires payment; status persists after refresh and records history/audit. |
| QA-NOTIFY-01 | Admin notification | New persisted order triggers authorized indicator; no pre-save event; sound off by default and only after user opt-in/permission. |
| QA-PII-01 | Saved addresses/tracking | Opt-in only; customer A cannot see/change B address/order; edit/delete, logout/shared-device and token leakage cases verified. |
| QA-A11Y-01 | Keyboard/accessibility | Tab order, focus visibility, input labels, semantic live updates, contrast, zoom, reduced motion, 44px target where practical. |

## Responsive/performance protocol

Run at 320×568, 375×667, 390×844, 430×932, 768×1024 and 1366×768. Check horizontal overflow, navigation wrapping, filter collapse, CTA tap targets, product grid, forms, calendar/slots, summary, footer and dialog. Include slow connection/device profile and repeat cold cache.

Measure LCP, INP, CLS in a named browser/tool/version, network/CPU/device profile and at least multiple runs; report median and range. Verify LCP element, image bytes, request count, server response time, cache state and errors. Target internal LCP ≤2 seconds is a goal, not a claim. Lighthouse/Core Web Vitals require actual run; prior `TEST_REPORT.md` lab numbers are historical baseline only.

## Unmoderated task protocol (no results fabricated)

Recruit at least five target customers unfamiliar with site; test individually without coaching. Ask participant to share screen only with informed consent. Give tasks in this order:

1. Find a bouquet for graduation.
2. Filter to a stated budget (test moderator chooses a value present in the test fixture).
3. Open a product and explain its description, price, stock and delivery/payment caveats.
4. Select an actually available date/slot in test data.
5. Add a greeting card under 200 characters.
6. Complete only the currently approved sandbox/manual order flow; do not pay real money.
7. For admin participants, add a test product and adjust its stock, then find the audit record.

Record task success (unassisted/assisted/failed), elapsed time, wrong turns, validation errors, spoken confusion/questions and help requested. Do not coach except safety/consent interruption. Remove test records/assets afterward and verify cleanup. No participants/results are available in this session.
