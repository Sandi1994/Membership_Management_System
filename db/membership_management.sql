-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 26, 2026 at 04:47 PM
-- Server version: 10.11.19-MariaDB
-- PHP Version: 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `membership_management`
--

-- --------------------------------------------------------

--
-- Table structure for table `application_documents`
--

CREATE TABLE `application_documents` (
  `doc_id` int(11) NOT NULL,
  `application_id` int(11) NOT NULL,
  `doc_type` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `uploaded_date` datetime NOT NULL,
  `remarks` varchar(255) NOT NULL DEFAULT '',
  `mime_type` varchar(80) DEFAULT NULL,
  `file_content` mediumblob DEFAULT NULL,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_log`
--

CREATE TABLE `audit_log` (
  `log_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `job_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `entity_name` varchar(100) NOT NULL,
  `entity_id` int(11) NOT NULL,
  `old_value` varchar(255) DEFAULT NULL,
  `new_value` varchar(255) DEFAULT NULL,
  `logged_at` datetime NOT NULL,
  `logged_by` int(11) DEFAULT NULL,
  `manager_note` varchar(500) NOT NULL DEFAULT '',
  `note_updated_at` datetime DEFAULT NULL,
  `note_updated_by` int(11) DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_by` int(11) DEFAULT NULL,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
  `subject_user_no_snapshot` int(11) DEFAULT NULL,
  `subject_name_snapshot` varchar(200) DEFAULT NULL,
  `actor_user_no_snapshot` int(11) DEFAULT NULL,
  `actor_name_snapshot` varchar(200) DEFAULT NULL,
  `editor_name_snapshot` varchar(200) DEFAULT NULL,
  `deleter_name_snapshot` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_log`
--

INSERT INTO `audit_log` (`log_id`, `user_id`, `job_id`, `action`, `entity_name`, `entity_id`, `old_value`, `new_value`, `logged_at`, `logged_by`, `manager_note`, `note_updated_at`, `note_updated_by`, `deleted_at`, `deleted_by`, `is_deleted`, `subject_user_no_snapshot`, `subject_name_snapshot`, `actor_user_no_snapshot`, `actor_name_snapshot`, `editor_name_snapshot`, `deleter_name_snapshot`) VALUES
(1, 1, NULL, 'Tier added', 'membership_category', 6, NULL, 'Test Advanced / LKR 7,100.00', '2026-12-19 22:30:57', 1, '', NULL, NULL, NULL, NULL, 0, 100001, 'William Brown', 100001, 'William Brown', NULL, NULL),
(2, 1, NULL, 'Tier updated', 'membership_category', 6, 'Test Advanced / LKR 7,100.00', 'Test Advanced / LKR 7,100.00', '2026-12-19 22:35:55', 1, '', NULL, NULL, NULL, NULL, 0, 100001, 'William Brown', 100001, 'William Brown', NULL, NULL),
(3, 1, NULL, 'Tier updated', 'membership_category', 6, 'Test Advanced / LKR 7,100.00', 'Test Advanced 1 / LKR 7,100.00', '2026-12-19 22:40:57', 1, '', NULL, NULL, NULL, NULL, 0, 100001, 'William Brown', 100001, 'William Brown', NULL, NULL),
(4, 1, NULL, 'Tier soft-deleted', 'membership_category', 6, 'Active', 'Deleted', '2026-12-19 22:43:46', 1, '', NULL, NULL, NULL, NULL, 0, 100001, 'William Brown', 100001, 'William Brown', NULL, NULL),
(5, 1, NULL, 'Tier soft-deleted', 'membership_category', 6, 'Active', 'Deleted', '2026-12-19 22:52:13', 1, '', NULL, NULL, NULL, NULL, 0, 100001, 'William Brown', 100001, 'William Brown', NULL, NULL),
(6, 1, NULL, 'Tier restored', 'membership_category', 6, 'Deleted', 'Active', '2026-12-19 22:53:32', 1, '', NULL, NULL, NULL, NULL, 0, 100001, 'William Brown', 100001, 'William Brown', NULL, NULL),
(7, 1, NULL, 'Tier added', 'membership_category', 7, NULL, 'Test Advanced / LKR 7,100.00', '2026-12-19 22:59:43', 1, '', NULL, NULL, NULL, NULL, 0, 100001, 'William Brown', 100001, 'William Brown', NULL, NULL),
(8, 1, NULL, 'Tier soft-deleted', 'membership_category', 6, 'Active', 'Deleted', '2026-12-19 22:59:43', 1, '', NULL, NULL, NULL, NULL, 0, 100001, 'William Brown', 100001, 'William Brown', NULL, NULL),
(9, 1, NULL, 'Tier restored', 'membership_category', 6, 'Deleted', 'Active', '2026-12-19 22:59:43', 1, '', NULL, NULL, NULL, NULL, 0, 100001, 'William Brown', 100001, 'William Brown', NULL, NULL),
(10, NULL, NULL, 'Account deactivated', 'users', 7, 'Active', 'Inactive', '2026-12-26 16:30:59', 1, '', NULL, NULL, NULL, NULL, 0, 100007, 'Test User 2', 100001, 'William Brown', NULL, NULL),
(11, NULL, NULL, 'Account reactivated', 'users', 7, 'Inactive', 'Active', '2026-12-26 16:31:42', 1, '', NULL, NULL, NULL, NULL, 0, 100007, 'Test User 2', 100001, 'William Brown', NULL, NULL),
(12, NULL, NULL, 'Account deactivated', 'users', 7, 'Active', 'Inactive', '2026-12-26 16:32:06', 1, '', NULL, NULL, NULL, NULL, 0, 100007, 'Test User 2', 100001, 'William Brown', NULL, NULL),
(13, 6, NULL, 'Account deactivated', 'users', 6, 'Active', 'Inactive', '2026-12-26 20:39:30', 1, '', NULL, NULL, NULL, NULL, 0, 100006, 'Test User', 100001, 'William Brown', NULL, NULL),
(15, NULL, NULL, 'Account reactivated', 'users', 7, 'Inactive', 'Active', '2026-12-26 20:40:21', 1, '', NULL, NULL, NULL, NULL, 0, 100007, 'Test User 2', 100001, 'William Brown', NULL, NULL),
(16, 6, NULL, 'Account reactivated', 'users', 6, 'Inactive', 'Active', '2026-12-26 20:40:37', 1, '', NULL, NULL, NULL, NULL, 0, 100006, 'Test User', 100001, 'William Brown', NULL, NULL),
(17, NULL, NULL, 'Account deactivated', 'users', 7, 'Active', 'Inactive', '2026-12-26 20:52:04', 1, '', NULL, NULL, NULL, NULL, 0, 100007, 'Test User 2', 100001, 'William Brown', NULL, NULL),
(18, NULL, NULL, 'Account permanently deleted', 'users', 7, 'Inactive', 'Permanently deleted', '2026-12-26 20:52:08', 1, '', NULL, NULL, NULL, NULL, 0, 100007, 'Test User 2', 100001, 'William Brown', NULL, NULL),
(19, 6, NULL, 'Account deactivated', 'users', 6, 'Active', 'Inactive', '2026-12-26 20:59:33', 2, '', NULL, NULL, NULL, NULL, 0, 100006, 'Test User', 100002, 'Sandani Malsha', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `daily_batch_job`
--

CREATE TABLE `daily_batch_job` (
  `job_id` int(11) NOT NULL,
  `job_name` varchar(255) NOT NULL,
  `scheduled_run` datetime NOT NULL,
  `last_run` datetime NOT NULL,
  `status` enum('Active','Inactive','Running','Completed','Failed') NOT NULL,
  `run_by` int(11) NOT NULL,
  `status_message` varchar(255) DEFAULT NULL,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `email_archive`
--

CREATE TABLE `email_archive` (
  `email_id` int(11) NOT NULL,
  `et_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `subscription_id` int(11) DEFAULT NULL,
  `payment_id` int(11) DEFAULT NULL,
  `recipeint_email` varchar(255) NOT NULL,
  `sent_at` datetime DEFAULT NULL,
  `sent_by` int(11) DEFAULT NULL,
  `delivery_status` enum('Sent','Failed','Pending','','Skipped') NOT NULL,
  `queued_at` datetime NOT NULL DEFAULT current_timestamp(),
  `subject_line` varchar(200) DEFAULT NULL,
  `message_body` text DEFAULT NULL,
  `notification_unique_key` varchar(120) DEFAULT NULL,
  `reminder_days` tinyint(3) UNSIGNED DEFAULT NULL,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
  `user_no_snapshot` int(11) DEFAULT NULL,
  `user_name_snapshot` varchar(200) DEFAULT NULL,
  `original_user_id` int(11) DEFAULT NULL,
  `original_user_no` int(11) DEFAULT NULL,
  `original_user_name` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `email_archive`
--

INSERT INTO `email_archive` (`email_id`, `et_id`, `user_id`, `subscription_id`, `payment_id`, `recipeint_email`, `sent_at`, `sent_by`, `delivery_status`, `queued_at`, `subject_line`, `message_body`, `notification_unique_key`, `reminder_days`, `is_deleted`, `user_no_snapshot`, `user_name_snapshot`, `original_user_id`, `original_user_no`, `original_user_name`) VALUES
(1, NULL, 6, NULL, NULL, 'test+user@gmail.com', NULL, NULL, 'Pending', '2026-12-23 10:36:29', 'Membership account created', 'Your account is ready. Sign in to apply for membership.', 'registered:6', NULL, 0, 100006, 'Test User', 6, 100006, 'Test User'),
(2, NULL, NULL, NULL, NULL, 'pksandi94@gmail.com', NULL, NULL, 'Pending', '2026-12-23 11:45:13', 'Membership account created', 'Your account is ready. Sign in to apply for membership.', 'registered:7', NULL, 0, 100007, 'Test User 2', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `email_template`
--

CREATE TABLE `email_template` (
  `et_id` int(11) NOT NULL,
  `et_title` varchar(200) NOT NULL,
  `et_description` varchar(255) NOT NULL,
  `et_body` text NOT NULL,
  `et_type` enum('Member Application Submitted','Payment Success','Payment Declined','Renewal - 30 days','Renewal - 7 days','Renewal - 1 day','Membership Cancelled','Member Application Approved','Membership Reactivated','Membership Upgrade','Member Registration','Member Application Rejected','Payment On Hold','Membership Renewed','Renewal Reminder') NOT NULL,
  `created_at` datetime NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL,
  `active_event` varchar(80) GENERATED ALWAYS AS (case when `is_active` = 1 then cast(`et_type` as char charset utf8mb4) else NULL end) STORED,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `email_template`
--

INSERT INTO `email_template` (`et_id`, `et_title`, `et_description`, `et_body`, `et_type`, `created_at`, `created_by`, `is_active`, `is_deleted`) VALUES
(1, 'Membership renewal reminder', 'Sent before a membership expires', 'Hello {first_name},\n\n{details}', 'Renewal Reminder', '2026-12-12 14:23:05', NULL, 1, 0),
(2, 'Membership application received', 'Sent when an applicant submits a request', 'Hello {first_name},\n\n{details}', 'Member Application Submitted', '2026-12-12 14:23:05', NULL, 1, 0),
(3, 'Membership application approved', 'Sent after manager approval', 'Hello {first_name},\n\n{details}', 'Member Application Approved', '2026-12-12 14:23:05', NULL, 1, 0),
(4, 'Membership payment verified', 'Sent after a new membership payment', 'Hello {first_name},\n\n{details}', 'Payment Success', '2026-12-12 14:23:05', NULL, 1, 0);

-- --------------------------------------------------------

--
-- Table structure for table `members`
--

CREATE TABLE `members` (
  `member_id` int(11) NOT NULL,
  `membership_no` int(11) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `f_name` varchar(255) NOT NULL,
  `l_name` varchar(255) NOT NULL,
  `dob` date NOT NULL,
  `address` varchar(255) NOT NULL,
  `city` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `profession` varchar(255) NOT NULL,
  `organisation` varchar(255) NOT NULL,
  `joined_date` datetime DEFAULT NULL,
  `gender` varchar(255) NOT NULL,
  `phone` varchar(30) NOT NULL DEFAULT '',
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- --------------------------------------------------------

--
-- Table structure for table `membership_application`
--

CREATE TABLE `membership_application` (
  `application_id` int(11) NOT NULL,
  `member_id` int(11) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `m_category_id` int(11) NOT NULL,
  `m_status` enum('Active','Inactive','Pending','Deleted','Checked','Approved','Rejected','Withdrawn') NOT NULL,
  `qualification` varchar(255) NOT NULL,
  `industry_experience` varchar(255) NOT NULL,
  `submitted_date` datetime NOT NULL,
  `checked_by` int(11) DEFAULT NULL,
  `checked_date` datetime DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `approved_date` datetime DEFAULT NULL,
  `remarks` varchar(255) NOT NULL DEFAULT '',
  `request_type` enum('New','Upgrade','Reactivation') NOT NULL DEFAULT 'New',
  `check_notes` varchar(255) NOT NULL DEFAULT '',
  `eligibility_result` enum('Met','Unmet') DEFAULT NULL,
  `qualification_level` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `professional_track` enum('Student','Related','Finance','Other') NOT NULL DEFAULT 'Other',
  `title` varchar(100) NOT NULL DEFAULT '',
  `dob` date DEFAULT NULL,
  `address` varchar(255) NOT NULL DEFAULT '',
  `city` varchar(255) NOT NULL DEFAULT '',
  `phone` varchar(30) NOT NULL DEFAULT '',
  `profession` varchar(255) NOT NULL DEFAULT '',
  `organisation` varchar(255) NOT NULL DEFAULT '',
  `gender` varchar(255) NOT NULL DEFAULT '',
  `quoted_fee` decimal(10,2) DEFAULT NULL,
  `annual_fee_snapshot` decimal(10,2) DEFAULT NULL,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `membership_category`
--

CREATE TABLE `membership_category` (
  `category_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `new_membership_fee` decimal(10,2) NOT NULL,
  `eligibility_notes` varchar(500) NOT NULL,
  `is_active` tinyint(1) NOT NULL,
  `category_no` int(11) DEFAULT NULL,
  `joining_fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `renewal_fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `upgrade_fee` decimal(10,2) DEFAULT NULL,
  `required_track` enum('Any','Student','Related','Finance') NOT NULL DEFAULT 'Any',
  `min_qualification` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `min_years` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `evidence_required` tinyint(1) NOT NULL DEFAULT 0,
  `tier_rank` int(11) NOT NULL DEFAULT 0,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `membership_category`
--

INSERT INTO `membership_category` (`category_id`, `name`, `new_membership_fee`, `eligibility_notes`, `is_active`, `category_no`, `joining_fee`, `renewal_fee`, `upgrade_fee`, `required_track`, `min_qualification`, `min_years`, `evidence_required`, `tier_rank`, `is_deleted`) VALUES
(1, 'Student', 1500.00, 'Currently enrolled in finance studies.', 1, 300001, 0.00, 1500.00, NULL, 'Student', 1, 0, 1, 10, 0),
(2, 'Affiliate', 3000.00, 'Works in an area connected to finance, such as law or IT.', 1, 300002, 0.00, 3000.00, NULL, 'Related', 0, 0, 0, 20, 0),
(3, 'Associate', 5000.00, 'Finance diploma or higher and at least two years of experience.', 1, 300003, 0.00, 5000.00, NULL, 'Finance', 2, 2, 1, 30, 0),
(4, 'Member', 7500.00, 'Finance degree or professional qualification and at least three years of experience.', 1, 300004, 0.00, 7500.00, NULL, 'Finance', 3, 3, 1, 40, 0),
(5, 'Fellow', 10000.00, 'Finance degree or professional qualification and at least eight years of experience.', 1, 300005, 0.00, 10000.00, NULL, 'Finance', 3, 8, 1, 50, 0),
(6, 'Test Advanced 1', 7100.00, 'Demo office criteria', 0, 300006, 125.50, 6200.00, 100.00, 'Finance', 3, 3, 1, 60, 0),
(7, 'Test Advanced', 7100.00, 'Demo office criteria', 1, 300007, 125.50, 6100.00, 100.00, 'Finance', 3, 3, 1, 60, 0);

-- --------------------------------------------------------

--
-- Table structure for table `membership_certificates`
--

CREATE TABLE `membership_certificates` (
  `subscription_id` int(11) NOT NULL,
  `certificate_no` varchar(40) NOT NULL,
  `member_name` varchar(511) NOT NULL,
  `tier_name` varchar(255) NOT NULL,
  `issued_at` datetime NOT NULL,
  `issued_by` int(11) NOT NULL,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `membership_settings`
--

CREATE TABLE `membership_settings` (
  `setting_id` tinyint(3) UNSIGNED NOT NULL,
  `grace_days` tinyint(3) UNSIGNED NOT NULL DEFAULT 14,
  `first_reminder` tinyint(3) UNSIGNED NOT NULL DEFAULT 30,
  `second_reminder` tinyint(3) UNSIGNED NOT NULL DEFAULT 7,
  `last_reminder` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `membership_settings`
--

INSERT INTO `membership_settings` (`setting_id`, `grace_days`, `first_reminder`, `second_reminder`, `last_reminder`, `is_deleted`) VALUES
(1, 14, 30, 7, 1, 0);

-- --------------------------------------------------------

--
-- Table structure for table `membership_subscription`
--

CREATE TABLE `membership_subscription` (
  `subscription_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `s_type` enum('New','Renewal','Upgrade','Reactivation') NOT NULL,
  `s_status` enum('Active','Expired','Lapsed','Cancelled','Inactive','Pending') NOT NULL,
  `start_date` datetime DEFAULT NULL,
  `end_date` datetime DEFAULT NULL,
  `record_created_date` datetime NOT NULL,
  `application_id` int(11) DEFAULT NULL,
  `previous_subscription_id` int(11) DEFAULT NULL,
  `fee_due` decimal(10,2) DEFAULT NULL,
  `annual_fee_snapshot` decimal(10,2) DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `request_note` varchar(255) NOT NULL DEFAULT '',
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `payment_id` int(11) NOT NULL,
  `subscription_id` int(11) NOT NULL,
  `pm_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `reference_no` varchar(50) NOT NULL,
  `slip_path` varchar(255) NOT NULL DEFAULT '',
  `payemnt_date` datetime NOT NULL,
  `status` enum('Success','Pending','On Hold','Decline','Withdrawn') NOT NULL,
  `verified_by` int(11) DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `mime_type` varchar(80) DEFAULT NULL,
  `file_content` mediumblob DEFAULT NULL,
  `verification_notes` varchar(255) NOT NULL DEFAULT '',
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_method`
--

CREATE TABLE `payment_method` (
  `pm_id` int(11) NOT NULL,
  `description` varchar(255) NOT NULL,
  `requires_proof` tinyint(1) NOT NULL DEFAULT 0,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment_method`
--

INSERT INTO `payment_method` (`pm_id`, `description`, `requires_proof`, `is_deleted`) VALUES
(1, 'Card', 0, 0),
(2, 'Cash', 0, 0),
(3, 'Payment slip', 1, 0),
(4, 'Voucher', 1, 0);

-- --------------------------------------------------------

--
-- Table structure for table `payment_receipts`
--

CREATE TABLE `payment_receipts` (
  `receipt_id` int(11) NOT NULL,
  `payment_id` int(11) NOT NULL,
  `receipt_no` varchar(30) NOT NULL,
  `issued_at` datetime NOT NULL,
  `issued_by` int(11) NOT NULL,
  `file_path` varchar(255) NOT NULL DEFAULT '',
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `user_no` int(11) DEFAULT NULL,
  `f_name` varchar(255) NOT NULL,
  `l_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_date` datetime NOT NULL,
  `role_id` int(11) NOT NULL,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
  `failed_login_attempts` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `password_reset_token_hash` char(64) DEFAULT NULL,
  `password_reset_expires` datetime DEFAULT NULL,
  `title` varchar(100) DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `gender` varchar(255) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `city` varchar(255) DEFAULT NULL,
  `phone` varchar(35) DEFAULT NULL,
  `profession` varchar(255) DEFAULT NULL,
  `organisation` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `user_no`, `f_name`, `l_name`, `email`, `password_hash`, `is_active`, `created_date`, `role_id`, `is_deleted`, `failed_login_attempts`, `locked_until`, `password_reset_token_hash`, `password_reset_expires`) VALUES
(1, 100001, 'William', 'Brown', 'wby@gmail.com', '$2y$12$2jzmMz.0L10Pz4kFc.y4yOiiZa4PWEfcFW7Rm8I.ttTGqu79Y9i4K', 1, '2026-12-12 20:01:22', 3, 0, 0, NULL, NULL, NULL),
(2, 100002, 'Sandani', 'Malsha', 'sam@gmail.com', '$2y$12$Zk6sjBwALYL9htWdsMhVqOMWivb.MsR6nS2q0oATwzC6JeLVtvYIG', 1, '2026-12-12 20:01:22', 4, 0, 0, NULL, NULL, NULL),
(3, 100003, 'Dewmini', 'Anuththara', 'dza@gmail.com', '$2y$12$gY3cAMmyjrcfSb13XIsrBucA1Sw/1k9iOY/8FqGHNzWqli.bpUQJ6', 1, '2026-12-12 20:01:22', 4, 0, 0, NULL, NULL, NULL),
(4, 100004, 'Yasith', 'Jayasooriya', 'dew.anu123@gmail.com', '$2y$12$hI/uqCj4.QzI2wAYw4X0geHxRCSK/bx96pSePwgt7hevwRXYdd2r.', 1, '2026-12-12 20:01:22', 2, 0, 0, NULL, NULL, NULL),
(5, 100005, 'Pravini', 'Kuruppu', 'pravini.kurupz@gmail.com', '$2y$12$/BoFFVCnjECZmrQB4Ow0Xe9TlTEu4BipRKny0PAZXMWTfKE5qB95u', 1, '2026-12-12 20:01:22', 1, 0, 0, NULL, NULL, NULL),
(6, 100006, 'Test', 'User', 'test+user@gmail.com', '$2y$12$sNatZt57lNjtgYBYbafdgOy00I.nsR99HUqTt2oz3VO4UoFVvBYLm', 0, '2026-12-23 10:36:29', 1, 1, 0, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `user_role`
--

CREATE TABLE `user_role` (
  `role_id` int(100) NOT NULL,
  `role_name` varchar(100) NOT NULL,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_role`
--

INSERT INTO `user_role` (`role_id`, `role_name`, `is_deleted`) VALUES
(1, 'Non-member', 0),
(2, 'Member', 0),
(3, 'Membership Manager', 0),
(4, 'Membership Staff', 0);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `application_documents`
--
ALTER TABLE `application_documents`
  ADD PRIMARY KEY (`doc_id`),
  ADD KEY `application_documents_ibfk_1` (`application_id`),
  ADD KEY `ix_application_documents_deleted` (`application_id`,`is_deleted`);

--
-- Indexes for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `job_id` (`job_id`),
  ADD KEY `logged_by` (`logged_by`),
  ADD KEY `ix_audit_deleted` (`deleted_at`,`log_id`),
  ADD KEY `ix_audit_log_is_deleted` (`is_deleted`),
  ADD KEY `fk_audit_editor_snapshot` (`note_updated_by`),
  ADD KEY `fk_audit_deleter_snapshot` (`deleted_by`);

--
-- Indexes for table `daily_batch_job`
--
ALTER TABLE `daily_batch_job`
  ADD PRIMARY KEY (`job_id`),
  ADD KEY `run_by` (`run_by`),
  ADD KEY `ix_daily_batch_job_is_deleted` (`is_deleted`);

--
-- Indexes for table `email_archive`
--
ALTER TABLE `email_archive`
  ADD PRIMARY KEY (`email_id`),
  ADD UNIQUE KEY `uq_email_notification_unique_key` (`notification_unique_key`),
  ADD KEY `payment_id` (`payment_id`),
  ADD KEY `et_id` (`et_id`),
  ADD KEY `email_archive_ibfk_3` (`subscription_id`),
  ADD KEY `email_archive_ibfk_4` (`user_id`),
  ADD KEY `sent_by` (`sent_by`),
  ADD KEY `ix_email_pending` (`delivery_status`,`email_id`),
  ADD KEY `ix_email_archive_is_deleted` (`is_deleted`);

--
-- Indexes for table `email_template`
--
ALTER TABLE `email_template`
  ADD PRIMARY KEY (`et_id`),
  ADD UNIQUE KEY `uq_active_email_event` (`active_event`),
  ADD KEY `email_template_ibfk_1` (`created_by`),
  ADD KEY `ix_email_template_is_deleted` (`is_deleted`);

--
-- Indexes for table `members`
--
ALTER TABLE `members`
  ADD PRIMARY KEY (`member_id`),
  ADD UNIQUE KEY `uq_members_user` (`user_id`),
  ADD UNIQUE KEY `uq_members_no` (`membership_no`),
  ADD KEY `members_ibfk_1` (`user_id`),
  ADD KEY `ix_members_is_deleted` (`is_deleted`);

--
-- Indexes for table `membership_application`
--
ALTER TABLE `membership_application`
  ADD PRIMARY KEY (`application_id`),
  ADD KEY `membership_application_ibfk_1` (`user_id`),
  ADD KEY `membership_application_ibfk_2` (`member_id`),
  ADD KEY `membership_application_ibfk_3` (`checked_by`),
  ADD KEY `membership_application_ibfk_4` (`approved_by`),
  ADD KEY `fk_application_category` (`m_category_id`),
  ADD KEY `ix_applications_queue` (`m_status`,`submitted_date`),
  ADD KEY `ix_membership_application_is_deleted` (`is_deleted`);

--
-- Indexes for table `membership_category`
--
ALTER TABLE `membership_category`
  ADD PRIMARY KEY (`category_id`),
  ADD UNIQUE KEY `uq_category_name` (`name`),
  ADD UNIQUE KEY `uq_category_no` (`category_no`),
  ADD KEY `ix_membership_category_is_deleted` (`is_deleted`);

--
-- Indexes for table `membership_certificates`
--
ALTER TABLE `membership_certificates`
  ADD PRIMARY KEY (`subscription_id`),
  ADD UNIQUE KEY `certificate_no` (`certificate_no`),
  ADD KEY `fk_certificate_issuer` (`issued_by`),
  ADD KEY `ix_membership_certificates_is_deleted` (`is_deleted`);

--
-- Indexes for table `membership_settings`
--
ALTER TABLE `membership_settings`
  ADD PRIMARY KEY (`setting_id`),
  ADD KEY `ix_membership_settings_is_deleted` (`is_deleted`);

--
-- Indexes for table `membership_subscription`
--
ALTER TABLE `membership_subscription`
  ADD PRIMARY KEY (`subscription_id`),
  ADD UNIQUE KEY `uq_subscription_application` (`application_id`),
  ADD KEY `membership_subscription_ibfk_1` (`category_id`),
  ADD KEY `membership_subscription_ibfk_2` (`member_id`),
  ADD KEY `fk_previous_subscription` (`previous_subscription_id`),
  ADD KEY `ix_subscription_member_status_dates` (`member_id`,`s_status`,`start_date`,`end_date`),
  ADD KEY `ix_membership_subscription_is_deleted` (`is_deleted`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`payment_id`),
  ADD KEY `payments_ibfk_1` (`pm_id`),
  ADD KEY `payments_ibfk_2` (`subscription_id`),
  ADD KEY `payments_ibfk_3` (`verified_by`),
  ADD KEY `ix_payment_queue` (`status`,`payemnt_date`),
  ADD KEY `ix_payments_is_deleted` (`is_deleted`);

--
-- Indexes for table `payment_method`
--
ALTER TABLE `payment_method`
  ADD PRIMARY KEY (`pm_id`),
  ADD KEY `ix_payment_method_is_deleted` (`is_deleted`);

--
-- Indexes for table `payment_receipts`
--
ALTER TABLE `payment_receipts`
  ADD PRIMARY KEY (`receipt_id`),
  ADD UNIQUE KEY `uq_receipt_payment` (`payment_id`),
  ADD UNIQUE KEY `uq_receipt_number` (`receipt_no`),
  ADD KEY `payment_receipts_ibfk_1` (`payment_id`),
  ADD KEY `payment_receipts_ibfk_2` (`issued_by`),
  ADD KEY `ix_payment_receipts_is_deleted` (`is_deleted`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `uq_users_email` (`email`),
  ADD UNIQUE KEY `uq_users_no` (`user_no`),
  ADD KEY `users_ibfk_1` (`role_id`),
  ADD KEY `ix_users_is_deleted` (`is_deleted`);

--
-- Indexes for table `user_role`
--
ALTER TABLE `user_role`
  ADD PRIMARY KEY (`role_id`),
  ADD KEY `ix_user_role_is_deleted` (`is_deleted`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `application_documents`
--
ALTER TABLE `application_documents`
  MODIFY `doc_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `audit_log`
--
ALTER TABLE `audit_log`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `daily_batch_job`
--
ALTER TABLE `daily_batch_job`
  MODIFY `job_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `email_archive`
--
ALTER TABLE `email_archive`
  MODIFY `email_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `email_template`
--
ALTER TABLE `email_template`
  MODIFY `et_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `members`
--
ALTER TABLE `members`
  MODIFY `member_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `membership_application`
--
ALTER TABLE `membership_application`
  MODIFY `application_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `membership_category`
--
ALTER TABLE `membership_category`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `membership_subscription`
--
ALTER TABLE `membership_subscription`
  MODIFY `subscription_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `payment_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payment_method`
--
ALTER TABLE `payment_method`
  MODIFY `pm_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `payment_receipts`
--
ALTER TABLE `payment_receipts`
  MODIFY `receipt_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `user_role`
--
ALTER TABLE `user_role`
  MODIFY `role_id` int(100) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `application_documents`
--
ALTER TABLE `application_documents`
  ADD CONSTRAINT `application_documents_ibfk_1` FOREIGN KEY (`application_id`) REFERENCES `membership_application` (`application_id`) ON UPDATE CASCADE;

--
-- Constraints for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD CONSTRAINT `audit_log_ibfk_2` FOREIGN KEY (`job_id`) REFERENCES `daily_batch_job` (`job_id`),
  ADD CONSTRAINT `fk_audit_actor_user_snapshot` FOREIGN KEY (`logged_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_audit_deleter_snapshot` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_audit_editor_snapshot` FOREIGN KEY (`note_updated_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_audit_subject_user_snapshot` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `daily_batch_job`
--
ALTER TABLE `daily_batch_job`
  ADD CONSTRAINT `daily_batch_job_ibfk_1` FOREIGN KEY (`run_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `email_archive`
--
ALTER TABLE `email_archive`
  ADD CONSTRAINT `email_archive_ibfk_1` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`payment_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `email_archive_ibfk_2` FOREIGN KEY (`et_id`) REFERENCES `email_template` (`et_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `email_archive_ibfk_3` FOREIGN KEY (`subscription_id`) REFERENCES `membership_subscription` (`subscription_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `email_archive_ibfk_5` FOREIGN KEY (`sent_by`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_email_archive_user_snapshot` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `email_template`
--
ALTER TABLE `email_template`
  ADD CONSTRAINT `email_template_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;

--
-- Constraints for table `members`
--
ALTER TABLE `members`
  ADD CONSTRAINT `members_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;

--
-- Constraints for table `membership_application`
--
ALTER TABLE `membership_application`
  ADD CONSTRAINT `fk_application_category` FOREIGN KEY (`m_category_id`) REFERENCES `membership_category` (`category_id`),
  ADD CONSTRAINT `membership_application_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `membership_application_ibfk_2` FOREIGN KEY (`member_id`) REFERENCES `members` (`member_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `membership_application_ibfk_3` FOREIGN KEY (`checked_by`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `membership_application_ibfk_4` FOREIGN KEY (`approved_by`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;

--
-- Constraints for table `membership_certificates`
--
ALTER TABLE `membership_certificates`
  ADD CONSTRAINT `fk_certificate_issuer` FOREIGN KEY (`issued_by`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `fk_certificate_subscription` FOREIGN KEY (`subscription_id`) REFERENCES `membership_subscription` (`subscription_id`);

--
-- Constraints for table `membership_subscription`
--
ALTER TABLE `membership_subscription`
  ADD CONSTRAINT `fk_previous_subscription` FOREIGN KEY (`previous_subscription_id`) REFERENCES `membership_subscription` (`subscription_id`),
  ADD CONSTRAINT `fk_subscription_application` FOREIGN KEY (`application_id`) REFERENCES `membership_application` (`application_id`),
  ADD CONSTRAINT `membership_subscription_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `membership_category` (`category_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `membership_subscription_ibfk_2` FOREIGN KEY (`member_id`) REFERENCES `members` (`member_id`) ON UPDATE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`pm_id`) REFERENCES `payment_method` (`pm_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `payments_ibfk_2` FOREIGN KEY (`subscription_id`) REFERENCES `membership_subscription` (`subscription_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `payments_ibfk_3` FOREIGN KEY (`verified_by`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;

--
-- Constraints for table `payment_receipts`
--
ALTER TABLE `payment_receipts`
  ADD CONSTRAINT `payment_receipts_ibfk_1` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`payment_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `payment_receipts_ibfk_2` FOREIGN KEY (`issued_by`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `user_role` (`role_id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
