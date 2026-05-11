-- Smart Parking Management System Database Schema
-- Created: 2026-02-22

CREATE DATABASE IF NOT EXISTS smart_parking CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smart_parking;

-- --------------------------------------------------------
-- Table: users
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id`         INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(100) NOT NULL,
  `email`      VARCHAR(150) NOT NULL UNIQUE,
  `password`   VARCHAR(255) NOT NULL,
  `phone`      VARCHAR(20) DEFAULT NULL,
  `role`       ENUM('admin','user') NOT NULL DEFAULT 'user',
  `status`     ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default admin account (password: Admin@123)
INSERT INTO `users` (`name`, `email`, `password`, `phone`, `role`) VALUES
('Administrator', 'admin@parking.com', '$2y$12$V0sX1DlFrmAYs.2tR3pq6uk8fh7Wf2F5d7HAdnH46eAZ7bkGa4eXW', '9999999999', 'admin');

-- --------------------------------------------------------
-- Table: vehicle_types
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `vehicle_types` (
  `id`   INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(50) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `vehicle_types` (`name`) VALUES ('Car'), ('Bike'), ('Truck');

-- --------------------------------------------------------
-- Table: parking_rates
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `parking_rates` (
  `id`              INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `vehicle_type_id` INT(11) UNSIGNED NOT NULL,
  `rate_per_hour`   DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  `updated_at`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`vehicle_type_id`) REFERENCES `vehicle_types`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `parking_rates` (`vehicle_type_id`, `rate_per_hour`) VALUES (1, 30.00), (2, 15.00), (3, 60.00);

-- --------------------------------------------------------
-- Table: parking_slots
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `parking_slots` (
  `id`              INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `slot_number`     VARCHAR(10) NOT NULL UNIQUE,
  `floor`           VARCHAR(10) NOT NULL DEFAULT 'G',
  `vehicle_type_id` INT(11) UNSIGNED NOT NULL,
  `status`          ENUM('available','booked','occupied') NOT NULL DEFAULT 'available',
  `created_at`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`vehicle_type_id`) REFERENCES `vehicle_types`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed 30 slots (Ground floor: 10 Car, 10 Bike, 5 Truck | Floor 1: 5 Car)
INSERT INTO `parking_slots` (`slot_number`, `floor`, `vehicle_type_id`) VALUES
('G-C01','G',1),('G-C02','G',1),('G-C03','G',1),('G-C04','G',1),('G-C05','G',1),
('G-C06','G',1),('G-C07','G',1),('G-C08','G',1),('G-C09','G',1),('G-C10','G',1),
('G-B01','G',2),('G-B02','G',2),('G-B03','G',2),('G-B04','G',2),('G-B05','G',2),
('G-B06','G',2),('G-B07','G',2),('G-B08','G',2),('G-B09','G',2),('G-B10','G',2),
('G-T01','G',3),('G-T02','G',3),('G-T03','G',3),('G-T04','G',3),('G-T05','G',3),
('1-C01','1',1),('1-C02','1',1),('1-C03','1',1),('1-C04','1',1),('1-C05','1',1);

-- --------------------------------------------------------
-- Table: bookings
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `bookings` (
  `id`             INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`        INT(11) UNSIGNED NOT NULL,
  `slot_id`        INT(11) UNSIGNED NOT NULL,
  `vehicle_number` VARCHAR(20) NOT NULL,
  `vehicle_type_id`INT(11) UNSIGNED NOT NULL,
  `status`         ENUM('pending','confirmed','completed','cancelled') NOT NULL DEFAULT 'pending',
  `booked_at`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `confirmed_at`   TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`slot_id`) REFERENCES `parking_slots`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`vehicle_type_id`) REFERENCES `vehicle_types`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: vehicle_logs  (entry/exit tracking)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `vehicle_logs` (
  `id`         INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` INT(11) UNSIGNED NOT NULL,
  `entry_time` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `exit_time`  TIMESTAMP NULL DEFAULT NULL,
  `duration_minutes` INT(11) UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: payments
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `payments` (
  `id`             INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id`     INT(11) UNSIGNED NOT NULL,
  `amount`         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `method`         ENUM('cash','online') NOT NULL DEFAULT 'cash',
  `status`         ENUM('pending','paid','failed') NOT NULL DEFAULT 'pending',
  `paid_at`        TIMESTAMP NULL DEFAULT NULL,
  `created_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
