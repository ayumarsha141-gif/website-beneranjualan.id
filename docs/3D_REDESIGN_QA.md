# 3D redesign QA report

Date: 16 Nov 2026. Environment: local PHP built-in server, Python Playwright + headless Chromium, WebGL enabled with ANGLE/SwiftShader. These are lab checks, not physical-device or production-host certification.

## Visual artifacts

Hero viewport screenshots after the final scene/layout update:

- `visual-evidence/v5-premium-3d/hero-desktop-1440x900.png`
- `visual-evidence/v5-premium-3d/hero-desktop-1366x768.png`
- `visual-evidence/v5-premium-3d/hero-mobile-390x844.png`
- `visual-evidence/v5-premium-3d/hero-mobile-375x667.png`
- Full-page context: `visual-evidence/v5-premium-3d/homepage-full-desktop-1440.png` and `homepage-full-mobile-390.png`.
- Public static Vercel demo: <https://beneranjualan-premium-3d-preview.vercel.app/>; deployed smoke screenshots: `vercel-deployed-desktop-1440x900.png` and `vercel-deployed-mobile-390x844.png`.

The ready stage uses a real WebGL canvas. Small WebP posters in the exact same stage composition are generated from that canvas and appear only while WebGL loads or if it is unavailable; they are not catalog/product photos. SVG is the last fallback if both poster and WebGL fail.

## Browser/functional results

| Check | Result |
|---|---|
| WebGL renderer active; fallback hidden after ready | PASS on all 8 viewport emulations below |
| Model renderer stats | Desktop 55 draw calls / 52,650 triangles; mobile 55 / 24,500, 43 geometries in Chromium SwiftShader (renderer info after scene draw; not native GPU performance) |
| Document overflow | 0 px horizontal overflow in all tested viewport sizes |
| Hero CTA placement | Both anchors visible in viewport layout; mobile tap heights 50 px, desktop 54 px |
| WhatsApp destination | `wa.me/6285945883981`; CTA includes order-intent message. Link target and query verified in rendered HTML. |
| Home → catalog → first active product detail | PASS; catalog rendered 12 product cards, detail `/produk.php?id=95` showed product name and DB-backed price. Read-only navigation only; no order/cart mutation. |
| Vercel demo direct URL | PASS; HTTP 200, WebGL ready at desktop/mobile, poster/catalog assets loaded, no console/page/request errors, no horizontal overflow. |
| Vercel demo interactions | PASS; client-side snapshot search/category/price filter/sort, catalog-to-product detail, product image page and disabled WhatsApp notice. No database/order/stock writes are possible; it is not the PHP store. |
| Reduced motion | PASS; scene renders a static WebGL frame, remains usable, no overflow |
| Forced WebGL unavailability | PASS; renderer remains off, same-scene WebP poster displays, both CTAs remain present, no overflow |
| Forced WebGL + poster failure | PASS; last-resort SVG displays, both CTAs remain present, no overflow |
| Page errors | 0 uncaught browser page errors in normal WebGL viewport run |
| `php tests/run.php` | PASS: 60 read-only assertions; no migration/write |
| PHP/JS lint | PASS for touched PHP; `node --check bouquet/assets/home-bouquet.js` passes |

### Viewport layout checks

`320×568`, `360×800`, `375×667`, `390×844`, `430×932`, `768×1024`, `1366×768`, `1440×900`.

At 320×568 the CTAs remain visible; the full model and following collections require scroll, as expected for the requested mobile order (copy/CTA before 3D stage). On 375×667 the stage begins beneath both CTAs. No control is covered by the scene; the canvas has `pointer-events` behavior only through its visual stage and does not capture user input.

## Performance observations

- Actual draw budget in this renderer: 55 calls / 52,650 triangles, under the design budget of 120 calls / 80,000 triangles.
- Existing Three.js source response: 658,900 bytes uncompressed; new same-origin `three.php` gzip response: 130,112 bytes (~80% smaller). Browser reports 130,412 transfer bytes including headers in one run.
- Generated scene poster sizes: desktop 18.7 KB; mobile 10.3 KB (WebP screenshots of the same canvas composition).
- Local unthrottled 1440×900 headless run (SwiftShader): LCP observer ~672 ms, CLS 0. This is a localhost lab result and **not** a field Core Web Vitals claim.
- Simulated mobile `1.6 Mbps / 150 ms RTT / 4× CPU` run after `font-display: optional`: LCP ~1,656 ms, CLS 0. Poster transfer is ~10.6 KB; Three.js gzip transfer is ~130 KB and starts after initial paint. WebGL-ready measured ~11.6 s in the software-rendered throttled run; the same-scene poster and CTA stay visible meanwhile. Actual device/hardware WebGL may differ.
- Font-display switched to `optional` for the remote Google font stylesheet to prevent font-swap layout shift under the tested slow network. On slow connections the system serif/sans fallback may remain for that page view.
- No Lighthouse, INP field data, physical phone, real 4G carrier, GPU profiling or production compression/cache test was run.

## Visual review / acceptance state

1. **3D is focal, not 2D**: PASS — no large photo in hero; scene occupies the right hero column.
2. **Coherent bouquet**: PARTIAL — six main heads, filler, stems, leaves, folded panels and bow render; shape is deliberately stylized and still reads as a procedural sculpture, not a photoreal florist arrangement.
3. **Wrapping/ribbon**: PARTIAL — wrapper has panel geometry/inner lining/folds and ribbon band/bow/tails; folds are procedural and would benefit from artist-authored model/texture refinement.
4. **Desktop/mobile balance**: PASS for browser screenshots at the four deliverable sizes; tablet/small phone had no horizontal overflow. No usability participant reviewed the artistry.
5. **CTA and catalog**: PASS in browser route smoke. Search/filter/order business paths not modified by the scene, though comprehensive current DB checkout E2E was not run here.
6. **Performance/lifecycle**: PARTIAL — bounded render complexity, gzip, idle start, pause offscreen/tab, reduced motion and fallback pass. Software-rendered slow profile has a delayed WebGL-ready time.

## Remaining QA / owner decisions

- Review screenshots on physical phones and a hardware-accelerated desktop; provide art direction if the stylized petals/wrapper do not match the brand.
- If near-photoreal floral product accuracy is required, commission/supply an owned or licensed optimized `.glb` with permission; none was present in source/assets during audit. Do not replace catalog photos with this illustrative scene.
- Measure INP and representative LCP/CLS on deployed-equivalent compression, hosting and real mobile network before launch.
- Conduct the unmoderated customer tasks in `docs/QA_TEST_PLAN.md`; no human user test was run or invented here.
