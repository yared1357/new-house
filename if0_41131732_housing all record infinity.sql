-- phpMyAdmin SQL Dump
-- version 4.9.0.1
-- https://www.phpmyadmin.net/
--
-- Host: sql210.byetcluster.com
-- Generation Time: Mar 12, 2026 at 03:16 AM
-- Server version: 11.4.10-MariaDB
-- PHP Version: 7.2.22

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `if0_41131732_housing`
--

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
  `telegram` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `password`, `email`, `phone`, `fullname`, `whatsapp`, `telegram`) VALUES
(1, 'yared', '$2y$10$PUmUYrsPAhbGYziL6T26auOAdpPHkkgyIk0/rPsIMnKzBSUVlAKFK', 'yareda1234@gmail.com', '0926862244', 'Yada A', 'https://wa.me/251926862255', 'https://t.me/Yaaredoo');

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
(2, 'Yared Alebachewu', '0926862255', 'yareds@gmail.com', 'Discover your new home in this beautifully maintained 3-bedroom, 2-bathroom house located in a family-friendly neighborhood. Perfectly situated near parks, schools, and shopping centers, this charming abode offers both comfort and convenience.', '2025-12-25 10:34:59', 1),
(9, 'rtrtr', '22222', '', '0808080', '2026-02-14 11:09:37', 1),
(10, 'uiuiuiu', '454565', '', 'oioioip', '2026-02-14 11:13:48', 1),
(11, 'jhjhkhkj', '878788', '', 'uiuiiu', '2026-02-14 11:14:18', 1),
(12, 'uyuyiu', '9955959', '', 'uiiuioiuio', '2026-02-14 11:24:46', 1),
(13, 'uyuyuiyiu', '45564654', 'jhjhh@gmail.com', 'yuuuuuuuuuuuuuuuuuui', '2026-02-14 11:25:12', 1),
(14, 'ewew', '89898', 'ya11reda2001@gmail.com', '9898', '2026-02-19 13:27:34', 1);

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
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `user_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `properties`
--

INSERT INTO `properties` (`id`, `title`, `location`, `price`, `price_suffix`, `status`, `category`, `property_type`, `is_new`, `beds`, `baths`, `sqft`, `description`, `image`, `is_active`, `created_at`, `user_id`) VALUES
(16, 'Lexury House', 'Addis Ababa ', '250000', '/yr', 'For Sale', 'Office', 'New', 0, 2, 2, '60', 'We have built best standard house for you please visit us.', 'assets/images/1770203037_house6.jpg', 1, '2026-02-04 11:03:57', NULL),
(21, 'Migerm Bets for rent and selling purpose', 'Gofa camp', '10000', '/mo', 'For Rent', 'Office', 'New', 0, 2, 2, '2000', 'This text-white class will ensure that the text appears in white. Adjust styles as necessary based on your design requirements!', 'assets/images/1770380899_house2.jpg', 1, '2026-02-06 12:28:19', 5),
(22, 'Amazing Yekiray Bet Lesira', 'Bole Bulbula', '20000', '/mo', 'For Rent', 'Working', 'Modern', 0, 4, 3, '90', 'Come and visit us. You will be surprized in the house.', 'assets/images/1770448927_house4.jpg', 1, '2026-02-07 07:22:07', 4),
(23, 'Very wide yesira bota mehal merkato lay lekiray', 'Merkato', '80000', '/mo', 'For Rent', 'Working', 'Luxury', 0, 12, NULL, '100', 'Come fast we have some houses only.', 'assets/images/1770449398_house7.jpg', 1, '2026-02-07 07:29:58', 4),
(24, 'awawa', '333', '12121111111111', '/yr', 'For Rent', 'Office', 'Modern', 0, 3, 3, '333', '333', 'assets/images/1770876321_111.webp', 1, '2026-02-12 06:05:21', 6),
(25, 'Yadaqqq111', 'eewew3', '23331111111111111111', '/month', 'For Rent', 'Office', 'Modern', 0, NULL, NULL, '123123', 'dddd', 'assets/images/1770913195_house3 - Copy.jpg', 1, '2026-02-12 16:19:55', 5),
(26, 'Best Lexury House', 'wqe', '123', '/month', 'For Rent', 'Office', 'Luxury', 0, NULL, NULL, '13133', 'eeee', 'assets/images/1770913619_house7.jpg', 1, '2026-02-12 16:26:59', NULL),
(27, 'New Apartama  Wennn', 'Bole Bulbula Mariyam Mazoriya 93 Gar', '50000', '/month', 'For Rent', 'Office', 'Modern', 0, 3, 3, '129', 'I went last weekend. The food was amazing! We should go together some Definitely! Letâ€™s plan a dinner. Sounds like a plan! See you later!', 'assets/images/1771308405_house.jpg', 1, '2026-02-17 06:06:45', 5),
(28, 'Best house', 'Bole Arabsa', '1200', '/day', 'For Rent', 'Guest House', 'New', 0, 1, 1, '16', 'Best injoyable house free wifi hot shower comfortable car standing place.', 'assets/images/1771502351_IMG_20260217_140116_473.jpg', 1, '2026-02-19 11:59:11', 4);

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
(61, 21, 'assets/images/gallery/1770380899_g_house2.jpg', '2026-02-06 12:28:19'),
(62, 21, 'assets/images/gallery/1770380899_g_house3 - Copy.jpg', '2026-02-06 12:28:19'),
(63, 21, 'assets/images/gallery/1770380899_g_house3.jpg', '2026-02-06 12:28:19'),
(64, 22, 'assets/images/gallery/1770448927_g_house4 - Copy.jpg', '2026-02-07 07:22:07'),
(65, 22, 'assets/images/gallery/1770448927_g_house5.jpg', '2026-02-07 07:22:07'),
(66, 22, 'assets/images/gallery/1770448927_g_house8.jpg', '2026-02-07 07:22:07'),
(67, 23, 'assets/images/gallery/1770449398_g_house10.jpg', '2026-02-07 07:29:58'),
(68, 23, 'assets/images/gallery/1770449398_g_house11.jpg', '2026-02-07 07:29:58'),
(69, 23, 'assets/images/gallery/1770449398_g_house12.jpeg', '2026-02-07 07:29:58'),
(70, 24, 'assets/images/gallery/1770876321_g_111.webp', '2026-02-12 06:05:21'),
(71, 24, 'assets/images/gallery/1770876321_g_house2.jpg', '2026-02-12 06:05:21'),
(72, 24, 'assets/images/gallery/1770876321_g_house3 - Copy.jpg', '2026-02-12 06:05:21'),
(73, 24, 'assets/images/gallery/1770876321_g_house3.jpg', '2026-02-12 06:05:21'),
(74, 24, 'assets/images/gallery/1770876321_g_house4 - Copy.jpg', '2026-02-12 06:05:21'),
(75, 27, 'assets/images/gallery/1771308405_g_house3 - Copy.jpg', '2026-02-17 06:06:45'),
(76, 27, 'assets/images/gallery/1771308405_g_house7.jpg', '2026-02-17 06:06:45'),
(78, 27, 'assets/images/gallery/1771308405_g_house10.jpg', '2026-02-17 06:06:45'),
(79, 28, 'assets/images/gallery/1771502351_g_IMG_20260217_140203_238.jpg', '2026-02-19 11:59:11');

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
(10, '50 % discount only for one month!', '', 'assets/images/1770202924_house6.jpg', 1, '2026-02-04 11:02:04'),
(11, 'House For Selling', '', 'assets/images/1772260120_house1.jpg', 1, '2026-02-28 06:28:40');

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
(4, 'yareda@gmail.com', '2025-12-26 06:10:06');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `username` varchar(50) DEFAULT NULL,
  `email` varchar(100) NOT NULL,
  `google_id` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `status` enum('active','banned') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `whatsapp` varchar(255) DEFAULT NULL,
  `telegram` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `fullname`, `username`, `email`, `google_id`, `phone`, `password`, `status`, `created_at`, `whatsapp`, `telegram`) VALUES
(4, 'Yared Alebachewu', NULL, 'yareda2001@gmail.com', '106348339996920017248', '0964127896', '', 'active', '2026-02-06 12:03:58', NULL, NULL),
(5, 'Lemma Properties', NULL, 'yared1357@gmail.com', '110419697197684390332', '0926862255', '', 'active', '2026-02-06 12:04:21', 'https://wa.me/+2519269862255', 'https://t.me/Yaaredoo'),
(6, 'Yared Adamu', NULL, 'yaredadamu1234@gmail.com', '108096297047290053029', NULL, '', 'active', '2026-02-12 06:04:31', NULL, NULL),
(8, 'Fikade Belay', NULL, 'fbelay22@gmail.com', '106981286333575408266', NULL, '', 'active', '2026-02-17 13:41:50', NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `properties`
--
ALTER TABLE `properties`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_property_user` (`user_id`);

--
-- Indexes for table `property_images`
--
ALTER TABLE `property_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `property_id` (`property_id`);

--
-- Indexes for table `sliders`
--
ALTER TABLE `sliders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `subscribers`
--
ALTER TABLE `subscribers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `phone` (`phone`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `properties`
--
ALTER TABLE `properties`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `property_images`
--
ALTER TABLE `property_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=80;

--
-- AUTO_INCREMENT for table `sliders`
--
ALTER TABLE `sliders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `subscribers`
--
ALTER TABLE `subscribers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `properties`
--
ALTER TABLE `properties`
  ADD CONSTRAINT `fk_property_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `property_images`
--
ALTER TABLE `property_images`
  ADD CONSTRAINT `property_images_ibfk_1` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
