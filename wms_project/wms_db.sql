-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 30, 2025 at 08:07 PM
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
-- Database: `wms_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `bin_requests`
--

CREATE TABLE `bin_requests` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `bin_type` enum('medium','large') NOT NULL,
  `region` varchar(50) NOT NULL,
  `city` varchar(50) NOT NULL,
  `latitude` decimal(10,8) NOT NULL,
  `longitude` decimal(11,8) NOT NULL,
  `status` enum('pending','approved','delivered') DEFAULT 'pending',
  `date` datetime DEFAULT current_timestamp(),
  `payment_status` enum('pending','paid','failed') DEFAULT 'pending',
  `payment_ref` varchar(50) DEFAULT NULL,
  `rider_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bin_requests`
--

INSERT INTO `bin_requests` (`id`, `name`, `bin_type`, `region`, `city`, `latitude`, `longitude`, `status`, `date`, `payment_status`, `payment_ref`, `rider_id`) VALUES
(6, 'Awortwe Enock', 'medium', 'Western', 'Sekondi-Takoradi', 4.95816100, -1.72918600, 'delivered', '2025-05-30 08:34:03', 'paid', 'WMS-6839CFFC78F86', 3),
(7, 'Awortwe Enock', 'large', 'Greater Accra', 'Accra', 5.63609600, -0.19660800, 'delivered', '2025-05-30 08:34:42', 'paid', 'WMS-6839D01D65ED7', 12),
(8, 'Eugene Anokye', 'large', 'Greater Accra', 'Accra', 5.63609600, -0.19660800, 'delivered', '2025-05-30 09:51:20', 'paid', 'WMS-6839E20FEE36A', 3);

-- --------------------------------------------------------

--
-- Table structure for table `complaints`
--

CREATE TABLE `complaints` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `complaint_type` enum('missed_pickup','damaged_bin','billing','other') NOT NULL,
  `description` text NOT NULL,
  `status` enum('pending','resolved','rejected') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `complaints`
--

INSERT INTO `complaints` (`id`, `user_id`, `name`, `complaint_type`, `description`, `status`, `created_at`, `updated_at`) VALUES
(1, 4, 'Awortwe Enock', 'missed_pickup', 'I waited for long but nothing', 'resolved', '2025-05-30 07:32:56', '2025-05-30 08:11:38'),
(2, 5, 'Eugene Anokye', 'missed_pickup', 'He messed up today. I want him fired', 'resolved', '2025-05-30 16:52:32', '2025-05-30 17:04:07');

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `subject` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `submitted_at` datetime NOT NULL DEFAULT current_timestamp(),
  `is_read` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contact_messages`
--

INSERT INTO `contact_messages` (`id`, `name`, `email`, `phone`, `subject`, `message`, `submitted_at`, `is_read`) VALUES
(1, 'henrietta ayinsongya apuko', 'apakuhenrietta@gmail.com', '0553497742', 'hello', 'i like your service', '2025-05-30 10:48:07', 0);

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `service_type` varchar(20) NOT NULL,
  `reference_id` int(11) NOT NULL,
  `payment_ref` varchar(50) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(20) NOT NULL,
  `mobile_number` varchar(20) DEFAULT NULL,
  `network` varchar(20) DEFAULT NULL,
  `status` enum('pending','completed','failed') DEFAULT 'pending',
  `created_at` datetime DEFAULT current_timestamp(),
  `completed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `user_id`, `service_type`, `reference_id`, `payment_ref`, `amount`, `payment_method`, `mobile_number`, `network`, `status`, `created_at`, `completed_at`) VALUES
(1, 4, 'bin_request', 4, 'WMS-68340EE83308D', 70.00, 'mobile_money', '0245227067', 'mtn', 'completed', '2025-05-25 23:49:12', '2025-05-25 23:49:12'),
(2, 4, 'pickup', 4, 'WMS-68340FD3A168E', 40.00, 'mobile_money', '0247818874', 'mtn', 'completed', '2025-05-25 23:53:07', '2025-05-25 23:53:07'),
(3, 4, 'bin_request', 5, 'WMS-68394FDC83ECE', 50.00, 'mobile_money', '0247818874', 'mtn', 'completed', '2025-05-29 23:27:40', '2025-05-29 23:27:40'),
(4, 4, 'bin_request', 6, 'WMS-6839CFFC78F86', 50.00, 'mobile_money', '0247818874', 'mtn', 'completed', '2025-05-30 08:34:20', '2025-05-30 08:34:20'),
(5, 4, 'bin_request', 7, 'WMS-6839D01D65ED7', 70.00, 'mobile_money', '0245227067', 'mtn', 'completed', '2025-05-30 08:34:53', '2025-05-30 08:34:53'),
(6, 5, 'bin_request', 8, 'WMS-6839E20FEE36A', 70.00, 'mobile_money', '0247818874', 'mtn', 'completed', '2025-05-30 09:51:27', '2025-05-30 09:51:28'),
(7, 5, 'pickup', 5, 'WMS-6839E23926208', 30.00, 'mobile_money', '0247818874', 'mtn', 'completed', '2025-05-30 09:52:09', '2025-05-30 09:52:09');

-- --------------------------------------------------------

--
-- Table structure for table `pickups`
--

CREATE TABLE `pickups` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `pickup_date` date NOT NULL,
  `pickup_time` varchar(20) NOT NULL,
  `waste_type` varchar(50) NOT NULL,
  `region` varchar(50) NOT NULL,
  `city` varchar(50) NOT NULL,
  `latitude` decimal(10,8) NOT NULL,
  `longitude` decimal(11,8) NOT NULL,
  `special_instructions` text DEFAULT NULL,
  `status` enum('pending','approved','completed','cancelled') DEFAULT 'pending',
  `date_created` datetime DEFAULT current_timestamp(),
  `payment_status` enum('pending','paid','failed') DEFAULT 'pending',
  `payment_ref` varchar(50) DEFAULT NULL,
  `rider_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pickups`
--

INSERT INTO `pickups` (`id`, `name`, `pickup_date`, `pickup_time`, `waste_type`, `region`, `city`, `latitude`, `longitude`, `special_instructions`, `status`, `date_created`, `payment_status`, `payment_ref`, `rider_id`) VALUES
(4, 'Awortwe Enock', '2025-05-26', '10:00-12:00', 'Organic Waste', 'Greater Accra', 'Accra', 5.61643500, -0.21626900, 'I will be waiting', 'completed', '2025-05-25 23:52:58', 'paid', 'WMS-68340FD3A168E', 3),
(5, 'Eugene Anokye', '2025-05-30', '10:00-12:00', 'Recyclables', 'Greater Accra', 'Accra', 5.63609600, -0.19660800, 'I will be waiting', 'completed', '2025-05-30 09:52:02', 'paid', 'WMS-6839E23926208', 12);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','rider','user') NOT NULL DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `first_name`, `last_name`, `email`, `phone`, `password`, `role`, `created_at`, `updated_at`) VALUES
(2, 'admin', 'Asford', 'Adams', 'adams@gmail.com', '0301045678', '$2y$10$tdwbk1PI.vx/QlG5aACNzuiwgQrlKY4X3KD848y8c1Z53Sz8qQipu', 'admin', '2025-05-21 17:02:51', '2025-05-27 07:20:21'),
(3, 'rider', 'Fred', 'Asamoah', 'fred@gmail.com', '025678909', '$2y$10$ifD.HrMYWkT38dq19GTrtO.fY3kKPW76BsQST9vd/zKZYwrk1kT2e', 'rider', '2025-05-21 17:41:51', '2025-05-27 07:19:41'),
(4, 'awortwe', 'Awortwe', 'Enock', 'enockawor@gmail.com', '0245227067', '$2y$10$6ZID3AjnoVr4BUJQQ3BJd..CUk4v/KkG8W4CtQmS0VPlfcJKs42ES', 'user', '2025-05-26 02:55:14', '2025-05-29 07:53:04'),
(5, 'anokye', 'Eugene', 'Anokye', 'anokye@gmail.com', '0507765600', '$2y$10$Zgm2a6Fi4P6SBTrHCa72f.HVRdqmwEoqyAukpm.FZGwl1TlZUFkGy', 'user', '2025-05-30 16:50:40', '2025-05-30 16:52:58'),
(12, 'lizzy', 'Asamoah', 'Elizabeth', 'lizzy@gmail.com', '0247818874', '$2y$10$nf7zZNGUmfhqidhWlOcnkO3cF.gyqUIGytG4rqzYoep.1qVTX3geW', 'rider', '2025-05-30 17:02:43', '2025-05-30 17:02:43');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bin_requests`
--
ALTER TABLE `bin_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_rider` (`rider_id`);

--
-- Indexes for table `complaints`
--
ALTER TABLE `complaints`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `payment_ref` (`payment_ref`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `pickups`
--
ALTER TABLE `pickups`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_pickup_rider` (`rider_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bin_requests`
--
ALTER TABLE `bin_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `complaints`
--
ALTER TABLE `complaints`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `pickups`
--
ALTER TABLE `pickups`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bin_requests`
--
ALTER TABLE `bin_requests`
  ADD CONSTRAINT `fk_rider` FOREIGN KEY (`rider_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `complaints`
--
ALTER TABLE `complaints`
  ADD CONSTRAINT `complaints_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `pickups`
--
ALTER TABLE `pickups`
  ADD CONSTRAINT `fk_pickup_rider` FOREIGN KEY (`rider_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
