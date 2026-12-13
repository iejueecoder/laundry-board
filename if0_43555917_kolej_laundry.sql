-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Generation Time: Dec 13, 2026 at 09:35 AM
-- Server version: 11.8.10-MariaDB
-- PHP Version: 8.4.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: kolej_laundry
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
  MODIFY `issue_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `laundry`
--
ALTER TABLE `laundry`
  MODIFY `laundry_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `machine`
--
ALTER TABLE `machine`
  MODIFY `machine_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `user_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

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
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

-- Six fictional demonstration machines; no original account or session data.
INSERT INTO `machine` (`machine_label`, `machine_status`) VALUES
('Machine 1','available'),
('Machine 2','available'),
('Machine 3','available'),
('Machine 4','available'),
('Machine 5','available'),
('Machine 6','available');
