-- Apply once, to the schema-only dump supplied with the original ZIP.
-- For a new database, import membership_management.sql instead.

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

-- Add soft-delete state to every table not covered above. Existing records remain active.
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
ALTER TABLE user_role ADD is_deleted TINYINT(1) NOT NULL DEFAULT 0, ADD KEY ix_user_role_is_deleted (is_deleted);
ALTER TABLE membership_certificates ADD is_deleted TINYINT(1) NOT NULL DEFAULT 0, ADD KEY ix_certificates_is_deleted (is_deleted);
ALTER TABLE membership_settings ADD is_deleted TINYINT(1) NOT NULL DEFAULT 0, ADD KEY ix_settings_is_deleted (is_deleted);

