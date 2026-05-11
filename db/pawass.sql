-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 11, 2026 at 12:54 PM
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
-- Database: `pawass`
--

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `content` text NOT NULL,
  `posted_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `announcements`
--

INSERT INTO `announcements` (`id`, `title`, `content`, `posted_by`, `created_at`) VALUES
(1, 'System Maintenance', 'We will be having system maintenance on Sunday from 2AM to 4AM.', 1, '2026-05-10 07:39:29'),
(2, 'Water Maintenance', 'We inform you that there is a water interruption at 3:00-5:00 PM.', 1, '2026-05-10 07:43:26'),
(3, 'Water Interruption', 'There is a water interruption at 4:00 PM.', 1, '2026-05-11 07:44:43');

-- --------------------------------------------------------

--
-- Table structure for table `bills`
--

CREATE TABLE `bills` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `reading_id` int(11) NOT NULL,
  `billing_period` varchar(50) DEFAULT NULL,
  `consumption` decimal(10,2) DEFAULT 0.00,
  `water_rate` decimal(10,2) DEFAULT 0.00,
  `bill_number` varchar(20) NOT NULL,
  `bill_date` date NOT NULL,
  `due_date` date NOT NULL,
  `arrears` decimal(10,2) DEFAULT 0.00,
  `penalty` decimal(10,2) DEFAULT 0.00,
  `other_charges` decimal(10,2) DEFAULT 0.00,
  `amount_paid` decimal(10,2) DEFAULT 0.00,
  `status` enum('Unpaid','Partially Paid','Paid','Overdue') DEFAULT 'Unpaid',
  `amount` decimal(10,2) GENERATED ALWAYS AS (`consumption` * `water_rate`) STORED,
  `total_amount` decimal(10,2) GENERATED ALWAYS AS (`amount` + `arrears` + `penalty` + `other_charges`) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bills`
--

INSERT INTO `bills` (`id`, `customer_id`, `reading_id`, `billing_period`, `consumption`, `water_rate`, `bill_number`, `bill_date`, `due_date`, `arrears`, `penalty`, `other_charges`, `amount_paid`, `status`) VALUES
(1, 1, 1, 'May 2026', 15.00, 25.00, 'INV-000001', '2026-05-01', '2026-05-16', 0.00, 0.00, 0.00, 375.00, 'Paid'),
(2, 2, 7, 'May 2026', 5.00, 25.00, 'INV-000002', '2026-05-10', '2026-05-25', 0.00, 0.00, 0.00, 125.00, 'Paid'),
(3, 3, 11, 'May 2026', 5.00, 25.00, 'INV-000003', '2026-05-11', '2026-05-26', 0.00, 0.00, 0.00, 250.00, 'Paid'),
(4, 2, 12, 'May 2026', 1.00, 25.00, 'INV-000004', '2026-05-11', '2026-05-26', 0.00, 0.00, 0.00, 0.00, 'Unpaid'),
(5, 1, 13, 'May 2026', 3.00, 25.00, 'INV-000005', '2026-05-11', '2026-05-26', 0.00, 0.00, 0.00, 75.00, 'Paid');

-- --------------------------------------------------------

--
-- Table structure for table `change_requests`
--

CREATE TABLE `change_requests` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `account_id` int(11) DEFAULT NULL,
  `request_type` varchar(30) NOT NULL,
  `payload_json` text NOT NULL,
  `reason` text DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `admin_note` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `complaints`
--

CREATE TABLE `complaints` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `subject` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `status` enum('Unresolved','Processing','Resolved') DEFAULT 'Unresolved',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `response` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `complaints`
--

INSERT INTO `complaints` (`id`, `customer_id`, `subject`, `description`, `status`, `created_at`, `updated_at`, `response`) VALUES
(1, 1, 'Broken Pipe', 'There is a broken pipe near my area.\n\n[IMG:comp_69e5ec5610e66.jpg]', 'Resolved', '2026-04-20 09:05:26', '2026-04-20 13:30:24', 'Issue has been resolved.'),
(2, 2, 'Broken Pipe', 'There is a broken pipe in our street.\n\n[IMG:comp_6a005f833b9e3.jpg]', 'Resolved', '2026-05-10 10:29:06', '2026-05-10 17:32:55', 'Issue has been resolved.'),
(3, 3, 'Low Water Pressure', 'Water pressure is very low in our area.\n\n[IMG:comp_6a015a5ca055a.jpg]', 'Resolved', '2026-05-11 04:26:04', '2026-05-11 10:26:03', 'kzfkznfnkfdj');

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `id` int(11) NOT NULL,
  `first_name` varchar(100) DEFAULT NULL,
  `middle_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `suffix` varchar(10) DEFAULT NULL,
  `street` varchar(100) DEFAULT NULL,
  `barangay` varchar(100) DEFAULT NULL,
  `status` enum('active','inactive','disconnected') DEFAULT 'active',
  `account_status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `profile_picture` varchar(255) DEFAULT NULL,
  `contact_number` varchar(20) DEFAULT NULL,
  `house_no` varchar(50) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `province` varchar(100) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `username` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`id`, `first_name`, `middle_name`, `last_name`, `suffix`, `street`, `barangay`, `status`, `account_status`, `created_at`, `profile_picture`, `contact_number`, `house_no`, `city`, `province`, `address`, `username`) VALUES
(1, 'Alexa', 'M', 'Feja', '', 'Purok 6', 'Poblacion', 'active', 'active', '2026-04-16 01:57:12', 'pfp_6a01afddb1028.png', '098328429847', NULL, 'Panaon', NULL, 'Purok 6, Poblacion, Panaon', 'alexa'),
(2, 'Segred', 'S.', 'Apdujan', 'Jr.', 'Purok-3', 'Poblacion', 'active', 'active', '2026-05-10 06:22:32', 'pfp_6a00dd610d417.png', '09832842984785', NULL, 'Panaon', NULL, 'Purok-3, Poblacion, Panaon', 'hearty'),
(3, 'Mark', '', 'Libut', 'III', 'Purok 5', 'Lutao', 'active', 'active', '2026-05-11 03:59:59', 'pfp_6a015a1921154.jpg', '09657747021', NULL, 'Panaon', NULL, 'Purok 5, Lutao, Panaon', 'mark3');

-- --------------------------------------------------------

--
-- Table structure for table `meters`
--

CREATE TABLE `meters` (
  `id` int(11) NOT NULL,
  `meter_number` varchar(50) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `assigned_date` date DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `meters`
--

INSERT INTO `meters` (`id`, `meter_number`, `customer_id`, `assigned_date`, `status`) VALUES
(1, 'MTR-1001', 1, '2026-05-11', 'active'),
(2, 'MTR-1002', 2, '2026-05-11', 'active'),
(3, 'MTR-1003', 3, '2026-05-11', 'active');

-- --------------------------------------------------------

--
-- Table structure for table `meter_readings`
--

CREATE TABLE `meter_readings` (
  `id` int(11) NOT NULL,
  `meter_id` int(11) NOT NULL,
  `reading_date` date NOT NULL,
  `previous_reading` decimal(10,2) NOT NULL,
  `current_reading` decimal(10,2) NOT NULL,
  `consumption` decimal(10,2) GENERATED ALWAYS AS (`current_reading` - `previous_reading`) STORED,
  `encoded_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `meter_readings`
--

INSERT INTO `meter_readings` (`id`, `meter_id`, `reading_date`, `previous_reading`, `current_reading`, `encoded_by`, `created_at`) VALUES
(1, 1, '2026-05-01', 0.00, 15.00, 1, '2026-05-01 08:00:00'),
(7, 2, '2026-05-10', 0.00, 5.00, 1, '2026-05-10 06:46:56'),
(11, 3, '2026-05-11', 0.00, 5.00, 1, '2026-05-11 04:16:41'),
(12, 2, '2026-05-11', 5.00, 6.00, 1, '2026-05-11 08:49:11'),
(13, 1, '2026-05-11', 15.00, 18.00, 1, '2026-05-11 10:24:25');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `bill_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) NOT NULL,
  `transaction_type` varchar(50) DEFAULT 'Online',
  `reference_number` varchar(50) DEFAULT NULL,
  `proof_image` varchar(255) DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `processed_by` int(11) DEFAULT NULL,
  `payment_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `bill_id`, `amount`, `payment_method`, `transaction_type`, `reference_number`, `proof_image`, `status`, `processed_by`, `payment_date`) VALUES
(1, 1, 375.00, 'GCash', 'Online', 'REF-000001', 'proof_69e044268f09e.jpg', 'Approved', 1, '2026-05-01 08:10:00'),
(2, 2, 125.00, 'Cash', 'Walk-in', NULL, NULL, 'Approved', 1, '2026-05-10 18:42:56'),
(3, 3, 125.00, 'GCash', 'Online', 'REF-000003', 'proof_6a0159e7d0434.jpg', 'Approved', 1, '2026-05-11 04:24:07'),
(4, 5, 75.00, 'Cash', 'Walk-in', 'WALK-20260511-B527', NULL, 'Approved', 1, '2026-05-11 10:25:39');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `value` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `name`, `value`) VALUES
(1, 'water_rate', '25'),
(2, 'penalty_rate', '50'),
(3, 'other_charges_rate', '0.00'),
(6, 'gcash_number', '09657747021'),
(7, 'maya_number', '636218624738'),
(8, 'bank_transfer_info', '43353464655');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','customer') NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `is_temp_password` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `customer_id`, `username`, `password_hash`, `role`, `status`, `is_temp_password`) VALUES
(1, NULL, 'admin', '$2y$10$x87nYIouaTd.UGt//aJxuOrZZfsrpJP/6s5tjNu.9AdY7BzbjZXme', 'admin', 'active', 0),
(2, 1, 'alexa', '$2y$10$isjZCYU9WSEgSunbykqbNOcNH0qrDtjcxNh7HyKUpULC4pEhZqVie', 'customer', 'active', 0),
(3, 2, 'hearty', '$2y$10$o71prhKVfqX29ZQOSqaGbOJ/lC2PchVxGEdS6SzbxMquZRPN42ncu', 'customer', 'active', 0),
(4, 3, 'mark3', '$2y$10$tWY/RFgf74N.KWRd5vJehuXnbzz9MiV11a18gC9MibT0z1aQMQFh2', 'customer', 'active', 0);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `posted_by` (`posted_by`);

--
-- Indexes for table `bills`
--
ALTER TABLE `bills`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reading_id` (`reading_id`),
  ADD UNIQUE KEY `bill_number` (`bill_number`),
  ADD KEY `customer_id` (`customer_id`);

--
-- Indexes for table `change_requests`
--
ALTER TABLE `change_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_change_requests_customer` (`customer_id`),
  ADD KEY `idx_change_requests_status` (`status`);

--
-- Indexes for table `complaints`
--
ALTER TABLE `complaints`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_id` (`customer_id`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `meters`
--
ALTER TABLE `meters`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `meter_number` (`meter_number`),
  ADD KEY `customer_id` (`customer_id`);

--
-- Indexes for table `meter_readings`
--
ALTER TABLE `meter_readings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `meter_id` (`meter_id`),
  ADD KEY `encoded_by` (`encoded_by`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `bill_id` (`bill_id`),
  ADD KEY `processed_by` (`processed_by`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `customer_id` (`customer_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `bills`
--
ALTER TABLE `bills`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `change_requests`
--
ALTER TABLE `change_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `complaints`
--
ALTER TABLE `complaints`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `meters`
--
ALTER TABLE `meters`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `meter_readings`
--
ALTER TABLE `meter_readings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `announcements`
--
ALTER TABLE `announcements`
  ADD CONSTRAINT `announcements_ibfk_1` FOREIGN KEY (`posted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `bills`
--
ALTER TABLE `bills`
  ADD CONSTRAINT `bills_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  ADD CONSTRAINT `bills_ibfk_2` FOREIGN KEY (`reading_id`) REFERENCES `meter_readings` (`id`);

--
-- Constraints for table `complaints`
--
ALTER TABLE `complaints`
  ADD CONSTRAINT `complaints_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `meters`
--
ALTER TABLE `meters`
  ADD CONSTRAINT `meters_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
