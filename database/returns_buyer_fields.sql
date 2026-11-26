-- Jalankan di phpMyAdmin/HeidiSQL jika tidak memakai `php artisan migrate`
-- (setara dengan migrasi 2026_11_25_100000_add_buyer_fields_to_returns_table).
ALTER TABLE `returns`
  ADD COLUMN `photos` JSON NULL,
  ADD COLUMN `return_method` VARCHAR(255) NULL,
  ADD COLUMN `bank_name` VARCHAR(255) NULL,
  ADD COLUMN `bank_account` VARCHAR(255) NULL,
  ADD COLUMN `bank_holder` VARCHAR(255) NULL,
  ADD COLUMN `offer_response` VARCHAR(255) NULL,
  ADD COLUMN `offer_responded_at` TIMESTAMP NULL;

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_11_25_100000_add_buyer_fields_to_returns_table', COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`;
