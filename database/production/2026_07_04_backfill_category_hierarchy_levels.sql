-- Patch database untuk membuat dummy level kelompok/sub kelompok.
-- Jalankan setelah 2026_07_04_update_category_hierarchy_codes.sql jika database production lama sudah terisi.

INSERT INTO `categories` (`parent_id`, `code`, `name`, `description`, `is_active`, `created_at`, `updated_at`)
SELECT NULL, p.`code`, CONCAT('Kelompok ', p.`code`), 'Data dummy struktur kode', 1, NOW(), NOW()
FROM (
  SELECT DISTINCT SUBSTRING_INDEX(`code`, '.', 1) AS `code`
  FROM `categories`
  WHERE `code` IS NOT NULL AND `code` LIKE '%.%.%.%.%'
) p
LEFT JOIN `categories` c ON c.`code` = p.`code`
WHERE c.`id` IS NULL;

INSERT INTO `categories` (`parent_id`, `code`, `name`, `description`, `is_active`, `created_at`, `updated_at`)
SELECT parent.`id`, p.`code`, CONCAT('Kelompok ', p.`code`), 'Data dummy struktur kode', 1, NOW(), NOW()
FROM (
  SELECT DISTINCT SUBSTRING_INDEX(`code`, '.', 2) AS `code`
  FROM `categories`
  WHERE `code` IS NOT NULL AND `code` LIKE '%.%.%.%.%'
) p
JOIN `categories` parent ON parent.`code` = SUBSTRING_INDEX(p.`code`, '.', 1)
LEFT JOIN `categories` c ON c.`code` = p.`code`
WHERE c.`id` IS NULL;

INSERT INTO `categories` (`parent_id`, `code`, `name`, `description`, `is_active`, `created_at`, `updated_at`)
SELECT parent.`id`, p.`code`, CONCAT('Kelompok ', p.`code`), 'Data dummy struktur kode', 1, NOW(), NOW()
FROM (
  SELECT DISTINCT SUBSTRING_INDEX(`code`, '.', 3) AS `code`
  FROM `categories`
  WHERE `code` IS NOT NULL AND `code` LIKE '%.%.%.%.%'
) p
JOIN `categories` parent ON parent.`code` = SUBSTRING_INDEX(p.`code`, '.', 2)
LEFT JOIN `categories` c ON c.`code` = p.`code`
WHERE c.`id` IS NULL;

INSERT INTO `categories` (`parent_id`, `code`, `name`, `description`, `is_active`, `created_at`, `updated_at`)
SELECT parent.`id`, p.`code`, CONCAT('Kelompok ', p.`code`), 'Data dummy struktur kode', 1, NOW(), NOW()
FROM (
  SELECT DISTINCT SUBSTRING_INDEX(`code`, '.', 4) AS `code`
  FROM `categories`
  WHERE `code` IS NOT NULL AND `code` LIKE '%.%.%.%.%'
) p
JOIN `categories` parent ON parent.`code` = SUBSTRING_INDEX(p.`code`, '.', 3)
LEFT JOIN `categories` c ON c.`code` = p.`code`
WHERE c.`id` IS NULL;

UPDATE `categories` child
JOIN `categories` parent ON parent.`code` = SUBSTRING_INDEX(child.`code`, '.', 4)
SET child.`parent_id` = parent.`id`
WHERE child.`code` LIKE '%.%.%.%.%';
