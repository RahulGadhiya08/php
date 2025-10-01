-- Database: airstro_db
-- Full SQL schema + sample data for Airstro Flight Booking System

-- DROP DATABASE IF EXISTS `airstro_db`;
-- CREATE DATABASE `airstro_db`;
-- USE `airstro_db`;

-- 1. Table for User/Admin Authentication
CREATE TABLE `users` (
    `user_id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'passenger') NOT NULL DEFAULT 'passenger',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Table for Airlines Management (Admin)
CREATE TABLE `airlines` (
    `airline_id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Table for Cities/Locations (Admin)
CREATE TABLE `cities` (
    `city_id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `city_name` VARCHAR(100) NOT NULL UNIQUE,
    `iata_code` VARCHAR(3) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Table for Flight Schedules (Admin)
CREATE TABLE `flights` (
    `flight_id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `flight_number` VARCHAR(10) NOT NULL UNIQUE,
    `airline_id` INT(11),
    `departure_city_id` INT(11),
    `arrival_city_id` INT(11),
    `departure_datetime` DATETIME NOT NULL,
    `arrival_datetime` DATETIME NOT NULL,
    `duration_minutes` INT(11) NOT NULL,
    `price_economy` DECIMAL(10, 2) NOT NULL,
    `total_seats` INT(11) NOT NULL,
    `available_seats` INT(11) NOT NULL,
    `status` ENUM('Scheduled', 'Departed', 'Arrived', 'Delayed', 'Cancelled', 'Issue') NOT NULL DEFAULT 'Scheduled',
    FOREIGN KEY (`airline_id`) REFERENCES `airlines`(`airline_id`),
    FOREIGN KEY (`departure_city_id`) REFERENCES `cities`(`city_id`),
    FOREIGN KEY (`arrival_city_id`) REFERENCES `cities`(`city_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Table for Bookings (Client interaction)
CREATE TABLE `bookings` (
    `booking_id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT(11),
    `flight_id` INT(11),
    `booking_reference` VARCHAR(15) NOT NULL UNIQUE,
    `booking_date` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `travel_class` VARCHAR(50) NOT NULL,
    `num_passengers` INT(11) NOT NULL,
    `total_amount` DECIMAL(10, 2) NOT NULL,
    `payment_status` ENUM('Paid', 'Pending', 'Failed') NOT NULL DEFAULT 'Pending',
    `ticket_status` ENUM('Confirmed', 'Cancelled') NOT NULL DEFAULT 'Confirmed',
    FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`),
    FOREIGN KEY (`flight_id`) REFERENCES `flights`(`flight_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Table for Passenger Details
CREATE TABLE `passengers` (
    `passenger_id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `booking_id` INT(11),
    `name` VARCHAR(100) NOT NULL,
    `contact` VARCHAR(20) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `date_of_birth` DATE NOT NULL,
    `seat_number` VARCHAR(10),
    `e_ticket_number` VARCHAR(30) NOT NULL UNIQUE,
    FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`booking_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Table for Payment Transactions
CREATE TABLE `payments` (
    `payment_id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `booking_id` INT(11) UNIQUE,
    `transaction_id` VARCHAR(50) NOT NULL UNIQUE,
    `amount` DECIMAL(10, 2) NOT NULL,
    `payment_method` VARCHAR(50) NOT NULL,
    `payment_date` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`booking_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. Table for Flight Issues (Admin management)
CREATE TABLE `flight_issues` (
    `issue_id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `flight_id` INT(11),
    `issue_description` TEXT NOT NULL,
    `reported_by` VARCHAR(100) NOT NULL,
    `issue_date` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`flight_id`) REFERENCES `flights`(`flight_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Sample Data Insertion
--

-- Initial Admin User (Password: admin123)
INSERT INTO `users` (`name`, `email`, `password`, `role`) VALUES 
('Airstro Administrator', 'admin@airstro.com', '$2y$10$wTf2M5gqZ1oQ8kH4i0O6vO3n5c7yS4R4pP.1P6zQGg0W4J8t/E.iP', 'admin');

-- Additional Users (Password: rahul123 / priya123)
INSERT INTO `users` (`name`, `email`, `password`, `role`) VALUES
('Rahul Mehta', 'rahul.mehta@example.com', '$2y$10$8wZEm5lExA7mC7xW3fnJie7D9RyVzZ0fVbHxeFSvIgwQZK4kVnA6C', 'passenger'),
('Priya Sharma', 'priya.sharma@example.com', '$2y$10$U91NnDhuFsiuUyoWkCjG4uJokZVTrK3rHMYu4hNwN6LRsZz4uX2hC', 'passenger');

-- Airlines
INSERT INTO `airlines` (`name`) VALUES 
('Airstro Air'), 
('Global Wings'), 
('SkyRoute');

-- Cities
INSERT INTO `cities` (`city_name`, `iata_code`) VALUES 
('New Delhi', 'DEL'), 
('Mumbai', 'BOM'), 
('Bangalore', 'BLR'),
('Dubai', 'DXB'),
('Singapore', 'SIN'),
('London', 'LHR');

-- Flight Schedules
SET @tomorrow_morning = DATE_ADD(CURDATE(), INTERVAL '1 08:00:00' DAY_SECOND);
SET @tomorrow_afternoon = DATE_ADD(CURDATE(), INTERVAL '1 14:00:00' DAY_SECOND);
SET @day_after = DATE_ADD(CURDATE(), INTERVAL '2 20:00:00' DAY_SECOND);

INSERT INTO `flights` (`flight_number`, `airline_id`, `departure_city_id`, `arrival_city_id`, `departure_datetime`, `arrival_datetime`, `duration_minutes`, `price_economy`, `total_seats`, `available_seats`, `status`) VALUES
('AS101', 1, 1, 2, @tomorrow_morning, DATE_ADD(@tomorrow_morning, INTERVAL 150 MINUTE), 150, 4500.00, 100, 100, 'Scheduled'), -- DEL to BOM
('GW205', 2, 2, 4, @tomorrow_afternoon, DATE_ADD(@tomorrow_afternoon, INTERVAL 180 MINUTE), 180, 8900.00, 150, 150, 'Scheduled'), -- BOM to DXB
('SR303', 3, 3, 1, @day_after, DATE_ADD(@day_after, INTERVAL 180 MINUTE), 180, 5200.00, 120, 120, 'Scheduled'), -- BLR to DEL
('AS500', 1, 1, 5, DATE_ADD(CURDATE(), INTERVAL '3 10:00:00' DAY_SECOND), DATE_ADD(CURDATE(), INTERVAL '3 18:30:00' DAY_SECOND), 510, 15000.00, 200, 200, 'Scheduled'); -- DEL to SIN

-- Bookings
INSERT INTO `bookings` (`user_id`, `flight_id`, `booking_reference`, `travel_class`, `num_passengers`, `total_amount`, `payment_status`, `ticket_status`) VALUES
(2, 1, 'BKREF1001', 'Economy', 2, 9000.00, 'Paid', 'Confirmed'),
(3, 2, 'BKREF1002', 'Business', 1, 15000.00, 'Pending', 'Confirmed');

-- Passengers
INSERT INTO `passengers` (`booking_id`, `name`, `contact`, `email`, `date_of_birth`, `seat_number`, `e_ticket_number`) VALUES
(1, 'Rahul Mehta', '9876543210', 'rahul.mehta@example.com', '1995-04-10', '12A', 'ETK1001'),
(1, 'Neha Mehta', '9876501234', 'neha.mehta@example.com', '1997-08-25', '12B', 'ETK1002'),
(2, 'Priya Sharma', '9123456789', 'priya.sharma@example.com', '1993-11-15', '3C', 'ETK1003');

-- Payments
INSERT INTO `payments` (`booking_id`, `transaction_id`, `amount`, `payment_method`) VALUES
(1, 'TXN90001', 9000.00, 'Credit Card');

-- Flight Issues
INSERT INTO `flight_issues` (`flight_id`, `issue_description`, `reported_by`) VALUES
(2, 'Technical issue with aircraft scheduled for BOM → DXB', 'Ground Staff'),
(3, 'Weather delay expected for BLR → DEL flight', 'Operations Team');
