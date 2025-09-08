-- Drop existing database if it exists
DROP DATABASE IF EXISTS `app`;
CREATE DATABASE `app` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `app`;

-- Create tables and insert data
CREATE TABLE `user` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `roles` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`roles`)),
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_new` tinyint(1) NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `UNIQ_IDENTIFIER_EMAIL` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert users
INSERT INTO `user` (`id`, `email`, `roles`, `password`, `is_new`, `name`) VALUES
(5, 'benhassenilef20@gmail.com', '["ROLE_ADMIN"]', '$2y$13$sjB7VD3GYO3g6dT226AUjuiD58anENw4aFB31ACInZPwaoFar8xQ2', 0, 'raed'),
(12, 'admin@gmail.com', '["ROLE_ADMIN"]', '$2y$10$IIN1PNmKX3T2XkdrQ9S2ieFZjOxRbgyfmWhm3cqfAHWIQUJRmjOcS', 0, NULL),
(13, 'raedbouhali@gmail.com', '["ROLE_USER"]', '$2y$13$XwFq7q3mUSpsR/SGwV14i.CCcW7U6uSd58UkRUdqtb2.MiqtTPVMi', 0, NULL),
(26, 'raed@gmail.com', '["ROLE_ADMIN"]', '$2y$13$gsK6sYpKY4bnqtbSx8zifO6snc5saXcjPETNF9sEzEQPoSOBvm9Ge', 0, NULL),
(33, 'ilefbenhassen20@gmail.com', '["ROLE_RH"]', '$2y$13$8/2bk3fV0EfORLLt5FNUleZSMbqqgGxMUPj3SCrBWnBPGCYm5nQDe', 0, 'ilef'),
(34, 'tttt@gmail.com', '["ROLE_TECHNICIAN"]', '$2y$13$axmVEZGaj35ZUYnUom5BQePLWykcJsfU6YZqu3ahGpmwCqviCSLWO', 0, NULL);

-- Add other tables and data as needed
-- (Add the rest of your database structure and data here)

-- Add indexes and foreign keys
ALTER TABLE `user` AUTO_INCREMENT=35;
