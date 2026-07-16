-- Patch database untuk satuan pembelian dan konversi stok.
-- Jalankan di phpMyAdmin jika database production lama sudah terisi.

ALTER TABLE `items`
  ADD COLUMN IF NOT EXISTS `purchase_unit` varchar(255) NOT NULL DEFAULT 'pcs' AFTER `unit`,
  ADD COLUMN IF NOT EXISTS `purchase_unit_conversion` int unsigned NOT NULL DEFAULT 1 AFTER `purchase_unit`;

UPDATE `items`
SET `purchase_unit` = COALESCE(NULLIF(`purchase_unit`, ''), `unit`),
    `purchase_unit_conversion` = IF(COALESCE(`purchase_unit_conversion`, 0) < 1, 1, `purchase_unit_conversion`);

ALTER TABLE `items`
  DROP COLUMN IF EXISTS `issue_unit`;

ALTER TABLE `stock_movements`
  ADD COLUMN IF NOT EXISTS `input_quantity` int unsigned NULL AFTER `quantity`,
  ADD COLUMN IF NOT EXISTS `input_unit` varchar(255) NULL AFTER `input_quantity`,
  ADD COLUMN IF NOT EXISTS `unit_conversion` int unsigned NOT NULL DEFAULT 1 AFTER `input_unit`;

UPDATE `stock_movements` sm
JOIN `items` i ON i.`id` = sm.`item_id`
SET sm.`input_quantity` = COALESCE(sm.`input_quantity`, sm.`quantity`),
    sm.`input_unit` = COALESCE(sm.`input_unit`, i.`unit`),
    sm.`unit_conversion` = IF(COALESCE(sm.`unit_conversion`, 0) < 1, 1, sm.`unit_conversion`);
