# QA results V2

Date: 16 Nov 2026. This records actual checks for the current work, not historic project results.

## Actual checks

- Read project README, audit/roadmap/risk/test reports, schema and migrations, homepage/catalog/product/checkout/order/admin/settings/delivery code.
- `php -l` passed on current homepage/header/footer, product detail, checkout, checkout processor and admin settings files.
- `node --check bouquet/assets/home-bouquet.js` and `bouquet/assets/main.js` passed.
- `git diff --check` passed (Git only printed line-ending conversion warnings for preexisting working tree files).
- First `php tests/run.php` attempt could not connect, but a later rerun completed: **PASS: 60 read-only checks**. No migration or database write was executed by this suite.
- Local PHP built-in server `http://127.0.0.1:8000`: HTTP smoke `GET /` = 200, `/katalog.php` = 200, `/admin/pesanan.php` = 302 (expected unauthenticated admin redirect).
- HTTP smoke for `/assets/home-bouquet.js` and `/assets/vendor/three.module.js` returned 200; rendered homepage HTML contains catalog CTA, WebGL canvas/SVG fallback and module reference.
- No browser/CDP/visual run in this V2 turn. HTTP smoke is not a responsive, accessibility or JavaScript browser test.
- COD removal was implemented after the initial audit: checkout no longer renders COD, server payment allowlist only accepts `transfer`, and the admin setting form no longer exposes COD. PHP lint passed; request-level rejection has not been exercised in a full checkout E2E.
- Homepage now loads a procedural sculptural bouquet as the primary hero visual through an idle/visibility-aware dynamic import of the local Three.js module. No scroll-linked world/scene is loaded; static SVG is the WebGL/reduced-motion fallback. WebGL visual screenshots and lifecycle checks are in `3D_REDESIGN_QA.md`.
- Repository current branch is `main`, but has many pre-existing modified/untracked files. Did not branch/switch to avoid disturbing user work.
- No unmoderated user participants were recruited; no tasks/metrics or performance measurements claimed.

## Not run / blocked

- Current catalog filter/order/stock/admin CRUD and upload E2E: not run by this session; read-only regression suite is not equivalent to those end-to-end paths.
- Browser responsive matrix and accessibility: browser testing unavailable in this session; V2 code state not verified visually.
- Full HTTP concurrent order/slot race, payment lifecycle, COD-disabled request rejection and expiry: not run. Verify with isolated staging fixtures before release.
- WITA verification: code default remains Asia/Jakarta unless configured; configured live value was not inspected in this session.
- LCP/INP/CLS repeat measurements on current build: not run.
- QRIS sandbox: no provider/merchant credentials, sandbox or integration endpoint; intentionally no simulated success.

## Historical evidence, not reasserted as current pass

`TEST_REPORT.md` contains historical product/upload/checkout/manual payment/delivery concurrency/builder/subscription/browser/viewport runs. They do not prove the current worktree passes; rerun according to `QA_TEST_PLAN.md` on an isolated staging environment.
