-- Migration: 2026_12_03_000002_enable_search_categories_and_schema_hardening.sql
-- Purpose:
-- 1. Guarantee content_secondary_categories table exists across all environments
-- 2. Guarantee newsletter_subscriptions.subscriber_type accepts dynamic source values without truncation
-- 3. Enable Search and Categories (scoped dynamically to active public sections) while keeping Home referred to Image Prompts until enabled

CREATE TABLE IF NOT EXISTS `content_secondary_categories` (
  `id` int NOT NULL AUTO_INCREMENT,
  `content_id` bigint unsigned NOT NULL,
  `category_id` int NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `content_category` (`content_id`,`category_id`),
  KEY `idx_csc_category` (`category_id`),
  KEY `idx_csc_content` (`content_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `newsletter_subscriptions` MODIFY COLUMN `subscriber_type` VARCHAR(64) NOT NULL DEFAULT 'all';

UPDATE `feature_flags`
SET `is_enabled` = 1, `updated_at` = NOW()
WHERE `flag_key` IN ('enable_search', 'enable_categories', 'enable_prompts');
