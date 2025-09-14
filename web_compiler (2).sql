-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 13, 2025 at 11:22 PM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.0.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `web_compiler`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `password`, `name`, `created_at`) VALUES
(1, 'saif', '123456', 'saif', '2025-08-13 05:54:53'),
(2, 'abeer', '123456', 'abeer', '2025-08-13 05:54:53');

-- --------------------------------------------------------

--
-- Table structure for table `php_remarks`
--

CREATE TABLE `php_remarks` (
  `id` int(11) NOT NULL,
  `submission_id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `remark_text` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `php_remarks`
--

INSERT INTO `php_remarks` (`id`, `submission_id`, `admin_id`, `remark_text`, `created_at`) VALUES
(1, 1, 1, 'error shows', '2025-09-13 20:39:55'),
(2, 1, 1, 'error shows', '2025-09-13 20:41:57');

-- --------------------------------------------------------

--
-- Table structure for table `php_submissions`
--

CREATE TABLE `php_submissions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `php_code` longtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `php_submissions`
--

INSERT INTO `php_submissions` (`id`, `user_id`, `title`, `php_code`, `created_at`) VALUES
(1, 5, 'php loop', '\r\nfor ($i = 1; $i &lt;= 10; $i++) {\r\n    echo $i . &quot;&lt;br&gt;&quot;;\r\n}\r\n\r\n', '2025-09-13 18:27:28'),
(2, 5, 'hello', 'echo &quot;hello&quot;;', '2025-09-13 18:31:19'),
(3, 5, 'assigment 2', '', '2025-09-13 18:44:08'),
(4, 5, 'assigment 2', 'echo &quot;hello&quot;;', '2025-09-13 18:47:00'),
(5, 5, 'check2', '\necho &quot;Hello world!&quot;;\n', '2025-09-13 20:43:21'),
(6, 5, 'test3', 'echo &quot;hello test &quot;;', '2025-09-13 20:58:58'),
(7, 5, 'test4', 'for ($i = 1; $i &lt;= 10; $i++) {\n    echo $i . &quot;\\n&quot;;\n}\n', '2025-09-13 21:15:37');

-- --------------------------------------------------------

--
-- Table structure for table `remarks`
--

CREATE TABLE `remarks` (
  `id` int(11) NOT NULL,
  `submission_id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `remark_text` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `remarks`
--

INSERT INTO `remarks` (`id`, `submission_id`, `admin_id`, `remark_text`, `created_at`) VALUES
(1, 1, 1, 'not good', '2025-08-13 06:16:30'),
(2, 2, 1, 'better', '2025-08-13 07:42:04'),
(3, 3, 1, 'good', '2025-09-13 20:30:36');

-- --------------------------------------------------------

--
-- Table structure for table `submissions`
--

CREATE TABLE `submissions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `html` longtext DEFAULT NULL,
  `css` longtext DEFAULT NULL,
  `js` longtext DEFAULT NULL,
  `zip_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `submissions`
--

INSERT INTO `submissions` (`id`, `user_id`, `title`, `html`, `css`, `js`, `zip_path`, `created_at`) VALUES
(1, 2, 'basic1', '<h1> Bangladesh</h1>', 'h1 {\r\ncolor : red; }', '', 'storage/zips/submission_2_1755064130.zip', '2025-08-13 05:48:50'),
(2, 3, 'first code', '<h1>Bangladesh</h1>', 'h1 {\r\ncolor : red;\r\n}', '', 'storage/zips/submission_3_1755070888.zip', '2025-08-13 07:41:28'),
(3, 5, 'h1', '<!DOCTYPE html>\r\n<html lang=\"en\">\r\n<head>\r\n	<meta charset=\"UTF-8\">\r\n	<title>Document</title>\r\n</head>\r\n<body>\r\n	<h1>Heading 1</h1>\r\n</body>\r\n</html>', 'font-size: 16px;', '', 'storage/zips/submission_5_1757792067.zip', '2025-09-13 19:34:27');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(190) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `is_verified` tinyint(1) DEFAULT 0,
  `role` enum('user','admin') NOT NULL DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `otp` varchar(6) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `is_verified`, `role`, `created_at`, `otp`) VALUES
(1, 'Admin', 'admin@gmail.com', '123456', 1, 'admin', '2025-08-13 05:14:51', NULL),
(2, 'Md Saiful Islam', '2002047@icte.bdu.ac.bd', '$2y$10$8SDzlueULd/gZHctslAFKOsHHl/HG8FeCbAH5KlBo0joIiukuUFcu', 0, 'admin', '2025-08-13 05:26:33', NULL),
(3, 'Tanziful Islam', '2002036@icte.bduac.bd', '$2y$10$Tp4VmTEyHTpJNmUbGqRcuuEN.VAFB1z8XDp42ia6I.FonI0OcdPdq', 0, 'user', '2025-08-13 07:39:56', NULL),
(5, 'Saif', 'ahmedmojaffor35@gmail.com', '$2y$10$huvH3uA7wjoz8mwNsZLe6.0ZJJZ3nsO/oBb/6KtjBU/sXlLTyOI1C', 1, 'user', '2025-09-13 17:22:22', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `php_remarks`
--
ALTER TABLE `php_remarks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `submission_id` (`submission_id`),
  ADD KEY `admin_id` (`admin_id`);

--
-- Indexes for table `php_submissions`
--
ALTER TABLE `php_submissions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `remarks`
--
ALTER TABLE `remarks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `submission_id` (`submission_id`),
  ADD KEY `admin_id` (`admin_id`);

--
-- Indexes for table `submissions`
--
ALTER TABLE `submissions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `php_remarks`
--
ALTER TABLE `php_remarks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `php_submissions`
--
ALTER TABLE `php_submissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `remarks`
--
ALTER TABLE `remarks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `submissions`
--
ALTER TABLE `submissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `php_remarks`
--
ALTER TABLE `php_remarks`
  ADD CONSTRAINT `php_remarks_ibfk_1` FOREIGN KEY (`submission_id`) REFERENCES `php_submissions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `php_remarks_ibfk_2` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `php_submissions`
--
ALTER TABLE `php_submissions`
  ADD CONSTRAINT `php_submissions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `remarks`
--
ALTER TABLE `remarks`
  ADD CONSTRAINT `remarks_ibfk_1` FOREIGN KEY (`submission_id`) REFERENCES `submissions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `remarks_ibfk_2` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `submissions`
--
ALTER TABLE `submissions`
  ADD CONSTRAINT `submissions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
