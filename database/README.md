# Database setup and backup

The project requires MySQL 8+ or a compatible MariaDB release with InnoDB and `utf8mb4`. Use the CLI installer where available; hosts without SSH require ordered SQL imports through phpMyAdmin (see `docs/FREE_HOSTING_DEPLOYMENT_GUIDE.md`).

Migrations `003`–`009` are additive. They add scheduling/personalization/customer-address/payment groundwork/material-ledger tables, catalog indexes, owner-configured wrapping/ribbon options, bouquet-builder configuration and accepted-quote order snapshots, product recommendation tags, and subscription plans/cycles. No sample component, trait, plan or price rows are inserted. Back up the live database before applying migrations. Do not edit or replay an already-recorded migration manually; add a new numbered SQL file.

## Install

For local development, create the database and an application user with access only to that database. Example for a local MySQL administrator (choose a new private password):

```sql
CREATE DATABASE beneranjualan CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'beneranjualan_app'@'localhost' IDENTIFIED BY 'replace-with-a-private-secret';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES ON beneranjualan.* TO 'beneranjualan_app'@'localhost';
```

Set matching `.env` values, then run `php scripts/setup_db.php`. The initial migration is versioned and rerunnable. `php scripts/setup_db.php --seed-demo` optionally inserts clearly marked sample catalog products; do not seed these on a live store.

Create the first administrator separately with `php scripts/create_admin.php`. This script is CLI-only and does not install a default password.

## Backup and restore

Migrations `010_customer_reviews.sql` and `011_review_privacy_guards.sql` add moderated reviews, submission throttling, and unique duplicate guards without seeding testimonials or altering orders/products. Both were applied to the local database; hosting databases must also receive both before accepting submissions. Backup, exact migration status, and manual rollback guidance are in `docs/REVIEW_SYSTEM_SPEC.md` and `docs/REVIEW_QA_RESULTS.md`.

Migration `012_friend_storefront_content.sql` adds customer-submitted stories (hidden until an admin approves them) and admin-managed occasion cover images. It does not create or publish sample testimonials. The owner-provided product pricelist is separate from schema migrations: `database/pricelist_import.csv` contains the real catalog; `scripts/import_pricelist.php --apply` imports it when CLI and source media are available. For Rumahweb/phpMyAdmin deployment, use the generated `catalog-import-rumahweb.sql` after verifying the catalog image assets are present in `bouquet/assets/images/`.

Migration `013_friend_storefront_enhancements.sql` adds product multi-category links, product dimensions, final-price confirmation fields, and crop positioning for hero/occasion covers. Import `012` first, then `013`; record each filename in `schema_migrations` only after its SQL import succeeds. QRIS image/note and homepage selections use the existing key/value `store_settings` table.

Migration `009_builder_quote_to_order.sql` drops its CHECK constraint through dynamic SQL, so the same file imports on MySQL 8 and MariaDB 11. `database/mariadb/009_builder_quote_to_order_mariadb.sql` is kept only as a manual fallback and is never applied by `setup_db.php`. `catalog-import-rumahweb.sql` imports 86 products; rows whose pricelist entry has no mapped photo or an expired promo price stay `is_active = 0` by design (reason recorded in `pricing_note`), and rows without a current price use `pricing_mode = 'quote'`.

Back up before schema changes and store backup files outside the public web root. Example (a restricted application DB user may require `--no-tablespaces`):

```powershell
mysqldump --host=127.0.0.1 --user=beneranjualan_app --password --single-transaction --routines --triggers --no-tablespaces beneranjualan > backup.sql
mysql --host=127.0.0.1 --user=beneranjualan_app --password beneranjualan < backup.sql
```

Use a protected password prompt/secret manager rather than putting credentials in shell history. Test restores against a separate database. Migrations are not a substitute for backups. The old `archive/legacy-database-fragments/` files (formerly `bouquet_db/`) are not a recoverable SQL backup and are not imported.
