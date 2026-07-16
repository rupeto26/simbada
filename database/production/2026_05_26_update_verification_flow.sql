-- Patch database untuk fitur QR validasi bukti transaksi dan stock opname.
-- Jalankan di phpMyAdmin jika database lama sudah terlanjur digunakan.

ALTER TABLE `stock_movements`
  ADD COLUMN IF NOT EXISTS `verification_token` varchar(255) NULL AFTER `notes`,
  ADD COLUMN IF NOT EXISTS `verified_by` bigint unsigned NULL AFTER `verification_token`,
  ADD COLUMN IF NOT EXISTS `verified_at` timestamp NULL AFTER `verified_by`;

ALTER TABLE `stock_opnames`
  ADD COLUMN IF NOT EXISTS `verification_token` varchar(255) NULL AFTER `notes`,
  ADD COLUMN IF NOT EXISTS `verified_by` bigint unsigned NULL AFTER `verification_token`,
  ADD COLUMN IF NOT EXISTS `verified_at` timestamp NULL AFTER `verified_by`;

CREATE UNIQUE INDEX IF NOT EXISTS `stock_movements_verification_token_unique` ON `stock_movements` (`verification_token`);
CREATE INDEX IF NOT EXISTS `stock_movements_verified_by_foreign` ON `stock_movements` (`verified_by`);
CREATE UNIQUE INDEX IF NOT EXISTS `stock_opnames_verification_token_unique` ON `stock_opnames` (`verification_token`);
CREATE INDEX IF NOT EXISTS `stock_opnames_verified_by_foreign` ON `stock_opnames` (`verified_by`);

INSERT INTO `users` (`name`, `email`, `password`, `role`, `status`, `is_active`, `created_at`, `updated_at`)
SELECT 'Verifikator Gudang', 'verifikator@simba.local', '$2y$10$kqAEWo1WGWurNFp3684G2uciUz6zLd/rBu5zbcDprnJ7nNsmmttyO', 'verifikator', 'approved', 1, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `users` WHERE `email` = 'verifikator@simba.local');
