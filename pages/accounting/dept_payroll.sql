-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 14, 2025 at 10:22 AM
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
-- Database: `projectasset`
--

-- --------------------------------------------------------

--
-- Table structure for table `dept_payroll`
--

CREATE TABLE `dept_payroll` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `settlement_week` date NOT NULL,
  `department` varchar(100) NOT NULL,
  `pay` decimal(10,2) NOT NULL,
  `reimbursement` decimal(10,2) DEFAULT 0.00,
  `paystub` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` varchar(20) NOT NULL DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dept_payroll`
--

INSERT INTO `dept_payroll` (`id`, `user_id`, `settlement_week`, `department`, `pay`, `reimbursement`, `paystub`, `created_at`, `status`) VALUES
(4, 9, '2025-07-10', 'Dispatch', 1000.00, 600.00, 'uploads/payroll_attachments/paystub_1752163148_686fe34ced065.pdf', '2025-07-10 15:59:08', 'finalized'),
(7, 10, '2025-07-11', 'Safety', 111.00, 111.00, 'uploads/payroll_attachments/paystub_1752169126_686ffaa66074d.pdf', '2025-07-10 16:41:19', 'pending');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `dept_payroll`
--
ALTER TABLE `dept_payroll`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `dept_payroll`
--
ALTER TABLE `dept_payroll`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `dept_payroll`
--
ALTER TABLE `dept_payroll`
  ADD CONSTRAINT `dept_payroll_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `tbluser` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
