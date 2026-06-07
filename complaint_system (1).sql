-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 01, 2026 at 05:40 AM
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
-- Database: `complaint_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `complaints`
--

CREATE TABLE `complaints` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `category` enum('road','trash','water','electricity','other') DEFAULT 'other',
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `image_filename` varchar(255) DEFAULT '',
  `status` enum('pending','in_progress','resolved') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `complaints`
--

INSERT INTO `complaints` (`id`, `user_id`, `category`, `title`, `description`, `image_filename`, `status`, `created_at`) VALUES
(1, 1, 'trash', 'sadsadas', 'asdsada', '', 'resolved', '2026-04-22 06:52:26'),
(6, 5, 'road', 'asdasd', 'tite', '1778910600_1220.png', 'resolved', '2026-05-16 05:50:00'),
(7, 5, 'trash', 'asdasd', 'asdasdsad', '1778911791_8331.jpg', 'resolved', '2026-05-16 06:09:51'),
(8, 5, 'other', 'sadasd', 'sdaddada', '1778912137_9735.jpeg', 'resolved', '2026-05-16 06:15:37'),
(9, 5, 'other', '232', 'sdasda', '1778915456_1925.jpeg', 'resolved', '2026-05-16 07:10:56'),
(10, 7, 'water', 'gg', 'trtr', '1779509905_8052.jpg', 'resolved', '2026-05-23 04:18:25'),
(11, 4, '', 'many litter on the floor the section doesnt ', 'litter trash many so kulat so dumi', '1780207472_9455.png', 'pending', '2026-05-31 06:04:32');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('user','admin') DEFAULT 'user',
  `address` varchar(255) DEFAULT NULL,
  `birthdate` date DEFAULT NULL,
  `gender` enum('male','female') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `address`, `birthdate`, `gender`, `created_at`) VALUES
(1, 'abhidave', 'tanabhidave@gmail.com', '$2y$10$CMv7f6Fez4QL/MDN7xkFKuHTo/GDPyEGZbnZZpcfmcBXB9YM03RTS', 'admin', NULL, NULL, NULL, '2026-04-22 06:52:07'),
(4, 'abhidave2', 'abhidave@gmail.com', '$2y$10$BkaoCqyKkZb2.klHpTfycODa/FOYCPKLFWsog7/Nz0/A/kfoqyRqu', 'user', 'naic,cavite pasinaya west', '2004-10-20', 'male', '2026-04-22 10:43:44'),
(5, 'lhaira', 'lhaira@gmail.com', '$2y$10$mtehNn34x4ORgXEy4b7jHOsZJ/iIhBmfYJ6k45TcfBFMKDL1HxPvm', 'user', 'block 90 lot 13 pasinaya west', '2026-05-16', 'male', '2026-05-16 05:49:23'),
(6, 'lhaira', 'sad@gmail.com', '$2y$10$LT2.xtfunXCY0tkR3JtIYOJ91ffiKbF5SYuyod2QmpEHSj9yOsixK', 'user', 'block 90 lot 13 pasinaya west', '2026-05-16', 'female', '2026-05-23 04:16:14'),
(7, 'lhaira2', 'sd@gmail.com', '$2y$10$cB1QytwJBuzQGe1hcBYyEu.xWtzjF9fPJHawNTHvhDWAtl7eOjdBO', 'user', 'block 90 lot 13 pasinaya west', '2026-05-16', 'female', '2026-05-23 04:17:11');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `complaints`
--
ALTER TABLE `complaints`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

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
-- AUTO_INCREMENT for table `complaints`
--
ALTER TABLE `complaints`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `complaints`
--
ALTER TABLE `complaints`
  ADD CONSTRAINT `complaints_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
