-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: sql107.infinityfree.com
-- Generation Time: Dec 08, 2026 at 12:06 PM
-- Server version: 11.8.10-MariaDB
-- PHP Version: 8.4.28

SET FOREIGN_KEY_CHECKS=0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `if0_43555917_kolej_laundry`
--

-- --------------------------------------------------------

--
-- Table structure for table `issue`
--

CREATE TABLE `issue` (
  `issue_id` int(10) UNSIGNED NOT NULL,
  `issue_machine_id` int(10) UNSIGNED DEFAULT NULL,
  `issue_session_id` int(10) UNSIGNED DEFAULT NULL,
  `issue_user_id` int(10) UNSIGNED NOT NULL,
  `issue_type` enum('faulty_machine','unattended_machine','other') NOT NULL,
  `issue_description` text NOT NULL,
  `issue_status` enum('open','in_progress','resolved','dismissed') NOT NULL DEFAULT 'open',
  `issue_resolved_by_user_id` int(10) UNSIGNED DEFAULT NULL,
  `issue_resolved_at` datetime DEFAULT NULL,
  `issue_resolution_notes` text DEFAULT NULL,
  `issue_create` datetime NOT NULL DEFAULT current_timestamp(),
  `issue_update` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `issue`
--

INSERT INTO `issue` (`issue_id`, `issue_machine_id`, `issue_session_id`, `issue_user_id`, `issue_type`, `issue_description`, `issue_status`, `issue_resolved_by_user_id`, `issue_resolved_at`, `issue_resolution_notes`, `issue_create`, `issue_update`) VALUES
(2, 1, NULL, 3, 'faulty_machine', 'rosak', 'resolved', 1, '2026-11-30 16:22:57', 'done', '2026-11-30 16:19:42', '2026-11-30 16:22:57'),
(3, 4, NULL, 4, 'faulty_machine', 'rosakk', 'resolved', 1, '2026-12-02 14:24:47', 'Solve, Bagus suda.', '2026-11-30 16:25:24', '2026-12-02 14:24:47'),
(4, 1, NULL, 3, 'other', 'KENAPA SEMUA MAINTAINENCE NI ? SAYA MAU GUNA NI !!!', 'resolved', 1, '2026-12-02 15:39:14', 'suka2 sayala , business saya, mau tambah misin ini tok', '2026-12-02 15:38:43', '2026-12-02 15:39:14');

-- --------------------------------------------------------

--
-- Table structure for table `laundry`
--

CREATE TABLE `laundry` (
  `laundry_id` int(10) UNSIGNED NOT NULL,
  `laundry_user_id` int(10) UNSIGNED NOT NULL,
  `laundry_machine_id` int(10) UNSIGNED NOT NULL,
  `laundry_start` datetime NOT NULL,
  `laundry_expected_end` datetime NOT NULL,
  `laundry_end` datetime DEFAULT NULL,
  `laundry_status` enum('active','completed','force_ended','expired') NOT NULL DEFAULT 'active',
  `laundry_ended_by_user_id` int(10) UNSIGNED DEFAULT NULL,
  `laundry_end_reason` varchar(100) DEFAULT NULL,
  `laundry_active_marker` tinyint(4) GENERATED ALWAYS AS (case when `laundry_status` in ('active','expired') then 1 else NULL end) STORED,
  `laundry_create` datetime NOT NULL DEFAULT current_timestamp(),
  `laundry_update` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `laundry`
--

INSERT INTO `laundry` (`laundry_id`, `laundry_user_id`, `laundry_machine_id`, `laundry_start`, `laundry_expected_end`, `laundry_end`, `laundry_status`, `laundry_ended_by_user_id`, `laundry_end_reason`, `laundry_create`, `laundry_update`) VALUES
(4, 3, 1, '2026-11-29 13:51:51', '2026-11-29 14:36:51', '2026-11-29 13:52:11', 'completed', 3, NULL, '2026-11-29 13:51:51', '2026-11-29 13:52:11'),
(5, 3, 1, '2026-11-29 13:53:28', '2026-11-29 14:38:28', '2026-11-29 13:59:08', 'force_ended', 1, 'closed', '2026-11-29 13:53:28', '2026-11-29 13:59:08'),
(6, 3, 1, '2026-11-30 16:18:12', '2026-11-30 17:03:12', '2026-11-30 16:19:48', 'completed', 3, NULL, '2026-11-30 16:18:12', '2026-11-30 16:19:48'),
(7, 4, 3, '2026-11-30 16:24:55', '2026-11-30 17:09:55', '2026-11-30 16:25:47', 'completed', 4, NULL, '2026-11-30 16:24:55', '2026-11-30 16:25:47'),
(8, 4, 1, '2026-11-30 17:25:05', '2026-11-30 18:10:05', '2026-11-30 17:30:55', 'completed', 4, NULL, '2026-11-30 17:25:05', '2026-11-30 17:30:55'),
(9, 5, 2, '2026-11-30 17:26:16', '2026-11-30 18:11:16', '2026-12-02 14:08:32', 'force_ended', 1, 'Tiada Orang Menggunakan Machine', '2026-11-30 17:26:16', '2026-12-02 14:08:32'),
(10, 7, 3, '2026-11-30 17:28:25', '2026-11-30 18:13:25', '2026-12-02 14:08:23', 'force_ended', 1, 'Tiada Orang Menggunakan Machine', '2026-11-30 17:28:25', '2026-12-02 14:08:23'),
(11, 3, 1, '2026-12-02 15:31:41', '2026-12-02 16:16:41', '2026-12-02 15:31:46', 'completed', 3, NULL, '2026-12-02 15:31:41', '2026-12-02 15:31:46'),
(12, 8, 2, '2026-12-02 15:35:22', '2026-12-02 16:20:22', '2026-12-02 15:36:38', 'force_ended', 1, 'KK', '2026-12-02 15:35:22', '2026-12-02 15:36:38'),
(13, 4, 1, '2026-12-07 00:33:58', '2026-12-07 01:18:58', '2026-12-07 00:34:43', 'completed', 4, NULL, '2026-12-07 00:33:58', '2026-12-07 00:34:43'),
(14, 4, 1, '2026-12-07 00:37:43', '2026-12-07 01:22:43', NULL, 'expired', NULL, NULL, '2026-12-07 00:37:43', '2026-12-07 17:00:19'),
(15, 10, 2, '2026-12-07 17:11:31', '2026-12-07 17:56:31', '2026-12-07 17:11:33', 'completed', 10, NULL, '2026-12-07 17:11:31', '2026-12-07 17:11:33'),
(16, 10, 6, '2026-12-08 18:15:38', '2026-12-08 19:00:38', '2026-12-08 18:16:32', 'completed', 10, NULL, '2026-12-08 18:15:38', '2026-12-08 18:16:32'),
(17, 10, 2, '2026-12-08 18:16:35', '2026-12-08 19:01:35', '2026-12-08 18:16:39', 'completed', 10, NULL, '2026-12-08 18:16:35', '2026-12-08 18:16:39'),
(18, 10, 2, '2026-12-08 18:16:43', '2026-12-08 19:01:43', '2026-12-08 20:19:59', 'completed', 10, NULL, '2026-12-08 18:16:43', '2026-12-08 20:19:59'),
(19, 3, 3, '2026-12-08 20:14:34', '2026-12-08 20:59:34', '2026-12-08 20:14:44', 'completed', 3, NULL, '2026-12-08 20:14:34', '2026-12-08 20:14:44'),
(20, 3, 3, '2026-12-08 20:19:18', '2026-12-08 21:04:18', '2026-12-08 20:19:23', 'completed', 3, NULL, '2026-12-08 20:19:18', '2026-12-08 20:19:23'),
(21, 10, 2, '2026-12-08 20:25:12', '2026-12-08 21:10:12', '2026-12-08 20:25:21', 'completed', 10, NULL, '2026-12-08 20:25:12', '2026-12-08 20:25:21'),
(22, 10, 2, '2026-12-08 22:07:19', '2026-12-08 22:52:19', '2026-12-08 22:07:23', 'completed', 10, NULL, '2026-12-08 22:07:19', '2026-12-08 22:07:23'),
(23, 10, 2, '2026-12-08 23:10:37', '2026-12-08 23:55:37', '2026-12-09 00:20:17', 'completed', 10, NULL, '2026-12-08 23:10:37', '2026-12-09 00:20:17');

-- --------------------------------------------------------

--
-- Table structure for table `machine`
--

CREATE TABLE `machine` (
  `machine_id` int(10) UNSIGNED NOT NULL,
  `machine_label` varchar(100) NOT NULL,
  `machine_status` enum('available','out_of_order','maintenance') NOT NULL DEFAULT 'available',
  `machine_create` datetime NOT NULL DEFAULT current_timestamp(),
  `machine_update` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `machine_delete` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `machine`
--

INSERT INTO `machine` (`machine_id`, `machine_label`, `machine_status`, `machine_create`, `machine_update`, `machine_delete`) VALUES
(1, 'Machine 1', 'available', '2026-11-28 04:09:04', '2026-12-02 16:05:56', NULL),
(2, 'Machine 2', 'available', '2026-11-28 04:09:04', '2026-12-02 16:06:00', NULL),
(3, 'Machine 3', 'available', '2026-11-28 04:09:04', '2026-12-02 16:06:05', NULL),
(4, 'Machine 4', 'available', '2026-11-28 04:09:04', '2026-12-02 16:06:10', NULL),
(5, 'Machine 5', 'available', '2026-11-28 04:09:04', '2026-12-02 16:06:15', NULL),
(6, 'Machine 6', 'available', '2026-11-28 04:09:04', '2026-12-02 16:06:20', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `user_fullname` varchar(150) NOT NULL,
  `user_email` varchar(254) NOT NULL,
  `user_pass` varchar(255) NOT NULL,
  `user_role` enum('student','admin') NOT NULL DEFAULT 'student',
  `user_create` datetime NOT NULL DEFAULT current_timestamp(),
  `user_update` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`user_id`, `user_fullname`, `user_email`, `user_pass`, `user_role`, `user_create`, `user_update`) VALUES
(1, 'Demo Admin', 'admin@example.com', '$2y$10$x9W670IBaSCJw4k4qeighO4vX.R6ZTqjs9Xkvv8Pd0DKxH/wp6Rg6', 'admin', '2026-11-28 04:09:04', '2026-11-28 13:52:05'),
(2, 'Demo Student 1', 'student1@example.com', '$2y$10$SvLgTLoXiqIkVvUGz6IQYOyyvKm1uAzxEfRUs5WOygFXgu7IlMZI2', 'student', '2026-11-28 04:09:04', '2026-11-28 13:52:05'),
(3, 'Demo Student 2', 'student2@example.com', '$2y$10$c.HVdk/B8frVWTjHOKUhguOf4/kKZuBr8hhvuWV/HzluODHJjNizm', 'student', '2026-11-28 04:09:04', '2026-11-28 13:52:05'),
(4, 'chocopie', 'choco@example.com', '$2y$12$GRAn8EcKL9XYYGjG6MtT4eSLrvTvrT9TF5yYTKeiJfmWXC/I2qHSS', 'student', '2026-11-30 16:24:08', '2026-11-30 16:24:08'),
(5, 'MUHAMAD IZZUDDIN HAZIQ BIN MUSA@HUSIN', 'iejuee@gmail.com', '$2y$12$r6.HgA38felYct98FmszVuCyjMW3M3ilLMjdBQx7AuG85fX.cR.lK', 'student', '2026-11-30 17:20:55', '2026-11-30 17:20:55'),
(6, 'nasrullah', 'student3@example.my', '$2y$12$vlv3jPFzhgImh8cvrGaiIuF1wrXChiDb3A5LgZwxPmV5idrdg3oha', 'student', '2026-11-30 17:25:11', '2026-11-30 17:25:11'),
(7, 'StudentTest4', 'student4@example.my', '$2y$12$pEvvTVI7HZC73HZIDOOxQO.cNhTbJFc5zLlUeWozQLwyfIBDftp.u', 'student', '2026-11-30 17:28:03', '2026-11-30 17:28:03'),
(8, 'syahida', 'kokoci@gmail.com', '$2y$12$DzqCs5By1ZtSNNtRwZ03hOJPPBpRKtexxmCsPEzAgfE7h8Ruw8vqe', 'student', '2026-12-02 15:34:47', '2026-12-02 15:34:47'),
(9, 'IZZUDDIN TEST', 'iejueetest@gmail.com', '$2y$12$wapbAWhemyniP2ubVN26tOY00RG/25niGbvzeb4fqB18mO0kzA3v2', 'student', '2026-12-02 16:04:37', '2026-12-02 16:04:37'),
(10, 'Mirul', 'Mirul666@gmail.com', '$2y$12$2s2H3e/HgPEpSsWt2F5IWu3B1Am/x2dRsNljSpuFs.LIEdO91pW6a', 'student', '2026-12-07 17:00:02', '2026-12-07 17:00:02');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `issue`
--
ALTER TABLE `issue`
  ADD PRIMARY KEY (`issue_id`),
  ADD KEY `idx_issue_machine` (`issue_machine_id`),
  ADD KEY `idx_issue_session` (`issue_session_id`),
  ADD KEY `idx_issue_user` (`issue_user_id`),
  ADD KEY `idx_issue_type` (`issue_type`),
  ADD KEY `idx_issue_status` (`issue_status`),
  ADD KEY `idx_issue_resolved_by` (`issue_resolved_by_user_id`);

--
-- Indexes for table `laundry`
--
ALTER TABLE `laundry`
  ADD PRIMARY KEY (`laundry_id`),
  ADD UNIQUE KEY `uq_laundry_machine_active` (`laundry_machine_id`,`laundry_active_marker`),
  ADD KEY `idx_laundry_user` (`laundry_user_id`),
  ADD KEY `idx_laundry_status` (`laundry_status`),
  ADD KEY `idx_laundry_ended_by` (`laundry_ended_by_user_id`);

--
-- Indexes for table `machine`
--
ALTER TABLE `machine`
  ADD PRIMARY KEY (`machine_id`),
  ADD UNIQUE KEY `uq_machine_label` (`machine_label`),
  ADD KEY `idx_machine_status` (`machine_status`),
  ADD KEY `idx_machine_delete` (`machine_delete`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `uq_user_email` (`user_email`),
  ADD KEY `idx_user_role` (`user_role`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `issue`
--
ALTER TABLE `issue`
  MODIFY `issue_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `laundry`
--
ALTER TABLE `laundry`
  MODIFY `laundry_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `machine`
--
ALTER TABLE `machine`
  MODIFY `machine_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `user_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `issue`
--
ALTER TABLE `issue`
  ADD CONSTRAINT `fk_issue_machine` FOREIGN KEY (`issue_machine_id`) REFERENCES `machine` (`machine_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_issue_resolved_by` FOREIGN KEY (`issue_resolved_by_user_id`) REFERENCES `user` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_issue_session` FOREIGN KEY (`issue_session_id`) REFERENCES `laundry` (`laundry_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_issue_user` FOREIGN KEY (`issue_user_id`) REFERENCES `user` (`user_id`) ON UPDATE CASCADE;

--
-- Constraints for table `laundry`
--
ALTER TABLE `laundry`
  ADD CONSTRAINT `fk_laundry_ended_by` FOREIGN KEY (`laundry_ended_by_user_id`) REFERENCES `user` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_laundry_machine` FOREIGN KEY (`laundry_machine_id`) REFERENCES `machine` (`machine_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_laundry_user` FOREIGN KEY (`laundry_user_id`) REFERENCES `user` (`user_id`) ON UPDATE CASCADE;
SET FOREIGN_KEY_CHECKS=1;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
