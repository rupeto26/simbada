-- Patch database untuk flag barang prioritas dan pesanan khusus.
-- Jalankan di phpMyAdmin jika database production lama sudah terisi.

ALTER TABLE `items`
  ADD COLUMN IF NOT EXISTS `is_priority` tinyint(1) NOT NULL DEFAULT 0 AFTER `approval_threshold`,
  ADD COLUMN IF NOT EXISTS `is_special_order` tinyint(1) NOT NULL DEFAULT 0 AFTER `is_priority`;

UPDATE `items`
SET `is_priority` = COALESCE(`is_priority`, 0),
    `is_special_order` = COALESCE(`is_special_order`, 0);

UPDATE `items`
SET `is_priority` = 1
WHERE `code` IN ('ELK-001', 'ELK-002');

UPDATE `items`
SET `is_special_order` = 1
WHERE `code` IN ('ELK-001');
