-- Patch database untuk kode kelompok/sub kelompok barang.
-- Jalankan di phpMyAdmin jika database production lama sudah terisi.

ALTER TABLE `categories`
  ADD COLUMN IF NOT EXISTS `parent_id` bigint unsigned NULL AFTER `id`,
  ADD COLUMN IF NOT EXISTS `code` varchar(50) NULL AFTER `parent_id`;

UPDATE `categories`
SET `code` = CONCAT('1.', LPAD(`id`, 2, '0'))
WHERE `code` IS NULL OR `code` = '';

ALTER TABLE `categories`
  ADD UNIQUE KEY IF NOT EXISTS `categories_code_unique` (`code`),
  ADD KEY IF NOT EXISTS `categories_parent_id_foreign` (`parent_id`);

UPDATE `items` i
JOIN `categories` c ON c.`id` = i.`category_id`
SET i.`code` = CONCAT(c.`code`, '.', LPAD(i.`id`, 6, '0'))
WHERE i.`code` IS NULL OR i.`code` = '';
