-- SecurePay Malaysia API v1 integration settings for com_debel 5.3.0.
-- Credentials are intentionally not stored in the database by this migration.
INSERT IGNORE INTO `#__debel_financial_settings` (`setting_key`,`setting_value`,`setting_group`,`value_type`) VALUES
('securepay_api_version','v1','securepay','text'),
('securepay_currency','MYR','securepay','text'),
('securepay_callback_enabled','1','securepay','boolean'),
('securepay_require_verified_callback','1','securepay','boolean');
