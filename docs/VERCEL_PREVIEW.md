# Vercel preview deployment

- Public URL: <https://beneranjualan-premium-3d-preview.vercel.app/>
- Deployed project root: `ui-preview/premium-3d/` (standalone static preview, no PHP/API/database).
- Deployment type: first deployment required Vercel's Production target; this is a separate visual-demo project only, not the Beneranjualan PHP storefront. SSO protection was disabled on this static demo project so classmates can view it without a Vercel account.
- The page shows the current WebGL hero and links into the copied catalog/product HTML snapshot under `/live/`. Search, category/price/availability filters, sort, product details and image galleries work client-side against 12 captured product cards. The full data-backed PHP catalog is not running there.
- Filters and detail navigation are interactive but use a dated static snapshot. Login, stock refresh, cart persistence, checkout, orders, payment and outbound WhatsApp actions are inactive; those actions show a demo notice. No order can be created or sent from this preview.
- No database credentials, customer records, order endpoints, or admin routes were deployed. No schema/data mutation or production PHP storefront deployment occurred. The static snapshot uses public-facing catalog content and may become stale.
- The Vercel account did not allow automatic project expiry. Remove the demo project from Vercel when it is no longer needed.

## Refreshing this static preview

From the repository root, after updating the static demo files:

```powershell
vercel deploy ui-preview/premium-3d --project beneranjualan-premium-3d-preview --prod --yes --verify
```

The live PHP/MySQL store is not included. Hosting it requires a PHP-capable host or an approved Vercel container plus a separately provisioned/approved remote database and environment secrets.
