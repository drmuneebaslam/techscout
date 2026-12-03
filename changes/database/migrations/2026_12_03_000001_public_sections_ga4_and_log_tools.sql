-- Migration: 2026_12_03_000001_public_sections_ga4_and_log_tools.sql
-- Purpose:
-- 1. Add missing is_main_visit & parent_log_id columns to visitor_logs (fixes recurring SQLSTATE[42S22] error flood)
-- 2. Register granular public section visibility flags in feature_flags (Prompts active by default, all other public sections set to Coming Soon until enabled in Admin)
-- 3. Seed Coming Soon messaging and Google Analytics 4 (GA4) configuration settings

-- 1. Ensure visitor_logs has is_main_visit & parent_log_id columns
ALTER TABLE `visitor_logs` ADD COLUMN `is_main_visit` TINYINT(1) NOT NULL DEFAULT 1 AFTER `os`;
ALTER TABLE `visitor_logs` ADD COLUMN `parent_log_id` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `is_main_visit`;
ALTER TABLE `visitor_logs` ADD INDEX `idx_vl_main_visit` (`is_main_visit`);

-- 2. Register / synchronize public section visibility feature flags
INSERT INTO `feature_flags` (`flag_key`, `name`, `description`, `category`, `is_enabled`, `updated_at`)
VALUES
  ('enable_prompts', 'Prompts Library (Text & Image)', 'Public AI Prompt Library including Text Prompts (default) and AI Image Prompts Gallery.', 'modules', 1, NOW()),
  ('enable_home', 'Homepage Hub (/)', 'Main TechScout public landing hub. When disabled, visitors see the Coming Soon page with a direct Go to Prompts button.', 'modules', 0, NOW()),
  ('enable_articles', 'Technical Articles & Blog', 'Public technical articles, tutorials, trending reads, and editorial tags (/blog, /articles, /article/*).', 'modules', 0, NOW()),
  ('enable_ai_tools', 'AI Tools Directory', 'Benchmarked AI tools radar, pricing filters, and tool review pages (/tools).', 'modules', 0, NOW()),
  ('enable_gpts', 'Custom GPTs Directory', 'Curated Custom GPT agents directory and listings (/gpts).', 'modules', 0, NOW()),
  ('enable_challenges', 'Creator Challenges & Campaigns', 'Developer hackathons, campaigns, submissions, and voting (/campaigns).', 'modules', 0, NOW()),
  ('enable_jobs', 'Tech Jobs & Bounties Board', 'Public tech jobs board and job application portal (/jobs).', 'modules', 0, NOW()),
  ('enable_categories', 'Global Categories Explorer', 'Platform-wide category and topic explorer pages (/categories, /category/*, /topics).', 'modules', 0, NOW()),
  ('enable_search', 'Global Multi-Module Search', 'Cross-module global search page (/search). Prompt library internal search remains active.', 'modules', 0, NOW()),
  ('enable_authors_public', 'Public Author Profiles & Applications', 'Public creator profiles and author application portal (/author/*, /profile/*, /u/*).', 'modules', 0, NOW()),
  ('enable_sponsor', 'Sponsor & Advertise Portal', 'Public sponsorship packages and advertiser submission pages (/sponsor, /advertise).', 'modules', 0, NOW()),
  ('enable_support_help', 'Help Center, Support & About Pages', 'Public Help Center, Support Desk, Contact, About, and Editorial info pages (/help, /support, /contact, /about).', 'modules', 0, NOW())
ON DUPLICATE KEY UPDATE
  `name` = VALUES(`name`),
  `description` = VALUES(`description`),
  `category` = VALUES(`category`),
  `is_enabled` = IF(`flag_key` = 'enable_prompts', 1, 0),
  `updated_at` = NOW();

-- 3. Seed Coming Soon & Google Analytics 4 (GA4) settings (non-destructive)
INSERT INTO `site_settings` (`key_name`, `key_value`, `updated_at`)
VALUES
  ('coming_soon_headline', 'This Section Is Launching Soon', NOW()),
  ('coming_soon_message', 'We are putting the finishing touches on this section to deliver an extraordinary experience. Meanwhile, explore our live AI Prompt Library featuring curated Text Prompts and Visual Image Prompts!', NOW()),
  ('coming_soon_eta', 'Rolling Out Soon', NOW()),
  ('coming_soon_show_nav_badges', '1', NOW()),
  ('analytics_ga4_id', '', NOW()),
  ('analytics_ga4_enabled', '1', NOW()),
  ('analytics_ga4_exclude_admins', '1', NOW()),
  ('analytics_ga4_track_events', '1', NOW()),
  ('analytics_anonymize_ips', '1', NOW()),
  ('error_log_retention_days', '30', NOW())
ON DUPLICATE KEY UPDATE `key_name` = `key_name`;
