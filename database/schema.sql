-- RideConnect – Smart Cab Booking System Database Schema
-- Database name: rideconnect_db

CREATE DATABASE IF NOT EXISTS `rideconnect_db`;
USE `rideconnect_db`;

-- 1. Users Table
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) UNIQUE NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `profile_picture` VARCHAR(255) DEFAULT 'default_avatar.png',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Admins Table
CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(100) UNIQUE NOT NULL,
  `email` VARCHAR(100) UNIQUE NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Drivers Table
CREATE TABLE IF NOT EXISTS `drivers` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) UNIQUE NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `status` ENUM('Available', 'Busy', 'Offline') DEFAULT 'Offline',
  `rating` DECIMAL(3, 2) DEFAULT 5.00,
  `avatar` VARCHAR(255) DEFAULT 'default_driver.png',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Vehicles Table
CREATE TABLE IF NOT EXISTS `vehicles` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `driver_id` INT UNIQUE,
  `vehicle_type` ENUM('Bike', 'Auto', 'Mini Cab', 'Sedan', 'SUV') NOT NULL,
  `model` VARCHAR(100) NOT NULL,
  `plate_number` VARCHAR(50) UNIQUE NOT NULL,
  `color` VARCHAR(50) NOT NULL,
  FOREIGN KEY (`driver_id`) REFERENCES `drivers`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Bookings Table
CREATE TABLE IF NOT EXISTS `bookings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `driver_id` INT DEFAULT NULL,
  `passenger_name` VARCHAR(100) NOT NULL,
  `mobile_number` VARCHAR(20) NOT NULL,
  `pickup_location` VARCHAR(255) NOT NULL,
  `destination` VARCHAR(255) NOT NULL,
  `pickup_date` DATE NOT NULL,
  `pickup_time` TIME NOT NULL,
  `passenger_count` INT DEFAULT 1,
  `luggage_option` VARCHAR(50) DEFAULT 'No Luggage',
  `vehicle_type` ENUM('Bike', 'Auto', 'Mini Cab', 'Sedan', 'SUV') NOT NULL,
  `distance` DECIMAL(5, 2) NOT NULL DEFAULT 0.00,
  `duration` INT NOT NULL DEFAULT 0, -- in minutes
  `fare` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  `status` ENUM('Pending', 'Accepted', 'Arrived', 'Active', 'Completed', 'Cancelled') DEFAULT 'Pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`driver_id`) REFERENCES `drivers`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Payments Table
CREATE TABLE IF NOT EXISTS `payments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `booking_id` INT NOT NULL,
  `payment_method` ENUM('Cash', 'UPI', 'Debit Card', 'Credit Card', 'Wallet') NOT NULL,
  `amount` DECIMAL(10, 2) NOT NULL,
  `payment_status` ENUM('Pending', 'Paid', 'Refunded') DEFAULT 'Pending',
  `transaction_id` VARCHAR(100) UNIQUE DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Reviews Table
CREATE TABLE IF NOT EXISTS `reviews` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `booking_id` INT UNIQUE NOT NULL,
  `rating` INT NOT NULL CHECK (`rating` >= 1 AND `rating` <= 5),
  `comment` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. Notifications Table
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT DEFAULT NULL,
  `driver_id` INT DEFAULT NULL,
  `title` VARCHAR(150) NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` TINYINT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`driver_id`) REFERENCES `drivers`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- SEED DATA
-- Default Hashed password is 'password123' -> $2y$10$7Z25.8t.d7e30d.m77N3m.vC2C.LgT9d07.T5608n84Bf5m7kP59y
-- --------------------------------------------------------

-- Seed Users
INSERT INTO `users` (`id`, `name`, `email`, `phone`, `password`, `profile_picture`) VALUES
(1, 'John Doe', 'john@example.com', '9876543210', '$2y$10$7Z25.8t.d7e30d.m77N3m.vC2C.LgT9d07.T5608n84Bf5m7kP59y', 'default_avatar.png'),
(2, 'Jane Smith', 'jane@example.com', '9876543211', '$2y$10$7Z25.8t.d7e30d.m77N3m.vC2C.LgT9d07.T5608n84Bf5m7kP59y', 'default_avatar.png');

-- Seed Admins
INSERT INTO `admins` (`id`, `username`, `email`, `password`) VALUES
(1, 'admin', 'admin@rideconnect.com', '$2y$10$7Z25.8t.d7e30d.m77N3m.vC2C.LgT9d07.T5608n84Bf5m7kP59y');

-- Seed Drivers
INSERT INTO `drivers` (`id`, `name`, `email`, `phone`, `password`, `status`, `rating`) VALUES
(1, 'Robert Johnson', 'robert@example.com', '9876543220', '$2y$10$7Z25.8t.d7e30d.m77N3m.vC2C.LgT9d07.T5608n84Bf5m7kP59y', 'Available', 4.8),
(2, 'Michael Brown', 'michael@example.com', '9876543221', '$2y$10$7Z25.8t.d7e30d.m77N3m.vC2C.LgT9d07.T5608n84Bf5m7kP59y', 'Available', 4.9),
(3, 'David Wilson', 'david@example.com', '9876543222', '$2y$10$7Z25.8t.d7e30d.m77N3m.vC2C.LgT9d07.T5608n84Bf5m7kP59y', 'Busy', 4.5),
(4, 'James Taylor', 'james@example.com', '9876543223', '$2y$10$7Z25.8t.d7e30d.m77N3m.vC2C.LgT9d07.T5608n84Bf5m7kP59y', 'Offline', 4.7);

-- Seed Vehicles for Drivers
INSERT INTO `vehicles` (`id`, `driver_id`, `vehicle_type`, `model`, `plate_number`, `color`) VALUES
(1, 1, 'Sedan', 'Toyota Camry', 'NY-5566-AB', 'Silver'),
(2, 2, 'SUV', 'Ford Explorer', 'NY-9900-CD', 'Black'),
(3, 3, 'Mini Cab', 'Honda Fit', 'NY-1122-EF', 'Red'),
(4, 4, 'Auto', 'Bajaj RE', 'NY-8844-GH', 'Yellow-Green');

-- Seed Bookings
INSERT INTO `bookings` (`id`, `user_id`, `driver_id`, `passenger_name`, `mobile_number`, `pickup_location`, `destination`, `pickup_date`, `pickup_time`, `passenger_count`, `luggage_option`, `vehicle_type`, `distance`, `duration`, `fare`, `status`, `created_at`) VALUES
(1, 1, 1, 'John Doe', '9876543210', 'Central Park', 'Times Square', '2026-07-01', '10:00:00', 1, 'Small Bag', 'Sedan', 3.5, 12, 120.00, 'Completed', '2026-07-01 10:00:00'),
(2, 1, 2, 'John Doe', '9876543210', 'Grand Central', 'JFK Airport', '2026-07-02', '14:30:00', 2, 'Multiple Bags', 'SUV', 28.2, 45, 650.00, 'Completed', '2026-07-02 14:30:00'),
(3, 2, NULL, 'Jane Smith', '9876543211', 'Brooklyn Bridge', 'Manhattan Museum', '2026-07-03', '18:00:00', 1, 'No Luggage', 'Bike', 5.0, 15, 75.00, 'Pending', '2026-07-03 18:00:00'),
(4, 2, 3, 'Jane Smith', '9876543211', 'Penn Station', 'Empire State Building', '2026-07-03', '19:15:00', 1, 'Medium Bag', 'Mini Cab', 1.8, 8, 90.00, 'Active', '2026-07-03 19:15:00');

-- Seed Payments
INSERT INTO `payments` (`id`, `booking_id`, `payment_method`, `amount`, `payment_status`, `transaction_id`, `created_at`) VALUES
(1, 1, 'UPI', 120.00, 'Paid', 'TXN100023401', '2026-07-01 10:15:00'),
(2, 2, 'Credit Card', 650.00, 'Paid', 'TXN100023402', '2026-07-02 15:20:00'),
(3, 4, 'Cash', 90.00, 'Pending', NULL, '2026-07-03 19:15:00');

-- Seed Reviews
INSERT INTO `reviews` (`id`, `booking_id`, `rating`, `comment`, `created_at`) VALUES
(1, 1, 5, 'Driver was very polite and vehicle was extremely clean. Highly recommended!', '2026-07-01 10:20:00'),
(2, 2, 4, 'Smooth ride, but traffic was bad near the airport. Excellent SUV though.', '2026-07-02 15:30:00');

-- Seed Notifications
INSERT INTO `notifications` (`id`, `user_id`, `driver_id`, `title`, `message`, `is_read`, `created_at`) VALUES
(1, 1, NULL, 'Ride Completed', 'Your ride from Central Park to Times Square has been completed. Review your driver!', 1, '2026-07-01 10:15:00'),
(2, 1, NULL, 'Payment Successful', 'Payment of $120.00 via UPI was successful.', 1, '2026-07-01 10:15:00'),
(3, 2, NULL, 'Ride Accepted', 'Your ride request has been accepted by David Wilson in Honda Fit (NY-1122-EF).', 0, '2026-07-03 19:16:00'),
(4, NULL, 3, 'New Ride Assigned', 'You have been assigned a ride request from Penn Station to Empire State.', 0, '2026-07-03 19:15:00');
