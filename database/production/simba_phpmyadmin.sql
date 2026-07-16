-- SIMBADA-SEKOPER - MariaDB/phpMyAdmin import
-- Import file ini dari phpMyAdmin pada database kosong.
-- Akun awal:
-- admin@simba.local / Admin@12345
-- pengelola@simba.local / Pengelola@12345
-- umum@simba.local / Pengguna@12345
-- tu@simba.local / Pengguna@12345
-- verifikator@simba.local / Verifikator@12345

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+07:00";
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `audit_logs`;
DROP TABLE IF EXISTS `stock_opnames`;
DROP TABLE IF EXISTS `stock_movements`;
DROP TABLE IF EXISTS `item_requests`;
DROP TABLE IF EXISTS `item_stocks`;
DROP TABLE IF EXISTS `items`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `locations`;
DROP TABLE IF EXISTS `sessions`;
DROP TABLE IF EXISTS `password_reset_tokens`;
DROP TABLE IF EXISTS `cache_locks`;
DROP TABLE IF EXISTS `cache`;
DROP TABLE IF EXISTS `failed_jobs`;
DROP TABLE IF EXISTS `job_batches`;
DROP TABLE IF EXISTS `jobs`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `migrations`;

CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(255) NOT NULL DEFAULT 'pengguna',
  `status` varchar(255) NOT NULL DEFAULT 'approved',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text,
  `payload` longtext NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` smallint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` varchar(255) NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `parent_id` bigint unsigned DEFAULT NULL,
  `code` varchar(50) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `categories_name_unique` (`name`),
  UNIQUE KEY `categories_code_unique` (`code`),
  KEY `categories_parent_id_foreign` (`parent_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `locations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `locations_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `category_id` bigint unsigned DEFAULT NULL,
  `location_id` bigint unsigned DEFAULT NULL,
  `code` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `unit` varchar(255) NOT NULL DEFAULT 'pcs',
  `purchase_unit` varchar(255) NOT NULL DEFAULT 'pcs',
  `purchase_unit_conversion` int unsigned NOT NULL DEFAULT 1,
  `stock` int unsigned NOT NULL DEFAULT 0,
  `minimum_stock` int unsigned NOT NULL DEFAULT 5,
  `approval_threshold` int unsigned NOT NULL DEFAULT 10,
  `is_priority` tinyint(1) NOT NULL DEFAULT 0,
  `is_special_order` tinyint(1) NOT NULL DEFAULT 0,
  `description` text,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `items_code_unique` (`code`),
  KEY `items_category_id_foreign` (`category_id`),
  KEY `items_location_id_foreign` (`location_id`),
  CONSTRAINT `items_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `items_location_id_foreign` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `item_stocks` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `item_id` bigint unsigned NOT NULL,
  `location_id` bigint unsigned NOT NULL,
  `stock` int unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `item_stocks_item_id_location_id_unique` (`item_id`,`location_id`),
  KEY `item_stocks_location_id_foreign` (`location_id`),
  CONSTRAINT `item_stocks_item_id_foreign` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `item_stocks_location_id_foreign` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `item_requests` (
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
  KEY `item_requests_reviewed_by_foreign` (`reviewed_by`),
  CONSTRAINT `item_requests_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `item_requests_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `stock_movements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `item_id` bigint unsigned NOT NULL,
  `location_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `type` enum('in','out') NOT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'approved',
  `approved_by` bigint unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `quantity` int unsigned NOT NULL,
  `input_quantity` int unsigned DEFAULT NULL,
  `input_unit` varchar(255) DEFAULT NULL,
  `unit_conversion` int unsigned NOT NULL DEFAULT 1,
  `stock_before` int unsigned NOT NULL,
  `stock_after` int unsigned NOT NULL,
  `movement_date` date NOT NULL,
  `reference` varchar(255) DEFAULT NULL,
  `notes` text,
  `verification_token` varchar(255) DEFAULT NULL,
  `verified_by` bigint unsigned DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `stock_movements_verification_token_unique` (`verification_token`),
  KEY `stock_movements_item_id_foreign` (`item_id`),
  KEY `stock_movements_location_id_foreign` (`location_id`),
  KEY `stock_movements_user_id_foreign` (`user_id`),
  KEY `stock_movements_approved_by_foreign` (`approved_by`),
  KEY `stock_movements_verified_by_foreign` (`verified_by`),
  CONSTRAINT `stock_movements_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `stock_movements_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `stock_movements_item_id_foreign` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_movements_location_id_foreign` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `stock_movements_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `subject_type` varchar(255) DEFAULT NULL,
  `subject_id` bigint unsigned DEFAULT NULL,
  `description` varchar(255) NOT NULL,
  `properties` json DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `audit_logs_user_id_foreign` (`user_id`),
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `stock_opnames` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `item_id` bigint unsigned NOT NULL,
  `location_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `opname_date` date NOT NULL,
  `system_stock` int unsigned NOT NULL,
  `actual_stock` int unsigned NOT NULL,
  `difference` int NOT NULL,
  `apply_adjustment` tinyint(1) NOT NULL DEFAULT 0,
  `notes` text,
  `verification_token` varchar(255) DEFAULT NULL,
  `verified_by` bigint unsigned DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `stock_opnames_verification_token_unique` (`verification_token`),
  KEY `stock_opnames_item_id_foreign` (`item_id`),
  KEY `stock_opnames_location_id_foreign` (`location_id`),
  KEY `stock_opnames_user_id_foreign` (`user_id`),
  KEY `stock_opnames_verified_by_foreign` (`verified_by`),
  CONSTRAINT `stock_opnames_item_id_foreign` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_opnames_location_id_foreign` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `stock_opnames_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `stock_opnames_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2026_05_25_063457_create_items_table', 1),
(5, '2026_05_25_063457_create_stock_movements_table', 1),
(6, '2026_05_25_070509_add_role_to_users_table', 1),
(7, '2026_05_25_073308_create_categories_table', 1),
(8, '2026_05_25_073308_create_locations_table', 1),
(9, '2026_05_25_073309_add_category_location_to_items_table', 1),
(10, '2026_05_25_073309_add_user_to_stock_movements_table', 1),
(11, '2026_05_25_073735_add_approval_fields_to_stock_movements_table', 1),
(12, '2026_05_25_075339_add_status_to_users_table', 1),
(13, '2026_05_25_083627_create_audit_logs_table', 1),
(14, '2026_05_25_084808_add_soft_deletes_to_items_and_users_tables', 1),
(15, '2026_05_25_085609_create_stock_opnames_table', 1),
(16, '2026_05_26_120000_add_active_and_approval_threshold_fields', 1),
(17, '2026_05_26_150000_add_verification_fields_to_stock_activity', 1),
(18, '2026_07_04_100000_create_item_stocks_table', 1),
(19, '2026_07_04_110000_add_priority_flags_to_items', 1),
(20, '2026_07_04_120000_create_item_requests_table', 1),
(21, '2026_07_04_123000_remove_item_id_from_item_requests_table', 1),
(22, '2026_07_04_130000_add_unit_conversion_to_items_and_movements', 1),
(23, '2026_07_04_131000_remove_issue_unit_from_items_table', 1),
(24, '2026_07_04_132000_add_hierarchy_code_to_categories', 1),
(25, '2026_07_04_133000_backfill_category_hierarchy_levels', 1);

INSERT INTO `users` (`id`, `name`, `email`, `email_verified_at`, `password`, `role`, `status`, `is_active`, `remember_token`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'Admin Sekretariat', 'admin@simba.local', NULL, '$2y$10$JHvccVZaA5h6yyrgfnJWB.6647PpFXDVwstc0t6ydpGfyuDSvkLla', 'admin', 'approved', 1, NULL, '2026-05-26 09:00:00', '2026-05-26 09:00:00', NULL),
(2, 'Pengelola Gudang', 'pengelola@simba.local', NULL, '$2y$10$o/mJ9IoGBhpu2TwYNUM8D.EFXWOSAnQLmsTBsQbwfFsAm224jPjey', 'pengelola', 'approved', 1, NULL, '2026-05-26 09:00:00', '2026-05-26 09:00:00', NULL),
(3, 'Staf Subbagian Umum', 'umum@simba.local', NULL, '$2y$10$40V24WUxAL05Na2dcUUs2eCY//hE49O/EtIRA1OUkPuZT7VG/IvHC', 'pengguna', 'approved', 1, NULL, '2026-05-26 09:00:00', '2026-05-26 09:00:00', NULL),
(4, 'Staf Tata Usaha', 'tu@simba.local', NULL, '$2y$10$40V24WUxAL05Na2dcUUs2eCY//hE49O/EtIRA1OUkPuZT7VG/IvHC', 'pengguna', 'approved', 1, NULL, '2026-05-26 09:00:00', '2026-05-26 09:00:00', NULL),
(5, 'Calon Pengguna', 'pending@simba.local', NULL, '$2y$10$40V24WUxAL05Na2dcUUs2eCY//hE49O/EtIRA1OUkPuZT7VG/IvHC', 'pengguna', 'pending', 1, NULL, '2026-05-26 09:00:00', '2026-05-26 09:00:00', NULL),
(6, 'Verifikator Gudang', 'verifikator@simba.local', NULL, '$2y$10$kqAEWo1WGWurNFp3684G2uciUz6zLd/rBu5zbcDprnJ7nNsmmttyO', 'verifikator', 'approved', 1, NULL, '2026-05-26 09:00:00', '2026-05-26 09:00:00', NULL);

INSERT INTO `categories` (`id`, `parent_id`, `code`, `name`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(1, NULL, '1', 'Persediaan', 'Data dummy struktur kode', 1, '2026-05-26 09:00:00', '2026-05-26 09:00:00'),
(2, 1, '1.01', 'Barang Pakai Habis', 'Data dummy struktur kode', 1, '2026-05-26 09:00:00', '2026-05-26 09:00:00'),
(3, 2, '1.01.03', 'Alat/Bahan untuk Kegiatan Kantor', 'Data dummy struktur kode', 1, '2026-05-26 09:00:00', '2026-05-26 09:00:00'),
(4, 3, '1.01.03.01', 'Alat Tulis Kantor', 'Data dummy struktur kode', 1, '2026-05-26 09:00:00', '2026-05-26 09:00:00'),
(5, 4, '1.01.03.01.001', 'Alat Tulis', NULL, 1, '2026-05-26 09:00:00', '2026-05-26 09:00:00'),
(6, 3, '1.01.03.02', 'Peralatan Kerja Kantor', 'Data dummy struktur kode', 1, '2026-05-26 09:00:00', '2026-05-26 09:00:00'),
(7, 6, '1.01.03.02.001', 'Peralatan Kerja', NULL, 1, '2026-05-26 09:00:00', '2026-05-26 09:00:00'),
(8, 3, '1.01.03.03', 'Perlengkapan Elektronik', 'Data dummy struktur kode', 1, '2026-05-26 09:00:00', '2026-05-26 09:00:00'),
(9, 8, '1.01.03.03.001', 'Elektronik Pendukung', NULL, 1, '2026-05-26 09:00:00', '2026-05-26 09:00:00'),
(10, 3, '1.01.03.04', 'Perlengkapan Arsip', 'Data dummy struktur kode', 1, '2026-05-26 09:00:00', '2026-05-26 09:00:00'),
(11, 10, '1.01.03.04.001', 'Arsip dan Dokumen', NULL, 1, '2026-05-26 09:00:00', '2026-05-26 09:00:00'),
(12, 3, '1.01.03.05', 'Bahan Kebersihan Kantor', 'Data dummy struktur kode', 1, '2026-05-26 09:00:00', '2026-05-26 09:00:00'),
(13, 12, '1.01.03.05.001', 'Bahan Kebersihan', NULL, 1, '2026-05-26 09:00:00', '2026-05-26 09:00:00');

INSERT INTO `locations` (`id`, `name`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Rak ATK', NULL, 1, '2026-05-26 09:00:00', '2026-05-26 09:00:00'),
(2, 'Lemari Elektronik', NULL, 1, '2026-05-26 09:00:00', '2026-05-26 09:00:00'),
(3, 'Ruang Arsip', NULL, 1, '2026-05-26 09:00:00', '2026-05-26 09:00:00'),
(4, 'Gudang Utama', NULL, 1, '2026-05-26 09:00:00', '2026-05-26 09:00:00'),
(5, 'Area Distribusi', NULL, 1, '2026-05-26 09:00:00', '2026-05-26 09:00:00');

INSERT INTO `items` (`id`, `category_id`, `location_id`, `code`, `name`, `unit`, `purchase_unit`, `purchase_unit_conversion`, `stock`, `minimum_stock`, `approval_threshold`, `is_priority`, `is_special_order`, `description`, `is_active`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 5, 1, '1.01.03.01.001.000001', 'Kertas A4 80 gsm', 'rim', 'dus', 5, 26, 10, 10, 0, 0, 'Data awal operasional sekretariat', 1, '2026-05-26 09:00:00', '2026-05-26 09:00:00', NULL),
(2, 5, 1, '1.01.03.01.001.000002', 'Pulpen Hitam', 'box', 'lusin', 12, 11, 8, 10, 0, 0, 'Data awal operasional sekretariat', 1, '2026-05-26 09:00:00', '2026-05-26 09:00:00', NULL),
(3, 11, 3, '1.01.03.04.001.000001', 'Map Arsip', 'box', 'pack', 10, 11, 6, 10, 0, 0, 'Data awal operasional sekretariat', 1, '2026-05-26 09:00:00', '2026-05-26 09:00:00', NULL),
(4, 9, 2, '1.01.03.03.001.000001', 'Tinta Printer Hitam', 'unit', 'pack', 4, 9, 4, 1, 1, 1, 'Data awal operasional sekretariat', 1, '2026-05-26 09:00:00', '2026-05-26 09:00:00', NULL),
(5, 9, 2, '1.01.03.03.001.000002', 'Kabel HDMI', 'pcs', 'pack', 5, 7, 5, 2, 1, 0, 'Data awal operasional sekretariat', 1, '2026-05-26 09:00:00', '2026-05-26 09:00:00', NULL),
(6, 7, 5, '1.01.03.02.001.000001', 'Sarung Tangan Kerja', 'pasang', 'pack', 12, 18, 10, 10, 0, 0, 'Data awal operasional sekretariat', 1, '2026-05-26 09:00:00', '2026-05-26 09:00:00', NULL),
(7, 13, 4, '1.01.03.05.001.000001', 'Cairan Pembersih Lantai', 'liter', 'jerigen', 5, 6, 8, 10, 0, 0, 'Data awal operasional sekretariat', 1, '2026-05-26 09:00:00', '2026-05-26 09:00:00', NULL),
(8, 11, 3, '1.01.03.04.001.000002', 'Ordner Arsip', 'pcs', 'pack', 10, 10, 12, 10, 0, 0, 'Data awal operasional sekretariat', 1, '2026-05-26 09:00:00', '2026-05-26 09:00:00', NULL);

INSERT INTO `item_stocks` (`id`, `item_id`, `location_id`, `stock`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 26, '2026-05-26 09:00:00', '2026-05-26 09:00:00'),
(2, 2, 1, 11, '2026-05-26 09:00:00', '2026-05-26 09:00:00'),
(3, 3, 3, 11, '2026-05-26 09:00:00', '2026-05-26 09:00:00'),
(4, 4, 2, 9, '2026-05-26 09:00:00', '2026-05-26 09:00:00'),
(5, 5, 2, 7, '2026-05-26 09:00:00', '2026-05-26 09:00:00'),
(6, 6, 5, 18, '2026-05-26 09:00:00', '2026-05-26 09:00:00'),
(7, 7, 4, 6, '2026-05-26 09:00:00', '2026-05-26 09:00:00'),
(8, 8, 3, 10, '2026-05-26 09:00:00', '2026-05-26 09:00:00');

INSERT INTO `stock_movements` (`id`, `item_id`, `user_id`, `type`, `status`, `approved_by`, `approved_at`, `quantity`, `stock_before`, `stock_after`, `movement_date`, `reference`, `notes`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 'in', 'approved', 1, '2026-05-01 10:00:00', 40, 0, 40, '2026-05-01', 'DEMO-PO-001', 'Pengadaan kertas untuk kebutuhan surat menyurat.', '2026-05-01 10:00:00', '2026-05-01 10:00:00'),
(2, 1, 3, 'out', 'approved', 1, '2026-05-04 10:00:00', 8, 40, 32, '2026-05-04', 'DEMO-OUT-001', 'Distribusi ke Subbagian Umum.', '2026-05-04 10:00:00', '2026-05-04 10:00:00'),
(3, 1, 4, 'out', 'approved', 1, '2026-05-10 10:00:00', 6, 32, 26, '2026-05-10', 'DEMO-OUT-002', 'Kebutuhan tata usaha.', '2026-05-10 10:00:00', '2026-05-10 10:00:00'),
(4, 2, 2, 'in', 'approved', 1, '2026-05-02 10:00:00', 20, 0, 20, '2026-05-02', 'DEMO-PO-002', 'Pengadaan alat tulis bulanan.', '2026-05-02 10:00:00', '2026-05-02 10:00:00'),
(5, 2, 3, 'out', 'approved', 1, '2026-05-08 10:00:00', 5, 20, 15, '2026-05-08', 'DEMO-OUT-003', 'Distribusi alat tulis rapat.', '2026-05-08 10:00:00', '2026-05-08 10:00:00'),
(6, 2, 4, 'out', 'approved', 1, '2026-05-16 10:00:00', 4, 15, 11, '2026-05-16', 'DEMO-OUT-004', 'Distribusi alat tulis tata usaha.', '2026-05-16 10:00:00', '2026-05-16 10:00:00'),
(7, 3, 2, 'in', 'approved', 1, '2026-05-03 10:00:00', 18, 0, 18, '2026-05-03', 'DEMO-PO-003', 'Pengadaan map arsip perkara.', '2026-05-03 10:00:00', '2026-05-03 10:00:00'),
(8, 3, 4, 'out', 'approved', 1, '2026-05-18 10:00:00', 7, 18, 11, '2026-05-18', 'DEMO-OUT-005', 'Kebutuhan pemberkasan arsip.', '2026-05-18 10:00:00', '2026-05-18 10:00:00'),
(9, 4, 2, 'in', 'approved', 1, '2026-05-05 10:00:00', 12, 0, 12, '2026-05-05', 'DEMO-PO-004', 'Pengadaan tinta printer.', '2026-05-05 10:00:00', '2026-05-05 10:00:00'),
(10, 4, 3, 'out', 'approved', 1, '2026-05-20 10:00:00', 3, 12, 9, '2026-05-20', 'DEMO-OUT-006', 'Penggantian tinta printer layanan.', '2026-05-20 10:00:00', '2026-05-20 10:00:00'),
(11, 5, 2, 'in', 'approved', 1, '2026-05-06 10:00:00', 10, 0, 10, '2026-05-06', 'DEMO-PO-005', 'Pengadaan kabel display ruang rapat.', '2026-05-06 10:00:00', '2026-05-06 10:00:00'),
(12, 5, 3, 'out', 'approved', 1, '2026-05-22 10:00:00', 3, 10, 7, '2026-05-22', 'DEMO-OUT-007', 'Kebutuhan perangkat presentasi.', '2026-05-22 10:00:00', '2026-05-22 10:00:00'),
(13, 6, 2, 'in', 'approved', 1, '2026-05-07 10:00:00', 30, 0, 30, '2026-05-07', 'DEMO-PO-006', 'Pengadaan perlengkapan kerja lapangan.', '2026-05-07 10:00:00', '2026-05-07 10:00:00'),
(14, 6, 3, 'out', 'approved', 1, '2026-05-21 10:00:00', 12, 30, 18, '2026-05-21', 'DEMO-OUT-008', 'Distribusi untuk kegiatan lapangan.', '2026-05-21 10:00:00', '2026-05-21 10:00:00'),
(15, 7, 2, 'in', 'approved', 1, '2026-05-09 10:00:00', 16, 0, 16, '2026-05-09', 'DEMO-PO-007', 'Pengadaan bahan kebersihan.', '2026-05-09 10:00:00', '2026-05-09 10:00:00'),
(16, 7, 4, 'out', 'approved', 1, '2026-05-23 10:00:00', 10, 16, 6, '2026-05-23', 'DEMO-OUT-009', 'Pemakaian kebersihan area kerja.', '2026-05-23 10:00:00', '2026-05-23 10:00:00'),
(17, 8, 2, 'in', 'approved', 1, '2026-05-11 10:00:00', 25, 0, 25, '2026-05-11', 'DEMO-PO-008', 'Pengadaan ordner arsip.', '2026-05-11 10:00:00', '2026-05-11 10:00:00'),
(18, 8, 4, 'out', 'approved', 1, '2026-05-24 10:00:00', 15, 25, 10, '2026-05-24', 'DEMO-OUT-010', 'Penyusunan arsip sengketa.', '2026-05-24 10:00:00', '2026-05-24 10:00:00'),
(19, 2, 3, 'out', 'pending', NULL, NULL, 10, 11, 11, '2026-05-25', 'DEMO-PENDING-001', 'Permintaan besar menunggu approval admin.', '2026-05-25 10:00:00', '2026-05-25 10:00:00');

INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `subject_type`, `subject_id`, `description`, `properties`, `ip_address`, `created_at`, `updated_at`) VALUES
(1, 1, 'system.seed', NULL, NULL, 'Data awal SIMBADA-SEKOPER dibuat untuk import production.', NULL, NULL, '2026-05-26 09:00:00', '2026-05-26 09:00:00');

SET FOREIGN_KEY_CHECKS = 1;
