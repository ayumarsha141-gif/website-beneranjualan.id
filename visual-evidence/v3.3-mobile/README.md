# V3.3 mobile refinement evidence

Captured from the local PHP/MySQL site in headless Microsoft Edge/Chromium using actual browser viewports; test fixtures were not present in these home-page captures.

| File | Viewport | Description |
|---|---:|---|
| `homepage-desktop-before-1440x900.png` | 1440×900 | Approved desktop baseline before mobile-only changes. |
| `homepage-desktop-after-1440x900.png` | 1440×900 | Desktop after change; same world, headline scale, navigation and six-scene composition. |
| `homepage-mobile-before-390x844.png` | 390×844 | Initial mobile state: first-scene architecture was cropped and title line wrapped poorly. |
| `homepage-mobile-after-390x844.png` | 390×844 | Mobile framing/line break/compact shortcut after refinement. |
| `scene-02-before-320x568.png` | 320×568 | Short-phone issue: scene 2 text reached behind the sticky header and duplicated product card crowded controls. |
| `scene-02-after-320x568.png` | 320×568 | Compact-height fix: one real featured card, shorter typography/spacing and no skip-pill overlap. |

Functional browser probes also verified no document horizontal overflow at 320, 360, 375, 390, 430, 768, 1024, 1366 and 1440 CSS pixels; exact functional/performance limitations are in `TEST_REPORT.md`.
