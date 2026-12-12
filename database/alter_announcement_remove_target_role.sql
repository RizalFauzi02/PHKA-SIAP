-- Jalankan setelah alter_announcement_add_roles.sql agar role lama
-- sudah dipindahkan ke tabel announcement_roles.
ALTER TABLE `announcement`
    DROP INDEX `idx_announcement_active_window`,
    DROP COLUMN `target_role`;

ALTER TABLE `announcement`
    ADD KEY `idx_announcement_active_window` (`is_active`, `starts_at`, `expires_at`);
