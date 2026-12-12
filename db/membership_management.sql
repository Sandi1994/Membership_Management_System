-- Select an empty database in phpMyAdmin before importing this file.
-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 08, 2026 at 10:35 AM
-- Target database: Oracle MySQL 8.0+
-- PHP Version: 8.2.12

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
  `file_path` int(11) NOT NULL,
  `uploaded_date` datetime NOT NULL,
  `remarks` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_log`
--

CREATE TABLE `audit_log` (
  `log_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `job_id` int(11) NOT NULL,
  `action` varchar(100) NOT NULL,
  `entity_name` varchar(100) NOT NULL,
  `entity_id` int(11) NOT NULL,
  `old_value` varchar(255) DEFAULT NULL,
  `new_value` varchar(255) DEFAULT NULL,
  `logged_at` datetime NOT NULL,
  `logged_by` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
  `status_message` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `email_archive`
--

CREATE TABLE `email_archive` (
  `email_id` int(11) NOT NULL,
  `et_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `subscription_id` int(11) DEFAULT NULL,
  `payment_id` int(11) DEFAULT NULL,
  `recipeint_email` varchar(255) NOT NULL,
  `sent_at` datetime NOT NULL,
  `sent_by` int(11) NOT NULL,
  `delivery_status` enum('Sent','Failed','Pending','') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `email_template`
--

CREATE TABLE `email_template` (
  `et_id` int(11) NOT NULL,
  `et_title` int(11) NOT NULL,
  `et_description` varchar(255) NOT NULL,
  `et_body` varchar(300) NOT NULL,
  `et_type` enum('Member Application Submitted','Payment Success','Payment Declined','Renewal - 30 days','Renewal - 7 days','Renewal - 1 day','Membership Cancelled','Member Application Approved','Membership Reactivated','Membership Upgrade','Member Registration') NOT NULL,
  `created_at` datetime NOT NULL,
  `created_by` int(11) NOT NULL,
  `is_active` tinyint(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `members`
--

CREATE TABLE `members` (
  `member_id` int(11) NOT NULL,
  `membership_no` int(100) NOT NULL,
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
  `joined_date` datetime NOT NULL,
  `gender` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `membership_application`
--

CREATE TABLE `membership_application` (
  `application_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `m_category_id` int(11) NOT NULL,
  `m_status` enum('Active','Inactive','Pending','Deleted') NOT NULL,
  `qualification` varchar(255) NOT NULL,
  `industry_experience` varchar(255) NOT NULL,
  `submitted_date` datetime NOT NULL,
  `checked_by` int(11) NOT NULL,
  `checked_date` datetime NOT NULL,
  `approved_by` int(11) NOT NULL,
  `approved_date` datetime NOT NULL,
  `remarks` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `membership_category`
--

CREATE TABLE `membership_category` (
  `category_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `annual_fee` decimal(10,2) NOT NULL,
  `elgibility_notes` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
  `start_date` datetime NOT NULL,
  `end_date` datetime NOT NULL,
  `record_created_date` datetime NOT NULL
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
  `slip_path` varchar(255) NOT NULL,
  `payemnt_date` datetime NOT NULL,
  `status` enum('Success','Pending','On Hold','Decline') NOT NULL,
  `verified_by` int(11) NOT NULL,
  `verified_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_method`
--

CREATE TABLE `payment_method` (
  `pm_id` int(11) NOT NULL,
  `description` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
  `file_path` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `f_name` varchar(255) NOT NULL,
  `l_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL,
  `created_date` datetime NOT NULL,
  `role_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_role`
--

CREATE TABLE `user_role` (
  `role_id` int(100) NOT NULL,
  `role_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `application_documents`
--
ALTER TABLE `application_documents`
  ADD PRIMARY KEY (`doc_id`),
  ADD KEY `application_documents_ibfk_1` (`application_id`);

--
-- Indexes for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `job_id` (`job_id`),
  ADD KEY `logged_by` (`logged_by`);

--
-- Indexes for table `daily_batch_job`
--
ALTER TABLE `daily_batch_job`
  ADD PRIMARY KEY (`job_id`),
  ADD KEY `run_by` (`run_by`);

--
-- Indexes for table `email_archive`
--
ALTER TABLE `email_archive`
  ADD PRIMARY KEY (`email_id`),
  ADD KEY `payment_id` (`payment_id`),
  ADD KEY `et_id` (`et_id`),
  ADD KEY `email_archive_ibfk_3` (`subscription_id`),
  ADD KEY `email_archive_ibfk_4` (`user_id`),
  ADD KEY `sent_by` (`sent_by`);

--
-- Indexes for table `email_template`
--
ALTER TABLE `email_template`
  ADD PRIMARY KEY (`et_id`),
  ADD KEY `email_template_ibfk_1` (`created_by`);

--
-- Indexes for table `members`
--
ALTER TABLE `members`
  ADD PRIMARY KEY (`member_id`),
  ADD KEY `members_ibfk_1` (`user_id`);

--
-- Indexes for table `membership_application`
--
ALTER TABLE `membership_application`
  ADD PRIMARY KEY (`application_id`),
  ADD KEY `membership_application_ibfk_1` (`user_id`),
  ADD KEY `membership_application_ibfk_2` (`member_id`),
  ADD KEY `membership_application_ibfk_3` (`checked_by`),
  ADD KEY `membership_application_ibfk_4` (`approved_by`);

--
-- Indexes for table `membership_category`
--
ALTER TABLE `membership_category`
  ADD PRIMARY KEY (`category_id`);

--
-- Indexes for table `membership_subscription`
--
ALTER TABLE `membership_subscription`
  ADD PRIMARY KEY (`subscription_id`),
  ADD KEY `membership_subscription_ibfk_1` (`category_id`),
  ADD KEY `membership_subscription_ibfk_2` (`member_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`payment_id`),
  ADD KEY `payments_ibfk_1` (`pm_id`),
  ADD KEY `payments_ibfk_2` (`subscription_id`),
  ADD KEY `payments_ibfk_3` (`verified_by`);

--
-- Indexes for table `payment_method`
--
ALTER TABLE `payment_method`
  ADD PRIMARY KEY (`pm_id`);

--
-- Indexes for table `payment_receipts`
--
ALTER TABLE `payment_receipts`
  ADD PRIMARY KEY (`receipt_id`),
  ADD KEY `payment_receipts_ibfk_1` (`payment_id`),
  ADD KEY `payment_receipts_ibfk_2` (`issued_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD KEY `users_ibfk_1` (`role_id`);

--
-- Indexes for table `user_role`
--
ALTER TABLE `user_role`
  ADD PRIMARY KEY (`role_id`);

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
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `daily_batch_job`
--
ALTER TABLE `daily_batch_job`
  MODIFY `job_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `email_archive`
--
ALTER TABLE `email_archive`
  MODIFY `email_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `email_template`
--
ALTER TABLE `email_template`
  MODIFY `et_id` int(11) NOT NULL AUTO_INCREMENT;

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
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT;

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
  MODIFY `pm_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payment_receipts`
--
ALTER TABLE `payment_receipts`
  MODIFY `receipt_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user_role`
--
ALTER TABLE `user_role`
  MODIFY `role_id` int(100) NOT NULL AUTO_INCREMENT;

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
  ADD CONSTRAINT `audit_log_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `audit_log_ibfk_2` FOREIGN KEY (`job_id`) REFERENCES `daily_batch_job` (`job_id`),
  ADD CONSTRAINT `audit_log_ibfk_3` FOREIGN KEY (`logged_by`) REFERENCES `users` (`user_id`);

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
  ADD CONSTRAINT `email_archive_ibfk_4` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `email_archive_ibfk_5` FOREIGN KEY (`sent_by`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;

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
  ADD CONSTRAINT `membership_application_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `membership_application_ibfk_2` FOREIGN KEY (`member_id`) REFERENCES `members` (`member_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `membership_application_ibfk_3` FOREIGN KEY (`checked_by`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `membership_application_ibfk_4` FOREIGN KEY (`approved_by`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;

--
-- Constraints for table `membership_subscription`
--
ALTER TABLE `membership_subscription`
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

ALTER TABLE users
  ADD user_no INT NULL DEFAULT NULL AFTER user_id,
  ADD is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  ALTER is_active SET DEFAULT 1,
  ADD UNIQUE KEY uq_users_no (user_no),
  ADD UNIQUE KEY uq_users_email (email);
UPDATE users SET user_no = user_id + 100000 WHERE user_no IS NULL;

ALTER TABLE members
  MODIFY membership_no INT NULL,
  MODIFY joined_date DATETIME NULL,
  ADD phone VARCHAR(30) NOT NULL DEFAULT '',
  ADD UNIQUE KEY uq_members_user (user_id),
  ADD UNIQUE KEY uq_members_no (membership_no);

ALTER TABLE membership_category
  CHANGE annual_fee new_membership_fee DECIMAL(10,2) NOT NULL,
  CHANGE elgibility_notes eligibility_notes VARCHAR(500) NOT NULL,
  ADD category_no INT NULL,
  ADD joining_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  ADD renewal_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  ADD upgrade_fee DECIMAL(10,2) NULL DEFAULT NULL,
  ADD UNIQUE KEY uq_category_no (category_no),
  ADD required_track ENUM('Any','Student','Related','Finance') NOT NULL DEFAULT 'Any',
  ADD min_qualification TINYINT UNSIGNED NOT NULL DEFAULT 0,
  ADD min_years TINYINT UNSIGNED NOT NULL DEFAULT 0,
  ADD evidence_required TINYINT(1) NOT NULL DEFAULT 0,
  ADD tier_rank INT NOT NULL DEFAULT 0,
  ADD UNIQUE KEY uq_category_name (name);

ALTER TABLE membership_application
  MODIFY member_id INT NULL,
  MODIFY m_status ENUM('Active','Inactive','Pending','Deleted','Checked','Approved','Rejected','Withdrawn') NOT NULL,
  MODIFY checked_by INT NULL,
  MODIFY checked_date DATETIME NULL,
  MODIFY approved_by INT NULL,
  MODIFY approved_date DATETIME NULL,
  MODIFY remarks VARCHAR(255) NOT NULL DEFAULT '',
  ADD CONSTRAINT fk_application_category FOREIGN KEY (m_category_id) REFERENCES membership_category (category_id),
  ADD request_type ENUM('New','Upgrade','Reactivation') NOT NULL DEFAULT 'New',
  ADD check_notes VARCHAR(255) NOT NULL DEFAULT '',
  ADD eligibility_result ENUM('Met','Unmet') NULL,
  ADD qualification_level TINYINT UNSIGNED NOT NULL DEFAULT 0,
  ADD professional_track ENUM('Student','Related','Finance','Other') NOT NULL DEFAULT 'Other',
  ADD title VARCHAR(100) NOT NULL DEFAULT '',
  ADD dob DATE NULL,
  ADD address VARCHAR(255) NOT NULL DEFAULT '',
  ADD city VARCHAR(255) NOT NULL DEFAULT '',
  ADD phone VARCHAR(30) NOT NULL DEFAULT '',
  ADD profession VARCHAR(255) NOT NULL DEFAULT '',
  ADD organisation VARCHAR(255) NOT NULL DEFAULT '',
  ADD gender VARCHAR(255) NOT NULL DEFAULT '',
  ADD quoted_fee DECIMAL(10,2) NULL,
  ADD annual_fee_snapshot DECIMAL(10,2) NULL,
  ADD KEY ix_applications_queue (m_status, submitted_date);

ALTER TABLE application_documents
  MODIFY file_path VARCHAR(255) NOT NULL,
  MODIFY remarks VARCHAR(255) NOT NULL DEFAULT '',
  ADD mime_type VARCHAR(80) NULL,
  ADD file_content MEDIUMBLOB NULL,
  ADD is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  ADD KEY ix_application_documents_deleted (application_id, is_deleted);

ALTER TABLE membership_subscription
  MODIFY start_date DATETIME NULL,
  MODIFY end_date DATETIME NULL,
  ADD application_id INT NULL,
  ADD previous_subscription_id INT NULL,
  ADD fee_due DECIMAL(10,2) NULL,
  ADD annual_fee_snapshot DECIMAL(10,2) NULL,
  ADD cancelled_at DATETIME NULL,
  ADD request_note VARCHAR(255) NOT NULL DEFAULT '',
  ADD UNIQUE KEY uq_subscription_application (application_id),
  ADD CONSTRAINT fk_subscription_application FOREIGN KEY (application_id) REFERENCES membership_application (application_id),
  ADD CONSTRAINT fk_previous_subscription FOREIGN KEY (previous_subscription_id) REFERENCES membership_subscription (subscription_id),
  ADD KEY ix_subscription_member_status_dates (member_id, s_status, start_date, end_date);

ALTER TABLE payments
  MODIFY status ENUM('Success','Pending','On Hold','Decline','Withdrawn') NOT NULL,
  MODIFY slip_path VARCHAR(255) NOT NULL DEFAULT '',
  MODIFY verified_by INT NULL,
  MODIFY verified_at DATETIME NULL,
  ADD mime_type VARCHAR(80) NULL,
  ADD file_content MEDIUMBLOB NULL,
  ADD verification_notes VARCHAR(255) NOT NULL DEFAULT '',
  ADD KEY ix_payment_queue (status, payemnt_date);

ALTER TABLE payment_method ADD requires_proof TINYINT(1) NOT NULL DEFAULT 0;

ALTER TABLE payment_receipts
  MODIFY file_path VARCHAR(255) NOT NULL DEFAULT '',
  ADD UNIQUE KEY uq_receipt_payment (payment_id),
  ADD UNIQUE KEY uq_receipt_number (receipt_no);

CREATE TABLE membership_certificates (
  subscription_id INT NOT NULL PRIMARY KEY,
  certificate_no VARCHAR(40) NOT NULL UNIQUE,
  member_name VARCHAR(511) NOT NULL,
  tier_name VARCHAR(255) NOT NULL,
  issued_at DATETIME NOT NULL,
  issued_by INT NOT NULL,
  CONSTRAINT fk_certificate_subscription FOREIGN KEY (subscription_id) REFERENCES membership_subscription (subscription_id),
  CONSTRAINT fk_certificate_issuer FOREIGN KEY (issued_by) REFERENCES users (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE membership_settings (
  setting_id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
  grace_days TINYINT UNSIGNED NOT NULL DEFAULT 14,
  first_reminder TINYINT UNSIGNED NOT NULL DEFAULT 30,
  second_reminder TINYINT UNSIGNED NOT NULL DEFAULT 7,
  last_reminder TINYINT UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE audit_log
  MODIFY job_id INT NULL,
  ADD manager_note VARCHAR(500) NOT NULL DEFAULT '',
  ADD note_updated_at DATETIME NULL,
  ADD note_updated_by INT NULL,
  ADD deleted_at DATETIME NULL,
  ADD deleted_by INT NULL,
  ADD CONSTRAINT fk_audit_editor FOREIGN KEY (note_updated_by) REFERENCES users (user_id),
  ADD CONSTRAINT fk_audit_deleter FOREIGN KEY (deleted_by) REFERENCES users (user_id),
  ADD KEY ix_audit_deleted (deleted_at, log_id);

ALTER TABLE email_template
  MODIFY et_title VARCHAR(200) NOT NULL,
  MODIFY et_body TEXT NOT NULL,
  MODIFY et_type ENUM('Member Application Submitted','Payment Success','Payment Declined','Renewal - 30 days',
    'Renewal - 7 days','Renewal - 1 day','Membership Cancelled','Member Application Approved','Membership Reactivated',
    'Membership Upgrade','Member Registration','Member Application Rejected','Payment On Hold',
    'Membership Renewed','Renewal Reminder') NOT NULL,
  MODIFY created_by INT NULL,
  ADD active_event VARCHAR(80) GENERATED ALWAYS AS (CASE WHEN is_active = 1 THEN CAST(et_type AS CHAR) ELSE NULL END) STORED,
  ADD UNIQUE KEY uq_active_email_event (active_event);


ALTER TABLE email_archive
  MODIFY delivery_status ENUM('Sent','Failed','Pending','','Skipped') NOT NULL,
  MODIFY et_id INT NULL,
  MODIFY sent_at DATETIME NULL,
  MODIFY sent_by INT NULL,
  ADD queued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ADD subject_line VARCHAR(200) NULL,
  ADD message_body TEXT NULL,
  ADD dedupe_key VARCHAR(120) NULL,
  ADD reminder_days TINYINT UNSIGNED NULL,
  ADD UNIQUE KEY uq_email_dedupe (dedupe_key),
  ADD KEY ix_email_pending (delivery_status, email_id);

INSERT INTO user_role (role_id, role_name) VALUES
  (1, 'Non-member'), (2, 'Member'), (3, 'Membership Manager'), (4, 'Membership Staff');

-- Sample LKR prices and rules. Managers can change these under Membership settings.
INSERT INTO membership_category
  (name, new_membership_fee, renewal_fee, eligibility_notes, is_active, required_track, min_qualification, min_years, evidence_required, tier_rank)
VALUES
  ('Student',   1500.00, 1500.00, 'Currently enrolled in finance studies.', 1, 'Student', 1, 0, 1, 10),
  ('Affiliate', 3000.00, 3000.00, 'Works in an area connected to finance, such as law or IT.', 1, 'Related', 0, 0, 0, 20),
  ('Associate', 5000.00, 5000.00, 'Finance diploma or higher and at least two years of experience.', 1, 'Finance', 2, 2, 1, 30),
  ('Member',    7500.00, 7500.00, 'Finance degree or professional qualification and at least three years of experience.', 1, 'Finance', 3, 3, 1, 40),
  ('Fellow',   10000.00, 10000.00, 'Finance degree or professional qualification and at least eight years of experience.', 1, 'Finance', 3, 8, 1, 50);

UPDATE membership_category SET category_no = category_id + 300000;

INSERT INTO email_template (et_title, et_description, et_body, et_type, created_at, created_by, is_active) VALUES
  ('Membership renewal reminder', 'Sent before a membership expires', 'Hello {first_name},\n\n{details}', 'Renewal Reminder', NOW(), NULL, 1),
  ('Membership application received', 'Sent when an applicant submits a request', 'Hello {first_name},\n\n{details}', 'Member Application Submitted', NOW(), NULL, 1),
  ('Membership application approved', 'Sent after manager approval', 'Hello {first_name},\n\n{details}', 'Member Application Approved', NOW(), NULL, 1),
  ('Membership payment verified', 'Sent after a new membership payment', 'Hello {first_name},\n\n{details}', 'Payment Success', NOW(), NULL, 1);

INSERT INTO payment_method (description, requires_proof) VALUES
  ('Card', 0), ('Cash', 0), ('Payment slip', 1), ('Voucher', 1);

INSERT INTO membership_settings (setting_id) VALUES (1);

-- Soft-delete marker is present on every application table. Existing rows start active.
ALTER TABLE application_documents ADD KEY ix_documents_is_deleted (is_deleted);
ALTER TABLE audit_log ADD is_deleted TINYINT(1) NOT NULL DEFAULT 0, ADD KEY ix_audit_is_deleted (is_deleted);
ALTER TABLE daily_batch_job ADD is_deleted TINYINT(1) NOT NULL DEFAULT 0, ADD KEY ix_batch_job_is_deleted (is_deleted);
ALTER TABLE email_archive ADD is_deleted TINYINT(1) NOT NULL DEFAULT 0, ADD KEY ix_email_archive_is_deleted (is_deleted);
ALTER TABLE email_template ADD is_deleted TINYINT(1) NOT NULL DEFAULT 0, ADD KEY ix_email_template_is_deleted (is_deleted);
ALTER TABLE members ADD is_deleted TINYINT(1) NOT NULL DEFAULT 0, ADD KEY ix_members_is_deleted (is_deleted);
ALTER TABLE membership_application ADD is_deleted TINYINT(1) NOT NULL DEFAULT 0, ADD KEY ix_application_is_deleted (is_deleted);
ALTER TABLE membership_category ADD is_deleted TINYINT(1) NOT NULL DEFAULT 0, ADD KEY ix_category_is_deleted (is_deleted);
ALTER TABLE membership_subscription ADD is_deleted TINYINT(1) NOT NULL DEFAULT 0, ADD KEY ix_subscription_is_deleted (is_deleted);
ALTER TABLE payments ADD is_deleted TINYINT(1) NOT NULL DEFAULT 0, ADD KEY ix_payments_is_deleted (is_deleted);
ALTER TABLE payment_method ADD is_deleted TINYINT(1) NOT NULL DEFAULT 0, ADD KEY ix_payment_method_is_deleted (is_deleted);
ALTER TABLE payment_receipts ADD is_deleted TINYINT(1) NOT NULL DEFAULT 0, ADD KEY ix_receipts_is_deleted (is_deleted);
ALTER TABLE users ADD KEY ix_users_is_deleted (is_deleted);
ALTER TABLE user_role ADD is_deleted TINYINT(1) NOT NULL DEFAULT 0, ADD KEY ix_user_role_is_deleted (is_deleted);
ALTER TABLE membership_certificates ADD is_deleted TINYINT(1) NOT NULL DEFAULT 0, ADD KEY ix_certificates_is_deleted (is_deleted);
ALTER TABLE membership_settings ADD is_deleted TINYINT(1) NOT NULL DEFAULT 0, ADD KEY ix_settings_is_deleted (is_deleted);

