CREATE TABLE IF NOT EXISTS `#__debel_refund_requests` (
 `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 `user_id` INT UNSIGNED NOT NULL,
 `internal_transaction_id` BIGINT UNSIGNED NOT NULL,
 `purchase_reference` VARCHAR(100) NOT NULL DEFAULT '',
 `amount` DECIMAL(20,6) NOT NULL DEFAULT 0.000000,
 `currency` CHAR(3) NOT NULL DEFAULT 'USD',
 `reason` TEXT NOT NULL,
 `status` VARCHAR(24) NOT NULL DEFAULT 'pending',
 `admin_note` TEXT NULL,
 `reviewed_by` INT UNSIGNED NOT NULL DEFAULT 0,
 `reviewed_at` DATETIME NULL,
 `processed_transaction_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
 `created` DATETIME NULL,
 `modified` DATETIME NULL,
 PRIMARY KEY (`id`),
 UNIQUE KEY `uniq_refund_purchase` (`internal_transaction_id`),
 KEY `idx_refund_user_status` (`user_id`,`status`),
 KEY `idx_refund_status_created` (`status`,`created`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Apply as a com_debel schema update (5.6.1).
CREATE TABLE IF NOT EXISTS `#__debel_osm_charges` (
 `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 `reference` VARCHAR(150) NOT NULL,
 `user_id` INT UNSIGNED NOT NULL,
 `internal_transaction_id` BIGINT UNSIGNED NOT NULL,
 `amount` DECIMAL(20,6) NOT NULL DEFAULT 0.000000,
 `currency` CHAR(3) NOT NULL DEFAULT 'USD',
 `created` DATETIME NOT NULL,
 PRIMARY KEY (`id`),
 UNIQUE KEY `uniq_osm_reference` (`reference`),
 UNIQUE KEY `uniq_osm_internal_transaction` (`internal_transaction_id`),
 KEY `idx_osm_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__debel_jblance_charges` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reference` VARCHAR(150) NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `internal_transaction_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `amount` DECIMAL(20,6) NOT NULL DEFAULT 0.000000,
  `currency` CHAR(3) NOT NULL DEFAULT 'MYR',
  `created` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_reference` (`reference`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `#__debel_financial_settings`
  (`setting_key`, `setting_value`, `setting_group`, `value_type`, `modified`)
VALUES
  ('enable_joombri_wallet', '1', 'integrations', 'boolean', NOW()),
  ('jblance_wallet_cron_token', '', 'integrations', 'text', NOW())
ON DUPLICATE KEY UPDATE `setting_key` = VALUES(`setting_key`);