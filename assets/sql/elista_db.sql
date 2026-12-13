-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 26, 2026 at 10:18 AM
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
-- Import into an empty database selected in MySQL or phpMyAdmin.
--

-- --------------------------------------------------------

--
-- Table structure for table `appointments`
--

CREATE TABLE `appointments` (
  `appointment_id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `dentist_id` int(11) NOT NULL,
  `service_id` text DEFAULT NULL COMMENT 'Comma-separated service IDs e.g. 1,2,3',
  `TEXT NULL` text DEFAULT NULL COMMENT 'Comma-separated service IDs e.g. 1,2,3',
  `appointment_date` date DEFAULT NULL,
  `appointment_time` time DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Pending',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `service_list` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



-- --------------------------------------------------------

--
-- Table structure for table `dentists`
--

CREATE TABLE `dentists` (
  `dentist_id` int(11) NOT NULL,
  `first_name` varchar(100) DEFAULT NULL,
  `middle_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `specialization` varchar(150) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `status` enum('Active','Inactive') DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `photo` varchar(255) DEFAULT NULL,
  `name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



-- --------------------------------------------------------

--
-- Table structure for table `patients`
--

CREATE TABLE `patients` (
  `id` int(11) NOT NULL,
  `type` varchar(50) DEFAULT 'new',
  `contact` varchar(50) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `next_visit` varchar(50) DEFAULT NULL,
  `history` text DEFAULT NULL,
  `archived` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `first_name` varchar(100) DEFAULT NULL,
  `middle_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `age` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `appointment_id` int(11) DEFAULT NULL,
  `comment` text NOT NULL,
  `rating` int(11) NOT NULL DEFAULT 5 CHECK (`rating` between 1 and 5),
  `approved` tinyint(4) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



-- --------------------------------------------------------

--
-- Table structure for table `services`
--

CREATE TABLE `services` (
  `service_id` int(11) NOT NULL,
  `service_name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `category` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `name` varchar(255) NOT NULL,
  `archived` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `services`
--

INSERT INTO `services` (`service_id`, `service_name`, `description`, `price`, `category`, `created_at`, `name`, `archived`) VALUES
(1, 'Dental Check-up', 'Comprehensive oral examination and consultation', 1125.00, 'General Dentistry', '2025-12-17 23:39:06', '', 0),
(2, 'Tooth Extraction', 'Simple tooth removal procedure', 3375.00, 'General Dentistry', '2025-12-17 23:39:06', '', 0),
(3, 'Dental Filling (Pasta)', 'Restoration using tooth-colored composite material', 4500.00, 'General Dentistry', '2025-12-17 23:39:06', '', 0),
(4, 'Oral Prophylaxis (Cleaning)', 'Professional teeth cleaning and plaque removal', 3375.00, 'Preventive Care', '2025-12-17 23:39:06', '', 0),
(5, 'Fluoride Treatment', 'Fluoride application to strengthen teeth and prevent cavities', 2700.00, 'Preventive Care', '2025-12-17 23:39:06', '', 0),
(6, 'Dental Sealants', 'Protective coating applied to molars', 4050.00, 'Preventive Care', '2025-12-17 23:39:06', '', 0),
(7, 'Teeth Whitening', 'In-clinic professional teeth whitening procedure', 19125.00, 'Cosmetic Dentistry', '2025-12-17 23:39:06', '', 0),
(8, 'Dental Veneers', 'Porcelain veneers for smile enhancement (per tooth)', 33750.00, 'Cosmetic Dentistry', '2025-12-17 23:39:06', '', 0),
(9, 'Smile Makeover Consultation', 'Aesthetic evaluation and treatment planning', 6750.00, 'Cosmetic Dentistry', '2025-12-17 23:39:06', '', 0),
(10, 'Dental Crown', 'Porcelain-fused-to-metal or ceramic crown (per tooth)', 27000.00, 'Restorative Dentistry', '2025-12-17 23:39:06', '', 0),
(11, 'Dental Bridge', 'Fixed dental bridge for missing teeth (per unit)', 40500.00, 'Restorative Dentistry', '2025-12-17 23:39:06', '', 0),
(12, 'Dentures (Partial)', 'Removable partial denture', 45000.00, 'Restorative Dentistry', '2025-12-17 23:39:06', '', 0),
(13, 'Braces Installation (Metal)', 'Traditional metal braces package', 101250.00, 'Orthodontics', '2025-12-17 23:39:06', '', 0),
(14, 'Braces Adjustment', 'Monthly orthodontic adjustment', 3375.00, 'Orthodontics', '2025-12-17 23:39:06', '', 0),
(15, 'Retainer Appliance', 'Custom dental retainer after braces', 11250.00, 'Orthodontics', '2025-12-17 23:39:06', '', 0),
(16, 'Wisdom Tooth Extraction', 'Surgical removal of impacted wisdom tooth', 18000.00, 'Oral Surgery', '2025-12-17 23:39:06', '', 0),
(17, 'Minor Oral Surgery', 'Simple surgical dental procedures', 13500.00, 'Oral Surgery', '2025-12-17 23:39:06', '', 0),
(18, 'Root Canal Treatment (Anterior)', 'Root canal treatment for front tooth', 15750.00, 'Endodontics', '2025-12-17 23:39:06', '', 0),
(19, 'Root Canal Treatment (Molar)', 'Root canal treatment for molar tooth', 27000.00, 'Endodontics', '2025-12-17 23:39:06', '', 0),
(20, 'Pediatric Dental Check-up', 'Dental consultation and exam for children', 1800.00, 'Pediatric Dentistry', '2025-12-17 23:39:06', '', 0),
(21, 'Pediatric Tooth Extraction', 'Child-friendly tooth extraction procedure', 2700.00, 'Pediatric Dentistry', '2025-12-17 23:39:06', '', 0);

-- --------------------------------------------------------

--
-- Table structure for table `testimonials`
--

CREATE TABLE `testimonials` (
  `id` int(11) NOT NULL,
  `comment` text NOT NULL,
  `author` varchar(100) NOT NULL,
  `rating` int(11) DEFAULT 5,
  `active` tinyint(4) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone_number` varchar(20) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `role` varchar(20) NOT NULL DEFAULT 'user',
  `first_name` varchar(100) NOT NULL DEFAULT '',
  `middle_name` varchar(100) NOT NULL DEFAULT '',
  `last_name` varchar(100) NOT NULL DEFAULT '',
  `age` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



--
-- Indexes for dumped tables
--

--
-- Indexes for table `appointments`
--
ALTER TABLE `appointments`
  ADD PRIMARY KEY (`appointment_id`),
  ADD KEY `patient_id` (`patient_id`),
  ADD KEY `dentist_id` (`dentist_id`),
  ADD KEY `service_id` (`TEXT NULL`(768));

--
-- Indexes for table `dentists`
--
ALTER TABLE `dentists`
  ADD PRIMARY KEY (`dentist_id`);

--
-- Indexes for table `patients`
--
ALTER TABLE `patients`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`service_id`);

--
-- Indexes for table `testimonials`
--
ALTER TABLE `testimonials`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `appointments`
--
ALTER TABLE `appointments`
  MODIFY `appointment_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dentists`
--
ALTER TABLE `dentists`
  MODIFY `dentist_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `patients`
--
ALTER TABLE `patients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `services`
--
ALTER TABLE `services`
  MODIFY `service_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `testimonials`
--
ALTER TABLE `testimonials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `appointments`
--
ALTER TABLE `appointments`
  ADD CONSTRAINT `fk_dentist` FOREIGN KEY (`dentist_id`) REFERENCES `dentists` (`dentist_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

-- 001 Clinic security, scheduling, and visit data (MariaDB 10.4+).
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS gender VARCHAR(10) NOT NULL DEFAULT 'male',
    ADD COLUMN IF NOT EXISTS reset_token VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS reset_expiry DATETIME NULL,
    ADD COLUMN IF NOT EXISTS session_version INT NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS admin_authorized TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS google_subject VARCHAR(255) NULL,
    ADD UNIQUE INDEX IF NOT EXISTS uq_users_google_subject (google_subject);

ALTER TABLE patients
    ADD COLUMN IF NOT EXISTS gender VARCHAR(10) NOT NULL DEFAULT 'male',
    ADD COLUMN IF NOT EXISTS user_id INT NULL,
    ADD UNIQUE INDEX IF NOT EXISTS uq_patients_user (user_id),
    ADD FOREIGN KEY IF NOT EXISTS fk_patients_account (user_id) REFERENCES users(id) ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS dentist_schedules (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    dentist_id INT NOT NULL,
    day_of_week VARCHAR(20) NOT NULL,
    CONSTRAINT fk_schedule_dentist FOREIGN KEY (dentist_id) REFERENCES dentists(dentist_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE dentist_schedules
    ADD COLUMN IF NOT EXISTS start_time TIME NOT NULL DEFAULT '08:00:00',
    ADD COLUMN IF NOT EXISTS end_time TIME NOT NULL DEFAULT '18:00:00',
    ADD INDEX IF NOT EXISTS ix_schedule_dentist_day (dentist_id, day_of_week);

ALTER TABLE appointments
    ADD COLUMN IF NOT EXISTS performed_services VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS visit_details TEXT NULL,
    ADD COLUMN IF NOT EXISTS completed_at DATETIME NULL,
    ADD COLUMN IF NOT EXISTS archived TINYINT(1) NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS ix_appointments_slot (dentist_id, appointment_date, appointment_time, status),
    ADD INDEX IF NOT EXISTS ix_appointments_patient_status (patient_id, status, appointment_date);

ALTER TABLE services ALTER COLUMN name SET DEFAULT '';
