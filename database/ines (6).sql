-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 08, 2025 at 02:50 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `ines`
--

-- --------------------------------------------------------

--
-- Table structure for table `academic_years`
--

CREATE TABLE `academic_years` (
  `id` int(11) NOT NULL,
  `year_name` varchar(20) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `is_current` tinyint(1) DEFAULT 0,
  `status` enum('active','inactive','completed') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `academic_years`
--

INSERT INTO `academic_years` (`id`, `year_name`, `start_date`, `end_date`, `is_current`, `status`, `created_at`) VALUES
(1, '2024-2025', '2024-09-01', '2025-08-31', 1, 'active', '2025-10-17 15:15:34');

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `details`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-17 18:03:12'),
(2, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-17 23:41:19'),
(3, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.5 Mobile/15E148 Safari/604.1', '2025-10-18 17:42:06'),
(4, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Mobile Safari/537.36', '2025-10-19 00:48:58'),
(5, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-19 01:51:51'),
(6, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-19 02:13:35'),
(7, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-19 10:52:51'),
(8, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-19 13:09:33'),
(9, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-19 14:12:57'),
(10, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-20 10:18:13'),
(11, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-20 11:56:34'),
(12, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-20 15:45:08'),
(13, NULL, 'faculty_delete', 'Deleted faculty: Faculty of Business Administration', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-20 15:50:16'),
(14, NULL, 'faculty_delete', 'Deleted faculty: ', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-20 15:50:20'),
(15, NULL, 'faculty_delete', 'Deleted faculty: ', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-20 15:50:24'),
(16, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-20 21:01:42'),
(17, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-22 11:31:39'),
(18, NULL, 'faculty_delete', 'Deleted faculty: new_account', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-22 11:36:24'),
(19, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/123.0.0.0 Safari/537.36', '2025-10-22 18:16:34'),
(20, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-23 12:31:09'),
(21, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-23 12:47:59'),
(22, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-23 14:13:17'),
(23, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-23 14:18:24'),
(24, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-24 12:05:54'),
(25, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-24 12:39:28'),
(26, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-24 12:40:29'),
(27, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-24 15:04:21'),
(28, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-24 15:05:14'),
(29, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-24 15:19:39'),
(30, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-24 15:20:07'),
(31, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-24 15:21:23'),
(32, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-24 15:21:59'),
(33, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-24 15:27:28'),
(34, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-24 15:28:51'),
(35, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-24 15:29:45'),
(36, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-24 15:30:46'),
(37, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-24 16:03:56'),
(38, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-24 16:40:40'),
(39, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-24 16:47:40'),
(40, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-24 16:49:28'),
(41, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-24 16:54:49'),
(42, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-24 17:24:18'),
(43, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-24 18:14:13'),
(44, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-24 19:43:15'),
(45, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36', '2025-11-05 14:05:15'),
(46, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36', '2025-11-05 14:06:06'),
(47, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36', '2025-11-06 06:40:54'),
(48, NULL, 'faculty_delete', 'Deleted faculty: language', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36', '2025-11-07 10:01:35'),
(49, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-09 07:59:18'),
(50, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-09 12:18:46'),
(51, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-09 12:33:56'),
(52, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-09 12:34:27'),
(53, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-09 12:35:03'),
(54, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-09 12:39:16'),
(55, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-09 19:25:51'),
(56, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 07:56:12'),
(57, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 08:22:55'),
(58, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 08:24:16'),
(59, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 08:24:55'),
(60, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 08:26:42'),
(61, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 08:49:41'),
(62, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 08:58:35'),
(63, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 09:05:34'),
(64, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 09:17:12'),
(65, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 10:15:55'),
(66, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 10:17:58'),
(67, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 11:33:13'),
(68, 3, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 11:45:34'),
(69, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 11:55:13'),
(70, 3, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 11:58:40'),
(71, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 12:00:34'),
(72, 3, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 12:12:41'),
(73, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 12:13:13'),
(74, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 12:59:07'),
(75, 3, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 13:36:43'),
(76, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 20:01:58'),
(77, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 20:02:58'),
(78, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 20:11:46'),
(79, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 20:14:17'),
(80, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 20:16:53'),
(81, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 20:18:18'),
(82, 114, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 20:21:19'),
(83, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 20:23:49'),
(84, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 20:26:22'),
(85, NULL, 'public_website_update', 'Updated contact settings', NULL, NULL, '2025-11-10 20:32:14'),
(86, NULL, 'public_website_update', 'Updated contact settings', NULL, NULL, '2025-11-10 20:32:41'),
(87, NULL, 'public_website_update', 'Updated contact settings', NULL, NULL, '2025-11-10 20:33:06'),
(88, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 20:38:53'),
(89, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 07:22:07'),
(90, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 08:14:14'),
(91, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 08:18:36'),
(92, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 08:19:43'),
(93, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 08:21:45'),
(94, 109, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 09:06:52'),
(95, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 09:23:00'),
(96, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 09:28:48'),
(97, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 09:39:15'),
(98, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 10:02:56'),
(99, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 10:03:19'),
(100, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 10:03:19'),
(101, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 10:03:29'),
(102, 3, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 10:14:59'),
(103, 3, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 10:14:59'),
(104, 3, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 10:28:27'),
(105, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 10:28:54'),
(106, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 10:28:54'),
(107, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 10:31:22'),
(108, 3, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 10:31:37'),
(109, 3, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 10:31:37'),
(110, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 10:53:16'),
(111, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 10:53:16'),
(112, 3, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 10:59:19'),
(113, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 10:59:36'),
(114, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 10:59:36'),
(115, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 11:17:53'),
(116, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 11:18:08'),
(117, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 11:18:08'),
(118, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 11:54:48'),
(119, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 11:55:09'),
(120, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 11:55:09'),
(121, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 12:05:24'),
(122, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 12:05:39'),
(123, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 12:05:39'),
(124, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 12:14:08'),
(125, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 12:15:30'),
(126, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 12:15:30'),
(127, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 12:30:02'),
(128, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 12:30:24'),
(129, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 12:30:24'),
(130, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 20:13:25'),
(131, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 20:14:06'),
(132, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 20:14:06'),
(133, NULL, 'backup_deleted', 'Database backup deleted: backup_2025-11-11_22-51-19.sql', NULL, NULL, '2025-11-11 20:51:26'),
(134, NULL, 'backup_deleted', 'Database backup deleted: backup_2025-11-11_22-59-53.sql', NULL, NULL, '2025-11-11 21:00:05'),
(135, NULL, 'public_website_update', 'Updated homepage settings', NULL, NULL, '2025-11-11 21:05:12'),
(136, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 21:07:28'),
(137, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 21:25:44'),
(138, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 21:26:08'),
(139, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 21:26:33'),
(140, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 21:26:41'),
(141, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 21:36:00'),
(142, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 21:36:09'),
(143, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 21:36:29'),
(144, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 21:40:15'),
(145, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 21:41:26'),
(146, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 21:41:45'),
(147, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 21:44:06'),
(148, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 23:25:52'),
(149, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 23:26:02'),
(150, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 23:26:04'),
(151, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 23:26:26'),
(152, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 23:27:06'),
(153, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 23:28:42'),
(154, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 23:29:04'),
(155, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 23:29:14'),
(156, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 23:45:05'),
(157, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 23:45:19'),
(158, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-12 08:03:43'),
(159, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', '2025-11-12 08:05:47'),
(160, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-12 09:22:19'),
(161, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-12 09:23:37'),
(162, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-12 09:23:49'),
(163, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-12 09:35:13'),
(164, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-12 09:35:17'),
(165, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-12 12:48:18'),
(166, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-12 12:48:24'),
(167, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-12 13:55:27'),
(168, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-12 13:55:39'),
(169, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-12 14:24:53'),
(170, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-12 14:25:01'),
(171, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-12 14:25:15'),
(172, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-12 14:46:18'),
(173, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-12 14:48:08'),
(174, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-12 15:04:31'),
(175, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-12 16:05:38'),
(176, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-12 16:05:48'),
(177, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-12 16:43:29'),
(178, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-12 16:58:25'),
(179, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-12 16:59:55'),
(180, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-12 17:00:10'),
(181, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-12 17:00:27'),
(182, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-12 17:00:39'),
(183, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 13:36:03'),
(184, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 13:45:30'),
(185, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 13:45:48'),
(186, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 16:05:44'),
(187, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 17:03:05'),
(188, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 17:04:41'),
(189, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 17:13:25'),
(190, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 18:45:25'),
(191, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-14 07:44:14'),
(192, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-14 07:44:31'),
(193, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-14 07:58:20'),
(194, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-14 08:04:37'),
(195, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-14 08:04:46'),
(196, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-14 08:10:16'),
(197, NULL, 'public_website_update', 'Updated homepage settings', NULL, NULL, '2025-11-14 10:22:26'),
(198, NULL, 'public_website_update', 'Updated contact settings', NULL, NULL, '2025-11-14 10:23:21'),
(199, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-14 11:16:55'),
(200, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-14 11:17:24'),
(201, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-14 22:56:59'),
(202, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-15 02:13:02'),
(203, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-15 02:13:08'),
(204, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-15 10:54:36'),
(205, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-15 10:54:40'),
(206, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-15 10:58:01'),
(207, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-15 12:46:09'),
(209, 76, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-15 16:51:23'),
(210, 76, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-15 16:53:21'),
(211, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-15 19:46:02'),
(212, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-15 19:46:20'),
(213, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-16 07:32:06'),
(214, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-16 07:43:05'),
(215, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-16 08:42:37'),
(216, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-16 08:48:03'),
(217, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-16 10:04:29'),
(218, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-16 10:04:52'),
(219, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-16 10:06:13'),
(220, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-16 10:07:11'),
(221, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-16 10:10:09'),
(222, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-16 10:10:16'),
(223, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-16 10:14:55'),
(224, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-16 10:15:08'),
(225, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-16 10:15:53'),
(226, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-16 10:16:04'),
(227, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-16 10:20:31'),
(228, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-16 10:22:49'),
(229, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-16 10:28:27'),
(230, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-16 10:29:10'),
(231, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-16 10:43:03'),
(232, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-16 10:43:11'),
(233, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-16 14:22:40'),
(234, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-16 14:24:26'),
(235, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-16 16:17:10'),
(236, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-16 16:28:56'),
(237, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-16 17:07:23'),
(238, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-16 17:07:31'),
(239, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 08:43:07'),
(240, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 08:52:27'),
(241, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 08:52:45'),
(242, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 10:22:55'),
(243, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 10:23:00'),
(244, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 10:23:09'),
(245, 76, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 10:49:01'),
(246, 38, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 11:29:04'),
(247, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 12:08:28'),
(248, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 12:08:37'),
(249, 38, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 13:14:58'),
(250, 145, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 13:16:28'),
(251, 145, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 14:15:58'),
(252, 76, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 15:07:29'),
(253, 76, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 15:07:41'),
(254, 76, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 15:31:05'),
(255, 76, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 15:31:10'),
(256, 76, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 15:32:15'),
(257, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 15:34:32'),
(258, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 15:34:39'),
(259, NULL, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 15:42:07'),
(260, 76, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 15:42:44'),
(261, 76, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 15:48:01'),
(262, 76, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 16:10:08'),
(263, 146, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 16:10:19'),
(264, 146, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 16:11:01'),
(265, 73, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 16:16:10'),
(266, 73, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 16:18:08'),
(267, 146, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 16:18:40'),
(268, 73, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 16:47:17'),
(269, 73, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 16:47:50'),
(270, 146, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 16:48:12'),
(271, 146, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 16:49:26'),
(272, 38, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 16:49:35'),
(273, 146, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 16:50:52'),
(274, 76, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 09:18:02'),
(275, 143, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 09:29:09');
INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `details`, `ip_address`, `user_agent`, `created_at`) VALUES
(276, 76, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 09:43:09'),
(277, 76, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 09:43:18'),
(278, NULL, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 09:43:28'),
(279, 1, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 10:19:03'),
(280, 1, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 10:19:08'),
(282, 76, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 10:56:24'),
(283, 1, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 10:57:01'),
(284, 55, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 10:58:15'),
(285, 76, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 11:56:57'),
(286, 76, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 12:00:57'),
(287, 143, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 13:09:48'),
(288, 76, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 13:10:08'),
(289, 76, 'staff_routing', 'Routed to department directory based on role: department_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 13:10:09'),
(290, 76, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 13:21:41'),
(291, 76, 'staff_routing', 'Routed to department directory based on role: department_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 13:31:44'),
(292, 38, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 14:16:12'),
(293, 111, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 14:16:38'),
(294, 111, 'staff_routing', 'Routed to ict directory based on role: ict_director', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 14:16:38'),
(295, 76, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 14:26:02'),
(296, 146, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 14:27:57'),
(297, 146, 'staff_routing', 'Routed to lecturer directory based on role: lecturer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 14:27:57'),
(298, 146, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 14:31:43'),
(299, 76, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 14:31:59'),
(300, 76, 'staff_routing', 'Routed to department directory based on role: department_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 14:32:00'),
(301, 111, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 14:45:42'),
(302, 38, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 14:45:46'),
(303, 76, 'staff_routing', 'Routed to department directory based on role: department_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 15:31:09'),
(304, 76, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 15:31:45'),
(305, 1, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 15:57:59'),
(306, 76, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 18:20:51'),
(307, 76, 'staff_routing', 'Routed to department directory based on role: department_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 18:20:51'),
(308, 146, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 19:08:34'),
(309, 146, 'staff_routing', 'Routed to lecturer directory based on role: lecturer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 19:08:34'),
(310, 1, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 19:49:39'),
(311, 1, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 19:49:46'),
(312, 76, 'staff_routing', 'Routed to department directory based on role: department_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 19:50:10'),
(313, 76, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 15:21:09'),
(314, 76, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 15:21:10'),
(315, 76, 'staff_routing', 'Routed to department directory based on role: department_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 15:21:10'),
(316, 55, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 15:27:52'),
(317, 55, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 16:15:25'),
(318, 55, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 16:17:01'),
(319, 38, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 16:19:23'),
(320, 76, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 22:08:42'),
(321, 76, 'staff_routing', 'Routed to department directory based on role: department_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 22:08:42'),
(322, 146, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 22:20:02'),
(323, 146, 'staff_routing', 'Routed to lecturer directory based on role: lecturer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 22:20:02'),
(324, 146, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 22:21:36'),
(325, 1, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 22:21:43'),
(326, 76, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 22:36:55'),
(327, 76, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 22:45:07'),
(328, 76, 'staff_routing', 'Routed to department directory based on role: department_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-19 22:45:07'),
(329, 55, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 10:21:59'),
(330, 55, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 10:22:04'),
(331, 76, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 11:45:52'),
(332, 146, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 11:46:12'),
(333, 146, 'staff_routing', 'Routed to lecturer directory based on role: lecturer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 11:46:12'),
(334, 146, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 11:51:05'),
(335, 38, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 11:51:23'),
(336, 38, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 12:09:55'),
(337, 146, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 12:10:06'),
(338, 146, 'staff_routing', 'Routed to lecturer directory based on role: lecturer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 12:10:06'),
(339, 146, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 12:31:31'),
(340, 38, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 12:31:44'),
(341, 38, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 12:44:28'),
(342, 146, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 12:44:41'),
(343, 146, 'staff_routing', 'Routed to lecturer directory based on role: lecturer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 12:44:41'),
(344, 146, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 14:15:53'),
(345, 146, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 14:16:03'),
(346, 146, 'staff_routing', 'Routed to lecturer directory based on role: lecturer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 14:16:03'),
(347, 55, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 16:08:20'),
(348, 1, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 16:08:28'),
(349, 146, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 16:09:55'),
(350, 38, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 16:10:07'),
(351, 38, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 16:10:39'),
(352, 146, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 16:10:50'),
(353, 146, 'staff_routing', 'Routed to lecturer directory based on role: lecturer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 16:10:50'),
(354, 1, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 16:35:00'),
(355, 73, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 16:35:07'),
(356, 73, 'staff_routing', 'Routed to faculty directory based on role: faculty_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 16:35:08'),
(357, 73, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 16:36:59'),
(358, 1, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 16:37:03'),
(359, 146, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 17:26:30'),
(360, 146, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 17:27:06'),
(361, 146, 'staff_routing', 'Routed to lecturer directory based on role: lecturer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 17:27:06'),
(362, 146, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 17:27:26'),
(363, 146, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 17:27:37'),
(364, 146, 'staff_routing', 'Routed to lecturer directory based on role: lecturer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 17:27:37'),
(365, 146, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 18:35:54'),
(366, 38, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 18:36:12'),
(367, 38, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 18:42:35'),
(368, 146, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 18:42:48'),
(369, 146, 'staff_routing', 'Routed to lecturer directory based on role: lecturer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 18:42:48'),
(370, 1, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-21 09:14:42'),
(371, 1, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-21 09:14:46'),
(372, 146, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-21 09:25:28'),
(373, 146, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-21 09:25:39'),
(374, 146, 'staff_routing', 'Routed to lecturer directory based on role: lecturer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-21 09:25:39'),
(375, 146, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-21 11:24:01'),
(376, 146, 'staff_routing', 'Routed to lecturer directory based on role: lecturer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-21 11:24:01'),
(377, 146, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-21 13:49:24'),
(378, 146, 'staff_routing', 'Routed to lecturer directory based on role: lecturer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-21 13:49:24'),
(379, 1, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', '2025-11-21 14:14:10'),
(380, 1, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', '2025-11-21 14:14:16'),
(381, 76, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', '2025-11-21 14:28:01'),
(382, 38, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', '2025-11-21 14:28:30'),
(383, 38, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', '2025-11-21 14:30:12'),
(384, 76, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-21 14:30:27'),
(385, 76, 'staff_routing', 'Routed to department directory based on role: department_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-21 14:30:27'),
(386, 1, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', '2025-11-21 15:41:13'),
(387, 1, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', '2025-11-21 15:41:18'),
(388, 76, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 14:52:53'),
(389, 76, 'staff_routing', 'Routed to department directory based on role: department_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 14:52:55'),
(390, 146, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 14:55:03'),
(391, 146, 'staff_routing', 'Routed to lecturer directory based on role: lecturer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 14:55:03'),
(392, 1, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 15:57:29'),
(393, 76, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', '2025-11-25 16:20:33'),
(394, 76, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', '2025-11-25 16:20:41'),
(395, 76, 'staff_routing', 'Routed to department directory based on role: department_head', '::1', 'Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', '2025-11-25 16:20:41'),
(396, 146, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 17:58:22'),
(397, 146, 'staff_routing', 'Routed to lecturer directory based on role: lecturer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 17:58:22'),
(398, NULL, 'staff_routing', 'Routed to general directory based on role: staff', '::1', 'Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', '2025-11-25 18:06:02'),
(399, 146, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 19:02:27'),
(400, 76, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 19:02:50'),
(401, 76, 'staff_routing', 'Routed to department directory based on role: department_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 19:02:51'),
(402, 76, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 19:02:54'),
(403, 76, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 08:31:45'),
(404, 76, 'staff_routing', 'Routed to department directory based on role: department_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 08:31:46'),
(405, 1, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 08:38:05'),
(406, 146, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 08:44:34'),
(407, 146, 'staff_routing', 'Routed to lecturer directory based on role: lecturer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 08:44:34'),
(408, 1, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 09:43:56'),
(409, 146, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 09:47:35'),
(410, 146, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 09:57:06'),
(411, 146, 'staff_routing', 'Routed to lecturer directory based on role: lecturer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 09:57:07'),
(412, 146, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 19:47:34'),
(413, 76, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 19:48:09'),
(414, 76, 'staff_routing', 'Routed to department directory based on role: department_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 19:48:09'),
(415, 76, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 19:49:10'),
(416, 151, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 00:18:01'),
(417, 151, 'staff_routing', 'Routed to examination directory based on role: examinator', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 00:18:01'),
(418, 76, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 00:26:37'),
(419, 76, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 00:26:55'),
(420, 76, 'staff_routing', 'Routed to department directory based on role: department_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 00:27:00'),
(421, 1, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 01:04:55'),
(422, 1, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 01:05:01'),
(423, 151, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 02:28:32'),
(424, 151, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 02:32:57'),
(425, 151, 'staff_routing', 'Routed to examination directory based on role: examinator', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 02:32:57'),
(426, 151, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 02:39:51'),
(427, 1, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 02:40:03'),
(428, 76, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 02:41:04'),
(429, 76, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 13:22:02'),
(430, 76, 'staff_routing', 'Routed to department directory based on role: department_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 13:22:02'),
(431, 76, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 13:43:20'),
(432, 76, 'staff_routing', 'Routed to department directory based on role: department_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 13:43:20'),
(433, 76, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 13:43:26'),
(434, 146, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 13:43:35'),
(435, 146, 'staff_routing', 'Routed to lecturer directory based on role: lecturer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 13:43:36'),
(436, 1, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-27 13:52:36'),
(437, 76, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-01 10:23:50'),
(438, 76, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-01 10:24:01'),
(439, 76, 'staff_routing', 'Routed to department directory based on role: department_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-01 10:24:01'),
(440, 151, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-01 12:06:41'),
(441, 151, 'staff_routing', 'Routed to examination directory based on role: examinator', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-01 12:06:41'),
(442, 151, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-01 17:12:18'),
(443, 146, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-01 17:12:32'),
(444, 146, 'staff_routing', 'Routed to lecturer directory based on role: lecturer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-01 17:12:33'),
(445, 55, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-01 17:48:38'),
(446, 38, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-01 17:52:23'),
(447, 76, 'message_sent', 'Array', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-01 18:03:32'),
(448, 76, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-01 18:05:48'),
(449, 76, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-01 18:05:54'),
(450, 76, 'staff_routing', 'Routed to department directory based on role: department_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-01 18:05:54'),
(451, 55, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-03 08:15:19'),
(452, 146, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-03 08:17:04'),
(453, 146, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-03 08:26:46'),
(454, 146, 'staff_routing', 'Routed to lecturer directory based on role: lecturer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-03 08:26:46'),
(455, 146, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-03 10:08:58'),
(456, 146, 'staff_routing', 'Routed to lecturer directory based on role: lecturer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-03 10:08:58'),
(457, 1, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-03 10:14:46'),
(458, 1, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-03 10:50:51'),
(459, 139, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-03 10:51:01'),
(460, 76, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-03 11:17:36'),
(461, 112, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-03 11:19:24'),
(462, 112, 'staff_routing', 'Routed to registration directory based on role: director_academics', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-03 11:19:25'),
(463, 112, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-03 11:31:23'),
(464, 76, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-03 11:31:29'),
(465, 76, 'staff_routing', 'Routed to department directory based on role: department_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-03 11:31:29'),
(466, 76, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-03 11:31:42'),
(467, 112, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-03 11:31:48'),
(468, 112, 'staff_routing', 'Routed to registration directory based on role: director_academics', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-03 11:31:48'),
(469, 112, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-03 11:45:09'),
(470, 76, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-03 11:45:15'),
(471, 76, 'staff_routing', 'Routed to department directory based on role: department_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-03 11:45:15'),
(472, 112, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-03 11:48:22'),
(473, 112, 'staff_routing', 'Routed to registration directory based on role: director_academics', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-03 11:48:22'),
(474, 146, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-03 13:07:30'),
(475, 145, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-03 13:07:41'),
(476, 145, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-03 13:07:41'),
(477, 145, 'staff_routing', 'Routed to lecturer directory based on role: lecturer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-03 13:07:41'),
(478, 145, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-03 13:08:13'),
(479, 146, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-03 13:08:24'),
(480, 146, 'staff_routing', 'Routed to lecturer directory based on role: lecturer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-03 13:08:24'),
(481, 139, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 14:07:11'),
(482, 139, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 14:07:11'),
(483, 112, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 15:02:19'),
(484, 112, 'staff_routing', 'Routed to registration directory based on role: director_academics', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 15:02:20'),
(485, 109, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 18:09:02'),
(486, 109, 'staff_routing', 'Routed to blog directory based on role: blog_manager', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 18:09:02'),
(487, 139, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 18:10:42'),
(488, 139, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 18:10:47'),
(489, 76, 'staff_routing', 'Routed to department directory based on role: department_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 19:42:50'),
(490, 76, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 19:42:59'),
(491, 112, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 19:44:05'),
(492, 112, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 19:44:12'),
(493, 112, 'staff_routing', 'Routed to registration directory based on role: director_academics', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 19:44:12'),
(494, 76, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 19:44:25'),
(495, 76, 'staff_routing', 'Routed to department directory based on role: department_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 19:44:25'),
(496, 112, 'staff_routing', 'Routed to registration directory based on role: director_academics', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 20:52:17'),
(497, 109, 'staff_routing', 'Routed to blog directory based on role: blog_manager', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 20:53:12'),
(498, 112, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 21:06:06'),
(499, 115, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 21:07:33'),
(500, 115, 'staff_routing', 'Routed to supervisor directory based on role: lecturer_supervisor', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 21:07:33'),
(501, 115, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 21:08:48'),
(502, 117, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 21:09:01'),
(503, 117, 'staff_routing', 'Routed to finance directory based on role: finance', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 21:09:01'),
(504, 139, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 21:55:36'),
(505, 139, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 21:55:40'),
(506, 109, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-05 12:07:57'),
(507, 117, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-06 09:15:24'),
(508, 117, 'staff_routing', 'Routed to finance directory based on role: finance', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-06 09:15:24'),
(509, 109, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-06 09:15:37'),
(510, 109, 'staff_routing', 'Routed to blog directory based on role: blog_manager', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-06 09:15:37'),
(511, 139, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-06 09:17:21'),
(512, 146, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-06 09:23:24'),
(513, 146, 'staff_routing', 'Routed to lecturer directory based on role: lecturer', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-06 09:23:25'),
(514, 139, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-06 09:34:59'),
(515, 139, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-06 09:34:59'),
(516, 117, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-06 09:40:02'),
(517, 112, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-06 09:40:08'),
(518, 112, 'staff_routing', 'Routed to registration directory based on role: director_academics', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-06 09:40:08'),
(519, 112, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-06 09:51:28'),
(520, 117, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-06 09:51:35'),
(521, 117, 'staff_routing', 'Routed to finance directory based on role: finance', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-06 09:51:35'),
(522, 117, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-06 10:03:54'),
(523, 117, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-06 10:03:58'),
(524, 117, 'staff_routing', 'Routed to finance directory based on role: finance', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-06 10:03:58'),
(525, 139, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-06 13:27:35'),
(526, 139, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-06 13:27:38'),
(527, 76, 'staff_routing', 'Routed to department directory based on role: department_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-06 13:38:11'),
(528, 76, 'staff_routing', 'Routed to department directory based on role: department_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-06 13:38:11'),
(529, 76, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-06 13:38:17');
INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `details`, `ip_address`, `user_agent`, `created_at`) VALUES
(530, 76, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-06 13:38:22'),
(531, 76, 'staff_routing', 'Routed to department directory based on role: department_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-06 13:38:22'),
(532, 139, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-08 08:43:43'),
(533, 109, 'staff_routing', 'Routed to blog directory based on role: blog_manager', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-08 09:22:57'),
(534, 76, 'staff_routing', 'Routed to department directory based on role: department_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-08 09:26:29'),
(535, 117, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-08 09:55:33'),
(536, 117, 'staff_routing', 'Routed to finance directory based on role: finance', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-08 09:55:33'),
(537, 151, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-08 10:58:45'),
(538, 151, 'staff_routing', 'Routed to examination directory based on role: examinator', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-08 10:58:45'),
(539, 139, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-08 11:50:05'),
(540, 76, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-08 12:00:18'),
(541, 76, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-08 12:00:22'),
(542, 76, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-08 12:00:29'),
(543, 76, 'staff_routing', 'Routed to department directory based on role: department_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-08 12:00:30'),
(544, 151, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-08 13:27:47'),
(545, 151, 'staff_routing', 'Routed to examination directory based on role: examinator', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-08 13:27:47'),
(546, 139, 'logout', 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-08 13:39:05'),
(547, 139, 'login', 'User logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-08 13:39:09');

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `content` text NOT NULL,
  `target_audience` enum('all','students','lecturers','staff','class_specific','department_specific') DEFAULT 'all',
  `target_id` int(11) DEFAULT NULL,
  `priority` enum('low','medium','high','urgent') DEFAULT 'medium',
  `status` enum('draft','published','archived') DEFAULT 'draft',
  `created_by` int(11) NOT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `assignments`
--

CREATE TABLE `assignments` (
  `id` int(11) NOT NULL,
  `module_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `due_date` datetime NOT NULL,
  `max_marks` int(11) DEFAULT 100,
  `created_by` int(11) NOT NULL,
  `status` enum('draft','published','closed') DEFAULT 'draft',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `faculty_id` int(11) DEFAULT NULL,
  `department_id` int(11) DEFAULT NULL,
  `class_id` int(11) DEFAULT NULL,
  `lecturer_id` int(11) DEFAULT NULL,
  `academic_year` varchar(20) DEFAULT NULL,
  `semester` varchar(20) DEFAULT NULL,
  `time_slot` varchar(50) DEFAULT NULL,
  `assignment_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `assignment_submissions`
--

CREATE TABLE `assignment_submissions` (
  `id` int(11) NOT NULL,
  `assignment_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `comments` text DEFAULT NULL,
  `status` enum('submitted','late','graded') DEFAULT 'submitted',
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `attendance_logs`
--

CREATE TABLE `attendance_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `user_type` enum('student','lecturer','staff') NOT NULL,
  `attendance_type` enum('class','exam','general') DEFAULT 'class',
  `module_id` int(11) DEFAULT NULL,
  `exam_id` int(11) DEFAULT NULL,
  `class_id` int(11) DEFAULT NULL,
  `room_id` int(11) DEFAULT NULL,
  `method` enum('rfid','fingerprint','qr','manual') NOT NULL,
  `device_id` varchar(50) DEFAULT NULL,
  `status` enum('present','late','partial','absent') DEFAULT 'present',
  `check_in_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `check_out_time` timestamp NULL DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `attendance_logs`
--

INSERT INTO `attendance_logs` (`id`, `user_id`, `user_type`, `attendance_type`, `module_id`, `exam_id`, `class_id`, `room_id`, `method`, `device_id`, `status`, `check_in_time`, `check_out_time`, `notes`, `created_at`) VALUES
(4, 38, 'student', 'class', 7, NULL, 1, NULL, 'rfid', NULL, 'present', '2025-11-20 06:00:00', NULL, '', '2025-11-20 16:04:03'),
(5, 40, 'student', 'class', 7, NULL, 2, NULL, 'manual', NULL, 'present', '2025-11-20 16:07:00', NULL, '', '2025-11-20 16:07:19'),
(6, 3, 'student', 'class', 7, NULL, 1, NULL, 'rfid', NULL, 'present', '2025-11-20 06:00:00', NULL, '', '2025-11-20 16:32:59'),
(7, 143, 'student', 'class', NULL, NULL, 1, NULL, 'rfid', NULL, 'absent', '2025-11-20 06:00:00', NULL, 'Bulk entry - In: 08:00:00', '2025-11-20 17:23:55'),
(8, 40, 'student', 'class', 8, NULL, 2, NULL, 'manual', NULL, 'present', '2025-11-25 15:11:00', NULL, '', '2025-11-25 15:12:13'),
(9, 40, 'student', 'class', 7, NULL, 2, NULL, 'manual', NULL, 'partial', '2025-11-26 06:00:00', NULL, '', '2025-11-26 09:51:30'),
(10, 38, 'student', 'class', 7, NULL, 1, NULL, 'manual', NULL, 'late', '2025-11-26 06:00:00', NULL, '', '2025-11-26 09:52:53'),
(11, 149, 'student', 'class', 7, NULL, 2, NULL, 'manual', NULL, 'present', '2025-11-26 06:00:00', NULL, '', '2025-11-26 11:12:20');

-- --------------------------------------------------------

--
-- Table structure for table `attendance_summary`
--

CREATE TABLE `attendance_summary` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `user_type` enum('student','lecturer','staff') NOT NULL,
  `module_id` int(11) DEFAULT NULL,
  `class_id` int(11) DEFAULT NULL,
  `academic_year_id` int(11) NOT NULL,
  `semester_id` int(11) NOT NULL,
  `total_sessions` int(11) DEFAULT 0,
  `present_count` int(11) DEFAULT 0,
  `late_count` int(11) DEFAULT 0,
  `absent_count` int(11) DEFAULT 0,
  `attendance_percentage` decimal(5,2) DEFAULT 0.00,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `backup_logs`
--

CREATE TABLE `backup_logs` (
  `id` int(11) NOT NULL,
  `backup_type` enum('full','incremental','differential') NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_size` bigint(20) NOT NULL DEFAULT 0,
  `status` enum('success','failed','in_progress') NOT NULL,
  `error_message` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `blog_posts`
--

CREATE TABLE `blog_posts` (
  `id` int(11) NOT NULL,
  `author_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) DEFAULT NULL,
  `content` longtext DEFAULT NULL,
  `status` enum('draft','published','archived') DEFAULT 'draft',
  `published_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `classes`
--

CREATE TABLE `classes` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(20) NOT NULL,
  `faculty_id` int(11) NOT NULL,
  `department_id` int(11) NOT NULL,
  `semester` int(2) NOT NULL,
  `academic_year` varchar(9) NOT NULL,
  `program_type` enum('day','evening','weekend') DEFAULT 'day',
  `student_count` int(11) DEFAULT 0,
  `class_leader` varchar(100) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `boy_leader` varchar(255) DEFAULT NULL,
  `boy_leader_contact` varchar(255) DEFAULT NULL,
  `girl_leader` varchar(255) DEFAULT NULL,
  `girl_leader_contact` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `classes`
--

INSERT INTO `classes` (`id`, `name`, `code`, `faculty_id`, `department_id`, `semester`, `academic_year`, `program_type`, `student_count`, `class_leader`, `status`, `created_at`, `updated_at`, `boy_leader`, `boy_leader_contact`, `girl_leader`, `girl_leader_contact`) VALUES
(1, 'Computer Science Year 1', 'CS1-2024', 1, 1, 1, '2024-2025', 'day', 45, 'John Doe', 'active', '2025-10-17 15:15:38', '2025-10-17 15:15:38', NULL, NULL, NULL, NULL),
(2, 'Computer Science Year 2', 'CS2-2024', 1, 1, 1, '2024-2025', 'day', 38, 'Jane Smith', 'active', '2025-10-17 15:15:38', '2025-10-17 15:15:38', NULL, NULL, NULL, NULL),
(3, 'Information Technology Year 1', 'IT1-2024', 1, 2, 1, '2024-2025', 'day', 42, 'Bob Johnson', 'active', '2025-10-17 15:15:38', '2025-10-17 15:15:38', NULL, NULL, NULL, NULL),
(4, 'Business Administration Year 1', 'BA1-2024', 2, 3, 1, '2024-2025', 'day', 50, 'Alice Brown', 'active', '2025-10-17 15:15:38', '2025-10-17 15:15:38', NULL, NULL, NULL, NULL),
(5, 'Civil Engineering Year 1', 'CE1-2024', 3, 5, 1, '2024-2025', 'day', 35, 'Charlie Wilson', 'active', '2025-10-17 15:15:38', '2025-10-17 15:15:38', NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `class_assignments`
--

CREATE TABLE `class_assignments` (
  `id` int(11) NOT NULL,
  `faculty_id` int(11) DEFAULT NULL,
  `department_id` int(11) DEFAULT NULL,
  `class_id` int(11) NOT NULL,
  `module_id` int(11) NOT NULL,
  `time_slot` varchar(50) NOT NULL,
  `assignment_date` date NOT NULL,
  `lecturer_id` int(11) NOT NULL,
  `academic_year` varchar(20) NOT NULL,
  `semester` int(11) NOT NULL,
  `status` varchar(20) DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `class_assignments`
--

INSERT INTO `class_assignments` (`id`, `faculty_id`, `department_id`, `class_id`, `module_id`, `time_slot`, `assignment_date`, `lecturer_id`, `academic_year`, `semester`, `status`, `created_at`) VALUES
(41, 1, 1, 1, 8, ' - ', '2025-11-25', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:19'),
(42, 1, 1, 1, 8, ' - ', '2025-12-02', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:20'),
(43, 1, 1, 1, 8, ' - ', '2025-12-09', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:20'),
(44, 1, 1, 1, 8, ' - ', '2025-12-16', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:20'),
(45, 1, 1, 1, 8, ' - ', '2025-12-23', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:20'),
(46, 1, 1, 1, 8, ' - ', '2025-12-30', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:20'),
(47, 1, 1, 1, 8, ' - ', '2026-01-06', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:20'),
(48, 1, 1, 1, 8, ' - ', '2026-01-13', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:20'),
(49, 1, 1, 1, 8, ' - ', '2026-01-20', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:20'),
(50, 1, 1, 1, 8, ' - ', '2026-01-27', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:20'),
(51, 1, 1, 1, 8, ' - ', '2026-02-03', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:20'),
(52, 1, 1, 1, 8, ' - ', '2026-02-10', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:20'),
(53, 1, 1, 1, 8, ' - ', '2025-11-26', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:20'),
(54, 1, 1, 1, 8, ' - ', '2025-12-03', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:20'),
(55, 1, 1, 1, 8, ' - ', '2025-12-10', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:21'),
(56, 1, 1, 1, 8, ' - ', '2025-12-17', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:21'),
(57, 1, 1, 1, 8, ' - ', '2025-12-24', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:21'),
(58, 1, 1, 1, 8, ' - ', '2025-12-31', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:21'),
(59, 1, 1, 1, 8, ' - ', '2026-01-07', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:21'),
(60, 1, 1, 1, 8, ' - ', '2026-01-14', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:21'),
(61, 1, 1, 1, 8, ' - ', '2026-01-21', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:21'),
(62, 1, 1, 1, 8, ' - ', '2026-01-28', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:21'),
(63, 1, 1, 1, 8, ' - ', '2026-02-04', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:21'),
(64, 1, 1, 1, 8, ' - ', '2026-02-11', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:21'),
(65, 1, 1, 1, 8, ' - ', '2025-11-20', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:21'),
(66, 1, 1, 1, 8, ' - ', '2025-11-27', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:21'),
(67, 1, 1, 1, 8, ' - ', '2025-12-04', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:21'),
(68, 1, 1, 1, 8, ' - ', '2025-12-11', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:21'),
(69, 1, 1, 1, 8, ' - ', '2025-12-18', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:21'),
(70, 1, 1, 1, 8, ' - ', '2025-12-25', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:22'),
(71, 1, 1, 1, 8, ' - ', '2026-01-01', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:22'),
(72, 1, 1, 1, 8, ' - ', '2026-01-08', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:22'),
(73, 1, 1, 1, 8, ' - ', '2026-01-15', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:22'),
(74, 1, 1, 1, 8, ' - ', '2026-01-22', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:22'),
(75, 1, 1, 1, 8, ' - ', '2026-01-29', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:22'),
(76, 1, 1, 1, 8, ' - ', '2026-02-05', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:22'),
(77, 1, 1, 1, 8, ' - ', '2026-02-12', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:22'),
(78, 1, 1, 1, 8, ' - ', '2025-11-21', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:22'),
(79, 1, 1, 1, 8, ' - ', '2025-11-28', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:22'),
(80, 1, 1, 1, 8, ' - ', '2025-12-05', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:22'),
(81, 1, 1, 1, 8, ' - ', '2025-12-12', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:22'),
(82, 1, 1, 1, 8, ' - ', '2025-12-19', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:22'),
(83, 1, 1, 1, 8, ' - ', '2025-12-26', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:23'),
(84, 1, 1, 1, 8, ' - ', '2026-01-02', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:23'),
(85, 1, 1, 1, 8, ' - ', '2026-01-09', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:23'),
(86, 1, 1, 1, 8, ' - ', '2026-01-16', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:23'),
(87, 1, 1, 1, 8, ' - ', '2026-01-23', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:23'),
(88, 1, 1, 1, 8, ' - ', '2026-01-30', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:23'),
(89, 1, 1, 1, 8, ' - ', '2026-02-06', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:23'),
(90, 1, 1, 1, 8, ' - ', '2026-02-13', 9, '2025/2026', 1, 'active', '2025-11-20 11:36:23'),
(91, 1, 1, 2, 7, ' - ', '2025-11-25', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:49'),
(92, 1, 1, 2, 7, ' - ', '2025-12-02', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:49'),
(93, 1, 1, 2, 7, ' - ', '2025-12-09', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:49'),
(94, 1, 1, 2, 7, ' - ', '2025-12-16', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:49'),
(95, 1, 1, 2, 7, ' - ', '2025-12-23', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:49'),
(96, 1, 1, 2, 7, ' - ', '2025-12-30', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:50'),
(97, 1, 1, 2, 7, ' - ', '2026-01-06', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:50'),
(98, 1, 1, 2, 7, ' - ', '2026-01-13', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:50'),
(99, 1, 1, 2, 7, ' - ', '2026-01-20', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:50'),
(100, 1, 1, 2, 7, ' - ', '2026-01-27', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:50'),
(101, 1, 1, 2, 7, ' - ', '2026-02-03', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:50'),
(102, 1, 1, 2, 7, ' - ', '2026-02-10', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:50'),
(103, 1, 1, 2, 7, ' - ', '2026-02-17', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:50'),
(104, 1, 1, 2, 7, ' - ', '2025-11-26', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:50'),
(105, 1, 1, 2, 7, ' - ', '2025-12-03', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:51'),
(106, 1, 1, 2, 7, ' - ', '2025-12-10', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:51'),
(107, 1, 1, 2, 7, ' - ', '2025-12-17', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:51'),
(108, 1, 1, 2, 7, ' - ', '2025-12-24', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:51'),
(109, 1, 1, 2, 7, ' - ', '2025-12-31', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:51'),
(110, 1, 1, 2, 7, ' - ', '2026-01-07', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:51'),
(111, 1, 1, 2, 7, ' - ', '2026-01-14', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:51'),
(112, 1, 1, 2, 7, ' - ', '2026-01-21', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:51'),
(113, 1, 1, 2, 7, ' - ', '2026-01-28', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:51'),
(114, 1, 1, 2, 7, ' - ', '2026-02-04', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:51'),
(115, 1, 1, 2, 7, ' - ', '2026-02-11', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:51'),
(116, 1, 1, 2, 7, ' - ', '2026-02-18', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:51'),
(117, 1, 1, 2, 7, ' - ', '2025-11-20', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:51'),
(118, 1, 1, 2, 7, ' - ', '2025-11-27', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:51'),
(119, 1, 1, 2, 7, ' - ', '2025-12-04', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:52'),
(120, 1, 1, 2, 7, ' - ', '2025-12-11', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:52'),
(121, 1, 1, 2, 7, ' - ', '2025-12-18', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:52'),
(122, 1, 1, 2, 7, ' - ', '2025-12-25', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:52'),
(123, 1, 1, 2, 7, ' - ', '2026-01-01', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:52'),
(124, 1, 1, 2, 7, ' - ', '2026-01-08', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:52'),
(125, 1, 1, 2, 7, ' - ', '2026-01-15', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:52'),
(126, 1, 1, 2, 7, ' - ', '2026-01-22', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:52'),
(127, 1, 1, 2, 7, ' - ', '2026-01-29', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:52'),
(128, 1, 1, 2, 7, ' - ', '2026-02-05', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:52'),
(129, 1, 1, 2, 7, ' - ', '2026-02-12', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:52'),
(130, 1, 1, 2, 7, ' - ', '2026-02-19', 5, '2024/2025', 1, 'active', '2025-11-20 11:41:52'),
(521, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2025-11-24', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:38'),
(522, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2025-12-01', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:38'),
(523, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2025-12-08', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:38'),
(524, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2025-12-15', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:38'),
(525, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2025-12-22', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:38'),
(526, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2025-12-29', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:38'),
(527, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2026-01-05', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:39'),
(528, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2026-01-12', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:39'),
(529, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2026-01-19', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:39'),
(530, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2026-01-26', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:39'),
(531, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2026-02-02', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:39'),
(532, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2026-02-09', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:39'),
(533, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2026-02-16', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:39'),
(534, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2025-11-25', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:39'),
(535, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2025-12-02', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:39'),
(536, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2025-12-09', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:40'),
(537, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2025-12-16', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:40'),
(538, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2025-12-23', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:40'),
(539, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2025-12-30', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:40'),
(540, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2026-01-06', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:40'),
(541, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2026-01-13', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:40'),
(542, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2026-01-20', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:40'),
(543, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2026-01-27', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:40'),
(544, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2026-02-03', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:40'),
(545, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2026-02-10', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:40'),
(546, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2026-02-17', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:40'),
(547, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2025-11-26', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:40'),
(548, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2025-12-03', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:40'),
(549, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2025-12-10', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:40'),
(550, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2025-12-17', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:40'),
(551, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2025-12-24', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:40'),
(552, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2025-12-31', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:41'),
(553, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2026-01-07', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:41'),
(554, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2026-01-14', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:41'),
(555, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2026-01-21', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:41'),
(556, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2026-01-28', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:41'),
(557, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2026-02-04', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:41'),
(558, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2026-02-11', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:41'),
(559, 1, 1, 2, 8, '08:00:00 - 12:30:00', '2026-02-18', 5, '2025/2026', 1, 'active', '2025-11-21 17:16:41'),
(560, 1, 1, 2, 8, ' - ', '2025-11-24', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:11'),
(561, 1, 1, 2, 8, ' - ', '2025-12-01', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:11'),
(562, 1, 1, 2, 8, ' - ', '2025-12-08', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:11'),
(563, 1, 1, 2, 8, ' - ', '2025-12-15', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:11'),
(564, 1, 1, 2, 8, ' - ', '2025-12-22', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:11'),
(565, 1, 1, 2, 8, ' - ', '2025-12-29', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:12'),
(566, 1, 1, 2, 8, ' - ', '2026-01-05', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:12'),
(567, 1, 1, 2, 8, ' - ', '2026-01-12', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:12'),
(568, 1, 1, 2, 8, ' - ', '2026-01-19', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:12'),
(569, 1, 1, 2, 8, ' - ', '2026-01-26', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:12'),
(570, 1, 1, 2, 8, ' - ', '2026-02-02', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:12'),
(571, 1, 1, 2, 8, ' - ', '2026-02-09', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:12'),
(572, 1, 1, 2, 8, ' - ', '2026-02-16', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:12'),
(573, 1, 1, 2, 8, ' - ', '2025-11-25', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:12'),
(574, 1, 1, 2, 8, ' - ', '2025-12-02', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:12'),
(575, 1, 1, 2, 8, ' - ', '2025-12-09', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:13'),
(576, 1, 1, 2, 8, ' - ', '2025-12-16', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:13'),
(577, 1, 1, 2, 8, ' - ', '2025-12-23', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:13'),
(578, 1, 1, 2, 8, ' - ', '2025-12-30', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:13'),
(579, 1, 1, 2, 8, ' - ', '2026-01-06', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:13'),
(580, 1, 1, 2, 8, ' - ', '2026-01-13', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:13'),
(581, 1, 1, 2, 8, ' - ', '2026-01-20', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:13'),
(582, 1, 1, 2, 8, ' - ', '2026-01-27', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:13'),
(583, 1, 1, 2, 8, ' - ', '2026-02-03', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:13'),
(584, 1, 1, 2, 8, ' - ', '2026-02-10', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:13'),
(585, 1, 1, 2, 8, ' - ', '2026-02-17', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:13'),
(586, 1, 1, 2, 8, ' - ', '2025-11-26', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:13'),
(587, 1, 1, 2, 8, ' - ', '2025-12-03', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:14'),
(588, 1, 1, 2, 8, ' - ', '2025-12-10', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:14'),
(589, 1, 1, 2, 8, ' - ', '2025-12-17', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:14'),
(590, 1, 1, 2, 8, ' - ', '2025-12-24', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:14'),
(591, 1, 1, 2, 8, ' - ', '2025-12-31', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:14'),
(592, 1, 1, 2, 8, ' - ', '2026-01-07', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:14'),
(593, 1, 1, 2, 8, ' - ', '2026-01-14', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:14'),
(594, 1, 1, 2, 8, ' - ', '2026-01-21', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:14'),
(595, 1, 1, 2, 8, ' - ', '2026-01-28', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:15'),
(596, 1, 1, 2, 8, ' - ', '2026-02-04', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:15'),
(597, 1, 1, 2, 8, ' - ', '2026-02-11', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:15'),
(598, 1, 1, 2, 8, ' - ', '2026-02-18', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:15'),
(599, 1, 1, 2, 8, ' - ', '2025-11-27', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:15'),
(600, 1, 1, 2, 8, ' - ', '2025-12-04', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:15'),
(601, 1, 1, 2, 8, ' - ', '2025-12-11', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:15'),
(602, 1, 1, 2, 8, ' - ', '2025-12-18', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:15'),
(603, 1, 1, 2, 8, ' - ', '2025-12-25', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:16'),
(604, 1, 1, 2, 8, ' - ', '2026-01-01', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:16'),
(605, 1, 1, 2, 8, ' - ', '2026-01-08', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:16'),
(606, 1, 1, 2, 8, ' - ', '2026-01-15', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:16'),
(607, 1, 1, 2, 8, ' - ', '2026-01-22', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:16'),
(608, 1, 1, 2, 8, ' - ', '2026-01-29', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:16'),
(609, 1, 1, 2, 8, ' - ', '2026-02-05', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:16'),
(610, 1, 1, 2, 8, ' - ', '2026-02-12', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:16'),
(611, 1, 1, 2, 8, ' - ', '2026-02-19', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:16'),
(612, 1, 1, 2, 8, ' - ', '2025-11-21', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:16'),
(613, 1, 1, 2, 8, ' - ', '2025-11-28', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:16'),
(614, 1, 1, 2, 8, ' - ', '2025-12-05', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:16'),
(615, 1, 1, 2, 8, ' - ', '2025-12-12', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:17'),
(616, 1, 1, 2, 8, ' - ', '2025-12-19', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:17'),
(617, 1, 1, 2, 8, ' - ', '2025-12-26', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:17'),
(618, 1, 1, 2, 8, ' - ', '2026-01-02', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:17'),
(619, 1, 1, 2, 8, ' - ', '2026-01-09', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:17'),
(620, 1, 1, 2, 8, ' - ', '2026-01-16', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:17'),
(621, 1, 1, 2, 8, ' - ', '2026-01-23', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:17'),
(622, 1, 1, 2, 8, ' - ', '2026-01-30', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:17'),
(623, 1, 1, 2, 8, ' - ', '2026-02-06', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:17'),
(624, 1, 1, 2, 8, ' - ', '2026-02-13', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:17'),
(625, 1, 1, 2, 8, ' - ', '2026-02-20', 9, '2025/2026', 1, 'active', '2025-11-21 17:37:17'),
(626, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2025-11-24', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:54'),
(627, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2025-12-01', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:54'),
(628, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2025-12-08', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:54'),
(629, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2025-12-15', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:54'),
(630, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2025-12-22', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:54'),
(631, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2025-12-29', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:54'),
(632, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2026-01-05', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:54'),
(633, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2026-01-12', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:54'),
(634, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2026-01-19', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:55'),
(635, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2026-01-26', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:55'),
(636, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2026-02-02', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:55'),
(637, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2026-02-09', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:55'),
(638, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2026-02-16', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:55'),
(639, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2025-11-25', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:55'),
(640, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2025-12-02', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:55'),
(641, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2025-12-09', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:55'),
(642, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2025-12-16', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:55'),
(643, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2025-12-23', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:55'),
(644, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2025-12-30', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:55'),
(645, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2026-01-06', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:55'),
(646, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2026-01-13', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:55'),
(647, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2026-01-20', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:55'),
(648, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2026-01-27', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:56'),
(649, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2026-02-03', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:56'),
(650, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2026-02-10', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:56'),
(651, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2026-02-17', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:56'),
(652, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2025-11-26', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:56'),
(653, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2025-12-03', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:56'),
(654, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2025-12-10', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:57'),
(655, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2025-12-17', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:57'),
(656, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2025-12-24', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:57'),
(657, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2025-12-31', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:57'),
(658, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2026-01-07', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:57'),
(659, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2026-01-14', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:57'),
(660, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2026-01-21', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:57'),
(661, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2026-01-28', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:57'),
(662, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2026-02-04', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:57'),
(663, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2026-02-11', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:57'),
(664, 1, 1, 1, 8, '18:00:00 - 19:30:00', '2026-02-18', 9, '2025/2026', 1, 'active', '2025-11-21 17:43:57'),
(665, 1, 1, 1, 8, '08:00:00 - 10:00:00', '2025-11-22', 5, '2025/2026', 1, 'active', '2025-11-21 17:47:24'),
(666, 1, 1, 1, 8, '08:00:00 - 10:00:00', '2025-11-29', 5, '2025/2026', 1, 'active', '2025-11-21 17:47:24'),
(667, 1, 1, 1, 8, '08:00:00 - 10:00:00', '2025-12-06', 5, '2025/2026', 1, 'active', '2025-11-21 17:47:24'),
(668, 1, 1, 1, 8, '08:00:00 - 10:00:00', '2025-12-13', 5, '2025/2026', 1, 'active', '2025-11-21 17:47:24'),
(669, 1, 1, 1, 8, '08:00:00 - 10:00:00', '2025-12-20', 5, '2025/2026', 1, 'active', '2025-11-21 17:47:24'),
(670, 1, 1, 1, 8, '08:00:00 - 10:00:00', '2025-12-27', 5, '2025/2026', 1, 'active', '2025-11-21 17:47:24'),
(671, 1, 1, 1, 8, '08:00:00 - 10:00:00', '2026-01-03', 5, '2025/2026', 1, 'active', '2025-11-21 17:47:24'),
(672, 1, 1, 1, 8, '08:00:00 - 10:00:00', '2026-01-10', 5, '2025/2026', 1, 'active', '2025-11-21 17:47:24'),
(673, 1, 1, 1, 8, '08:00:00 - 10:00:00', '2026-01-17', 5, '2025/2026', 1, 'active', '2025-11-21 17:47:24'),
(674, 1, 1, 1, 8, '08:00:00 - 10:00:00', '2026-01-24', 5, '2025/2026', 1, 'active', '2025-11-21 17:47:25'),
(675, 1, 1, 1, 8, '08:00:00 - 10:00:00', '2026-01-31', 5, '2025/2026', 1, 'active', '2025-11-21 17:47:25'),
(676, 1, 1, 1, 8, '08:00:00 - 10:00:00', '2026-02-07', 5, '2025/2026', 1, 'active', '2025-11-21 17:47:25'),
(677, 1, 1, 1, 8, '08:00:00 - 10:00:00', '2026-02-14', 5, '2025/2026', 1, 'active', '2025-11-21 17:47:25'),
(678, 1, 1, 1, 8, '08:00:00 - 10:00:00', '2026-02-21', 5, '2025/2026', 1, 'active', '2025-11-21 17:47:25'),
(679, 1, 1, 1, 8, '08:00:00 - 10:00:00', '2025-11-23', 5, '2025/2026', 1, 'active', '2025-11-21 17:47:25'),
(680, 1, 1, 1, 8, '08:00:00 - 10:00:00', '2025-11-30', 5, '2025/2026', 1, 'active', '2025-11-21 17:47:25'),
(681, 1, 1, 1, 8, '08:00:00 - 10:00:00', '2025-12-07', 5, '2025/2026', 1, 'active', '2025-11-21 17:47:25'),
(682, 1, 1, 1, 8, '08:00:00 - 10:00:00', '2025-12-14', 5, '2025/2026', 1, 'active', '2025-11-21 17:47:25'),
(683, 1, 1, 1, 8, '08:00:00 - 10:00:00', '2025-12-21', 5, '2025/2026', 1, 'active', '2025-11-21 17:47:25'),
(684, 1, 1, 1, 8, '08:00:00 - 10:00:00', '2025-12-28', 5, '2025/2026', 1, 'active', '2025-11-21 17:47:25'),
(685, 1, 1, 1, 8, '08:00:00 - 10:00:00', '2026-01-04', 5, '2025/2026', 1, 'active', '2025-11-21 17:47:25'),
(686, 1, 1, 1, 8, '08:00:00 - 10:00:00', '2026-01-11', 5, '2025/2026', 1, 'active', '2025-11-21 17:47:25'),
(687, 1, 1, 1, 8, '08:00:00 - 10:00:00', '2026-01-18', 5, '2025/2026', 1, 'active', '2025-11-21 17:47:25'),
(688, 1, 1, 1, 8, '08:00:00 - 10:00:00', '2026-01-25', 5, '2025/2026', 1, 'active', '2025-11-21 17:47:26'),
(689, 1, 1, 1, 8, '08:00:00 - 10:00:00', '2026-02-01', 5, '2025/2026', 1, 'active', '2025-11-21 17:47:26'),
(690, 1, 1, 1, 8, '08:00:00 - 10:00:00', '2026-02-08', 5, '2025/2026', 1, 'active', '2025-11-21 17:47:26'),
(691, 1, 1, 1, 8, '08:00:00 - 10:00:00', '2026-02-15', 5, '2025/2026', 1, 'active', '2025-11-21 17:47:26'),
(824, 1, 1, 2, 1, '08:00 - 12:30', '2025-11-24', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:32'),
(825, 1, 1, 2, 1, '08:00 - 12:30', '2025-12-01', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:32'),
(826, 1, 1, 2, 1, '08:00 - 12:30', '2025-12-08', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:32'),
(827, 1, 1, 2, 1, '08:00 - 12:30', '2025-12-15', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:32'),
(828, 1, 1, 2, 1, '08:00 - 12:30', '2025-12-22', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:32'),
(829, 1, 1, 2, 1, '08:00 - 12:30', '2025-12-29', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:32'),
(830, 1, 1, 2, 1, '08:00 - 12:30', '2026-01-05', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:33'),
(831, 1, 1, 2, 1, '08:00 - 12:30', '2026-01-12', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:33'),
(832, 1, 1, 2, 1, '08:00 - 12:30', '2026-01-19', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:33'),
(833, 1, 1, 2, 1, '08:00 - 12:30', '2026-01-26', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:33'),
(834, 1, 1, 2, 1, '08:00 - 12:30', '2026-02-02', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:33'),
(835, 1, 1, 2, 1, '08:00 - 12:30', '2026-02-09', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:33'),
(836, 1, 1, 2, 1, '08:00 - 12:30', '2026-02-16', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:33'),
(837, 1, 1, 2, 1, '08:00 - 12:30', '2025-11-25', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:33'),
(838, 1, 1, 2, 1, '08:00 - 12:30', '2025-12-02', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:33'),
(839, 1, 1, 2, 1, '08:00 - 12:30', '2025-12-09', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:33'),
(840, 1, 1, 2, 1, '08:00 - 12:30', '2025-12-16', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:33'),
(841, 1, 1, 2, 1, '08:00 - 12:30', '2025-12-23', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:33'),
(842, 1, 1, 2, 1, '08:00 - 12:30', '2025-12-30', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:33'),
(843, 1, 1, 2, 1, '08:00 - 12:30', '2026-01-06', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:33'),
(844, 1, 1, 2, 1, '08:00 - 12:30', '2026-01-13', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:33'),
(845, 1, 1, 2, 1, '08:00 - 12:30', '2026-01-20', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:34'),
(846, 1, 1, 2, 1, '08:00 - 12:30', '2026-01-27', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:34'),
(847, 1, 1, 2, 1, '08:00 - 12:30', '2026-02-03', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:34'),
(848, 1, 1, 2, 1, '08:00 - 12:30', '2026-02-10', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:34'),
(849, 1, 1, 2, 1, '08:00 - 12:30', '2026-02-17', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:34'),
(850, 1, 1, 2, 1, '08:00 - 12:30', '2025-11-26', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:34'),
(851, 1, 1, 2, 1, '08:00 - 12:30', '2025-12-03', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:34'),
(852, 1, 1, 2, 1, '08:00 - 12:30', '2025-12-10', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:34'),
(853, 1, 1, 2, 1, '08:00 - 12:30', '2025-12-17', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:34'),
(854, 1, 1, 2, 1, '08:00 - 12:30', '2025-12-24', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:34'),
(855, 1, 1, 2, 1, '08:00 - 12:30', '2025-12-31', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:35'),
(856, 1, 1, 2, 1, '08:00 - 12:30', '2026-01-07', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:35'),
(857, 1, 1, 2, 1, '08:00 - 12:30', '2026-01-14', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:35'),
(858, 1, 1, 2, 1, '08:00 - 12:30', '2026-01-21', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:35'),
(859, 1, 1, 2, 1, '08:00 - 12:30', '2026-01-28', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:35'),
(860, 1, 1, 2, 1, '08:00 - 12:30', '2026-02-04', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:35'),
(861, 1, 1, 2, 1, '08:00 - 12:30', '2026-02-11', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:35'),
(862, 1, 1, 2, 1, '08:00 - 12:30', '2026-02-18', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:35'),
(863, 1, 1, 2, 1, '08:00 - 12:30', '2025-11-27', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:35'),
(864, 1, 1, 2, 1, '08:00 - 12:30', '2025-12-04', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:35'),
(865, 1, 1, 2, 1, '08:00 - 12:30', '2025-12-11', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:35'),
(866, 1, 1, 2, 1, '08:00 - 12:30', '2025-12-18', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:35'),
(867, 1, 1, 2, 1, '08:00 - 12:30', '2025-12-25', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:36'),
(868, 1, 1, 2, 1, '08:00 - 12:30', '2026-01-01', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:36'),
(869, 1, 1, 2, 1, '08:00 - 12:30', '2026-01-08', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:36'),
(870, 1, 1, 2, 1, '08:00 - 12:30', '2026-01-15', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:36'),
(871, 1, 1, 2, 1, '08:00 - 12:30', '2026-01-22', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:36'),
(872, 1, 1, 2, 1, '08:00 - 12:30', '2026-01-29', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:36'),
(873, 1, 1, 2, 1, '08:00 - 12:30', '2026-02-05', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:36'),
(874, 1, 1, 2, 1, '08:00 - 12:30', '2026-02-12', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:36'),
(875, 1, 1, 2, 1, '08:00 - 12:30', '2026-02-19', 9, '2025/2026', 1, 'active', '2025-11-21 19:18:36');

-- --------------------------------------------------------

--
-- Table structure for table `class_modules`
--

CREATE TABLE `class_modules` (
  `id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `module_id` int(11) NOT NULL,
  `lecturer_id` int(11) DEFAULT NULL,
  `academic_year` varchar(20) NOT NULL,
  `semester` int(11) NOT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `assigned_date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `class_modules`
--

INSERT INTO `class_modules` (`id`, `class_id`, `module_id`, `lecturer_id`, `academic_year`, `semester`, `status`, `assigned_date`, `created_at`, `updated_at`) VALUES
(1, 2, 7, 9, '2025/2026', 1, 'active', '2025-11-20', '2025-11-20 11:27:28', '2025-11-20 11:29:31'),
(3, 1, 8, 9, '2025/2026', 1, 'active', '2025-11-20', '2025-11-20 11:36:19', '2025-11-20 11:36:19'),
(4, 2, 7, 5, '2024/2025', 1, 'active', '2025-11-20', '2025-11-20 11:41:49', '2025-11-20 11:41:49'),
(5, 1, 1, 8, '', 0, 'active', '0000-00-00', '2025-11-20 15:49:15', '2025-11-20 15:49:15'),
(6, 2, 1, 8, '', 0, 'active', '0000-00-00', '2025-11-20 15:49:15', '2025-11-20 15:49:15'),
(8, 2, 8, 5, '2025/2026', 1, 'active', '2025-11-21', '2025-11-21 17:16:08', '2025-11-21 17:16:08'),
(9, 2, 1, 5, '2025/2026', 1, 'active', '2025-11-21', '2025-11-21 18:23:28', '2025-11-21 18:23:28');

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` int(11) NOT NULL,
  `faculty_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(10) NOT NULL,
  `description` text DEFAULT NULL,
  `hod_name` varchar(100) DEFAULT NULL,
  `hod_email` varchar(100) DEFAULT NULL,
  `hod_phone` varchar(20) DEFAULT NULL,
  `location` varchar(100) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `faculty_id`, `name`, `code`, `description`, `hod_name`, `hod_email`, `hod_phone`, `location`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 'Computer Science', 'CS', 'Computer Science and Software Engineering', 'Dr. Alice Brown', 'hod.cs@ines.ac.rw', '+250 788 234 567', 'Building A, Floor 3, Room 301', 'active', '2025-10-17 15:15:37', '2025-10-17 15:15:37'),
(2, 1, 'Information Technology', 'IT', 'Information Technology and Systems', 'Dr. Bob Wilsont', 'hod.it@ines.ac.rw', '+250 788 234 568', 'Building A, Floor 3, Room 302', 'active', '2025-10-17 15:15:37', '2025-11-09 09:45:01'),
(3, 2, 'Business Administration', 'BA', 'Business Administration and Management', 'Dr. Carol Davis', 'hod.ba@ines.ac.rw', '+250 788 234 569', 'Building B, Floor 2, Room 201', 'active', '2025-10-17 15:15:37', '2025-11-14 08:41:33'),
(4, 2, 'Economics', 'ECON', 'Economics and Financial Studies', 'Dr. David Miller', 'hod.econ@ines.ac.rw', '+250 788 234 570', 'Building B, Floor 2, Room 202', 'active', '2025-10-17 15:15:37', '2025-11-16 08:51:01'),
(5, 3, 'Civil Engineering', 'CE', 'Civil and Environmental Engineering', 'Dr. Eva Garcia', 'hod.ce@ines.ac.rw', '+250 788 234 571', 'Building C, Floor 1, Room 101', 'active', '2025-10-17 15:15:37', '2025-10-17 15:15:37'),
(6, 1, 'Information Systems', 'IS', 'Department of Information Systems Management', 'Prof. Mark Davis', NULL, NULL, NULL, 'active', '2025-10-17 22:17:37', '2025-10-17 22:17:37'),
(7, 2, 'Business Management', 'BM', 'Department of Business Management', 'Prof. Lisa Garcia', NULL, NULL, NULL, 'active', '2025-10-17 22:17:37', '2025-10-17 22:17:37'),
(10, 1, 'computer sciencee', 'BAT', '', 'Prof. Lisa Garcia', 'niyomungerijeanjacques@gmail.com', '0785750117', 'Building A, Ground Floor', 'active', '2025-10-20 16:21:26', '2025-10-20 16:21:26'),
(13, 13, 'English center', 'EL', '', 'Dr. Carol jacques', 'niyomungerijeanjacques@gmail.com', '0785750117', 'civil block', 'active', '2025-11-09 09:11:25', '2025-11-09 09:21:53');

-- --------------------------------------------------------

--
-- Table structure for table `department_settings`
--

CREATE TABLE `department_settings` (
  `id` int(11) NOT NULL,
  `department_id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` longtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `devices`
--

CREATE TABLE `devices` (
  `id` int(11) NOT NULL,
  `device_id` varchar(50) NOT NULL,
  `name` varchar(100) NOT NULL,
  `type` enum('rfid_reader','fingerprint_scanner','qr_scanner','combined') DEFAULT 'combined',
  `location` varchar(100) DEFAULT NULL,
  `room_id` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `mac_address` varchar(17) DEFAULT NULL,
  `firmware_version` varchar(20) DEFAULT NULL,
  `last_seen` timestamp NULL DEFAULT NULL,
  `status` enum('online','offline','maintenance') DEFAULT 'offline',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `devices`
--

INSERT INTO `devices` (`id`, `device_id`, `name`, `type`, `location`, `room_id`, `ip_address`, `mac_address`, `firmware_version`, `last_seen`, `status`, `created_at`, `updated_at`) VALUES
(1, 'RFID001', 'Main Entrance RFID Reader', 'rfid_reader', 'Main Building Entrance', 1, '192.168.1.101', 'AA:BB:CC:11:22:33', '1.2.0', '2025-10-17 22:06:48', 'online', '2025-10-17 22:06:48', '2025-10-17 22:06:48'),
(2, 'FP001', 'Library Fingerprint Scanner', 'fingerprint_scanner', 'Library Entrance', 2, '192.168.1.102', 'AA:BB:CC:11:22:34', '2.1.0', '2025-10-17 22:06:48', 'online', '2025-10-17 22:06:48', '2025-10-17 22:06:48'),
(3, 'QR001', 'Cafeteria QR Scanner', 'qr_scanner', 'Cafeteria Entrance', 3, '192.168.1.103', 'AA:BB:CC:11:22:35', '1.0.5', '2025-10-17 22:06:48', 'online', '2025-10-17 22:06:48', '2025-10-17 22:06:48'),
(4, 'COMBO001', 'IT Lab Multi-Scanner', 'combined', 'IT Lab Entrance', 4, '192.168.1.104', 'AA:BB:CC:11:22:36', '3.0.1', '2025-10-17 22:06:48', 'online', '2025-10-17 22:06:48', '2025-10-17 22:06:48');

-- --------------------------------------------------------

--
-- Table structure for table `events`
--

CREATE TABLE `events` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `location` varchar(100) DEFAULT NULL,
  `organizer` varchar(150) DEFAULT NULL,
  `max_participants` int(11) DEFAULT NULL,
  `registration_required` tinyint(1) DEFAULT 0,
  `registration_deadline` date DEFAULT NULL,
  `category` enum('academic','social','sports','cultural','administrative') DEFAULT 'academic',
  `created_by` int(11) NOT NULL,
  `status` enum('scheduled','ongoing','completed','cancelled') DEFAULT 'scheduled',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `events`
--

INSERT INTO `events` (`id`, `title`, `description`, `start_date`, `end_date`, `start_time`, `end_time`, `location`, `organizer`, `max_participants`, `registration_required`, `registration_deadline`, `category`, `created_by`, `status`, `created_at`, `updated_at`) VALUES
(16, 'testing', '<font color=\"#00ff00\"><span class=\"Yjhzub\" jscontroller=\"zYmgkd\" jsuid=\"GA8Jec_c\" style=\"font-weight: 700; font-family: &quot;Google Sans&quot;, Roboto, Arial, sans-serif;\">attendance system</span><span style=\"font-family: &quot;Google Sans&quot;, Roboto, Arial, sans-serif;\">&nbsp;</span></font><div><mark class=\"HxTRcb\" jscontroller=\"DfH0l\" jsuid=\"GA8Jec_d\" data-sae=\"\" style=\"color: rgb(10, 10, 10); border-radius: 4px; background: none 0% 0% / auto repeat scroll padding-box border-box rgb(211, 227, 253); padding: 0px 2px; font-family: &quot;Google Sans&quot;, Roboto, Arial, sans-serif;\">is a tool used to track and monitor when individuals, typically employees or students, are present at a specific location or engaged in work</mark><span style=\"color: rgb(10, 10, 10); font-family: &quot;Google Sans&quot;, Roboto, Arial, sans-serif;\">. These systems automate the recording of working hours, breaks, late arrivals, and absences, which helps organizations manage their workforce efficiently, ensure accurate payroll, and comply with labor regulations.</span></div>', '2025-12-06', '2025-12-08', '12:23:00', '12:23:00', 'kiningi', 'bank of kigali', 200, 0, NULL, 'cultural', 109, 'scheduled', '2025-12-04 18:44:36', '2025-12-06 15:17:26'),
(17, 'Graduation Ceremony 2024', 'Annual graduation ceremony for the class of 2024. All graduating students and their families are welcome.', '2024-12-15', '2024-12-15', '09:00:00', '12:00:00', 'Main Auditorium', 'Academic Affairs', NULL, 0, NULL, 'academic', 1, 'scheduled', '2025-12-04 22:12:29', '2025-12-04 22:12:29'),
(18, 'Science Exhibition', 'Annual science exhibition showcasing student projects and research work.', '2024-12-20', '2024-12-21', '10:00:00', '17:00:00', 'Science Building', 'Science Department', NULL, 0, NULL, 'academic', 1, 'scheduled', '2025-12-04 22:12:29', '2025-12-04 22:12:29'),
(19, 'Sports Day', 'Annual sports day with various athletic competitions and games.', '2024-12-25', '2024-12-25', '08:00:00', '18:00:00', 'Sports Complex', 'Physical Education Department', NULL, 0, NULL, 'sports', 1, 'scheduled', '2025-12-04 22:12:29', '2025-12-06 15:18:56'),
(20, 'Cultural Festival', 'Annual cultural festival featuring music, dance, and drama performances.', '2025-01-10', '2026-01-16', '14:00:00', '21:00:00', 'Main Campus', 'Cultural Committee', NULL, 0, NULL, 'cultural', 1, 'ongoing', '2025-12-04 22:12:29', '2025-12-08 10:08:58'),
(21, 'Career Fair 2024', 'Annual career fair with various companies and organizations recruiting students.', '2025-01-15', '2026-02-15', '09:00:00', '16:00:00', 'Conference Hall', 'Career Services', NULL, 0, NULL, 'academic', 1, 'ongoing', '2025-12-04 22:12:29', '2025-12-06 15:20:07');

-- --------------------------------------------------------

--
-- Table structure for table `examiners`
--

CREATE TABLE `examiners` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `specialization` varchar(100) DEFAULT NULL,
  `qualification` varchar(100) DEFAULT NULL,
  `experience_years` int(11) DEFAULT 0,
  `max_exams_per_day` int(11) DEFAULT 3,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exams`
--

CREATE TABLE `exams` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `module_id` int(11) NOT NULL,
  `exam_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time DEFAULT NULL,
  `duration` int(11) NOT NULL COMMENT 'Duration in minutes',
  `total_marks` int(11) NOT NULL,
  `passing_marks` int(11) DEFAULT NULL,
  `room_id` int(11) NOT NULL,
  `lecturer_id` int(11) DEFAULT NULL,
  `academic_year` varchar(9) NOT NULL,
  `semester` int(2) NOT NULL,
  `attendance_threshold` decimal(5,2) DEFAULT 75.00,
  `required_amount` decimal(10,2) DEFAULT 0.00,
  `status` enum('scheduled','ongoing','completed','cancelled') DEFAULT 'scheduled',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `exams`
--

INSERT INTO `exams` (`id`, `name`, `module_id`, `exam_date`, `start_time`, `end_time`, `duration`, `total_marks`, `passing_marks`, `room_id`, `lecturer_id`, `academic_year`, `semester`, `attendance_threshold`, `required_amount`, `status`, `created_at`, `updated_at`) VALUES
(2, '8 - Exam', 8, '2025-12-01', '10:00:00', NULL, 90, 100, NULL, 5, NULL, '2025/2026', 1, 75.00, 0.00, 'scheduled', '2025-12-06 13:45:37', '2025-12-06 13:45:37'),
(3, '1 - Exam', 1, '2025-12-08', '09:00:00', '12:00:00', 180, 40, 35, 6, NULL, '2025/2026', 1, 75.00, 0.00, 'scheduled', '2025-12-08 11:21:25', '2025-12-08 11:21:25');

-- --------------------------------------------------------

--
-- Table structure for table `exam_assignments`
--

CREATE TABLE `exam_assignments` (
  `id` int(11) NOT NULL,
  `exam_id` int(11) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `staff_type` enum('lecturer','staff') NOT NULL DEFAULT 'lecturer',
  `role` enum('chief_invigilator','invigilator','examiner','chief_examiner') DEFAULT 'invigilator',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exam_fees`
--

CREATE TABLE `exam_fees` (
  `id` int(11) NOT NULL,
  `exam_request_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `fee_status` enum('not_setted','setted') NOT NULL DEFAULT 'not_setted',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `created_by` int(11) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `exam_fees`
--

INSERT INTO `exam_fees` (`id`, `exam_request_id`, `amount`, `fee_status`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
(1, 4, 60000.00, 'setted', '2025-12-06 13:36:48', '2025-12-06 14:25:34', 117, 117);

-- --------------------------------------------------------

--
-- Table structure for table `exam_requests`
--

CREATE TABLE `exam_requests` (
  `id` int(11) NOT NULL,
  `module_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `lecturer_id` int(11) NOT NULL,
  `exam_type` enum('CAT','EXAM') NOT NULL,
  `preferred_date` date NOT NULL,
  `approved_date` date DEFAULT NULL,
  `duration_minutes` int(11) NOT NULL COMMENT 'Duration in minutes',
  `total_marks` int(11) NOT NULL,
  `passing_marks` int(11) DEFAULT NULL,
  `instructions` text DEFAULT NULL,
  `requested_by` int(11) NOT NULL,
  `department_id` int(11) NOT NULL,
  `room_id` int(11) DEFAULT NULL,
  `approved_time` time DEFAULT NULL,
  `status` enum('pending','approved','rejected','published','draft','cancelled') DEFAULT 'pending',
  `approval_notes` text DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `published_by` int(11) DEFAULT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `exam_requests`
--

INSERT INTO `exam_requests` (`id`, `module_id`, `class_id`, `lecturer_id`, `exam_type`, `preferred_date`, `approved_date`, `duration_minutes`, `total_marks`, `passing_marks`, `instructions`, `requested_by`, `department_id`, `room_id`, `approved_time`, `status`, `approval_notes`, `approved_by`, `published_by`, `published_at`, `created_at`, `updated_at`) VALUES
(4, 8, 1, 9, 'EXAM', '2025-12-01', '2025-11-27', 120, 100, 50, 'testing', 76, 1, 3, '09:00:00', 'published', '', 151, 76, '2025-12-08 11:39:38', '2025-11-27 01:20:07', '2025-12-08 11:39:38'),
(5, 7, 2, 9, 'CAT', '2025-12-02', NULL, 180, 100, 575, '', 76, 1, NULL, NULL, 'cancelled', NULL, NULL, NULL, NULL, '2025-11-27 02:34:32', '2025-12-01 12:06:01'),
(6, 8, 1, 9, 'CAT', '2025-12-03', '2025-12-01', 90, 100, 80, '', 76, 1, 5, '10:00:00', 'published', 'horro', 151, 76, '2025-12-08 11:21:08', '2025-12-01 12:05:47', '2025-12-08 11:21:08'),
(7, 1, 1, 5, 'CAT', '2025-12-09', '2025-12-08', 90, 100, 80, 'testing', 76, 1, 9, '09:00:00', 'published', 'testing', 151, 76, '2025-12-08 13:28:22', '2025-12-08 10:56:48', '2025-12-08 13:28:22'),
(8, 1, 2, 5, 'EXAM', '2025-12-09', '2025-12-08', 180, 40, 35, '4ne isn&#039;t allowed', 76, 1, 6, '09:00:00', 'published', 'yes', 151, 76, '2025-12-08 13:36:21', '2025-12-08 10:58:21', '2025-12-08 13:36:21');

-- --------------------------------------------------------

--
-- Table structure for table `faculties`
--

CREATE TABLE `faculties` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(10) NOT NULL,
  `description` text DEFAULT NULL,
  `dean_name` varchar(100) DEFAULT NULL,
  `dean_email` varchar(100) DEFAULT NULL,
  `dean_phone` varchar(20) DEFAULT NULL,
  `location` varchar(100) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `faculties`
--

INSERT INTO `faculties` (`id`, `name`, `code`, `description`, `dean_name`, `dean_email`, `dean_phone`, `location`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Faculty of Information and Communication Technology', 'FICT', 'Leading faculty in technology and innovation', 'Dr. John Smith', 'dean.fict@ines.ac.rw', '+250 788 123 456', 'Building A, Floor 3', 'active', '2025-10-17 15:15:37', '2025-10-17 15:15:37'),
(2, 'Faculty of Business and Economics', 'FBE', 'Excellence in business education and research', 'Dr. Jane Doe', 'dean.fbe@ines.ac.rw', '+250 788 123 457', 'Building B, Floor 2', 'active', '2025-10-17 15:15:37', '2025-10-17 15:15:37'),
(3, 'Faculty of Engineering', 'FE', 'Engineering solutions for tomorrow', 'Dr. Robert Johnson', 'dean.fe@ines.ac.rw', '+250 788 123 458', 'Building C, Floor 1', 'active', '2025-10-17 15:15:37', '2025-10-17 15:15:37'),
(7, 'Faculty of Information Technology', 'FIT', 'Faculty specializing in computer science and information technology', 'Dr. John Smith', NULL, NULL, NULL, 'active', '2025-10-17 22:16:37', '2025-10-17 22:16:37'),
(13, 'Languages center', 'LG', 'Kinyarwanda , English , Kiswahili and French', 'Dr. Jean Jacques', 'dean.fbe@ines.ac.rw', '+250 788 123 455', 'Building B, Floor 2', 'active', '2025-11-07 10:02:57', '2025-11-07 10:02:57');

-- --------------------------------------------------------

--
-- Table structure for table `faculty_settings`
--

CREATE TABLE `faculty_settings` (
  `id` int(11) NOT NULL,
  `faculty_id` int(11) NOT NULL,
  `timezone` varchar(50) DEFAULT 'Africa/Kigali',
  `attendance_threshold` int(11) DEFAULT 75,
  `contact_email` varchar(100) DEFAULT NULL,
  `contact_phone` varchar(20) DEFAULT NULL,
  `rfid_enabled` tinyint(1) DEFAULT 1,
  `fingerprint_enabled` tinyint(1) DEFAULT 1,
  `qr_enabled` tinyint(1) DEFAULT 1,
  `manual_enabled` tinyint(1) DEFAULT 1,
  `show_faculty_info` tinyint(1) DEFAULT 1,
  `show_timetable` tinyint(1) DEFAULT 1,
  `show_departments` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `faculty_settings`
--

INSERT INTO `faculty_settings` (`id`, `faculty_id`, `timezone`, `attendance_threshold`, `contact_email`, `contact_phone`, `rfid_enabled`, `fingerprint_enabled`, `qr_enabled`, `manual_enabled`, `show_faculty_info`, `show_timetable`, `show_departments`, `created_at`) VALUES
(1, 3, 'Africa/Kigali', 75, NULL, NULL, 1, 1, 1, 1, 1, 1, 1, '2025-10-22 10:22:28');

-- --------------------------------------------------------

--
-- Table structure for table `fee_settings`
--

CREATE TABLE `fee_settings` (
  `id` int(11) NOT NULL,
  `exam_type` varchar(50) NOT NULL,
  `faculty_id` int(11) DEFAULT NULL,
  `department_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `currency` varchar(3) NOT NULL DEFAULT 'USD',
  `academic_year` varchar(20) NOT NULL,
  `semester` tinyint(1) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `created_by` int(11) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `fee_settings`
--

INSERT INTO `fee_settings` (`id`, `exam_type`, `faculty_id`, `department_id`, `amount`, `currency`, `academic_year`, `semester`, `is_active`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
(1, 'Final Exam', NULL, NULL, 50.00, 'USD', '2024/2025', 1, 1, '2025-12-06 16:11:50', NULL, 1, NULL),
(2, 'Midterm Exam', NULL, NULL, 25.00, 'USD', '2024/2025', 1, 1, '2025-12-06 16:11:50', NULL, 1, NULL),
(3, 'Supplementary Exam', NULL, NULL, 30.00, 'USD', '2024/2025', 1, 1, '2025-12-06 16:11:50', NULL, 1, NULL),
(4, 'Practical Exam', NULL, NULL, 35.00, 'USD', '2024/2025', 1, 1, '2025-12-06 16:11:50', NULL, 1, NULL),
(5, 'Final Exam', 1, NULL, 60.00, 'USD', '2024/2025', 1, 1, '2025-12-06 16:11:50', NULL, 1, NULL),
(6, 'Final Exam', 2, NULL, 55.00, 'USD', '2024/2025', 1, 1, '2025-12-06 16:11:50', NULL, 1, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `fee_types`
--

CREATE TABLE `fee_types` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `is_mandatory` tinyint(1) DEFAULT 1,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `fee_types`
--

INSERT INTO `fee_types` (`id`, `name`, `description`, `amount`, `is_mandatory`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Tuition Fee', 'Main tuition fee for academic year', 5000.00, 1, 'active', '2025-10-24 16:42:10', '2025-10-24 16:42:10'),
(2, 'Registration Fee', 'One-time registration fee', 500.00, 1, 'active', '2025-10-24 16:42:10', '2025-10-24 16:42:10'),
(3, 'Library Fee', 'Access to library resources', 200.00, 1, 'active', '2025-10-24 16:42:10', '2025-10-24 16:42:10'),
(4, 'Laboratory Fee', 'Laboratory usage fee', 300.00, 0, 'active', '2025-10-24 16:42:10', '2025-10-24 16:42:10'),
(5, 'Sports Fee', 'Sports and recreation facilities', 150.00, 0, 'active', '2025-10-24 16:42:10', '2025-10-24 16:42:10');

-- --------------------------------------------------------

--
-- Table structure for table `file_uploads`
--

CREATE TABLE `file_uploads` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `original_name` varchar(255) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_size` int(11) NOT NULL,
  `mime_type` varchar(100) NOT NULL,
  `category` varchar(50) DEFAULT NULL,
  `related_id` int(11) DEFAULT NULL,
  `related_type` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `finance_activity_logs`
--

CREATE TABLE `finance_activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `action` varchar(100) NOT NULL,
  `details` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`details`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `gallery`
--

CREATE TABLE `gallery` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_type` enum('image','video') DEFAULT 'image',
  `category` varchar(50) DEFAULT NULL,
  `year` year(4) DEFAULT NULL,
  `event_date` date DEFAULT NULL,
  `uploaded_by` int(11) NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `gallery`
--

INSERT INTO `gallery` (`id`, `title`, `description`, `file_path`, `file_type`, `category`, `year`, `event_date`, `uploaded_by`, `status`, `created_at`) VALUES
(28, 'Graduation Ceremony - Main Stage', 'Graduates receiving their diplomas on the main stage', 'uploads/gallery/graduation_1.jpg', 'image', 'Events', '2024', '2024-12-15', 1, 'active', '2025-12-04 22:12:30'),
(29, 'Science Project Display', 'Students showcasing their innovative science projects', 'uploads/gallery/science_exhibition_1.jpg', 'image', 'Academics', '2024', '2024-12-20', 1, 'active', '2025-12-04 22:12:30'),
(30, 'Sports Competition', 'Students participating in track and field events', 'uploads/gallery/sports_day_1.jpg', 'image', 'Sports', '2024', '2024-12-25', 1, 'active', '2025-12-04 22:12:30'),
(31, 'Cultural Performance', 'Traditional dance performance during cultural festival', 'uploads/gallery/cultural_festival_1.jpg', 'image', 'Culture', '2025', '2025-01-10', 1, 'active', '2025-12-04 22:12:30');

-- --------------------------------------------------------

--
-- Table structure for table `gallery_albums`
--

CREATE TABLE `gallery_albums` (
  `id` int(11) NOT NULL,
  `name` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `category` varchar(100) NOT NULL DEFAULT 'General',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `gallery_albums`
--

INSERT INTO `gallery_albums` (`id`, `name`, `description`, `category`, `status`, `created_by`, `created_at`, `updated_at`) VALUES
(5, 'Graduation Ceremony 2024', 'Photos from the 2024 graduation ceremony', 'Events', 'active', 1, '2025-12-04 22:12:30', '2025-12-04 22:12:30'),
(6, 'Science Exhibition', 'Student projects and research work showcase', 'Academics', 'active', 1, '2025-12-04 22:12:30', '2025-12-04 22:12:30'),
(7, 'Sports Day 2024', 'Annual sports day competitions and events', 'Sports', 'active', 1, '2025-12-04 22:12:30', '2025-12-04 22:12:30'),
(8, 'Cultural Festival', 'Music, dance and drama performances', 'Culture', 'active', 1, '2025-12-04 22:12:30', '2025-12-04 22:12:30'),
(9, 'Business Administration Year 1', 'testing', 'facilities', 'active', 109, '2025-12-06 13:26:32', '2025-12-06 13:26:32');

-- --------------------------------------------------------

--
-- Table structure for table `gallery_items`
--

CREATE TABLE `gallery_items` (
  `id` int(11) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `file_path` varchar(255) NOT NULL,
  `type` enum('image','video') DEFAULT 'image',
  `created_by` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `gallery_media`
--

CREATE TABLE `gallery_media` (
  `id` int(11) NOT NULL,
  `album_id` int(11) NOT NULL,
  `filename` varchar(255) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_size` bigint(20) NOT NULL DEFAULT 0,
  `file_type` varchar(100) NOT NULL,
  `media_type` enum('image','video','document') NOT NULL DEFAULT 'image',
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `uploaded_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `gallery_media`
--

INSERT INTO `gallery_media` (`id`, `album_id`, `filename`, `original_name`, `file_path`, `file_size`, `file_type`, `media_type`, `title`, `description`, `status`, `uploaded_by`, `created_at`, `updated_at`) VALUES
(11, 6, '6934261a3c240_1765025306.jfif', 'images.jfif', 'uploads/gallery/6934261a3c240_1765025306.jfif', 15917, 'image/jpeg', 'image', 'images', '', 'active', 109, '2025-12-06 12:48:26', '2025-12-06 12:48:26'),
(12, 5, '69342dbcc3af7.jfif', 'images.jfif', 'uploads/gallery/69342dbcc3af7.jfif', 15917, 'image/jpeg', 'image', 'images', '', 'active', 109, '2025-12-06 13:21:00', '2025-12-06 13:21:00'),
(13, 6, '69342e2918739.png', 'ines.png', 'uploads/gallery/69342e2918739.png', 57217, 'image/png', 'image', 'ines', '', 'active', 109, '2025-12-06 13:22:49', '2025-12-06 13:22:49'),
(14, 7, '69342e426b9d7.jpg', 'lay.jpg', 'uploads/gallery/69342e426b9d7.jpg', 27436, 'image/jpeg', 'image', 'lay', '', 'active', 109, '2025-12-06 13:23:14', '2025-12-06 13:23:14'),
(15, 8, '69342e5217c07.mp4', 'Life in an American University 🇺🇲.mp4', 'uploads/gallery/69342e5217c07.mp4', 3100404, 'video/mp4', 'video', 'Life in an American University 🇺🇲', '', 'active', 109, '2025-12-06 13:23:30', '2025-12-06 13:23:30'),
(16, 5, '69342e813d2e2.mp4', 'The Classroom Prodigy #anhofficial #school #shorts (2).mp4', 'uploads/gallery/69342e813d2e2.mp4', 2927681, 'video/mp4', 'video', 'The Classroom Prodigy #anhofficial #school #shorts (2)', '', 'active', 109, '2025-12-06 13:24:17', '2025-12-06 13:24:17'),
(17, 9, '6934325f00b12.mp4', 'The Classroom Prodigy #anhofficial #school #shorts (2).mp4', 'uploads/gallery/6934325f00b12.mp4', 2927681, 'video/mp4', 'video', 'The Classroom Prodigy #anhofficial #school #shorts (2)', '', 'active', 109, '2025-12-06 13:40:47', '2025-12-06 13:40:47');

-- --------------------------------------------------------

--
-- Table structure for table `grades`
--

CREATE TABLE `grades` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `module_id` int(11) DEFAULT NULL,
  `assignment_id` int(11) DEFAULT NULL,
  `grade` decimal(5,2) NOT NULL,
  `max_grade` decimal(5,2) DEFAULT 100.00,
  `feedback` text DEFAULT NULL,
  `graded_by` int(11) NOT NULL,
  `graded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `iot_devices`
--

CREATE TABLE `iot_devices` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `type` enum('rfid','fingerprint','qr','other') DEFAULT 'other',
  `identifier` varchar(100) DEFAULT NULL,
  `status` enum('online','offline','error') DEFAULT 'offline',
  `last_seen` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `lecturers`
--

CREATE TABLE `lecturers` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `employee_id` varchar(20) NOT NULL,
  `badge_id` varchar(50) DEFAULT NULL,
  `rfid_tag` varchar(50) DEFAULT NULL,
  `fingerprint_id` varchar(50) DEFAULT NULL,
  `position` varchar(50) DEFAULT NULL,
  `department_id` int(11) DEFAULT NULL,
  `qualifications` text DEFAULT NULL,
  `attendance_method` set('rfid','fingerprint','qr') DEFAULT 'rfid,qr',
  `hire_date` date DEFAULT NULL,
  `salary` decimal(10,2) DEFAULT NULL,
  `status` enum('active','inactive','on_leave') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `degree` varchar(255) DEFAULT NULL,
  `specialization` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lecturers`
--

INSERT INTO `lecturers` (`id`, `user_id`, `employee_id`, `badge_id`, `rfid_tag`, `fingerprint_id`, `position`, `department_id`, `qualifications`, `attendance_method`, `hire_date`, `salary`, `status`, `created_at`, `updated_at`, `degree`, `specialization`) VALUES
(4, 73, 'e43', NULL, 'RFID_2Z0V8BKTR', 'FP_PJA4M8OP0', 'faculty_head', 5, NULL, 'rfid', NULL, NULL, 'active', '2025-11-09 07:36:19', '2025-11-17 13:01:37', 'Bachelor', ''),
(5, 76, 'e53', NULL, 'RFID_FCRLQECOF', 'FP_IYBHVXNAS', 'Lecturer', 1, NULL, 'rfid', NULL, NULL, 'active', '2025-11-09 07:43:59', '2025-12-01 09:44:46', 'PhD', ''),
(8, 145, '25/25944', NULL, 'RFID_16GAK379N', 'FP_P4N6EXZFW', 'lecturer', 1, NULL, 'rfid', NULL, NULL, 'active', '2025-11-15 13:42:16', '2025-11-26 10:40:33', 'Master', ''),
(9, 146, '25/25955', NULL, 'RFID_3QEB46ZW4', 'FP_MOLB9RA4H', 'Lecturer', 1, NULL, 'rfid', NULL, NULL, 'active', '2025-11-15 13:48:52', '2025-12-01 09:44:15', 'Master', 'database'),
(10, 150, '25/259443', NULL, 'RFID_TZ4SYCHW3', 'FP_6FHTPQ4OA', 'lecturer_supervisor', NULL, NULL, 'rfid', NULL, NULL, 'active', '2025-11-26 20:33:06', '2025-11-26 20:33:06', 'PhD', 'admistra');

-- --------------------------------------------------------

--
-- Table structure for table `lecturer_modules`
--

CREATE TABLE `lecturer_modules` (
  `id` int(11) NOT NULL,
  `lecturer_id` int(11) NOT NULL,
  `module_id` int(11) NOT NULL,
  `academic_year` varchar(20) NOT NULL,
  `semester` int(11) NOT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `assigned_date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lecturer_modules`
--

INSERT INTO `lecturer_modules` (`id`, `lecturer_id`, `module_id`, `academic_year`, `semester`, `status`, `assigned_date`, `created_at`, `updated_at`) VALUES
(1, 9, 7, '2025/2026', 1, 'active', '2025-11-20', '2025-11-20 11:27:28', '2025-11-20 11:36:49'),
(2, 9, 8, '2025/2026', 1, 'active', '2025-11-20', '2025-11-20 11:36:19', '2025-11-20 11:36:19'),
(4, 9, 7, '2024/2025', 1, 'active', '2025-11-21', '2025-11-21 15:54:30', '2025-11-21 15:54:30'),
(6, 5, 8, '2025/2026', 1, 'active', '2025-11-21', '2025-11-21 17:16:08', '2025-11-21 17:16:08'),
(7, 5, 1, '2025/2026', 1, 'active', '2025-11-21', '2025-11-21 18:23:28', '2025-11-21 18:23:28'),
(8, 9, 1, '2025/2026', 1, 'active', '2025-11-21', '2025-11-21 19:18:32', '2025-11-21 19:18:32');

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `attempted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `login_attempts`
--

INSERT INTO `login_attempts` (`id`, `username`, `ip_address`, `attempted_at`) VALUES
(33, 'smuipner.admin', '::1', '2025-10-25 03:21:30'),
(34, 'sru.paedrm.iandmin', '::1', '2025-10-25 04:47:45'),
(35, 'sru.paedrm.iandmin', '::1', '2025-10-25 04:54:35'),
(36, 'sru.paedrm.iandmin', '::1', '2025-10-25 04:54:36'),
(37, 'senurp.eard.maidnmin', '::1', '2025-10-25 04:54:54'),
(38, 'sru.paedrm.iandmin', '::1', '2025-10-25 04:55:14'),
(39, 'seurp.eard.maidnmin', '::1', '2025-10-25 04:55:18'),
(40, 'seurp.eard.maidnmin', '::1', '2025-10-25 04:55:18'),
(41, 's.uapdemri.nadmin', '::1', '2025-10-25 04:55:22'),
(42, 's.uapdemri.nadmin', '::1', '2025-10-25 04:55:22'),
(43, 'sdrum.piaendrm.iandmin', '::1', '2025-10-25 04:55:26'),
(44, 'sdrum.piaendrm.iandmin', '::1', '2025-10-25 04:55:27'),
(45, 'sdrum.piaendrm.iandmin', '::1', '2025-10-25 04:55:27'),
(46, 'sdrum.piaendrm.iandmin', '::1', '2025-10-25 04:55:30'),
(47, 'sedtneutmd.oednetm.odemo', '::1', '2025-10-25 05:01:09'),
(48, 'sutduednetn.td.edmeomo', '::1', '2025-10-25 05:01:15'),
(49, 'sutduednetn.td.edmeomo', '::1', '2025-10-25 05:01:15'),
(50, 'sdteundte.ndte.mdoemo', '::1', '2025-10-25 05:01:19'),
(51, 'sdteundte.ndte.mdoemo', '::1', '2025-10-25 05:01:21'),
(52, 'sdteundte.ndte.mdoemo', '::1', '2025-10-25 05:01:25'),
(53, 'fiiiiinnnnnaaaaannnnnccccceeeee.....dddddeeeeemmmmmooooo', '::1', '2025-10-25 05:24:39'),
(54, 'srdu.mpaiednrm.iandmin', '::1', '2025-10-25 06:14:54'),
(55, 'srdu.mpaiednrm.iandmin', '::1', '2025-10-25 06:14:55'),
(56, 'sppueeprre..raa.ddammdiimnnin', '::1', '2025-10-25 07:43:32'),
(57, 'super.a', '::1', '2025-11-07 09:46:05'),
(58, 'snuper.admin', '::1', '2025-11-07 09:46:10'),
(59, 'snuper.admin', '::1', '2025-11-07 09:46:16'),
(60, 'admin.use', '::1', '2025-11-07 09:46:20'),
(61, 'admin.u', '::1', '2025-11-09 07:59:21'),
(62, 'asnde.mruisne.ru', '::1', '2025-11-09 12:18:51'),
(63, 'aendr.muisne.ruser', '::1', '2025-11-09 12:18:53'),
(64, 'fnicnea.ndceem.odemo', '::1', '2025-11-09 12:19:01'),
(65, 'fnicnea.ndceem.odemo', '::1', '2025-11-09 12:19:03'),
(66, 'daedpt.', '::1', '2025-11-10 09:03:07'),
(71, 'security', '::1', '2025-11-10 09:51:24'),
(72, 'security', '::1', '2025-11-10 09:51:27'),
(73, 'security', '::1', '2025-11-10 09:51:29'),
(74, 'security', '::1', '2025-11-10 09:51:31'),
(75, 'security', '::1', '2025-11-10 09:51:41'),
(76, 'acad_dir', '::1', '2025-11-10 09:57:45'),
(77, 'finance.officer', '::1', '2025-11-10 10:15:41'),
(78, 'student.support', '::1', '2025-11-10 10:16:00'),
(79, 'student.support', '::1', '2025-11-10 10:16:02'),
(80, 'student.support', '::1', '2025-11-10 10:16:05'),
(81, 'dir_labs', '::1', '2025-11-10 10:16:09'),
(82, 'dir_labs', '::1', '2025-11-10 10:16:11'),
(83, 'dir_labs', '::1', '2025-11-10 10:16:13'),
(85, 'dc_espetc_se', '::1', '2025-11-10 10:17:17'),
(86, 'e1nxearm1iner1', '::1', '2025-11-10 10:17:22'),
(87, 'enxearm1iner1', '::1', '2025-11-10 10:17:25'),
(88, 'student.support', '::1', '2025-11-10 10:17:49'),
(92, 'student.support', '::1', '2025-11-10 10:19:21'),
(93, 'acad_dir', '::1', '2025-11-10 10:22:11'),
(94, 'dir_labs', '::1', '2025-11-10 10:24:26'),
(95, 'dir_labs', '::1', '2025-11-10 11:30:12'),
(96, 'departmen', '::1', '2025-11-10 11:30:31'),
(97, 'fsiins_tassist', '::1', '2025-11-10 11:30:37'),
(98, 'faculty_head', '::1', '2025-11-10 11:30:42'),
(99, 'staff.t', '::1', '2025-11-10 11:32:24'),
(100, 'snuperadmin', '::1', '2025-11-10 11:32:53'),
(101, 's.tdued', '::1', '2025-11-10 11:32:57'),
(102, 's.tdued', '::1', '2025-11-10 11:33:01'),
(109, 'snuperadmin', '::1', '2025-11-10 11:33:54'),
(111, 'student.support', '::1', '2025-11-10 11:38:48'),
(112, 'student.support', '::1', '2025-11-10 11:38:49'),
(113, 'student.support', '::1', '2025-11-10 11:38:50'),
(114, 'student.support', '::1', '2025-11-10 11:38:50'),
(115, 'student.support', '::1', '2025-11-10 11:38:51'),
(136, 'faculty', '::1', '2025-11-10 12:07:21'),
(137, 'faculty', '::1', '2025-11-10 12:07:22'),
(138, 'faculty', '::1', '2025-11-10 12:07:22'),
(139, 'faculty', '::1', '2025-11-10 12:07:22'),
(140, 'faculty', '::1', '2025-11-10 12:07:23'),
(162, 'sarah.dmin', '::1', '2025-11-10 20:02:29'),
(163, 'sarah.dmin', '::1', '2025-11-10 20:02:29'),
(164, 'sarah.dmin', '::1', '2025-11-10 20:02:30'),
(165, 'sarah.dmin', '::1', '2025-11-10 20:02:30'),
(173, 'fec_sec', '::1', '2025-11-11 08:14:30'),
(174, 'fec_sec', '::1', '2025-11-11 08:14:30'),
(175, 'fec_sec', '::1', '2025-11-11 08:14:30'),
(176, 'fec_sec', '::1', '2025-11-11 08:14:30'),
(177, 'fec_sec', '::1', '2025-11-11 08:14:31'),
(188, 'admint', '::1', '2025-11-11 21:34:58'),
(189, 'adminh', '::1', '2025-11-11 21:40:21'),
(190, 'adminh', '::1', '2025-11-11 21:40:33'),
(192, 'muraho', '::1', '2025-11-11 23:26:47'),
(195, 'head.demo', '::1', '2025-11-16 16:16:55'),
(200, 'niyomus@gmail.com', '::1', '2025-11-17 15:32:35'),
(201, 'niyomus@gmail.com', '::1', '2025-11-17 15:32:54'),
(202, 'niyomus@gmail.com', '::1', '2025-11-17 15:33:01'),
(203, 'niyomus@gmail.com', '::1', '2025-11-17 15:33:56'),
(205, 'niyomus@gmail.com', '::1', '2025-11-17 15:35:43'),
(211, 'niyomus@gmail.com', '::1', '2025-11-17 16:11:28'),
(212, 'niyomus@gmail.com', '::1', '2025-11-17 16:18:16'),
(214, 'student4', '::1', '2025-11-18 10:58:06'),
(215, 'admin@aslschool.edu', '::1', '2025-11-25 18:06:11'),
(217, 'lecturer', '::1', '2025-12-06 09:22:37'),
(218, 'lecturer', '::1', '2025-12-06 09:22:53'),
(219, 'lecturer1', '::1', '2025-12-06 09:23:14');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `recipient_type` enum('user','class','department','role') NOT NULL,
  `recipient_id` varchar(100) NOT NULL,
  `body` text NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `sender_id`, `recipient_type`, `recipient_id`, `body`, `created_at`) VALUES
(1, 131, 'user', 'bahgghdc', 'ghj', '2025-11-16 16:29:40'),
(2, 76, 'user', '1', 'hey', '2025-12-01 20:02:14'),
(3, 76, 'user', '1', 'hey', '2025-12-01 20:03:31');

-- --------------------------------------------------------

--
-- Table structure for table `modules`
--

CREATE TABLE `modules` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(20) NOT NULL,
  `description` text DEFAULT NULL,
  `credits` int(2) NOT NULL,
  `semester` int(2) NOT NULL,
  `academic_year` varchar(9) NOT NULL,
  `faculty_id` int(11) NOT NULL,
  `department_id` int(11) NOT NULL,
  `days` set('monday','tuesday','wednesday','thursday','friday','saturday','sunday') DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `assigned_lecturer_id` int(11) DEFAULT NULL,
  `class_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `modules`
--

INSERT INTO `modules` (`id`, `name`, `code`, `description`, `credits`, `semester`, `academic_year`, `faculty_id`, `department_id`, `days`, `status`, `created_at`, `updated_at`, `assigned_lecturer_id`, `class_id`) VALUES
(1, 'Introduction to Programming', 'CS101', 'Basic programming concepts using Python', 3, 0, '2025/2026', 1, 1, 'monday,wednesday,friday', 'active', '2025-10-17 15:15:38', '2025-11-19 22:52:58', NULL, NULL),
(3, 'Web Development', 'IT101', 'HTML, CSS, JavaScript fundamentals', 3, 1, '2024-2025', 1, 2, 'monday,wednesday', 'active', '2025-10-17 15:15:38', '2025-10-17 15:15:38', NULL, NULL),
(4, 'Business Mathematics', 'BA101', 'Mathematical concepts for business', 3, 1, '2024-2025', 2, 3, 'tuesday,friday', 'active', '2025-10-17 15:15:38', '2025-10-17 15:15:38', NULL, NULL),
(5, 'Engineering Drawing', 'CE101', 'Technical drawing and CAD', 2, 1, '2024-2025', 3, 5, 'thursday,friday', 'active', '2025-10-17 15:15:38', '2025-10-17 15:15:38', NULL, NULL),
(7, 'c++programming language', 'CS022', '', 3, 0, '2025/2026', 1, 1, NULL, 'active', '2025-11-19 22:52:23', '2025-11-19 23:21:35', NULL, NULL),
(8, 'database system', 'CS1014', '', 10, 0, '2025/2026', 1, 1, NULL, 'active', '2025-11-19 23:06:01', '2025-11-19 23:06:01', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `module_assignments`
--

CREATE TABLE `module_assignments` (
  `id` int(11) NOT NULL,
  `module_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `day_of_week` enum('monday','tuesday','wednesday','thursday','friday','saturday','sunday') NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `academic_year` varchar(9) NOT NULL,
  `semester` int(2) NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `module_assignments`
--

INSERT INTO `module_assignments` (`id`, `module_id`, `class_id`, `teacher_id`, `room_id`, `day_of_week`, `start_time`, `end_time`, `start_date`, `end_date`, `academic_year`, `semester`, `status`, `created_at`, `updated_at`) VALUES
(84, 8, 1, 9, 7, 'monday', '18:00:00', '19:30:00', '2025-11-21', '2026-02-21', '2025/2026', 1, 'active', '2025-11-21 17:43:54', '2025-11-21 17:43:54'),
(85, 8, 1, 9, 7, 'tuesday', '18:00:00', '19:30:00', '2025-11-21', '2026-02-21', '2025/2026', 1, 'active', '2025-11-21 17:43:55', '2025-11-21 17:43:55'),
(86, 8, 1, 9, 7, 'wednesday', '18:00:00', '19:30:00', '2025-11-21', '2026-02-21', '2025/2026', 1, 'active', '2025-11-21 17:43:56', '2025-11-21 17:43:56'),
(99, 1, 2, 9, 1, 'monday', '08:00:00', '12:30:00', '2025-11-21', '2026-02-21', '2025/2026', 1, 'active', '2025-11-21 19:18:32', '2025-11-21 19:18:32'),
(100, 1, 2, 9, 1, 'tuesday', '08:00:00', '12:30:00', '2025-11-21', '2026-02-21', '2025/2026', 1, 'active', '2025-11-21 19:18:33', '2025-11-21 19:18:33'),
(101, 1, 2, 9, 1, 'wednesday', '08:00:00', '12:30:00', '2025-11-21', '2026-02-21', '2025/2026', 1, 'active', '2025-11-21 19:18:34', '2025-11-21 19:18:34'),
(102, 1, 2, 9, 1, 'thursday', '08:00:00', '12:30:00', '2025-11-21', '2026-02-21', '2025/2026', 1, 'active', '2025-11-21 19:18:35', '2025-11-21 19:18:35');

-- --------------------------------------------------------

--
-- Table structure for table `news`
--

CREATE TABLE `news` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `slug` varchar(200) NOT NULL,
  `content` text NOT NULL,
  `excerpt` text DEFAULT NULL,
  `featured_image` varchar(255) DEFAULT NULL,
  `author_id` int(11) NOT NULL,
  `category` enum('general','academic','events','announcements') DEFAULT 'general',
  `status` enum('draft','published','archived') DEFAULT 'draft',
  `featured` tinyint(1) NOT NULL DEFAULT 0,
  `published_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `news`
--

INSERT INTO `news` (`id`, `title`, `slug`, `content`, `excerpt`, `featured_image`, `author_id`, `category`, `status`, `featured`, `published_at`, `created_at`, `updated_at`) VALUES
(6, 'Profile', 'profile-9d19c0', 'testing', 'hyuudfi', 'uploads/news/news_1765033115_eeddde66.jpg', 139, 'academic', 'published', 1, NULL, '2025-12-04 18:40:18', '2025-12-06 14:58:35'),
(7, 'Profile3', 'profile3-cce608', 'complex articles from peer-reviewed journals, which can be empirical, theoretical, or reviews of existing work. To find articles, search academic databases and university library websites for scholarly, high-quality content. To approach reading them, start by understanding the context and purpose before diving into the text, and utilize strategies like reading the abstract and first/last sentences of paragraphs to determine relevance. ', 'journey', 'uploads/news/news_1765033100_10e13db6.jpg', 139, 'general', 'published', 0, '2025-12-04 19:20:26', '2025-12-04 19:20:26', '2025-12-06 14:58:20'),
(8, 'New Computer Lab Inaugurated', 'new-computer-lab-inaugurated', 'The university has inaugurated a new state-of-the-art computer lab with 50 modern workstations. The lab is equipped with the latest software and high-speed internet connection to support students\' learning and research activities.&nbsp;<div><span style=\"font-size: 1rem;\"><font color=\"#ff0000\">The new facility includes:&nbsp;</font></span><div><blockquote style=\"margin: 0 0 0 40px; border: none; padding: 0px;\"><blockquote style=\"margin: 0 0 0 40px; border: none; padding: 0px;\"><ul><li><span style=\"font-size: 1rem;\">50 modern workstations with dual monitors&nbsp;</span></li><li><span style=\"font-size: 1rem;\">High-speed internet connection&nbsp;</span></li><li><span style=\"font-size: 1rem;\">Latest software for programming and design&nbsp;</span></li><li><span style=\"font-size: 1rem;\">Comfortable ergonomic furniture&nbsp;</span></li><li><span style=\"font-size: 1rem;\">24/7 access for students\r\n\r\nThis investment demonstrates our commitment to providing students with the best possible learning environment and technology resources.</span></li></ul></blockquote></blockquote></div></div>', 'New computer lab with 50 modern workstations inaugurated to support student learning.', 'uploads/news/1764886463_Programmer_Ikigugu_Coffee_Code (1).png', 139, 'general', 'published', 1, '2025-12-04 22:12:29', '2025-12-04 22:12:29', '2025-12-06 15:08:56'),
(9, 'Annual Sports Meet Results', 'annual-sports-meet-results', 'The annual sports meet concluded with outstanding performances from students across all departments. The Computer Science department won the overall championship trophy with 150 points.\r\n\r\nHighlights from the sports meet:\r\n- Computer Science: 150 points (Champions)\r\n- Business Department: 135 points (Runner-up)\r\n- Engineering Department: 120 points (Third place)\r\n- Arts Department: 105 points (Fourth place)\r\n\r\nCongratulations to all participants and winners!', 'Computer Science department wins overall championship in annual sports meet.', 'uploads/news/1764886476_Programmer_Ikigugu_Coffee_Code.png', 139, 'general', 'published', 0, '2025-12-04 22:12:29', '2025-12-04 22:12:29', '2025-12-04 22:14:36'),
(10, 'Guest Lecture on Artificial Intelligence', 'guest-lecture-artificial-intelligence', 'Renowned AI expert Dr. Sarah Johnson delivered an insightful guest lecture on the future of artificial intelligence and its applications in various industries. Students and faculty attended the interactive session.\r\n\r\nKey topics covered:\r\n- Current state of AI technology\r\n- Industry applications and case studies\r\n- Career opportunities in AI\r\n- Ethical considerations in AI development\r\n- Future trends and predictions\r\n\r\nThe lecture was followed by an engaging Q&A session where students asked questions about AI research and career paths.', 'Expert lecture on AI applications and future trends held on campus.', 'uploads/news/1764886489_Jean_Jacques_NIYOMUNGERI_can_help_to_create_high_resolution__image_African_person_to_progr_1a7796bd-0d44-4f7b-b8cd-0b1007c411fe.jpg', 139, 'general', 'published', 1, '2025-12-04 22:12:29', '2025-12-04 22:12:29', '2025-12-04 22:14:49'),
(11, 'Library Extended Hours During Exams', 'library-extended-hours-exams', 'The university library will remain open 24/7 during the final examination period to provide students with additional study time and resources. Special study areas have been designated for group discussions.\r\n\r\nExtended Library Schedule:\r\n- Opening Hours: 24/7 during exam period\r\n- Special Study Areas: Group discussion rooms available\r\n- Resources: Additional study materials and reference books\r\n- Support: Librarians available for research assistance\r\n- Dates: December 1-20, 2024\r\n\r\nStudents are encouraged to make use of these extended hours for their exam preparation.', 'Library to operate 24/7 during final examination period.', 'uploads/news/1764886508_IKIGUGU_Programming_Team_Collaboration.png', 139, 'general', 'published', 0, '2025-12-04 22:12:29', '2025-12-04 22:12:29', '2025-12-04 22:15:08');

-- --------------------------------------------------------

--
-- Table structure for table `news_posts`
--

CREATE TABLE `news_posts` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) DEFAULT NULL,
  `summary` varchar(500) DEFAULT NULL,
  `body` mediumtext NOT NULL,
  `status` enum('draft','published') DEFAULT 'draft',
  `created_by` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notices`
--

CREATE TABLE `notices` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `body` mediumtext NOT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notices`
--

INSERT INTO `notices` (`id`, `title`, `body`, `created_by`, `created_at`) VALUES
(2, 'missing booklet of C++', 'came at officer to don\'t late 3h00', 146, '2025-11-20 13:49:40'),
(3, 'fg', '', 76, '2025-12-03 11:39:43'),
(4, 'testing', '', 76, '2025-12-03 11:43:34'),
(5, 'event', 'h', 109, '2025-12-04 22:13:05'),
(6, 'testinnn', '', 117, '2025-12-06 16:45:29'),
(7, 'tr', '', 117, '2025-12-06 16:47:53'),
(8, 'ttt', '', 117, '2025-12-06 17:12:24'),
(9, 'testing', '', 117, '2025-12-06 17:15:42'),
(10, 'sdf', '', 117, '2025-12-06 17:21:16'),
(11, 'tes', '', 117, '2025-12-06 17:35:18'),
(12, 'tt', '', 117, '2025-12-06 17:37:21'),
(13, 'dfg', '', 117, '2025-12-06 17:39:10'),
(14, 'njk', '', 117, '2025-12-08 11:56:36');

-- --------------------------------------------------------

--
-- Table structure for table `notice_reads`
--

CREATE TABLE `notice_reads` (
  `id` int(11) NOT NULL,
  `notice_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `read_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notice_reads`
--

INSERT INTO `notice_reads` (`id`, `notice_id`, `user_id`, `read_at`) VALUES
(1, 3, 76, '2025-12-03 11:39:44'),
(2, 4, 76, '2025-12-03 11:43:34'),
(3, 4, 146, '2025-12-03 13:13:15'),
(4, 3, 146, '2025-12-03 13:13:15'),
(5, 4, 145, '2025-12-03 15:08:01'),
(6, 3, 145, '2025-12-03 15:08:01'),
(7, 5, 112, '2025-12-04 22:13:29'),
(8, 5, 146, '2025-12-06 11:23:33'),
(9, 5, 117, '2025-12-06 16:41:18'),
(10, 14, 117, '2025-12-08 11:56:36');

-- --------------------------------------------------------

--
-- Table structure for table `notice_targets`
--

CREATE TABLE `notice_targets` (
  `id` int(11) NOT NULL,
  `notice_id` int(11) NOT NULL,
  `target_type` enum('faculty','department','class','role') NOT NULL,
  `target_id` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notice_targets`
--

INSERT INTO `notice_targets` (`id`, `notice_id`, `target_type`, `target_id`) VALUES
(1, 3, 'department', '1'),
(2, 3, 'role', 'department_head'),
(3, 4, 'department', '1'),
(4, 4, 'role', 'department_head'),
(5, 5, 'role', 'lecturer'),
(6, 5, 'role', 'finance'),
(7, 5, 'role', 'director_academics'),
(8, 14, 'role', 'finance');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `type` enum('info','success','warning','error') DEFAULT 'info',
  `read` tinyint(1) DEFAULT 0,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `type`, `read`, `read_at`, `created_at`) VALUES
(5, 76, 'Exam Request Rejected', 'Your exam request has been rejected. Please review the comments and resubmit.', 'warning', 1, '2025-12-03 10:23:09', '2025-11-27 01:21:06'),
(6, 76, 'Exam Request Approved', 'Your exam request has been approved and can now be published.', 'success', 0, NULL, '2025-11-27 01:21:35'),
(7, 76, 'Exam Request Approved', 'Your exam request has been approved and can now be published.', 'success', 0, NULL, '2025-11-27 01:48:10'),
(8, 76, 'Exam Request Approved', 'Your exam request has been approved and can now be published.', 'success', 0, NULL, '2025-12-01 12:07:26'),
(9, 76, 'Exam Fee Set', 'A fee of 30000 RWF has been set for your exam. Status: unpaid', 'info', 0, NULL, '2025-12-06 14:09:15'),
(10, 76, 'Exam Fee Set', 'A fee of 35000 RWF has been set for your exam. Status: unpaid', 'info', 0, NULL, '2025-12-06 14:09:27'),
(11, 76, 'Exam Fee Set', 'A fee of 40000 RWF has been set for your exam. Status: setted', 'info', 0, NULL, '2025-12-06 14:16:24'),
(12, 76, 'Exam Fee Set', 'A fee of 60000 RWF has been set for your exam. Status: setted', 'info', 0, NULL, '2025-12-06 14:25:34'),
(13, 76, 'Exam Request Approved', 'Your exam request has been approved and can now be published.', 'success', 0, NULL, '2025-12-08 10:59:54'),
(14, 76, 'Exam Request Approved', 'Your exam request has been approved and can now be published.', 'success', 0, NULL, '2025-12-08 13:28:12');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `used` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`id`, `user_id`, `token`, `expires_at`, `used`, `created_at`) VALUES
(1, 63, '40b1b37e9e146f493ea987cf63ed2eb1efedacd7017cfe306e5fb36afd9aaf92', '2025-11-10 09:27:09', 0, '2025-11-10 08:27:09');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_type` enum('tuition','exam','library','lab','other') NOT NULL,
  `subject` varchar(100) DEFAULT NULL,
  `payment_method` enum('cash','bank_transfer','mobile_money','card') DEFAULT 'cash',
  `reference_number` varchar(50) DEFAULT NULL,
  `status` enum('pending','completed','failed','refunded') DEFAULT 'pending',
  `payment_date` date DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_details`
--

CREATE TABLE `payment_details` (
  `id` int(11) NOT NULL,
  `exam_fee_id` int(11) NOT NULL,
  `transaction_id` varchar(100) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` enum('cash','bank_transfer','mobile_money','credit_card','other') NOT NULL,
  `payment_status` enum('pending','completed','failed','refunded') NOT NULL DEFAULT 'pending',
  `payment_date` datetime NOT NULL,
  `processed_by` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_methods`
--

CREATE TABLE `payment_methods` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `remember_tokens`
--

CREATE TABLE `remember_tokens` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `remember_tokens`
--

INSERT INTO `remember_tokens` (`id`, `user_id`, `token`, `expires_at`, `created_at`) VALUES
(101, 38, '21fd1a17c0ae8dec6301fd6a1f2a3c7a5b049a0f5e295331a32ff2ddd8a24841', '2025-12-31 17:52:23', '2025-12-01 17:52:23'),
(103, 146, '537eba5a2490fa52988bf2f037158531fa935dfa7e27d57b6d258cd8fa5a552d', '2026-01-02 08:26:46', '2025-12-03 08:26:46'),
(110, 146, '3d0fb21ace6d7ab0e414920c2ae72059858ef3396b6faf5ab41dadc8fe9102c9', '2026-01-02 13:08:24', '2025-12-03 13:08:24'),
(118, 109, '03f5850af062623e55f0bf4077b5e7f7001fea4a08ea1d68aff62ebc9642c823', '2026-01-05 09:15:37', '2025-12-06 09:15:37'),
(122, 117, '47a46f5309f3a50d6c498ff755feae230ec041ce8b45ccacbba7a7a81ddc6c9a', '2026-01-05 10:03:58', '2025-12-06 10:03:58'),
(125, 151, '033aced2994e6e0fc3ab7599a215c623d5582b53311cf23cd62aafc44c2937ef', '2026-01-07 10:58:45', '2025-12-08 10:58:45'),
(126, 76, '17846fd8a51e33e09cb3403b47101b15f29d0817fba3278e01cad1aa6d106167', '2026-01-07 12:00:29', '2025-12-08 12:00:29'),
(127, 139, 'eb105080629b490dad6a94fbd974d6d96e8858e69862ffaa49cd727d82e3b983', '2026-01-07 13:39:09', '2025-12-08 13:39:09');

-- --------------------------------------------------------

--
-- Table structure for table `rooms`
--

CREATE TABLE `rooms` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `number` varchar(20) NOT NULL,
  `floor` varchar(10) DEFAULT NULL,
  `coordinates` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`coordinates`)),
  `capacity` int(11) NOT NULL,
  `category` enum('teaching','computer_lab','library','lab','workshop') DEFAULT 'teaching',
  `equipment` text DEFAULT NULL,
  `status` enum('active','inactive','maintenance') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rooms`
--

INSERT INTO `rooms` (`id`, `name`, `number`, `floor`, `coordinates`, `capacity`, `category`, `equipment`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Computer Lab 1', 'A301', '3', NULL, 40, 'computer_lab', 'Computers, Projector, Whiteboard, Air Conditioning', 'active', '2025-10-17 15:15:37', '2025-10-17 15:15:37'),
(2, 'Computer Lab 2', 'A302', '3', NULL, 35, 'computer_lab', 'Computers, Projector, Whiteboard, Air Conditioning', 'active', '2025-10-17 15:15:37', '2025-10-17 15:15:37'),
(3, 'Lecture Hall A', 'A101', '1', NULL, 120, 'teaching', 'Projector, Sound System, Whiteboard, Air Conditioning', 'active', '2025-10-17 15:15:37', '2025-10-17 15:15:37'),
(4, 'Lecture Hall B', 'B201', '2', NULL, 100, 'teaching', 'Projector, Sound System, Whiteboard, Air Conditioning', 'active', '2025-10-17 15:15:37', '2025-10-17 15:15:37'),
(5, 'Engineering Lab', 'C101', '1', NULL, 30, 'lab', 'Engineering Equipment, Tools, Safety Equipment', 'active', '2025-10-17 15:15:37', '2025-10-17 15:15:37'),
(6, 'Library Study Room 1', 'L201', '2', NULL, 20, 'library', 'Tables, Chairs, Whiteboard, Quiet Environment', 'active', '2025-10-17 15:15:37', '2025-10-17 15:15:37'),
(7, 'Workshop', 'C102', '1', NULL, 25, 'workshop', 'Tools, Workbenches, Safety Equipment', 'active', '2025-10-17 15:15:37', '2025-10-17 15:15:37'),
(9, 'Sweets', 'R14', 'Ground', NULL, 0, '', '', 'active', '2025-11-16 09:11:39', '2025-11-16 09:11:39');

-- --------------------------------------------------------

--
-- Table structure for table `security_logs`
--

CREATE TABLE `security_logs` (
  `id` bigint(20) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `semesters`
--

CREATE TABLE `semesters` (
  `id` int(11) NOT NULL,
  `academic_year_id` int(11) NOT NULL,
  `semester_number` int(2) NOT NULL,
  `name` varchar(50) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `is_current` tinyint(1) DEFAULT 0,
  `status` enum('active','inactive','completed') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `semesters`
--

INSERT INTO `semesters` (`id`, `academic_year_id`, `semester_number`, `name`, `start_date`, `end_date`, `is_current`, `status`, `created_at`) VALUES
(1, 1, 1, 'First Semester', '2024-09-01', '2025-01-31', 1, 'active', '2025-10-17 15:15:35'),
(2, 1, 2, 'Second Semester', '2025-02-01', '2025-08-31', 0, 'active', '2025-10-17 15:15:35');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `category` enum('general','public','attendance','security') DEFAULT 'general',
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `category`, `setting_key`, `setting_value`, `description`, `updated_by`, `updated_at`) VALUES
(1, 'general', 'school_name', 'INES Attandance Management System', 'School/Institution Name', NULL, '2025-11-16 10:29:29'),
(2, 'general', 'site_name', 'INES AMS', 'Site Name', NULL, '2025-10-17 19:37:19'),
(3, 'general', 'academic_year', '2024-2025', 'Current Academic Year', NULL, '2025-10-17 14:46:04'),
(4, 'general', 'currency', 'RWF', 'Default Currency', NULL, '2025-10-17 14:46:04'),
(5, 'general', 'timezone', 'Africa/Kigali', 'System Timezone', NULL, '2025-10-17 14:46:04'),
(31, 'general', 'rfid_enabled', '1', NULL, NULL, '2025-11-14 10:02:13'),
(32, 'general', 'fingerprint_enabled', '1', NULL, NULL, '2025-11-14 10:02:13'),
(33, 'general', 'qr_enabled', '1', NULL, NULL, '2025-11-16 10:06:10'),
(34, 'general', 'manual_enabled', '1', NULL, NULL, '2025-11-16 10:06:10'),
(35, 'general', 'student_rfid', '0', NULL, NULL, '2025-11-16 10:06:10'),
(36, 'general', 'student_fingerprint', '1', NULL, NULL, '2025-11-14 10:02:13'),
(37, 'general', 'student_qr', '0', NULL, NULL, '2025-11-14 10:00:22'),
(38, 'general', 'lecturer_rfid', '0', NULL, NULL, '2025-11-14 10:00:22'),
(39, 'general', 'lecturer_fingerprint', '0', NULL, NULL, '2025-11-14 10:00:22'),
(40, 'general', 'lecturer_qr', '0', NULL, NULL, '2025-11-14 10:00:22'),
(41, 'general', 'iot_endpoint', 'http://localhost:3000/api/attendance', NULL, NULL, '2025-10-17 19:36:45'),
(42, 'general', 'server_url', 'http://localhost/INES', NULL, NULL, '2025-10-17 19:36:45'),
(58, 'general', 'default_required_amount', '50', NULL, NULL, '2025-11-16 10:04:24'),
(59, 'general', 'attendance_threshold', '79', NULL, NULL, '2025-11-14 09:58:51'),
(62, 'general', 'email', 'info@ines.ac.rw', NULL, NULL, '2025-11-14 10:22:03'),
(64, 'general', 'address', 'Musanze, Rwandae', NULL, NULL, '2025-11-14 10:18:17'),
(111, 'general', 'system_email', 'no-reply@ines.ac.rw', 'System Email Address', NULL, '2025-11-10 08:58:01'),
(112, 'general', 'google_client_id', '', 'Google OAuth Client ID', NULL, '2025-11-10 08:58:01'),
(113, 'general', 'app_url', 'http://localhost/INES', 'Application Base URL', NULL, '2025-11-10 08:58:01'),
(114, 'public', 'website_name', 'www.ines.ac.rw', 'Website/Organization Name displayed in footer', NULL, '2025-11-14 09:53:09'),
(192, 'general', 'phone', '0785 750 117', NULL, NULL, '2025-11-14 10:20:23'),
(467, 'general', 'homepage_subtitle', 'Leading Technology University', NULL, NULL, '2025-11-14 10:22:26'),
(468, 'general', 'homepage_description', '', NULL, NULL, '2025-11-14 10:22:26'),
(469, 'general', 'homepage_hero_image', '', NULL, NULL, '2025-11-14 10:22:26'),
(470, 'general', 'homepage_features_enabled', '0', NULL, NULL, '2025-11-14 10:22:26'),
(471, 'general', 'contact_email', '', NULL, NULL, '2025-11-14 10:23:21'),
(472, 'general', 'contact_phone', '', NULL, NULL, '2025-11-14 10:23:21'),
(473, 'general', 'contact_address', '', NULL, NULL, '2025-11-14 10:23:21'),
(474, 'general', 'contact_city', '', NULL, NULL, '2025-11-14 10:23:21'),
(475, 'general', 'contact_country', '', NULL, NULL, '2025-11-14 10:23:21'),
(476, 'general', 'contact_latitude', '', NULL, NULL, '2025-11-14 10:23:21'),
(477, 'general', 'contact_longitude', '', NULL, NULL, '2025-11-14 10:23:21'),
(478, 'general', 'contact_map_enabled', '1', NULL, NULL, '2025-11-14 10:23:21'),
(521, 'general', 'notice_edit_days_limit', '5', NULL, NULL, '2025-12-03 10:52:27'),
(522, 'general', 'notice_delete_days_limit', '3', NULL, NULL, '2025-12-03 10:52:27');

-- --------------------------------------------------------

--
-- Table structure for table `sponsors`
--

CREATE TABLE `sponsors` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `sponsor_type` enum('individual','organization','government','ngo','religious','other') NOT NULL DEFAULT 'individual',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `created_by` int(11) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sponsors`
--

INSERT INTO `sponsors` (`id`, `name`, `email`, `phone`, `address`, `sponsor_type`, `status`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
(1, 'chance', 'sagesangwa@gmail.com', '0785750117', '', 'organization', 'active', '2025-12-06 16:12:50', NULL, 117, NULL),
(2, 'John Smith Foundation', 'john@smithfoundation.org', '+1234567890', '123 Foundation St, City', 'organization', 'active', '2025-12-06 16:18:53', NULL, 1, NULL),
(3, 'Mary Johnson', 'mary.j@email.com', '+1234567891', '456 Donor Ave, Town', 'individual', 'active', '2025-12-06 16:18:53', NULL, 1, NULL),
(4, 'Government Scholarship Board', 'info@govscholarship.gov', '+1234567892', '789 Gov Blvd, Capital', 'government', 'active', '2025-12-06 16:18:53', NULL, 1, NULL),
(5, 'Education NGO International', 'contact@educationngo.org', '+1234567893', '321 NGO Way, District', 'ngo', 'active', '2025-12-06 16:18:53', NULL, 1, NULL),
(6, 'Local Church Scholarship Fund', 'church@localchurch.org', '+1234567894', '654 Church St, Village', 'religious', 'active', '2025-12-06 16:18:53', NULL, 1, NULL),
(7, 'John Smith Foundation', 'john@smithfoundation.org', '+1234567890', '123 Foundation St, City', 'organization', 'active', '2025-12-06 16:18:54', NULL, 1, NULL),
(8, 'Mary Johnson', 'mary.j@email.com', '+1234567891', '456 Donor Ave, Town', 'individual', 'active', '2025-12-06 16:18:54', NULL, 1, NULL),
(9, 'Government Scholarship Board', 'info@govscholarship.gov', '+1234567892', '789 Gov Blvd, Capital', 'government', 'active', '2025-12-06 16:18:54', NULL, 1, NULL),
(10, 'Education NGO International', 'contact@educationngo.org', '+1234567893', '321 NGO Way, District', 'ngo', 'active', '2025-12-06 16:18:54', NULL, 1, NULL),
(11, 'Local Church Scholarship Fund', 'church@localchurch.org', '+1234567894', '654 Church St, Village', 'religious', 'active', '2025-12-06 16:18:54', NULL, 1, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `staff_activity_logs`
--

CREATE TABLE `staff_activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `action` varchar(100) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `staff_assignments`
--

CREATE TABLE `staff_assignments` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `scope_type` enum('department','faculty','class','general') NOT NULL DEFAULT 'department',
  `scope_id` int(11) DEFAULT NULL,
  `role` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `staff_assignments`
--

INSERT INTO `staff_assignments` (`id`, `user_id`, `scope_type`, `scope_id`, `role`, `created_at`, `updated_at`) VALUES
(3, 146, 'class', 1, 'lecturer', '2025-11-20 13:32:21', '2025-11-21 18:33:12'),
(4, 76, 'class', 2, 'lecturer', '2025-11-20 13:41:49', '2025-11-21 20:39:07'),
(5, 76, 'class', 1, 'lecturer', '2025-11-21 18:01:56', '2025-11-21 19:12:10'),
(6, 146, 'class', 2, 'lecturer', '2025-11-21 19:37:11', '2025-11-21 19:37:11');

-- --------------------------------------------------------

--
-- Table structure for table `staff_drafts`
--

CREATE TABLE `staff_drafts` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `type` enum('announcement','assignment','timetable_note','general') DEFAULT 'general',
  `status` enum('draft','pending','approved','rejected','published') DEFAULT 'draft',
  `scope_type` enum('faculty','department','all') DEFAULT 'department',
  `scope_id` int(11) DEFAULT NULL,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `staff_drafts`
--

INSERT INTO `staff_drafts` (`id`, `user_id`, `title`, `content`, `type`, `status`, `scope_type`, `scope_id`, `submitted_at`, `approved_at`, `approved_by`, `rejection_reason`, `created_at`, `updated_at`) VALUES
(1, 76, 'mis', 'hello my students', 'announcement', 'published', 'department', 1, NULL, NULL, NULL, NULL, '2025-11-20 12:07:16', '2025-11-20 12:29:23'),
(3, 76, 'eee', '', 'announcement', 'published', 'department', 1, NULL, NULL, NULL, NULL, '2025-12-03 09:28:53', '2025-12-03 09:28:53');

-- --------------------------------------------------------

--
-- Table structure for table `staff_notifications`
--

CREATE TABLE `staff_notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` varchar(50) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `registration_number` varchar(20) NOT NULL,
  `rfid_tag` varchar(50) DEFAULT NULL,
  `fingerprint_id` varchar(50) DEFAULT NULL,
  `qr_code` varchar(100) DEFAULT NULL,
  `faculty_id` int(11) NOT NULL,
  `department_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `year_of_study` int(2) NOT NULL,
  `attendance_method` varchar(255) DEFAULT 'rfid',
  `finance_support` enum('self_sponsored','scholarship') DEFAULT 'self_sponsored',
  `sponsor_id` int(11) DEFAULT NULL,
  `finance_verified` tinyint(1) DEFAULT 0,
  `admission_date` date DEFAULT NULL,
  `status` enum('active','inactive','graduated','suspended') DEFAULT 'active',
  `assigned_status` enum('assigned','not_assigned') DEFAULT 'not_assigned',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `user_id`, `registration_number`, `rfid_tag`, `fingerprint_id`, `qr_code`, `faculty_id`, `department_id`, `class_id`, `year_of_study`, `attendance_method`, `finance_support`, `sponsor_id`, `finance_verified`, `admission_date`, `status`, `assigned_status`, `created_at`, `updated_at`) VALUES
(3, 63, '23/23333', 'RFID_1YC1WDZNX', 'FP_Q199QNXG6', NULL, 2, 3, 4, 1, 'qr', '', 1, 0, '2025-11-08', 'active', 'assigned', '2025-11-08 08:55:48', '2025-12-06 16:25:45'),
(5, 3, 'STU00003', NULL, NULL, NULL, 1, 1, 1, 1, 'rfid,qr', '', 2, 0, NULL, 'active', 'not_assigned', '2025-11-09 08:51:01', '2025-12-06 16:18:53'),
(8, 38, 'STU00038', 'RFID_8YNFJF8DL', 'FP_P6AOLNNHY', '', 1, 1, 1, 1, 'rfid', 'self_sponsored', NULL, 0, '2025-11-14', 'active', 'assigned', '2025-11-09 08:51:01', '2025-12-06 13:08:33'),
(10, 40, 'STU00040', '', '', '', 1, 1, 2, 1, 'rfid', 'self_sponsored', NULL, 0, '2025-11-18', 'active', 'assigned', '2025-11-09 08:51:01', '2025-11-27 15:15:21'),
(16, 143, '23/23395', 'RFID_FCRLQECOF', '', NULL, 1, 1, 1, 1, 'fingerprint', 'self_sponsored', NULL, 0, '2025-11-25', 'active', 'not_assigned', '2025-11-14 12:28:00', '2025-11-25 16:23:15'),
(19, 148, '23/233888', 'RFID_V4911T3O8', 'FP_SGFVS1LVI', 'rrt564', 1, 1, 1, 1, 'rfid', 'self_sponsored', NULL, 0, '2025-11-26', 'active', 'not_assigned', '2025-11-26 11:08:30', '2025-11-27 14:45:08'),
(20, 149, '23/233944', 'RFID_FCRLQECOF', 'FP_PJA4M8OP0', '', 1, 1, 2, 2, 'fingerprint', 'self_sponsored', NULL, 0, '2025-11-26', 'active', 'not_assigned', '2025-11-26 11:10:44', '2025-11-27 15:06:54');

-- --------------------------------------------------------

--
-- Table structure for table `student_activity_logs`
--

CREATE TABLE `student_activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `action` varchar(100) NOT NULL,
  `details` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`details`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_enrollments`
--

CREATE TABLE `student_enrollments` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `module_id` int(11) NOT NULL,
  `academic_year_id` int(11) NOT NULL,
  `semester_id` int(11) NOT NULL,
  `enrollment_date` date NOT NULL,
  `status` enum('enrolled','dropped','completed') DEFAULT 'enrolled',
  `grade` varchar(5) DEFAULT NULL,
  `points` decimal(4,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_fees`
--

CREATE TABLE `student_fees` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `fee_type_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `academic_year` varchar(20) NOT NULL,
  `semester` varchar(20) DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `status` enum('unpaid','partial','paid') DEFAULT 'unpaid',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_notices`
--

CREATE TABLE `student_notices` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `body` text NOT NULL,
  `created_by` int(11) NOT NULL COMMENT 'User ID of the student who created the notice',
  `student_id` int(11) NOT NULL COMMENT 'Student ID from students table',
  `class_id` int(11) DEFAULT NULL COMMENT 'Student class ID for filtering',
  `department_id` int(11) DEFAULT NULL COMMENT 'Student department ID for filtering',
  `send_to` enum('my_class','classmates','lecturers','department') NOT NULL DEFAULT 'my_class' COMMENT 'Target audience for the notice',
  `recipients` text DEFAULT NULL COMMENT 'JSON array of specific recipient IDs if send_to is classmates or lecturers',
  `status` enum('draft','published','archived') NOT NULL DEFAULT 'published',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Student-created notices';

-- --------------------------------------------------------

--
-- Table structure for table `student_registrations`
--

CREATE TABLE `student_registrations` (
  `id` int(11) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `program` varchar(150) DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `student_registrations`
--

INSERT INTO `student_registrations` (`id`, `first_name`, `last_name`, `email`, `phone`, `program`, `status`, `notes`, `created_at`, `approved_by`, `approved_at`) VALUES
(1, 'THE', 'trigger', 'murahoalpha@gmail.com', '0788877634', '', 'approved', 'welcome to INES_AMS ', '2025-11-12 10:02:23', 112, '2025-12-04 21:23:01');

-- --------------------------------------------------------

--
-- Table structure for table `submissions`
--

CREATE TABLE `submissions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` varchar(50) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `system_logs`
--

CREATE TABLE `system_logs` (
  `id` int(11) NOT NULL,
  `level` enum('debug','info','warning','error','critical') DEFAULT 'info',
  `message` text NOT NULL,
  `context` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`context`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `timetables`
--

CREATE TABLE `timetables` (
  `id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `module_id` int(11) NOT NULL,
  `lecturer_id` int(11) NOT NULL,
  `room_id` int(11) DEFAULT NULL,
  `day_of_week` int(11) NOT NULL COMMENT '1=Monday, 2=Tuesday, etc.',
  `schedule_date` date DEFAULT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `category` enum('day','evening','weekend') NOT NULL DEFAULT 'day',
  `academic_year` varchar(20) NOT NULL,
  `semester` int(11) NOT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `timetables`
--

INSERT INTO `timetables` (`id`, `class_id`, `module_id`, `lecturer_id`, `room_id`, `day_of_week`, `schedule_date`, `start_time`, `end_time`, `category`, `academic_year`, `semester`, `status`, `created_at`, `updated_at`) VALUES
(4, 1, 1, 9, 2, 2, '2025-11-18', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-18 16:01:38', '2025-11-21 16:33:12'),
(32, 1, 8, 9, 5, 1, '2025-11-24', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:13', '2025-11-19 23:07:13'),
(33, 1, 8, 9, 5, 1, '2025-12-01', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:13', '2025-11-19 23:07:13'),
(34, 1, 8, 9, 5, 1, '2025-12-08', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:13', '2025-11-19 23:07:13'),
(35, 1, 8, 9, 5, 1, '2025-12-15', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:13', '2025-11-19 23:07:13'),
(36, 1, 8, 9, 5, 1, '2025-12-22', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:13', '2025-11-19 23:07:13'),
(37, 1, 8, 9, 5, 1, '2025-12-29', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:13', '2025-11-19 23:07:13'),
(38, 1, 8, 9, 5, 1, '2026-01-05', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:13', '2025-11-19 23:07:13'),
(39, 1, 8, 9, 5, 1, '2026-01-12', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:13', '2025-11-19 23:07:13'),
(40, 1, 8, 9, 5, 1, '2026-01-19', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:13', '2025-11-19 23:07:13'),
(41, 1, 8, 9, 5, 1, '2026-01-26', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:13', '2025-11-19 23:07:13'),
(42, 1, 8, 9, 5, 1, '2026-02-02', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:13', '2025-11-19 23:07:13'),
(43, 1, 8, 9, 5, 1, '2026-02-09', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:13', '2025-11-19 23:07:13'),
(44, 1, 8, 9, 5, 1, '2026-02-16', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:13', '2025-11-19 23:07:13'),
(45, 1, 8, 9, 5, 2, '2025-11-25', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:13', '2025-11-19 23:07:13'),
(46, 1, 8, 9, 5, 2, '2025-12-02', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:13', '2025-11-19 23:07:13'),
(47, 1, 8, 9, 5, 2, '2025-12-09', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:13', '2025-11-19 23:07:13'),
(48, 1, 8, 9, 5, 2, '2025-12-16', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:13', '2025-11-19 23:07:13'),
(49, 1, 8, 9, 5, 2, '2025-12-23', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:13', '2025-11-19 23:07:13'),
(50, 1, 8, 9, 5, 2, '2025-12-30', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:13', '2025-11-19 23:07:13'),
(51, 1, 8, 9, 5, 2, '2026-01-06', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:13', '2025-11-19 23:07:13'),
(52, 1, 8, 9, 5, 2, '2026-01-13', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:13', '2025-11-19 23:07:13'),
(53, 1, 8, 9, 5, 2, '2026-01-20', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:13', '2025-11-19 23:07:13'),
(54, 1, 8, 9, 5, 2, '2026-01-27', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:13', '2025-11-19 23:07:13'),
(55, 1, 8, 9, 5, 2, '2026-02-03', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:14', '2025-11-19 23:07:14'),
(56, 1, 8, 9, 5, 2, '2026-02-10', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:14', '2025-11-19 23:07:14'),
(57, 1, 8, 9, 5, 2, '2026-02-17', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:14', '2025-11-19 23:07:14'),
(58, 1, 8, 9, 5, 3, '2025-11-26', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:14', '2025-11-19 23:07:14'),
(59, 1, 8, 9, 5, 3, '2025-12-03', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:14', '2025-11-19 23:07:14'),
(60, 1, 8, 9, 5, 3, '2025-12-10', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:14', '2025-11-19 23:07:14'),
(61, 1, 8, 9, 5, 3, '2025-12-17', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:14', '2025-11-19 23:07:14'),
(62, 1, 8, 9, 5, 3, '2025-12-24', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:14', '2025-11-19 23:07:14'),
(63, 1, 8, 9, 5, 3, '2025-12-31', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:14', '2025-11-19 23:07:14'),
(64, 1, 8, 9, 5, 3, '2026-01-07', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:14', '2025-11-19 23:07:14'),
(65, 1, 8, 9, 5, 3, '2026-01-14', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:14', '2025-11-19 23:07:14'),
(66, 1, 8, 9, 5, 3, '2026-01-21', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:14', '2025-11-19 23:07:14'),
(67, 1, 8, 9, 5, 3, '2026-01-28', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:14', '2025-11-19 23:07:14'),
(68, 1, 8, 9, 5, 3, '2026-02-04', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:14', '2025-11-19 23:07:14'),
(69, 1, 8, 9, 5, 3, '2026-02-11', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:14', '2025-11-19 23:07:14'),
(70, 1, 8, 9, 5, 3, '2026-02-18', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:14', '2025-11-19 23:07:14'),
(71, 1, 8, 9, 5, 4, '2025-11-20', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:14', '2025-11-19 23:07:14'),
(72, 1, 8, 9, 5, 4, '2025-11-27', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:14', '2025-11-19 23:07:14'),
(73, 1, 8, 9, 5, 4, '2025-12-04', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:14', '2025-11-19 23:07:14'),
(74, 1, 8, 9, 5, 4, '2025-12-11', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:14', '2025-11-19 23:07:14'),
(75, 1, 8, 9, 5, 4, '2025-12-18', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:14', '2025-11-19 23:07:14'),
(76, 1, 8, 9, 5, 4, '2025-12-25', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:14', '2025-11-19 23:07:14'),
(77, 1, 8, 9, 5, 4, '2026-01-01', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:14', '2025-11-19 23:07:14'),
(78, 1, 8, 9, 5, 4, '2026-01-08', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:14', '2025-11-19 23:07:14'),
(79, 1, 8, 9, 5, 4, '2026-01-15', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:14', '2025-11-19 23:07:14'),
(80, 1, 8, 9, 5, 4, '2026-01-22', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:14', '2025-11-19 23:07:14'),
(81, 1, 8, 9, 5, 4, '2026-01-29', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:14', '2025-11-19 23:07:14'),
(82, 1, 8, 9, 5, 4, '2026-02-05', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:14', '2025-11-19 23:07:14'),
(83, 1, 8, 9, 5, 4, '2026-02-12', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:14', '2025-11-19 23:07:14'),
(84, 1, 8, 9, 5, 4, '2026-02-19', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:14', '2025-11-19 23:07:14'),
(85, 1, 8, 9, 5, 5, '2025-11-21', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:14', '2025-11-19 23:07:14'),
(86, 1, 8, 9, 5, 5, '2025-11-28', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:15', '2025-11-19 23:07:15'),
(87, 1, 8, 9, 5, 5, '2025-12-05', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:15', '2025-11-19 23:07:15'),
(88, 1, 8, 9, 5, 5, '2025-12-12', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:15', '2025-11-19 23:07:15'),
(89, 1, 8, 9, 5, 5, '2025-12-19', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:15', '2025-11-19 23:07:15'),
(90, 1, 8, 9, 5, 5, '2025-12-26', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:15', '2025-11-19 23:07:15'),
(91, 1, 8, 9, 5, 5, '2026-01-02', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:15', '2025-11-19 23:07:15'),
(92, 1, 8, 9, 5, 5, '2026-01-09', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:15', '2025-11-19 23:07:15'),
(93, 1, 8, 9, 5, 5, '2026-01-16', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:15', '2025-11-19 23:07:15'),
(94, 1, 8, 9, 5, 5, '2026-01-23', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:15', '2025-11-19 23:07:15'),
(95, 1, 8, 9, 5, 5, '2026-01-30', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:15', '2025-11-19 23:07:15'),
(96, 1, 8, 9, 5, 5, '2026-02-06', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:15', '2025-11-19 23:07:15'),
(97, 1, 8, 9, 5, 5, '2026-02-13', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:15', '2025-11-19 23:07:15'),
(98, 1, 8, 9, 5, 5, '2026-02-20', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-19 23:07:15', '2025-11-19 23:07:15'),
(139, 1, 8, 9, 4, 2, '2025-11-25', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:19', '2025-11-20 11:36:19'),
(140, 1, 8, 9, 4, 2, '2025-12-02', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:20', '2025-11-20 11:36:20'),
(141, 1, 8, 9, 4, 2, '2025-12-09', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:20', '2025-11-20 11:36:20'),
(142, 1, 8, 9, 4, 2, '2025-12-16', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:20', '2025-11-20 11:36:20'),
(143, 1, 8, 9, 4, 2, '2025-12-23', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:20', '2025-11-20 11:36:20'),
(144, 1, 8, 9, 4, 2, '2025-12-30', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:20', '2025-11-20 11:36:20'),
(145, 1, 8, 9, 4, 2, '2026-01-06', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:20', '2025-11-20 11:36:20'),
(146, 1, 8, 9, 4, 2, '2026-01-13', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:20', '2025-11-20 11:36:20'),
(147, 1, 8, 9, 4, 2, '2026-01-20', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:20', '2025-11-20 11:36:20'),
(148, 1, 8, 9, 4, 2, '2026-01-27', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:20', '2025-11-20 11:36:20'),
(149, 1, 8, 9, 4, 2, '2026-02-03', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:20', '2025-11-20 11:36:20'),
(150, 1, 8, 9, 4, 2, '2026-02-10', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:20', '2025-11-20 11:36:20'),
(151, 1, 8, 9, 4, 3, '2025-11-26', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:20', '2025-11-20 11:36:20'),
(152, 1, 8, 9, 4, 3, '2025-12-03', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:20', '2025-11-20 11:36:20'),
(153, 1, 8, 9, 4, 3, '2025-12-10', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:21', '2025-11-20 11:36:21'),
(154, 1, 8, 9, 4, 3, '2025-12-17', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:21', '2025-11-20 11:36:21'),
(155, 1, 8, 9, 4, 3, '2025-12-24', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:21', '2025-11-20 11:36:21'),
(156, 1, 8, 9, 4, 3, '2025-12-31', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:21', '2025-11-20 11:36:21'),
(157, 1, 8, 9, 4, 3, '2026-01-07', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:21', '2025-11-20 11:36:21'),
(158, 1, 8, 9, 4, 3, '2026-01-14', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:21', '2025-11-20 11:36:21'),
(159, 1, 8, 9, 4, 3, '2026-01-21', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:21', '2025-11-20 11:36:21'),
(160, 1, 8, 9, 4, 3, '2026-01-28', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:21', '2025-11-20 11:36:21'),
(161, 1, 8, 9, 4, 3, '2026-02-04', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:21', '2025-11-20 11:36:21'),
(162, 1, 8, 9, 4, 3, '2026-02-11', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:21', '2025-11-20 11:36:21'),
(163, 1, 8, 9, 4, 4, '2025-11-20', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:21', '2025-11-20 11:36:21'),
(164, 1, 8, 9, 4, 4, '2025-11-27', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:21', '2025-11-20 11:36:21'),
(165, 1, 8, 9, 4, 4, '2025-12-04', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:21', '2025-11-20 11:36:21'),
(166, 1, 8, 9, 4, 4, '2025-12-11', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:21', '2025-11-20 11:36:21'),
(167, 1, 8, 9, 4, 4, '2025-12-18', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:21', '2025-11-20 11:36:21'),
(168, 1, 8, 9, 4, 4, '2025-12-25', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:22', '2025-11-20 11:36:22'),
(169, 1, 8, 9, 4, 4, '2026-01-01', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:22', '2025-11-20 11:36:22'),
(170, 1, 8, 9, 4, 4, '2026-01-08', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:22', '2025-11-20 11:36:22'),
(171, 1, 8, 9, 4, 4, '2026-01-15', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:22', '2025-11-20 11:36:22'),
(172, 1, 8, 9, 4, 4, '2026-01-22', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:22', '2025-11-20 11:36:22'),
(173, 1, 8, 9, 4, 4, '2026-01-29', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:22', '2025-11-20 11:36:22'),
(174, 1, 8, 9, 4, 4, '2026-02-05', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:22', '2025-11-20 11:36:22'),
(175, 1, 8, 9, 4, 4, '2026-02-12', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:22', '2025-11-20 11:36:22'),
(176, 1, 8, 9, 4, 5, '2025-11-21', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:22', '2025-11-20 11:36:22'),
(177, 1, 8, 9, 4, 5, '2025-11-28', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:22', '2025-11-20 11:36:22'),
(178, 1, 8, 9, 4, 5, '2025-12-05', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:22', '2025-11-20 11:36:22'),
(179, 1, 8, 9, 4, 5, '2025-12-12', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:22', '2025-11-20 11:36:22'),
(180, 1, 8, 9, 4, 5, '2025-12-19', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:22', '2025-11-20 11:36:22'),
(181, 1, 8, 9, 4, 5, '2025-12-26', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:22', '2025-11-20 11:36:22'),
(182, 1, 8, 9, 4, 5, '2026-01-02', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:23', '2025-11-20 11:36:23'),
(183, 1, 8, 9, 4, 5, '2026-01-09', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:23', '2025-11-20 11:36:23'),
(184, 1, 8, 9, 4, 5, '2026-01-16', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:23', '2025-11-20 11:36:23'),
(185, 1, 8, 9, 4, 5, '2026-01-23', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:23', '2025-11-20 11:36:23'),
(186, 1, 8, 9, 4, 5, '2026-01-30', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:23', '2025-11-20 11:36:23'),
(187, 1, 8, 9, 4, 5, '2026-02-06', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:23', '2025-11-20 11:36:23'),
(188, 1, 8, 9, 4, 5, '2026-02-13', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-20 11:36:23', '2025-11-20 11:36:23'),
(189, 2, 7, 5, 3, 2, '2025-11-25', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:49', '2025-11-20 11:41:49'),
(190, 2, 7, 5, 3, 2, '2025-12-02', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:49', '2025-11-20 11:41:49'),
(191, 2, 7, 5, 3, 2, '2025-12-09', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:49', '2025-11-20 11:41:49'),
(192, 2, 7, 5, 3, 2, '2025-12-16', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:49', '2025-11-20 11:41:49'),
(193, 2, 7, 5, 3, 2, '2025-12-23', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:49', '2025-11-20 11:41:49'),
(194, 2, 7, 5, 3, 2, '2025-12-30', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:49', '2025-11-20 11:41:49'),
(195, 2, 7, 5, 3, 2, '2026-01-06', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:50', '2025-11-20 11:41:50'),
(196, 2, 7, 5, 3, 2, '2026-01-13', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:50', '2025-11-20 11:41:50'),
(197, 2, 7, 5, 3, 2, '2026-01-20', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:50', '2025-11-20 11:41:50'),
(198, 2, 7, 5, 3, 2, '2026-01-27', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:50', '2025-11-20 11:41:50'),
(199, 2, 7, 5, 3, 2, '2026-02-03', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:50', '2025-11-20 11:41:50'),
(200, 2, 7, 5, 3, 2, '2026-02-10', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:50', '2025-11-20 11:41:50'),
(201, 2, 7, 5, 3, 2, '2026-02-17', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:50', '2025-11-20 11:41:50'),
(202, 2, 7, 5, 3, 3, '2025-11-26', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:50', '2025-11-20 11:41:50'),
(203, 2, 7, 5, 3, 3, '2025-12-03', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:51', '2025-11-20 11:41:51'),
(204, 2, 7, 5, 3, 3, '2025-12-10', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:51', '2025-11-20 11:41:51'),
(205, 2, 7, 5, 3, 3, '2025-12-17', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:51', '2025-11-20 11:41:51'),
(206, 2, 7, 5, 3, 3, '2025-12-24', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:51', '2025-11-20 11:41:51'),
(207, 2, 7, 5, 3, 3, '2025-12-31', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:51', '2025-11-20 11:41:51'),
(208, 2, 7, 5, 3, 3, '2026-01-07', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:51', '2025-11-20 11:41:51'),
(209, 2, 7, 5, 3, 3, '2026-01-14', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:51', '2025-11-20 11:41:51'),
(210, 2, 7, 5, 3, 3, '2026-01-21', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:51', '2025-11-20 11:41:51'),
(211, 2, 7, 5, 3, 3, '2026-01-28', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:51', '2025-11-20 11:41:51'),
(212, 2, 7, 5, 3, 3, '2026-02-04', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:51', '2025-11-20 11:41:51'),
(213, 2, 7, 5, 3, 3, '2026-02-11', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:51', '2025-11-20 11:41:51'),
(214, 2, 7, 5, 3, 3, '2026-02-18', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:51', '2025-11-20 11:41:51'),
(215, 2, 7, 5, 3, 4, '2025-11-20', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:51', '2025-11-20 11:41:51'),
(216, 2, 7, 5, 3, 4, '2025-11-27', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:51', '2025-11-20 11:41:51'),
(217, 2, 7, 5, 3, 4, '2025-12-04', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:52', '2025-11-20 11:41:52'),
(218, 2, 7, 5, 3, 4, '2025-12-11', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:52', '2025-11-20 11:41:52'),
(219, 2, 7, 5, 3, 4, '2025-12-18', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:52', '2025-11-20 11:41:52'),
(220, 2, 7, 5, 3, 4, '2025-12-25', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:52', '2025-11-20 11:41:52'),
(221, 2, 7, 5, 3, 4, '2026-01-01', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:52', '2025-11-20 11:41:52'),
(222, 2, 7, 5, 3, 4, '2026-01-08', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:52', '2025-11-20 11:41:52'),
(223, 2, 7, 5, 3, 4, '2026-01-15', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:52', '2025-11-20 11:41:52'),
(224, 2, 7, 5, 3, 4, '2026-01-22', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:52', '2025-11-20 11:41:52'),
(225, 2, 7, 5, 3, 4, '2026-01-29', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:52', '2025-11-20 11:41:52'),
(226, 2, 7, 5, 3, 4, '2026-02-05', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:52', '2025-11-20 11:41:52'),
(227, 2, 7, 5, 3, 4, '2026-02-12', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:52', '2025-11-20 11:41:52'),
(228, 2, 7, 5, 3, 4, '2026-02-19', '00:00:00', '00:00:00', 'day', '2024/2025', 1, 'active', '2025-11-20 11:41:52', '2025-11-20 11:41:52'),
(536, 1, 7, 5, 7, 1, '2025-11-24', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:07', '2025-11-21 17:12:07'),
(537, 1, 7, 5, 7, 1, '2025-12-01', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:07', '2025-11-21 17:12:07'),
(538, 1, 7, 5, 7, 1, '2025-12-08', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:07', '2025-11-21 17:12:07'),
(539, 1, 7, 5, 7, 1, '2025-12-15', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:07', '2025-11-21 17:12:07'),
(540, 1, 7, 5, 7, 1, '2025-12-22', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:07', '2025-11-21 17:12:07'),
(541, 1, 7, 5, 7, 1, '2025-12-29', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:07', '2025-11-21 17:12:07'),
(542, 1, 7, 5, 7, 1, '2026-01-05', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:07', '2025-11-21 17:12:07'),
(543, 1, 7, 5, 7, 1, '2026-01-12', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:07', '2025-11-21 17:12:07'),
(544, 1, 7, 5, 7, 1, '2026-01-19', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:07', '2025-11-21 17:12:07'),
(545, 1, 7, 5, 7, 2, '2025-11-25', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:07', '2025-11-21 17:12:07'),
(546, 1, 7, 5, 7, 2, '2025-12-02', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:07', '2025-11-21 17:12:07'),
(547, 1, 7, 5, 7, 2, '2025-12-09', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:07', '2025-11-21 17:12:07'),
(548, 1, 7, 5, 7, 2, '2025-12-16', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:07', '2025-11-21 17:12:07'),
(549, 1, 7, 5, 7, 2, '2025-12-23', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:07', '2025-11-21 17:12:07'),
(550, 1, 7, 5, 7, 2, '2025-12-30', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:08', '2025-11-21 17:12:08'),
(551, 1, 7, 5, 7, 2, '2026-01-06', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:08', '2025-11-21 17:12:08'),
(552, 1, 7, 5, 7, 2, '2026-01-13', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:08', '2025-11-21 17:12:08'),
(553, 1, 7, 5, 7, 2, '2026-01-20', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:08', '2025-11-21 17:12:08'),
(554, 1, 7, 5, 7, 3, '2025-11-26', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:08', '2025-11-21 17:12:08'),
(555, 1, 7, 5, 7, 3, '2025-12-03', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:08', '2025-11-21 17:12:08'),
(556, 1, 7, 5, 7, 3, '2025-12-10', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:08', '2025-11-21 17:12:08'),
(557, 1, 7, 5, 7, 3, '2025-12-17', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:08', '2025-11-21 17:12:08'),
(558, 1, 7, 5, 7, 3, '2025-12-24', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:08', '2025-11-21 17:12:08'),
(559, 1, 7, 5, 7, 3, '2025-12-31', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:08', '2025-11-21 17:12:08'),
(560, 1, 7, 5, 7, 3, '2026-01-07', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:08', '2025-11-21 17:12:08'),
(561, 1, 7, 5, 7, 3, '2026-01-14', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:08', '2025-11-21 17:12:08'),
(562, 1, 7, 5, 7, 3, '2026-01-21', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:09', '2025-11-21 17:12:09'),
(563, 1, 7, 5, 7, 4, '2025-11-27', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:09', '2025-11-21 17:12:09'),
(564, 1, 7, 5, 7, 4, '2025-12-04', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:09', '2025-11-21 17:12:09'),
(565, 1, 7, 5, 7, 4, '2025-12-11', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:09', '2025-11-21 17:12:09'),
(566, 1, 7, 5, 7, 4, '2025-12-18', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:09', '2025-11-21 17:12:09'),
(567, 1, 7, 5, 7, 4, '2025-12-25', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:09', '2025-11-21 17:12:09'),
(568, 1, 7, 5, 7, 4, '2026-01-01', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:09', '2025-11-21 17:12:09'),
(569, 1, 7, 5, 7, 4, '2026-01-08', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:09', '2025-11-21 17:12:09'),
(570, 1, 7, 5, 7, 4, '2026-01-15', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:09', '2025-11-21 17:12:09'),
(571, 1, 7, 5, 7, 5, '2025-11-21', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:09', '2025-11-21 17:12:09'),
(572, 1, 7, 5, 7, 5, '2025-11-28', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:09', '2025-11-21 17:12:09'),
(573, 1, 7, 5, 7, 5, '2025-12-05', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:09', '2025-11-21 17:12:09'),
(574, 1, 7, 5, 7, 5, '2025-12-12', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:09', '2025-11-21 17:12:09'),
(575, 1, 7, 5, 7, 5, '2025-12-19', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:09', '2025-11-21 17:12:09'),
(576, 1, 7, 5, 7, 5, '2025-12-26', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:09', '2025-11-21 17:12:09'),
(577, 1, 7, 5, 7, 5, '2026-01-02', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:09', '2025-11-21 17:12:09'),
(578, 1, 7, 5, 7, 5, '2026-01-09', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:10', '2025-11-21 17:12:10'),
(579, 1, 7, 5, 7, 5, '2026-01-16', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:12:10', '2025-11-21 17:12:10'),
(619, 2, 8, 5, 3, 1, '2025-11-24', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:38', '2025-11-21 17:16:38'),
(620, 2, 8, 5, 3, 1, '2025-12-01', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:38', '2025-11-21 17:16:38'),
(621, 2, 8, 5, 3, 1, '2025-12-08', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:38', '2025-11-21 17:16:38'),
(622, 2, 8, 5, 3, 1, '2025-12-15', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:38', '2025-11-21 17:16:38'),
(623, 2, 8, 5, 3, 1, '2025-12-22', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:38', '2025-11-21 17:16:38'),
(624, 2, 8, 5, 3, 1, '2025-12-29', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:38', '2025-11-21 17:16:38'),
(625, 2, 8, 5, 3, 1, '2026-01-05', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:38', '2025-11-21 17:16:39'),
(626, 2, 8, 5, 3, 1, '2026-01-12', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:39', '2025-11-21 17:16:39'),
(627, 2, 8, 5, 3, 1, '2026-01-19', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:39', '2025-11-21 17:16:39'),
(628, 2, 8, 5, 3, 1, '2026-01-26', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:39', '2025-11-21 17:16:39'),
(629, 2, 8, 5, 3, 1, '2026-02-02', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:39', '2025-11-21 17:16:39'),
(630, 2, 8, 5, 3, 1, '2026-02-09', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:39', '2025-11-21 17:16:39'),
(631, 2, 8, 5, 3, 1, '2026-02-16', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:39', '2025-11-21 17:16:39'),
(632, 2, 8, 5, 3, 2, '2025-11-25', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:39', '2025-11-21 17:16:39'),
(633, 2, 8, 5, 3, 2, '2025-12-02', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:39', '2025-11-21 17:16:39'),
(634, 2, 8, 5, 3, 2, '2025-12-09', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:39', '2025-11-21 17:16:39'),
(635, 2, 8, 5, 3, 2, '2025-12-16', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:40', '2025-11-21 17:16:40'),
(636, 2, 8, 5, 3, 2, '2025-12-23', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:40', '2025-11-21 17:16:40'),
(637, 2, 8, 5, 3, 2, '2025-12-30', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:40', '2025-11-21 17:16:40'),
(638, 2, 8, 5, 3, 2, '2026-01-06', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:40', '2025-11-21 17:16:40'),
(639, 2, 8, 5, 3, 2, '2026-01-13', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:40', '2025-11-21 17:16:40'),
(640, 2, 8, 5, 3, 2, '2026-01-20', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:40', '2025-11-21 17:16:40'),
(641, 2, 8, 5, 3, 2, '2026-01-27', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:40', '2025-11-21 17:16:40'),
(642, 2, 8, 5, 3, 2, '2026-02-03', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:40', '2025-11-21 17:16:40'),
(643, 2, 8, 5, 3, 2, '2026-02-10', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:40', '2025-11-21 17:16:40'),
(644, 2, 8, 5, 3, 2, '2026-02-17', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:40', '2025-11-21 17:16:40'),
(645, 2, 8, 5, 3, 3, '2025-11-26', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:40', '2025-11-21 17:16:40'),
(646, 2, 8, 5, 3, 3, '2025-12-03', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:40', '2025-11-21 17:16:40'),
(647, 2, 8, 5, 3, 3, '2025-12-10', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:40', '2025-11-21 17:16:40'),
(648, 2, 8, 5, 3, 3, '2025-12-17', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:40', '2025-11-21 17:16:40'),
(649, 2, 8, 5, 3, 3, '2025-12-24', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:40', '2025-11-21 17:16:40'),
(650, 2, 8, 5, 3, 3, '2025-12-31', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:41', '2025-11-21 17:16:41'),
(651, 2, 8, 5, 3, 3, '2026-01-07', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:41', '2025-11-21 17:16:41'),
(652, 2, 8, 5, 3, 3, '2026-01-14', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:41', '2025-11-21 17:16:41'),
(653, 2, 8, 5, 3, 3, '2026-01-21', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:41', '2025-11-21 17:16:41'),
(654, 2, 8, 5, 3, 3, '2026-01-28', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:41', '2025-11-21 17:16:41'),
(655, 2, 8, 5, 3, 3, '2026-02-04', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:41', '2025-11-21 17:16:41'),
(656, 2, 8, 5, 3, 3, '2026-02-11', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:41', '2025-11-21 17:16:41'),
(657, 2, 8, 5, 3, 3, '2026-02-18', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:16:41', '2025-11-21 17:16:41'),
(658, 2, 8, 9, 7, 1, '2025-11-24', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:11', '2025-11-21 17:37:11'),
(659, 2, 8, 9, 7, 1, '2025-12-01', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:11', '2025-11-21 17:37:11'),
(660, 2, 8, 9, 7, 1, '2025-12-08', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:11', '2025-11-21 17:37:11'),
(661, 2, 8, 9, 7, 1, '2025-12-15', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:11', '2025-11-21 17:37:11'),
(662, 2, 8, 9, 7, 1, '2025-12-22', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:11', '2025-11-21 17:37:11'),
(663, 2, 8, 9, 7, 1, '2025-12-29', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:11', '2025-11-21 17:37:11'),
(664, 2, 8, 9, 7, 1, '2026-01-05', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:12', '2025-11-21 17:37:12'),
(665, 2, 8, 9, 7, 1, '2026-01-12', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:12', '2025-11-21 17:37:12'),
(666, 2, 8, 9, 7, 1, '2026-01-19', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:12', '2025-11-21 17:37:12'),
(667, 2, 8, 9, 7, 1, '2026-01-26', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:12', '2025-11-21 17:37:12'),
(668, 2, 8, 9, 7, 1, '2026-02-02', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:12', '2025-11-21 17:37:12'),
(669, 2, 8, 9, 7, 1, '2026-02-09', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:12', '2025-11-21 17:37:12'),
(670, 2, 8, 9, 7, 1, '2026-02-16', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:12', '2025-11-21 17:37:12'),
(671, 2, 8, 9, 7, 2, '2025-11-25', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:12', '2025-11-21 17:37:12'),
(672, 2, 8, 9, 7, 2, '2025-12-02', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:12', '2025-11-21 17:37:12'),
(673, 2, 8, 9, 7, 2, '2025-12-09', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:12', '2025-11-21 17:37:12'),
(674, 2, 8, 9, 7, 2, '2025-12-16', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:13', '2025-11-21 17:37:13'),
(675, 2, 8, 9, 7, 2, '2025-12-23', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:13', '2025-11-21 17:37:13'),
(676, 2, 8, 9, 7, 2, '2025-12-30', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:13', '2025-11-21 17:37:13'),
(677, 2, 8, 9, 7, 2, '2026-01-06', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:13', '2025-11-21 17:37:13'),
(678, 2, 8, 9, 7, 2, '2026-01-13', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:13', '2025-11-21 17:37:13'),
(679, 2, 8, 9, 7, 2, '2026-01-20', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:13', '2025-11-21 17:37:13'),
(680, 2, 8, 9, 7, 2, '2026-01-27', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:13', '2025-11-21 17:37:13'),
(681, 2, 8, 9, 7, 2, '2026-02-03', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:13', '2025-11-21 17:37:13'),
(682, 2, 8, 9, 7, 2, '2026-02-10', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:13', '2025-11-21 17:37:13'),
(683, 2, 8, 9, 7, 2, '2026-02-17', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:13', '2025-11-21 17:37:13'),
(684, 2, 8, 9, 7, 3, '2025-11-26', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:13', '2025-11-21 17:37:13'),
(685, 2, 8, 9, 7, 3, '2025-12-03', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:13', '2025-11-21 17:37:13'),
(686, 2, 8, 9, 7, 3, '2025-12-10', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:14', '2025-11-21 17:37:14'),
(687, 2, 8, 9, 7, 3, '2025-12-17', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:14', '2025-11-21 17:37:14'),
(688, 2, 8, 9, 7, 3, '2025-12-24', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:14', '2025-11-21 17:37:14'),
(689, 2, 8, 9, 7, 3, '2025-12-31', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:14', '2025-11-21 17:37:14'),
(690, 2, 8, 9, 7, 3, '2026-01-07', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:14', '2025-11-21 17:37:14'),
(691, 2, 8, 9, 7, 3, '2026-01-14', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:14', '2025-11-21 17:37:14'),
(692, 2, 8, 9, 7, 3, '2026-01-21', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:14', '2025-11-21 17:37:14'),
(693, 2, 8, 9, 7, 3, '2026-01-28', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:15', '2025-11-21 17:37:15'),
(694, 2, 8, 9, 7, 3, '2026-02-04', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:15', '2025-11-21 17:37:15'),
(695, 2, 8, 9, 7, 3, '2026-02-11', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:15', '2025-11-21 17:37:15'),
(696, 2, 8, 9, 7, 3, '2026-02-18', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:15', '2025-11-21 17:37:15'),
(697, 2, 8, 9, 7, 4, '2025-11-27', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:15', '2025-11-21 17:37:15'),
(698, 2, 8, 9, 7, 4, '2025-12-04', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:15', '2025-11-21 17:37:15'),
(699, 2, 8, 9, 7, 4, '2025-12-11', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:15', '2025-11-21 17:37:15'),
(700, 2, 8, 9, 7, 4, '2025-12-18', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:15', '2025-11-21 17:37:15'),
(701, 2, 8, 9, 7, 4, '2025-12-25', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:15', '2025-11-21 17:37:15'),
(702, 2, 8, 9, 7, 4, '2026-01-01', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:16', '2025-11-21 17:37:16'),
(703, 2, 8, 9, 7, 4, '2026-01-08', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:16', '2025-11-21 17:37:16'),
(704, 2, 8, 9, 7, 4, '2026-01-15', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:16', '2025-11-21 17:37:16'),
(705, 2, 8, 9, 7, 4, '2026-01-22', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:16', '2025-11-21 17:37:16'),
(706, 2, 8, 9, 7, 4, '2026-01-29', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:16', '2025-11-21 17:37:16'),
(707, 2, 8, 9, 7, 4, '2026-02-05', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:16', '2025-11-21 17:37:16'),
(708, 2, 8, 9, 7, 4, '2026-02-12', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:16', '2025-11-21 17:37:16'),
(709, 2, 8, 9, 7, 4, '2026-02-19', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:16', '2025-11-21 17:37:16'),
(710, 2, 8, 9, 7, 5, '2025-11-21', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:16', '2025-11-21 17:37:16'),
(711, 2, 8, 9, 7, 5, '2025-11-28', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:16', '2025-11-21 17:37:16'),
(712, 2, 8, 9, 7, 5, '2025-12-05', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:16', '2025-11-21 17:37:16'),
(713, 2, 8, 9, 7, 5, '2025-12-12', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:17', '2025-11-21 17:37:17'),
(714, 2, 8, 9, 7, 5, '2025-12-19', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:17', '2025-11-21 17:37:17'),
(715, 2, 8, 9, 7, 5, '2025-12-26', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:17', '2025-11-21 17:37:17'),
(716, 2, 8, 9, 7, 5, '2026-01-02', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:17', '2025-11-21 17:37:17'),
(717, 2, 8, 9, 7, 5, '2026-01-09', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:17', '2025-11-21 17:37:17'),
(718, 2, 8, 9, 7, 5, '2026-01-16', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:17', '2025-11-21 17:37:17'),
(719, 2, 8, 9, 7, 5, '2026-01-23', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:17', '2025-11-21 17:37:17'),
(720, 2, 8, 9, 7, 5, '2026-01-30', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:17', '2025-11-21 17:37:17'),
(721, 2, 8, 9, 7, 5, '2026-02-06', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:17', '2025-11-21 17:37:17'),
(722, 2, 8, 9, 7, 5, '2026-02-13', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:17', '2025-11-21 17:37:17'),
(723, 2, 8, 9, 7, 5, '2026-02-20', '00:00:00', '00:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 17:37:17', '2025-11-21 17:37:17'),
(724, 1, 8, 9, 7, 1, '2025-11-24', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:54', '2025-11-21 17:43:54'),
(725, 1, 8, 9, 7, 1, '2025-12-01', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:54', '2025-11-21 17:43:54'),
(726, 1, 8, 9, 7, 1, '2025-12-08', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:54', '2025-11-21 17:43:54'),
(727, 1, 8, 9, 7, 1, '2025-12-15', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:54', '2025-11-21 17:43:54'),
(728, 1, 8, 9, 7, 1, '2025-12-22', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:54', '2025-11-21 17:43:54'),
(729, 1, 8, 9, 7, 1, '2025-12-29', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:54', '2025-11-21 17:43:54'),
(730, 1, 8, 9, 7, 1, '2026-01-05', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:54', '2025-11-21 17:43:54'),
(731, 1, 8, 9, 7, 1, '2026-01-12', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:54', '2025-11-21 17:43:54'),
(732, 1, 8, 9, 7, 1, '2026-01-19', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:54', '2025-11-21 17:43:54'),
(733, 1, 8, 9, 7, 1, '2026-01-26', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:55', '2025-11-21 17:43:55'),
(734, 1, 8, 9, 7, 1, '2026-02-02', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:55', '2025-11-21 17:43:55'),
(735, 1, 8, 9, 7, 1, '2026-02-09', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:55', '2025-11-21 17:43:55'),
(736, 1, 8, 9, 7, 1, '2026-02-16', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:55', '2025-11-21 17:43:55'),
(737, 1, 8, 9, 7, 2, '2025-11-25', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:55', '2025-11-21 17:43:55'),
(738, 1, 8, 9, 7, 2, '2025-12-02', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:55', '2025-11-21 17:43:55'),
(739, 1, 8, 9, 7, 2, '2025-12-09', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:55', '2025-11-21 17:43:55'),
(740, 1, 8, 9, 7, 2, '2025-12-16', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:55', '2025-11-21 17:43:55'),
(741, 1, 8, 9, 7, 2, '2025-12-23', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:55', '2025-11-21 17:43:55'),
(742, 1, 8, 9, 7, 2, '2025-12-30', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:55', '2025-11-21 17:43:55'),
(743, 1, 8, 9, 7, 2, '2026-01-06', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:55', '2025-11-21 17:43:55'),
(744, 1, 8, 9, 7, 2, '2026-01-13', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:55', '2025-11-21 17:43:55'),
(745, 1, 8, 9, 7, 2, '2026-01-20', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:55', '2025-11-21 17:43:55'),
(746, 1, 8, 9, 7, 2, '2026-01-27', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:56', '2025-11-21 17:43:56'),
(747, 1, 8, 9, 7, 2, '2026-02-03', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:56', '2025-11-21 17:43:56'),
(748, 1, 8, 9, 7, 2, '2026-02-10', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:56', '2025-11-21 17:43:56'),
(749, 1, 8, 9, 7, 2, '2026-02-17', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:56', '2025-11-21 17:43:56'),
(750, 1, 8, 9, 7, 3, '2025-11-26', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:56', '2025-11-21 17:43:56'),
(751, 1, 8, 9, 7, 3, '2025-12-03', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:56', '2025-11-21 17:43:56'),
(752, 1, 8, 9, 7, 3, '2025-12-10', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:56', '2025-11-21 17:43:56'),
(753, 1, 8, 9, 7, 3, '2025-12-17', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:57', '2025-11-21 17:43:57'),
(754, 1, 8, 9, 7, 3, '2025-12-24', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:57', '2025-11-21 17:43:57'),
(755, 1, 8, 9, 7, 3, '2025-12-31', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:57', '2025-11-21 17:43:57'),
(756, 1, 8, 9, 7, 3, '2026-01-07', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:57', '2025-11-21 17:43:57'),
(757, 1, 8, 9, 7, 3, '2026-01-14', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:57', '2025-11-21 17:43:57'),
(758, 1, 8, 9, 7, 3, '2026-01-21', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:57', '2025-11-21 17:43:57'),
(759, 1, 8, 9, 7, 3, '2026-01-28', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:57', '2025-11-21 17:43:57'),
(760, 1, 8, 9, 7, 3, '2026-02-04', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:57', '2025-11-21 17:43:57'),
(761, 1, 8, 9, 7, 3, '2026-02-11', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:57', '2025-11-21 17:43:57'),
(762, 1, 8, 9, 7, 3, '2026-02-18', '18:00:00', '19:30:00', 'evening', '2025/2026', 1, 'active', '2025-11-21 17:43:57', '2025-11-21 17:43:57'),
(763, 1, 8, 5, 7, 6, '2025-11-22', '08:00:00', '10:00:00', 'weekend', '2025/2026', 1, 'active', '2025-11-21 17:47:24', '2025-11-21 17:47:24'),
(764, 1, 8, 5, 7, 6, '2025-11-29', '08:00:00', '10:00:00', 'weekend', '2025/2026', 1, 'active', '2025-11-21 17:47:24', '2025-11-21 17:47:24'),
(765, 1, 8, 5, 7, 6, '2025-12-06', '08:00:00', '10:00:00', 'weekend', '2025/2026', 1, 'active', '2025-11-21 17:47:24', '2025-11-21 17:47:24'),
(766, 1, 8, 5, 7, 6, '2025-12-13', '08:00:00', '10:00:00', 'weekend', '2025/2026', 1, 'active', '2025-11-21 17:47:24', '2025-11-21 17:47:24'),
(767, 1, 8, 5, 7, 6, '2025-12-20', '08:00:00', '10:00:00', 'weekend', '2025/2026', 1, 'active', '2025-11-21 17:47:24', '2025-11-21 17:47:24'),
(768, 1, 8, 5, 7, 6, '2025-12-27', '08:00:00', '10:00:00', 'weekend', '2025/2026', 1, 'active', '2025-11-21 17:47:24', '2025-11-21 17:47:24'),
(769, 1, 8, 5, 7, 6, '2026-01-03', '08:00:00', '10:00:00', 'weekend', '2025/2026', 1, 'active', '2025-11-21 17:47:24', '2025-11-21 17:47:24'),
(770, 1, 8, 5, 7, 6, '2026-01-10', '08:00:00', '10:00:00', 'weekend', '2025/2026', 1, 'active', '2025-11-21 17:47:24', '2025-11-21 17:47:24'),
(771, 1, 8, 5, 7, 6, '2026-01-17', '08:00:00', '10:00:00', 'weekend', '2025/2026', 1, 'active', '2025-11-21 17:47:24', '2025-11-21 17:47:24'),
(772, 1, 8, 5, 7, 6, '2026-01-24', '08:00:00', '10:00:00', 'weekend', '2025/2026', 1, 'active', '2025-11-21 17:47:24', '2025-11-21 17:47:24'),
(773, 1, 8, 5, 7, 6, '2026-01-31', '08:00:00', '10:00:00', 'weekend', '2025/2026', 1, 'active', '2025-11-21 17:47:25', '2025-11-21 17:47:25'),
(774, 1, 8, 5, 7, 6, '2026-02-07', '08:00:00', '10:00:00', 'weekend', '2025/2026', 1, 'active', '2025-11-21 17:47:25', '2025-11-21 17:47:25'),
(775, 1, 8, 5, 7, 6, '2026-02-14', '08:00:00', '10:00:00', 'weekend', '2025/2026', 1, 'active', '2025-11-21 17:47:25', '2025-11-21 17:47:25'),
(776, 1, 8, 5, 7, 6, '2026-02-21', '08:00:00', '10:00:00', 'weekend', '2025/2026', 1, 'active', '2025-11-21 17:47:25', '2025-11-21 17:47:25'),
(777, 1, 8, 5, 7, 7, '2025-11-23', '08:00:00', '10:00:00', 'weekend', '2025/2026', 1, 'active', '2025-11-21 17:47:25', '2025-11-21 17:47:25'),
(778, 1, 8, 5, 7, 7, '2025-11-30', '08:00:00', '10:00:00', 'weekend', '2025/2026', 1, 'active', '2025-11-21 17:47:25', '2025-11-21 17:47:25');
INSERT INTO `timetables` (`id`, `class_id`, `module_id`, `lecturer_id`, `room_id`, `day_of_week`, `schedule_date`, `start_time`, `end_time`, `category`, `academic_year`, `semester`, `status`, `created_at`, `updated_at`) VALUES
(779, 1, 8, 5, 7, 7, '2025-12-07', '08:00:00', '10:00:00', 'weekend', '2025/2026', 1, 'active', '2025-11-21 17:47:25', '2025-11-21 17:47:25'),
(780, 1, 8, 5, 7, 7, '2025-12-14', '08:00:00', '10:00:00', 'weekend', '2025/2026', 1, 'active', '2025-11-21 17:47:25', '2025-11-21 17:47:25'),
(781, 1, 8, 5, 7, 7, '2025-12-21', '08:00:00', '10:00:00', 'weekend', '2025/2026', 1, 'active', '2025-11-21 17:47:25', '2025-11-21 17:47:25'),
(782, 1, 8, 5, 7, 7, '2025-12-28', '08:00:00', '10:00:00', 'weekend', '2025/2026', 1, 'active', '2025-11-21 17:47:25', '2025-11-21 17:47:25'),
(783, 1, 8, 5, 7, 7, '2026-01-04', '08:00:00', '10:00:00', 'weekend', '2025/2026', 1, 'active', '2025-11-21 17:47:25', '2025-11-21 17:47:25'),
(784, 1, 8, 5, 7, 7, '2026-01-11', '08:00:00', '10:00:00', 'weekend', '2025/2026', 1, 'active', '2025-11-21 17:47:25', '2025-11-21 17:47:25'),
(785, 1, 8, 5, 7, 7, '2026-01-18', '08:00:00', '10:00:00', 'weekend', '2025/2026', 1, 'active', '2025-11-21 17:47:25', '2025-11-21 17:47:25'),
(786, 1, 8, 5, 7, 7, '2026-01-25', '08:00:00', '10:00:00', 'weekend', '2025/2026', 1, 'active', '2025-11-21 17:47:25', '2025-11-21 17:47:25'),
(787, 1, 8, 5, 7, 7, '2026-02-01', '08:00:00', '10:00:00', 'weekend', '2025/2026', 1, 'active', '2025-11-21 17:47:26', '2025-11-21 17:47:26'),
(788, 1, 8, 5, 7, 7, '2026-02-08', '08:00:00', '10:00:00', 'weekend', '2025/2026', 1, 'active', '2025-11-21 17:47:26', '2025-11-21 17:47:26'),
(789, 1, 8, 5, 7, 7, '2026-02-15', '08:00:00', '10:00:00', 'weekend', '2025/2026', 1, 'active', '2025-11-21 17:47:26', '2025-11-21 17:47:26'),
(856, 2, 1, 5, 3, 1, '2025-11-24', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:01', '2025-11-21 18:39:01'),
(857, 2, 1, 5, 3, 1, '2025-12-01', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:01', '2025-11-21 18:39:01'),
(858, 2, 1, 5, 3, 1, '2025-12-08', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:01', '2025-11-21 18:39:01'),
(859, 2, 1, 5, 3, 1, '2025-12-15', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:01', '2025-11-21 18:39:01'),
(860, 2, 1, 5, 3, 1, '2025-12-22', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:01', '2025-11-21 18:39:01'),
(861, 2, 1, 5, 3, 1, '2025-12-29', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:01', '2025-11-21 18:39:01'),
(862, 2, 1, 5, 3, 1, '2026-01-05', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:02', '2025-11-21 18:39:02'),
(863, 2, 1, 5, 3, 1, '2026-01-12', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:02', '2025-11-21 18:39:02'),
(864, 2, 1, 5, 3, 1, '2026-01-19', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:02', '2025-11-21 18:39:02'),
(865, 2, 1, 5, 3, 1, '2026-01-26', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:02', '2025-11-21 18:39:02'),
(866, 2, 1, 5, 3, 1, '2026-02-02', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:02', '2025-11-21 18:39:02'),
(867, 2, 1, 5, 3, 1, '2026-02-09', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:02', '2025-11-21 18:39:02'),
(868, 2, 1, 5, 3, 1, '2026-02-16', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:02', '2025-11-21 18:39:02'),
(869, 2, 1, 5, 3, 2, '2025-11-25', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:02', '2025-11-21 18:39:02'),
(870, 2, 1, 5, 3, 2, '2025-12-02', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:03', '2025-11-21 18:39:03'),
(871, 2, 1, 5, 3, 2, '2025-12-09', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:03', '2025-11-21 18:39:03'),
(872, 2, 1, 5, 3, 2, '2025-12-16', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:03', '2025-11-21 18:39:03'),
(873, 2, 1, 5, 3, 2, '2025-12-23', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:03', '2025-11-21 18:39:03'),
(874, 2, 1, 5, 3, 2, '2025-12-30', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:03', '2025-11-21 18:39:03'),
(875, 2, 1, 5, 3, 2, '2026-01-06', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:03', '2025-11-21 18:39:03'),
(876, 2, 1, 5, 3, 2, '2026-01-13', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:03', '2025-11-21 18:39:03'),
(877, 2, 1, 5, 3, 2, '2026-01-20', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:03', '2025-11-21 18:39:03'),
(878, 2, 1, 5, 3, 2, '2026-01-27', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:03', '2025-11-21 18:39:03'),
(879, 2, 1, 5, 3, 2, '2026-02-03', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:03', '2025-11-21 18:39:03'),
(880, 2, 1, 5, 3, 2, '2026-02-10', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:03', '2025-11-21 18:39:03'),
(881, 2, 1, 5, 3, 2, '2026-02-17', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:03', '2025-11-21 18:39:03'),
(882, 2, 1, 5, 3, 3, '2025-11-26', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:03', '2025-11-21 18:39:03'),
(883, 2, 1, 5, 3, 3, '2025-12-03', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:04', '2025-11-21 18:39:04'),
(884, 2, 1, 5, 3, 3, '2025-12-10', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:04', '2025-11-21 18:39:04'),
(885, 2, 1, 5, 3, 3, '2025-12-17', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:04', '2025-11-21 18:39:04'),
(886, 2, 1, 5, 3, 3, '2025-12-24', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:04', '2025-11-21 18:39:04'),
(887, 2, 1, 5, 3, 3, '2025-12-31', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:04', '2025-11-21 18:39:04'),
(888, 2, 1, 5, 3, 3, '2026-01-07', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:04', '2025-11-21 18:39:04'),
(889, 2, 1, 5, 3, 3, '2026-01-14', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:04', '2025-11-21 18:39:04'),
(890, 2, 1, 5, 3, 3, '2026-01-21', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:04', '2025-11-21 18:39:04'),
(891, 2, 1, 5, 3, 3, '2026-01-28', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:04', '2025-11-21 18:39:04'),
(892, 2, 1, 5, 3, 3, '2026-02-04', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:04', '2025-11-21 18:39:04'),
(893, 2, 1, 5, 3, 3, '2026-02-11', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:04', '2025-11-21 18:39:04'),
(894, 2, 1, 5, 3, 3, '2026-02-18', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:04', '2025-11-21 18:39:04'),
(895, 2, 1, 5, 3, 4, '2025-11-27', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:05', '2025-11-21 18:39:05'),
(896, 2, 1, 5, 3, 4, '2025-12-04', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:05', '2025-11-21 18:39:05'),
(897, 2, 1, 5, 3, 4, '2025-12-11', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:05', '2025-11-21 18:39:05'),
(898, 2, 1, 5, 3, 4, '2025-12-18', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:05', '2025-11-21 18:39:05'),
(899, 2, 1, 5, 3, 4, '2025-12-25', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:05', '2025-11-21 18:39:05'),
(900, 2, 1, 5, 3, 4, '2026-01-01', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:05', '2025-11-21 18:39:05'),
(901, 2, 1, 5, 3, 4, '2026-01-08', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:05', '2025-11-21 18:39:05'),
(902, 2, 1, 5, 3, 4, '2026-01-15', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:05', '2025-11-21 18:39:05'),
(903, 2, 1, 5, 3, 4, '2026-01-22', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:05', '2025-11-21 18:39:05'),
(904, 2, 1, 5, 3, 4, '2026-01-29', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:05', '2025-11-21 18:39:05'),
(905, 2, 1, 5, 3, 4, '2026-02-05', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:05', '2025-11-21 18:39:05'),
(906, 2, 1, 5, 3, 4, '2026-02-12', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:06', '2025-11-21 18:39:06'),
(907, 2, 1, 5, 3, 4, '2026-02-19', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:06', '2025-11-21 18:39:06'),
(908, 2, 1, 5, 3, 5, '2025-11-21', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:06', '2025-11-21 18:39:06'),
(909, 2, 1, 5, 3, 5, '2025-11-28', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:06', '2025-11-21 18:39:06'),
(910, 2, 1, 5, 3, 5, '2025-12-05', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:06', '2025-11-21 18:39:06'),
(911, 2, 1, 5, 3, 5, '2025-12-12', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:06', '2025-11-21 18:39:06'),
(912, 2, 1, 5, 3, 5, '2025-12-19', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:06', '2025-11-21 18:39:06'),
(913, 2, 1, 5, 3, 5, '2025-12-26', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:07', '2025-11-21 18:39:07'),
(914, 2, 1, 5, 3, 5, '2026-01-02', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:07', '2025-11-21 18:39:07'),
(915, 2, 1, 5, 3, 5, '2026-01-09', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:07', '2025-11-21 18:39:07'),
(916, 2, 1, 5, 3, 5, '2026-01-16', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:07', '2025-11-21 18:39:07'),
(917, 2, 1, 5, 3, 5, '2026-01-23', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:07', '2025-11-21 18:39:07'),
(918, 2, 1, 5, 3, 5, '2026-01-30', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:07', '2025-11-21 18:39:07'),
(919, 2, 1, 5, 3, 5, '2026-02-06', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:07', '2025-11-21 18:39:07'),
(920, 2, 1, 5, 3, 5, '2026-02-13', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:07', '2025-11-21 18:39:07'),
(921, 2, 1, 5, 3, 5, '2026-02-20', '14:30:00', '17:00:00', 'day', '2025/2026', 1, 'active', '2025-11-21 18:39:07', '2025-11-21 18:39:07'),
(922, 2, 1, 9, 1, 1, '2025-11-24', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:32', '2025-11-21 19:18:32'),
(923, 2, 1, 9, 1, 1, '2025-12-01', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:32', '2025-11-21 19:18:32'),
(924, 2, 1, 9, 1, 1, '2025-12-08', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:32', '2025-11-21 19:18:32'),
(925, 2, 1, 9, 1, 1, '2025-12-15', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:32', '2025-11-21 19:18:32'),
(926, 2, 1, 9, 1, 1, '2025-12-22', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:32', '2025-11-21 19:18:32'),
(927, 2, 1, 9, 1, 1, '2025-12-29', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:32', '2025-11-21 19:18:32'),
(928, 2, 1, 9, 1, 1, '2026-01-05', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:33', '2025-11-21 19:18:33'),
(929, 2, 1, 9, 1, 1, '2026-01-12', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:33', '2025-11-21 19:18:33'),
(930, 2, 1, 9, 1, 1, '2026-01-19', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:33', '2025-11-21 19:18:33'),
(931, 2, 1, 9, 1, 1, '2026-01-26', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:33', '2025-11-21 19:18:33'),
(932, 2, 1, 9, 1, 1, '2026-02-02', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:33', '2025-11-21 19:18:33'),
(933, 2, 1, 9, 1, 1, '2026-02-09', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:33', '2025-11-21 19:18:33'),
(934, 2, 1, 9, 1, 1, '2026-02-16', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:33', '2025-11-21 19:18:33'),
(935, 2, 1, 9, 1, 2, '2025-11-25', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:33', '2025-11-21 19:18:33'),
(936, 2, 1, 9, 1, 2, '2025-12-02', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:33', '2025-11-21 19:18:33'),
(937, 2, 1, 9, 1, 2, '2025-12-09', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:33', '2025-11-21 19:18:33'),
(938, 2, 1, 9, 1, 2, '2025-12-16', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:33', '2025-11-21 19:18:33'),
(939, 2, 1, 9, 1, 2, '2025-12-23', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:33', '2025-11-21 19:18:33'),
(940, 2, 1, 9, 1, 2, '2025-12-30', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:33', '2025-11-21 19:18:33'),
(941, 2, 1, 9, 1, 2, '2026-01-06', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:33', '2025-11-21 19:18:33'),
(942, 2, 1, 9, 1, 2, '2026-01-13', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:33', '2025-11-21 19:18:33'),
(943, 2, 1, 9, 1, 2, '2026-01-20', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:33', '2025-11-21 19:18:33'),
(944, 2, 1, 9, 1, 2, '2026-01-27', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:34', '2025-11-21 19:18:34'),
(945, 2, 1, 9, 1, 2, '2026-02-03', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:34', '2025-11-21 19:18:34'),
(946, 2, 1, 9, 1, 2, '2026-02-10', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:34', '2025-11-21 19:18:34'),
(947, 2, 1, 9, 1, 2, '2026-02-17', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:34', '2025-11-21 19:18:34'),
(948, 2, 1, 9, 1, 3, '2025-11-26', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:34', '2025-11-21 19:18:34'),
(949, 2, 1, 9, 1, 3, '2025-12-03', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:34', '2025-11-21 19:18:34'),
(950, 2, 1, 9, 1, 3, '2025-12-10', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:34', '2025-11-21 19:18:34'),
(951, 2, 1, 9, 1, 3, '2025-12-17', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:34', '2025-11-21 19:18:34'),
(952, 2, 1, 9, 1, 3, '2025-12-24', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:34', '2025-11-21 19:18:34'),
(953, 2, 1, 9, 1, 3, '2025-12-31', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:34', '2025-11-21 19:18:34'),
(954, 2, 1, 9, 1, 3, '2026-01-07', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:35', '2025-11-21 19:18:35'),
(955, 2, 1, 9, 1, 3, '2026-01-14', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:35', '2025-11-21 19:18:35'),
(956, 2, 1, 9, 1, 3, '2026-01-21', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:35', '2025-11-21 19:18:35'),
(957, 2, 1, 9, 1, 3, '2026-01-28', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:35', '2025-11-21 19:18:35'),
(958, 2, 1, 9, 1, 3, '2026-02-04', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:35', '2025-11-21 19:18:35'),
(959, 2, 1, 9, 1, 3, '2026-02-11', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:35', '2025-11-21 19:18:35'),
(960, 2, 1, 9, 1, 3, '2026-02-18', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:35', '2025-11-21 19:18:35'),
(961, 2, 1, 9, 1, 4, '2025-11-27', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:35', '2025-11-21 19:18:35'),
(962, 2, 1, 9, 1, 4, '2025-12-04', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:35', '2025-11-21 19:18:35'),
(963, 2, 1, 9, 1, 4, '2025-12-11', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:35', '2025-11-21 19:18:35'),
(964, 2, 1, 9, 1, 4, '2025-12-18', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:35', '2025-11-21 19:18:35'),
(965, 2, 1, 9, 1, 4, '2025-12-25', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:36', '2025-11-21 19:18:36'),
(966, 2, 1, 9, 1, 4, '2026-01-01', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:36', '2025-11-21 19:18:36'),
(967, 2, 1, 9, 1, 4, '2026-01-08', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:36', '2025-11-21 19:18:36'),
(968, 2, 1, 9, 1, 4, '2026-01-15', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:36', '2025-11-21 19:18:36'),
(969, 2, 1, 9, 1, 4, '2026-01-22', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:36', '2025-11-21 19:18:36'),
(970, 2, 1, 9, 1, 4, '2026-01-29', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:36', '2025-11-21 19:18:36'),
(971, 2, 1, 9, 1, 4, '2026-02-05', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:36', '2025-11-21 19:18:36'),
(972, 2, 1, 9, 1, 4, '2026-02-12', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:36', '2025-11-21 19:18:36'),
(973, 2, 1, 9, 1, 4, '2026-02-19', '08:00:00', '12:30:00', 'day', '2025/2026', 1, 'active', '2025-11-21 19:18:36', '2025-11-21 19:18:36');

-- --------------------------------------------------------

--
-- Table structure for table `timetable_slots`
--

CREATE TABLE `timetable_slots` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `program_type` enum('day','evening','weekend') DEFAULT 'day',
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `timetable_slots`
--

INSERT INTO `timetable_slots` (`id`, `name`, `start_time`, `end_time`, `program_type`, `status`, `created_at`) VALUES
(1, 'Period 1', '08:00:00', '12:30:00', 'day', 'active', '2025-11-19 16:11:36'),
(2, 'Period 2', '14:00:00', '17:00:00', 'day', 'active', '2025-11-19 16:11:36'),
(6, 'Evening 1', '18:00:00', '19:30:00', 'evening', 'active', '2025-10-17 15:15:33'),
(7, 'Evening 2', '19:45:00', '21:15:00', 'evening', 'active', '2025-10-17 15:15:33'),
(8, 'Weekend 1', '08:00:00', '10:00:00', 'weekend', 'active', '2025-10-17 15:15:33'),
(9, 'Weekend 2', '10:15:00', '12:15:00', 'weekend', 'active', '2025-10-17 15:15:33'),
(10, 'Weekend 3', '13:15:00', '15:15:00', 'weekend', 'active', '2025-10-17 15:15:33'),
(11, 'Weekend 4', '15:30:00', '17:30:00', 'weekend', 'active', '2025-10-17 15:15:33');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `fee_id` int(11) DEFAULT NULL,
  `transaction_id` varchar(50) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method_id` int(11) DEFAULT NULL,
  `reference_number` varchar(100) DEFAULT NULL,
  `type` enum('payment','refund','adjustment') DEFAULT 'payment',
  `status` enum('pending','completed','failed','cancelled') DEFAULT 'pending',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('super_admin','admin','student','staff','department_secretary','faculty_secretary','finance_secretary','lecturer','examinator','lecturer_supervisor','blog_manager','internal_security_officer','finance_assistant','finance','student_supporter','ict_director','director_academics','director_laboratories','faculty_head','department_head') NOT NULL,
  `faculty_id` int(11) DEFAULT NULL,
  `department_id` int(11) DEFAULT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `personal_email` varchar(255) DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive','suspended') DEFAULT 'active',
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `faculty_id`, `department_id`, `first_name`, `last_name`, `phone`, `personal_email`, `avatar`, `status`, `last_login`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'admin@ines.ac.rw', '$2y$10$5aJyB883v.DtEcrrfrefjehBOYkI5r/ufqHSJECiQoszODEyXBufq', 'admin', NULL, NULL, 'System', 'Administrator', '+250 788 123 456', NULL, NULL, 'active', '2025-12-03 10:14:46', '2025-10-17 11:46:05', '2025-12-03 10:14:46'),
(3, 'student1', 'student1@ines.ac.rw', '$2y$10$5aJyB883v.DtEcrrfrefjehBOYkI5r/ufqHSJECiQoszODEyXBufq', 'student', 2, 3, 'Jane', 'Smith', NULL, NULL, NULL, 'active', '2025-11-11 10:31:37', '2025-10-17 17:03:13', '2025-11-18 10:07:38'),
(38, 'alice.uwase', 'alice.uwase@ines.ac.rw', '$2y$10$5aJyB883v.DtEcrrfrefjehBOYkI5r/ufqHSJECiQoszODEyXBufq', 'student', 1, 2, 'Alice', 'Uwase', '+250788333002', '', 'uploads/profiles/student_1763212339_d2c85712.jfif', 'active', '2025-12-01 17:52:23', '2025-10-17 22:22:51', '2025-12-06 13:08:33'),
(40, 'diane.mutesi', 'diane.mutesi@ines.ac.rw', '$2y$10$5aJyB883v.DtEcrrfrefjehBOYkI5r/ufqHSJECiQoszODEyXBufq', 'student', 1, 1, 'Diane', 'Mutesi', '+250788333004', '', 'uploads/profiles/student_1764868159_5754a2f5.png', 'active', NULL, '2025-10-17 22:22:51', '2025-12-04 17:09:19'),
(55, 'student5', 'niyomungerijeanjacqcfues@gmail.com', '$2y$10$5aJyB883v.DtEcrrfrefjehBOYkI5r/ufqHSJECiQoszODEyXBufq', 'student', 1, 1, 'Jean Jacques', 'NIYOMUNGERI', '0785750117', NULL, NULL, 'active', '2025-12-01 17:48:38', '2025-11-07 10:51:13', '2025-12-01 17:48:38'),
(63, 'niyomungerijeanjacques', 'niyomungerijeanjacques@gmail.com', '$2y$10$5aJyB883v.DtEcrrfrefjehBOYkI5r/ufqHSJECiQoszODEyXBufq', 'student', 2, 3, 'Jean Jacques', 'NIYOMUNGERI', '0785750118', NULL, NULL, 'active', NULL, '2025-11-08 08:55:48', '2025-11-18 10:07:27'),
(73, 'dean', 'dean@gmail.com', '$2y$10$5aJyB883v.DtEcrrfrefjehBOYkI5r/ufqHSJECiQoszODEyXBufq', 'faculty_head', 3, 5, 'ERIC', 'NIYOMUNGERI', '0785750117', NULL, 'uploads/profiles/staff_1763222087_3a5781e8.jfif', 'active', '2025-11-20 16:35:07', '2025-11-09 07:36:19', '2025-11-20 16:35:07'),
(76, 'hod', 'hod@gmail.com', '$2y$10$5aJyB883v.DtEcrrfrefjehBOYkI5r/ufqHSJECiQoszODEyXBufq', 'department_head', 1, 1, 'NDAYISHIMIYE', 'Eugene', '0785750117', NULL, 'uploads/profiles/staff_1764582286_830ede53.jpg', 'active', '2025-12-08 12:00:29', '2025-11-09 07:43:59', '2025-12-08 12:00:29'),
(109, 'blog', 'blog@ines.ac.rw', '$2y$10$5aJyB883v.DtEcrrfrefjehBOYkI5r/ufqHSJECiQoszODEyXBufq', 'blog_manager', NULL, NULL, 'Content', 'Manager', '+250788333001', NULL, 'uploads/avatars/avatar_109_1764878185.png', 'active', '2025-12-06 09:15:37', '2025-11-10 09:56:50', '2025-12-06 09:15:37'),
(110, 'security', 'security@ines.ac.rw', '$2y$10$5aJyB883v.DtEcrrfrefjehBOYkI5r/ufqHSJECiQoszODEyXBufq', 'internal_security_officer', NULL, NULL, 'Campus', 'Security', NULL, NULL, NULL, 'active', NULL, '2025-11-10 09:56:50', '2025-11-10 12:13:58'),
(111, 'ict', 'ict@ines.ac.rw', '$2y$10$5aJyB883v.DtEcrrfrefjehBOYkI5r/ufqHSJECiQoszODEyXBufq', 'ict_director', NULL, NULL, 'ICT', 'Director', NULL, NULL, NULL, 'active', '2025-11-18 14:16:38', '2025-11-10 09:56:50', '2025-11-18 14:16:38'),
(112, 'register', 'academics@ines.ac.rw', '$2y$10$5aJyB883v.DtEcrrfrefjehBOYkI5r/ufqHSJECiQoszODEyXBufq', 'director_academics', NULL, NULL, 'Academic', 'Director', '0785750117', NULL, 'uploads/avatars/avatar_112_1764877678.png', 'active', '2025-12-06 09:40:08', '2025-11-10 09:56:50', '2025-12-06 09:40:08'),
(114, 'staff', 'staff.team@ines.ac.rw', '$2y$10$5aJyB883v.DtEcrrfrefjehBOYkI5r/ufqHSJECiQoszODEyXBufq', 'staff', NULL, NULL, 'Unified', 'Staff', NULL, NULL, NULL, 'active', NULL, '2025-11-10 10:02:46', '2025-11-18 09:59:33'),
(115, 'lect_super', 'lect.super@ines.ac.rw', '$2y$10$5aJyB883v.DtEcrrfrefjehBOYkI5r/ufqHSJECiQoszODEyXBufq', 'lecturer_supervisor', NULL, NULL, 'Supervisor', 'Lecturer', NULL, NULL, NULL, 'active', '2025-12-04 21:07:33', '2025-11-10 10:02:46', '2025-12-04 21:07:33'),
(117, 'finance', 'finance.officer@ines.ac.rw', '$2y$10$5aJyB883v.DtEcrrfrefjehBOYkI5r/ufqHSJECiQoszODEyXBufq', 'finance', NULL, NULL, 'Finance', 'Officer', NULL, NULL, NULL, 'active', '2025-12-08 09:55:33', '2025-11-10 10:02:46', '2025-12-08 09:55:33'),
(118, 'support', 'support@ines.ac.rw', '$2y$10$5aJyB883v.DtEcrrfrefjehBOYkI5r/ufqHSJECiQoszODEyXBufq', 'student_supporter', NULL, NULL, 'Student', 'Support', NULL, NULL, NULL, 'active', NULL, '2025-11-10 10:02:46', '2025-11-18 09:57:41'),
(119, 'laboratory', 'labs@ines.ac.rw', '$2y$10$5aJyB883v.DtEcrrfrefjehBOYkI5r/ufqHSJECiQoszODEyXBufq', 'director_laboratories', NULL, NULL, 'Labs', 'Director', NULL, NULL, NULL, 'active', NULL, '2025-11-10 10:02:46', '2025-11-18 09:57:31'),
(139, 'super', 'ines@ines.ac.rw', '$2y$10$5aJyB883v.DtEcrrfrefjehBOYkI5r/ufqHSJECiQoszODEyXBufq', 'super_admin', NULL, NULL, 'the', 'trigger', '0788808088', NULL, NULL, 'active', '2025-12-08 13:39:09', '2025-11-13 17:49:42', '2025-12-08 13:39:09'),
(143, 'ines', 'nendayishimiye666@gmail.com', '$2y$10$5aJyB883v.DtEcrrfrefjehBOYkI5r/ufqHSJECiQoszODEyXBufq', 'student', 1, 1, 'NDAYISHIMIYE', 'Eugene', '0785750117', NULL, NULL, 'active', '2025-11-18 09:29:09', '2025-11-14 12:28:00', '2025-11-27 15:02:42'),
(145, 'niyomus', 'niyomus@gmail.com', '$2y$10$5aJyB883v.DtEcrrfrefjehBOYkI5r/ufqHSJECiQoszODEyXBufq', 'lecturer', 1, 1, 'Jacques', 'NIYOMUNGERI', '0785750117', NULL, 'uploads/profiles/staff_1763477976_4a4f1c8e.png', 'active', '2025-12-03 13:07:41', '2025-11-15 13:42:16', '2025-12-03 13:07:41'),
(146, 'niys', 'niys@gmail.com', '$2y$10$5aJyB883v.DtEcrrfrefjehBOYkI5r/ufqHSJECiQoszODEyXBufq', 'lecturer', 1, 1, 'Muraho', 'NIYOMUNGERI', '0785750117', NULL, 'uploads/profiles/staff_1764582255_461e104a.jpg', 'active', '2025-12-06 09:23:24', '2025-11-15 13:48:52', '2025-12-06 09:23:24'),
(148, 'studentt', 'student@gmail.com', '$2y$10$LwC9SNqRoFCPn5fXP/wNM.PLHPCEmlc/Pz2yN4S07qkbxGRUKLSP2', 'student', NULL, NULL, 'Jean Jacques', 'NIYOMUNGERI', '0785750117', '', 'uploads/profiles/student_1764867664_51720e82.png', 'active', NULL, '2025-11-26 11:08:30', '2025-12-04 17:01:04'),
(149, 'student3@gmail.com', 'student2@gmail.com', '$2y$10$UapbJuFXjIhLsYFMoSuWS.q3HMh9G/uXB81l9Pz3v.GMyUKiV8RYq', 'student', NULL, NULL, 'noella', 'Eugene', '0785750117', '', 'uploads/profiles/student_1764256560_cfc2ccb7.png', 'active', NULL, '2025-11-26 11:10:44', '2025-11-27 15:16:00'),
(150, 'admin302', 'dayishimistye@gfffmail.com', '$2y$10$YHjtEuU50WCDAJprBBlAyeA9HAMLAIKR5Tu9nvf3wJtuXk.6vYzqK', 'lecturer_supervisor', NULL, NULL, 'Jacques', 'NIYOMUNGERI', '0790307226', NULL, 'uploads/profiles/staff_1764189219_7394d52d.png', 'active', NULL, '2025-11-26 20:33:06', '2025-11-26 20:33:39'),
(151, 'examinator', 'examinator@ines.edu', '$2y$10$5aJyB883v.DtEcrrfrefjehBOYkI5r/ufqHSJECiQoszODEyXBufq', 'examinator', NULL, NULL, 'John', 'Smith', '+1234567890', NULL, NULL, 'active', '2025-12-08 13:27:47', '2025-11-27 00:14:03', '2025-12-08 13:27:47');

-- --------------------------------------------------------

--
-- Table structure for table `user_preferences`
--

CREATE TABLE `user_preferences` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `preference_key` varchar(100) NOT NULL,
  `preference_value` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `academic_years`
--
ALTER TABLE `academic_years`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_year` (`year_name`),
  ADD KEY `idx_is_current` (`is_current`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_action` (`action`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_target_audience` (`target_audience`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_created_by` (`created_by`),
  ADD KEY `idx_published_at` (`published_at`);

--
-- Indexes for table `assignments`
--
ALTER TABLE `assignments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_module_id` (`module_id`),
  ADD KEY `idx_created_by` (`created_by`),
  ADD KEY `idx_due_date` (`due_date`);

--
-- Indexes for table `assignment_submissions`
--
ALTER TABLE `assignment_submissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_submission` (`assignment_id`,`student_id`),
  ADD KEY `idx_student_id` (`student_id`);

--
-- Indexes for table `attendance_logs`
--
ALTER TABLE `attendance_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `module_id` (`module_id`),
  ADD KEY `exam_id` (`exam_id`),
  ADD KEY `class_id` (`class_id`),
  ADD KEY `room_id` (`room_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_user_type` (`user_type`),
  ADD KEY `idx_attendance_type` (`attendance_type`),
  ADD KEY `idx_check_in` (`check_in_time`),
  ADD KEY `idx_method` (`method`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `attendance_summary`
--
ALTER TABLE `attendance_summary`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_summary` (`user_id`,`module_id`,`class_id`,`academic_year_id`,`semester_id`),
  ADD KEY `academic_year_id` (`academic_year_id`),
  ADD KEY `semester_id` (`semester_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_user_type` (`user_type`),
  ADD KEY `idx_module` (`module_id`),
  ADD KEY `idx_class` (`class_id`);

--
-- Indexes for table `backup_logs`
--
ALTER TABLE `backup_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_backup_type` (`backup_type`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `blog_posts`
--
ALTER TABLE `blog_posts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `author_id` (`author_id`);

--
-- Indexes for table `classes`
--
ALTER TABLE `classes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `idx_code` (`code`),
  ADD KEY `idx_faculty` (`faculty_id`),
  ADD KEY `idx_department` (`department_id`),
  ADD KEY `idx_academic_year` (`academic_year`);

--
-- Indexes for table `class_assignments`
--
ALTER TABLE `class_assignments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `class_modules`
--
ALTER TABLE `class_modules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_class_module` (`class_id`,`module_id`,`academic_year`,`semester`),
  ADD KEY `idx_class_id` (`class_id`),
  ADD KEY `idx_module_id` (`module_id`),
  ADD KEY `idx_academic_year` (`academic_year`),
  ADD KEY `idx_semester` (`semester`),
  ADD KEY `idx_lecturer_id` (`lecturer_id`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `idx_faculty` (`faculty_id`),
  ADD KEY `idx_code` (`code`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `department_settings`
--
ALTER TABLE `department_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_setting` (`department_id`,`setting_key`);

--
-- Indexes for table `devices`
--
ALTER TABLE `devices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `device_id` (`device_id`),
  ADD KEY `idx_device_id` (`device_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_room` (`room_id`);

--
-- Indexes for table `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_start_date` (`start_date`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `examiners`
--
ALTER TABLE `examiners`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `exams`
--
ALTER TABLE `exams`
  ADD PRIMARY KEY (`id`),
  ADD KEY `room_id` (`room_id`),
  ADD KEY `idx_module` (`module_id`),
  ADD KEY `idx_exam_date` (`exam_date`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `exam_assignments`
--
ALTER TABLE `exam_assignments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_exam` (`exam_id`),
  ADD KEY `idx_lecturer` (`staff_id`);

--
-- Indexes for table `exam_fees`
--
ALTER TABLE `exam_fees`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_exam_request` (`exam_request_id`),
  ADD KEY `idx_exam_request_id` (`exam_request_id`),
  ADD KEY `idx_created_by` (`created_by`),
  ADD KEY `fk_exam_fees_updated_by` (`updated_by`);

--
-- Indexes for table `exam_requests`
--
ALTER TABLE `exam_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `module_id` (`module_id`),
  ADD KEY `class_id` (`class_id`),
  ADD KEY `lecturer_id` (`lecturer_id`),
  ADD KEY `requested_by` (`requested_by`),
  ADD KEY `department_id` (`department_id`),
  ADD KEY `room_id` (`room_id`),
  ADD KEY `approved_by` (`approved_by`),
  ADD KEY `status` (`status`),
  ADD KEY `idx_department_status` (`department_id`,`status`),
  ADD KEY `idx_approved_date` (`approved_date`,`approved_time`);

--
-- Indexes for table `faculties`
--
ALTER TABLE `faculties`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `idx_code` (`code`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `faculty_settings`
--
ALTER TABLE `faculty_settings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `faculty_id` (`faculty_id`);

--
-- Indexes for table `fee_settings`
--
ALTER TABLE `fee_settings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_exam_type` (`exam_type`),
  ADD KEY `idx_faculty_id` (`faculty_id`),
  ADD KEY `idx_department_id` (`department_id`),
  ADD KEY `idx_academic_year` (`academic_year`),
  ADD KEY `idx_semester` (`semester`),
  ADD KEY `idx_is_active` (`is_active`),
  ADD KEY `fk_fee_settings_created_by` (`created_by`),
  ADD KEY `fk_fee_settings_updated_by` (`updated_by`);

--
-- Indexes for table `fee_types`
--
ALTER TABLE `fee_types`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `file_uploads`
--
ALTER TABLE `file_uploads`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_related` (`related_type`,`related_id`);

--
-- Indexes for table `finance_activity_logs`
--
ALTER TABLE `finance_activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_action` (`action`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `gallery`
--
ALTER TABLE `gallery`
  ADD PRIMARY KEY (`id`),
  ADD KEY `uploaded_by` (`uploaded_by`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_year` (`year`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `gallery_albums`
--
ALTER TABLE `gallery_albums`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_created_by` (`created_by`);

--
-- Indexes for table `gallery_items`
--
ALTER TABLE `gallery_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `gallery_media`
--
ALTER TABLE `gallery_media`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_album_id` (`album_id`),
  ADD KEY `idx_media_type` (`media_type`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_uploaded_by` (`uploaded_by`);

--
-- Indexes for table `grades`
--
ALTER TABLE `grades`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_student_id` (`student_id`),
  ADD KEY `idx_module_id` (`module_id`),
  ADD KEY `idx_assignment_id` (`assignment_id`),
  ADD KEY `idx_graded_by` (`graded_by`);

--
-- Indexes for table `iot_devices`
--
ALTER TABLE `iot_devices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `identifier` (`identifier`);

--
-- Indexes for table `lecturers`
--
ALTER TABLE `lecturers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `employee_id` (`employee_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_employee_id` (`employee_id`),
  ADD KEY `idx_badge_id` (`badge_id`),
  ADD KEY `idx_rfid` (`rfid_tag`),
  ADD KEY `idx_department` (`department_id`);

--
-- Indexes for table `lecturer_modules`
--
ALTER TABLE `lecturer_modules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_teacher_module` (`lecturer_id`,`module_id`,`academic_year`,`semester`),
  ADD KEY `idx_teacher_id` (`lecturer_id`),
  ADD KEY `idx_module_id` (`module_id`),
  ADD KEY `idx_academic_year` (`academic_year`),
  ADD KEY `idx_semester` (`semester`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_username_ip` (`username`,`ip_address`),
  ADD KEY `idx_attempted_at` (`attempted_at`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `recipient_type` (`recipient_type`,`recipient_id`);

--
-- Indexes for table `modules`
--
ALTER TABLE `modules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `idx_code` (`code`),
  ADD KEY `idx_faculty` (`faculty_id`),
  ADD KEY `idx_department` (`department_id`),
  ADD KEY `idx_academic_year` (`academic_year`);

--
-- Indexes for table `module_assignments`
--
ALTER TABLE `module_assignments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_module` (`module_id`),
  ADD KEY `idx_class` (`class_id`),
  ADD KEY `idx_teacher` (`teacher_id`),
  ADD KEY `idx_room` (`room_id`),
  ADD KEY `idx_schedule` (`day_of_week`,`start_time`);

--
-- Indexes for table `news`
--
ALTER TABLE `news`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `author_id` (`author_id`),
  ADD KEY `idx_slug` (`slug`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_published` (`published_at`);

--
-- Indexes for table `news_posts`
--
ALTER TABLE `news_posts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `status` (`status`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `notices`
--
ALTER TABLE `notices`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notice_reads`
--
ALTER TABLE `notice_reads`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_notice_user` (`notice_id`,`user_id`);

--
-- Indexes for table `notice_targets`
--
ALTER TABLE `notice_targets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `notice_id` (`notice_id`),
  ADD KEY `target_type` (`target_type`,`target_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_read` (`read`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_token` (`token`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_expires_at` (`expires_at`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_student` (`student_id`),
  ADD KEY `idx_payment_type` (`payment_type`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_payment_date` (`payment_date`);

--
-- Indexes for table `payment_details`
--
ALTER TABLE `payment_details`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_transaction` (`transaction_id`),
  ADD KEY `idx_exam_fee_id` (`exam_fee_id`),
  ADD KEY `idx_payment_status` (`payment_status`),
  ADD KEY `idx_payment_date` (`payment_date`),
  ADD KEY `idx_processed_by` (`processed_by`);

--
-- Indexes for table `payment_methods`
--
ALTER TABLE `payment_methods`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `remember_tokens`
--
ALTER TABLE `remember_tokens`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_token` (`token`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_expires_at` (`expires_at`);

--
-- Indexes for table `rooms`
--
ALTER TABLE `rooms`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `number` (`number`),
  ADD KEY `idx_number` (`number`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `security_logs`
--
ALTER TABLE `security_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`,`action`,`created_at`);

--
-- Indexes for table `semesters`
--
ALTER TABLE `semesters`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_academic_year` (`academic_year_id`),
  ADD KEY `idx_is_current` (`is_current`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_setting` (`category`,`setting_key`),
  ADD KEY `updated_by` (`updated_by`),
  ADD KEY `idx_category` (`category`);

--
-- Indexes for table `sponsors`
--
ALTER TABLE `sponsors`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sponsor_type` (`sponsor_type`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_created_by` (`created_by`),
  ADD KEY `fk_sponsors_updated_by` (`updated_by`);

--
-- Indexes for table `staff_activity_logs`
--
ALTER TABLE `staff_activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `staff_assignments`
--
ALTER TABLE `staff_assignments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_scope` (`scope_type`,`scope_id`);

--
-- Indexes for table `staff_drafts`
--
ALTER TABLE `staff_drafts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `approved_by` (`approved_by`);

--
-- Indexes for table `staff_notifications`
--
ALTER TABLE `staff_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `registration_number` (`registration_number`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_registration` (`registration_number`),
  ADD KEY `idx_rfid` (`rfid_tag`),
  ADD KEY `idx_qr` (`qr_code`),
  ADD KEY `idx_faculty` (`faculty_id`),
  ADD KEY `idx_department` (`department_id`),
  ADD KEY `idx_class` (`class_id`),
  ADD KEY `idx_assigned_status` (`assigned_status`),
  ADD KEY `fk_students_sponsor` (`sponsor_id`);

--
-- Indexes for table `student_activity_logs`
--
ALTER TABLE `student_activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_action` (`action`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `student_enrollments`
--
ALTER TABLE `student_enrollments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_enrollment` (`student_id`,`module_id`,`academic_year_id`,`semester_id`),
  ADD KEY `idx_student` (`student_id`),
  ADD KEY `idx_module` (`module_id`),
  ADD KEY `idx_academic_year` (`academic_year_id`),
  ADD KEY `idx_semester` (`semester_id`);

--
-- Indexes for table `student_fees`
--
ALTER TABLE `student_fees`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_student_id` (`student_id`),
  ADD KEY `idx_fee_type_id` (`fee_type_id`),
  ADD KEY `idx_academic_year` (`academic_year`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `student_notices`
--
ALTER TABLE `student_notices`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_created_by` (`created_by`),
  ADD KEY `idx_student_id` (`student_id`),
  ADD KEY `idx_class_id` (`class_id`),
  ADD KEY `idx_department_id` (`department_id`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_send_to` (`send_to`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_student_class` (`student_id`,`class_id`);

--
-- Indexes for table `student_registrations`
--
ALTER TABLE `student_registrations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `email` (`email`),
  ADD KEY `status` (`status`);

--
-- Indexes for table `submissions`
--
ALTER TABLE `submissions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `system_logs`
--
ALTER TABLE `system_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_level` (`level`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `timetables`
--
ALTER TABLE `timetables`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_class_id` (`class_id`),
  ADD KEY `idx_module_id` (`module_id`),
  ADD KEY `idx_teacher_id` (`lecturer_id`),
  ADD KEY `idx_room_id` (`room_id`),
  ADD KEY `idx_day_time` (`day_of_week`,`start_time`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_academic_year` (`academic_year`),
  ADD KEY `idx_schedule_date` (`schedule_date`);

--
-- Indexes for table `timetable_slots`
--
ALTER TABLE `timetable_slots`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_program_type` (`program_type`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `transaction_id` (`transaction_id`),
  ADD KEY `idx_student_id` (`student_id`),
  ADD KEY `idx_fee_id` (`fee_id`),
  ADD KEY `idx_payment_method_id` (`payment_method_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_role` (`role`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_users_role` (`role`),
  ADD KEY `idx_users_status` (`status`),
  ADD KEY `idx_department_id` (`department_id`),
  ADD KEY `idx_faculty_id` (`faculty_id`);

--
-- Indexes for table `user_preferences`
--
ALTER TABLE `user_preferences`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_preference` (`user_id`,`preference_key`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `academic_years`
--
ALTER TABLE `academic_years`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=548;

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `assignments`
--
ALTER TABLE `assignments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `assignment_submissions`
--
ALTER TABLE `assignment_submissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `attendance_logs`
--
ALTER TABLE `attendance_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `attendance_summary`
--
ALTER TABLE `attendance_summary`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `backup_logs`
--
ALTER TABLE `backup_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `blog_posts`
--
ALTER TABLE `blog_posts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `classes`
--
ALTER TABLE `classes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `class_assignments`
--
ALTER TABLE `class_assignments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=876;

--
-- AUTO_INCREMENT for table `class_modules`
--
ALTER TABLE `class_modules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `department_settings`
--
ALTER TABLE `department_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `devices`
--
ALTER TABLE `devices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `events`
--
ALTER TABLE `events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `examiners`
--
ALTER TABLE `examiners`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exams`
--
ALTER TABLE `exams`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `exam_assignments`
--
ALTER TABLE `exam_assignments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exam_fees`
--
ALTER TABLE `exam_fees`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `exam_requests`
--
ALTER TABLE `exam_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `faculties`
--
ALTER TABLE `faculties`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `faculty_settings`
--
ALTER TABLE `faculty_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `fee_settings`
--
ALTER TABLE `fee_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `fee_types`
--
ALTER TABLE `fee_types`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `file_uploads`
--
ALTER TABLE `file_uploads`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `finance_activity_logs`
--
ALTER TABLE `finance_activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `gallery`
--
ALTER TABLE `gallery`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `gallery_albums`
--
ALTER TABLE `gallery_albums`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `gallery_items`
--
ALTER TABLE `gallery_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `gallery_media`
--
ALTER TABLE `gallery_media`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `grades`
--
ALTER TABLE `grades`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `iot_devices`
--
ALTER TABLE `iot_devices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `lecturers`
--
ALTER TABLE `lecturers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `lecturer_modules`
--
ALTER TABLE `lecturer_modules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=220;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `modules`
--
ALTER TABLE `modules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `module_assignments`
--
ALTER TABLE `module_assignments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=103;

--
-- AUTO_INCREMENT for table `news`
--
ALTER TABLE `news`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `news_posts`
--
ALTER TABLE `news_posts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notices`
--
ALTER TABLE `notices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `notice_reads`
--
ALTER TABLE `notice_reads`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `notice_targets`
--
ALTER TABLE `notice_targets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payment_details`
--
ALTER TABLE `payment_details`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payment_methods`
--
ALTER TABLE `payment_methods`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `remember_tokens`
--
ALTER TABLE `remember_tokens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=128;

--
-- AUTO_INCREMENT for table `rooms`
--
ALTER TABLE `rooms`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `security_logs`
--
ALTER TABLE `security_logs`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `semesters`
--
ALTER TABLE `semesters`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=523;

--
-- AUTO_INCREMENT for table `sponsors`
--
ALTER TABLE `sponsors`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `staff_activity_logs`
--
ALTER TABLE `staff_activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `staff_assignments`
--
ALTER TABLE `staff_assignments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `staff_drafts`
--
ALTER TABLE `staff_drafts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `staff_notifications`
--
ALTER TABLE `staff_notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `student_activity_logs`
--
ALTER TABLE `student_activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `student_enrollments`
--
ALTER TABLE `student_enrollments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `student_fees`
--
ALTER TABLE `student_fees`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `student_notices`
--
ALTER TABLE `student_notices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `student_registrations`
--
ALTER TABLE `student_registrations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `submissions`
--
ALTER TABLE `submissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `system_logs`
--
ALTER TABLE `system_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `timetables`
--
ALTER TABLE `timetables`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=974;

--
-- AUTO_INCREMENT for table `timetable_slots`
--
ALTER TABLE `timetable_slots`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=152;

--
-- AUTO_INCREMENT for table `user_preferences`
--
ALTER TABLE `user_preferences`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `announcements`
--
ALTER TABLE `announcements`
  ADD CONSTRAINT `announcements_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `assignments`
--
ALTER TABLE `assignments`
  ADD CONSTRAINT `assignments_ibfk_1` FOREIGN KEY (`module_id`) REFERENCES `modules` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `assignments_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `assignment_submissions`
--
ALTER TABLE `assignment_submissions`
  ADD CONSTRAINT `assignment_submissions_ibfk_1` FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `assignment_submissions_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `attendance_logs`
--
ALTER TABLE `attendance_logs`
  ADD CONSTRAINT `attendance_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `attendance_logs_ibfk_2` FOREIGN KEY (`module_id`) REFERENCES `modules` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `attendance_logs_ibfk_3` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `attendance_logs_ibfk_4` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `attendance_logs_ibfk_5` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `attendance_summary`
--
ALTER TABLE `attendance_summary`
  ADD CONSTRAINT `attendance_summary_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `attendance_summary_ibfk_2` FOREIGN KEY (`module_id`) REFERENCES `modules` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `attendance_summary_ibfk_3` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `attendance_summary_ibfk_4` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `attendance_summary_ibfk_5` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `backup_logs`
--
ALTER TABLE `backup_logs`
  ADD CONSTRAINT `backup_logs_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `blog_posts`
--
ALTER TABLE `blog_posts`
  ADD CONSTRAINT `blog_posts_ibfk_1` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `classes`
--
ALTER TABLE `classes`
  ADD CONSTRAINT `classes_ibfk_1` FOREIGN KEY (`faculty_id`) REFERENCES `faculties` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `classes_ibfk_2` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `class_modules`
--
ALTER TABLE `class_modules`
  ADD CONSTRAINT `class_modules_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `class_modules_ibfk_2` FOREIGN KEY (`module_id`) REFERENCES `modules` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `class_modules_ibfk_3` FOREIGN KEY (`lecturer_id`) REFERENCES `lecturers` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `departments`
--
ALTER TABLE `departments`
  ADD CONSTRAINT `departments_ibfk_1` FOREIGN KEY (`faculty_id`) REFERENCES `faculties` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `department_settings`
--
ALTER TABLE `department_settings`
  ADD CONSTRAINT `department_settings_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `devices`
--
ALTER TABLE `devices`
  ADD CONSTRAINT `devices_ibfk_1` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `events`
--
ALTER TABLE `events`
  ADD CONSTRAINT `events_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `examiners`
--
ALTER TABLE `examiners`
  ADD CONSTRAINT `examiners_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `exams`
--
ALTER TABLE `exams`
  ADD CONSTRAINT `exams_ibfk_1` FOREIGN KEY (`module_id`) REFERENCES `modules` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `exams_ibfk_2` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `exam_assignments`
--
ALTER TABLE `exam_assignments`
  ADD CONSTRAINT `exam_assignments_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `exam_fees`
--
ALTER TABLE `exam_fees`
  ADD CONSTRAINT `fk_exam_fees_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_exam_fees_request` FOREIGN KEY (`exam_request_id`) REFERENCES `exam_requests` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_exam_fees_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `exam_requests`
--
ALTER TABLE `exam_requests`
  ADD CONSTRAINT `exam_requests_ibfk_1` FOREIGN KEY (`module_id`) REFERENCES `modules` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `exam_requests_ibfk_2` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `exam_requests_ibfk_3` FOREIGN KEY (`lecturer_id`) REFERENCES `lecturers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `exam_requests_ibfk_4` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `exam_requests_ibfk_5` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `exam_requests_ibfk_6` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `exam_requests_ibfk_7` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `fee_settings`
--
ALTER TABLE `fee_settings`
  ADD CONSTRAINT `fk_fee_settings_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_fee_settings_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_fee_settings_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculties` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_fee_settings_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `file_uploads`
--
ALTER TABLE `file_uploads`
  ADD CONSTRAINT `file_uploads_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `finance_activity_logs`
--
ALTER TABLE `finance_activity_logs`
  ADD CONSTRAINT `finance_activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `gallery`
--
ALTER TABLE `gallery`
  ADD CONSTRAINT `gallery_ibfk_1` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `gallery_albums`
--
ALTER TABLE `gallery_albums`
  ADD CONSTRAINT `gallery_albums_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `gallery_media`
--
ALTER TABLE `gallery_media`
  ADD CONSTRAINT `gallery_media_ibfk_1` FOREIGN KEY (`album_id`) REFERENCES `gallery_albums` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `gallery_media_ibfk_2` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `grades`
--
ALTER TABLE `grades`
  ADD CONSTRAINT `grades_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `grades_ibfk_2` FOREIGN KEY (`module_id`) REFERENCES `modules` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `grades_ibfk_3` FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `grades_ibfk_4` FOREIGN KEY (`graded_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `lecturers`
--
ALTER TABLE `lecturers`
  ADD CONSTRAINT `lecturers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `lecturers_ibfk_2` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `lecturer_modules`
--
ALTER TABLE `lecturer_modules`
  ADD CONSTRAINT `lecturer_modules_ibfk_1` FOREIGN KEY (`lecturer_id`) REFERENCES `lecturers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `lecturer_modules_ibfk_2` FOREIGN KEY (`module_id`) REFERENCES `modules` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `modules`
--
ALTER TABLE `modules`
  ADD CONSTRAINT `modules_ibfk_1` FOREIGN KEY (`faculty_id`) REFERENCES `faculties` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `modules_ibfk_2` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `module_assignments`
--
ALTER TABLE `module_assignments`
  ADD CONSTRAINT `module_assignments_ibfk_1` FOREIGN KEY (`module_id`) REFERENCES `modules` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `module_assignments_ibfk_2` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `module_assignments_ibfk_3` FOREIGN KEY (`teacher_id`) REFERENCES `lecturers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `module_assignments_ibfk_4` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `news`
--
ALTER TABLE `news`
  ADD CONSTRAINT `news_ibfk_1` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notice_reads`
--
ALTER TABLE `notice_reads`
  ADD CONSTRAINT `notice_reads_ibfk_1` FOREIGN KEY (`notice_id`) REFERENCES `notices` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notice_targets`
--
ALTER TABLE `notice_targets`
  ADD CONSTRAINT `notice_targets_ibfk_1` FOREIGN KEY (`notice_id`) REFERENCES `notices` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD CONSTRAINT `password_resets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payment_details`
--
ALTER TABLE `payment_details`
  ADD CONSTRAINT `fk_payment_details_exam_fee` FOREIGN KEY (`exam_fee_id`) REFERENCES `exam_fees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_payment_details_processed_by` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `remember_tokens`
--
ALTER TABLE `remember_tokens`
  ADD CONSTRAINT `remember_tokens_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `semesters`
--
ALTER TABLE `semesters`
  ADD CONSTRAINT `semesters_ibfk_1` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `settings`
--
ALTER TABLE `settings`
  ADD CONSTRAINT `settings_ibfk_1` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `sponsors`
--
ALTER TABLE `sponsors`
  ADD CONSTRAINT `fk_sponsors_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sponsors_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `staff_activity_logs`
--
ALTER TABLE `staff_activity_logs`
  ADD CONSTRAINT `staff_activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `staff_assignments`
--
ALTER TABLE `staff_assignments`
  ADD CONSTRAINT `fk_staff_assignments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `staff_drafts`
--
ALTER TABLE `staff_drafts`
  ADD CONSTRAINT `staff_drafts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `staff_drafts_ibfk_2` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `staff_notifications`
--
ALTER TABLE `staff_notifications`
  ADD CONSTRAINT `staff_notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `students`
--
ALTER TABLE `students`
  ADD CONSTRAINT `fk_students_sponsor` FOREIGN KEY (`sponsor_id`) REFERENCES `sponsors` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `students_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `students_ibfk_2` FOREIGN KEY (`faculty_id`) REFERENCES `faculties` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `students_ibfk_3` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `students_ibfk_4` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `student_activity_logs`
--
ALTER TABLE `student_activity_logs`
  ADD CONSTRAINT `student_activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `student_enrollments`
--
ALTER TABLE `student_enrollments`
  ADD CONSTRAINT `student_enrollments_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_enrollments_ibfk_2` FOREIGN KEY (`module_id`) REFERENCES `modules` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_enrollments_ibfk_3` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_enrollments_ibfk_4` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `student_fees`
--
ALTER TABLE `student_fees`
  ADD CONSTRAINT `student_fees_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_fees_ibfk_2` FOREIGN KEY (`fee_type_id`) REFERENCES `fee_types` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_fees_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `student_notices`
--
ALTER TABLE `student_notices`
  ADD CONSTRAINT `fk_student_notices_class` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_student_notices_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_student_notices_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_student_notices_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `submissions`
--
ALTER TABLE `submissions`
  ADD CONSTRAINT `fk_submissions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `timetables`
--
ALTER TABLE `timetables`
  ADD CONSTRAINT `timetables_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `timetables_ibfk_2` FOREIGN KEY (`module_id`) REFERENCES `modules` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `timetables_ibfk_3` FOREIGN KEY (`lecturer_id`) REFERENCES `lecturers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `timetables_ibfk_4` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `transactions_ibfk_2` FOREIGN KEY (`fee_id`) REFERENCES `student_fees` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `transactions_ibfk_3` FOREIGN KEY (`payment_method_id`) REFERENCES `payment_methods` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `transactions_ibfk_4` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `user_preferences`
--
ALTER TABLE `user_preferences`
  ADD CONSTRAINT `user_preferences_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
