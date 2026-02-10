-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 18, 2025 at 12:28 AM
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
-- Database: `rp_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `accreditation_docs`
--

CREATE TABLE `accreditation_docs` (
  `doc_id` int(11) NOT NULL,
  `org_id` int(11) NOT NULL,
  `doc_type` varchar(100) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  `upload_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `review_notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `accreditation_docs`
--

INSERT INTO `accreditation_docs` (`doc_id`, `org_id`, `doc_type`, `file_path`, `status`, `upload_date`, `review_notes`) VALUES
(1, 5, 'Activity Plan', 'uploads/accreditation_docs/org5_Activity_Plan_christian_cataluna_20251130_025440.docx', 'Approved', '2025-11-30 01:54:40', NULL),
(2, 6, 'Activity Plan', 'uploads/accreditation_docs/org6_Activity_Plan_kakarot_20251130_025935.docx', 'Rejected', '2025-11-30 01:59:35', NULL),
(3, 5, 'Other OSAS Requirement', 'uploads/accreditation_docs/org5_Other_OSAS_Requirement_christian_cataluna_20251217_120954.pdf', 'Approved', '2025-12-17 11:09:54', NULL),
(4, 10, 'Constitution and By-laws', 'uploads/accreditation_docs/org10_Constitution_and_By-laws_user3_20251217_225525.pdf', 'Approved', '2025-12-17 21:55:25', NULL),
(5, 10, 'Other OSAS Requirement', 'uploads/accreditation_docs/org10_Other_OSAS_Requirement_user3_20251217_225538.pdf', 'Approved', '2025-12-17 21:55:38', NULL),
(6, 11, 'Other OSAS Requirement', 'uploads/accreditation_docs/org11_Other_OSAS_Requirement_user4gmailcom_20251217_230217.pdf', 'Approved', '2025-12-17 22:02:17', NULL),
(7, 12, 'Organization Registration Document', 'uploads/accreditation_docs/org_reg_user5_20251217_231910.pdf', 'Approved', '2025-12-17 22:19:10', NULL),
(8, 13, 'Organization Registration Document', 'uploads/accreditation_docs/org_reg_user6_20251217_232622.docx', 'Rejected', '2025-12-17 22:26:22', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `action_history`
--

CREATE TABLE `action_history` (
  `history_id` int(11) NOT NULL,
  `org_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `action` varchar(255) NOT NULL,
  `details` text DEFAULT NULL,
  `action_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `action_history`
--

INSERT INTO `action_history` (`history_id`, `org_id`, `user_id`, `action`, `details`, `action_date`) VALUES
(1, 5, 6, 'President Activated', 'User with ID: 6 became president.', '2025-11-29 16:49:09'),
(2, 5, 6, 'Member Added', 'Added user with ID: 7 as VICE PRESIDENT', '2025-11-29 17:09:10'),
(3, 6, 8, 'President Activated', 'User with ID: 8 became president.', '2025-11-29 17:26:29'),
(4, 5, 6, 'Accreditation Uploaded', 'Uploaded Activity_Plan as org5_Activity_Plan_christian_cataluna_20251130_025440.docx', '2025-11-30 01:54:40'),
(5, 6, 8, 'Accreditation Uploaded', 'Uploaded Activity_Plan as org6_Activity_Plan_kakarot_20251130_025935.docx', '2025-11-30 01:59:35'),
(6, 5, 6, 'Proposal Attachment Uploaded', 'Uploaded proposal attachment: prop6_20251130_031145_REVIEW_OF_RELATED_LITERATURE_Humanized1.docx.docx', '2025-11-30 02:11:45'),
(7, 5, 4, 'Proposal Reviewed', 'Proposal ID 6 set to Approved', '2025-11-30 02:12:16'),
(8, 7, 4, 'Organization Accreditation Status Updated', 'Status changed to Approved', '2025-11-30 04:24:24'),
(9, 7, 9, 'President Activated', 'User with ID: 9 became president.', '2025-11-30 04:27:43'),
(10, 5, 6, 'Message Sent', 'Message sent to admin.', '2025-11-30 04:29:58'),
(11, 5, 6, 'Message Sent', 'Message sent to admin.', '2025-11-30 04:49:14'),
(12, 5, 4, 'Message Sent', 'hey whats your problem dawg', '2025-11-30 04:50:24'),
(13, 5, 6, 'Message Sent', 'nothin i just miss you cuh', '2025-11-30 04:53:30'),
(14, 6, 4, 'Message Sent', 'Admin sent message to org 6', '2025-11-30 04:55:22'),
(15, 5, 6, 'Message Sent', 'Message sent to admin.', '2025-11-30 04:57:00'),
(16, 5, 6, 'Message Sent to Organization', 'hey dawg', '2025-11-30 05:11:17'),
(17, 7, 9, 'Message Sent', 'hey what do you wawnt ?', '2025-11-30 05:13:23'),
(18, 6, 4, 'Message Sent', 'Admin sent message to org 6', '2025-11-30 06:49:31'),
(28, 5, 6, 'Message Sent', 'Message sent to admin.', '2025-12-03 15:41:08'),
(29, 5, 4, 'Announcement Created', 'ACCESS', '2025-12-03 15:42:24'),
(30, 5, 6, 'Proposal Attachment Uploaded', 'Uploaded proposal attachment: prop7_20251217_120009_BibleReaderSystemwithRESTAPIChristianBCataluaBSIT3-c.pdf.pdf', '2025-12-17 11:00:09'),
(31, 5, 4, 'Proposal Reviewed', 'Proposal ID 7 set to Approved', '2025-12-17 11:02:37'),
(32, 5, 6, 'Accreditation Uploaded', 'Uploaded Other_OSAS_Requirement as org5_Other_OSAS_Requirement_christian_cataluna_20251217_120954.pdf', '2025-12-17 11:09:54'),
(33, 5, 4, 'Document Reviewed', 'Document ID 3 set to Approved', '2025-12-17 11:10:42'),
(35, 10, 4, 'Organization Accreditation Status Updated', 'Status changed to Pending', '2025-12-17 21:54:16'),
(36, 10, 4, 'Organization Accreditation Status Updated', 'Status changed to Approved', '2025-12-17 21:54:40'),
(37, 10, 11, 'Accreditation Uploaded', 'Uploaded Constitution_and_By-laws as org10_Constitution_and_By-laws_user3_20251217_225525.pdf', '2025-12-17 21:55:25'),
(38, 10, 11, 'Accreditation Uploaded', 'Uploaded Other_OSAS_Requirement as org10_Other_OSAS_Requirement_user3_20251217_225538.pdf', '2025-12-17 21:55:38'),
(39, 10, 11, 'President Activated', 'User with ID: 11 became president.', '2025-12-17 21:55:47'),
(40, 10, 4, 'Document Reviewed', 'Document ID 5 set to Approved', '2025-12-17 21:56:06'),
(41, 10, 4, 'Document Reviewed', 'Document ID 4 set to Approved', '2025-12-17 21:56:07'),
(42, 11, 4, 'Organization Accreditation Status Updated', 'Status changed to Approved', '2025-12-17 22:01:33'),
(43, 11, 12, 'President Activated', 'User with ID: 12 became president.', '2025-12-17 22:01:49'),
(44, 11, 12, 'Accreditation Uploaded', 'Uploaded Other_OSAS_Requirement as org11_Other_OSAS_Requirement_user4gmailcom_20251217_230217.pdf', '2025-12-17 22:02:17'),
(45, 11, 4, 'Document Reviewed', 'Document ID 6 set to Approved', '2025-12-17 22:02:39'),
(46, 10, 11, 'Member Added', 'Added user with ID: 13 as Member', '2025-12-17 22:10:06'),
(47, 10, 11, 'Vice President Appointed', 'User with ID: 13 was appointed as Vice President.', '2025-12-17 22:10:19'),
(48, 10, 11, 'Vice President Appointed', 'User with ID: 13 was appointed as Vice President.', '2025-12-17 22:10:19'),
(49, 10, 11, 'Vice President Appointed', 'User with ID: 13 was appointed as Vice President.', '2025-12-17 22:10:19'),
(50, 12, 14, 'Organization Created', 'Organization registered with pending accreditation document for admin review.', '2025-12-17 22:19:10'),
(51, 12, 4, 'Document Reviewed', 'Document ID 7 set to Approved', '2025-12-17 22:19:55'),
(52, 12, 4, 'Organization Accreditation Status Updated', 'Status changed to Approved', '2025-12-17 22:19:58'),
(53, 12, 14, 'President Activated', 'User with ID: 14 became president.', '2025-12-17 22:20:08'),
(54, 13, 15, 'Organization Created', 'Organization registered with pending accreditation document for admin review.', '2025-12-17 22:26:22'),
(55, 13, 4, 'Document Reviewed', 'Document ID 8 set to Rejected', '2025-12-17 22:29:12'),
(56, 13, 4, 'Organization Accreditation Status Updated', 'Status changed to Rejected', '2025-12-17 22:29:16');

-- --------------------------------------------------------

--
-- Table structure for table `activity_proposals`
--

CREATE TABLE `activity_proposals` (
  `proposal_id` int(11) NOT NULL,
  `org_id` int(11) NOT NULL,
  `activity_name` varchar(255) NOT NULL,
  `details` text NOT NULL,
  `status` enum('Draft','Pending','Approved','Rejected') NOT NULL DEFAULT 'Draft',
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `review_notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `activity_proposals`
--

INSERT INTO `activity_proposals` (`proposal_id`, `org_id`, `activity_name`, `details`, `status`, `submitted_at`, `review_notes`) VALUES
(5, 5, 'Kambuniyan', 'KAMBUNIYAN FESTIVAL SKSU 2025', 'Approved', '2025-11-29 17:12:54', NULL),
(6, 5, 'Booth for Kambuniyan festival', 'Requesting for building booth for kambuniyan festival for CCSO Deparment', 'Approved', '2025-11-30 02:11:45', NULL),
(7, 5, 'Christmas Party 2025', 'SKSU ISULAN CAMPUS a party for everyone', 'Approved', '2025-12-17 11:00:09', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `announcement_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `body` text NOT NULL,
  `target` enum('public','org') NOT NULL DEFAULT 'public',
  `target_org_id` int(11) DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `expires_at` datetime DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `announcements`
--

INSERT INTO `announcements` (`announcement_id`, `title`, `body`, `target`, `target_org_id`, `created_by`, `created_at`, `expires_at`, `is_active`) VALUES
(1, 'Announcement 1', 'Hellp viewers', 'public', NULL, 4, '2025-11-30 12:12:11', NULL, 1),
(2, 'Announcement 1', 'Hellp viewers', 'public', NULL, 4, '2025-11-30 12:12:13', NULL, 1),
(3, 'Announcement', 'Good Morning VIewers', 'public', NULL, 4, '2025-11-30 12:12:57', NULL, 1),
(4, 'Announcement', 'Good Morning VIewers', 'public', NULL, 4, '2025-11-30 12:12:59', NULL, 1),
(5, 'hello', 'hello', 'public', NULL, 4, '2025-11-30 12:13:44', NULL, 1),
(6, 'sda', 'asdasd', 'public', NULL, 4, '2025-11-30 12:15:53', NULL, 1),
(7, 'sda', 'asdasd', 'public', NULL, 4, '2025-11-30 12:16:06', NULL, 1),
(8, 'asdsda', 'asdsadasdasdas', 'public', NULL, 4, '2025-11-30 12:16:48', '2025-11-30 20:16:00', 1),
(9, 'asdsda', 'asdsadasdasdas', 'public', NULL, 4, '2025-11-30 12:17:40', '2025-11-30 20:16:00', 1),
(10, 'ry7jtry', 'wcqweqw', 'public', NULL, 4, '2025-11-30 12:21:50', '2025-11-30 20:21:00', 1),
(11, 'GENERAL ASSEMBLY', 'ACCESS', 'org', 5, 4, '2025-12-03 15:42:24', '2025-12-03 23:42:00', 1);

-- --------------------------------------------------------

--
-- Table structure for table `campuses`
--

CREATE TABLE `campuses` (
  `campus_id` int(11) NOT NULL,
  `campus_name` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `campuses`
--

INSERT INTO `campuses` (`campus_id`, `campus_name`, `created_at`) VALUES
(1, 'ACCESS (Main) Campus in EJC Montilla, Tacurong City', '2025-11-30 03:41:15'),
(2, 'Isulan Campus', '2025-11-30 03:41:15'),
(3, 'Tacurong Campus', '2025-11-30 03:41:15'),
(4, 'Kalamansig Campus', '2025-11-30 03:41:15'),
(5, 'Bagumbayan Campus', '2025-11-30 03:41:15'),
(6, 'Palimbang Campus', '2025-11-30 03:41:15'),
(7, 'Lutayan Campus', '2025-11-30 03:41:15');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `message_id` int(11) NOT NULL,
  `org_id` int(11) NOT NULL,
  `sender_user_id` int(11) DEFAULT NULL,
  `recipient_user_id` int(11) DEFAULT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `content` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `is_archived` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`message_id`, `org_id`, `sender_user_id`, `recipient_user_id`, `subject`, `content`, `is_read`, `is_archived`, `created_at`) VALUES
(1, 5, 6, NULL, 'Request Form', 'Good Afternoon our organization is requesting a form regarding to kambuniyan festival allowing us to enter the school premise', 0, 0, '2025-11-30 04:29:58'),
(2, 5, 6, NULL, 'Request Form 2', 'wqsewqsadsa', 1, 0, '2025-11-30 04:49:14'),
(3, 5, 4, 6, 'Re: Request Form 2', 'hey whats your problem dawg', 1, 0, '2025-11-30 04:50:24'),
(4, 5, 6, 4, 'Re: Re: Request Form 2', 'nothin i just miss you cuh', 1, 0, '2025-11-30 04:53:30'),
(5, 6, 4, 8, 'message', 'wassaup cuh', 0, 0, '2025-11-30 04:55:22'),
(6, 5, 6, NULL, 'acitivy 2', 'passing it cuh', 1, 0, '2025-11-30 04:57:00'),
(7, 7, 6, 9, 'message', 'hey dawg', 1, 0, '2025-11-30 05:11:17'),
(8, 7, 9, 6, 'Re: message', 'hey what do you wawnt ?', 1, 0, '2025-11-30 05:13:23'),
(9, 6, 4, 8, 'test', 'asdsa', 1, 0, '2025-11-30 06:49:31'),
(10, 5, 6, NULL, '', 'hi', 1, 0, '2025-12-03 15:41:08');

-- --------------------------------------------------------

--
-- Table structure for table `organizations`
--

CREATE TABLE `organizations` (
  `org_id` int(11) NOT NULL,
  `org_name` varchar(255) NOT NULL,
  `org_adviser` varchar(255) DEFAULT NULL,
  `adviser_picture` varchar(255) DEFAULT NULL,
  `mission` text DEFAULT NULL,
  `vision` text DEFAULT NULL,
  `cover_photo` varchar(255) NOT NULL,
  `accreditation_status` enum('Pending','Approved','Rejected','Not Accredited') NOT NULL DEFAULT 'Not Accredited',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `campus_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `organizations`
--

INSERT INTO `organizations` (`org_id`, `org_name`, `org_adviser`, `adviser_picture`, `mission`, `vision`, `cover_photo`, `accreditation_status`, `created_at`, `campus_id`) VALUES
(5, 'CCSO', 'SIR RAEL', 'adviser_5_692bd4bab8ef8.jpg', 'A leading University in advancing scholarly innovation, multi-cultural convergence, and responsive public service in a borderless Region.', 'The University shall primarily provide advanced instruction and professional training in science and technology, agriculture, fisheries, education and other relevant fields of study. It shall also undertake research and extension services, and provide progressive leadership in its areas of specialization.', '692b283c16ae4-305050851_102006286006376_2323116473017236253_n.jpg', 'Approved', '2025-11-29 16:44:59', 2),
(6, 'ESO', 'vegeta', NULL, 'human exterimination', 'end of the world', '692ba4e66e8a2-1331365.jpeg', 'Approved', '2025-11-29 17:25:28', 2),
(7, 'NABA', 'MASTER OOGWAY', NULL, 'PEACE', 'MORE PEACE', '692bc8d50262a-peakpx (1).jpg', 'Approved', '2025-11-30 04:24:10', 2),
(10, 'RCY Tacurong', 'Tacurong Adviser', 'adviser_10_69432779d33ab.jpg', 'to help', 'to guide', 'cover_10_69432779d37d9.jpg', 'Approved', '2025-12-17 21:53:26', 3),
(11, 'SBO BAGUMBAYAN', 'BAGUMBAYAN SBO ADIVSER', 'adviser_11_694328f1f16c5.png', 'BAGUMBAYAN MISSION', 'BAGUMBAYAN VISSION', 'cover_11_694328f1f19b7.webp', 'Approved', '2025-12-17 22:01:08', 5),
(12, 'SBO LUTAYAN', 'LUTAYAN SBO ADVISER', 'adviser_12_69432cd3113fc.png', 'LUTAYAN MISSION', 'LUTAYAN VISION', 'cover_12_69432cd31174f.webp', 'Approved', '2025-12-17 22:19:10', 7),
(13, 'RCY PALIMBANG', 'PALIMBANG RCY ADVISER', NULL, 'RCY MISSION', 'RCY VISION', '', 'Rejected', '2025-12-17 22:26:22', 6);

-- --------------------------------------------------------

--
-- Table structure for table `proposal_documents`
--

CREATE TABLE `proposal_documents` (
  `prop_doc_id` int(11) NOT NULL,
  `proposal_id` int(11) NOT NULL,
  `doc_name` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `proposal_documents`
--

INSERT INTO `proposal_documents` (`prop_doc_id`, `proposal_id`, `doc_name`, `file_path`, `uploaded_at`) VALUES
(1, 6, 'REVIEW_OF_RELATED_LITERATURE_Humanized (1).docx', 'uploads/proposal_docs/prop6_20251130_031145_REVIEW_OF_RELATED_LITERATURE_Humanized1.docx.docx', '2025-11-30 02:11:45'),
(2, 7, 'Bible Reader System with REST API Christian B Cataluña BSIT 3-c.pdf', 'uploads/proposal_docs/prop7_20251217_120009_BibleReaderSystemwithRESTAPIChristianBCataluaBSIT3-c.pdf.pdf', '2025-12-17 11:00:09');

-- --------------------------------------------------------

--
-- Table structure for table `ratings`
--

CREATE TABLE `ratings` (
  `rating_id` int(11) NOT NULL,
  `org_id` int(11) NOT NULL,
  `rater_name` varchar(255) NOT NULL,
  `student_id` varchar(100) NOT NULL,
  `campus` varchar(255) DEFAULT NULL,
  `rating` tinyint(1) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ratings`
--

INSERT INTO `ratings` (`rating_id`, `org_id`, `rater_name`, `student_id`, `campus`, `rating`, `created_at`) VALUES
(1, 5, 'christian cataluna', '29234', 'Isulan Campus', 5, '2025-11-30 12:46:58'),
(2, 5, 'kevin durant', '28234', 'Isulan Campus', 5, '2025-11-30 12:55:46'),
(3, 11, 'user4', '1002', 'bagumbayan', 4, '2025-12-17 22:05:07'),
(4, 5, 'user4', '1002', 'bagumbayan', 3, '2025-12-17 22:05:35'),
(5, 6, 'user4', '1002', 'bagumbayan', 2, '2025-12-17 22:06:32'),
(6, 7, 'user4', '1002', 'bagumbayan', 4, '2025-12-17 22:06:47'),
(7, 10, 'user4', '1002', 'bagumbayan', 5, '2025-12-17 22:06:57'),
(8, 5, 'user31', '1001', 'Tacurong', 5, '2025-12-17 22:11:41'),
(9, 5, 'user5', '1003', 'bagumbayan', 5, '2025-12-17 22:22:45');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `student_id` varchar(50) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `role` enum('Admin','Officer') NOT NULL DEFAULT 'Officer',
  `org_id` int(11) DEFAULT NULL,
  `position` varchar(100) DEFAULT NULL,
  `profile_picture` varchar(255) NOT NULL,
  `is_president` tinyint(1) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_vice_president` tinyint(1) DEFAULT 0,
  `account_created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `org_joined_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `student_id`, `email`, `password_hash`, `full_name`, `role`, `org_id`, `position`, `profile_picture`, `is_president`, `created_at`, `is_vice_president`, `account_created_at`, `org_joined_at`) VALUES
(1, 'admin_001', 'admin1@gmail.com', '$2y$10$gS.6S.1oV.6p.9S.7S.8s.6A.3a.5b.8c.9d.6e.9f.8g.7h', 'OSAS Admin', 'Admin', NULL, 'Administrator', '', 0, '2025-11-29 15:56:27', 0, '2025-12-17 14:09:38', NULL),
(4, 'admin_admin2_1764431927', 'admin2@gmail.com', '$2y$10$pLpAE.wo02dHJDJX4J0AIujjWFsSGP9CcFXgVgNw2QSvipyIXMWKS', 'admintwo', 'Admin', NULL, NULL, '', 0, '2025-11-29 15:58:47', 0, '2025-12-17 14:09:38', NULL),
(6, '29234', 'christian123@gmail.com', '$2y$10$8jcYwoHHckWXWCyRvHIyvOgBCDqP7JwpEvfH/XWwIzbTn.aSnK0Aq', 'christian cataluna', 'Officer', 5, 'President', '692bd22b205c4-Gemini_Generated_Image_59vwsi59vwsi59vw.png', 1, '2025-11-29 16:35:08', 0, '2025-12-17 14:09:38', NULL),
(8, '29236', 'kakarot@gmail.com', '$2y$10$zEdjIp..h9KPxraYKPti4e1czQCw0w1xwNw2sgJ/8FMvrloaUCKm6', 'kakarot', 'Officer', 6, 'President', '692ba4ba33cfb-Gemini_Generated_Image_fe3qfkfe3qfkfe3q.png', 1, '2025-11-29 17:24:37', 0, '2025-12-17 14:09:38', NULL),
(9, '29237', 'user1@gmail.com', '$2y$10$G0CKy1lKXI3VJ9RzqlWgheN5j.yCZV3KfB4UZclxXYYmnbI5iXqIa', 'vyke line', 'Officer', 7, 'President', '692bc91fda0b5-galaxy-nature-aesthetic-background-starry-sky-mountain-remixed-media.jpg', 1, '2025-11-30 04:22:58', 0, '2025-12-17 14:09:38', NULL),
(11, '1000', 'user3@gmail.com', '$2y$10$uYBcIhiFDR6HFQt7cHeI7.JKikyVq4dJ68Cbz/8QNBrnPHRRGwHIC', 'user3', 'Officer', 10, 'President', '69432728e326c-327581359_508155391388751_8817321861297311588_n.jpg', 1, '2025-12-17 21:52:56', 0, '2025-12-17 21:52:56', NULL),
(12, '1002', 'user4@gmail.com', '$2y$10$wo.gI2OaQ7s/ph2UgKhBN.3mACk2MrC5AOgp5TXWpEG7P3JcXAYiK', 'user4@gmail.com', 'Officer', 11, 'President', '694328a0b5b4f-Screenshot_261.png', 1, '2025-12-17 21:59:55', 0, '2025-12-17 21:59:55', NULL),
(13, '1001', 'user31@gmail.com', '$2y$10$JI7061NOGFhDYoSHt/Nzj.3UdNuzV3qUP2Vw19pGlMrPUhR9wiRs6', 'user3+1', 'Officer', 10, 'Member', '', 0, '2025-12-17 22:09:08', 1, '2025-12-17 22:09:08', NULL),
(14, '1003', 'user5@gmail.com', '$2y$10$I4wsZ.zjaB8Jjne6XwxwoOjBK3BOiePMdvt0ssrupWiW9cERA1s0.', 'user5', 'Officer', 12, 'President', '69432cbdea5da-images.png', 1, '2025-12-17 22:18:03', 0, '2025-12-17 22:18:03', NULL),
(15, '1004', 'user6@gmail.com', '$2y$10$MEqEDdMvPy/M.JQuLjIdx.cuSJm8gXalTg9kVHSvG.2P03/7ZFs46', 'user6', 'Officer', 13, NULL, '', 0, '2025-12-17 22:25:22', 0, '2025-12-17 22:25:22', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `accreditation_docs`
--
ALTER TABLE `accreditation_docs`
  ADD PRIMARY KEY (`doc_id`),
  ADD KEY `org_id` (`org_id`);

--
-- Indexes for table `action_history`
--
ALTER TABLE `action_history`
  ADD PRIMARY KEY (`history_id`),
  ADD KEY `org_id` (`org_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `activity_proposals`
--
ALTER TABLE `activity_proposals`
  ADD PRIMARY KEY (`proposal_id`),
  ADD KEY `org_id` (`org_id`);

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`announcement_id`),
  ADD KEY `target_org_id` (`target_org_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `campuses`
--
ALTER TABLE `campuses`
  ADD PRIMARY KEY (`campus_id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`message_id`),
  ADD KEY `org_id` (`org_id`),
  ADD KEY `sender_user_id` (`sender_user_id`),
  ADD KEY `recipient_user_id` (`recipient_user_id`);

--
-- Indexes for table `organizations`
--
ALTER TABLE `organizations`
  ADD PRIMARY KEY (`org_id`),
  ADD UNIQUE KEY `org_name` (`org_name`);

--
-- Indexes for table `proposal_documents`
--
ALTER TABLE `proposal_documents`
  ADD PRIMARY KEY (`prop_doc_id`),
  ADD KEY `proposal_id` (`proposal_id`);

--
-- Indexes for table `ratings`
--
ALTER TABLE `ratings`
  ADD PRIMARY KEY (`rating_id`),
  ADD UNIQUE KEY `ux_org_student` (`org_id`,`student_id`),
  ADD UNIQUE KEY `ux_org_ratername` (`org_id`,`rater_name`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `student_id` (`student_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `accreditation_docs`
--
ALTER TABLE `accreditation_docs`
  MODIFY `doc_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `action_history`
--
ALTER TABLE `action_history`
  MODIFY `history_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=57;

--
-- AUTO_INCREMENT for table `activity_proposals`
--
ALTER TABLE `activity_proposals`
  MODIFY `proposal_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `announcement_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `campuses`
--
ALTER TABLE `campuses`
  MODIFY `campus_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `message_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `organizations`
--
ALTER TABLE `organizations`
  MODIFY `org_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `proposal_documents`
--
ALTER TABLE `proposal_documents`
  MODIFY `prop_doc_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `ratings`
--
ALTER TABLE `ratings`
  MODIFY `rating_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `accreditation_docs`
--
ALTER TABLE `accreditation_docs`
  ADD CONSTRAINT `accreditation_docs_ibfk_1` FOREIGN KEY (`org_id`) REFERENCES `organizations` (`org_id`) ON DELETE CASCADE;

--
-- Constraints for table `action_history`
--
ALTER TABLE `action_history`
  ADD CONSTRAINT `action_history_ibfk_1` FOREIGN KEY (`org_id`) REFERENCES `organizations` (`org_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `action_history_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `activity_proposals`
--
ALTER TABLE `activity_proposals`
  ADD CONSTRAINT `activity_proposals_ibfk_1` FOREIGN KEY (`org_id`) REFERENCES `organizations` (`org_id`) ON DELETE CASCADE;

--
-- Constraints for table `announcements`
--
ALTER TABLE `announcements`
  ADD CONSTRAINT `announcements_ibfk_1` FOREIGN KEY (`target_org_id`) REFERENCES `organizations` (`org_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `announcements_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`org_id`) REFERENCES `organizations` (`org_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`sender_user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `messages_ibfk_3` FOREIGN KEY (`recipient_user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `proposal_documents`
--
ALTER TABLE `proposal_documents`
  ADD CONSTRAINT `proposal_documents_ibfk_1` FOREIGN KEY (`proposal_id`) REFERENCES `activity_proposals` (`proposal_id`) ON DELETE CASCADE;

--
-- Constraints for table `ratings`
--
ALTER TABLE `ratings`
  ADD CONSTRAINT `ratings_ibfk_1` FOREIGN KEY (`org_id`) REFERENCES `organizations` (`org_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
