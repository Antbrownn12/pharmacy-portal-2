-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Nov 30, 2026 at 02:16 AM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.0.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `pharmacy_portal_db`
--

DELIMITER $$
--
-- Procedures
--
CREATE  PROCEDURE `AddOrUpdateUser` (IN `p_userName` VARCHAR(50), IN `p_contactInfo` VARCHAR(225), IN `p_userType` VARCHAR(20))   BEGIN
    IF p_userName IS NULL OR TRIM(p_userName) = '' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Username is required';
    END IF;

    IF p_userType IS NULL OR p_userType NOT IN ('patient', 'pharmacist') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'User type must be patient or pharmacist';
    END IF;

    INSERT INTO `Users` (`userName`, `contactInfo`, `userType`)
    VALUES (TRIM(p_userName), p_contactInfo, p_userType)
    ON DUPLICATE KEY UPDATE
        `contactInfo` = VALUES(`contactInfo`),
        `userType` = VALUES(`userType`);
END$$

CREATE  PROCEDURE `ProcessSale` (IN `p_prescriptionId` INT, IN `p_quantitySold` INT)   BEGIN
    DECLARE v_medicationId INT DEFAULT NULL;
    DECLARE v_stock INT DEFAULT NULL;
    DECLARE v_unitPrice DECIMAL(10,2);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF p_quantitySold IS NULL OR p_quantitySold <= 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Sale quantity must be positive';
    END IF;

    START TRANSACTION;

    SELECT medicationId INTO v_medicationId
    FROM Prescriptions
    WHERE prescriptionId = p_prescriptionId
    FOR UPDATE;

    IF v_medicationId IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Prescription does not exist';
    END IF;

    SELECT quantityAvailable INTO v_stock
    FROM Inventory
    WHERE medicationId = v_medicationId
    FOR UPDATE;

    IF v_stock IS NULL OR v_stock < p_quantitySold THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Insufficient inventory';
    END IF;

    SET v_unitPrice = CASE v_medicationId
        WHEN 1 THEN 2.50
        WHEN 2 THEN 3.00
        WHEN 3 THEN 4.00
        ELSE NULL
    END;

    IF v_unitPrice IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No demo price set for this medication';
    END IF;

    INSERT INTO Sales (prescriptionId, quantitySold, saleAmount)
    VALUES (p_prescriptionId, p_quantitySold, p_quantitySold * v_unitPrice);

    UPDATE Inventory
    SET quantityAvailable = quantityAvailable - p_quantitySold,
        lastUpdated = CURRENT_TIMESTAMP
    WHERE medicationId = v_medicationId;

    COMMIT;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `Inventory`
--

CREATE TABLE `Inventory` (
  `inventoryId` int(11) NOT NULL,
  `medicationId` int(11) NOT NULL,
  `quantityAvailable` int(11) NOT NULL DEFAULT 0,
  `lastUpdated` datetime NOT NULL DEFAULT current_timestamp()
) ;

--
-- Dumping data for table `Inventory`
--

INSERT INTO `Inventory` (`inventoryId`, `medicationId`, `quantityAvailable`, `lastUpdated`) VALUES
(1, 1, 13, '2026-11-22 22:50:17'),
(2, 2, 4, '2026-11-20 10:00:00'),
(3, 3, 0, '2026-11-20 11:00:00');

--
-- Triggers `Inventory`
--
DELIMITER $$
CREATE TRIGGER `trg_inventory_no_negative_update` BEFORE UPDATE ON `Inventory` FOR EACH ROW BEGIN
    IF NEW.quantityAvailable < 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Inventory quantity cannot be negative';
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Stand-in structure for view `medicationinventoryview`
-- (See below for the actual view)
--
CREATE TABLE `medicationinventoryview` (
`medicationId` int(11)
,`medicationName` varchar(100)
,`dosage` varchar(50)
,`manufacturer` varchar(100)
,`quantityAvailable` int(11)
);

-- --------------------------------------------------------

--
-- Table structure for table `Medications`
--

CREATE TABLE `Medications` (
  `medicationId` int(11) NOT NULL,
  `medicationName` varchar(100) NOT NULL,
  `dosage` varchar(50) NOT NULL,
  `manufacturer` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `Medications`
--

INSERT INTO `Medications` (`medicationId`, `medicationName`, `dosage`, `manufacturer`) VALUES
(1, 'Acetaminophen (Tylenol Extra Strength)', '500 mg', 'Grand Concourse Pharmaceuticals'),
(2, 'Ibuprofen (Advil)', '200 mg', 'Grand Concourse Pharmaceuticals'),
(3, 'Cetirizine (Zyrtec Allergy)', '10 mg', 'Grand Concourse Pharmaceuticals');

-- --------------------------------------------------------

--
-- Stand-in structure for view `patientprescriptionsummaryview`
-- (See below for the actual view)
--
CREATE TABLE `patientprescriptionsummaryview` (
`userName` varchar(50)
,`medicationName` varchar(100)
,`prescribedDate` datetime
,`quantity` int(11)
,`refillCount` int(11)
);

-- --------------------------------------------------------

--
-- Table structure for table `Prescriptions`
--

CREATE TABLE `Prescriptions` (
  `prescriptionId` int(11) NOT NULL,
  `userId` int(11) NOT NULL,
  `medicationId` int(11) NOT NULL,
  `prescribedDate` datetime NOT NULL,
  `dosageInstructions` varchar(225) NOT NULL,
  `quantity` int(11) NOT NULL,
  `refillCount` int(11) NOT NULL DEFAULT 0
) ;

--
-- Dumping data for table `Prescriptions`
--

INSERT INTO `Prescriptions` (`prescriptionId`, `userId`, `medicationId`, `prescribedDate`, `dosageInstructions`, `quantity`, `refillCount`) VALUES
(1, 1, 1, '2026-11-18 09:00:00', 'Classroom demo only', 10, 1),
(2, 2, 2, '2026-11-18 10:00:00', 'Classroom demo only', 8, 0),
(3, 3, 3, '2026-11-19 11:00:00', 'Classroom demo only', 6, 1),
(4, 5, 2, '2026-11-22 19:13:11', 'Classroom demo only', 3, 0),
(5, 5, 2, '2026-11-22 21:58:42', 'Classroom demo only', 3, 0);

-- --------------------------------------------------------

--
-- Table structure for table `Sales`
--

CREATE TABLE `Sales` (
  `saleId` int(11) NOT NULL,
  `prescriptionId` int(11) NOT NULL,
  `saleDate` datetime NOT NULL DEFAULT current_timestamp(),
  `quantitySold` int(11) NOT NULL,
  `saleAmount` decimal(10,2) NOT NULL
) ;

--
-- Dumping data for table `Sales`
--

INSERT INTO `Sales` (`saleId`, `prescriptionId`, `saleDate`, `quantitySold`, `saleAmount`) VALUES
(1, 1, '2026-11-20 09:00:00', 2, 5.00),
(2, 2, '2026-11-20 10:00:00', 3, 9.00),
(3, 3, '2026-11-20 11:00:00', 1, 4.00),
(4, 1, '2026-11-22 17:23:31', 5, 12.50),
(5, 1, '2026-11-22 22:48:38', 1, 2.50),
(6, 1, '2026-11-22 22:50:17', 1, 2.50);

-- --------------------------------------------------------

--
-- Table structure for table `Users`
--

CREATE TABLE `Users` (
  `userId` int(11) NOT NULL,
  `userName` varchar(50) NOT NULL,
  `contactInfo` varchar(225) NOT NULL,
  `userType` enum('patient','pharmacist') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `Users`
--

INSERT INTO `Users` (`userId`, `userName`, `contactInfo`, `userType`) VALUES
(1, 'jordan.lee', 'jordan.lee@example.com', 'patient'),
(2, 'riley.park', 'riley.park@example.com', 'patient'),
(3, 'casey.reed', 'casey.reed@example.com', 'patient'),
(4, 'morgan.ellis', 'morgan.ellis@example.com', 'pharmacist'),
(5, 'avery.demo', 'avery.updated@example.com', 'patient'),
(10, 'taylor.demo', 'taylor.demo@example.com', 'patient');

-- --------------------------------------------------------

--
-- Structure for view `medicationinventoryview`
--
DROP TABLE IF EXISTS `medicationinventoryview`;

CREATE ALGORITHM=UNDEFINED  SQL SECURITY DEFINER VIEW `medicationinventoryview`  AS SELECT `m`.`medicationId` AS `medicationId`, `m`.`medicationName` AS `medicationName`, `m`.`dosage` AS `dosage`, `m`.`manufacturer` AS `manufacturer`, `i`.`quantityAvailable` AS `quantityAvailable` FROM (`medications` `m` join `inventory` `i` on(`m`.`medicationId` = `i`.`medicationId`)) ;

-- --------------------------------------------------------

--
-- Structure for view `patientprescriptionsummaryview`
--
DROP TABLE IF EXISTS `patientprescriptionsummaryview`;

CREATE ALGORITHM=UNDEFINED  SQL SECURITY DEFINER VIEW `patientprescriptionsummaryview`  AS SELECT `u`.`userName` AS `userName`, `m`.`medicationName` AS `medicationName`, `p`.`prescribedDate` AS `prescribedDate`, `p`.`quantity` AS `quantity`, `p`.`refillCount` AS `refillCount` FROM ((`prescriptions` `p` join `users` `u` on(`p`.`userId` = `u`.`userId`)) join `medications` `m` on(`p`.`medicationId` = `m`.`medicationId`)) WHERE `u`.`userType` = 'patient' ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `Inventory`
--
ALTER TABLE `Inventory`
  ADD PRIMARY KEY (`inventoryId`),
  ADD UNIQUE KEY `inventory_medication_unique` (`medicationId`);

--
-- Indexes for table `Medications`
--
ALTER TABLE `Medications`
  ADD PRIMARY KEY (`medicationId`);

--
-- Indexes for table `Prescriptions`
--
ALTER TABLE `Prescriptions`
  ADD PRIMARY KEY (`prescriptionId`),
  ADD KEY `fk_prescriptions_user_idx` (`userId`),
  ADD KEY `fk_prescriptions_medication_idx` (`medicationId`);

--
-- Indexes for table `Sales`
--
ALTER TABLE `Sales`
  ADD PRIMARY KEY (`saleId`),
  ADD KEY `fk_sales_prescription_idx` (`prescriptionId`);

--
-- Indexes for table `Users`
--
ALTER TABLE `Users`
  ADD PRIMARY KEY (`userId`),
  ADD UNIQUE KEY `userName_UNIQUE` (`userName`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `Inventory`
--
ALTER TABLE `Inventory`
  MODIFY `inventoryId` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `Medications`
--
ALTER TABLE `Medications`
  MODIFY `medicationId` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `Prescriptions`
--
ALTER TABLE `Prescriptions`
  MODIFY `prescriptionId` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `Sales`
--
ALTER TABLE `Sales`
  MODIFY `saleId` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `Users`
--
ALTER TABLE `Users`
  MODIFY `userId` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `Inventory`
--
ALTER TABLE `Inventory`
  ADD CONSTRAINT `fk_inventory_medication` FOREIGN KEY (`medicationId`) REFERENCES `Medications` (`medicationId`) ON DELETE NO ACTION ON UPDATE NO ACTION;

--
-- Constraints for table `Prescriptions`
--
ALTER TABLE `Prescriptions`
  ADD CONSTRAINT `fk_prescriptions_medication` FOREIGN KEY (`medicationId`) REFERENCES `Medications` (`medicationId`) ON DELETE NO ACTION ON UPDATE NO ACTION,
  ADD CONSTRAINT `fk_prescriptions_user` FOREIGN KEY (`userId`) REFERENCES `Users` (`userId`) ON DELETE NO ACTION ON UPDATE NO ACTION;

--
-- Constraints for table `Sales`
--
ALTER TABLE `Sales`
  ADD CONSTRAINT `fk_sales_prescription` FOREIGN KEY (`prescriptionId`) REFERENCES `Prescriptions` (`prescriptionId`) ON DELETE NO ACTION ON UPDATE NO ACTION;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
