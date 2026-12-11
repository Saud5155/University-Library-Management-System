-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- مضيف: 127.0.0.1
-- وقت الجيل: 11 ديسمبر 2026 الساعة 13:58
-- إصدار الخادم: 10.11.19-MariaDB
-- نسخة PHP: 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- قاعدة بيانات: `library_system`
--

-- --------------------------------------------------------

--
-- بنية الجدول `admin`
--

CREATE TABLE `admin` (
  `adminId` int(11) NOT NULL,
  `userId` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `admin`
--

INSERT INTO `admin` (`adminId`, `userId`) VALUES
(1, 3);

-- --------------------------------------------------------

--
-- بنية الجدول `book`
--

CREATE TABLE `book` (
  `bookId` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `author` varchar(100) NOT NULL,
  `ISBN` varchar(20) NOT NULL,
  `category` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `book`
--

INSERT INTO `book` (`bookId`, `title`, `author`, `ISBN`, `category`) VALUES
(1, 'Database Systems', 'John', '123456789', 'IT'),
(2, 'Python Programming', 'David', '987654321', 'IT'),
(3, 'Networking', 'David', '987654323', 'IT');

-- --------------------------------------------------------

--
-- بنية الجدول `bookcopy`
--

CREATE TABLE `bookcopy` (
  `copyId` int(11) NOT NULL,
  `bookId` int(11) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'Available',
  `shelfLocation` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `bookcopy`
--

INSERT INTO `bookcopy` (`copyId`, `bookId`, `status`, `shelfLocation`) VALUES
(1, 1, 'Borrowed', 'A1'),
(2, 2, 'Available', 'A-02'),
(3, 2, 'Available', 'A-02'),
(4, 2, 'Available', 'A-02'),
(5, 3, 'Available', 'A-03');

-- --------------------------------------------------------

--
-- بنية الجدول `borrower`
--

CREATE TABLE `borrower` (
  `borrowerId` int(11) NOT NULL,
  `userId` int(11) NOT NULL,
  `maxBooks` int(11) NOT NULL CHECK (`maxBooks` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `borrower`
--

INSERT INTO `borrower` (`borrowerId`, `userId`, `maxBooks`) VALUES
(1, 1, 5),
(2, 4, 3);

-- --------------------------------------------------------

--
-- بنية الجدول `borrowrecord`
--

CREATE TABLE `borrowrecord` (
  `recordId` int(11) NOT NULL,
  `borrowerId` int(11) NOT NULL,
  `librarianId` int(11) NOT NULL,
  `copyId` int(11) NOT NULL,
  `borrowDate` date NOT NULL,
  `dueDate` date NOT NULL,
  `returnDate` date DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'Borrowed'
) ;

--
-- إرجاع أو استيراد بيانات الجدول `borrowrecord`
--

INSERT INTO `borrowrecord` (`recordId`, `borrowerId`, `librarianId`, `copyId`, `borrowDate`, `dueDate`, `returnDate`, `status`) VALUES
(1, 1, 1, 1, '2026-12-09', '2026-12-10', '2026-12-11', 'Returned'),
(2, 1, 1, 2, '2026-12-11', '2026-12-18', '2026-12-11', 'Returned'),
(3, 1, 1, 1, '2026-12-11', '2026-12-18', NULL, 'Borrowed');

--
-- القوادح `borrowrecord`
--
DELIMITER $$
CREATE TRIGGER `UpdateBookStatus` AFTER INSERT ON `borrowrecord` FOR EACH ROW UPDATE BookCopy
SET status = 'Borrowed'
WHERE copyId = NEW.copyId
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- بنية الجدول `fine`
--

CREATE TABLE `fine` (
  `fineId` int(11) NOT NULL,
  `recordId` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `fineDate` date NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'Unpaid'
) ;

--
-- إرجاع أو استيراد بيانات الجدول `fine`
--

INSERT INTO `fine` (`fineId`, `recordId`, `amount`, `fineDate`, `status`) VALUES
(9, 1, 5.00, '2026-12-11', 'Unpaid');

-- --------------------------------------------------------

--
-- بنية الجدول `librarian`
--

CREATE TABLE `librarian` (
  `librarianId` int(11) NOT NULL,
  `userId` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `librarian`
--

INSERT INTO `librarian` (`librarianId`, `userId`) VALUES
(1, 2);

-- --------------------------------------------------------

--
-- بنية الجدول `notification`
--

CREATE TABLE `notification` (
  `notificationId` int(11) NOT NULL,
  `borrowerId` int(11) NOT NULL,
  `message` varchar(500) NOT NULL,
  `notificationDate` date NOT NULL,
  `isRead` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `notification`
--

INSERT INTO `notification` (`notificationId`, `borrowerId`, `message`, `notificationDate`, `isRead`) VALUES
(1, 1, 'Your reserved book is ready for pickup.', '2026-12-11', 1),
(2, 1, 'Your reserved book \'Database Systems\' is ready for pickup.', '2026-12-11', 1);

-- --------------------------------------------------------

--
-- بنية الجدول `reservation`
--

CREATE TABLE `reservation` (
  `reservationId` int(11) NOT NULL,
  `borrowerId` int(11) NOT NULL,
  `bookId` int(11) NOT NULL,
  `reservationDate` date NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'Requested'
) ;

--
-- إرجاع أو استيراد بيانات الجدول `reservation`
--

INSERT INTO `reservation` (`reservationId`, `borrowerId`, `bookId`, `reservationDate`, `status`) VALUES
(1, 1, 1, '2026-12-11', 'Cancelled'),
(2, 1, 1, '2026-12-11', 'Completed'),
(3, 1, 1, '2026-12-11', 'Ready for Pickup');

-- --------------------------------------------------------

--
-- بنية الجدول `users`
--

CREATE TABLE `users` (
  `userId` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `users`
--

INSERT INTO `users` (`userId`, `name`, `email`, `password`) VALUES
(1, 'Ahmed', 'ahmed@example.com', '$2y$12$8onTltRqyx/IJcJlPbt4ROB.Rewr.Isp4yQzfdmzzuf7RY.Mb8Kxu'),
(2, 'Ali', 'ali@example.com', '$2y$12$De6bbwXM4pEG8laf9VGpsO8DardqNDxJ06IbQ9IYscmNkX1q7rKAO'),
(3, 'Administrator', 'admin@example.com', '$2y$12$PsLD2V5Ntd1QGYaJgwUfWucGroBOQWC.tZgOnvfRviAinXtEkE2Bq'),
(4, 'Saud', 'Saud@example.com', '$2y$12$FCCuSoopDebfg1FS/zRN3.5bXYol6zUch4NOpGMt.//PdayeaZLn2');

--
-- Indexes for dumped tables
--

--
-- فهارس للجدول `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`adminId`),
  ADD UNIQUE KEY `userId` (`userId`);

--
-- فهارس للجدول `book`
--
ALTER TABLE `book`
  ADD PRIMARY KEY (`bookId`),
  ADD UNIQUE KEY `ISBN` (`ISBN`);

--
-- فهارس للجدول `bookcopy`
--
ALTER TABLE `bookcopy`
  ADD PRIMARY KEY (`copyId`),
  ADD KEY `bookId` (`bookId`);

--
-- فهارس للجدول `borrower`
--
ALTER TABLE `borrower`
  ADD PRIMARY KEY (`borrowerId`),
  ADD UNIQUE KEY `userId` (`userId`);

--
-- فهارس للجدول `borrowrecord`
--
ALTER TABLE `borrowrecord`
  ADD PRIMARY KEY (`recordId`),
  ADD KEY `borrowerId` (`borrowerId`),
  ADD KEY `librarianId` (`librarianId`),
  ADD KEY `copyId` (`copyId`);

--
-- فهارس للجدول `fine`
--
ALTER TABLE `fine`
  ADD PRIMARY KEY (`fineId`),
  ADD UNIQUE KEY `recordId` (`recordId`);

--
-- فهارس للجدول `librarian`
--
ALTER TABLE `librarian`
  ADD PRIMARY KEY (`librarianId`),
  ADD UNIQUE KEY `userId` (`userId`);

--
-- فهارس للجدول `notification`
--
ALTER TABLE `notification`
  ADD PRIMARY KEY (`notificationId`),
  ADD KEY `borrowerId` (`borrowerId`);

--
-- فهارس للجدول `reservation`
--
ALTER TABLE `reservation`
  ADD PRIMARY KEY (`reservationId`),
  ADD KEY `borrowerId` (`borrowerId`),
  ADD KEY `bookId` (`bookId`);

--
-- فهارس للجدول `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`userId`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `adminId` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `book`
--
ALTER TABLE `book`
  MODIFY `bookId` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `bookcopy`
--
ALTER TABLE `bookcopy`
  MODIFY `copyId` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `borrower`
--
ALTER TABLE `borrower`
  MODIFY `borrowerId` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `borrowrecord`
--
ALTER TABLE `borrowrecord`
  MODIFY `recordId` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `fine`
--
ALTER TABLE `fine`
  MODIFY `fineId` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `librarian`
--
ALTER TABLE `librarian`
  MODIFY `librarianId` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `notification`
--
ALTER TABLE `notification`
  MODIFY `notificationId` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `reservation`
--
ALTER TABLE `reservation`
  MODIFY `reservationId` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `userId` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- القيود المفروضة على الجداول الملقاة
--

--
-- قيود الجداول `admin`
--
ALTER TABLE `admin`
  ADD CONSTRAINT `admin_ibfk_1` FOREIGN KEY (`userId`) REFERENCES `users` (`userId`);

--
-- قيود الجداول `bookcopy`
--
ALTER TABLE `bookcopy`
  ADD CONSTRAINT `bookcopy_ibfk_1` FOREIGN KEY (`bookId`) REFERENCES `book` (`bookId`) ON DELETE CASCADE;

--
-- قيود الجداول `borrower`
--
ALTER TABLE `borrower`
  ADD CONSTRAINT `borrower_ibfk_1` FOREIGN KEY (`userId`) REFERENCES `users` (`userId`);

--
-- قيود الجداول `borrowrecord`
--
ALTER TABLE `borrowrecord`
  ADD CONSTRAINT `borrowrecord_ibfk_1` FOREIGN KEY (`borrowerId`) REFERENCES `borrower` (`borrowerId`),
  ADD CONSTRAINT `borrowrecord_ibfk_2` FOREIGN KEY (`librarianId`) REFERENCES `librarian` (`librarianId`),
  ADD CONSTRAINT `borrowrecord_ibfk_3` FOREIGN KEY (`copyId`) REFERENCES `bookcopy` (`copyId`);

--
-- قيود الجداول `fine`
--
ALTER TABLE `fine`
  ADD CONSTRAINT `fine_ibfk_1` FOREIGN KEY (`recordId`) REFERENCES `borrowrecord` (`recordId`);

--
-- قيود الجداول `librarian`
--
ALTER TABLE `librarian`
  ADD CONSTRAINT `librarian_ibfk_1` FOREIGN KEY (`userId`) REFERENCES `users` (`userId`);

--
-- قيود الجداول `notification`
--
ALTER TABLE `notification`
  ADD CONSTRAINT `notification_ibfk_1` FOREIGN KEY (`borrowerId`) REFERENCES `borrower` (`borrowerId`);

--
-- قيود الجداول `reservation`
--
ALTER TABLE `reservation`
  ADD CONSTRAINT `reservation_ibfk_1` FOREIGN KEY (`borrowerId`) REFERENCES `borrower` (`borrowerId`),
  ADD CONSTRAINT `reservation_ibfk_2` FOREIGN KEY (`bookId`) REFERENCES `book` (`bookId`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
