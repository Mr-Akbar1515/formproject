-- SQL Dump for QC Form System
-- version 1.0
-- https://www.Jules.com
--
-- Host: 127.0.0.1
-- Generation Time: Aug 21, 2025 at 01:05 AM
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
-- Database: `qcform_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `app_settings`
--

CREATE TABLE `app_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(255) NOT NULL,
  `setting_value` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `app_settings`
--

INSERT INTO `app_settings` (`setting_key`, `setting_value`) VALUES
('company_name', 'PT. Quality Control Indonesia'),
('company_logo', 'assets/images/default_logo.png'),
('report_title', 'Quality Control Inspection Report');

-- --------------------------------------------------------

--
-- Table structure for table `form_checklist_items`
--

CREATE TABLE `form_checklist_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `item_title` varchar(255) NOT NULL,
  `display_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `form_checklist_items`
--

INSERT INTO `form_checklist_items` (`item_title`, `display_order`, `is_active`) VALUES
('Setting Out & Leveling', 1, 1),
('Excavation / Trimming', 2, 1),
('Lean Concrete / Screed', 3, 1),
('Formwork', 4, 1),
('Reinforcement', 5, 1),
('Embedded Items', 6, 1),
('Concrete', 7, 1),
('Curing', 8, 1),
('Finishing', 9, 1);

-- --------------------------------------------------------

--
-- Table structure for table `inspections`
--

CREATE TABLE `inspections` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `report_id` varchar(100) NOT NULL,
  `inspection_date` date NOT NULL,
  `project_name` varchar(255) NOT NULL,
  `location` varchar(255) NOT NULL,
  `inspector_id` int(11) NOT NULL,
  `supervisor_id` int(11) NOT NULL,
  `contractor_name` varchar(255) NOT NULL,
  `subcontractor_name` varchar(255) DEFAULT NULL,
  `project_no` varchar(100) DEFAULT NULL,
  `drawing_no` varchar(100) DEFAULT NULL,
  `weather` varchar(100) DEFAULT NULL,
  `work_description` text DEFAULT NULL,
  `area_change_status` varchar(50) DEFAULT NULL,
  `area_change_description` text DEFAULT NULL,
  `geotex_status` varchar(50) DEFAULT NULL,
  `geotex_description` text DEFAULT NULL,
  `extra_details_description` text DEFAULT NULL,
  `inspector_signature` varchar(255) DEFAULT NULL,
  `supervisor_signature` varchar(255) DEFAULT NULL,
  `contractor_signature` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `report_id` (`report_id`),
  KEY `inspector_id` (`inspector_id`),
  KEY `supervisor_id` (`supervisor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inspection_areas`
--

CREATE TABLE `inspection_areas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `inspection_id` int(11) NOT NULL,
  `area_name` varchar(255) NOT NULL,
  `area_status` varchar(50) NOT NULL,
  `area_photo` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `inspection_id` (`inspection_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inspection_checklist_items`
--

CREATE TABLE `inspection_checklist_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `inspection_id` int(11) NOT NULL,
  `checklist_item_id` int(11) NOT NULL,
  `item_status` varchar(50) NOT NULL,
  `item_photo` varchar(255) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `inspection_id` (`inspection_id`),
  KEY `checklist_item_id` (`checklist_item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inspection_files`
--

CREATE TABLE `inspection_files` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `inspection_id` int(11) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_type` varchar(100) NOT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `inspection_id` (`inspection_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('inspector','supervisor','admin') NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`full_name`, `username`, `password`, `role`, `is_active`) VALUES
('Admin User', 'admin', 'password123', 'admin', 1),
('Inspector John', 'inspector_john', 'password123', 'inspector', 1),
('Supervisor Jane', 'supervisor_jane', 'password123', 'supervisor', 1);

--
-- Constraints for dumped tables
--

--
-- Constraints for table `inspections`
--
ALTER TABLE `inspections`
  ADD CONSTRAINT `inspections_ibfk_1` FOREIGN KEY (`inspector_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `inspections_ibfk_2` FOREIGN KEY (`supervisor_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `inspection_areas`
--
ALTER TABLE `inspection_areas`
  ADD CONSTRAINT `inspection_areas_ibfk_1` FOREIGN KEY (`inspection_id`) REFERENCES `inspections` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `inspection_checklist_items`
--
ALTER TABLE `inspection_checklist_items`
  ADD CONSTRAINT `inspection_checklist_items_ibfk_1` FOREIGN KEY (`inspection_id`) REFERENCES `inspections` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `inspection_checklist_items_ibfk_2` FOREIGN KEY (`checklist_item_id`) REFERENCES `form_checklist_items` (`id`);

--
-- Constraints for table `inspection_files`
--
ALTER TABLE `inspection_files`
  ADD CONSTRAINT `inspection_files_ibfk_1` FOREIGN KEY (`inspection_id`) REFERENCES `inspections` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
