-- Financial module schema for com_debel 5.1.0
CREATE TABLE IF NOT EXISTS `#__debel_financial_transactions` (
 `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
 `gateway` VARCHAR(32) NOT NULL DEFAULT '',
 `transaction_type` VARCHAR(32) NOT NULL DEFAULT 'deposit',
 `reference` VARCHAR(100) NOT NULL DEFAULT '',
 `gateway_reference` VARCHAR(150) NOT NULL DEFAULT '',
 `parent_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
 `amount` DECIMAL(20,6) NOT NULL DEFAULT 0.000000,
 `fee` DECIMAL(20,6) NOT NULL DEFAULT 0.000000,
 `currency` CHAR(3) NOT NULL DEFAULT 'USD',
 `status` VARCHAR(24) NOT NULL DEFAULT 'pending',
 `description` TEXT NULL,
 `metadata` LONGTEXT NULL,
 `created` DATETIME NULL,
 `modified` DATETIME NULL,
 `created_by` INT UNSIGNED NOT NULL DEFAULT 0,
 `modified_by` INT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY (`id`), KEY `idx_user` (`user_id`), KEY `idx_gateway` (`gateway`), KEY `idx_type` (`transaction_type`), KEY `idx_status` (`status`), KEY `idx_reference` (`reference`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__debel_financial_balances` (
 `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 `user_id` INT UNSIGNED NOT NULL,
 `currency` CHAR(3) NOT NULL DEFAULT 'USD',
 `available_balance` DECIMAL(20,6) NOT NULL DEFAULT 0.000000,
 `pending_balance` DECIMAL(20,6) NOT NULL DEFAULT 0.000000,
 `lifetime_credits` DECIMAL(20,6) NOT NULL DEFAULT 0.000000,
 `lifetime_debits` DECIMAL(20,6) NOT NULL DEFAULT 0.000000,
 `modified` DATETIME NULL,
 PRIMARY KEY (`id`), UNIQUE KEY `uniq_user_currency` (`user_id`,`currency`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__debel_internal_transactions` (
 `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
 `provider` VARCHAR(40) NOT NULL DEFAULT '',
 `transaction_type` VARCHAR(32) NOT NULL DEFAULT 'charge',
 `reference` VARCHAR(100) NOT NULL DEFAULT '',
 `related_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
 `amount` DECIMAL(20,6) NOT NULL DEFAULT 0.000000,
 `fee` DECIMAL(20,6) NOT NULL DEFAULT 0.000000,
 `currency` CHAR(3) NOT NULL DEFAULT 'USD',
 `status` VARCHAR(24) NOT NULL DEFAULT 'pending',
 `description` TEXT NULL,
 `metadata` LONGTEXT NULL,
 `created` DATETIME NULL,
 `modified` DATETIME NULL,
 `created_by` INT UNSIGNED NOT NULL DEFAULT 0,
 `modified_by` INT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY (`id`), KEY `idx_user` (`user_id`), KEY `idx_provider` (`provider`), KEY `idx_status` (`status`), KEY `idx_reference` (`reference`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__debel_virtual_cards` (
 `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
 `provider` VARCHAR(32) NOT NULL DEFAULT 'airwallex',
 `application_reference` VARCHAR(150) NOT NULL DEFAULT '',
 `card_type` VARCHAR(24) NOT NULL DEFAULT 'virtual',
 `currency` CHAR(3) NOT NULL DEFAULT 'USD',
 `status` VARCHAR(24) NOT NULL DEFAULT 'pending',
 `holder_name` VARCHAR(190) NOT NULL DEFAULT '',
 `masked_number` VARCHAR(32) NOT NULL DEFAULT '',
 `provider_card_id` VARCHAR(150) NOT NULL DEFAULT '',
 `application_data` LONGTEXT NULL,
 `provider_data` LONGTEXT NULL,
 `admin_note` TEXT NULL,
 `created` DATETIME NULL,
 `modified` DATETIME NULL,
 `modified_by` INT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY (`id`), KEY `idx_user` (`user_id`), KEY `idx_status` (`status`), KEY `idx_provider_ref` (`application_reference`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__debel_escrows` (
 `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 `project_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
 `buyer_id` INT UNSIGNED NOT NULL DEFAULT 0,
 `seller_id` INT UNSIGNED NOT NULL DEFAULT 0,
 `amount` DECIMAL(20,6) NOT NULL DEFAULT 0.000000,
 `currency` CHAR(3) NOT NULL DEFAULT 'USD',
 `status` VARCHAR(24) NOT NULL DEFAULT 'pending',
 `external_reference` VARCHAR(150) NOT NULL DEFAULT '',
 `description` TEXT NULL,
 `admin_note` TEXT NULL,
 `approved_by` INT UNSIGNED NOT NULL DEFAULT 0,
 `approved_at` DATETIME NULL,
 `created` DATETIME NULL,
 `modified` DATETIME NULL,
 PRIMARY KEY (`id`), KEY `idx_project` (`project_id`), KEY `idx_buyer` (`buyer_id`), KEY `idx_seller` (`seller_id`), KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__debel_recurrings` (
 `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
 `provider` VARCHAR(40) NOT NULL DEFAULT 'joombri',
 `external_subscription_id` VARCHAR(150) NOT NULL DEFAULT '',
 `reference` VARCHAR(100) NOT NULL DEFAULT '',
 `amount` DECIMAL(20,6) NOT NULL DEFAULT 0.000000,
 `currency` CHAR(3) NOT NULL DEFAULT 'USD',
 `interval_unit` VARCHAR(20) NOT NULL DEFAULT 'month',
 `interval_count` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
 `next_due` DATETIME NULL,
 `status` VARCHAR(24) NOT NULL DEFAULT 'active',
 `metadata` LONGTEXT NULL,
 `created` DATETIME NULL,
 `modified` DATETIME NULL,
 PRIMARY KEY (`id`), KEY `idx_user` (`user_id`), KEY `idx_status` (`status`), KEY `idx_due` (`next_due`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__debel_payment_methods` (
 `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
 `method_type` VARCHAR(40) NOT NULL DEFAULT '',
 `label` VARCHAR(150) NOT NULL DEFAULT '',
 `account_holder` VARCHAR(190) NOT NULL DEFAULT '',
 `account_last4` VARCHAR(4) NOT NULL DEFAULT '',
 `provider_token` VARCHAR(255) NOT NULL DEFAULT '',
 `details_encrypted` LONGTEXT NULL,
 `currency` CHAR(3) NOT NULL DEFAULT 'USD',
 `status` VARCHAR(24) NOT NULL DEFAULT 'pending',
 `admin_note` TEXT NULL,
 `created` DATETIME NULL,
 `modified` DATETIME NULL,
 `reviewed_by` INT UNSIGNED NOT NULL DEFAULT 0,
 `reviewed_at` DATETIME NULL,
 PRIMARY KEY (`id`), KEY `idx_user` (`user_id`), KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__debel_email_templates` (
 `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
 `event` VARCHAR(80) NOT NULL,
 `subject` VARCHAR(255) NOT NULL DEFAULT '',
 `body` MEDIUMTEXT NOT NULL,
 `enabled` TINYINT(1) NOT NULL DEFAULT 1,
 `created` DATETIME NULL,
 `modified` DATETIME NULL,
 `modified_by` INT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY (`id`), UNIQUE KEY `uniq_event` (`event`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__debel_financial_settings` (
 `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
 `setting_key` VARCHAR(100) NOT NULL,
 `setting_value` MEDIUMTEXT NULL,
 `setting_group` VARCHAR(40) NOT NULL DEFAULT 'general',
 `value_type` VARCHAR(20) NOT NULL DEFAULT 'text',
 `modified` DATETIME NULL,
 `modified_by` INT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY (`id`), UNIQUE KEY `uniq_setting_key` (`setting_key`), KEY `idx_group` (`setting_group`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__debel_financial_dashboard_daily` (
 `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 `report_date` DATE NOT NULL,
 `currency` CHAR(3) NOT NULL DEFAULT 'USD',
 `external_count` INT UNSIGNED NOT NULL DEFAULT 0,
 `external_volume` DECIMAL(20,6) NOT NULL DEFAULT 0.000000,
 `internal_count` INT UNSIGNED NOT NULL DEFAULT 0,
 `internal_volume` DECIMAL(20,6) NOT NULL DEFAULT 0.000000,
 `refund_volume` DECIMAL(20,6) NOT NULL DEFAULT 0.000000,
 `pending_count` INT UNSIGNED NOT NULL DEFAULT 0,
 `created` DATETIME NULL,
 PRIMARY KEY (`id`), UNIQUE KEY `uniq_day_currency` (`report_date`,`currency`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Initial, editable defaults. Secrets/API keys must be configured separately and stored encrypted.
INSERT IGNORE INTO `#__debel_financial_settings` (`setting_key`,`setting_value`,`setting_group`,`value_type`) VALUES
('default_currency','USD','general','text'),
('supported_currencies','USD','general','text'),
('minimum_deposit','1.00','balances','decimal'),
('minimum_withdrawal','5.00','withdrawals','decimal'),
('withdrawal_fee_fixed','0.00','withdrawals','decimal'),
('withdrawal_fee_percent','0.00','withdrawals','decimal'),
('allow_user_payment_methods','1','withdrawals','boolean'),
('require_admin_withdrawal_approval','1','withdrawals','boolean'),
('external_transaction_retention_days','365','transactions','integer'),
('internal_transaction_retention_days','365','transactions','integer'),
('dashboard_default_range','30','dashboard','integer'),
('email_notifications_enabled','1','notifications','boolean');


CREATE TABLE IF NOT EXISTS `#__debel_balance_ledger` (
 `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 `user_id` INT UNSIGNED NOT NULL,
 `currency` CHAR(3) NOT NULL DEFAULT 'USD',
 `transaction_scope` VARCHAR(24) NOT NULL,
 `transaction_id` BIGINT UNSIGNED NOT NULL,
 `entry_type` VARCHAR(24) NOT NULL,
 `amount_delta` DECIMAL(20,6) NOT NULL DEFAULT 0.000000,
 `balance_after` DECIMAL(20,6) NOT NULL DEFAULT 0.000000,
 `description` VARCHAR(255) NOT NULL DEFAULT '',
 `created` DATETIME NOT NULL,
 PRIMARY KEY (`id`), UNIQUE KEY `uniq_source_entry` (`transaction_scope`,`transaction_id`,`entry_type`), KEY `idx_user_currency` (`user_id`,`currency`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `#__debel_financial_settings` (`setting_key`,`setting_value`,`setting_group`,`value_type`) VALUES
('enable_gateway_securepay','1','providers','boolean'),
('enable_gateway_xendit','1','providers','boolean'),
('enable_gateway_airwallex','1','providers','boolean'),
('gateway_environment','sandbox','providers','text'),
('enable_joombri_wallet','1','integrations','boolean'),
('enable_eventbooking_wallet','1','integrations','boolean'),
('enable_osmembership_wallet','1','integrations','boolean'),
('deposit_fee_percent','0.00','fees','decimal'),
('deposit_fee_fixed','0.00','fees','decimal'),
('internal_transfer_fee_percent','0.00','fees','decimal'),
('allow_negative_balance','0','security','boolean'),
('withdrawal_manual_review','1','security','boolean'),
('max_withdrawal_per_request','0.00','withdrawals','decimal');
