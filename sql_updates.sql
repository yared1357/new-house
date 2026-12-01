-- 1. Create Users Table
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `fullname` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL UNIQUE,
  `email` varchar(100) NOT NULL UNIQUE,
  `phone` varchar(20) DEFAULT NULL UNIQUE,
  `password` varchar(255) NOT NULL,
  `status` enum('active', 'banned') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- For existing installations, add the phone column if it is missing.
ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `phone` varchar(20) DEFAULT NULL;

-- Set the existing super-admin account's phone number for phone-based login.
UPDATE `admins` SET `phone` = '0926862255' WHERE `id` = 1;

-- Admin account management. Run these once on an existing database.
ALTER TABLE `admins`
  ADD COLUMN `role` enum('super_admin','admin') NOT NULL DEFAULT 'admin',
  ADD COLUMN `is_active` tinyint(1) NOT NULL DEFAULT 1,
  ADD COLUMN `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  ADD UNIQUE KEY `admins_phone_unique` (`phone`),
  ADD UNIQUE KEY `admins_username_unique` (`username`);

UPDATE `admins`
SET `role` = 'super_admin', `is_active` = 1, `phone` = '0926862255'
WHERE `id` = 1;

-- Website branding settings for existing installations.
CREATE TABLE IF NOT EXISTS `site_settings` (
  `id` tinyint(1) NOT NULL DEFAULT 1,
  `site_name` varchar(80) NOT NULL DEFAULT 'LuxeEstate',
  `logo_path` varchar(255) DEFAULT NULL,
  `header_background` char(7) NOT NULL DEFAULT '#ffffff',
  `header_text` char(7) NOT NULL DEFAULT '#111827',
  `footer_background` char(7) NOT NULL DEFAULT '#111827',
  `footer_text` char(7) NOT NULL DEFAULT '#d1d5db',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add public footer contact fields to an existing site_settings table.
ALTER TABLE `site_settings`
  ADD COLUMN IF NOT EXISTS `office_address` varchar(255) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS `facebook_url` varchar(255) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS `instagram_url` varchar(255) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS `x_url` varchar(255) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS `linkedin_url` varchar(255) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS `youtube_url` varchar(255) NOT NULL DEFAULT '';

-- Separate editable social profile records.
CREATE TABLE IF NOT EXISTS `social_links` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `platform` varchar(80) NOT NULL,
  `url` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Manage multiple public office addresses independently.
CREATE TABLE IF NOT EXISTS `office_addresses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `label` varchar(100) NOT NULL DEFAULT 'Office',
  `address` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Manage multiple public contact phone numbers independently.
CREATE TABLE IF NOT EXISTS `phone_numbers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `label` varchar(100) NOT NULL DEFAULT '',
  `phone` varchar(24) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `phone_numbers_phone_unique` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `office_addresses` (`label`, `address`)
SELECT 'Office', settings.`office_address`
FROM `site_settings` settings
LEFT JOIN `office_addresses` existing ON existing.`address` = settings.`office_address`
WHERE settings.`office_address` <> '' AND existing.`id` IS NULL;

UPDATE `site_settings` SET `office_address` = '' WHERE `office_address` <> '';

INSERT INTO `social_links` (`platform`, `url`)
SELECT legacy.`platform`, legacy.`url`
FROM (
  SELECT 'Facebook' AS `platform`, `facebook_url` AS `url` FROM `site_settings` WHERE `facebook_url` <> ''
  UNION ALL
  SELECT 'Instagram', `instagram_url` FROM `site_settings` WHERE `instagram_url` <> ''
  UNION ALL
  SELECT 'X', `x_url` FROM `site_settings` WHERE `x_url` <> ''
  UNION ALL
  SELECT 'LinkedIn', `linkedin_url` FROM `site_settings` WHERE `linkedin_url` <> ''
  UNION ALL
  SELECT 'YouTube', `youtube_url` FROM `site_settings` WHERE `youtube_url` <> ''
) AS legacy
LEFT JOIN `social_links` existing
  ON existing.`platform` = legacy.`platform` AND existing.`url` = legacy.`url`
WHERE existing.`id` IS NULL;

-- 2. Update Properties Table to link to Users
-- We verify if the column exists first (Standard SQL doesn't have IF NOT EXISTS for columns easily, so this is a direct ADD)
-- If you get an error that column exists, ignore it.
ALTER TABLE `properties` ADD COLUMN `user_id` int(11) DEFAULT NULL;
ALTER TABLE `properties` ADD CONSTRAINT `fk_property_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE;

-- 3. Update Properties to have a moderation status if needed (Optional, but good for "Deactivate properties")
-- Using existing 'is_active' is fine, but we might want 'admin_status' vs 'user_status'. 
-- For now, we will use 'is_active'. 
