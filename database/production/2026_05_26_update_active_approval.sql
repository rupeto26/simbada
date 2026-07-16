-- Patch database untuk fitur master aktif/nonaktif dan batas approval per barang.
-- Jalankan di phpMyAdmin setelah database SIMBADA-SEKOPER lama sudah ter-import.

ALTER TABLE `items`
  ADD COLUMN IF NOT EXISTS `approval_threshold` int unsigned NOT NULL DEFAULT 10 AFTER `minimum_stock`,
  ADD COLUMN IF NOT EXISTS `is_active` tinyint(1) NOT NULL DEFAULT 1 AFTER `description`;

ALTER TABLE `categories`
  ADD COLUMN IF NOT EXISTS `is_active` tinyint(1) NOT NULL DEFAULT 1 AFTER `description`;

ALTER TABLE `locations`
  ADD COLUMN IF NOT EXISTS `is_active` tinyint(1) NOT NULL DEFAULT 1 AFTER `description`;

ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `is_active` tinyint(1) NOT NULL DEFAULT 1 AFTER `status`;

UPDATE `items` SET `approval_threshold` = 10 WHERE `approval_threshold` IS NULL OR `approval_threshold` < 1;
UPDATE `items` SET `is_active` = 1 WHERE `is_active` IS NULL;
UPDATE `categories` SET `is_active` = 1 WHERE `is_active` IS NULL;
UPDATE `locations` SET `is_active` = 1 WHERE `is_active` IS NULL;
UPDATE `users` SET `is_active` = 1 WHERE `is_active` IS NULL;
