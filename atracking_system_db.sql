-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Feb 17, 2026 at 12:57 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `atracking_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_accounts`
--

CREATE TABLE `admin_accounts` (
  `account_id` int(11) NOT NULL,
  `fullname` varchar(200) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(100) NOT NULL,
  `designation` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_accounts`
--

INSERT INTO `admin_accounts` (`account_id`, `fullname`, `username`, `password`, `designation`) VALUES
(1, 'Kimji pogi', 'kimjis', '$2y$10$t8opUAcZk.POZFvz4ll/ReTdTFuh8vgtKvXPrJGrhg8XU.76h1rFm', 'Admin'),
(2, ' Robin', 'edwin', '$2y$10$VRBsNT1YCSCTfaXp1hnyrubr48E4XhuZJar6nwjLZI4onWVUbKoRi', 'Admin');

-- --------------------------------------------------------

--
-- Table structure for table `tbl_application`
--

CREATE TABLE `tbl_application` (
  `application_id` int(11) NOT NULL,
  `client_id` varchar(100) NOT NULL,
  `application_no` varchar(100) NOT NULL,
  `firstname` varchar(120) NOT NULL,
  `lastname` varchar(100) NOT NULL,
  `mi` varchar(10) NOT NULL,
  `address` varchar(250) NOT NULL,
  `unified_status` varchar(100) NOT NULL,
  `occupancy_status` varchar(50) NOT NULL,
  `requirements` varchar(250) NOT NULL,
  `occupancy_requirements` varchar(200) NOT NULL,
  `project_location` varchar(250) NOT NULL,
  `permit_name` varchar(200) NOT NULL,
  `bpermit_no` varchar(200) NOT NULL,
  `application_date` date NOT NULL,
  `message` longtext NOT NULL,
  `visit_schedule` varchar(200) NOT NULL,
  `permit_status` varchar(100) NOT NULL,
  `application_status` varchar(200) NOT NULL,
  `project_status` varchar(100) NOT NULL,
  `before_image` varchar(255) DEFAULT NULL,
  `after_image` varchar(255) DEFAULT NULL,
  `area_no` varchar(100) NOT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `zipcode` varchar(10) NOT NULL,
  `form_ownership` varchar(200) NOT NULL,
  `tin` varchar(20) NOT NULL,
  `city` varchar(100) NOT NULL,
  `scope_work` varchar(100) NOT NULL,
  `downloaded_type` varchar(255) DEFAULT NULL,
  `use_of_occupancy` varchar(50) NOT NULL DEFAULT '',
  `total_floor_area` decimal(10,2) NOT NULL DEFAULT 0.00,
  `lot_area` decimal(10,2) NOT NULL DEFAULT 0.00,
  `estimated_cost` decimal(15,2) NOT NULL DEFAULT 0.00,
  `inspector_supervisor` varchar(120) NOT NULL DEFAULT '',
  `prc_no` varchar(50) NOT NULL DEFAULT '',
  `ptr_no` varchar(50) NOT NULL DEFAULT '',
  `lot_owner_representative` varchar(120) NOT NULL DEFAULT '',
  `lot_owner_address` varchar(250) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_application`
--

INSERT INTO `tbl_application` (`application_id`, `client_id`, `application_no`, `firstname`, `lastname`, `mi`, `address`, `unified_status`, `occupancy_status`, `requirements`, `occupancy_requirements`, `project_location`, `permit_name`, `bpermit_no`, `application_date`, `message`, `visit_schedule`, `permit_status`, `application_status`, `project_status`, `before_image`, `after_image`, `area_no`, `start_date`, `end_date`, `zipcode`, `form_ownership`, `tin`, `city`, `scope_work`, `downloaded_type`, `use_of_occupancy`, `total_floor_area`, `lot_area`, `estimated_cost`, `inspector_supervisor`, `prc_no`, `ptr_no`, `lot_owner_representative`, `lot_owner_address`) VALUES
(62, '21', 'APP-2025-10-0001', 'Kimji', 'Morfe', 'C', 'Brgy 15 Dolores E, Samar', 'done', 'approved', 'requirements_62_20251018_051657', 'occupancy_62_20251018_052705', 'dolores e samar', 'Excavation', 'BP-2025-0001', '2025-10-18', 'thank you permit has approve', '2025-10-20', 'approved', 'done', 'project clear', NULL, NULL, 'AREA-2025-0001', '2025-10-21', '2025-10-31', '6817', 'paul andrie buna', '122433', 'Dolores E Samar', 'New Construction', NULL, '', 0.00, 0.00, 0.00, '', '', '', '', ''),
(63, '22', 'APP-2025-11-0001', 'Kimji', 'Kenji', 'C', 'brgy 10 dolores ', 'approved', 'approved', 'requirements_63_20251121_142204', '', 'dolores e samar', 'Occupancy', 'BP-2025-0001-1763731507', '2025-11-21', 'uh87g7', '2025-11-24', 'approved', 'done', 'done', NULL, NULL, 'AREA-2025-0002', '2025-11-24', '2025-11-21', '6817', 'paul andrie buna', '11224335', 'dolores E samar', 'New Construction', NULL, '', 0.00, 0.00, 0.00, '', '', '', '', ''),
(76, '32', 'APP-2026-02-0001', 'Andrew', 'Montes', 'T', 'Brgy 2 Dolores', 'approved', 'approved', 'Andrew_Files', '', 'dolores e samar', 'Excavation', 'BP-2026-0001-1770497030', '2026-02-05', 'Okey to pare', '2026-02-13', 'approved', 'approved', 'done', '1770497225_before_map_screenshot (1).png', '1770497225_after_IMG20260129115628.jpg', 'AREA-2026-0001', '2026-02-14', '2027-02-14', '0987', 'Iwan Ko', '0987654321', 'Dolores', 'New Construction', 'Demolition, Electrical', '', 0.00, 0.00, 0.00, '', '', '', '', ''),
(77, '34', 'APP-2026-02-0002', 'Jhon Chris', 'Paller', 'B', 'Roxas, 2 Dolores', 'approved', 'pending', 'Jhon_Files', '', 'dolores e samar', 'Excavation', 'BP-2026-0001-1771027962', '2026-02-14', 'Tuloy to ahh', '2026-02-21', 'approved', 'approved', 'for_review', '1771028192_before_image_2026-02-14_081630955.png', NULL, 'AREA-2026-0002', '2026-02-21', '2027-02-21', '6879', 'Corporation', '12927291281618', 'Dolores', 'Erection', 'Excavation', 'Industrial', 233343.00, 314234.00, 34123434.00, 'Paller', '12131331', '', 'Jhon Chris', 'Brgy 2 Dolores');

-- --------------------------------------------------------

--
-- Table structure for table `tbl_occupancy`
--

CREATE TABLE `tbl_occupancy` (
  `occupancy_id` int(11) NOT NULL,
  `client_id` varchar(100) NOT NULL,
  `bpermit_no` varchar(100) NOT NULL,
  `bpermitno_issued_date` date NOT NULL,
  `fsec_no` varchar(100) NOT NULL,
  `fsecno_issued_date` date NOT NULL,
  `application_date` date NOT NULL,
  `applicant_name` varchar(150) NOT NULL,
  `applicant_address` varchar(200) NOT NULL,
  `zipcode` varchar(20) NOT NULL,
  `contact` varchar(13) NOT NULL,
  `req_folder_path` varchar(255) NOT NULL,
  `project_name` varchar(150) NOT NULL,
  `project_location` varchar(255) NOT NULL,
  `char_of_occupancy` varchar(150) NOT NULL,
  `no_of_stores` varchar(100) NOT NULL,
  `no_of_units` varchar(50) NOT NULL,
  `total_gross_farea` varchar(20) NOT NULL,
  `completion_date` date NOT NULL,
  `comm_tax_certno` varchar(120) NOT NULL,
  `date_issued` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_occupancy`
--

INSERT INTO `tbl_occupancy` (`occupancy_id`, `client_id`, `bpermit_no`, `bpermitno_issued_date`, `fsec_no`, `fsecno_issued_date`, `application_date`, `applicant_name`, `applicant_address`, `zipcode`, `contact`, `req_folder_path`, `project_name`, `project_location`, `char_of_occupancy`, `no_of_stores`, `no_of_units`, `total_gross_farea`, `completion_date`, `comm_tax_certno`, `date_issued`) VALUES
(27, '21', 'BP-2025-0001', '2025-10-18', '', '2025-10-18', '2025-10-18', 'Kimji Morfe', 'brgy 10 dolores ', '', '09289165090', '', '', '', '', '', '', '', '0000-00-00', '', '0000-00-00'),
(28, '28', 'BP-2025-0001-1765943517', '2026-01-13', '', '2026-01-13', '2026-01-13', 'Mark Orbista', 'Brgy 2 Dolores E. Samar', '', '09876543212', '', '', '', '', '', '', '', '0000-00-00', '', '0000-00-00');

-- --------------------------------------------------------

--
-- Table structure for table `tbl_pendingpermits`
--

CREATE TABLE `tbl_pendingpermits` (
  `permit_id` int(11) NOT NULL,
  `client_id` varchar(100) NOT NULL,
  `bpermit_no` varchar(100) NOT NULL,
  `lastname` varchar(100) NOT NULL,
  `firstname` varchar(100) NOT NULL,
  `mi` varchar(100) NOT NULL,
  `tin` varchar(100) NOT NULL,
  `cons_owned` varchar(200) NOT NULL,
  `form_ownership` varchar(200) NOT NULL,
  `char_occupancy` varchar(200) NOT NULL,
  `telephone_no` varchar(200) NOT NULL,
  `address` longtext NOT NULL,
  `location_of_construction` longtext NOT NULL,
  `permit_name` varchar(200) NOT NULL,
  `date` date NOT NULL,
  `eggp_no` varchar(120) NOT NULL,
  `application_no` varchar(120) NOT NULL,
  `scope_work` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_pendingpermits`
--

INSERT INTO `tbl_pendingpermits` (`permit_id`, `client_id`, `bpermit_no`, `lastname`, `firstname`, `mi`, `tin`, `cons_owned`, `form_ownership`, `char_occupancy`, `telephone_no`, `address`, `location_of_construction`, `permit_name`, `date`, `eggp_no`, `application_no`, `scope_work`) VALUES
(48, '21', 'BP-2025-0001', 'Morfe', 'Kimji', 'C', '', 'edwin', 'hello', 'wefwe', '009154235014', 'Brgy 15 Dolores E, Samar', 'dolores e samar', 'Excavation', '2025-10-18', 'EGPP-2025-0001', 'APP-2025-10-0001', 'New Construction'),
(49, '22', 'BP-2025-0001-1763731507', 'Kenji', 'Kimji', 'C', '122-433-323-232', 'edwin', '', '', '', 'brgy 10 dolores ', 'dolores e samar', 'Excavation', '2025-11-21', 'EGPP-2025-0001-1763731507', 'APP-2025-11-0001', 'New Construction'),
(50, '23', 'BP-2025-0001-1763733198', 'Uy', 'Robin', 'T', '', '', '', '', '', 'Brgy 15 Dolores E, Samar', 'dolores e samar', 'Excavation', '2025-11-21', 'EGPP-2025-0001-1763733198', 'APP-2025-11-0002', 'New Construction'),
(51, '25', 'BP-2025-0001-1764797204', 'Orbista', 'Mercilyn', 'B', '', '', '', '', '', 'Brgy 15 Dolores E, Samar', 'dolores e samar', 'Excavation', '2025-12-03', 'EGPP-2025-0001-1764797204', 'APP-2025-12-0001', 'Renovation'),
(52, '23', 'BP-2025-0001-1764832712', 'Hello', 'World', 'C', '', 'edwin', 'hello', 'thankyou', '009154235014', 'brgy 2 dolores', 'dolores e samar', 'Excavation', '2025-12-04', 'EGPP-2025-0001-1764832712', 'APP-2025-12-0002', 'New Construction'),
(53, '23', 'BP-2025-0001-1765272065', 'Paller', 'Jhon Chris', 'T', '', 'edwin', 'hello', 'thankyou', '009154235014', 'brgy 10 dolores ', 'dolores e samar', 'Excavation', '2025-12-09', 'EGPP-2025-0001-1765272065', 'APP-2025-0001-1765272065', 'Repair'),
(54, '26', 'BP-2025-0001-1765272433', 'Paller', 'Mercilyn', 'O', '', 'JhonChris', 'JhonChri', 'hello', '09876543212', 'Brgy 15 Dolores E, Samar', 'brgy dolores', 'Excavation', '2025-12-09', 'EGPP-2025-0001-1765272433', 'APP-2025-12-0003', 'Repair'),
(55, '27', 'BP-2025-0001-1765713479', 'Paller', 'Jhon Chris', 'T', '', '', '', '', '', 'Brgy 15 Dolores E, Samar', 'Brg Dapdap, Dolores, Eastern Samar, Philippines', 'Excavation', '2025-12-14', 'EGPP-2025-0001-1765713479', 'APP-2025-12-0004', 'Renovation'),
(56, '28', 'BP-2025-0001-1765943517', 'Paller', 'Mark', 'P', '', 'JhonChris', 'hello', 'thankyou', '009154235014', 'Brgy 15 Dolores E, Samar', 'dolores e samar', 'Excavation', '2025-12-17', 'EGPP-2025-0001-1765943517', 'APP-2025-12-0005', 'New Construction'),
(57, '28', 'BP-2025-0001-1765943851', 'Paller', 'Mark', 'P', '', '', '', '', '', 'Brgy 15 Dolores E, Samar', 'dolores e samar', 'Excavation', '2025-12-17', 'EGPP-2025-0001-1765943851', 'APP-2025-0001-1765943851', 'New Construction'),
(58, '29', 'BP-2026-0001', 'Capstone', 'Client', 'E', '091-827-819-192', 'dsf', 'sdfsd', 'dsf', '', 'Brgy 2 Dolores E. Samar', 'sdfsdfsd', 'Excavation', '2026-01-26', 'EGPP-2026-0001', 'APP-2026-01-0002', 'New Construction'),
(59, '30', 'BP-2026-0001-1769448308', 'Paller', 'Client', 'E', '', '', '', '', '', 'Brgy 2 Dolores E. Samar', 'sdfsdfsd', 'Excavation', '2026-01-26', 'EGPP-2026-0001-1769448308', 'APP-2026-01-0003', 'Renovation'),
(60, '32', 'BP-2026-0001-1770497030', 'Montes', 'Andrew', 'T', '098-765-432-193', 'jhon', 'chris', 'hello', '09876543212', 'Brgy 2 Dolores', 'dolores e samar', 'Excavation', '2026-02-07', 'EGPP-2026-0001-1770497030', 'APP-2026-02-0001', 'New Construction'),
(61, '32', 'BP-2026-0001-1770497289', 'Montes', 'Andrew', 'T', '098-765-432-193', 'jhon', 'chris', 'hello', '09876543212', 'Brgy 2 Dolores', 'dolores e samar', 'Excavation', '2026-02-07', 'EGPP-2026-0001-1770497289', 'APP-2026-0001-1770497289', 'New Construction'),
(62, '34', 'BP-2026-0001-1771027962', 'Paller', 'Jhon Chris', 'B', '', 'jhon', 'chris', 'hello', '09876543212', 'Roxas, 2 Dolores', 'dolores e samar', 'Excavation', '2026-02-14', 'EGPP-2026-0001-1771027962', 'APP-2026-02-0002', 'Erection');

-- --------------------------------------------------------

--
-- Table structure for table `user_accounts`
--

CREATE TABLE `user_accounts` (
  `client_id` int(11) NOT NULL,
  `firstname` varchar(150) NOT NULL,
  `address` varchar(255) NOT NULL,
  `contact` varchar(13) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `lastname` varchar(100) NOT NULL,
  `mi` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_accounts`
--

INSERT INTO `user_accounts` (`client_id`, `firstname`, `address`, `contact`, `email`, `password`, `lastname`, `mi`) VALUES
(21, 'Kimji', 'brgy 10 dolores ', '09289165090', 'Kimji122@gmail.com', '$2y$10$z0nI163lXmkKld5KvPkFxuTG4e2VajgpxaB0vHpDWvXpkk/tyq9jq', 'Morfe', 'C'),
(22, 'Robin', 'brgy 10 dolores ', '09092202156', 'james@gmail.com', '$2y$10$..sAAoOkI4Y9U14ifNd./OGPBJV3zEzNyCzjH9kcrx397yOHN4Kni', 'Kenji', 'C'),
(23, 'Jhon Chris', 'Brgy 2 Dolores E. Samar', '09154235014', 'paller@gmail.com', '$2y$10$kMK0OQcAFaptdXeqIULwmOm4XOQF35fRX2TLrRsLeilGuwHKMYF0m', 'Paller', 'T'),
(24, 'Kimji', 'brgy 10 dolores ', '09289165090', 'loreto@gmail.com', '$2y$10$vRAJrRkSOn9gObXlIiuYDuRXzUx1sJeSFKe0agpZ8k3FCP3TVKl2y', 'Morfe', 'C'),
(25, 'Mercilyn', 'Brgy 2 Dolores E. Samar', '09544678344', 'mercy@gmail.com', '$2y$10$k0Z86emez26DpMvQQwjqaeSi/Mb.yzytbrzzUKbeMB/OWk8Budqnu', 'Orbista', 'B'),
(26, 'Mercilyn', 'Brgy 15 Dolores E, Samar', '09631299099', 'orbista@gmail.com', '$2y$10$pvUEmNU1UKmha5Zf5NQBJuxEnOEEnnczE8thdYkfVsUUfv2h4G3A6', 'Paller', 'O'),
(27, 'Jhon Chris', 'Brgy 2 Dolores E. Samar', '09876543213', 'jhonchris@gmail.com', '$2y$10$Dga.2Gy2fFELZ4CbTwqH2u4Np5/SHw.jdaB2mIvCFnan9u54aNW0.', 'Paller', 'T'),
(28, 'Mark', 'Brgy 2 Dolores E. Samar', '09876543212', 'mark@gmail.com', '$2y$10$lb5DOonqCXxwCQE36/anC.mkbwhB4XcalKeXE8feT8y.qV0UZFmKa', 'Orbista', 'P'),
(29, 'Client', 'Brgy 2 Dolores E. Samar', '09876543212', 'capstone@gmail.com', '$2y$10$7uwMLSE7qiEo9ab/xqE2x.8eH4pAjxSbyEczErGwrm6XuUNNhNaMm', 'Capstone', 'E'),
(30, 'Client', 'Brgy 2 Dolores E. Samar', '09876543212', 'paller2004@gmail.com', '$2y$10$FcTPeYhswqRBRwqebqqRt.MQbG93Vwlzw2OdhSbUWRNb.AW2LZdqa', 'Paller', 'T'),
(31, 'HELLO', 'Brgy 2 Dolores E. Samar', '09876543212', 'HELLO@gmail.com', '$2y$10$.7VkBeHivub9./GFdGmCcuJc3ceAhw7wZ54fGAt976.5r0JDO1n.G', 'WORLD', 'M'),
(32, 'Andrew', 'Brgy 2 Dolores', '09876543212', 'andrew2004@gmail.com', '$2y$10$/NTOtDmK9UmWZRmdTj8bc.VFgahQu9CwzQmf4zw.hjbdB10OoFE4.', 'Montes', 'T'),
(33, 'Mercilyn', 'brgy dalid', '09876979797', 'orbista1@gmail.com', '$2y$10$kp9jzGnM4AjpSDTMpT9D1e0j7XxWIuebl.lhFFasdS4RIMoOu4nx.', 'Orbista', 'P'),
(34, 'Jhon Chris', 'Brgy 2 Dolores E. Samar', '09876543212', 'jhon@gmail.com', '$2y$10$tz6vKcwZlkYGoCHOQ1G8fOf9/A77xOQTuxHINhYMbfU/fGuDM2JMe', 'Paller', 'T');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_accounts`
--
ALTER TABLE `admin_accounts`
  ADD PRIMARY KEY (`account_id`);

--
-- Indexes for table `tbl_application`
--
ALTER TABLE `tbl_application`
  ADD PRIMARY KEY (`application_id`),
  ADD UNIQUE KEY `application_no` (`application_no`),
  ADD UNIQUE KEY `application_id` (`application_id`,`client_id`);

--
-- Indexes for table `tbl_occupancy`
--
ALTER TABLE `tbl_occupancy`
  ADD PRIMARY KEY (`occupancy_id`);

--
-- Indexes for table `tbl_pendingpermits`
--
ALTER TABLE `tbl_pendingpermits`
  ADD PRIMARY KEY (`permit_id`);

--
-- Indexes for table `user_accounts`
--
ALTER TABLE `user_accounts`
  ADD PRIMARY KEY (`client_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_accounts`
--
ALTER TABLE `admin_accounts`
  MODIFY `account_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `tbl_application`
--
ALTER TABLE `tbl_application`
  MODIFY `application_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=78;

--
-- AUTO_INCREMENT for table `tbl_occupancy`
--
ALTER TABLE `tbl_occupancy`
  MODIFY `occupancy_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `tbl_pendingpermits`
--
ALTER TABLE `tbl_pendingpermits`
  MODIFY `permit_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=63;

--
-- AUTO_INCREMENT for table `user_accounts`
--
ALTER TABLE `user_accounts`
  MODIFY `client_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
