-- Database: rents

CREATE TABLE IF NOT EXISTS `admins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `fullname` varchar(100) DEFAULT NULL,
  `whatsapp` varchar(255) DEFAULT NULL,
  `telegram` varchar(255) DEFAULT NULL,
  `role` enum('super_admin','admin') NOT NULL DEFAULT 'admin',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `admins_phone_unique` (`phone`),
  UNIQUE KEY `admins_username_unique` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default admin user (password: password)
INSERT INTO `admins` (`username`, `phone`, `password`) VALUES
('admin', '0926862255', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

UPDATE `admins`
SET `role` = 'super_admin', `is_active` = 1, `phone` = '0926862255'
WHERE `id` = 1;

CREATE TABLE IF NOT EXISTS `site_settings` (
  `id` tinyint(1) NOT NULL DEFAULT 1,
  `site_name` varchar(80) NOT NULL DEFAULT 'LuxeEstate',
  `logo_path` varchar(255) DEFAULT NULL,
  `header_background` char(7) NOT NULL DEFAULT '#212450',
  `header_text` char(7) NOT NULL DEFAULT '#ffffff',
  `footer_background` char(7) NOT NULL DEFAULT '#111827',
  `footer_text` char(7) NOT NULL DEFAULT '#d1d5db',
  `about_title` varchar(160) NOT NULL DEFAULT 'A Better Way to Find Your Next Home',
  `about_content` text DEFAULT NULL,
  `about_image` varchar(255) DEFAULT 'assets/images/house.jpg',
  `about_title_color` char(7) NOT NULL DEFAULT '#111827',
  `about_content_color` char(7) NOT NULL DEFAULT '#111827',
  `about_alignment` enum('left','center','right','justify') NOT NULL DEFAULT 'left',
  `about_title_font` enum('outfit','arial','georgia','verdana','mono','sans','serif') NOT NULL DEFAULT 'serif',
  `about_content_font` enum('outfit','arial','georgia','verdana','mono','sans','serif') NOT NULL DEFAULT 'sans',
  `about_title_size` tinyint unsigned NOT NULL DEFAULT 36,
  `about_content_size` tinyint unsigned NOT NULL DEFAULT 16,
  `about_title_bold` tinyint(1) NOT NULL DEFAULT 1,
  `about_title_italic` tinyint(1) NOT NULL DEFAULT 0,
  `about_content_bold` tinyint(1) NOT NULL DEFAULT 0,
  `about_content_italic` tinyint(1) NOT NULL DEFAULT 0,
  `about_vision` text DEFAULT NULL,
  `about_mission` text DEFAULT NULL,
  `about_values` text DEFAULT NULL,
  `about_ceo_name` varchar(160) DEFAULT NULL,
  `about_ceo_title` varchar(160) DEFAULT NULL,
  `about_ceo_bio` text DEFAULT NULL,
  `about_ceo_image` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `about_info_cards` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(160) NOT NULL,
  `content` text NOT NULL,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `about_images` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `image_path` varchar(255) NOT NULL,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_about_images_path` (`image_path`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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

CREATE TABLE IF NOT EXISTS `office_addresses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `label` varchar(100) NOT NULL DEFAULT 'Office',
  `address` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `phone_numbers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `label` varchar(100) NOT NULL DEFAULT '',
  `phone` varchar(24) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `phone_numbers_phone_unique` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `social_links` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `platform` varchar(80) NOT NULL,
  `url` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `properties` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `location` varchar(255) NOT NULL,
  `price` varchar(50) NOT NULL,
  `price_suffix` varchar(20) DEFAULT NULL,
  `status` enum('For Sale','For Rent','SOLD','Leased') NOT NULL DEFAULT 'For Sale',
  `category` varchar(50) DEFAULT 'Residential',
  `property_type` varchar(50) DEFAULT 'Modern',
  `is_new` tinyint(1) NOT NULL DEFAULT 0,
  `beds` int(11) NOT NULL,
  `baths` int(11) NOT NULL,
  `sqft` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `property_images` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `property_id` int(11) NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  FOREIGN KEY (`property_id`) REFERENCES `properties`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `sliders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `phone` varchar(50) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `subscribers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(100) NOT NULL UNIQUE,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
