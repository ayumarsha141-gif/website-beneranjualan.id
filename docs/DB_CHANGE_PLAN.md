# Database change plan — V2

## Current state / this task

- PHP PDO with MySQL/MariaDB; schema is `database/schema.sql` plus numbered migrations. Current local database connection was refused; actual current counts/values cannot be inspected.
- No schema migration or SQL write is part of this V2 documentation/low-risk code pass. `database/schema.sql` and migration files were read only. The read-only regression suite later ran successfully (60 checks); this did not inspect or modify production data.
- Existing schema has `categories`, `produk.category_id` (single category), `product_images`, order/detail/history, `stock_movements`, `delivery_slots`, `delivery_closed_dates`, `customer_addresses`, `payment_transactions`, `payment_webhook_events`, `inventory_items` and movements. Migrations 003–009 are present in working tree; whether applied in this environment is not checked now.

## Candidate future schema work (NOT APPROVED / NOT APPLIED)

1. **Separate type and occasion taxonomy**: preserve categories and existing FK; propose explicit product collection/type and `occasions` plus `product_occasions` join for many-to-many. Do not silently repurpose `kategori` or `categories`. Owner must approve labels and product mappings. Add indexes/FKs; no drops until old usage is retired.
2. **Structured composition/variation**: only if owner needs searchable flower composition/variants. Preserve existing description and image columns; add tables with explicit option price/availability semantics. Avoid turning free text into invented quantities.
3. **Order reservation lifecycle**: add explicit reservation timestamps/expiry/state and idempotent release only after policy approval. Existing checkout decrements stock transactionally at order creation; no unpaid expiry job exists. Must account for concurrent cancellation/webhook/admin actions and historical orders.
4. **Gateway**: existing payment tables are groundwork. Review constraints (unique provider/event/idempotency) against chosen provider before any migration. Never store secrets in DB payload; minimize and redact webhook payload PII.

## Required safe migration procedure

1. Confirm exact change, owner approval, schema version, DB engine/version and table size using read-only credentials first.
2. Create a timestamped consistent dump using documented `database/README.md` procedure; verify dump file, checksum and restore into isolated scratch DB. Never count `.ibd/.frm` archive fragments as backup.
3. Write forward migration and explicit rollback/forward-fix notes. Prefer additive nullable fields/tables/indexes; no destructive rename/drop in same release.
4. Apply to disposable/staging clone, run migration twice for idempotency, schema checks, existing-row count/snapshot comparison, legacy application tests, new test cases and concurrency tests.
5. Get approval before production action (not authorized by this request). Take fresh production backup and verify restore path; apply under maintenance/lock strategy, monitor and retain logs.
6. Rollback plan: code rollback while additive columns remain; restore database only if no new business writes would be lost. If writes occurred, use a tested compensating/forward fix; do not blindly restore over new orders.

## Approval status

No migration has been approved or applied in this task. `docs/OPEN_DECISIONS.md` identifies requirements that may lead to schema work.
