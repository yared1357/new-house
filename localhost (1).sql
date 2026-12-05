-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Dec 05, 2026 at 07:04 AM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

-- Database: `rents`
--
CREATE DATABASE IF NOT EXISTS `rents` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `rents`;

-- --------------------------------------------------------

--
-- Table structure for table `about_images`
--

CREATE TABLE `about_images` (
  `id` int(11) NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `about_images`
--

INSERT INTO `about_images` (`id`, `image_path`, `sort_order`) VALUES
(19, 'assets/images/house.jpg', 0),
(20, 'assets/uploads/about/about_326c2beaa6da64fbae435e15f428b51c.jpg', 1),
(21, 'assets/uploads/about/about_8348c5a9180d22243aa6bd56795a9133.jpg', 2),
(22, 'assets/uploads/about/about_ce2a063e0f5a4fc50c5c932fff0ca29f.jpg', 3);

-- --------------------------------------------------------

--
-- Table structure for table `about_info_cards`
--

CREATE TABLE `about_info_cards` (
  `id` int(11) NOT NULL,
  `title` varchar(160) NOT NULL,
  `content` text NOT NULL,
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `about_info_cards`
--

INSERT INTO `about_info_cards` (`id`, `title`, `content`, `sort_order`) VALUES
(91, 'የእያንዳንዱን', 'በመመስረት፣ የእያንዳንዱን ደንበኛ የንብረት ፍለጋ ሂደት ቀላል፣ ፈጣን እና አስደሳች ለማድረግ እንሰራለን።', 0),
(92, 'አስደሳች', 'በመመስረት፣ የእያንዳንዱን ደንበኛ የንብረት ፍለጋ ሂደት ቀላል፣ ፈጣን እና አስደሳች ለማድረግ እንሰራለን።', 1),
(93, 'የንብረት', 'በመመስረት፣ የእያንዳንዱን ደንበኛ የንብረት ፍለጋ ሂደት ቀላል፣ ፈጣን እና አስደሳች ለማድረግ እንሰራለን።', 2),
(94, 'Best', 'በመመስረት፣ የእያንዳንዱን ደንበኛ የንብረት ፍለጋ ሂደት ቀላል፣ ፈጣን እና አስደሳች ለማድረግ እንሰራለን።', 3),
(95, 'Good', 'Add a Vision, Mission, Values, or any other titled information card. Write the title!', 4);

-- --------------------------------------------------------

--
-- Table structure for table `about_leadership`
--

CREATE TABLE `about_leadership` (
  `id` int(11) NOT NULL,
  `name` varchar(160) NOT NULL DEFAULT '',
  `title` varchar(160) NOT NULL DEFAULT '',
  `bio` text DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `image_side` varchar(5) NOT NULL DEFAULT 'left'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `about_leadership`
--

INSERT INTO `about_leadership` (`id`, `name`, `title`, `bio`, `image_path`, `sort_order`, `image_side`) VALUES
(33, 'የኢንቨስትመንት አማራጮችን', '', 'ና ባለሀብቶች ለፍላጎታቸው የሚስማሙ ተስማሚ የመኖሪያና የንግድ ቤቶችን እንዲያገኙ የሚያግዝ የሪል እስቴት ኩባንያ ነው። የቤት ግዢ፣ ሽያጭ እና የኢንቨስትመንት አማራጮችን በማቅረብ ደንበኞቻችንን ከጥራት ያላቸው ንብረቶች ጋር እናገናኛለን። በሙያዊነት፣ በግልጽነት እና በደንበኛ እርካታ ላይ በመመስረት፣ የእያንዳንዱን ደንበኛ የንብረት ፍለጋ ሂደት ቀላል፣ ፈጣን እና አስደሳች ለማድረግ እንሰራለን።', 'assets/uploads/about/leader_d0dbe520ad776d0b46f34962f860c901.jpg', 0, 'left'),
(34, 'Tsedeke Menfese', 'Cofounder', 'ና ባለሀብቶች ለፍላጎታቸው የሚስማሙ ተስማሚ የመኖሪያና የንግድ ቤቶችን እንዲያገኙ የሚያግዝ የሪል እስቴት ኩባንያ ነው። የቤት ግዢ፣ ሽያጭ እና የኢንቨስትመንት አማራጮችን በማቅረብ ደንበኞቻችንን ከጥራት ያላቸው ንብረቶች ጋር እናገናኛለን። በሙያዊነት፣ በግልጽነት እና በደንበኛ እርካታ ላይ በመመስረት፣ የእያንዳንዱን ደንበኛ የንብረት ፍለጋ ሂደት ቀላል፣ ፈጣን እና አስደሳች ለማድረግ እንሰራለን።', 'assets/uploads/about/leader_fc40087cbe3b7cea6c591d09b12b5378.jpg', 1, 'right');

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `fullname` varchar(100) DEFAULT NULL,
  `whatsapp` varchar(255) DEFAULT NULL,
  `telegram` varchar(255) DEFAULT NULL,
  `role` enum('super_admin','admin') NOT NULL DEFAULT 'admin',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `password`, `email`, `phone`, `fullname`, `whatsapp`, `telegram`, `role`, `is_active`, `must_change_password`) VALUES
(1, 'yared', '$2y$10$PUmUYrsPAhbGYziL6T26auOAdpPHkkgyIk0/rPsIMnKzBSUVlAKFK', 'yareda1234@gmail.com', '0926862255', 'Yada Alebachewu', 'https://wa.me/251926862255', 'https://t.me/Yaaredoo', 'super_admin', 1, 0),
(7, '0921329090', '$2y$10$YelZ6hwNFItIH6n4CZWSFOj.11SXckGmZtdHOwGQEVtlDxUkRUz9S', NULL, '0921329090', 'Tesfaye Abate', NULL, NULL, 'admin', 1, 0),
(9, '0926862244', '$2y$10$z8C7SQmHtxK2LKpc7zJqzOLrFG02J/9JiifIq2H69cPKHgQU3bO7S', 'kira@gmail.com', '0926862277', 'Kirubel Eyasu', NULL, NULL, 'admin', 1, 0),
(10, '0912131415', '$2y$10$3RCEM/wknF0lE8g5x4UvH.8DxFY5Eml8azn05PTPIMgjZW6kB2CAe', NULL, '0912131415', 'Zekarias Liul', NULL, NULL, 'admin', 1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `phone` varchar(50) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_read` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contact_messages`
--

INSERT INTO `contact_messages` (`id`, `name`, `phone`, `email`, `message`, `created_at`, `is_read`) VALUES
(17, 'kjkjkjk', '+25192686225', 'yared1357@gmail.com', 'kklklkll', '2026-12-01 07:51:08', 1),
(18, 'Yared Adamu', '+251926862255', '', 'rrrr', '2026-12-01 07:53:56', 1),
(19, 'Ahmed Mohammed', '0940909090', '', 'Good', '2026-12-03 13:01:25', 0),
(20, 'Yared Adamu', '+251926862255', '', 'cccec', '2026-12-04 05:29:45', 1);

-- --------------------------------------------------------

--
-- Table structure for table `office_addresses`
--

CREATE TABLE `office_addresses` (
  `id` int(11) NOT NULL,
  `label` varchar(100) NOT NULL DEFAULT 'Office',
  `address` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `office_addresses`
--

INSERT INTO `office_addresses` (`id`, `label`, `address`, `created_at`, `updated_at`) VALUES
(8, '', 'Lebu Mebrat Hayle', '2026-12-03 06:36:15', '2026-12-03 06:36:15'),
(9, '', 'Akaki Kality', '2026-12-03 06:36:24', '2026-12-03 06:36:24'),
(10, '', 'Saris, Adey Ababa', '2026-12-03 06:36:38', '2026-12-03 06:36:38');

-- --------------------------------------------------------

--
-- Table structure for table `phone_numbers`
--

CREATE TABLE `phone_numbers` (
  `id` int(11) NOT NULL,
  `label` varchar(100) NOT NULL DEFAULT '',
  `phone` varchar(24) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `phone_numbers`
--

INSERT INTO `phone_numbers` (`id`, `label`, `phone`, `created_at`, `updated_at`) VALUES
(2, '', '0926862255', '2026-12-01 08:30:19', '2026-12-01 08:30:19'),
(5, '', '0912131415', '2026-12-03 06:35:55', '2026-12-03 06:35:55'),
(6, '', '0926862294', '2026-12-03 06:36:00', '2026-12-03 06:36:00');

-- --------------------------------------------------------

--
-- Table structure for table `properties`
--

CREATE TABLE `properties` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `location` varchar(255) NOT NULL,
  `price` varchar(50) NOT NULL,
  `price_suffix` varchar(20) DEFAULT NULL,
  `status` enum('For Sale','For Rent','SOLD','Leased') NOT NULL DEFAULT 'For Sale',
  `category` varchar(50) DEFAULT 'Residential',
  `property_type` varchar(50) DEFAULT 'Modern',
  `is_new` tinyint(1) NOT NULL DEFAULT 0,
  `beds` int(11) DEFAULT NULL,
  `baths` int(11) DEFAULT NULL,
  `sqft` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `properties`
--

INSERT INTO `properties` (`id`, `title`, `location`, `price`, `price_suffix`, `status`, `category`, `property_type`, `is_new`, `beds`, `baths`, `sqft`, `description`, `image`, `is_active`, `created_at`) VALUES
(16, 'Lexury House', 'Addis Ababa ', '250000', '', 'For Sale', 'Office', 'New', 0, 2, 2, '60', '', 'assets/images/1770203037_house6.jpg', 1, '2026-02-04 11:03:57'),
(32, 'ghghghg', 'Hayat Arba', '123333', '', 'For Sale', 'Office', 'New', 0, 2, 2, '100', '', 'assets/images/1796108255_12.jpeg', 1, '2026-12-01 06:57:35'),
(33, 'Bale 3 Meginta Apartment', 'Addis Ababa, Koye Fetche', '2500000', '', 'For Sale', 'Working', 'Modern', 0, 3, 2, '90', '', 'assets/images/1796128198_12.jpeg', 1, '2026-12-01 12:27:41'),
(34, 'Apartment', 'sdedede', '1233', '/day', 'For Rent', 'Guest House', 'New', 0, 2, 2, '24', 'ኢዮሃ ሪል እስቴት ግለሰቦች፣ ቤተሰቦች እና ባለሀብቶች ለፍላጎታቸው የሚስማሙ ተስማሚ የመኖሪያና የንግድ ቤቶችን እንዲያገኙ የሚያግዝ የሪል እስቴት ኩባንያ ነው። የቤት ግዢ፣ ሽያጭ እና የኢንቨስትመንት አማራጮችን በማቅረብ ደንበኞቻችንን ከጥራት ያላቸው ንብረቶች ጋር እናገናኛለን።\r\n\r\nበሙያዊነት፣ በግልጽነት እና በደንበኛ እርካታ ላይ በመመስረት፣ የእያንዳንዱን ደንበኛ የንብረት ፍለጋ ሂደት ቀላል፣ ፈጣን እና አስደሳች ለማድረግ እንሰራለን። የህልምዎን ቤት ለመግዛት፣ የንግድ ቦታ ለማግኘት ወይም ትርፋማ የኢንቨስትመንት ዕድል ለመፍጠር ኢዮሃ ሪል እስቴት ከጎንዎ ነው።\r\n\r\nተልዕኳችን እምነት የሚጣልባቸው አገልግሎቶችን፣ ጥራት ያላቸውን የንብረት አማራጮችን እና ዘላቂ ግንኙነቶችን በመፍጠር የደንበኞቻችንን የንብረት ህልም ወደ እውነታ መቀየር ነው።', 'assets/images/953479b671d180b262820d20aea1a444.jpg', 1, '2026-12-01 12:31:45'),
(35, 'Best House', 'Semit Fiyel Bet', '74000', '/month', 'For Rent', 'Working', 'New', 0, NULL, NULL, '48', '', 'assets/images/4a53bfbed39d37cd203fc2b981a9799c.jpg', 1, '2026-12-03 07:03:14');

-- --------------------------------------------------------

--
-- Table structure for table `property_images`
--

CREATE TABLE `property_images` (
  `id` int(11) NOT NULL,
  `property_id` int(11) NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `property_images`
--

INSERT INTO `property_images` (`id`, `property_id`, `image_path`, `created_at`) VALUES
(47, 16, 'assets/images/gallery/1770203037_g_house4 - Copy.jpg', '2026-02-04 11:03:57'),
(48, 16, 'assets/images/gallery/1770203037_g_house7.jpg', '2026-02-04 11:03:57'),
(49, 16, 'assets/images/gallery/1770203037_g_house8.jpg', '2026-02-04 11:03:57'),
(86, 32, 'assets/images/gallery/1796108255_g_logo.jpeg', '2026-12-01 06:57:35'),
(87, 32, 'assets/images/gallery/1796108255_g_Screenshot 2026-11-25 at 16.43.47.png', '2026-12-01 06:57:35'),
(88, 32, 'assets/images/gallery/1796108255_g_Screenshot 2026-11-27 at 10.57.27.png', '2026-12-01 06:57:35'),
(89, 33, 'assets/images/gallery/1796128198_g_Screenshot 2026-11-23 at 16.25.10.png', '2026-12-01 12:29:58'),
(90, 33, 'assets/images/gallery/1796128198_g_Screenshot 2026-11-24 at 08.24.36.png', '2026-12-01 12:29:58'),
(91, 33, 'assets/images/gallery/1796128198_g_Screenshot 2026-11-24 at 11.34.18.png', '2026-12-01 12:29:58'),
(92, 34, 'assets/images/gallery/1796128305_g_Screenshot 2026-11-24 at 08.24.36.png', '2026-12-01 12:31:45'),
(93, 35, 'assets/images/gallery/1796281394_g_allphoto-bangkok-nI4aC1kaTRc-unsplash.jpg', '2026-12-03 07:03:14'),
(94, 35, 'assets/images/gallery/1796281394_g_aquilion-property-NoPzk4m4jHc-unsplash.jpg', '2026-12-03 07:03:14'),
(95, 35, 'assets/images/gallery/1796281394_g_brian-zajac-4LngtXlsjJs-unsplash.jpg', '2026-12-03 07:03:14'),
(96, 35, 'assets/images/gallery/1796281394_g_chuttersnap-3_1f0ZGOjIY-unsplash.jpg', '2026-12-03 07:03:14');

-- --------------------------------------------------------

--
-- Table structure for table `site_settings`
--

CREATE TABLE `site_settings` (
  `id` tinyint(1) NOT NULL DEFAULT 1,
  `site_name` varchar(80) NOT NULL DEFAULT 'LuxeEstate',
  `logo_path` varchar(255) DEFAULT NULL,
  `header_background` char(7) NOT NULL DEFAULT '#212450',
  `header_text` char(7) NOT NULL DEFAULT '#ffffff',
  `footer_background` char(7) NOT NULL DEFAULT '#111827',
  `footer_text` char(7) NOT NULL DEFAULT '#d1d5db',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `office_address` varchar(255) NOT NULL DEFAULT '',
  `facebook_url` varchar(255) NOT NULL DEFAULT '',
  `instagram_url` varchar(255) NOT NULL DEFAULT '',
  `x_url` varchar(255) NOT NULL DEFAULT '',
  `linkedin_url` varchar(255) NOT NULL DEFAULT '',
  `youtube_url` varchar(255) NOT NULL DEFAULT '',
  `about_title` varchar(160) NOT NULL DEFAULT 'A Better Way to Find Your Next Home',
  `about_content` text DEFAULT NULL,
  `about_image` varchar(255) DEFAULT 'assets/images/house.jpg',
  `about_title_color` char(7) NOT NULL DEFAULT '#111827',
  `about_content_color` char(7) NOT NULL DEFAULT '#111827',
  `about_alignment` enum('left','center','right','justify') NOT NULL DEFAULT 'left',
  `about_title_font` enum('outfit','arial','georgia','verdana','mono','sans','serif') NOT NULL DEFAULT 'serif',
  `about_content_font` enum('outfit','arial','georgia','verdana','mono','sans','serif') NOT NULL DEFAULT 'sans',
  `about_title_bold` tinyint(1) NOT NULL DEFAULT 1,
  `about_title_italic` tinyint(1) NOT NULL DEFAULT 0,
  `about_content_bold` tinyint(1) NOT NULL DEFAULT 0,
  `about_content_italic` tinyint(1) NOT NULL DEFAULT 0,
  `about_title_size` tinyint(3) UNSIGNED NOT NULL DEFAULT 36,
  `about_content_size` tinyint(3) UNSIGNED NOT NULL DEFAULT 16,
  `about_vision` text DEFAULT NULL,
  `about_mission` text DEFAULT NULL,
  `about_values` text DEFAULT NULL,
  `about_ceo_name` varchar(160) DEFAULT NULL,
  `about_ceo_title` varchar(160) DEFAULT NULL,
  `about_ceo_bio` text DEFAULT NULL,
  `about_ceo_image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `site_settings`
--

INSERT INTO `site_settings` (`id`, `site_name`, `logo_path`, `header_background`, `header_text`, `footer_background`, `footer_text`, `updated_at`, `office_address`, `facebook_url`, `instagram_url`, `x_url`, `linkedin_url`, `youtube_url`, `about_title`, `about_content`, `about_image`, `about_title_color`, `about_content_color`, `about_alignment`, `about_title_font`, `about_content_font`, `about_title_bold`, `about_title_italic`, `about_content_bold`, `about_content_italic`, `about_title_size`, `about_content_size`, `about_vision`, `about_mission`, `about_values`, `about_ceo_name`, `about_ceo_title`, `about_ceo_bio`, `about_ceo_image`) VALUES
(1, 'ኢዮሃ ሪል እስቴት', 'assets/uploads/site-branding/logo_a0b4cfd30c49814cd4ee9e4be721b7b3.jpg', '#212450', '#ffffff', '#111827', '#d1d5db', '2026-12-03 12:39:34', '', '', '', '', '', '', 'ስለ ኢዮሃ ሪል እስቴት', 'ኢዮሃ ሪል እስቴት ግለሰቦች፣ ቤተሰቦች እና ባለሀብቶች ለፍላጎታቸው የሚስማሙ ተስማሚ የመኖሪያና የንግድ ቤቶችን እንዲያገኙ የሚያግዝ የሪል እስቴት ኩባንያ ነው።  የቤት ግዢ፣ ሽያጭ እና የኢንቨስትመንት አማራጮችን በማቅረብ ደንበኞቻችንን ከጥራት ያላቸው ንብረቶች ጋር እናገናኛለን።  በሙያዊነት፣ በግልጽነት እና በደንበኛ እርካታ ላይ በመመስረት፣ የእያንዳንዱን ደንበኛ የንብረት ፍለጋ ሂደት ቀላል፣ኢዮሃ ሪል እስቴት ግለሰቦች፣ ቤተሰቦች እና ባለሀብቶች ለፍላጎታቸው የሚስማሙ ተስማሚ የመኖሪያና የንግድ ቤቶችን እንዲያገኙ የሚያግዝ የሪል እስቴት ኩባንያ ነው።  የቤት ግዢ፣ ሽያጭ እና የኢንቨስትመንት አማራጮችን በማቅረብ ደንበኞቻችንን ከጥራት ያላቸው ንብረቶች ጋር እናገናኛለን።  በሙያዊነት፣ በግልጽነት እና በደንበኛ እርካታ ላይ በመመስረት፣ የእያንዳንዱን ደንበኛ የንብረት ፍለጋ ሂደት ቀላል፣ኢዮሃ ሪል እስቴት ግለሰቦች፣ ቤተሰቦች እና ባለሀብቶች ለፍላጎታቸው የሚስማሙ ተስማሚ የመኖሪያና የንግድ ቤቶችን እንዲያገኙ የሚያግዝ የሪል እስቴት ኩባንያ ነው።  የቤት ግዢ፣ ሽያጭ እና የኢንቨስትመንት አማራጮችን በማቅረብ ደንበኞቻችንን ከጥራት ያላቸው ንብረቶች ጋር እናገናኛለን።  በሙያዊነት፣ በግልጽነት እና በደንበኛ እርካታ ላይ በመመስረት፣ የእያንዳንዱን ደንበኛ የንብረት ፍለጋ ሂደት ቀላል፣ኢዮሃ ሪል እስቴት ግለሰቦች፣ ቤተሰቦች እና ባለሀብቶች ለፍላጎታቸው የሚስማሙ ተስማሚ የመኖሪያና የንግድ ቤቶችን እንዲያገኙ የሚያግዝ የሪል እስቴት ኩባንያ ነው።  የቤት ግዢ፣ ሽያጭ እና የኢንቨስትመንት አማራጮችን በማቅረብ ደንበኞቻችንን ከጥራት ያላቸው ንብረቶች ጋር እናገናኛለን።  በሙያዊነት፣ በግልጽነት እና በደንበኛ እርካታ ላይ በመመስረት፣ የእያንዳንዱን ደንበኛ የንብረት ፍለጋ ሂደት ቀላል፣ኢዮሃ ሪል እስቴት ግለሰቦች፣ ቤተሰቦች እና ባለሀብቶች ለፍላጎታቸው የሚስማሙ ተስማሚ የመኖሪያና የንግድ ቤቶችን እንዲያገኙ የሚያግዝ የሪል እስቴት ኩባንያ ነው።  የቤት ግዢ፣ ሽያጭ እና የኢንቨስትመንት አማራጮችን በማቅረብ ደንበኞቻችንን ከጥራት ያላቸው ንብረቶች ጋር እናገናኛለን።  በሙያዊነት፣ በግልጽነት እና በደንበኛ እርካታ ላይ በመመስረት፣ የእያንዳንዱን ደንበኛ የንብረት ፍለጋ ሂደት ቀላል፣ኢዮሃ ሪል እስቴት ግለሰቦች፣ ቤተሰቦች እና ባለሀብቶች ለፍላጎታቸው የሚስማሙ ተስማሚ የመኖሪያና የንግድ ቤቶችን እንዲያገኙ የሚያግዝ የሪል እስቴት ኩባንያ ነው።  የቤት ግዢ፣ ሽያጭ እና የኢንቨስትመንት አማራጮችን በማቅረብ ደንበኞቻችንን ከጥራት ያላቸው ንብረቶች ጋር እናገናኛለን።  በሙያዊነት፣ በግልጽነት እና በደንበኛ እርካታ ላይ በመመስረት፣ የእያንዳንዱን ደንበኛ የንብረት ፍለጋ ሂደት ቀላል፣', 'assets/images/house.jpg', '#2c67e8', '#090401', 'left', 'outfit', 'serif', 0, 0, 0, 0, 26, 16, NULL, NULL, NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `sliders`
--

CREATE TABLE `sliders` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sliders`
--

INSERT INTO `sliders` (`id`, `title`, `description`, `image`, `is_active`, `created_at`) VALUES
(10, '50 % Discount Only for One Month!', '', 'assets/images/1770202924_house6.jpg', 1, '2026-02-04 11:02:04'),
(11, 'House For Selling', '', 'assets/images/1772260120_house1.jpg', 1, '2026-02-28 06:28:40'),
(12, '', '', 'assets/images/1796195103_brian-zajac-4LngtXlsjJs-unsplash.jpg', 1, '2026-12-02 07:05:03'),
(13, 'eeee', '', 'assets/images/1796282823_chuttersnap-3_1f0ZGOjIY-unsplash.jpg', 1, '2026-12-02 07:05:11'),
(14, '', '', 'assets/images/1796282835_allphoto-bangkok-nI4aC1kaTRc-unsplash.jpg', 1, '2026-12-03 07:27:15');

-- --------------------------------------------------------

--
-- Table structure for table `social_links`
--

CREATE TABLE `social_links` (
  `id` int(11) NOT NULL,
  `platform` varchar(80) NOT NULL,
  `url` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `social_links`
--

INSERT INTO `social_links` (`id`, `platform`, `url`, `created_at`, `updated_at`) VALUES
(2, 'youtube', 'https://facebook.com/yourpage', '2026-12-01 08:02:12', '2026-12-01 08:02:12'),
(5, 'TikTok', 'https://www.youtube.com/watch?v=2Eh95_IMZuQ', '2026-12-01 08:06:05', '2026-12-01 13:01:23'),
(7, 'Telegram', 'https://youtu.be/tWKYH3TW6zU', '2026-12-01 13:00:39', '2026-12-01 13:00:39');

-- --------------------------------------------------------

--
-- Table structure for table `subscribers`
--

CREATE TABLE `subscribers` (
  `id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `subscribers`
--

INSERT INTO `subscribers` (`id`, `email`, `created_at`) VALUES
(7, 'yareda2001@gmail.com', '2026-12-01 08:34:08'),
(8, 'yared1357@gmail.com', '2026-12-03 06:31:45'),
(9, 'tsedeke@gmail.com', '2026-12-03 06:41:56');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `about_images`
--
ALTER TABLE `about_images`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_about_images_path` (`image_path`);

--
-- Indexes for table `about_info_cards`
--
ALTER TABLE `about_info_cards`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `about_leadership`
--
ALTER TABLE `about_leadership`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `admins_username_unique` (`username`),
  ADD UNIQUE KEY `admins_phone_unique` (`phone`);

--
-- Indexes for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `office_addresses`
--
ALTER TABLE `office_addresses`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `phone_numbers`
--
ALTER TABLE `phone_numbers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `phone_numbers_phone_unique` (`phone`);

--
-- Indexes for table `properties`
--
ALTER TABLE `properties`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `property_images`
--
ALTER TABLE `property_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `property_id` (`property_id`);

--
-- Indexes for table `site_settings`
--
ALTER TABLE `site_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `sliders`
--
ALTER TABLE `sliders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `social_links`
--
ALTER TABLE `social_links`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `subscribers`
--
ALTER TABLE `subscribers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `about_images`
--
ALTER TABLE `about_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `about_info_cards`
--
ALTER TABLE `about_info_cards`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=96;

--
-- AUTO_INCREMENT for table `about_leadership`
--
ALTER TABLE `about_leadership`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `office_addresses`
--
ALTER TABLE `office_addresses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `phone_numbers`
--
ALTER TABLE `phone_numbers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `properties`
--
ALTER TABLE `properties`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT for table `property_images`
--
ALTER TABLE `property_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=97;

--
-- AUTO_INCREMENT for table `sliders`
--
ALTER TABLE `sliders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `social_links`
--
ALTER TABLE `social_links`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `subscribers`
--
ALTER TABLE `subscribers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `property_images`
--
ALTER TABLE `property_images`
  ADD CONSTRAINT `property_images_ibfk_1` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE;
--
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
