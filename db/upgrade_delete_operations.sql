-- Run once against an existing database from the previous project package.
-- Back up the database first. Do not run this after importing membership_management.sql.

ALTER TABLE application_documents
  ADD is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  ADD KEY ix_application_documents_deleted (application_id, is_deleted);

ALTER TABLE audit_log
  DROP FOREIGN KEY fk_audit_archiver,
  DROP INDEX ix_audit_archive,
  CHANGE archived_at deleted_at DATETIME NULL,
  CHANGE archived_by deleted_by INT NULL,
  ADD CONSTRAINT fk_audit_deleter FOREIGN KEY (deleted_by) REFERENCES users (user_id),
  ADD KEY ix_audit_deleted (deleted_at, log_id);

-- The previous package already had users.is_deleted; index it with the other flags below.
ALTER TABLE users ADD KEY ix_users_is_deleted (is_deleted);

-- Add soft-delete state to every remaining application table. Existing records remain active.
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
