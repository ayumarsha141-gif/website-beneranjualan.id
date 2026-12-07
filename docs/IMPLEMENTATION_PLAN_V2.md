# Implementation plan V2

## Status umum

Repository `main` berisi banyak perubahan tracked dan untracked sebelum audit ini. Tidak membuat/switch branch agar tidak mengganggu kerja yang ada. Tidak ada deployment atau database connection/DDL.

## Tahapan

| Tahap | File/komponen | Pekerjaan | Risiko | Pengujian | Hasil saat ini / tersisa |
|---|---|---|---|---|---|
| 0 Audit & docs | `docs/REQUIREMENTS_V2.md`, `TRACEABILITY_MATRIX.md`, `OPEN_DECISIONS.md`, `IMPLEMENTATION_PLAN_V2.md`, `DB_CHANGE_PLAN.md`, `QA_TEST_PLAN.md`, `CHANGELOG_V2.md`, `QA_RESULTS_V2.md` | Mapping source, database schema/migrations, UX/commercial behavior dan blockers | Salah mengklaim status jika hanya berdasar tampilan | Source inspection; test report historical review | Dokumen dibuat; DB runtime tidak dapat dibaca |
| 1 Homepage/katalog low risk | `bouquet/index.php`, `includes/header.php`, `includes/footer.php`, `produk.php`, `assets/styles.css`, `includes/functions.php` | Static hero, category links, resmi WA fallback, footer, detail payment text, nav cleanup | Homepage visual regressions; category taxonomy masih terbatas | PHP lint berhasil; browser/test DB belum tersedia | Sebagian perubahan sesi sebelumnya sudah ada; lihat CHANGELOG_V2 |
| 2 Catalog semantics | schema/migration future + `katalog.php`, category/product admin | Taxonomy product type + multi-moment, mapping foto/deskripsi, UI filter | Data existing memerlukan mapping; destructive migration dilarang | Backup; additive migration staging; legacy mapping consistency; query tests | DITAHAN: DB unavailable dan owner taxonomy belum disepakati |
| 3 Admin product/order & COD | `admin/produk-edit.php`, `admin/pesanan.php`, `admin/detail-pesanan.php`, `checkout.php`, `proses_checkout.php` | Pertahankan CRUD; COD telah dihapus untuk order baru; prioritaskan due date; tambah state “Dikonfirmasi” hanya setelah rule transition disetujui | Mengubah sales/fulfillment contract dan legacy orders | Auth role, CSRF, legacy COD records, transition matrix, stock restore | COD UI/backend ditutup; lint pass, HTTP tests belum karena DB unavailable |
| 4 Order/availability | checkout/API delivery/admin schedule/schema | Lock WITA, define slots/capacity/lead/expiry; explicit reserve/release lifecycle | Checkout mengikat kapasitas/stok ke keputusan bisnis | Date boundaries, WITA DST (not applicable but timezone), concurrency, expiry/cancel race, HTTP E2E | DIBLOKIR keputusan OD-01–05; jangan aktifkan fixture values |
| 5 Manual payment F1 | checkout, receipt, admin payment verification | WhatsApp confirmation before payment policy, admin verify only, no COD, separate fulfillment/payment states | Payment timing/account display may contradict WA-first | Assert pending state, no customer paid action, payment transitions, admin audit | Manual payment core exists; WA-first operational order not enforced; owner alignment required |
| 6 QRIS F2 | Provider adapter, webhook endpoint, migrations only if approved | sandbox-only; signed webhook, amount/order/reference checks, idempotency, expiry/reconciliation | Financial fraud/data leak/live charge | Provider sandbox suite, invalid signatures, replay, duplicated/late webhook, mismatch | DIBLOKIR merchant/provider and credentials; do not implement fake API |
| 7 Customer data & variations | addresses/privacy, options, product detail | opt-in, edit/delete, product options/add-ons only with verified data | PII exposure and incorrect total/inventory | two-user authorization/CSRF, deletion, shared device, price tamper | Partial existing address/options; need privacy and owner data |
| 8 Release QA | test suite, browser, operations docs | viewport, accessibility, perf, user research, restore and production readiness | Incomplete evidence creates false readiness | `QA_TEST_PLAN.md` | No browser/DB/user/perf run in this session |

## Rollback principles

- Stage 1 PHP/CSS rollback is file-level deployment rollback only after source-control review; database untouched.
- Database work later requires operator-created verified backup, staging apply/restore rehearsal, additive DDL where possible, compatibility window, explicit rollback SQL/data plan, approval and release notes. Full instructions in `DB_CHANGE_PLAN.md`.
- Do not reverse/delete concurrent user changes or migrations that this task did not create.
