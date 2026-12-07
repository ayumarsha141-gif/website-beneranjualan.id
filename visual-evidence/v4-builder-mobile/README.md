# V4 bouquet builder mobile UX evidence

## Before references

- `before-mobile-390x844.png` is the retained real browser capture before this mobile layout update. It shows the longer intro and camera controls floating over the 3D viewport.
- `before-desktop-1366x900.png` is the retained desktop capture before this change. It is used to check that the existing desktop split composition remains intact; the viewport differs from the final 1440px capture.

## Final browser-emulation captures

- `phone320-568.png`
- `phone390-844.png`
- `phone430-932.png`
- `desktop1440-900.png`

The same Edge/Chromium session also inspected 360×800, 375×667, 768×900, and 1024×900. These are headless browser-emulation screenshots, not physical-device captures. All pages rendered WebGL2, had no horizontal overflow, and had zero measured layout shift during load. The mobile camera toolbar is below (not over) the viewport; customization uses Bunga/Wrapping/Pita/Susunan tabs. Drag, pinch zoom, normal page scrolling outside the canvas, quantity, tabs, undo/redo, and local preview save were exercised.

Phone orientation was changed live from 390×844 to 844×390 without reloading: `ResizeObserver` updated the WebGL drawing buffer from 356×352 to 810×238, mobile tabs remained enabled, and document width stayed within the viewport. Before-state references are available at 390×844 mobile and 1366×900 desktop; all requested final viewports have after captures.
