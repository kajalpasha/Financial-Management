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
