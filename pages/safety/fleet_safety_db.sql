-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 26, 2025 at 09:56 PM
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
-- Database: `fleet_safety_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `claims`
--

CREATE TABLE `claims` (
  `id` int(11) NOT NULL,
  `driver_id` int(11) NOT NULL,
  `incident_date` date NOT NULL,
  `incident_time` time NOT NULL,
  `location` varchar(255) NOT NULL,
  `claim_type` varchar(50) NOT NULL,
  `claim_amount` decimal(10,2) NOT NULL,
  `vehicle_id` int(11) NOT NULL,
  `insurance_provider` varchar(50) NOT NULL,
  `policy_number` varchar(50) NOT NULL,
  `deductible` decimal(10,2) NOT NULL,
  `police_report` varchar(100) DEFAULT NULL,
  `parties_involved` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `witnesses` text DEFAULT NULL,
  `evidence_files` text DEFAULT NULL,
  `dashcam_footage` varchar(255) DEFAULT NULL,
  `status` enum('submitted','reviewed','filed','in_progress','settled','rejected') DEFAULT 'submitted',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `claim_number` varchar(100) DEFAULT NULL,
  `notes` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `claims`
--

INSERT INTO `claims` (`id`, `driver_id`, `incident_date`, `incident_time`, `location`, `claim_type`, `claim_amount`, `vehicle_id`, `insurance_provider`, `policy_number`, `deductible`, `police_report`, `parties_involved`, `description`, `witnesses`, `evidence_files`, `dashcam_footage`, `status`, `created_at`, `updated_at`, `claim_number`, `notes`) VALUES
(1, 26, '2025-06-24', '15:06:00', 'Silway 8, Polomolok, South Cotabato, Philippines', 'theft', 233.00, 1, 'allstate', '09125455654', 22.00, '', 'qeqwe', 'eqwe', 'weq', '[\"evidence_685af7591bca6.mp4\"]', '', 'settled', '2025-06-24 19:07:05', '2025-06-25 03:43:34', 'asd', 'ss\n[Adjuster] asdsad'),
(3, 25, '2025-06-23', '16:20:00', 'General Santos City, South Cotabato, Philippines', 'vandalism', 100.00, 3, 'geico', '123154', 50.00, '', 'dasdsad', 'dasda', '', '[\"evidence_685b08a43db00.png\"]', NULL, 'rejected', '2025-06-24 20:20:52', '2025-06-26 18:31:44', '1554', '\n[Adjuster] ll'),
(6, 28, '2025-06-26', '15:15:00', 'Rubber, Polomolok, South Cotabato, Philippines', 'theft', 120.00, 1, 'allstate', '45654', 20.00, '', 'sample', 'TEST', '', '[\"evidence_685d642e81814.png\"]', NULL, 'submitted', '2025-06-26 15:15:58', '2025-06-26 15:16:24', '', ''),
(7, 25, '2025-06-17', '01:48:00', 'Rubber, Polomolok, South Cotabato, Philippines', 'Accident', 300.00, 2, 'progressive', '123', 250.00, '', 'TTEST', 'TEST', '', '[\"evidence_685d87bb069ba.png\"]', NULL, 'in_progress', '2025-06-26 17:47:39', '2025-06-26 18:14:04', '123', '\n[Adjuster] TST');

-- --------------------------------------------------------

--
-- Table structure for table `claim_filings`
--

CREATE TABLE `claim_filings` (
  `id` int(11) NOT NULL,
  `claim_id` int(11) NOT NULL,
  `insurance_provider` varchar(50) NOT NULL,
  `insurance_claim_number` varchar(100) DEFAULT NULL,
  `adjuster_messages` text DEFAULT NULL,
  `claims_sent` varchar(255) DEFAULT NULL,
  `filed_by` varchar(100) DEFAULT NULL,
  `filed_at` datetime DEFAULT current_timestamp(),
  `status` enum('Filed','Failed') DEFAULT 'Filed',
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `claim_filings`
--

INSERT INTO `claim_filings` (`id`, `claim_id`, `insurance_provider`, `insurance_claim_number`, `adjuster_messages`, `claims_sent`, `filed_by`, `filed_at`, `status`, `notes`) VALUES
(2, 3, 'geico', '1554', 'll', 'claimfile_685b6da0978d3.docx', NULL, '2025-06-25 11:31:44', 'Filed', '\n[Adjuster] ll'),
(3, 7, 'progressive', '123', 'TST', 'claimfile_685d8a09909d0.docx', NULL, '2025-06-27 01:57:29', 'Filed', '\n[Adjuster] TST');

-- --------------------------------------------------------

--
-- Table structure for table `daily_monitoring`
--

CREATE TABLE `daily_monitoring` (
  `id` int(11) NOT NULL,
  `driver_id` int(11) DEFAULT NULL,
  `shift` enum('AM','PM') NOT NULL,
  `review_date` date NOT NULL,
  `review_time` time NOT NULL,
  `eld_reviewed` tinyint(1) DEFAULT 0,
  `dashcam_reviewed` tinyint(1) DEFAULT 0,
  `alerts_reviewed` tinyint(1) DEFAULT 0,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `daily_monitoring`
--

INSERT INTO `daily_monitoring` (`id`, `driver_id`, `shift`, `review_date`, `review_time`, `eld_reviewed`, `dashcam_reviewed`, `alerts_reviewed`, `notes`, `created_at`, `updated_at`) VALUES
(29, 2, 'AM', '2025-06-26', '23:03:00', 1, 1, 1, 'tesy', '2025-06-26 15:03:32', '2025-06-26 15:03:50');

-- --------------------------------------------------------

--
-- Table structure for table `document_requests`
--

CREATE TABLE `document_requests` (
  `id` int(11) NOT NULL,
  `application_id` int(11) NOT NULL,
  `request_cdl` tinyint(1) DEFAULT 0,
  `request_medical` tinyint(1) DEFAULT 0,
  `request_resume` tinyint(1) DEFAULT 0,
  `request_background` tinyint(1) DEFAULT 0,
  `request_message` text DEFAULT NULL,
  `due_date` date NOT NULL,
  `status` enum('Pending','Sent','Received','Overdue') DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dqf_management`
--

CREATE TABLE `dqf_management` (
  `id` int(11) NOT NULL,
  `application_id` int(11) DEFAULT NULL,
  `driver_id` int(11) DEFAULT NULL,
  `cdl_status` enum('Valid','Expired','Suspended') DEFAULT 'Valid',
  `cdl_expiry_date` date DEFAULT NULL,
  `medical_cert_status` enum('Valid','Expired','Missing') DEFAULT 'Valid',
  `medical_cert_expiry` date DEFAULT NULL,
  `drug_test_status` enum('Current','Expired','Pending') DEFAULT 'Pending',
  `drug_test_date` date DEFAULT NULL,
  `background_check_status` enum('Complete','Pending','Failed') DEFAULT 'Pending',
  `background_check_date` date DEFAULT NULL,
  `annual_review_status` enum('Current','Due','Overdue') DEFAULT 'Due',
  `annual_review_date` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dqf_management`
--

INSERT INTO `dqf_management` (`id`, `application_id`, `driver_id`, `cdl_status`, `cdl_expiry_date`, `medical_cert_status`, `medical_cert_expiry`, `drug_test_status`, `drug_test_date`, `background_check_status`, `background_check_date`, `annual_review_status`, `annual_review_date`, `notes`, `created_at`, `updated_at`) VALUES
(4, 16, NULL, 'Valid', '2029-01-30', 'Valid', '2025-07-12', 'Current', NULL, 'Complete', NULL, 'Current', NULL, 'YES', '2025-06-24 04:59:35', '2025-06-24 08:30:57'),
(5, 13, NULL, 'Valid', NULL, 'Valid', NULL, 'Pending', NULL, 'Pending', NULL, 'Due', NULL, NULL, '2025-06-24 04:59:38', '2025-06-24 04:59:38'),
(6, 25, NULL, 'Valid', '2029-09-18', 'Valid', '2025-07-24', 'Current', NULL, 'Complete', NULL, 'Current', NULL, 'yes', '2025-06-24 19:34:31', '2025-06-24 19:37:03'),
(7, 28, NULL, 'Valid', NULL, 'Valid', NULL, 'Pending', NULL, 'Pending', NULL, 'Due', NULL, NULL, '2025-06-26 15:10:56', '2025-06-26 15:10:56'),
(8, 36, NULL, 'Valid', '2025-07-11', 'Valid', '2025-07-01', 'Current', NULL, 'Complete', NULL, 'Current', NULL, 'TEST', '2025-06-26 17:22:11', '2025-06-26 17:25:35'),
(9, 34, NULL, 'Valid', NULL, 'Valid', NULL, 'Pending', NULL, 'Pending', NULL, 'Due', NULL, NULL, '2025-06-26 17:43:33', '2025-06-26 17:43:33');

-- --------------------------------------------------------

--
-- Table structure for table `drivers`
--

CREATE TABLE `drivers` (
  `id` int(11) NOT NULL,
  `driver_number` varchar(20) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `license_number` varchar(50) DEFAULT NULL,
  `license_expiry` date DEFAULT NULL,
  `hire_date` date DEFAULT NULL,
  `status` enum('active','inactive','suspended') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `drivers`
--

INSERT INTO `drivers` (`id`, `driver_number`, `first_name`, `last_name`, `email`, `phone`, `license_number`, `license_expiry`, `hire_date`, `status`, `created_at`, `updated_at`) VALUES
(1, '001', 'John', 'Doe', 'john.doe@company.com', '555-0101', 'CDL123456', '2025-12-31', '2023-01-15', 'active', '2025-06-21 02:35:00', '2025-06-21 02:35:00'),
(2, '002', 'Jane', 'Smith', 'jane.smith@company.com', '555-0102', 'CDL789012', '2025-06-30', '2023-03-20', 'active', '2025-06-21 02:35:00', '2025-06-21 02:35:00'),
(3, '003', 'Mike', 'Johnson', 'mike.johnson@company.com', '555-0103', 'CDL345678', '2024-09-15', '2023-02-10', 'active', '2025-06-21 02:35:00', '2025-06-21 02:35:00'),
(4, '004', 'Sarah', 'Williams', 'sarah.williams@company.com', '555-0104', 'CDL901234', '2025-03-22', '2023-04-05', 'active', '2025-06-21 02:35:00', '2025-06-21 02:35:00'),
(27, '', 'Teodolfo', 'Hernane', 'boyslurp258@gmail.com', '09123233456', 'M1-25452-252', '2025-07-18', '2025-06-24', 'active', '2025-06-24 04:56:17', '2025-06-24 04:56:17');

-- --------------------------------------------------------

--
-- Table structure for table `driver_applications`
--

CREATE TABLE `driver_applications` (
  `id` int(11) NOT NULL,
  `application_number` varchar(20) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `date_of_birth` date NOT NULL,
  `cdl_number` varchar(50) NOT NULL,
  `cdl_state` varchar(2) NOT NULL,
  `cdl_class` enum('A','B','C') NOT NULL,
  `medical_expiry` date NOT NULL,
  `cdl_expiry` date DEFAULT NULL,
  `cdl_copy_file` varchar(255) DEFAULT NULL,
  `medical_cert_file` varchar(255) DEFAULT NULL,
  `resume_file` varchar(255) DEFAULT NULL,
  `consent_background` tinyint(1) DEFAULT 0,
  `consent_drug_test` tinyint(1) DEFAULT 0,
  `consent_terms` tinyint(1) DEFAULT 0,
  `consent_accurate` tinyint(1) DEFAULT 0,
  `status` enum('Pending','Under Review','Interviewed','Road Test Scheduled','Road Test Completed','Approved','Rejected','Hired') DEFAULT 'Pending',
  `hired_at` datetime DEFAULT NULL,
  `application_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `clearinghouse_file` varchar(255) DEFAULT NULL,
  `drug_alcohol_file` varchar(255) DEFAULT NULL,
  `employer_responses_file` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `driver_applications`
--

INSERT INTO `driver_applications` (`id`, `application_number`, `first_name`, `last_name`, `email`, `phone`, `date_of_birth`, `cdl_number`, `cdl_state`, `cdl_class`, `medical_expiry`, `cdl_expiry`, `cdl_copy_file`, `medical_cert_file`, `resume_file`, `consent_background`, `consent_drug_test`, `consent_terms`, `consent_accurate`, `status`, `hired_at`, `application_date`, `notes`, `created_at`, `updated_at`, `clearinghouse_file`, `drug_alcohol_file`, `employer_responses_file`) VALUES
(25, 'APP-202506-001', 'Teodolfo', 'Hernane', 'boyslurp258@gmail.com', '091232334347', '1997-05-18', 'M1-25452-252', 'AL', 'A', '2025-07-24', '2029-09-18', 'uploads/applications/cdl_1750761117_685a7e9d81f58.jpg', 'uploads/applications/medical_1750761117_685a7e9d8235e.jpg', 'uploads/applications/resume_1750761117_685a7e9d826f0.docx', 1, 1, 1, 1, 'Hired', '2025-06-25 04:16:24', '2025-06-24 10:31:57', 'Application approved by admin', '2025-06-24 10:31:57', '2025-06-24 20:16:24', NULL, NULL, NULL),
(26, 'APP-202506-002', 'Charmel', 'Villamor', 'charmel@assetscorp.us', '09123233452', '1999-10-12', 'M1-25452-251', 'AK', 'B', '2025-07-24', '2026-10-24', 'uploads/applications/cdl_1750761231_685a7f0fa89c1.jpg', 'uploads/applications/medical_1750761231_685a7f0fa8f56.jpg', 'uploads/applications/resume_1750761231_685a7f0fa947b.docx', 1, 1, 1, 1, 'Road Test Completed', '2025-06-24 18:46:04', '2025-06-24 10:33:51', 'Application submitted successfully', '2025-06-24 10:33:51', '2025-06-26 15:12:20', NULL, NULL, NULL),
(28, 'APP-202506-003', 'Klien', 'Gumapac', 'Kyan@gmail.com', '09123233456', '1999-03-10', 'M1-25452-255223', 'AR', 'A', '2025-07-18', '2028-03-10', 'uploads/applications/cdl_1750950644_685d62f4075d9.jpg', 'uploads/applications/medical_1750950644_685d62f40790d.jpg', 'uploads/applications/resume_1750950644_685d62f407c45.docx', 1, 1, 1, 1, 'Hired', '2025-06-26 23:13:23', '2025-06-26 15:10:44', 'Application approved by admin', '2025-06-26 15:10:44', '2025-06-26 15:13:23', NULL, NULL, NULL),
(31, 'APP-202506-004', 'John', 'Doe', 'sure@gmail.com', '09123233452', '2025-06-27', 'M1-25452-251', 'AR', 'B', '2025-07-04', '2028-06-13', 'uploads/applications/cdl_1750953441_685d6de1c5878.png', 'uploads/applications/medical_1750953441_685d6de1c5a5f.jpg', 'uploads/applications/resume_1750953441_685d6de1c5c24.docx', 1, 1, 1, 1, 'Pending', NULL, '2025-06-26 15:57:21', 'Application submitted successfully', '2025-06-26 15:57:21', '2025-06-26 16:03:12', 'uploads/applications/clearinghouse_1750953792_685d6f407fb27.docx', NULL, NULL),
(32, 'APP-202506-005', 'John', 'Villamor', 'admin@gmail.com', '09123233456', '1989-06-08', 'M1-25452-255', 'AZ', 'B', '2025-07-02', '2026-05-04', 'uploads/applications/cdl_1750953921_685d6fc120f90.jpg', 'uploads/applications/medical_1750953921_685d6fc121191.png', 'uploads/applications/resume_1750953921_685d6fc121388.docx', 1, 1, 1, 1, 'Under Review', NULL, '2025-06-26 16:05:21', 'Application submitted successfully', '2025-06-26 16:05:21', '2025-06-26 17:44:21', 'uploads/applications/clearinghouse_1750953945_685d6fd965534.docx', NULL, 'uploads/applications/employer_responses_1750954929_685d73b175c93.docx'),
(33, 'APP-202506-006', 'Charmel', 'Doe', 'johns@gmail.com', '09123233452', '1994-03-03', 'M1-25452-251', 'AZ', 'C', '2025-07-11', '2025-07-11', 'uploads/applications/cdl_1750955280_685d7510bdaee.png', 'uploads/applications/medical_1750955280_685d7510be053.jpg', 'uploads/applications/resume_1750955280_685d7510c0e37.docx', 1, 1, 1, 1, 'Interviewed', NULL, '2025-06-26 16:28:00', 'Application submitted successfully', '2025-06-26 16:28:00', '2025-06-26 17:20:46', NULL, 'uploads/applications/drug_alcohol_1750955441_685d75b1b79b6.docx', NULL),
(34, 'APP-202506-007', 'Charmel', 'sadsad', 'asd2@gmail.com', '2423424234', '1985-02-28', 'M1-25452-251', 'CA', 'B', '2026-08-13', '2025-07-12', 'uploads/applications/cdl_1750956749_685d7acdecc28.jpg', 'uploads/applications/medical_1750956749_685d7acdece98.jpg', 'uploads/applications/resume_1750956750_685d7ace0ec68.docx', 1, 1, 1, 1, 'Approved', NULL, '2025-06-26 16:52:30', 'Application approved by admin', '2025-06-26 16:52:30', '2025-06-26 17:43:33', NULL, NULL, NULL),
(35, 'APP-202506-008', 'Klien', 'sadsad', 'adsmin@gmail.com', '12131231312', '1989-01-31', 'M1-25452-2551', 'AR', 'B', '2025-07-10', '2028-10-18', 'uploads/applications/cdl_1750956939_685d7b8b68601.jpg', 'uploads/applications/medical_1750956939_685d7b8b689e6.png', 'uploads/applications/resume_1750956939_685d7b8b68d9c.docx', 1, 1, 1, 1, 'Interviewed', NULL, '2025-06-26 16:55:39', 'Application submitted successfully', '2025-06-26 16:55:39', '2025-06-26 17:24:10', NULL, NULL, NULL),
(36, 'APP-202506-009', 'Charmel', 'Doesss', 'dave@gmail.com', '09123233453', '1998-06-09', 'M1-25452', 'CA', 'B', '2025-07-01', '2025-07-11', 'uploads/applications/cdl_1750957065_685d7c093dc72.jpg', 'uploads/applications/medical_1750957065_685d7c093dfd6.png', 'uploads/applications/resume_1750957065_685d7c09410cb.docx', 1, 1, 1, 1, 'Hired', '2025-06-27 01:26:22', '2025-06-26 16:57:45', 'Application approved by admin', '2025-06-26 16:57:45', '2025-06-26 17:26:22', 'uploads/applications/clearinghouse_1750957065_685d7c09414b7.docx', 'uploads/applications/drug_alcohol_1750957065_685d7c0941a5f.docx', 'uploads/applications/employer_responses_1750957065_685d7c0941f34.docx');

-- --------------------------------------------------------

--
-- Table structure for table `final_resolutions`
--

CREATE TABLE `final_resolutions` (
  `id` int(11) NOT NULL,
  `claim_id` int(11) NOT NULL,
  `settlement_amount` decimal(10,2) NOT NULL,
  `settlement_docs` varchar(255) DEFAULT NULL,
  `preventability` enum('preventable','non_preventable','questionable') NOT NULL,
  `prevention_notes` text DEFAULT NULL,
  `resolution_date` datetime DEFAULT current_timestamp(),
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `final_resolutions`
--

INSERT INTO `final_resolutions` (`id`, `claim_id`, `settlement_amount`, `settlement_docs`, `preventability`, `prevention_notes`, `resolution_date`, `created_at`, `updated_at`) VALUES
(1, 1, 200.00, 'resolution_1750823014_1.docx', 'preventable', 'Yes Sir', '2025-06-25 11:43:34', '2025-06-25 11:43:34', '2025-06-25 11:43:34'),
(2, 3, 200.00, 'resolution_1750961696_3.docx', 'preventable', 'Test', '2025-06-27 02:14:57', '2025-06-27 02:14:57', '2025-06-27 02:14:57');

-- --------------------------------------------------------

--
-- Table structure for table `followups`
--

CREATE TABLE `followups` (
  `id` int(11) NOT NULL,
  `claim_id` int(11) NOT NULL,
  `followup_type` enum('email','phone','evidence','status','other') NOT NULL,
  `due_date` date NOT NULL,
  `notes` text DEFAULT NULL,
  `status` enum('pending','in_progress','completed','overdue') DEFAULT 'pending',
  `assigned_to` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `followups`
--

INSERT INTO `followups` (`id`, `claim_id`, `followup_type`, `due_date`, `notes`, `status`, `assigned_to`, `created_at`, `updated_at`) VALUES
(5, 1, 'email', '2025-06-27', 'sadasdas', 'completed', NULL, '2025-06-24 22:42:24', '2025-06-24 22:42:34');

-- --------------------------------------------------------

--
-- Table structure for table `inspections`
--

CREATE TABLE `inspections` (
  `id` int(11) NOT NULL,
  `vehicle_id` int(11) NOT NULL,
  `driver_id` int(11) DEFAULT NULL,
  `inspection_type` varchar(50) NOT NULL,
  `inspection_date` date NOT NULL,
  `inspector_id` int(11) NOT NULL,
  `status` enum('pending','passed','failed') NOT NULL DEFAULT 'pending',
  `findings` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `inspections`
--

INSERT INTO `inspections` (`id`, `vehicle_id`, `driver_id`, `inspection_type`, `inspection_date`, `inspector_id`, `status`, `findings`, `created_at`) VALUES
(1, 1, 26, 'pre_trip', '2025-06-25', 2, 'pending', 'YESS', '2025-06-25 08:19:19'),
(2, 1, NULL, 'pre_trip', '2025-06-25', 2, 'pending', 'okay', '2025-06-25 08:22:41');

-- --------------------------------------------------------

--
-- Table structure for table `interview_scheduling`
--

CREATE TABLE `interview_scheduling` (
  `id` int(11) NOT NULL,
  `application_id` int(11) NOT NULL,
  `interview_date` date NOT NULL,
  `interview_time` time NOT NULL,
  `interviewer` varchar(100) NOT NULL,
  `interview_type` enum('Phone','Video','In-Person') NOT NULL,
  `interview_notes` text DEFAULT NULL,
  `status` enum('Scheduled','Completed','Cancelled','No Show') DEFAULT 'Scheduled',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `maintenance`
--

CREATE TABLE `maintenance` (
  `id` int(11) NOT NULL,
  `driver_id` int(11) DEFAULT NULL,
  `vehicle_type` varchar(100) DEFAULT NULL,
  `maintenance_type` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `maintenance_date` date DEFAULT NULL,
  `cost` decimal(10,2) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Pending',
  `notes` text DEFAULT NULL,
  `picture` varchar(255) DEFAULT NULL,
  `video` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `maintenance`
--

INSERT INTO `maintenance` (`id`, `driver_id`, `vehicle_type`, `maintenance_type`, `description`, `maintenance_date`, `cost`, `status`, `notes`, `picture`, `video`) VALUES
(1, 36, 'Semi', 'Oil Change', 'TEST', '2025-06-27', 120.00, 'Pending', 'TEST', NULL, 'maintenance_vid_685d9b5e38c66.mp4');

-- --------------------------------------------------------

--
-- Table structure for table `maintenance_schedules`
--

CREATE TABLE `maintenance_schedules` (
  `id` int(11) NOT NULL,
  `entity_type` varchar(20) NOT NULL,
  `vehicle_id` int(11) DEFAULT NULL,
  `driver_id` int(11) DEFAULT NULL,
  `maintenance_type` varchar(50) NOT NULL,
  `frequency_value` int(11) DEFAULT NULL,
  `frequency_unit` varchar(20) DEFAULT NULL,
  `last_service_date` date DEFAULT NULL,
  `next_service_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `notes` text DEFAULT NULL,
  `status` varchar(20) DEFAULT 'Pending',
  `completed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `maintenance_schedules`
--

INSERT INTO `maintenance_schedules` (`id`, `entity_type`, `vehicle_id`, `driver_id`, `maintenance_type`, `frequency_value`, `frequency_unit`, `last_service_date`, `next_service_date`, `created_at`, `notes`, `status`, `completed_at`) VALUES
(1, 'DRIVER', 1, NULL, 'Other', 90, 'DAYS', '2025-06-25', '2025-09-25', '2025-06-25 11:42:08', 'SSSs', 'Pending', NULL),
(2, 'ASSET', 2, NULL, 'Tire Rotation', 3, 'DAYS', '2025-06-26', '2025-09-06', '2025-06-26 15:22:14', 'samplke', 'Completed', '2025-06-26 23:22:26');

-- --------------------------------------------------------

--
-- Table structure for table `orientation_tracking`
--

CREATE TABLE `orientation_tracking` (
  `id` int(11) NOT NULL,
  `application_id` int(11) DEFAULT NULL,
  `driver_id` int(11) DEFAULT NULL,
  `orientation_date` date NOT NULL,
  `orientation_leader` varchar(100) NOT NULL,
  `logbook_training` tinyint(1) DEFAULT 0,
  `cargo_securement` tinyint(1) DEFAULT 0,
  `hours_of_service` tinyint(1) DEFAULT 0,
  `hours_service` tinyint(1) DEFAULT 0,
  `safety_procedures` tinyint(1) DEFAULT 0,
  `company_policies` tinyint(1) DEFAULT 0,
  `equipment_training` tinyint(1) DEFAULT 0,
  `orientation_notes` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `status` enum('In Progress','Completed') DEFAULT 'In Progress',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orientation_tracking`
--

INSERT INTO `orientation_tracking` (`id`, `application_id`, `driver_id`, `orientation_date`, `orientation_leader`, `logbook_training`, `cargo_securement`, `hours_of_service`, `hours_service`, `safety_procedures`, `company_policies`, `equipment_training`, `orientation_notes`, `notes`, `status`, `created_at`, `updated_at`) VALUES
(4, 16, NULL, '2025-06-24', 'roger', 1, 1, 1, 0, 1, 1, 1, 'SAmple', NULL, 'In Progress', '2025-06-23 19:27:22', '2025-06-24 02:59:05'),
(5, 13, NULL, '2025-06-24', 'Robert', 1, 1, 1, 0, 1, 1, 1, 'YES', NULL, 'In Progress', '2025-06-24 02:50:20', '2025-06-24 10:22:25'),
(6, 25, NULL, '2025-06-25', 'Robert', 1, 1, 1, 0, 1, 1, 1, 'sample', NULL, 'In Progress', '2025-06-24 19:35:36', '2025-06-26 15:13:06'),
(7, 28, NULL, '2025-06-26', 'roger', 1, 1, 0, 0, 0, 0, 0, '', NULL, 'In Progress', '2025-06-26 15:12:45', '2025-06-26 15:12:54');

-- --------------------------------------------------------

--
-- Table structure for table `post_incident_checklists`
--

CREATE TABLE `post_incident_checklists` (
  `id` int(11) NOT NULL,
  `claim_id` int(11) NOT NULL,
  `drug_test_completed` tinyint(1) DEFAULT 0,
  `vehicle_inspection_completed` tinyint(1) DEFAULT 0,
  `driver_interview_completed` tinyint(1) DEFAULT 0,
  `safety_training_scheduled` tinyint(1) DEFAULT 0,
  `notes` text DEFAULT NULL,
  `status` enum('pending','in_progress','completed') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `post_incident_checklists`
--

INSERT INTO `post_incident_checklists` (`id`, `claim_id`, `drug_test_completed`, `vehicle_inspection_completed`, `driver_interview_completed`, `safety_training_scheduled`, `notes`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 1, 1, 1, 'YES', 'in_progress', '2025-06-25 02:50:17', '2025-06-25 03:22:43'),
(2, 3, 1, 1, 1, 1, 'yes', 'in_progress', '2025-06-25 03:42:38', '2025-06-25 03:42:53'),
(4, 7, 1, 1, 1, 1, 'test', 'in_progress', '2025-06-26 18:13:50', '2025-06-26 18:14:06');

-- --------------------------------------------------------

--
-- Table structure for table `probation_evaluations`
--

CREATE TABLE `probation_evaluations` (
  `id` int(11) NOT NULL,
  `driver_id` int(11) DEFAULT NULL,
  `evaluation_type` enum('30','60','90') NOT NULL,
  `evaluation_date` date NOT NULL,
  `evaluator` varchar(100) NOT NULL,
  `safety_performance_score` int(11) NOT NULL,
  `job_knowledge_score` int(11) NOT NULL,
  `attendance_score` int(11) NOT NULL,
  `teamwork_score` int(11) NOT NULL,
  `overall_rating` int(11) NOT NULL,
  `evaluation_comments` text DEFAULT NULL,
  `recommendation` enum('continue','extend','terminate') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `probation_evaluations`
--

INSERT INTO `probation_evaluations` (`id`, `driver_id`, `evaluation_type`, `evaluation_date`, `evaluator`, `safety_performance_score`, `job_knowledge_score`, `attendance_score`, `teamwork_score`, `overall_rating`, `evaluation_comments`, `recommendation`, `created_at`) VALUES
(1, 3, '30', '2024-02-10', 'Supervisor', 8, 7, 9, 8, 8, 'Good start, shows potential', 'continue', '2025-06-21 10:35:50'),
(2, 3, '60', '2024-03-12', 'Supervisor', 7, 8, 8, 7, 7, 'Improving steadily', 'continue', '2025-06-21 10:35:50');

-- --------------------------------------------------------

--
-- Table structure for table `road_test_evaluations`
--

CREATE TABLE `road_test_evaluations` (
  `id` int(11) NOT NULL,
  `application_id` int(11) DEFAULT NULL,
  `driver_name` varchar(100) NOT NULL,
  `cdl_number` varchar(50) NOT NULL,
  `test_date` date NOT NULL,
  `test_time` time DEFAULT NULL,
  `evaluator_name` varchar(100) NOT NULL,
  `braking_score` int(11) NOT NULL,
  `maneuvering_score` int(11) NOT NULL,
  `backing_score` int(11) NOT NULL,
  `traffic_score` int(11) NOT NULL,
  `safety_score` int(11) NOT NULL,
  `total_score` decimal(5,2) DEFAULT NULL,
  `result` varchar(50) DEFAULT NULL,
  `evaluation_notes` text DEFAULT NULL,
  `test_result` enum('pass','fail','conditional') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `road_test_evaluations`
--

INSERT INTO `road_test_evaluations` (`id`, `application_id`, `driver_name`, `cdl_number`, `test_date`, `test_time`, `evaluator_name`, `braking_score`, `maneuvering_score`, `backing_score`, `traffic_score`, `safety_score`, `total_score`, `result`, `evaluation_notes`, `test_result`, `created_at`) VALUES
(6, 26, '', '', '2025-06-24', '10:00:00', 'Roger', 10, 10, 10, 10, 10, 10.00, 'pass', 'sample', 'pass', '2025-06-24 10:36:34'),
(7, 25, '', '', '2025-06-24', '10:00:00', 'Roger', 10, 10, 10, 10, 10, 10.00, 'pass', 'yes', 'pass', '2025-06-24 19:33:31'),
(8, 26, '', '', '2025-06-26', '10:00:00', 'sample', 10, 10, 10, 10, 10, 10.00, 'pass', 'samplw', 'pass', '2025-06-26 15:12:20'),
(9, 36, '', '', '2025-06-26', '10:00:00', 'Roger', 10, 10, 10, 10, 10, 10.00, 'pass', 'SAMPLE', 'pass', '2025-06-26 17:19:15'),
(10, 34, '', '', '2025-06-26', '10:00:00', 'Roger', 10, 10, 10, 10, 10, 10.00, 'pass', 'TEST', 'pass', '2025-06-26 17:41:21'),
(11, 26, '', '', '2025-06-26', '10:00:00', 'Roger', 10, 10, 10, 10, 10, 10.00, 'pass', 'TEST', 'pass', '2025-06-26 17:43:16');

-- --------------------------------------------------------

--
-- Table structure for table `road_test_scheduling`
--

CREATE TABLE `road_test_scheduling` (
  `id` int(11) NOT NULL,
  `application_id` int(11) NOT NULL,
  `test_date` date NOT NULL,
  `test_time` time NOT NULL,
  `evaluator` varchar(100) NOT NULL,
  `test_location` varchar(255) NOT NULL,
  `vehicle_type` enum('Class A Truck','Class B Truck','Class C Truck') NOT NULL,
  `notes` text DEFAULT NULL,
  `status` enum('Scheduled','Completed','Cancelled','No Show') DEFAULT 'Scheduled',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `road_test_scheduling`
--

INSERT INTO `road_test_scheduling` (`id`, `application_id`, `test_date`, `test_time`, `evaluator`, `test_location`, `vehicle_type`, `notes`, `status`, `created_at`, `updated_at`) VALUES
(6, 26, '2025-06-25', '10:00:00', 'Roger', 'asd', '', 'dfs', 'Scheduled', '2025-06-24 10:36:06', '2025-06-24 10:36:06'),
(7, 25, '2025-06-25', '10:00:00', 'Roger', 'Los Santos', '', 'yhes', 'Scheduled', '2025-06-24 19:33:15', '2025-06-24 19:33:15'),
(8, 36, '2025-06-27', '01:01:00', 'Roger', 'asd', '', 'sss', 'Scheduled', '2025-06-26 17:01:54', '2025-06-26 17:01:54'),
(9, 34, '2025-06-27', '01:42:00', 'Roger', 'TEST', '', 'REST', 'Scheduled', '2025-06-26 17:40:39', '2025-06-26 17:40:39'),
(10, 33, '2025-06-28', '10:00:00', 'Roger', 'TEST', '', 'TEST', 'Scheduled', '2025-06-26 17:49:02', '2025-06-26 17:49:02');

-- --------------------------------------------------------

--
-- Table structure for table `safety_alerts`
--

CREATE TABLE `safety_alerts` (
  `id` int(11) NOT NULL,
  `driver_id` int(11) DEFAULT NULL,
  `alert_type` varchar(100) NOT NULL,
  `severity` enum('Minor','Repeat','Critical') NOT NULL,
  `description` text DEFAULT NULL,
  `action_taken` varchar(100) DEFAULT NULL,
  `status` enum('Pending','In Progress','Resolved') DEFAULT 'Pending',
  `alert_date` datetime DEFAULT current_timestamp(),
  `video_file` varchar(255) DEFAULT NULL,
  `image_file` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `safety_alerts`
--

INSERT INTO `safety_alerts` (`id`, `driver_id`, `alert_type`, `severity`, `description`, `action_taken`, `status`, `alert_date`, `video_file`, `image_file`, `notes`, `created_at`, `updated_at`) VALUES
(33, 1, 'Harsh Braking', 'Minor', 'eqweq', 'Training Required', 'Pending', '2025-06-25 21:46:11', NULL, 'images/685bfda3b493e_1750859171.jpg', 'dsad', '2025-06-25 13:46:11', '2025-06-25 13:46:11'),
(38, 27, 'Speeding', 'Minor', 'dasd', 'Warning', 'Pending', '2025-06-26 21:42:40', 'videos/685d4e5006d7e_1750945360.mp4', NULL, 'sample', '2025-06-26 13:42:40', '2025-06-26 13:42:40'),
(39, 3, 'Speeding', 'Minor', 'test', 'Training Required', 'Pending', '2025-06-26 23:01:47', 'videos/685d60dbb53c2_1750950107.mp4', NULL, 'test', '2025-06-26 15:01:47', '2025-06-26 15:02:20');

-- --------------------------------------------------------

--
-- Table structure for table `safety_files`
--

CREATE TABLE `safety_files` (
  `id` int(11) NOT NULL,
  `driver_id` int(11) DEFAULT NULL,
  `violation_type` varchar(100) NOT NULL,
  `violation_date` date NOT NULL,
  `action_taken` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `safety_files`
--

INSERT INTO `safety_files` (`id`, `driver_id`, `violation_type`, `violation_date`, `action_taken`, `notes`, `created_at`, `updated_at`) VALUES
(27, 2, 'Speeding', '2025-06-26', 'Warning', 'sample', '2025-06-26 13:53:14', '2025-06-26 15:04:49'),
(30, 4, 'Speeding', '2025-06-25', 'Warning', 'sample', '2025-06-26 15:04:25', '2025-06-26 15:04:25');

-- --------------------------------------------------------

--
-- Table structure for table `screening_records`
--

CREATE TABLE `screening_records` (
  `id` int(11) NOT NULL,
  `application_id` int(11) NOT NULL,
  `mvr_status` enum('Pending','In Progress','Completed','Failed') DEFAULT 'Pending',
  `psp_status` enum('Pending','In Progress','Completed','Failed') DEFAULT 'Pending',
  `drug_test_status` enum('Pending','Scheduled','Completed','Failed') DEFAULT 'Pending',
  `background_check_status` enum('Pending','In Progress','Completed','Failed') DEFAULT 'Pending',
  `interview_scheduled` datetime DEFAULT NULL,
  `interview_completed` datetime DEFAULT NULL,
  `interview_notes` text DEFAULT NULL,
  `screening_notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `screening_records`
--

INSERT INTO `screening_records` (`id`, `application_id`, `mvr_status`, `psp_status`, `drug_test_status`, `background_check_status`, `interview_scheduled`, `interview_completed`, `interview_notes`, `screening_notes`, `created_at`, `updated_at`) VALUES
(3, 26, 'Pending', 'Pending', 'Pending', 'Pending', '2025-06-25 10:00:00', '2025-06-24 18:35:48', 'SUre\n\nInterview Completed: Completed\nsample', NULL, '2025-06-24 10:35:26', '2025-06-24 10:35:48'),
(4, 25, 'Pending', 'Pending', 'Pending', 'Pending', '2025-06-25 10:00:00', '2025-06-25 03:32:57', 'ssss\n\nInterview Completed: Completed\nyes', NULL, '2025-06-24 11:06:13', '2025-06-24 19:32:57'),
(5, 36, 'Pending', 'Pending', 'Pending', 'Pending', '2025-06-27 01:01:00', NULL, 'dsds', NULL, '2025-06-26 16:58:25', '2025-06-26 16:58:25'),
(6, 35, 'Pending', 'Pending', 'Pending', 'Pending', '2025-06-27 01:01:00', '2025-06-27 01:08:23', 'dsds\n\nInterview Completed: Pass\nss', NULL, '2025-06-26 17:00:57', '2025-06-26 17:08:23'),
(7, 34, 'Pending', 'Pending', 'Pending', 'Pending', '2025-06-27 01:16:00', '2025-06-27 01:13:56', 'sdsd\n\nInterview Completed: Pass\nll', NULL, '2025-06-26 17:13:22', '2025-06-26 17:13:56'),
(8, 33, 'Pending', 'Pending', 'Pending', 'Pending', '2025-06-27 01:21:00', '2025-06-27 01:20:46', 'SDA\n\nInterview Completed: Completed\nYES', NULL, '2025-06-26 17:20:20', '2025-06-26 17:20:46'),
(9, 32, 'Pending', 'Pending', 'Pending', 'Pending', '2025-06-27 01:45:00', NULL, 'TEST', NULL, '2025-06-26 17:44:21', '2025-06-26 17:44:21');

-- --------------------------------------------------------

--
-- Table structure for table `security_logs`
--

CREATE TABLE `security_logs` (
  `id` int(11) NOT NULL,
  `user_ip` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `table_name` varchar(50) DEFAULT NULL,
  `record_id` int(11) DEFAULT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `security_logs`
--

INSERT INTO `security_logs` (`id`, `user_ip`, `user_agent`, `action`, `table_name`, `record_id`, `old_values`, `new_values`, `created_at`) VALUES
(1, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36', 'PAGE_ACCESS', 'driver_hiring', NULL, NULL, NULL, '2025-06-21 10:44:17'),
(2, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36', 'PAGE_ACCESS', 'driver_hiring', NULL, NULL, NULL, '2025-06-21 10:45:43'),
(3, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36', 'PAGE_ACCESS', 'driver_hiring', NULL, NULL, NULL, '2025-06-21 10:45:47'),
(4, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36', 'PAGE_ACCESS', 'driver_hiring', NULL, NULL, NULL, '2025-06-21 10:45:53'),
(5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36', 'PAGE_ACCESS', 'driver_hiring', NULL, NULL, NULL, '2025-06-21 10:59:12'),
(6, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36', 'PAGE_ACCESS', 'driver_hiring', NULL, NULL, NULL, '2025-06-21 11:00:05'),
(7, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36', 'PAGE_ACCESS', 'driver_hiring', NULL, NULL, NULL, '2025-06-21 11:00:09');

-- --------------------------------------------------------

--
-- Table structure for table `training_attendance`
--

CREATE TABLE `training_attendance` (
  `id` int(11) NOT NULL,
  `training_id` int(11) DEFAULT NULL,
  `driver_id` int(11) DEFAULT NULL,
  `attendance_status` enum('Present','Absent','Excused') DEFAULT 'Present',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `attended` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `training_attendance`
--

INSERT INTO `training_attendance` (`id`, `training_id`, `driver_id`, `attendance_status`, `notes`, `created_at`, `attended`) VALUES
(121, 31, 1, 'Present', NULL, '2025-06-26 14:39:06', 0),
(122, 31, 2, 'Present', 's', '2025-06-26 14:39:06', 0),
(123, 31, 3, 'Present', NULL, '2025-06-26 14:39:06', 0),
(124, 31, 4, 'Present', NULL, '2025-06-26 14:39:06', 0),
(125, 31, 27, 'Present', NULL, '2025-06-26 14:39:06', 0),
(126, 32, 1, 'Present', NULL, '2025-06-26 14:43:15', 0),
(127, 32, 2, 'Present', NULL, '2025-06-26 14:43:15', 0),
(128, 32, 3, 'Present', NULL, '2025-06-26 14:43:15', 0),
(129, 32, 4, 'Present', NULL, '2025-06-26 14:43:15', 0),
(130, 32, 27, 'Present', NULL, '2025-06-26 14:43:15', 0),
(136, 34, 2, 'Absent', '', '2025-06-26 15:40:35', 0),
(137, 34, 1, 'Present', '', '2025-06-26 15:40:35', 0),
(138, 34, 3, 'Present', '', '2025-06-26 15:40:35', 0),
(139, 34, 4, 'Present', '', '2025-06-26 15:40:35', 0),
(140, 34, 27, 'Present', '', '2025-06-26 15:40:35', 0),
(146, 30, 1, 'Present', NULL, '2025-06-26 15:42:19', 0),
(147, 30, 2, 'Absent', 'sample', '2025-06-26 15:42:19', 0),
(148, 30, 3, 'Present', NULL, '2025-06-26 15:42:19', 0),
(149, 30, 4, 'Present', NULL, '2025-06-26 15:42:19', 0),
(150, 30, 27, 'Present', NULL, '2025-06-26 15:42:19', 0),
(151, 35, 2, 'Absent', 'sample', '2025-06-26 15:42:32', 0),
(152, 35, 1, 'Present', 'samoke,', '2025-06-26 15:42:32', 0),
(153, 35, 3, 'Present', '', '2025-06-26 15:42:33', 0),
(154, 35, 4, 'Present', '', '2025-06-26 15:42:33', 0),
(155, 35, 27, 'Present', '', '2025-06-26 15:42:33', 0);

-- --------------------------------------------------------

--
-- Table structure for table `training_logs`
--

CREATE TABLE `training_logs` (
  `id` int(11) NOT NULL,
  `training_type` varchar(100) NOT NULL,
  `training_date` date NOT NULL,
  `material_file` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `training_logs`
--

INSERT INTO `training_logs` (`id`, `training_type`, `training_date`, `material_file`, `notes`, `created_at`, `updated_at`) VALUES
(30, 'Emergency Response', '2025-07-31', 'Array', 'sample', '2025-06-26 14:05:51', '2025-06-26 14:05:51'),
(31, 'Vehicle Maintenance', '2025-07-03', 'Array', 'sdasd', '2025-06-26 14:39:06', '2025-06-26 14:39:06'),
(32, 'Safety Procedures', '2025-07-01', 'Array', 'sdasdas', '2025-06-26 14:43:15', '2025-06-26 14:43:15'),
(34, 'Regulatory Compliance', '2025-07-10', 'training_1750952435_685d69f3618ea.pdf', 'sample', '2025-06-26 15:40:35', '2025-06-26 15:40:35'),
(35, 'Emergency Response', '2025-07-31', NULL, 'sample', '2025-06-26 15:42:32', '2025-06-26 15:42:32');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `claims`
--
ALTER TABLE `claims`
  ADD PRIMARY KEY (`id`),
  ADD KEY `driver_id` (`driver_id`);

--
-- Indexes for table `claim_filings`
--
ALTER TABLE `claim_filings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `claim_id` (`claim_id`);

--
-- Indexes for table `daily_monitoring`
--
ALTER TABLE `daily_monitoring`
  ADD PRIMARY KEY (`id`),
  ADD KEY `driver_id` (`driver_id`);

--
-- Indexes for table `document_requests`
--
ALTER TABLE `document_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `application_id` (`application_id`);

--
-- Indexes for table `dqf_management`
--
ALTER TABLE `dqf_management`
  ADD PRIMARY KEY (`id`),
  ADD KEY `driver_id` (`driver_id`);

--
-- Indexes for table `drivers`
--
ALTER TABLE `drivers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `driver_number` (`driver_number`);

--
-- Indexes for table `driver_applications`
--
ALTER TABLE `driver_applications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `application_number` (`application_number`);

--
-- Indexes for table `final_resolutions`
--
ALTER TABLE `final_resolutions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_final_resolutions_claim_id` (`claim_id`),
  ADD KEY `idx_final_resolutions_date` (`resolution_date`);

--
-- Indexes for table `followups`
--
ALTER TABLE `followups`
  ADD PRIMARY KEY (`id`),
  ADD KEY `claim_id` (`claim_id`);

--
-- Indexes for table `inspections`
--
ALTER TABLE `inspections`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `interview_scheduling`
--
ALTER TABLE `interview_scheduling`
  ADD PRIMARY KEY (`id`),
  ADD KEY `application_id` (`application_id`);

--
-- Indexes for table `maintenance`
--
ALTER TABLE `maintenance`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `maintenance_schedules`
--
ALTER TABLE `maintenance_schedules`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orientation_tracking`
--
ALTER TABLE `orientation_tracking`
  ADD PRIMARY KEY (`id`),
  ADD KEY `driver_id` (`driver_id`);

--
-- Indexes for table `post_incident_checklists`
--
ALTER TABLE `post_incident_checklists`
  ADD PRIMARY KEY (`id`),
  ADD KEY `claim_id` (`claim_id`);

--
-- Indexes for table `probation_evaluations`
--
ALTER TABLE `probation_evaluations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `driver_id` (`driver_id`);

--
-- Indexes for table `road_test_evaluations`
--
ALTER TABLE `road_test_evaluations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `application_id` (`application_id`);

--
-- Indexes for table `road_test_scheduling`
--
ALTER TABLE `road_test_scheduling`
  ADD PRIMARY KEY (`id`),
  ADD KEY `application_id` (`application_id`);

--
-- Indexes for table `safety_alerts`
--
ALTER TABLE `safety_alerts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `driver_id` (`driver_id`);

--
-- Indexes for table `safety_files`
--
ALTER TABLE `safety_files`
  ADD PRIMARY KEY (`id`),
  ADD KEY `driver_id` (`driver_id`);

--
-- Indexes for table `screening_records`
--
ALTER TABLE `screening_records`
  ADD PRIMARY KEY (`id`),
  ADD KEY `application_id` (`application_id`);

--
-- Indexes for table `security_logs`
--
ALTER TABLE `security_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `training_attendance`
--
ALTER TABLE `training_attendance`
  ADD PRIMARY KEY (`id`),
  ADD KEY `training_id` (`training_id`),
  ADD KEY `driver_id` (`driver_id`);

--
-- Indexes for table `training_logs`
--
ALTER TABLE `training_logs`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `claims`
--
ALTER TABLE `claims`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `claim_filings`
--
ALTER TABLE `claim_filings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `daily_monitoring`
--
ALTER TABLE `daily_monitoring`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `document_requests`
--
ALTER TABLE `document_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dqf_management`
--
ALTER TABLE `dqf_management`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `drivers`
--
ALTER TABLE `drivers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `driver_applications`
--
ALTER TABLE `driver_applications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `final_resolutions`
--
ALTER TABLE `final_resolutions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `followups`
--
ALTER TABLE `followups`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `inspections`
--
ALTER TABLE `inspections`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `interview_scheduling`
--
ALTER TABLE `interview_scheduling`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `maintenance`
--
ALTER TABLE `maintenance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `maintenance_schedules`
--
ALTER TABLE `maintenance_schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `orientation_tracking`
--
ALTER TABLE `orientation_tracking`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `post_incident_checklists`
--
ALTER TABLE `post_incident_checklists`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `probation_evaluations`
--
ALTER TABLE `probation_evaluations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `road_test_evaluations`
--
ALTER TABLE `road_test_evaluations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `road_test_scheduling`
--
ALTER TABLE `road_test_scheduling`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `safety_alerts`
--
ALTER TABLE `safety_alerts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT for table `safety_files`
--
ALTER TABLE `safety_files`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `screening_records`
--
ALTER TABLE `screening_records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `security_logs`
--
ALTER TABLE `security_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `training_attendance`
--
ALTER TABLE `training_attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=161;

--
-- AUTO_INCREMENT for table `training_logs`
--
ALTER TABLE `training_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `claims`
--
ALTER TABLE `claims`
  ADD CONSTRAINT `claims_ibfk_1` FOREIGN KEY (`driver_id`) REFERENCES `driver_applications` (`id`);

--
-- Constraints for table `claim_filings`
--
ALTER TABLE `claim_filings`
  ADD CONSTRAINT `claim_filings_ibfk_1` FOREIGN KEY (`claim_id`) REFERENCES `claims` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `daily_monitoring`
--
ALTER TABLE `daily_monitoring`
  ADD CONSTRAINT `daily_monitoring_ibfk_1` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `document_requests`
--
ALTER TABLE `document_requests`
  ADD CONSTRAINT `document_requests_ibfk_1` FOREIGN KEY (`application_id`) REFERENCES `driver_applications` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `dqf_management`
--
ALTER TABLE `dqf_management`
  ADD CONSTRAINT `dqf_management_ibfk_1` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `final_resolutions`
--
ALTER TABLE `final_resolutions`
  ADD CONSTRAINT `final_resolutions_ibfk_1` FOREIGN KEY (`claim_id`) REFERENCES `claims` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `followups`
--
ALTER TABLE `followups`
  ADD CONSTRAINT `followups_ibfk_1` FOREIGN KEY (`claim_id`) REFERENCES `claims` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `interview_scheduling`
--
ALTER TABLE `interview_scheduling`
  ADD CONSTRAINT `interview_scheduling_ibfk_1` FOREIGN KEY (`application_id`) REFERENCES `driver_applications` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orientation_tracking`
--
ALTER TABLE `orientation_tracking`
  ADD CONSTRAINT `orientation_tracking_ibfk_1` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `post_incident_checklists`
--
ALTER TABLE `post_incident_checklists`
  ADD CONSTRAINT `post_incident_checklists_ibfk_1` FOREIGN KEY (`claim_id`) REFERENCES `claims` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `probation_evaluations`
--
ALTER TABLE `probation_evaluations`
  ADD CONSTRAINT `probation_evaluations_ibfk_1` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `road_test_evaluations`
--
ALTER TABLE `road_test_evaluations`
  ADD CONSTRAINT `road_test_evaluations_ibfk_1` FOREIGN KEY (`application_id`) REFERENCES `driver_applications` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `road_test_scheduling`
--
ALTER TABLE `road_test_scheduling`
  ADD CONSTRAINT `road_test_scheduling_ibfk_1` FOREIGN KEY (`application_id`) REFERENCES `driver_applications` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `safety_alerts`
--
ALTER TABLE `safety_alerts`
  ADD CONSTRAINT `safety_alerts_ibfk_1` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `safety_files`
--
ALTER TABLE `safety_files`
  ADD CONSTRAINT `safety_files_ibfk_1` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `screening_records`
--
ALTER TABLE `screening_records`
  ADD CONSTRAINT `screening_records_ibfk_1` FOREIGN KEY (`application_id`) REFERENCES `driver_applications` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `training_attendance`
--
ALTER TABLE `training_attendance`
  ADD CONSTRAINT `training_attendance_ibfk_1` FOREIGN KEY (`training_id`) REFERENCES `training_logs` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `training_attendance_ibfk_2` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
