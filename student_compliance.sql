-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3307
-- Generation Time: Dec 20, 2026 at 03:54 AM
-- Server version: 10.11.19-MariaDB
-- PHP Version: 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `student_compliance`
--

-- --------------------------------------------------------

--
-- Table structure for table `compliance_types`
--

CREATE TABLE `compliance_types` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `classification` enum('Minor','Intermediate','Major') NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `compliance_types`
--

INSERT INTO `compliance_types` (`id`, `name`, `classification`, `is_active`) VALUES
(1, 'Not Wearing ID', 'Minor', 1),
(2, 'Improper Uniform', 'Minor', 1),
(3, 'Tardiness', 'Minor', 1),
(4, 'Using Phone in Class', 'Intermediate', 1),
(5, 'Cutting Classes', 'Intermediate', 1),
(6, 'Cheating on an Exam', 'Major', 1),
(7, 'Vandalism', 'Major', 1),
(8, 'Bullying', 'Intermediate', 1);

-- --------------------------------------------------------

--
-- Table structure for table `evidence`
--

CREATE TABLE `evidence` (
  `id` int(11) NOT NULL,
  `record_id` int(11) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `saved_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `evidence`
--

INSERT INTO `evidence` (`id`, `record_id`, `original_name`, `saved_name`) VALUES
(1, 13, 'lr.jpg', 'd7bb7500edc7e66f.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `records`
--

CREATE TABLE `records` (
  `id` int(11) NOT NULL,
  `student_id` varchar(20) NOT NULL,
  `type_id` int(11) NOT NULL,
  `incident_date` date NOT NULL,
  `details` text DEFAULT NULL,
  `reported_by` varchar(50) NOT NULL,
  `status` enum('Active','Voided','Resolved') NOT NULL DEFAULT 'Active',
  `resolved_at` datetime DEFAULT NULL,
  `voided_at` datetime DEFAULT NULL,
  `resolution_note` text DEFAULT NULL,
  `reopened_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `records`
--

INSERT INTO `records` (`id`, `student_id`, `type_id`, `incident_date`, `details`, `reported_by`, `status`, `resolved_at`, `voided_at`, `resolution_note`, `reopened_at`) VALUES
(1, '2023-00142', 1, '2026-11-26', 'Entered the campus without an ID.', 'Rules Committee', 'Active', NULL, NULL, NULL, NULL),
(2, '2022-01877', 4, '2026-11-26', 'Used a phone during a lecture after a warning.', 'SAO', 'Active', NULL, NULL, NULL, NULL),
(3, '2024-00311', 2, '2026-11-25', 'Wore non-uniform pants.', 'Rules Committee', 'Active', NULL, NULL, NULL, NULL),
(4, '2021-00958', 6, '2026-11-25', 'Caught copying answers during the midterm exam.', 'SAO', 'Active', NULL, NULL, NULL, NULL),
(5, '2023-00577', 3, '2026-11-24', 'Arrived 20 minutes late.', 'Rules Committee', 'Resolved', '2026-12-20 10:44:25', NULL, NULL, NULL),
(6, '2022-00690', 5, '2026-11-24', 'Absent from the afternoon class without an excuse.', 'SAO', 'Active', NULL, NULL, NULL, NULL),
(7, '2024-00045', 1, '2026-11-21', 'Did not bring an ID.', 'Rules Committee', 'Active', NULL, NULL, NULL, NULL),
(8, '2023-01203', 7, '2026-11-21', 'Wrote on a classroom wall.', 'SAO', 'Active', NULL, NULL, NULL, NULL),
(9, '2023-00142', 3, '2026-11-18', 'Late for the first class.', 'Rules Committee', 'Resolved', '2026-12-20 10:44:35', NULL, NULL, NULL),
(10, '2022-01877', 5, '2026-11-12', 'Left campus during class hours.', 'SAO', 'Active', NULL, NULL, NULL, NULL),
(11, '2024-00311', 3, '2026-11-10', 'Entered by mistake; voided.', 'Rules Committee', 'Voided', NULL, NULL, NULL, NULL),
(12, '2023-00577', 4, '2026-12-12', 'gg', 'Rules Committee', 'Active', NULL, NULL, NULL, NULL),
(13, '2023-00577', 2, '2026-12-12', 'N/A', 'Rules Committee', 'Resolved', '2026-12-12 21:18:38', NULL, NULL, NULL),
(14, '2021-00958', 2, '2026-12-12', '', 'SAO', 'Active', NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `student_id` varchar(20) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `middle_name` varchar(50) NOT NULL DEFAULT '',
  `last_name` varchar(50) NOT NULL,
  `course` varchar(50) NOT NULL,
  `year_level` tinyint(4) NOT NULL,
  `block` tinyint(4) NOT NULL,
  `email` varchar(100) NOT NULL,
  `removed_at` datetime DEFAULT NULL,
  `removal_reason` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`student_id`, `first_name`, `middle_name`, `last_name`, `course`, `year_level`, `block`, `email`, `removed_at`, `removal_reason`) VALUES
('2021-00958', 'Joshua', '', 'Garcia', 'BSIT', 4, 3, 'joshua.garcia@goldenlink.ph', NULL, NULL),
('2022-00690', 'Miguel', '', 'Torres', 'BSEd', 4, 1, 'miguel.torres@goldenlink.ph', NULL, NULL),
('2022-01877', 'Daniel', '', 'Cruz', 'BSBA', 4, 2, 'daniel.cruz@goldenlink.ph', NULL, NULL),
('2023-00142', 'Angelica', '', 'Reyes', 'BSIT', 3, 1, 'angelica.reyes@goldenlink.ph', NULL, NULL),
('2023-00577', 'Katrina', '', 'Aquino', 'BSBA', 3, 2, 'katrina.aquino@goldenlink.ph', NULL, NULL),
('2023-01203', 'Paolo', '', 'Navarro', 'BSBA', 3, 3, 'paolo.navarro@goldenlink.ph', NULL, NULL),
('2024-00045', 'Sofia', '', 'Ramos', 'BSIT', 2, 2, 'sofia.ramos@goldenlink.ph', NULL, NULL),
('2024-00311', 'Bianca', '', 'Lim', 'BSEd', 2, 1, 'bianca.lim@goldenlink.ph', NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `compliance_types`
--
ALTER TABLE `compliance_types`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `evidence`
--
ALTER TABLE `evidence`
  ADD PRIMARY KEY (`id`),
  ADD KEY `record_id` (`record_id`);

--
-- Indexes for table `records`
--
ALTER TABLE `records`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `type_id` (`type_id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`student_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `compliance_types`
--
ALTER TABLE `compliance_types`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `evidence`
--
ALTER TABLE `evidence`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `records`
--
ALTER TABLE `records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `evidence`
--
ALTER TABLE `evidence`
  ADD CONSTRAINT `evidence_ibfk_1` FOREIGN KEY (`record_id`) REFERENCES `records` (`id`);

--
-- Constraints for table `records`
--
ALTER TABLE `records`
  ADD CONSTRAINT `records_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`),
  ADD CONSTRAINT `records_ibfk_2` FOREIGN KEY (`type_id`) REFERENCES `compliance_types` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
