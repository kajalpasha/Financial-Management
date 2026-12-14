-- Xendit payment request adapter and LiquidTrust connector boundary.
INSERT IGNORE INTO `#__debel_financial_settings` (`setting_key`,`setting_value`,`setting_group`,`value_type`) VALUES
('xendit_api_version','2024-11-11','xendit','text'),
('xendit_country','MY','xendit','text'),
('xendit_currency','MYR','xendit','text'),
('xendit_enabled','0','xendit','boolean'),
('liquidtrust_enabled','0','liquidtrust','boolean'),
('liquidtrust_integration_mode','disabled','liquidtrust','text');

-- Airwallex has been explicitly excluded from this build.
UPDATE `#__debel_financial_settings` SET `setting_value`='0' WHERE `setting_key`='enable_gateway_airwallex';
