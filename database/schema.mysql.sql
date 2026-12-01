-- Thai Lottery Statistics & Randomizer Schema (MySQL / MariaDB)
-- Supports 5, 10, 20+ years of historical Thai Government Lottery draws
-- Handles historical rule change: prior to 2015-09-01 there were 4 bottom_3 prizes and 0 front_3 prizes.

CREATE DATABASE IF NOT EXISTS `thai_lottery`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `thai_lottery`;

CREATE TABLE IF NOT EXISTS `draws` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `draw_date` DATE NOT NULL,
  `draw_year` SMALLINT UNSIGNED NOT NULL,
  `draw_month` TINYINT UNSIGNED NOT NULL,
  `draw_day` TINYINT UNSIGNED NOT NULL,
  `first_prize` CHAR(6) NOT NULL,
  `is_sample` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_draws_date` (`draw_date`),
  KEY `idx_draws_year` (`draw_year`),
  KEY `idx_draws_month_day` (`draw_month`, `draw_day`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `draw_numbers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `draw_id` INT UNSIGNED NOT NULL,
  `draw_date` DATE NOT NULL,
  `digit_length` TINYINT UNSIGNED NOT NULL COMMENT '2 or 3',
  `prize_type` ENUM('top_2', 'bottom_2', 'top_3', 'front_3', 'bottom_3') NOT NULL,
  `prize_slot` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Slot index for multi-award prizes (1..4)',
  `number_value` VARCHAR(3) NOT NULL COMMENT 'Zero-padded string e.g. 05, 007',
  `sorted_digits` VARCHAR(3) NOT NULL COMMENT 'Ascending sorted digits for permutation/toad stats',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_draw_prize_slot` (`draw_id`, `prize_type`, `prize_slot`),
  KEY `idx_stats_exact` (`digit_length`, `prize_type`, `draw_date`, `number_value`),
  KEY `idx_stats_sorted` (`digit_length`, `prize_type`, `draw_date`, `sorted_digits`),
  KEY `idx_stats_all_exact` (`digit_length`, `draw_date`, `number_value`),
  KEY `idx_stats_all_sorted` (`digit_length`, `draw_date`, `sorted_digits`),
  CONSTRAINT `fk_draw_numbers_draw` FOREIGN KEY (`draw_id`) REFERENCES `draws` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
