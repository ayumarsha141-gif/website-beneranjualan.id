# V4 preview-only bouquet builder evidence

- `builder-desktop-1366x900.png` — actual headless Edge WebGL2/SwiftShader capture at 1366 × 900.
- `builder-mobile-390x844.png` — actual headless Edge WebGL2/SwiftShader capture at 390 × 844.
- `bouquet-front-1440.png`, `bouquet-side-1440.png`, `bouquet-back-1440.png`, and `bouquet-top-1440.png` — stage-only captures of the Garden Round preview from all four requested directions.

The captures show procedural Three.js petals, stems, leaves, wrapping and ribbon. This preview-only mode is used when no eligible commercial builder setup exists, and is also explicitly available via `builder.php?mode=preview` when commercial choices exist. Preview components have no product, inventory, price, or order IDs; concepts save only to browser local storage and are labeled **PREVIEW ONLY / BELUM TERSEDIA UNTUK PEMESANAN**.

The test arrangement is Garden Round: 3 mawar, 2 daisy, Natural wrapping, and Berry ribbon. The paper is four overlapping custom BufferGeometry panels; their open upper radius is 0.88 units versus a 0.235-unit neck, with scalloped rims and crease folds. Stems converge toward that neck; the ribbon band wraps the neck, with a front knot, paired loops, and hanging tails.

Browser QA also covered 360 × 800, 430 × 932, 1440 × 900, WebGL2 initialization, interaction-driven triangle/pixel changes, quantity add/remove, color, wrapping/ribbon, preset/arrangement, drag/button/Ctrl-wheel camera controls, normal wheel scrolling through the viewport, local save/reopen, undo/redo, reset, and the commercial fixture mode. No JS exceptions, console warnings, or console errors were observed. SwiftShader is not a physical-device performance benchmark.
