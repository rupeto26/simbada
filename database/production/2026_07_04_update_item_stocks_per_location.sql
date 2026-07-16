-- Patch database untuk stok barang per lokasi/unit kerja.
-- Jalankan di phpMyAdmin jika database production lama sudah terisi.

CREATE TABLE IF NOT EXISTS `item_stocks` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `item_id` bigint unsigned NOT NULL,
  `location_id` bigint unsigned NOT NULL,
  `stock` int unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `item_stocks_item_id_location_id_unique` (`item_id`,`location_id`),
  KEY `item_stocks_location_id_foreign` (`location_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `stock_movements`
  ADD COLUMN IF NOT EXISTS `location_id` bigint unsigned NULL AFTER `item_id`;

ALTER TABLE `stock_opnames`
  ADD COLUMN IF NOT EXISTS `location_id` bigint unsigned NULL AFTER `item_id`;

INSERT INTO `item_stocks` (`item_id`, `location_id`, `stock`, `created_at`, `updated_at`)
SELECT `id`, COALESCE(`location_id`, (SELECT `id` FROM `locations` ORDER BY `id` LIMIT 1)), `stock`, NOW(), NOW()
FROM `items`
WHERE COALESCE(`location_id`, (SELECT `id` FROM `locations` ORDER BY `id` LIMIT 1)) IS NOT NULL
ON DUPLICATE KEY UPDATE `stock` = VALUES(`stock`), `updated_at` = NOW();

UPDATE `stock_movements` sm
JOIN `items` i ON i.`id` = sm.`item_id`
SET sm.`location_id` = i.`location_id`
WHERE sm.`location_id` IS NULL AND i.`location_id` IS NOT NULL;

UPDATE `stock_opnames` so
JOIN `items` i ON i.`id` = so.`item_id`
SET so.`location_id` = i.`location_id`
WHERE so.`location_id` IS NULL AND i.`location_id` IS NOT NULL;
