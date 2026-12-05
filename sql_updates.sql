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
  `header_background` char(7) NOT NULL DEFAULT '#212450',
  `header_text` char(7) NOT NULL DEFAULT '#ffffff',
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

-- Editable homepage About section.
ALTER TABLE `site_settings`
  ADD COLUMN IF NOT EXISTS `about_title` varchar(160) NOT NULL DEFAULT 'A Better Way to Find Your Next Home',
  ADD COLUMN IF NOT EXISTS `about_content` text DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `about_image` varchar(255) DEFAULT 'assets/images/house.jpg';

ALTER TABLE `site_settings`
  ADD COLUMN IF NOT EXISTS `about_title_color` char(7) NOT NULL DEFAULT '#111827',
  ADD COLUMN IF NOT EXISTS `about_content_color` char(7) NOT NULL DEFAULT '#111827',
  ADD COLUMN IF NOT EXISTS `about_alignment` enum('left','center','right','justify') NOT NULL DEFAULT 'left';

ALTER TABLE `site_settings`
  MODIFY COLUMN `about_alignment` enum('left','center','right','justify') NOT NULL DEFAULT 'left';

ALTER TABLE `site_settings`
  ADD COLUMN IF NOT EXISTS `about_title_font` enum('outfit','arial','georgia','verdana','mono','sans','serif') NOT NULL DEFAULT 'serif',
  ADD COLUMN IF NOT EXISTS `about_content_font` enum('outfit','arial','georgia','verdana','mono','sans','serif') NOT NULL DEFAULT 'sans',
  ADD COLUMN IF NOT EXISTS `about_title_size` tinyint unsigned NOT NULL DEFAULT 36,
  ADD COLUMN IF NOT EXISTS `about_content_size` tinyint unsigned NOT NULL DEFAULT 16,
  ADD COLUMN IF NOT EXISTS `about_title_bold` tinyint(1) NOT NULL DEFAULT 1,
  ADD COLUMN IF NOT EXISTS `about_title_italic` tinyint(1) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS `about_content_bold` tinyint(1) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS `about_content_italic` tinyint(1) NOT NULL DEFAULT 0;

ALTER TABLE `site_settings`
  ADD COLUMN IF NOT EXISTS `about_vision` text DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `about_mission` text DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `about_values` text DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `about_ceo_name` varchar(160) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `about_ceo_title` varchar(160) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `about_ceo_bio` text DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `about_ceo_image` varchar(255) DEFAULT NULL;

-- Flexible About cards and repeatable leadership profiles.
CREATE TABLE IF NOT EXISTS `about_info_cards` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(160) NOT NULL,
  `content` text NOT NULL,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Multiple images for the homepage About section; preserve its current image.
CREATE TABLE IF NOT EXISTS `about_images` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `image_path` varchar(255) NOT NULL,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_about_images_path` (`image_path`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `about_images` (`image_path`, `sort_order`)
SELECT `about_image`, 0
FROM `site_settings`
WHERE `id` = 1 AND `about_image` IS NOT NULL AND TRIM(`about_image`) <> '';

CREATE TABLE IF NOT EXISTS `about_leadership` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(160) NOT NULL DEFAULT '',
  `title` varchar(160) NOT NULL DEFAULT '',
  `bio` text DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `image_side` varchar(5) NOT NULL DEFAULT 'left',
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE `about_leadership`
  ADD COLUMN IF NOT EXISTS `image_side` varchar(5) NOT NULL DEFAULT 'left';

INSERT INTO `about_info_cards` (`title`, `content`, `sort_order`)
SELECT legacy.`title`, legacy.`content`, legacy.`sort_order`
FROM (
  SELECT 'Vision' AS `title`, `about_vision` AS `content`, 0 AS `sort_order` FROM `site_settings` WHERE `id` = 1
  UNION ALL
  SELECT 'Mission', `about_mission`, 1 FROM `site_settings` WHERE `id` = 1
  UNION ALL
  SELECT 'Values', `about_values`, 2 FROM `site_settings` WHERE `id` = 1
) AS legacy
WHERE legacy.`content` IS NOT NULL AND TRIM(legacy.`content`) <> ''
  AND NOT EXISTS (
    SELECT 1 FROM `about_info_cards` existing
    WHERE existing.`title` = legacy.`title` AND existing.`content` = legacy.`content`
  );

INSERT INTO `about_leadership` (`name`, `title`, `bio`, `image_path`, `sort_order`)
SELECT COALESCE(`about_ceo_name`, ''), COALESCE(`about_ceo_title`, ''),
       `about_ceo_bio`, `about_ceo_image`, 0
FROM `site_settings`
WHERE `id` = 1
  AND (COALESCE(`about_ceo_name`, '') <> '' OR COALESCE(`about_ceo_title`, '') <> ''
       OR COALESCE(`about_ceo_bio`, '') <> '' OR COALESCE(`about_ceo_image`, '') <> '')
  AND NOT EXISTS (
    SELECT 1 FROM `about_leadership` existing
    WHERE existing.`name` = COALESCE(`site_settings`.`about_ceo_name`, '')
      AND existing.`title` = COALESCE(`site_settings`.`about_ceo_title`, '')
      AND existing.`bio` <=> `site_settings`.`about_ceo_bio`
      AND existing.`image_path` <=> `site_settings`.`about_ceo_image`
  );

UPDATE `site_settings`
SET `about_vision` = NULL, `about_mission` = NULL, `about_values` = NULL,
    `about_ceo_name` = NULL, `about_ceo_title` = NULL, `about_ceo_bio` = NULL, `about_ceo_image` = NULL
WHERE `id` = 1;

ALTER TABLE `site_settings`
  MODIFY COLUMN `about_title_font` enum('outfit','arial','georgia','verdana','mono','sans','serif') NOT NULL DEFAULT 'serif',
  MODIFY COLUMN `about_content_font` enum('outfit','arial','georgia','verdana','mono','sans','serif') NOT NULL DEFAULT 'sans';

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

-- Track whether contact form messages have been read.
ALTER TABLE `contact_messages` ADD COLUMN IF NOT EXISTS `is_read` tinyint(1) NOT NULL DEFAULT 0;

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

-- Existing installations need this so new gallery uploads receive distinct IDs.
ALTER TABLE `property_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
