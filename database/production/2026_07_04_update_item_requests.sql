-- Patch database untuk fitur request barang.
-- Jalankan di phpMyAdmin jika database production lama sudah terisi.

CREATE TABLE IF NOT EXISTS `item_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `requested_name` varchar(255) NOT NULL,
  `specification` varchar(255) DEFAULT NULL,
  `quantity` int unsigned NOT NULL DEFAULT 1,
  `unit` varchar(255) NOT NULL DEFAULT 'pcs',
  `needed_date` date DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `purpose` text,
  `admin_notes` text,
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `item_requests_status_created_at_index` (`status`,`created_at`),
  KEY `item_requests_user_id_foreign` (`user_id`),
  KEY `item_requests_reviewed_by_foreign` (`reviewed_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `item_requests`
  DROP FOREIGN KEY IF EXISTS `item_requests_item_id_foreign`;

ALTER TABLE `item_requests`
  DROP INDEX IF EXISTS `item_requests_item_id_foreign`;

ALTER TABLE `item_requests`
  DROP COLUMN IF EXISTS `item_id`;
