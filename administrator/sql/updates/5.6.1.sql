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
