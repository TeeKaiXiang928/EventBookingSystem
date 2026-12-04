-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 29, 2026 at 08:48 AM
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
-- Database: `eventmanagementsystem_new`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `AdminID` varchar(10) NOT NULL,
  `AdminName` varchar(100) NOT NULL,
  `Email` varchar(100) NOT NULL,
  `Password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`AdminID`, `AdminName`, `Email`, `Password`) VALUES
('A0001', 'System Administrator', 'admin@example.com', '$2y$10$LVH7Md6JOns.Q3JFwVl1GuFvIOAYca.slhIDA/7RNvBmqnRWmD6Li');

-- --------------------------------------------------------

--
-- Table structure for table `booking`
--

CREATE TABLE `booking` (
  `BookingID` varchar(10) NOT NULL,
  `StudentID` varchar(10) NOT NULL,
  `EventID` varchar(10) NOT NULL,
  `BookingDate` date NOT NULL,
  `Status` varchar(10) NOT NULL DEFAULT 'Pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `booking`
--

INSERT INTO `booking` (`BookingID`, `StudentID`, `EventID`, `BookingDate`, `Status`) VALUES
('B0001', 'S0002', 'E0002', '2026-11-27', 'Approved'),
('B0002', 'S0002', 'E0001', '2026-11-27', 'Pending');

-- --------------------------------------------------------

--
-- Table structure for table `event`
--

CREATE TABLE `event` (
  `EventID` varchar(10) NOT NULL,
  `EventName` varchar(100) NOT NULL,
  `StartDate` date NOT NULL,
  `EndDate` date NOT NULL,
  `StartTime` time NOT NULL,
  `EndTime` time NOT NULL,
  `Venue` varchar(100) NOT NULL,
  `Description` text DEFAULT NULL,
  `TotalSeats` int(11) NOT NULL,
  `AvailableSeats` int(11) NOT NULL,
  `RegFee` decimal(8,2) NOT NULL DEFAULT 0.00,
  `EventStatus` varchar(20) NOT NULL DEFAULT 'Upcoming',
  `SoftskillID` varchar(10) DEFAULT NULL
) ;

--
-- Dumping data for table `event`
--

INSERT INTO `event` (`EventID`, `EventName`, `StartDate`, `EndDate`, `StartTime`, `EndTime`, `Venue`, `Description`, `TotalSeats`, `AvailableSeats`, `RegFee`, `EventStatus`, `SoftskillID`) VALUES
('E0001', 'TARCIAN RUN 2026', '2026-12-15', '2026-12-15', '08:00:00', '14:00:00', 'TAR UMT', 'Annual charity run for students.', 500, 499, 25.00, 'Upcoming', 'SS0003'),
('E0002', 'Leadership Workshop', '2026-12-05', '2026-12-05', '14:00:00', '18:00:00', 'TAR UMT', 'A workshop to develop leadership skills.', 60, 59, 10.00, 'Upcoming', 'SS0001'),
('E0003', 'Public Speaking Talk', '2026-12-06', '2026-12-06', '10:00:00', '12:00:00', 'TAR UMT', 'A talk on public speaking and communication.', 100, 100, 0.00, 'Upcoming', 'SS0002');

-- --------------------------------------------------------

--
-- Table structure for table `payment`
--

CREATE TABLE `payment` (
  `PaymentID` varchar(10) NOT NULL,
  `BookingID` varchar(10) NOT NULL,
  `Amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `PaymentDate` date NOT NULL,
  `PaymentStatus` varchar(20) NOT NULL DEFAULT 'Pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `payment`
--

INSERT INTO `payment` (`PaymentID`, `BookingID`, `Amount`, `PaymentDate`, `PaymentStatus`) VALUES
('P0001', 'B0001', 10.00, '2026-11-27', 'Successful');

-- --------------------------------------------------------

--
-- Table structure for table `softskill`
--

CREATE TABLE `softskill` (
  `SoftskillID` varchar(10) NOT NULL,
  `SoftskillName` varchar(100) NOT NULL,
  `SoftSkillPoint` int(11) NOT NULL DEFAULT 0,
  `Description` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `softskill`
--

INSERT INTO `softskill` (`SoftskillID`, `SoftskillName`, `SoftSkillPoint`, `Description`) VALUES
('SS0001', 'Leadership', 2, 'Ability to lead and guide a team'),
('SS0002', 'Communication', 1, 'Ability to share ideas clearly and listen to others'),
('SS0003', 'Teamwork', 2, 'Ability to work effectively with other people');

-- --------------------------------------------------------

--
-- Table structure for table `student`
--

CREATE TABLE `student` (
  `StudentID` varchar(10) NOT NULL,
  `StudentName` varchar(100) NOT NULL,
  `Email` varchar(100) NOT NULL,
  `ContactNumber` varchar(15) DEFAULT NULL,
  `DateOfBirth` date DEFAULT NULL,
  `Password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `student`
--

INSERT INTO `student` (`StudentID`, `StudentName`, `Email`, `ContactNumber`, `DateOfBirth`, `Password`) VALUES
('S0001', 'James Choo Xuan Hao', 'james12@gmail.com', '0136221915', '2007-06-15', '$2y$10$tG.p/XW2H9kgY1TdpwMRkOPNGjGUDdhhcokJqWggkshXAK.uMOzum'),
('S0002', 'Tan Kok Cheng', 'Tankc@gmail.com', '0145563452', '2008-06-26', '$2y$10$92LAa22ZOm2SySRidnNeA.ejiPUGMGYMY0Pqn.gkS2f2gp3PbT6nK');

-- --------------------------------------------------------

--
-- Table structure for table `student_softskill`
--

CREATE TABLE `student_softskill` (
  `Student_SoftskillID` varchar(10) NOT NULL,
  `BookingID` varchar(10) NOT NULL,
  `AdminID` varchar(10) DEFAULT NULL,
  `RequestDate` date NOT NULL,
  `ApproveStatus` varchar(20) NOT NULL DEFAULT 'Pending',
  `ReviewDate` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `student_softskill`
--

INSERT INTO `student_softskill` (`Student_SoftskillID`, `BookingID`, `AdminID`, `RequestDate`, `ApproveStatus`, `ReviewDate`) VALUES
('SK0001', 'B0001', 'A0001', '2026-11-27', 'Approved', '2026-11-27');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`AdminID`),
  ADD UNIQUE KEY `Email` (`Email`);

--
-- Indexes for table `booking`
--
ALTER TABLE `booking`
  ADD PRIMARY KEY (`BookingID`),
  ADD UNIQUE KEY `uq_student_event` (`StudentID`,`EventID`),
  ADD KEY `fk_booking_event` (`EventID`);

--
-- Indexes for table `event`
--
ALTER TABLE `event`
  ADD PRIMARY KEY (`EventID`),
  ADD KEY `fk_event_softskill` (`SoftskillID`);

--
-- Indexes for table `payment`
--
ALTER TABLE `payment`
  ADD PRIMARY KEY (`PaymentID`),
  ADD UNIQUE KEY `BookingID` (`BookingID`);

--
-- Indexes for table `softskill`
--
ALTER TABLE `softskill`
  ADD PRIMARY KEY (`SoftskillID`);

--
-- Indexes for table `student`
--
ALTER TABLE `student`
  ADD PRIMARY KEY (`StudentID`),
  ADD UNIQUE KEY `Email` (`Email`);

--
-- Indexes for table `student_softskill`
--
ALTER TABLE `student_softskill`
  ADD PRIMARY KEY (`Student_SoftskillID`),
  ADD UNIQUE KEY `BookingID` (`BookingID`),
  ADD KEY `fk_ss_admin` (`AdminID`);

--
-- Constraints for dumped tables
--

--
-- Constraints for table `booking`
--
ALTER TABLE `booking`
  ADD CONSTRAINT `fk_booking_event` FOREIGN KEY (`EventID`) REFERENCES `event` (`EventID`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_booking_student` FOREIGN KEY (`StudentID`) REFERENCES `student` (`StudentID`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `event`
--
ALTER TABLE `event`
  ADD CONSTRAINT `fk_event_softskill` FOREIGN KEY (`SoftskillID`) REFERENCES `softskill` (`SoftskillID`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `payment`
--
ALTER TABLE `payment`
  ADD CONSTRAINT `fk_payment_booking` FOREIGN KEY (`BookingID`) REFERENCES `booking` (`BookingID`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `student_softskill`
--
ALTER TABLE `student_softskill`
  ADD CONSTRAINT `fk_ss_admin` FOREIGN KEY (`AdminID`) REFERENCES `admin` (`AdminID`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ss_booking` FOREIGN KEY (`BookingID`) REFERENCES `booking` (`BookingID`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
