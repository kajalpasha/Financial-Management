CREATE TABLE IF NOT EXISTS `#__debel_config` (
  `id` int UNSIGNED NOT NULL,
  `source` tinyint(1) DEFAULT '0',
  `profit` int DEFAULT '0',
  `modified_by` int DEFAULT '0',
  `modified_on` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_modified_by` (`modified_by`)
) DEFAULT COLLATE=utf8mb4_unicode_ci;

REPLACE INTO `#__debel_config` VALUES 
(1, 1, 10, 0, now()),
(2, 2, 10, 0, now()),
(3, 3, 10, 0, now());

CREATE TABLE IF NOT EXISTS `#__debel_debel` (
  `id` int UNSIGNED NOT NULL,
  `debel_admin` int DEFAULT '0',
  `use_default` tinyint(1) NOT NULL DEFAULT '1',
  `modified_by` int DEFAULT '0',
  `modified_on` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) DEFAULT COLLATE=utf8mb4_unicode_ci;

REPLACE INTO `#__debel_debel` VALUES 
(1, 0, 1, 0, now());

CREATE TABLE IF NOT EXISTS `#__debel_catrate` (
  `id` int UNSIGNED NOT NULL,
  `profit` int DEFAULT '0',
  `modified_by` int DEFAULT '0',
  `modified_on` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) DEFAULT COLLATE=utf8mb4_unicode_ci;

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
 `currency` CHAR(3) NOT NULL DEFAULT 'MYR',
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
 `currency` CHAR(3) NOT NULL DEFAULT 'MYR',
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
 `currency` CHAR(3) NOT NULL DEFAULT 'MYR',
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
 `currency` CHAR(3) NOT NULL DEFAULT 'MYR',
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
 `currency` CHAR(3) NOT NULL DEFAULT 'MYR',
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
 `currency` CHAR(3) NOT NULL DEFAULT 'MYR',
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
 `currency` CHAR(3) NOT NULL DEFAULT 'MYR',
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
 `currency` CHAR(3) NOT NULL DEFAULT 'MYR',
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
('default_currency','MYR','general','text'),
('supported_currencies','MYR','general','text'),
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
 `currency` CHAR(3) NOT NULL DEFAULT 'MYR',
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
-- Financial dashboard, Didit identity checks and notification event log for com_debel 5.2.0
CREATE TABLE IF NOT EXISTS `#__debel_financial_email_log` (
 `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 `event` VARCHAR(100) NOT NULL DEFAULT '',
 `provider` VARCHAR(40) NOT NULL DEFAULT '',
 `transaction_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
 `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
 `recipient` VARCHAR(255) NOT NULL DEFAULT '',
 `subject` VARCHAR(255) NOT NULL DEFAULT '',
 `status` VARCHAR(24) NOT NULL DEFAULT 'queued',
 `provider_message_id` VARCHAR(190) NOT NULL DEFAULT '',
 `sent_at` DATETIME NULL,
 `opened_at` DATETIME NULL,
 `metadata` LONGTEXT NULL,
 `created` DATETIME NULL,
 PRIMARY KEY (`id`), KEY `idx_event` (`event`), KEY `idx_status` (`status`), KEY `idx_sent_at` (`sent_at`), KEY `idx_transaction` (`transaction_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__debel_identity_verifications` (
 `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
 `provider` VARCHAR(32) NOT NULL DEFAULT 'didit',
 `session_id` VARCHAR(150) NOT NULL DEFAULT '',
 `reference` VARCHAR(150) NOT NULL DEFAULT '',
 `status` VARCHAR(24) NOT NULL DEFAULT 'pending',
 `decision` VARCHAR(40) NOT NULL DEFAULT '',
 `verification_data` LONGTEXT NULL,
 `created` DATETIME NULL,
 `modified` DATETIME NULL,
 PRIMARY KEY (`id`), UNIQUE KEY `uniq_provider_session` (`provider`,`session_id`), KEY `idx_user` (`user_id`), KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `#__debel_financial_settings` (`setting_key`,`setting_value`,`setting_group`,`value_type`) VALUES
('enable_gateway_didit','1','providers','boolean'),
('enable_escrow_liquidtrust','1','providers','boolean'),
('email_open_tracking_enabled','0','notifications','boolean'),
('email_click_tracking_enabled','0','notifications','boolean'),
('dashboard_default_range','30','dashboard','integer');

INSERT IGNORE INTO `#__debel_email_templates` (`event`,`subject`,`body`,`enabled`,`created`) VALUES
('payment.pending','Payment pending: {{order_number}}','<p>Hello {{customer_name}},</p><p>Your payment of {{amount}} {{currency}} is pending.</p><p>Reference: {{order_number}}</p><p><a href="{{status_url}}">View payment status</a></p>',1,NOW()),
('payment.succeeded','Payment received: {{order_number}}','<p>Hello {{customer_name}},</p><p>We received your payment of {{amount}} {{currency}}.</p><p>Transaction: {{transaction_id}} · {{gateway_name}}</p><p><a href="{{receipt_url}}">View receipt</a></p>',1,NOW()),
('payment.failed','Payment failed: {{order_number}}','<p>Hello {{customer_name}},</p><p>Your payment of {{amount}} {{currency}} could not be completed.</p><p><a href="{{retry_url}}">Try again</a></p>',1,NOW()),
('payment.cancelled','Payment cancelled: {{order_number}}','<p>Hello {{customer_name}},</p><p>Your payment {{order_number}} was cancelled.</p>',1,NOW()),
('payment.refunded','Payment refunded: {{order_number}}','<p>Hello {{customer_name}},</p><p>{{refunded_amount}} {{currency}} has been refunded. Reason: {{refund_reason}}</p>',1,NOW()),
('refund.succeeded','Refund completed: {{refund_id}}','<p>Hello {{customer_name}},</p><p>Your refund of {{refunded_amount}} {{currency}} is complete.</p>',1,NOW()),
('refund.failed','Refund update: {{refund_id}}','<p>Hello {{customer_name}},</p><p>We could not complete your refund. Current status: {{status}}.</p>',1,NOW()),
('withdrawal.requested','Withdrawal request received: {{withdrawal_id}}','<p>Hello {{customer_name}},</p><p>Your withdrawal request for {{amount}} {{currency}} has been received.</p>',1,NOW()),
('withdrawal.approved','Withdrawal approved: {{withdrawal_id}}','<p>Hello {{customer_name}},</p><p>Your withdrawal request for {{amount}} {{currency}} has been approved.</p>',1,NOW()),
('withdrawal.rejected','Withdrawal update: {{withdrawal_id}}','<p>Hello {{customer_name}},</p><p>Your withdrawal request status is {{status}}.</p>',1,NOW()),
('withdrawal.paid','Withdrawal sent: {{withdrawal_id}}','<p>Hello {{customer_name}},</p><p>Your withdrawal of {{amount}} {{currency}} has been sent to {{payment_method}}.</p>',1,NOW()),
('escrow.created','Escrow created: {{escrow_id}}','<p>Hello {{customer_name}},</p><p>An escrow for project {{project_title}} has been created for {{amount}} {{currency}}.</p>',1,NOW()),
('escrow.approved','Escrow approved: {{escrow_id}}','<p>Hello {{customer_name}},</p><p>Escrow {{escrow_id}} has been approved.</p>',1,NOW()),
('escrow.released','Escrow released: {{escrow_id}}','<p>Hello {{customer_name}},</p><p>Escrow {{escrow_id}} has been released. Status: {{escrow_release_status}}.</p>',1,NOW()),
('escrow.disputed','Escrow dispute: {{escrow_id}}','<p>Hello {{customer_name}},</p><p>Escrow {{escrow_id}} is now under review.</p>',1,NOW()),
('identity.verification.started','Identity verification started','<p>Hello {{customer_name}},</p><p>Your identity verification is in progress. Reference: {{verification_session_id}}.</p>',1,NOW()),
('identity.verification.completed','Identity verification update','<p>Hello {{customer_name}},</p><p>Your identity verification status is {{verification_status}}.</p>',1,NOW()),
('identity.verification.approved','Identity verification approved','<p>Hello {{customer_name}},</p><p>Your identity verification has been approved.</p>',1,NOW()),
('identity.verification.declined','Identity verification update','<p>Hello {{customer_name}},</p><p>Your identity verification status is {{verification_status}}. Please contact support if you need help.</p>',1,NOW()),
('recurring.payment.succeeded','Recurring payment received','<p>Hello {{customer_name}},</p><p>Your recurring payment of {{amount}} {{currency}} was successful.</p><p>Next due: {{next_due}}</p>',1,NOW()),
('recurring.payment.failed','Recurring payment failed','<p>Hello {{customer_name}},</p><p>Your recurring payment of {{amount}} {{currency}} failed. <a href="{{retry_url}}">Update payment</a>.</p>',1,NOW()),
('card.application.received','Virtual card application received','<p>Hello {{customer_name}},</p><p>Your virtual card application has been received and is under review.</p>',1,NOW()),
('card.application.approved','Virtual card application approved','<p>Hello {{customer_name}},</p><p>Your virtual card application has been approved.</p>',1,NOW()),
('card.application.rejected','Virtual card application update','<p>Hello {{customer_name}},</p><p>Your virtual card application status is {{status}}.</p>',1,NOW()),
('balance.credited','Your balance was credited','<p>Hello {{customer_name}},</p><p>{{amount}} {{currency}} has been added to your balance.</p>',1,NOW()),
('balance.debited','Your balance was debited','<p>Hello {{customer_name}},</p><p>{{amount}} {{currency}} has been deducted from your balance.</p>',1,NOW());
-- SecurePay Malaysia API v1 integration settings for com_debel 5.3.0.
-- Credentials are intentionally not stored in the database by this migration.
INSERT IGNORE INTO `#__debel_financial_settings` (`setting_key`,`setting_value`,`setting_group`,`value_type`) VALUES
('securepay_api_version','v1','securepay','text'),
('securepay_currency','MYR','securepay','text'),
('securepay_callback_enabled','1','securepay','boolean'),
('securepay_require_verified_callback','1','securepay','boolean');

-- Xendit / LiquidTrust provider configuration defaults (v5.4.0)
INSERT IGNORE INTO `#__debel_financial_settings` (`setting_key`,`setting_value`,`setting_group`,`value_type`) VALUES
('xendit_api_version','2024-11-11','xendit','text'),
('xendit_country','MY','xendit','text'),
('xendit_currency','MYR','xendit','text'),
('xendit_enabled','0','xendit','boolean'),
('liquidtrust_enabled','0','liquidtrust','boolean'),
('liquidtrust_integration_mode','disabled','liquidtrust','text');

UPDATE `#__debel_financial_settings` SET `setting_value`='0' WHERE `setting_key`='enable_gateway_airwallex';


-- Additional lookup and filtering indexes (same set as update 5.5.0).
ALTER TABLE `#__debel_config` ADD INDEX `idx_source` (`source`);
ALTER TABLE `#__debel_config` ADD INDEX `idx_modified_on` (`modified_on`);
ALTER TABLE `#__debel_debel` ADD INDEX `idx_debel_admin` (`debel_admin`);
ALTER TABLE `#__debel_debel` ADD INDEX `idx_modified_by` (`modified_by`);
ALTER TABLE `#__debel_catrate` ADD INDEX `idx_modified_by` (`modified_by`);
ALTER TABLE `#__debel_catrate` ADD INDEX `idx_modified_on` (`modified_on`);
ALTER TABLE `#__debel_financial_transactions` ADD INDEX `idx_user_created` (`user_id`, `created`);
ALTER TABLE `#__debel_financial_transactions` ADD INDEX `idx_status_created` (`status`, `created`);
ALTER TABLE `#__debel_financial_transactions` ADD INDEX `idx_gateway_reference` (`gateway`, `gateway_reference`);
ALTER TABLE `#__debel_financial_transactions` ADD INDEX `idx_parent` (`parent_id`);
ALTER TABLE `#__debel_financial_balances` ADD INDEX `idx_currency` (`currency`);
ALTER TABLE `#__debel_internal_transactions` ADD INDEX `idx_user_created` (`user_id`, `created`);
ALTER TABLE `#__debel_internal_transactions` ADD INDEX `idx_status_created` (`status`, `created`);
ALTER TABLE `#__debel_internal_transactions` ADD INDEX `idx_provider_reference` (`provider`, `reference`);
ALTER TABLE `#__debel_internal_transactions` ADD INDEX `idx_related` (`related_id`);
ALTER TABLE `#__debel_virtual_cards` ADD INDEX `idx_user_status` (`user_id`, `status`);
ALTER TABLE `#__debel_virtual_cards` ADD INDEX `idx_provider_card` (`provider`, `provider_card_id`);
ALTER TABLE `#__debel_escrows` ADD INDEX `idx_buyer_status` (`buyer_id`, `status`);
ALTER TABLE `#__debel_escrows` ADD INDEX `idx_seller_status` (`seller_id`, `status`);
ALTER TABLE `#__debel_escrows` ADD INDEX `idx_external_reference` (`external_reference`);
ALTER TABLE `#__debel_recurrings` ADD INDEX `idx_user_status` (`user_id`, `status`);
ALTER TABLE `#__debel_recurrings` ADD INDEX `idx_provider_subscription` (`provider`, `external_subscription_id`);
ALTER TABLE `#__debel_recurrings` ADD INDEX `idx_status_due` (`status`, `next_due`);
ALTER TABLE `#__debel_payment_methods` ADD INDEX `idx_user_status` (`user_id`, `status`);
ALTER TABLE `#__debel_payment_methods` ADD INDEX `idx_reviewed_by` (`reviewed_by`);
ALTER TABLE `#__debel_email_templates` ADD INDEX `idx_enabled` (`enabled`);
ALTER TABLE `#__debel_financial_settings` ADD INDEX `idx_group_key` (`setting_group`, `setting_key`);
ALTER TABLE `#__debel_financial_dashboard_daily` ADD INDEX `idx_currency_date` (`currency`, `report_date`);
ALTER TABLE `#__debel_balance_ledger` ADD INDEX `idx_user_created` (`user_id`, `created`);
ALTER TABLE `#__debel_balance_ledger` ADD INDEX `idx_transaction` (`transaction_scope`, `transaction_id`);
ALTER TABLE `#__debel_financial_email_log` ADD INDEX `idx_user_created` (`user_id`, `created`);
ALTER TABLE `#__debel_financial_email_log` ADD INDEX `idx_status_created` (`status`, `created`);
ALTER TABLE `#__debel_financial_email_log` ADD INDEX `idx_provider_message` (`provider_message_id`);
ALTER TABLE `#__debel_identity_verifications` ADD INDEX `idx_user_created` (`user_id`, `created`);
ALTER TABLE `#__debel_identity_verifications` ADD INDEX `idx_reference` (`reference`);

CREATE TABLE IF NOT EXISTS `#__debel_refund_requests` (
 `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 `user_id` INT UNSIGNED NOT NULL,
 `internal_transaction_id` BIGINT UNSIGNED NOT NULL,
 `purchase_reference` VARCHAR(100) NOT NULL DEFAULT '',
 `amount` DECIMAL(20,6) NOT NULL DEFAULT 0.000000,
 `currency` CHAR(3) NOT NULL DEFAULT 'MYR',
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
