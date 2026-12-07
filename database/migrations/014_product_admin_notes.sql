-- Optional internal admin note on products (from bouquet-update-panduan merge).
-- Apply after 013_friend_storefront_enhancements.sql.
-- Note: Admin > Panduan Ukuran stores its config in store_settings (no table needed),
-- and admin/produk-edit.php safely checks whether produk.catatan_admin exists first.
ALTER TABLE produk
    ADD COLUMN catatan_admin TEXT NULL DEFAULT NULL;
