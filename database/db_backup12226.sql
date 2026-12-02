-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 02, 2026 at 02:45 AM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sbcdb`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `admin_id` int(10) UNSIGNED NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','super_admin') NOT NULL DEFAULT 'admin',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`admin_id`, `email`, `password`, `role`, `created_at`) VALUES
(1, 'shawngaldo@gmail.com', '$2y$10$XEVTVz.b46jiwBdfdIkOkej1DxC.UCvTm5RCh.bVrCcVzyE6HCQDe', 'super_admin', '2026-09-09 15:09:13'),
(2, 'jbitss@gmail.com', '$2y$10$JEpD/ne4IfQl2wK6fVb.Pe/f/LDYq1jmxM4NMdPdF.1lNLqHvQ3vu', 'super_admin', '2026-09-09 15:09:13'),
(3, 'thesisbuilders12345@gmail.com', '$2y$10$g/KEWdAXWewlG1K9QNqiju.zTBOgVxYtmgfpqXslFk4.XDcc4obBi', 'super_admin', '2026-09-17 13:20:16'),
(4, 'gerososhawn12@gmail.com', '$2y$12$ISgyWELhi4Qy5aHZ82zd9uN983cxOmoFStn9Nj2ysCxvgNOXU/v1q', 'admin', '2026-10-30 01:30:44');

-- --------------------------------------------------------

--
-- Table structure for table `audit_log`
--

CREATE TABLE `audit_log` (
  `audit_id` bigint(20) UNSIGNED NOT NULL,
  `admin_id` int(10) UNSIGNED DEFAULT NULL,
  `action` varchar(50) NOT NULL,
  `entity_type` varchar(50) NOT NULL,
  `entity_id` varchar(100) DEFAULT NULL,
  `details_json` mediumtext DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_log`
--

INSERT INTO `audit_log` (`audit_id`, `admin_id`, `action`, `entity_type`, `entity_id`, `details_json`, `created_at`) VALUES
(1, 1, 'regenerate', 'interpolation_publication', '157', '{\"status\":\"insufficient_data\"}', '2026-09-21 12:56:35'),
(2, 1, 'regenerate', 'interpolation_publication', '157', '{\"status\":\"insufficient_data\"}', '2026-09-21 13:00:48'),
(3, 1, 'regenerate', 'interpolation_publication', '157', '{\"status\":\"insufficient_data\"}', '2026-09-21 13:20:28'),
(4, 1, 'regenerate', 'interpolation_publication', '157', '{\"status\":\"insufficient_data\"}', '2026-09-21 13:25:36'),
(5, 1, 'regenerate', 'interpolation_publication', '157', '{\"status\":\"insufficient_data\"}', '2026-09-21 13:45:57'),
(6, 1, 'logout', 'administrator', '1', NULL, '2026-09-21 13:50:37'),
(7, 1, 'login', 'administrator', '1', NULL, '2026-09-21 14:05:26'),
(8, NULL, 'test_data_reset', 'borehole_dataset', NULL, '{\"previous_boreholes\":5,\"previous_layers\":9,\"inserted_synthetic_boreholes\":100,\"backup_file\":\"before-synthetic-reset-20260921-141620.sql\"}', '2026-09-21 14:17:04'),
(9, 1, 'regenerate', 'interpolation_publication', '362', '{\"status\":\"no_data\"}', '2026-09-21 14:19:14'),
(10, 1, 'regenerate', 'interpolation_publication', '362', '{\"status\":\"no_data\"}', '2026-09-21 14:19:16'),
(11, 1, 'regenerate', 'interpolation_publication', '362', '{\"status\":\"no_data\"}', '2026-09-21 14:19:34'),
(12, 1, 'regenerate', 'interpolation_publication', '362', '{\"status\":\"no_data\"}', '2026-09-21 14:20:50'),
(13, 1, 'regenerate', 'interpolation_publication', '362', '{\"status\":\"no_data\"}', '2026-09-21 14:21:23'),
(14, 1, 'regenerate', 'interpolation_publication', '362', '{\"status\":\"no_data\"}', '2026-09-21 14:21:25'),
(15, 1, 'regenerate', 'interpolation_publication', '362', '{\"status\":\"no_data\"}', '2026-09-21 14:22:22'),
(16, 1, 'regenerate', 'interpolation_publication', '362', '{\"status\":\"no_data\"}', '2026-09-21 14:22:23'),
(17, 1, 'regenerate', 'interpolation_publication', '362', '{\"status\":\"no_data\"}', '2026-09-21 14:22:25'),
(18, 1, 'regenerate', 'interpolation_publication', '362', '{\"status\":\"no_data\"}', '2026-09-21 14:22:30'),
(19, 1, 'regenerate', 'interpolation_publication', '362', '{\"status\":\"no_data\"}', '2026-09-21 14:23:23'),
(20, 1, 'regenerate', 'interpolation_publication', '362', '{\"status\":\"no_data\"}', '2026-09-21 14:24:30'),
(21, 1, 'archive', 'borehole', '169', '{\"borehole_code\":\"BH-099\"}', '2026-09-21 14:24:57'),
(22, 1, 'restore', 'borehole', '169', '{\"borehole_code\":\"BH-099\"}', '2026-09-21 14:25:03'),
(23, 1, 'regenerate', 'interpolation_publication', '374', '{\"status\":\"no_data\"}', '2026-09-21 14:25:26'),
(24, 1, 'regenerate', 'interpolation_publication', '479', '{\"status\":\"no_data\"}', '2026-09-21 14:26:41'),
(25, 1, 'regenerate', 'interpolation_publication', '479', '{\"status\":\"no_data\"}', '2026-09-21 14:26:46'),
(26, 1, 'update', 'borehole', '169', '{\"previous_lock_version\":3,\"new_lock_version\":4,\"borehole_code\":\"BH-099\"}', '2026-09-21 14:27:17'),
(27, 1, 'update', 'borehole', '168', '{\"previous_lock_version\":1,\"new_lock_version\":2,\"borehole_code\":\"BH-098\"}', '2026-09-21 14:27:28'),
(28, 1, 'update', 'borehole', '167', '{\"previous_lock_version\":1,\"new_lock_version\":2,\"borehole_code\":\"BH-097\"}', '2026-09-21 14:27:39'),
(29, 1, 'update', 'borehole', '166', '{\"previous_lock_version\":1,\"new_lock_version\":2,\"borehole_code\":\"BH-096\"}', '2026-09-21 14:27:52'),
(30, 1, 'regenerate', 'interpolation_publication', '491', '{\"status\":\"no_data\"}', '2026-09-21 14:28:01'),
(31, 1, 'regenerate', 'interpolation_publication', '491', '{\"status\":\"no_data\"}', '2026-09-21 14:28:05'),
(32, 1, 'regenerate', 'interpolation_publication', '491', '{\"status\":\"no_data\"}', '2026-09-21 14:28:06'),
(33, 1, 'regenerate', 'interpolation_publication', '491', '{\"status\":\"no_data\"}', '2026-09-21 14:34:53'),
(34, NULL, 'test_data_removed', 'borehole_dataset', NULL, '{\"deleted_synthetic_boreholes\":100,\"deleted_synthetic_layers\":100}', '2026-09-21 14:40:35'),
(35, 1, 'login', 'administrator', '1', NULL, '2026-09-22 00:32:36'),
(36, 1, 'logout', 'administrator', '1', NULL, '2026-09-22 00:33:36'),
(37, 1, 'login', 'administrator', '1', NULL, '2026-09-22 00:33:48'),
(38, 1, 'login', 'administrator', '1', NULL, '2026-09-24 02:44:55'),
(39, 1, 'login', 'administrator', '1', NULL, '2026-09-26 10:18:23'),
(40, 1, 'login', 'administrator', '1', NULL, '2026-10-29 14:41:13'),
(41, 1, 'create', 'borehole', '171', '{\"borehole_code\":\"BH-001\"}', '2026-10-29 14:45:08'),
(42, 1, 'create', 'borehole', '172', '{\"borehole_code\":\"BH-002\"}', '2026-10-29 14:46:54'),
(43, 1, 'logout', 'administrator', '1', NULL, '2026-10-29 14:47:36'),
(44, 1, 'login', 'administrator', '1', NULL, '2026-10-29 14:47:51'),
(45, 1, 'regenerate', 'interpolation_publication', '602', '{\"status\":\"no_data\"}', '2026-10-29 14:47:58'),
(46, 1, 'regenerate', 'interpolation_publication', '602', '{\"status\":\"no_data\"}', '2026-10-29 14:48:09'),
(47, 1, 'archive', 'borehole', '172', '{\"borehole_code\":\"BH-002\"}', '2026-10-29 15:02:03'),
(48, 1, 'archive', 'borehole', '171', '{\"borehole_code\":\"BH-001\"}', '2026-10-29 15:02:07'),
(49, 1, 'regenerate', 'interpolation_publication', '9406', '{\"status\":\"review_required\"}', '2026-10-29 15:38:41'),
(50, 1, 'regenerate', 'interpolation_publication', '9406', '{\"status\":\"review_required\"}', '2026-10-29 15:38:59'),
(51, 1, 'regenerate', 'interpolation_publication', '9406', '{\"status\":\"review_required\"}', '2026-10-29 15:41:13'),
(52, 1, 'regenerate', 'interpolation_publication', '9406', '{\"status\":\"review_required\"}', '2026-10-29 15:42:37'),
(53, 1, 'regenerate', 'interpolation_publication', '9406', '{\"status\":\"review_required\"}', '2026-10-29 15:42:56'),
(54, 1, 'regenerate', 'interpolation_publication', '9406', '{\"status\":\"review_required\"}', '2026-10-29 15:44:27'),
(55, 1, 'regenerate', 'interpolation_publication', '9406', '{\"status\":\"review_required\"}', '2026-10-29 15:46:02'),
(56, 1, 'regenerate', 'interpolation_publication', '9406', '{\"status\":\"review_required\"}', '2026-10-29 15:47:33'),
(57, 1, 'regenerate', 'interpolation_publication', '9406', '{\"status\":\"review_required\"}', '2026-10-29 15:51:49'),
(58, 1, 'regenerate', 'interpolation_publication', '9406', '{\"status\":\"review_required\"}', '2026-10-29 15:57:46'),
(59, 1, 'regenerate', 'interpolation_publication', '9406', '{\"status\":\"review_required\"}', '2026-10-29 16:01:30'),
(60, 1, 'regenerate', 'interpolation_publication', '9406', '{\"status\":\"review_required\"}', '2026-10-29 16:13:07'),
(61, 1, 'login', 'administrator', '1', NULL, '2026-10-29 23:58:18'),
(62, 1, 'regenerate', 'interpolation_publication', '9406', '{\"status\":\"review_required\"}', '2026-10-29 23:59:22'),
(63, 1, 'regenerate', 'interpolation_publication', '9406', '{\"status\":\"current\"}', '2026-10-30 00:00:28'),
(64, 1, 'archive', 'borehole', '604', '{\"borehole_code\":\"BH-2610-0351\"}', '2026-10-30 00:04:01'),
(65, 1, 'restore', 'borehole', '604', '{\"borehole_code\":\"BH-2610-0351\"}', '2026-10-30 00:04:22'),
(66, 1, 'regenerate', 'interpolation_publication', '9410', '{\"status\":\"review_required\"}', '2026-10-30 00:06:35'),
(67, 1, 'logout', 'administrator', '1', NULL, '2026-10-30 00:19:01'),
(68, 1, 'login', 'administrator', '1', NULL, '2026-10-30 00:20:49'),
(69, 1, 'create', 'borehole', '1194', '{\"borehole_code\":\"BH-001\"}', '2026-10-30 00:30:03'),
(70, 1, 'create', 'borehole', '1195', '{\"borehole_code\":\"BH-002\"}', '2026-10-30 00:31:37'),
(71, 1, 'create', 'borehole', '1196', '{\"borehole_code\":\"BH-003\"}', '2026-10-30 00:33:03'),
(72, 1, 'regenerate', 'interpolation_publication', '18223', '{\"status\":\"insufficient_data\"}', '2026-10-30 00:33:15'),
(73, 1, 'create', 'borehole', '1197', '{\"borehole_code\":\"BH-004\"}', '2026-10-30 00:34:55'),
(74, 1, 'create', 'borehole', '1198', '{\"borehole_code\":\"BH-005\"}', '2026-10-30 00:36:15'),
(75, 1, 'create', 'borehole', '1200', '{\"borehole_code\":\"BH-006\"}', '2026-10-30 00:44:43'),
(76, 1, 'create', 'borehole', '1201', '{\"borehole_code\":\"BH-007\"}', '2026-10-30 00:47:28'),
(77, 1, 'logout', 'administrator', '1', NULL, '2026-10-30 00:48:29'),
(78, 1, 'login', 'administrator', '1', NULL, '2026-10-30 00:56:13'),
(79, 1, 'create', 'borehole', '1202', '{\"borehole_code\":\"BH-008\"}', '2026-10-30 00:57:46'),
(80, 1, 'archive', 'borehole', '1202', '{\"borehole_code\":\"BH-008\"}', '2026-10-30 00:58:09'),
(81, 1, 'restore', 'borehole', '1202', '{\"borehole_code\":\"BH-008\"}', '2026-10-30 00:58:17'),
(82, 1, 'logout', 'administrator', '1', NULL, '2026-10-30 01:28:19'),
(83, 1, 'login', 'administrator', '1', NULL, '2026-10-30 01:30:04'),
(84, 1, 'create', 'administrator', '4', '{\"email\":\"gerososhawn12@gmail.com\",\"role\":\"admin\"}', '2026-10-30 01:30:44'),
(85, 1, 'logout', 'administrator', '1', NULL, '2026-10-30 01:30:52'),
(86, 1, 'login', 'administrator', '1', NULL, '2026-10-30 03:06:28'),
(87, 1, 'archive', 'borehole', '1202', '{\"borehole_code\":\"BH-008\"}', '2026-10-30 03:06:35'),
(88, 1, 'login', 'administrator', '1', NULL, '2026-11-05 05:01:26'),
(89, 1, 'create', 'borehole', '1203', '{\"borehole_code\":\"BH-08\"}', '2026-11-05 05:05:30'),
(90, 1, 'create', 'borehole', '1204', '{\"borehole_code\":\"BH-09\"}', '2026-11-05 05:08:04'),
(91, 1, 'create', 'borehole', '1205', '{\"borehole_code\":\"BH-009\"}', '2026-11-05 05:16:27'),
(92, 1, 'regenerate', 'interpolation_publication', '18253', '{\"status\":\"current\"}', '2026-11-15 04:30:54'),
(93, 1, 'logout', 'administrator', '1', NULL, '2026-11-15 04:55:21'),
(94, 1, 'login', 'administrator', '1', NULL, '2026-11-15 06:36:57'),
(95, 1, 'regenerate', 'interpolation_publication', '18253', '{\"status\":\"current\"}', '2026-11-15 06:38:10'),
(96, 1, 'logout', 'administrator', '1', NULL, '2026-11-15 06:40:06'),
(97, 1, 'login', 'administrator', '1', NULL, '2026-11-15 06:46:15'),
(98, 1, 'logout', 'administrator', '1', NULL, '2026-11-15 09:11:37'),
(99, 1, 'login', 'administrator', '1', NULL, '2026-11-17 13:21:25'),
(100, 1, 'logout', 'administrator', '1', NULL, '2026-11-17 13:52:27'),
(101, 1, 'login', 'administrator', '1', NULL, '2026-11-17 14:23:15'),
(102, 1, 'login', 'administrator', '1', NULL, '2026-11-17 15:10:30');

-- --------------------------------------------------------

--
-- Table structure for table `barangays`
--

CREATE TABLE `barangays` (
  `barangay_id` int(10) UNSIGNED NOT NULL,
  `municipality_id` int(10) UNSIGNED NOT NULL,
  `barangay_name` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `barangays`
--

INSERT INTO `barangays` (`barangay_id`, `municipality_id`, `barangay_name`, `created_at`) VALUES
(2, 2, 'Manglit', '2026-09-12 11:16:53'),
(3, 3, 'Hindag-an', '2026-09-12 11:26:35'),
(4, 2, 'Nueva Estrella Norte', '2026-09-14 13:53:36'),
(5, 3, 'Libas', '2026-09-14 14:40:15'),
(6, 3, 'Hinabian', '2026-09-16 02:05:42'),
(7, 3, 'Kauswagan', '2026-09-16 02:05:50'),
(8, 3, 'Cabagawan', '2026-09-16 02:05:57'),
(9, 4, 'Combado', '2026-09-16 02:06:07'),
(10, 5, 'Santo Niño (Pob.)', '2026-09-16 02:08:20'),
(11, 6, 'Bunga', '2026-09-16 02:33:47'),
(12, 7, 'San Agustin', '2026-09-16 02:38:18'),
(13, 2, 'Poblacion Ibabao', '2026-09-16 02:38:35'),
(14, 2, 'San Roque', '2026-09-16 02:39:07'),
(15, 7, 'Lugsongan', '2026-09-16 02:41:15'),
(16, 8, 'Timba', '2026-09-16 02:44:04'),
(17, 9, 'La Purisima Concepcion', '2026-09-16 02:46:20'),
(18, 4, 'Cambooc', '2026-09-17 12:10:42'),
(19, 9, 'San Francisco Mabuhay', '2026-09-17 12:13:11'),
(20, 10, 'Lower Villa Jacinta', '2026-09-20 13:21:38'),
(21, 11, 'Timba', '2026-09-20 13:23:37'),
(22, 12, 'Pres. Quezon', '2026-09-20 13:25:24'),
(26, 5, 'Santa Filomena', '2026-09-20 13:27:53'),
(27, 4, 'Bato II', '2026-09-21 14:27:17'),
(28, 10, 'Ilihan', '2026-09-21 14:27:52'),
(29, 10, 'Ichon', '2026-10-29 14:45:07'),
(30, 13, 'Amagusan', '2026-10-29 15:19:22'),
(31, 13, 'Calintaan', '2026-10-29 15:19:22'),
(32, 13, 'Canlabian', '2026-10-29 15:19:22'),
(33, 13, 'Capacuhan', '2026-10-29 15:19:22'),
(34, 13, 'Cogon', '2026-10-29 15:19:22'),
(35, 13, 'Kagingkingan', '2026-10-29 15:19:22'),
(36, 13, 'Lewing', '2026-10-29 15:19:22'),
(37, 13, 'Lo-ok', '2026-10-29 15:19:22'),
(38, 13, 'Mahalo', '2026-10-29 15:19:22'),
(39, 13, 'Mainit', '2026-10-29 15:19:22'),
(40, 13, 'Manigawong', '2026-10-29 15:19:22'),
(41, 13, 'Poblacion', '2026-10-29 15:19:22'),
(42, 13, 'San Vicente', '2026-10-29 15:19:22'),
(43, 13, 'Tagup-on', '2026-10-29 15:19:22'),
(44, 14, 'Anahao', '2026-10-29 15:19:22'),
(45, 14, 'Banahao', '2026-10-29 15:19:22'),
(46, 14, 'Baugo', '2026-10-29 15:19:22'),
(47, 14, 'Beniton', '2026-10-29 15:19:22'),
(48, 14, 'Buenavista', '2026-10-29 15:19:22'),
(49, 14, 'Bunga', '2026-10-29 15:19:22'),
(50, 14, 'Casao', '2026-10-29 15:19:22'),
(51, 14, 'Catmon', '2026-10-29 15:19:22'),
(52, 14, 'Catoogan', '2026-10-29 15:19:22'),
(53, 14, 'Cawayanan', '2026-10-29 15:19:22'),
(54, 14, 'Dao', '2026-10-29 15:19:22'),
(55, 14, 'Divisoria', '2026-10-29 15:19:22'),
(56, 14, 'Esperanza', '2026-10-29 15:19:22'),
(57, 14, 'Guinsangaan', '2026-10-29 15:19:22'),
(58, 14, 'Hibagwan', '2026-10-29 15:19:22'),
(59, 14, 'Hilaan', '2026-10-29 15:19:22'),
(60, 14, 'Himakilo', '2026-10-29 15:19:22'),
(61, 14, 'Hitawos', '2026-10-29 15:19:22'),
(62, 14, 'Lanao', '2026-10-29 15:19:22'),
(63, 14, 'Lawgawan', '2026-10-29 15:19:22'),
(64, 14, 'Mahayahay', '2026-10-29 15:19:22'),
(65, 14, 'Malbago', '2026-10-29 15:19:22'),
(66, 14, 'Mauylab', '2026-10-29 15:19:22'),
(67, 14, 'Olisihan', '2026-10-29 15:19:22'),
(68, 14, 'Paku', '2026-10-29 15:19:22'),
(69, 14, 'Pamahawan', '2026-10-29 15:19:22'),
(70, 14, 'Pamigsian', '2026-10-29 15:19:22'),
(71, 14, 'Pangi', '2026-10-29 15:19:22'),
(72, 14, 'Poblacion', '2026-10-29 15:19:22'),
(73, 14, 'Pong-on', '2026-10-29 15:19:22'),
(74, 14, 'Sampongon', '2026-10-29 15:19:22'),
(75, 14, 'San Ramon', '2026-10-29 15:19:22'),
(76, 14, 'Santa Cruz', '2026-10-29 15:19:22'),
(77, 14, 'Santo Niño', '2026-10-29 15:19:22'),
(78, 14, 'San Vicente', '2026-10-29 15:19:22'),
(79, 14, 'Taa', '2026-10-29 15:19:22'),
(80, 14, 'Talisay', '2026-10-29 15:19:22'),
(81, 14, 'Taytagan', '2026-10-29 15:19:22'),
(82, 14, 'Tuburan', '2026-10-29 15:19:22'),
(83, 14, 'Union', '2026-10-29 15:19:22'),
(84, 4, 'Abgao (Pob.)', '2026-10-29 15:19:22'),
(85, 4, 'Acasia', '2026-10-29 15:19:22'),
(86, 4, 'Asuncion', '2026-10-29 15:19:22'),
(87, 4, 'Bactul I', '2026-10-29 15:19:22'),
(88, 4, 'Bactul II', '2026-10-29 15:19:22'),
(89, 4, 'Badiang', '2026-10-29 15:19:22'),
(90, 4, 'Bagtican', '2026-10-29 15:19:22'),
(91, 4, 'Basak', '2026-10-29 15:19:22'),
(92, 4, 'Bato I', '2026-10-29 15:19:22'),
(93, 4, 'Batuan', '2026-10-29 15:19:22'),
(94, 4, 'Baugo', '2026-10-29 15:19:22'),
(95, 4, 'Bilibol', '2026-10-29 15:19:22'),
(96, 4, 'Bogo', '2026-10-29 15:19:22'),
(97, 4, 'Cabadiangan', '2026-10-29 15:19:22'),
(98, 4, 'Cabulihan', '2026-10-29 15:19:22'),
(99, 4, 'Cagnituan', '2026-10-29 15:19:22'),
(100, 4, 'Cansirong', '2026-10-29 15:19:22'),
(101, 4, 'Canturing', '2026-10-29 15:19:22'),
(102, 4, 'Canyuom', '2026-10-29 15:19:22'),
(103, 4, 'Dongon', '2026-10-29 15:19:22'),
(104, 4, 'Gawisan', '2026-10-29 15:19:22'),
(105, 4, 'Guadalupe', '2026-10-29 15:19:22'),
(106, 4, 'Hanginan', '2026-10-29 15:19:22'),
(107, 4, 'Hantag', '2026-10-29 15:19:22'),
(108, 4, 'Hinapu Daku', '2026-10-29 15:19:22'),
(109, 4, 'Hinapu Gamay', '2026-10-29 15:19:22'),
(110, 4, 'Ibarra', '2026-10-29 15:19:22'),
(111, 4, 'Isagani', '2026-10-29 15:19:22'),
(112, 4, 'Laboon', '2026-10-29 15:19:22'),
(113, 4, 'Lanao', '2026-10-29 15:19:22'),
(114, 4, 'Lib-og', '2026-10-29 15:19:22'),
(115, 4, 'Libertad', '2026-10-29 15:19:22'),
(116, 4, 'Libhu', '2026-10-29 15:19:22'),
(117, 4, 'Lonoy', '2026-10-29 15:19:22'),
(118, 4, 'Lunas', '2026-10-29 15:19:22'),
(119, 4, 'Mahayahay', '2026-10-29 15:19:22'),
(120, 4, 'Malapoc Norte', '2026-10-29 15:19:22'),
(121, 4, 'Malapoc Sur', '2026-10-29 15:19:22'),
(122, 4, 'Mambajao (Pob.)', '2026-10-29 15:19:22'),
(123, 4, 'Manhilo', '2026-10-29 15:19:22'),
(124, 4, 'Mantahan (Pob.)', '2026-10-29 15:19:22'),
(125, 4, 'Maria Clara', '2026-10-29 15:19:22'),
(126, 4, 'Matin-ao', '2026-10-29 15:19:22'),
(157, 4, 'Nasaug', '2026-10-29 15:19:22'),
(158, 4, 'Nati', '2026-10-29 15:19:22'),
(159, 4, 'Nonok Norte', '2026-10-29 15:19:22'),
(160, 4, 'Nonok Sur', '2026-10-29 15:19:22'),
(161, 4, 'Panan-awan', '2026-10-29 15:19:22'),
(162, 4, 'Pansaan', '2026-10-29 15:19:22'),
(163, 4, 'Pasay', '2026-10-29 15:19:22'),
(164, 4, 'Pinascohan', '2026-10-29 15:19:22'),
(165, 4, 'Rizal', '2026-10-29 15:19:22'),
(166, 4, 'San Agustin', '2026-10-29 15:19:22'),
(167, 4, 'San Isidro', '2026-10-29 15:19:22'),
(168, 4, 'San Jose', '2026-10-29 15:19:22'),
(169, 4, 'San Rafael', '2026-10-29 15:19:22'),
(170, 4, 'Santa Cruz', '2026-10-29 15:19:22'),
(171, 4, 'Santa Rosa', '2026-10-29 15:19:22'),
(172, 4, 'Santo Niño', '2026-10-29 15:19:22'),
(173, 4, 'Santo Rosario', '2026-10-29 15:19:22'),
(174, 4, 'Soro-soro', '2026-10-29 15:19:22'),
(175, 4, 'Tagnipa (Pob.)', '2026-10-29 15:19:22'),
(176, 4, 'Tam-is', '2026-10-29 15:19:22'),
(177, 4, 'Tawid', '2026-10-29 15:19:22'),
(178, 4, 'Tigbawan', '2026-10-29 15:19:22'),
(179, 4, 'Tomoy-tomoy', '2026-10-29 15:19:22'),
(180, 4, 'Tunga-tunga (Pob.)', '2026-10-29 15:19:22'),
(181, 15, 'Ambacon', '2026-10-29 15:19:22'),
(182, 15, 'Badiangon', '2026-10-29 15:19:22'),
(183, 15, 'Bangcas A', '2026-10-29 15:19:22'),
(184, 15, 'Bangcas B', '2026-10-29 15:19:22'),
(185, 15, 'Biasong', '2026-10-29 15:19:22'),
(186, 15, 'Bugho', '2026-10-29 15:19:22'),
(187, 15, 'Calag-itan', '2026-10-29 15:19:22'),
(188, 15, 'Calayugan', '2026-10-29 15:19:22'),
(189, 15, 'Calinao', '2026-10-29 15:19:22'),
(190, 15, 'Canipaan', '2026-10-29 15:19:22'),
(191, 15, 'Catublian', '2026-10-29 15:19:22'),
(192, 15, 'Ilaya', '2026-10-29 15:19:22'),
(193, 15, 'Ingan', '2026-10-29 15:19:22'),
(194, 15, 'Labrador', '2026-10-29 15:19:22'),
(195, 15, 'Libas', '2026-10-29 15:19:22'),
(196, 15, 'Lumbog', '2026-10-29 15:19:22'),
(197, 15, 'Manalog', '2026-10-29 15:19:22'),
(198, 15, 'Manlico', '2026-10-29 15:19:22'),
(199, 15, 'Matin-ao', '2026-10-29 15:19:22'),
(200, 15, 'Nava', '2026-10-29 15:19:22'),
(201, 15, 'Nueva Esperanza', '2026-10-29 15:19:22'),
(202, 15, 'Otama', '2026-10-29 15:19:22'),
(203, 15, 'Palongpong', '2026-10-29 15:19:22'),
(204, 15, 'Panalaron', '2026-10-29 15:19:22'),
(205, 15, 'Patong', '2026-10-29 15:19:22'),
(206, 15, 'Poblacion', '2026-10-29 15:19:22'),
(207, 15, 'Pondol', '2026-10-29 15:19:22'),
(208, 15, 'Salog', '2026-10-29 15:19:22'),
(209, 15, 'Salvacion', '2026-10-29 15:19:22'),
(210, 15, 'Santo Niño I', '2026-10-29 15:19:22'),
(211, 15, 'Santo Niño II', '2026-10-29 15:19:22'),
(212, 15, 'Tahusan', '2026-10-29 15:19:22'),
(213, 15, 'Talisay', '2026-10-29 15:19:22'),
(214, 15, 'Tawog', '2026-10-29 15:19:22'),
(215, 15, 'Toptop', '2026-10-29 15:19:22'),
(216, 15, 'Tuburan', '2026-10-29 15:19:22'),
(217, 15, 'Union', '2026-10-29 15:19:22'),
(218, 15, 'Upper Bantawon', '2026-10-29 15:19:22'),
(219, 16, 'Amaga', '2026-10-29 15:19:22'),
(220, 16, 'Ambao', '2026-10-29 15:19:22'),
(221, 16, 'An-an', '2026-10-29 15:19:22'),
(222, 16, 'Baculod', '2026-10-29 15:19:22'),
(223, 16, 'Biasong', '2026-10-29 15:19:22'),
(224, 16, 'Bugho', '2026-10-29 15:19:22'),
(225, 16, 'Cabulisan', '2026-10-29 15:19:22'),
(226, 16, 'Cat-iwing', '2026-10-29 15:19:22'),
(227, 16, 'District I (Pob.)', '2026-10-29 15:19:22'),
(228, 16, 'District II (Pob.)', '2026-10-29 15:19:22'),
(229, 16, 'District III (Pob.)', '2026-10-29 15:19:22'),
(230, 16, 'Hubasan', '2026-10-29 15:19:22'),
(231, 16, 'Lungsodaan', '2026-10-29 15:19:22'),
(232, 16, 'Navalita', '2026-10-29 15:19:22'),
(233, 16, 'Plaridel', '2026-10-29 15:19:22'),
(234, 16, 'Sabang', '2026-10-29 15:19:22'),
(235, 16, 'Sagbok', '2026-10-29 15:19:22'),
(236, 17, 'Biasong', '2026-10-29 15:19:22'),
(237, 17, 'Bogasong', '2026-10-29 15:19:22'),
(238, 17, 'Cawayan', '2026-10-29 15:19:22'),
(239, 17, 'Gakat', '2026-10-29 15:19:22'),
(240, 17, 'Jubas (Pob.)', '2026-10-29 15:19:22'),
(241, 17, 'Magkasag', '2026-10-29 15:19:22'),
(242, 17, 'Mayuga', '2026-10-29 15:19:22'),
(243, 17, 'Nahaong', '2026-10-29 15:19:22'),
(244, 17, 'Nahulid', '2026-10-29 15:19:22'),
(245, 17, 'Otikon', '2026-10-29 15:19:22'),
(246, 17, 'Pangi', '2026-10-29 15:19:22'),
(247, 17, 'Punta', '2026-10-29 15:19:22'),
(248, 17, 'Talisay (Pob.)', '2026-10-29 15:19:22'),
(249, 17, 'Tigbao', '2026-10-29 15:19:22'),
(250, 12, 'Amaga', '2026-10-29 15:19:22'),
(251, 12, 'Anilao', '2026-10-29 15:19:22'),
(252, 12, 'Bahay', '2026-10-29 15:19:22'),
(253, 12, 'Cagbungalon', '2026-10-29 15:19:22'),
(254, 12, 'Calian', '2026-10-29 15:19:22'),
(255, 12, 'Caligangan', '2026-10-29 15:19:22'),
(256, 12, 'Candayuman', '2026-10-29 15:19:22'),
(284, 12, 'Catig', '2026-10-29 15:19:22'),
(285, 12, 'Estela', '2026-10-29 15:19:22'),
(286, 12, 'Fatima', '2026-10-29 15:19:22'),
(287, 12, 'Gud-an', '2026-10-29 15:19:22'),
(288, 12, 'Guintoylan', '2026-10-29 15:19:22'),
(289, 12, 'Himayangan', '2026-10-29 15:19:22'),
(290, 12, 'Ilag', '2026-10-29 15:19:22'),
(291, 12, 'Magaupas', '2026-10-29 15:19:22'),
(292, 12, 'Malangsa', '2026-10-29 15:19:22'),
(293, 12, 'Molopolo', '2026-10-29 15:19:22'),
(294, 12, 'Pandan', '2026-10-29 15:19:22'),
(295, 12, 'Poblacion', '2026-10-29 15:19:22'),
(296, 12, 'President Roxas', '2026-10-29 15:19:22'),
(297, 12, 'San Isidro', '2026-10-29 15:19:22'),
(298, 12, 'San Roque', '2026-10-29 15:19:22'),
(299, 12, 'Tabugon', '2026-10-29 15:19:22'),
(300, 7, 'Cabulihan', '2026-10-29 15:19:22'),
(301, 7, 'Magallanes', '2026-10-29 15:19:22'),
(302, 7, 'San Bernardo', '2026-10-29 15:19:22'),
(303, 7, 'Triana', '2026-10-29 15:19:22'),
(304, 10, 'Aguinaldo', '2026-10-29 15:19:22'),
(305, 10, 'Amparo', '2026-10-29 15:19:22'),
(306, 10, 'Asuncion', '2026-10-29 15:19:22'),
(307, 10, 'Bagong Silang', '2026-10-29 15:19:22'),
(308, 10, 'Buscayan', '2026-10-29 15:19:22'),
(309, 10, 'Cambaro', '2026-10-29 15:19:22'),
(310, 10, 'Canlusay', '2026-10-29 15:19:22'),
(311, 10, 'Danao', '2026-10-29 15:19:22'),
(312, 10, 'Flordeliz', '2026-10-29 15:19:22'),
(313, 10, 'Guadalupe', '2026-10-29 15:19:22'),
(314, 10, 'Laray', '2026-10-29 15:19:22'),
(315, 10, 'Mabini', '2026-10-29 15:19:22'),
(316, 10, 'Mohon', '2026-10-29 15:19:22'),
(317, 10, 'Molopolo', '2026-10-29 15:19:22'),
(318, 10, 'Rizal', '2026-10-29 15:19:22'),
(319, 10, 'Salvador', '2026-10-29 15:19:22'),
(320, 10, 'San Isidro', '2026-10-29 15:19:22'),
(321, 10, 'San Joaquin', '2026-10-29 15:19:22'),
(322, 10, 'San Roque', '2026-10-29 15:19:22'),
(323, 10, 'Santa Cruz (Pob.)', '2026-10-29 15:19:22'),
(324, 10, 'Santo Niño', '2026-10-29 15:19:22'),
(325, 10, 'Santo Rosario (Pob.)', '2026-10-29 15:19:22'),
(326, 10, 'San Vicente', '2026-10-29 15:19:22'),
(327, 10, 'San Vicente Poblacion', '2026-10-29 15:19:22'),
(328, 10, 'Sindangan', '2026-10-29 15:19:22'),
(329, 10, 'Upper Ichon', '2026-10-29 15:19:22'),
(330, 10, 'Upper Villa Jacinta', '2026-10-29 15:19:22'),
(331, 11, 'Abgao', '2026-10-29 15:19:22'),
(332, 11, 'Asuncion', '2026-10-29 15:19:22'),
(333, 11, 'Aurora', '2026-10-29 15:19:22'),
(334, 11, 'Benit', '2026-10-29 15:19:22'),
(335, 11, 'Caaga', '2026-10-29 15:19:22'),
(336, 11, 'Cabul-anonan (Pob.)', '2026-10-29 15:19:22'),
(337, 11, 'Cadaruhan', '2026-10-29 15:19:22'),
(338, 11, 'Cadaruhan Sur', '2026-10-29 15:19:22'),
(339, 11, 'Candatag', '2026-10-29 15:19:22'),
(340, 11, 'Cantamuac', '2026-10-29 15:19:22'),
(341, 11, 'Caraatan', '2026-10-29 15:19:22'),
(342, 11, 'Concepcion', '2026-10-29 15:19:22'),
(343, 11, 'Fatima', '2026-10-29 15:19:22'),
(344, 11, 'Guinabonan', '2026-10-29 15:19:22'),
(345, 11, 'Iba', '2026-10-29 15:19:22'),
(346, 11, 'Juangon', '2026-10-29 15:19:22'),
(347, 11, 'Kauswagan', '2026-10-29 15:19:22'),
(348, 11, 'Lambonao', '2026-10-29 15:19:22'),
(349, 11, 'Mahayahay', '2026-10-29 15:19:22'),
(350, 11, 'Maningning', '2026-10-29 15:19:22'),
(351, 11, 'Maujo', '2026-10-29 15:19:22'),
(352, 11, 'New Katipunan', '2026-10-29 15:19:22'),
(353, 11, 'Pancil', '2026-10-29 15:19:22'),
(354, 11, 'Pasil (Pob.)', '2026-10-29 15:19:22'),
(355, 11, 'Sabang', '2026-10-29 15:19:22'),
(356, 11, 'San Antonio (Pob.)', '2026-10-29 15:19:22'),
(357, 11, 'Sangahon', '2026-10-29 15:19:22'),
(358, 11, 'San Isidro', '2026-10-29 15:19:22'),
(359, 11, 'San Jose', '2026-10-29 15:19:22'),
(360, 11, 'San Roque', '2026-10-29 15:19:22'),
(361, 11, 'Santa Cruz', '2026-10-29 15:19:22'),
(362, 11, 'Santo Niño', '2026-10-29 15:19:22'),
(363, 11, 'San Vicente', '2026-10-29 15:19:22'),
(364, 11, 'Taliwa (Pob.)', '2026-10-29 15:19:22'),
(365, 11, 'Tigbawan I', '2026-10-29 15:19:22'),
(366, 11, 'Tigbawan II', '2026-10-29 15:19:22'),
(367, 6, 'Buenavista', '2026-10-29 15:19:22'),
(368, 6, 'Cantutang', '2026-10-29 15:19:22'),
(369, 6, 'Dinahugan', '2026-10-29 15:19:22'),
(370, 6, 'Laca', '2026-10-29 15:19:22'),
(371, 6, 'Lungsodaan', '2026-10-29 15:19:22'),
(372, 6, 'Poblacion', '2026-10-29 15:19:22'),
(373, 6, 'San Juan', '2026-10-29 15:19:22'),
(374, 6, 'Santa Sofia', '2026-10-29 15:19:22'),
(375, 6, 'Santo Rosario', '2026-10-29 15:19:22'),
(411, 6, 'Tangkaan', '2026-10-29 15:19:22'),
(412, 2, 'Badiang', '2026-10-29 15:19:22'),
(413, 2, 'Balongbalong', '2026-10-29 15:19:22'),
(414, 2, 'Buenavista', '2026-10-29 15:19:22'),
(415, 2, 'Bulawan', '2026-10-29 15:19:22'),
(416, 2, 'Canlawis', '2026-10-29 15:19:22'),
(417, 2, 'Catbawan', '2026-10-29 15:19:22'),
(418, 2, 'Caubang', '2026-10-29 15:19:22'),
(419, 2, 'Cogon', '2026-10-29 15:19:22'),
(420, 2, 'Dan-an', '2026-10-29 15:19:22'),
(421, 2, 'Lobo', '2026-10-29 15:19:22'),
(422, 2, 'Mainit', '2026-10-29 15:19:22'),
(423, 2, 'Nueva Estrella Sur', '2026-10-29 15:19:22'),
(424, 2, 'Poblacion Ubos', '2026-10-29 15:19:22'),
(425, 2, 'Pociano D. Equipilag', '2026-10-29 15:19:22'),
(426, 2, 'Ponod', '2026-10-29 15:19:22'),
(427, 2, 'Santa Cruz', '2026-10-29 15:19:22'),
(428, 2, 'Son-ok I', '2026-10-29 15:19:22'),
(429, 2, 'Son-ok II', '2026-10-29 15:19:22'),
(430, 2, 'Tautag', '2026-10-29 15:19:22'),
(431, 3, 'Atuyan', '2026-10-29 15:19:22'),
(432, 3, 'Ayahag', '2026-10-29 15:19:22'),
(433, 3, 'Bantawon', '2026-10-29 15:19:22'),
(434, 3, 'Bolodbolod', '2026-10-29 15:19:22'),
(435, 3, 'Carnaga', '2026-10-29 15:19:22'),
(436, 3, 'Catmon', '2026-10-29 15:19:22'),
(437, 3, 'Guinsaugon', '2026-10-29 15:19:22'),
(438, 3, 'Himatagon (Pob.)', '2026-10-29 15:19:22'),
(439, 3, 'Himbangan', '2026-10-29 15:19:22'),
(440, 3, 'Himos-onan', '2026-10-29 15:19:22'),
(441, 3, 'Lipanto', '2026-10-29 15:19:22'),
(442, 3, 'Magatas', '2026-10-29 15:19:22'),
(443, 3, 'Magbagacay', '2026-10-29 15:19:22'),
(444, 3, 'Mahayag', '2026-10-29 15:19:22'),
(445, 3, 'Mahayahay', '2026-10-29 15:19:22'),
(446, 3, 'Malibago', '2026-10-29 15:19:22'),
(447, 3, 'Malinao', '2026-10-29 15:19:22'),
(448, 3, 'Nueva Esperanza', '2026-10-29 15:19:22'),
(449, 3, 'Panian', '2026-10-29 15:19:22'),
(450, 3, 'San Isidro', '2026-10-29 15:19:22'),
(451, 3, 'Santa Cruz', '2026-10-29 15:19:22'),
(452, 3, 'Sug-angon', '2026-10-29 15:19:22'),
(453, 3, 'Tabontabon', '2026-10-29 15:19:22'),
(454, 3, 'Tambis I', '2026-10-29 15:19:22'),
(455, 3, 'Tambis II', '2026-10-29 15:19:22'),
(456, 18, 'Anislagon', '2026-10-29 15:19:22'),
(457, 18, 'Bongawisan', '2026-10-29 15:19:22'),
(458, 18, 'Bongbong', '2026-10-29 15:19:22'),
(459, 18, 'Cahayag', '2026-10-29 15:19:22'),
(460, 18, 'Causi', '2026-10-29 15:19:22'),
(461, 18, 'Central (Pob.)', '2026-10-29 15:19:22'),
(462, 18, 'Dakit (Pob.)', '2026-10-29 15:19:22'),
(463, 18, 'Gabi', '2026-10-29 15:19:22'),
(464, 18, 'Habay', '2026-10-29 15:19:22'),
(465, 18, 'Malico', '2026-10-29 15:19:22'),
(466, 18, 'Marayag', '2026-10-29 15:19:22'),
(467, 18, 'Napantao', '2026-10-29 15:19:22'),
(468, 18, 'Pasanon', '2026-10-29 15:19:22'),
(469, 18, 'Pinamudlan', '2026-10-29 15:19:22'),
(470, 18, 'Punta', '2026-10-29 15:19:22'),
(471, 18, 'Santa Cruz', '2026-10-29 15:19:22'),
(472, 18, 'Santa Paz Norte', '2026-10-29 15:19:22'),
(473, 18, 'Santa Paz Sur', '2026-10-29 15:19:22'),
(474, 18, 'Sudmon', '2026-10-29 15:19:22'),
(475, 18, 'Tinaan', '2026-10-29 15:19:22'),
(476, 18, 'Tuno', '2026-10-29 15:19:22'),
(477, 18, 'Ubos (Pob.)', '2026-10-29 15:19:22'),
(478, 5, 'Agay-ay', '2026-10-29 15:19:22'),
(479, 5, 'Basak', '2026-10-29 15:19:22'),
(480, 5, 'Bobon A', '2026-10-29 15:19:22'),
(481, 5, 'Bobon B', '2026-10-29 15:19:22'),
(482, 5, 'Dayanog', '2026-10-29 15:19:22'),
(483, 5, 'Garrido', '2026-10-29 15:19:22'),
(484, 5, 'Minoyho', '2026-10-29 15:19:22'),
(485, 5, 'Osao', '2026-10-29 15:19:22'),
(486, 5, 'Pong-oy', '2026-10-29 15:19:22'),
(487, 5, 'San Jose (Pob.)', '2026-10-29 15:19:22'),
(488, 5, 'San Roque', '2026-10-29 15:19:22'),
(489, 5, 'Santa Cruz (Pob.)', '2026-10-29 15:19:22'),
(490, 5, 'San Vicente', '2026-10-29 15:19:22'),
(491, 5, 'Somoje', '2026-10-29 15:19:22'),
(492, 5, 'Sua', '2026-10-29 15:19:22'),
(493, 5, 'Timba', '2026-10-29 15:19:22'),
(494, 8, 'Benit', '2026-10-29 15:19:22'),
(495, 8, 'Bitoon', '2026-10-29 15:19:22'),
(496, 8, 'Cabutan', '2026-10-29 15:19:22'),
(497, 8, 'Camang', '2026-10-29 15:19:22'),
(498, 8, 'Esperanza', '2026-10-29 15:19:22'),
(499, 8, 'Esperanza Dos', '2026-10-29 15:19:22'),
(538, 8, 'Inolinan', '2026-10-29 15:19:22'),
(539, 8, 'Kinachawa', '2026-10-29 15:19:22'),
(540, 8, 'Looc', '2026-10-29 15:19:22'),
(541, 8, 'Pinut-an', '2026-10-29 15:19:22'),
(542, 8, 'Poblacion', '2026-10-29 15:19:22'),
(543, 8, 'San Antonio', '2026-10-29 15:19:22'),
(544, 8, 'San Ramon', '2026-10-29 15:19:22'),
(545, 8, 'Saub', '2026-10-29 15:19:22'),
(546, 19, 'Balagawan', '2026-10-29 15:19:22'),
(547, 19, 'Catmon', '2026-10-29 15:19:22'),
(548, 19, 'Hingatungan', '2026-10-29 15:19:22'),
(549, 19, 'Imelda', '2026-10-29 15:19:22'),
(550, 19, 'Katipunan', '2026-10-29 15:19:22'),
(551, 19, 'Laguma', '2026-10-29 15:19:22'),
(552, 19, 'Mercedes', '2026-10-29 15:19:22'),
(553, 19, 'Pob. District I', '2026-10-29 15:19:22'),
(554, 19, 'Pob. District II', '2026-10-29 15:19:22'),
(555, 19, 'Puntana', '2026-10-29 15:19:22'),
(556, 19, 'Salvacion', '2026-10-29 15:19:22'),
(557, 19, 'Sap-ang', '2026-10-29 15:19:22'),
(558, 19, 'Sudmon', '2026-10-29 15:19:22'),
(559, 19, 'Tuba-on', '2026-10-29 15:19:22'),
(560, 19, 'Tubod', '2026-10-29 15:19:22'),
(561, 9, 'Benit', '2026-10-29 15:19:22'),
(562, 9, 'Buac Daku', '2026-10-29 15:19:22'),
(563, 9, 'Buac Gamay', '2026-10-29 15:19:22'),
(564, 9, 'Cabadbaran', '2026-10-29 15:19:22'),
(565, 9, 'Concepcion', '2026-10-29 15:19:22'),
(566, 9, 'Consolacion', '2026-10-29 15:19:22'),
(567, 9, 'Dagsa', '2026-10-29 15:19:22'),
(568, 9, 'Hibod-hibod', '2026-10-29 15:19:22'),
(569, 9, 'Hindangan', '2026-10-29 15:19:22'),
(570, 9, 'Hipantag', '2026-10-29 15:19:22'),
(571, 9, 'Javier', '2026-10-29 15:19:22'),
(572, 9, 'Kahupian', '2026-10-29 15:19:22'),
(573, 9, 'Kanangkaan', '2026-10-29 15:19:22'),
(574, 9, 'Kauswagan', '2026-10-29 15:19:22'),
(575, 9, 'Libas', '2026-10-29 15:19:22'),
(576, 9, 'Lum-an', '2026-10-29 15:19:22'),
(577, 9, 'Mabicay', '2026-10-29 15:19:22'),
(578, 9, 'Mac', '2026-10-29 15:19:22'),
(579, 9, 'Magatas', '2026-10-29 15:19:22'),
(580, 9, 'Mahayahay', '2026-10-29 15:19:22'),
(581, 9, 'Malinao', '2026-10-29 15:19:22'),
(582, 9, 'Maria Plana', '2026-10-29 15:19:22'),
(583, 9, 'Milagroso', '2026-10-29 15:19:22'),
(584, 9, 'Olisihan', '2026-10-29 15:19:22'),
(585, 9, 'Pancho Villa', '2026-10-29 15:19:22'),
(586, 9, 'Pandan', '2026-10-29 15:19:22'),
(587, 9, 'Rizal', '2026-10-29 15:19:22'),
(588, 9, 'Salvacion', '2026-10-29 15:19:22'),
(589, 9, 'San Isidro', '2026-10-29 15:19:22'),
(590, 9, 'San Jose', '2026-10-29 15:19:22'),
(591, 9, 'San Juan', '2026-10-29 15:19:22'),
(592, 9, 'San Miguel', '2026-10-29 15:19:22'),
(593, 9, 'San Pedro', '2026-10-29 15:19:22'),
(594, 9, 'San Roque', '2026-10-29 15:19:22'),
(595, 9, 'Santa Maria', '2026-10-29 15:19:22'),
(596, 9, 'San Vicente', '2026-10-29 15:19:22'),
(597, 9, 'Suba', '2026-10-29 15:19:22'),
(598, 9, 'Tampoong', '2026-10-29 15:19:22'),
(599, 9, 'Zone I (Pob.)', '2026-10-29 15:19:22'),
(600, 9, 'Zone II (Pob.)', '2026-10-29 15:19:22'),
(601, 9, 'Zone III (Pob.)', '2026-10-29 15:19:22'),
(602, 9, 'Zone IV (Pob.)', '2026-10-29 15:19:22'),
(603, 9, 'Zone V (Pob.)', '2026-10-29 15:19:22'),
(604, 20, 'Anahawan', '2026-10-29 15:19:22'),
(605, 20, 'Banday (Pob.)', '2026-10-29 15:19:22'),
(606, 20, 'Biasong', '2026-10-29 15:19:22'),
(607, 20, 'Bogo (Pob.)', '2026-10-29 15:19:22'),
(608, 20, 'Cabascan', '2026-10-29 15:19:22'),
(609, 20, 'Camansi', '2026-10-29 15:19:22'),
(610, 20, 'Cambite (Pob.)', '2026-10-29 15:19:22'),
(611, 20, 'Canlupao', '2026-10-29 15:19:22'),
(612, 20, 'Carnaga', '2026-10-29 15:19:22'),
(613, 20, 'Cawayan', '2026-10-29 15:19:22'),
(614, 20, 'Higosoan', '2026-10-29 15:19:22'),
(615, 20, 'Hinagtikan', '2026-10-29 15:19:22'),
(616, 20, 'Hinapo', '2026-10-29 15:19:22'),
(617, 20, 'Hugpa', '2026-10-29 15:19:22'),
(618, 20, 'Iniguihan Pob.', '2026-10-29 15:19:22'),
(619, 20, 'Looc', '2026-10-29 15:19:22'),
(620, 20, 'Luan', '2026-10-29 15:19:22'),
(621, 20, 'Maanyag', '2026-10-29 15:19:22'),
(622, 20, 'Mag-ata', '2026-10-29 15:19:22'),
(623, 20, 'Mapgap', '2026-10-29 15:19:22'),
(624, 20, 'Maslog', '2026-10-29 15:19:22'),
(625, 20, 'Ponong', '2026-10-29 15:19:22'),
(626, 20, 'Rizal', '2026-10-29 15:19:22'),
(627, 20, 'San Agustin', '2026-10-29 15:19:22'),
(628, 20, 'San Antonio', '2026-10-29 15:19:22'),
(629, 20, 'San Isidro', '2026-10-29 15:19:22'),
(630, 20, 'San Miguel', '2026-10-29 15:19:22'),
(631, 20, 'San Roque', '2026-10-29 15:19:22'),
(632, 20, 'Tinago', '2026-10-29 15:19:22');

-- --------------------------------------------------------

--
-- Table structure for table `boreholes`
--

CREATE TABLE `boreholes` (
  `borehole_id` int(10) UNSIGNED NOT NULL,
  `borehole_code` varchar(50) NOT NULL,
  `municipality_id` int(10) UNSIGNED DEFAULT NULL,
  `barangay_id` int(10) UNSIGNED DEFAULT NULL,
  `borehole_depth_m` decimal(8,2) NOT NULL,
  `latitude` decimal(10,7) NOT NULL,
  `longitude` decimal(10,7) NOT NULL,
  `elevation_m` decimal(8,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `lock_version` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `archived_at` datetime DEFAULT NULL,
  `archived_by` int(10) UNSIGNED DEFAULT NULL
) ;

--
-- Dumping data for table `boreholes`
--

INSERT INTO `boreholes` (`borehole_id`, `borehole_code`, `municipality_id`, `barangay_id`, `borehole_depth_m`, `latitude`, `longitude`, `elevation_m`, `created_at`, `updated_at`, `lock_version`, `archived_at`, `archived_by`) VALUES
(1194, 'BH-001', 4, 84, 3.00, 10.1400568, 124.8414257, NULL, '2026-10-30 00:30:03', '2026-10-30 00:30:03', 1, NULL, NULL),
(1195, 'BH-002', 4, 86, 3.00, 10.1344293, 124.8612623, NULL, '2026-10-30 00:31:37', '2026-10-30 00:31:37', 1, NULL, NULL),
(1196, 'BH-003', 4, 89, 3.00, 10.1410251, 124.8118564, NULL, '2026-10-30 00:33:03', '2026-10-30 00:33:03', 1, NULL, NULL),
(1197, 'BH-004', 4, 90, 3.00, 10.1552333, 124.8694910, NULL, '2026-10-30 00:34:55', '2026-10-30 00:34:55', 1, NULL, NULL),
(1198, 'BH-005', 4, 93, 3.00, 10.1580515, 124.8276258, NULL, '2026-10-30 00:36:15', '2026-10-30 00:36:15', 1, NULL, NULL),
(1200, 'BH-006', 14, 44, 4.00, 10.3201767, 124.8995510, NULL, '2026-10-30 00:44:43', '2026-10-30 00:44:43', 1, NULL, NULL),
(1201, 'BH-007', 10, 304, 4.00, 10.0613638, 124.9599848, NULL, '2026-10-30 00:47:28', '2026-10-30 00:47:28', 1, NULL, NULL),
(1202, 'BH-008', 11, 331, 4.00, 10.1791805, 124.9756322, NULL, '2026-10-30 00:57:46', '2026-10-30 03:06:35', 4, '2026-10-30 03:06:35', 1),
(1203, 'BH-08', 9, 561, 4.00, 10.4596883, 124.9675360, NULL, '2026-11-05 05:05:29', '2026-11-05 05:05:29', 1, NULL, NULL),
(1204, 'BH-09', 9, 564, 4.00, 10.4300000, 124.9600000, NULL, '2026-11-05 05:08:04', '2026-11-05 05:08:04', 1, NULL, NULL),
(1205, 'BH-009', 9, 561, 4.00, 10.4559460, 124.9608720, NULL, '2026-11-05 05:16:27', '2026-11-05 05:16:27', 1, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `attempt_key` char(64) NOT NULL,
  `failure_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `first_failed_at` datetime NOT NULL,
  `last_failed_at` datetime NOT NULL,
  `blocked_until` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `municipalities`
--

CREATE TABLE `municipalities` (
  `municipality_id` int(10) UNSIGNED NOT NULL,
  `municipality_name` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `municipalities`
--

INSERT INTO `municipalities` (`municipality_id`, `municipality_name`, `created_at`) VALUES
(2, 'Pintuyan', '2026-09-12 11:16:53'),
(3, 'Saint Bernard', '2026-09-12 11:26:35'),
(4, 'City of Maasin', '2026-09-16 02:06:07'),
(5, 'San Juan', '2026-09-16 02:08:20'),
(6, 'Padre Burgos', '2026-09-16 02:33:47'),
(7, 'Limasawa', '2026-09-16 02:38:18'),
(8, 'San Ricardo', '2026-09-16 02:44:04'),
(9, 'Sogod', '2026-09-16 02:46:20'),
(10, 'Macrohon', '2026-09-20 13:21:38'),
(11, 'Malitbog', '2026-09-20 13:23:37'),
(12, 'Liloan', '2026-09-20 13:25:24'),
(13, 'Anahawan', '2026-10-29 15:19:22'),
(14, 'Bontoc', '2026-10-29 15:19:22'),
(15, 'Hinunangan', '2026-10-29 15:19:22'),
(16, 'Hinundayan', '2026-10-29 15:19:22'),
(17, 'Libagon', '2026-10-29 15:19:22'),
(18, 'San Francisco', '2026-10-29 15:19:22'),
(19, 'Silago', '2026-10-29 15:19:22'),
(20, 'Tomas Oppus', '2026-10-29 15:19:22');

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_requests`
--

CREATE TABLE `password_reset_requests` (
  `request_key` char(64) NOT NULL,
  `last_requested_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `password_reset_requests`
--

INSERT INTO `password_reset_requests` (`request_key`, `last_requested_at`) VALUES
('16855903977aa7b19c1955510ddace08739d140095a093bb71949a33cac4e0bf', '2026-10-30 01:38:10');

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `token_id` bigint(20) UNSIGNED NOT NULL,
  `admin_id` int(10) UNSIGNED NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `password_reset_tokens`
--

INSERT INTO `password_reset_tokens` (`token_id`, `admin_id`, `token_hash`, `expires_at`, `used_at`, `created_at`) VALUES
(3, 4, '8d62e41c622286581b875c1d39b936c5be6ff69918c203e171ab41b7a8a7b587', '2026-10-30 02:08:10', NULL, '2026-10-30 09:38:10');

-- --------------------------------------------------------

--
-- Table structure for table `soil_layers`
--

CREATE TABLE `soil_layers` (
  `soil_layer_id` int(10) UNSIGNED NOT NULL,
  `borehole_id` int(10) UNSIGNED NOT NULL,
  `layer_number` int(10) UNSIGNED NOT NULL,
  `soil_type` varchar(100) NOT NULL,
  `soil_classification` varchar(100) DEFAULT NULL,
  `soil_description` text DEFAULT NULL,
  `depth_from_m` decimal(8,2) NOT NULL,
  `depth_to_m` decimal(8,2) NOT NULL,
  `spt_n_value` int(10) UNSIGNED DEFAULT NULL,
  `bearing_capacity_kpa` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `soil_layers`
--

INSERT INTO `soil_layers` (`soil_layer_id`, `borehole_id`, `layer_number`, `soil_type`, `soil_classification`, `soil_description`, `depth_from_m`, `depth_to_m`, `spt_n_value`, `bearing_capacity_kpa`, `created_at`, `updated_at`) VALUES
(10388, 1194, 1, 'sand', NULL, 'Brown sand', 0.00, 3.00, 12, 120.00, '2026-10-30 00:30:03', '2026-10-30 00:30:03'),
(10389, 1195, 1, 'Silty sand', NULL, 'Brown silty sand', 0.00, 3.00, 16, 145.00, '2026-10-30 00:31:37', '2026-10-30 00:31:37'),
(10390, 1196, 1, 'Sandy gravel', NULL, 'Sand with gravel', 0.00, 3.00, 20, 165.00, '2026-10-30 00:33:03', '2026-10-30 00:33:03'),
(10391, 1197, 1, 'Sand', NULL, 'Gray Sand', 0.00, 3.00, 24, 185.00, '2026-10-30 00:34:55', '2026-10-30 00:34:55'),
(10392, 1198, 1, 'Silty sand', NULL, 'Gray silty sand', 0.00, 3.00, 28, 210.00, '2026-10-30 00:36:15', '2026-10-30 00:36:15'),
(10393, 1200, 1, 'Sand', NULL, 'Brown Sand', 0.00, 4.00, 14, 135.00, '2026-10-30 00:44:43', '2026-10-30 00:44:43'),
(10394, 1201, 1, 'Silty Sand', NULL, 'Brown Silty Sand', 0.00, 4.00, 18, 155.00, '2026-10-30 00:47:28', '2026-10-30 00:47:28'),
(10395, 1202, 1, 'Sandy gravel', NULL, 'Sand With Gravel', 0.00, 4.00, 22, 175.00, '2026-10-30 00:57:46', '2026-10-30 00:57:46'),
(10396, 1203, 1, 'Silty sand', NULL, NULL, 0.00, 4.00, NULL, 255.00, '2026-11-05 05:05:30', '2026-11-05 05:05:30'),
(10397, 1204, 1, 'Silty sand', NULL, NULL, 0.00, 4.00, NULL, 255.00, '2026-11-05 05:08:04', '2026-11-05 05:08:04'),
(10398, 1205, 1, 'Sand', NULL, NULL, 0.00, 4.00, NULL, 135.00, '2026-11-05 05:16:27', '2026-11-05 05:16:27');

-- --------------------------------------------------------

--
-- Table structure for table `system_revisions`
--

CREATE TABLE `system_revisions` (
  `revision_name` varchar(50) NOT NULL,
  `revision_value` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `system_revisions`
--

INSERT INTO `system_revisions` (`revision_name`, `revision_value`, `updated_at`) VALUES
('interpolation_source', 18253, '2026-11-05 05:16:27');

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_geotechnical_map_data`
-- (See below for the actual view)
--
CREATE TABLE `v_geotechnical_map_data` (
`borehole_id` int(10) unsigned
,`borehole_code` varchar(50)
,`municipality_name` varchar(100)
,`barangay_name` varchar(100)
,`latitude` decimal(10,7)
,`longitude` decimal(10,7)
,`elevation_m` decimal(8,2)
,`borehole_depth_m` decimal(8,2)
,`soil_layer_id` int(10) unsigned
,`layer_number` int(10) unsigned
,`soil_type` varchar(100)
,`soil_classification` varchar(100)
,`soil_description` text
,`depth_from_m` decimal(8,2)
,`depth_to_m` decimal(8,2)
,`spt_n_value` int(10) unsigned
,`bearing_capacity_kpa` decimal(10,2)
);

-- --------------------------------------------------------

--
-- Structure for view `v_geotechnical_map_data`
--
DROP TABLE IF EXISTS `v_geotechnical_map_data`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY INVOKER VIEW `v_geotechnical_map_data`  AS SELECT `b`.`borehole_id` AS `borehole_id`, `b`.`borehole_code` AS `borehole_code`, `m`.`municipality_name` AS `municipality_name`, `br`.`barangay_name` AS `barangay_name`, `b`.`latitude` AS `latitude`, `b`.`longitude` AS `longitude`, `b`.`elevation_m` AS `elevation_m`, `b`.`borehole_depth_m` AS `borehole_depth_m`, `sl`.`soil_layer_id` AS `soil_layer_id`, `sl`.`layer_number` AS `layer_number`, `sl`.`soil_type` AS `soil_type`, `sl`.`soil_classification` AS `soil_classification`, `sl`.`soil_description` AS `soil_description`, `sl`.`depth_from_m` AS `depth_from_m`, `sl`.`depth_to_m` AS `depth_to_m`, `sl`.`spt_n_value` AS `spt_n_value`, `sl`.`bearing_capacity_kpa` AS `bearing_capacity_kpa` FROM (((`boreholes` `b` left join `municipalities` `m` on(`b`.`municipality_id` = `m`.`municipality_id`)) left join `barangays` `br` on(`b`.`barangay_id` = `br`.`barangay_id`)) left join `soil_layers` `sl` on(`b`.`borehole_id` = `sl`.`borehole_id`)) WHERE `b`.`archived_at` is null ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`audit_id`),
  ADD KEY `fk_audit_admin` (`admin_id`),
  ADD KEY `idx_audit_created` (`created_at`,`audit_id`),
  ADD KEY `idx_audit_entity` (`entity_type`,`entity_id`);

--
-- Indexes for table `barangays`
--
ALTER TABLE `barangays`
  ADD PRIMARY KEY (`barangay_id`),
  ADD UNIQUE KEY `unique_barangay` (`municipality_id`,`barangay_name`),
  ADD UNIQUE KEY `unique_barangay_parent` (`barangay_id`,`municipality_id`);

--
-- Indexes for table `boreholes`
--
ALTER TABLE `boreholes`
  ADD PRIMARY KEY (`borehole_id`),
  ADD UNIQUE KEY `borehole_code` (`borehole_code`),
  ADD KEY `idx_borehole_coordinates` (`latitude`,`longitude`),
  ADD KEY `idx_borehole_municipality` (`municipality_id`),
  ADD KEY `idx_borehole_barangay` (`barangay_id`),
  ADD KEY `idx_borehole_recent` (`created_at`,`borehole_id`),
  ADD KEY `idx_borehole_barangay_municipality` (`barangay_id`,`municipality_id`),
  ADD KEY `idx_boreholes_archive` (`archived_at`,`borehole_id`),
  ADD KEY `fk_borehole_archived_by` (`archived_by`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`attempt_key`),
  ADD KEY `idx_login_attempts_cleanup` (`last_failed_at`),
  ADD KEY `idx_login_attempts_blocked` (`blocked_until`);

--
-- Indexes for table `municipalities`
--
ALTER TABLE `municipalities`
  ADD PRIMARY KEY (`municipality_id`),
  ADD UNIQUE KEY `municipality_name` (`municipality_name`);

--
-- Indexes for table `password_reset_requests`
--
ALTER TABLE `password_reset_requests`
  ADD PRIMARY KEY (`request_key`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`token_id`),
  ADD UNIQUE KEY `token_hash` (`token_hash`),
  ADD KEY `idx_reset_admin` (`admin_id`,`used_at`),
  ADD KEY `idx_reset_expiry` (`expires_at`);

--
-- Indexes for table `soil_layers`
--
ALTER TABLE `soil_layers`
  ADD PRIMARY KEY (`soil_layer_id`),
  ADD UNIQUE KEY `unique_borehole_layer` (`borehole_id`,`layer_number`),
  ADD KEY `idx_bearing_capacity` (`bearing_capacity_kpa`),
  ADD KEY `idx_soil_type` (`soil_type`),
  ADD KEY `idx_soil_layer_recent` (`created_at`,`soil_layer_id`);

--
-- Indexes for table `system_revisions`
--
ALTER TABLE `system_revisions`
  ADD PRIMARY KEY (`revision_name`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `admin_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `audit_log`
--
ALTER TABLE `audit_log`
  MODIFY `audit_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=103;

--
-- AUTO_INCREMENT for table `barangays`
--
ALTER TABLE `barangays`
  MODIFY `barangay_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=665;

--
-- AUTO_INCREMENT for table `boreholes`
--
ALTER TABLE `boreholes`
  MODIFY `borehole_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `municipalities`
--
ALTER TABLE `municipalities`
  MODIFY `municipality_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  MODIFY `token_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `soil_layers`
--
ALTER TABLE `soil_layers`
  MODIFY `soil_layer_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD CONSTRAINT `fk_audit_admin` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`admin_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `barangays`
--
ALTER TABLE `barangays`
  ADD CONSTRAINT `fk_barangay_municipality` FOREIGN KEY (`municipality_id`) REFERENCES `municipalities` (`municipality_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `boreholes`
--
ALTER TABLE `boreholes`
  ADD CONSTRAINT `fk_borehole_archived_by` FOREIGN KEY (`archived_by`) REFERENCES `admins` (`admin_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_borehole_barangay` FOREIGN KEY (`barangay_id`) REFERENCES `barangays` (`barangay_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_borehole_barangay_municipality` FOREIGN KEY (`barangay_id`,`municipality_id`) REFERENCES `barangays` (`barangay_id`, `municipality_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_borehole_municipality` FOREIGN KEY (`municipality_id`) REFERENCES `municipalities` (`municipality_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD CONSTRAINT `fk_reset_admin` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`admin_id`) ON DELETE CASCADE;

--
-- Constraints for table `soil_layers`
--
ALTER TABLE `soil_layers`
  ADD CONSTRAINT `fk_soil_layer_borehole` FOREIGN KEY (`borehole_id`) REFERENCES `boreholes` (`borehole_id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
