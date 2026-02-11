-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 18, 2025 at 03:41 AM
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
-- Database: `april_attendance`
--

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `attendance_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `session_type` enum('lecture','lab') DEFAULT NULL,
  `status` enum('Present','Absent','Late','Excused') NOT NULL,
  `remarks` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `classes`
--

CREATE TABLE `classes` (
  `class_id` int(11) NOT NULL,
  `course_code` varchar(20) NOT NULL,
  `course_name` varchar(100) NOT NULL,
  `section` varchar(10) NOT NULL,
  `year_level` int(11) NOT NULL,
  `term_id` int(11) NOT NULL,
  `school_year_id` int(11) NOT NULL,
  `class_type` enum('lecture','lecture_lab') NOT NULL,
  `assigned_teacher_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `classes`
--

INSERT INTO `classes` (`class_id`, `course_code`, `course_name`, `section`, `year_level`, `term_id`, `school_year_id`, `class_type`, `assigned_teacher_id`) VALUES
(1, 'CS303', 'Testing Networks and Communicaton', 'BSCS3A', 3, 1, 1, 'lecture', 2),
(2, 'CS303', 'Testing Networks and Communicaton', 'BSCS3A', 3, 1, 1, 'lecture_lab', 2),
(3, 'CS303', 'TestingNetworks and Communicaton', 'BSCS3A', 3, 1, 1, 'lecture_lab', 2),
(4, 'CS303', 'Networks and Communicaton', 'BSCS3A', 3, 1, 1, 'lecture_lab', 2);

-- --------------------------------------------------------

--
-- Table structure for table `school_years`
--

CREATE TABLE `school_years` (
  `year_id` int(11) NOT NULL,
  `school_year` varchar(9) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `school_years`
--

INSERT INTO `school_years` (`year_id`, `school_year`) VALUES
(1, '2024-2025');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `student_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `student_number` varchar(20) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `middle_name` varchar(50) DEFAULT NULL,
  `gender` enum('Male','Female','Other') DEFAULT NULL,
  `contact` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`student_id`, `class_id`, `student_number`, `first_name`, `last_name`, `middle_name`, `gender`, `contact`, `address`) VALUES
(1, 1, '', 'Mij Ryan', 'Bitao', '', '', '', ''),
(2, 1, '', 'Michael Angelo Javillo', 'Buganan', '', '', '', ''),
(3, 1, '', 'Franz Gann Marc Viado', 'Bugasto', '', '', '', ''),
(4, 1, '', 'Rose Anne Dollente', 'Chico', '', '', '', ''),
(5, 1, '', 'Angelette Hallascon', 'Cortez', '', '', '', ''),
(6, 1, '', 'Kezia Mae Ordo?ez', 'Costales', '', '', '', ''),
(7, 1, '', 'Marjorie Kate Choy-awen', 'De Guzman', '', '', '', ''),
(8, 1, '', 'Daisyrie Fernando', 'Fernando', '', '', '', ''),
(9, 1, '', 'Gian Carlo Marquez', 'Gacilan', '', '', '', ''),
(10, 1, '', 'John Jeico Valdez', 'Gacusana', '', '', '', ''),
(11, 1, '', 'Mark Jasper Celino', 'Gacutan', '', '', '', ''),
(12, 1, '', 'Mark Jester Celino', 'Gacutan', '', '', '', ''),
(13, 1, '', 'Sophia Nicole Mecos', 'Gamata', '', '', '', ''),
(14, 1, '', 'Ishiel Mishma Siwa', 'Ganaban', '', '', '', ''),
(15, 1, '', 'Justine Gallardo', 'Gani', '', '', '', ''),
(16, 1, '', 'Aries Escalona', 'Gaoat', '', '', '', ''),
(17, 1, '', 'Jerwin Arquero', 'Gaoat', '', '', '', ''),
(18, 1, '', 'Bhlezzie Joy Mangay-ayam', 'Garbin', '', '', '', ''),
(19, 1, '', 'Felicity Bhlezz Mangay-ayam', 'Garbin', '', '', '', ''),
(20, 1, '', 'Ailyn Lucina', 'Gasatan', '', '', '', ''),
(21, 1, '', 'Karl Lowie Estabillo', 'Inay', '', '', '', ''),
(22, 1, '', 'Eloisa Joy Villanueva', 'Josue', '', '', '', ''),
(23, 1, '', 'John Bryan Delos Santos', 'Lomuntad', '', '', '', ''),
(24, 1, '', 'Heleina Paula Gaboy', 'Molina', '', '', '', ''),
(25, 1, '', 'Allyza Jamandre', 'Nantuna', '', '', '', ''),
(26, 1, '', 'Ralph Carlo Haduca', 'Pano', '', '', '', ''),
(27, 1, '', 'Warren Moskito', 'Piano', '', '', '', ''),
(28, 1, '', 'Jan Adriel Tabao', 'Pilayan', '', '', '', ''),
(29, 1, '', 'Shaina Mae Poquiz', 'Rabang', '', '', '', ''),
(30, 1, '', 'John Paul Tanjay', 'Ramirez', '', '', '', ''),
(31, 1, '', 'Richard Michael Victorio', 'Ramos', '', '', '', ''),
(32, 1, '', 'Rzhyl Greta Carino', 'Ramos', '', '', '', ''),
(33, 1, '', 'Adriane Bhea Ramirez', 'Solmoro', '', '', '', ''),
(34, 1, '', 'Patricia Galaites', 'Valdez', '', '', '', ''),
(35, 2, '', 'Mij Ryan', 'Bitao', '', '', '', ''),
(36, 2, '', 'Michael Angelo Javillo', 'Buganan', '', '', '', ''),
(37, 2, '', 'Franz Gann Marc Viado', 'Bugasto', '', '', '', ''),
(38, 2, '', 'Rose Anne Dollente', 'Chico', '', '', '', ''),
(39, 2, '', 'Angelette Hallascon', 'Cortez', '', '', '', ''),
(40, 2, '', 'Kezia Mae Ordo?ez', 'Costales', '', '', '', ''),
(41, 2, '', 'Marjorie Kate Choy-awen', 'De Guzman', '', '', '', ''),
(42, 2, '', 'Daisyrie Fernando', 'Fernando', '', '', '', ''),
(43, 2, '', 'Gian Carlo Marquez', 'Gacilan', '', '', '', ''),
(44, 2, '', 'John Jeico Valdez', 'Gacusana', '', '', '', ''),
(45, 2, '', 'Mark Jasper Celino', 'Gacutan', '', '', '', ''),
(46, 2, '', 'Mark Jester Celino', 'Gacutan', '', '', '', ''),
(47, 2, '', 'Sophia Nicole Mecos', 'Gamata', '', '', '', ''),
(48, 2, '', 'Ishiel Mishma Siwa', 'Ganaban', '', '', '', ''),
(49, 2, '', 'Justine Gallardo', 'Gani', '', '', '', ''),
(50, 2, '', 'Aries Escalona', 'Gaoat', '', '', '', ''),
(51, 2, '', 'Jerwin Arquero', 'Gaoat', '', '', '', ''),
(52, 2, '', 'Bhlezzie Joy Mangay-ayam', 'Garbin', '', '', '', ''),
(53, 2, '', 'Felicity Bhlezz Mangay-ayam', 'Garbin', '', '', '', ''),
(54, 2, '', 'Ailyn Lucina', 'Gasatan', '', '', '', ''),
(55, 2, '', 'Karl Lowie Estabillo', 'Inay', '', '', '', ''),
(56, 2, '', 'Eloisa Joy Villanueva', 'Josue', '', '', '', ''),
(57, 2, '', 'John Bryan Delos Santos', 'Lomuntad', '', '', '', ''),
(58, 2, '', 'Heleina Paula Gaboy', 'Molina', '', '', '', ''),
(59, 2, '', 'Allyza Jamandre', 'Nantuna', '', '', '', ''),
(60, 2, '', 'Ralph Carlo Haduca', 'Pano', '', '', '', ''),
(61, 2, '', 'Warren Moskito', 'Piano', '', '', '', ''),
(62, 2, '', 'Jan Adriel Tabao', 'Pilayan', '', '', '', ''),
(63, 2, '', 'Shaina Mae Poquiz', 'Rabang', '', '', '', ''),
(64, 2, '', 'John Paul Tanjay', 'Ramirez', '', '', '', ''),
(65, 2, '', 'Richard Michael Victorio', 'Ramos', '', '', '', ''),
(66, 2, '', 'Rzhyl Greta Carino', 'Ramos', '', '', '', ''),
(67, 2, '', 'Adriane Bhea Ramirez', 'Solmoro', '', '', '', ''),
(68, 2, '', 'Patricia Galaites', 'Valdez', '', '', '', ''),
(69, 3, 'IS -23-00022', 'Mij Ryan', 'Bitao', '', '', '', ''),
(70, 3, 'IS -23-01559', 'Michael Angelo Javillo', 'Buganan', '', '', '', ''),
(71, 3, 'IS -23-01530', 'Franz Gann Marc Viado', 'Bugasto', '', '', '', ''),
(72, 3, 'IS -23-00330', 'Rose Anne Dollente', 'Chico', '', '', '', ''),
(73, 3, 'IS -23-00337', 'Angelette Hallascon', 'Cortez', '', '', '', ''),
(74, 3, 'NLP-22-00807', 'Kezia Mae Ordo?ez', 'Costales', '', '', '', ''),
(75, 3, 'IS -23-00338', 'Marjorie Kate Choy-awen', 'De Guzman', '', '', '', ''),
(76, 3, 'IS -23-00149', 'Daisyrie Fernando', 'Fernando', '', '', '', ''),
(77, 3, 'IS -23-01244', 'Gian Carlo Marquez', 'Gacilan', '', '', '', ''),
(78, 3, 'NLP-22-00302', 'John Jeico Valdez', 'Gacusana', '', '', '', ''),
(79, 3, 'IS -23-01897', 'Mark Jasper Celino', 'Gacutan', '', '', '', ''),
(80, 3, 'IS -23-01893', 'Mark Jester Celino', 'Gacutan', '', '', '', ''),
(81, 3, 'IS -23-00267', 'Sophia Nicole Mecos', 'Gamata', '', '', '', ''),
(82, 3, 'IS -23-01189', 'Ishiel Mishma Siwa', 'Ganaban', '', '', '', ''),
(83, 3, 'IS -23-00399', 'Justine Gallardo', 'Gani', '', '', '', ''),
(84, 3, 'IS -23-00577', 'Aries Escalona', 'Gaoat', '', '', '', ''),
(85, 3, 'IS -23-00569', 'Jerwin Arquero', 'Gaoat', '', '', '', ''),
(86, 3, 'IS -23-01101', 'Bhlezzie Joy Mangay-ayam', 'Garbin', '', '', '', ''),
(87, 3, 'IS -23-01099', 'Felicity Bhlezz Mangay-ayam', 'Garbin', '', '', '', ''),
(88, 3, 'IS -23-00503', 'Ailyn Lucina', 'Gasatan', '', '', '', ''),
(89, 3, 'IS -23-01439', 'Karl Lowie Estabillo', 'Inay', '', '', '', ''),
(90, 3, 'IS -23-00512', 'Eloisa Joy Villanueva', 'Josue', '', '', '', ''),
(91, 3, 'IS -23-00339', 'John Bryan Delos Santos', 'Lomuntad', '', '', '', ''),
(92, 3, 'IS -23-00433', 'Heleina Paula Gaboy', 'Molina', '', '', '', ''),
(93, 3, 'IS -23-00499', 'Allyza Jamandre', 'Nantuna', '', '', '', ''),
(94, 3, 'IS -23-00094', 'Ralph Carlo Haduca', 'Pano', '', '', '', ''),
(95, 3, 'IS -23-00099', 'Warren Moskito', 'Piano', '', '', '', ''),
(96, 3, 'IS -23-00361', 'Jan Adriel Tabao', 'Pilayan', '', '', '', ''),
(97, 3, 'IS -23-00432', 'Shaina Mae Poquiz', 'Rabang', '', '', '', ''),
(98, 3, 'IS -23-00509', 'John Paul Tanjay', 'Ramirez', '', '', '', ''),
(99, 3, 'IS -23-00103', 'Richard Michael Victorio', 'Ramos', '', '', '', ''),
(100, 3, 'IS -23-00445', 'Rzhyl Greta Carino', 'Ramos', '', '', '', ''),
(101, 3, 'IS -23-00506', 'Adriane Bhea Ramirez', 'Solmoro', '', '', '', ''),
(102, 3, 'IS -23-00150', 'Patricia Galaites', 'Valdez', '', '', '', '');

-- --------------------------------------------------------

--
-- Table structure for table `terms`
--

CREATE TABLE `terms` (
  `term_id` int(11) NOT NULL,
  `term_name` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `terms`
--

INSERT INTO `terms` (`term_id`, `term_name`) VALUES
(1, '1st Sem'),
(2, '2nd Sem'),
(3, 'Mid Year');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `role` enum('admin','teacher') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `password`, `fullname`, `role`) VALUES
(1, 'admin', '$2y$10$TV2gzxN.WPtZIywBZ1Hv5uYI22nI4qd3QYt5NLelMkuUDUlUPIqWa', 'Admin User', 'admin'),
(2, 'teacher', '$2y$10$w5cCZC9RU9YuVvmkfOl9D.cIjiha9E6WuHLj3h7CpwFN3F06AVU1G', 'April Evangelista', 'teacher');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`attendance_id`),
  ADD UNIQUE KEY `class_id` (`class_id`,`student_id`,`date`,`session_type`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `classes`
--
ALTER TABLE `classes`
  ADD PRIMARY KEY (`class_id`),
  ADD KEY `term_id` (`term_id`),
  ADD KEY `school_year_id` (`school_year_id`),
  ADD KEY `assigned_teacher_id` (`assigned_teacher_id`);

--
-- Indexes for table `school_years`
--
ALTER TABLE `school_years`
  ADD PRIMARY KEY (`year_id`),
  ADD UNIQUE KEY `school_year` (`school_year`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`student_id`),
  ADD KEY `class_id` (`class_id`);

--
-- Indexes for table `terms`
--
ALTER TABLE `terms`
  ADD PRIMARY KEY (`term_id`),
  ADD UNIQUE KEY `term_name` (`term_name`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `attendance_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `classes`
--
ALTER TABLE `classes`
  MODIFY `class_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `school_years`
--
ALTER TABLE `school_years`
  MODIFY `year_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `student_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=103;

--
-- AUTO_INCREMENT for table `terms`
--
ALTER TABLE `terms`
  MODIFY `term_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`class_id`),
  ADD CONSTRAINT `attendance_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`);

--
-- Constraints for table `classes`
--
ALTER TABLE `classes`
  ADD CONSTRAINT `classes_ibfk_1` FOREIGN KEY (`term_id`) REFERENCES `terms` (`term_id`),
  ADD CONSTRAINT `classes_ibfk_2` FOREIGN KEY (`school_year_id`) REFERENCES `school_years` (`year_id`),
  ADD CONSTRAINT `classes_ibfk_3` FOREIGN KEY (`assigned_teacher_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `students`
--
ALTER TABLE `students`
  ADD CONSTRAINT `students_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`class_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
