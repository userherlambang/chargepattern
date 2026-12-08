-- ChargePattern Database Schema
-- EV Charging Station & Infrastructure Analytics

CREATE DATABASE IF NOT EXISTS `chargepattern`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `chargepattern`;

CREATE TABLE IF NOT EXISTS `stations` (
  `station_id` INT NOT NULL,
  `location_name` VARCHAR(255) NOT NULL,
  `address` TEXT,
  `provider_type` VARCHAR(100) DEFAULT '',
  `operator_brand` VARCHAR(100) DEFAULT '',
  `location_type` VARCHAR(120) DEFAULT '',
  `location_group` VARCHAR(120) DEFAULT '',
  `province_name` VARCHAR(100) DEFAULT '',
  `bps_province_code` VARCHAR(16) DEFAULT '',
  `regency_city_raw` VARCHAR(120) DEFAULT '',
  `regency_city_clean` VARCHAR(120) DEFAULT '',
  `admin_level` VARCHAR(50) DEFAULT '',
  `bps_regency_code` VARCHAR(16) DEFAULT '',
  `latitude` DECIMAL(10,7) DEFAULT NULL,
  `longitude` DECIMAL(10,7) DEFAULT NULL,
  `station_power_kW` DECIMAL(10,2) DEFAULT 0.00,
  `station_power_tier` VARCHAR(80) DEFAULT '',
  `type_charge_source` VARCHAR(50) DEFAULT '',
  `n_chargerboxes` INT DEFAULT 0,
  `total_chargers` INT DEFAULT 0,
  `total_connectors` INT DEFAULT 0,
  `max_box_power_kW` DECIMAL(10,2) DEFAULT 0.00,
  `box_types` VARCHAR(120) DEFAULT '',
  `status_active` TINYINT(1) DEFAULT 1,
  `colocation_cluster_id` INT DEFAULT NULL,
  `colocation_cluster_size` INT DEFAULT 1,
  `quality_flags` VARCHAR(150) DEFAULT '',
  `merged_from_station_ids` TEXT,
  `n_merged` INT DEFAULT 1,
  `nearest_road_km` DECIMAL(10,2) DEFAULT 0.00,
  `nearest_road_station_id` INT DEFAULT NULL,
  `nearest_road_station_name` VARCHAR(255) DEFAULT '',
  `stations_within_1km` INT DEFAULT 0,
  `stations_within_1km_names` MEDIUMTEXT,
  `stations_within_1km_ids` TEXT,
  `stations_within_3km` INT DEFAULT 0,
  `stations_within_3km_names` MEDIUMTEXT,
  `stations_within_3km_ids` TEXT,
  `stations_within_5km` INT DEFAULT 0,
  `stations_within_5km_names` MEDIUMTEXT,
  `stations_within_5km_ids` TEXT,
  `local_density_1km` DECIMAL(10,2) DEFAULT 0.00,
  `local_density_3km` DECIMAL(10,2) DEFAULT 0.00,
  `local_density_5km` DECIMAL(10,2) DEFAULT 0.00,
  PRIMARY KEY (`station_id`),
  INDEX `idx_province` (`province_name`),
  INDEX `idx_city` (`regency_city_clean`),
  INDEX `idx_provider` (`provider_type`),
  INDEX `idx_brand` (`operator_brand`),
  INDEX `idx_power_tier` (`station_power_tier`),
  INDEX `idx_location_group` (`location_group`),
  INDEX `idx_power_kw` (`station_power_kW`),
  INDEX `idx_coords` (`latitude`, `longitude`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `favorit` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_token` VARCHAR(64) NOT NULL,
  `station_id` INT NOT NULL,
  `catatan` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_station` (`user_token`, `station_id`),
  INDEX `idx_user_token` (`user_token`),
  CONSTRAINT `fk_favorit_station`
    FOREIGN KEY (`station_id`) REFERENCES `stations` (`station_id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `apriori_frequent_itemsets` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `itemset` VARCHAR(500) NOT NULL,
  `items_json` TEXT NOT NULL,
  `item_count` INT NOT NULL,
  `support_count` INT NOT NULL,
  `support` DECIMAL(8,5) NOT NULL,
  PRIMARY KEY (`id`),
  INDEX `idx_item_count` (`item_count`),
  INDEX `idx_support` (`support`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `apriori_rules` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `antecedents` VARCHAR(500) NOT NULL,
  `consequents` VARCHAR(500) NOT NULL,
  `antecedent_support` DECIMAL(8,5) NOT NULL,
  `consequent_support` DECIMAL(8,5) NOT NULL,
  `support` DECIMAL(8,5) NOT NULL,
  `confidence` DECIMAL(8,5) NOT NULL,
  `lift` DECIMAL(8,5) NOT NULL,
  `leverage` DECIMAL(8,5) DEFAULT 0.00000,
  `conviction` DECIMAL(10,5) DEFAULT 0.00000,
  PRIMARY KEY (`id`),
  INDEX `idx_lift` (`lift`),
  INDEX `idx_support` (`support`),
  INDEX `idx_confidence` (`confidence`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `apriori_meta` (
  `id` INT NOT NULL,
  `total_transactions` INT NOT NULL,
  `min_support` DECIMAL(6,4) NOT NULL,
  `min_confidence` DECIMAL(6,4) NOT NULL,
  `min_lift` DECIMAL(6,4) NOT NULL,
  `generated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
