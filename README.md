# Membership Management System

## Run with Oracle MySQL and XAMPP Apache

Copy the updated PHP files and assets into your existing project folder. Continue with the database already configured in **config/config.php**.

## Start in XAMPP

1. Extract the **membership_management** folder into **C:/xampp/htdocs**. Start **Apache** in XAMPP and start the installed **Oracle MySQL Server 8.0+** Windows service. Leave XAMPP's database module stopped.
2. In [phpMyAdmin](http://localhost/phpmyadmin/) connected to Oracle MySQL, create a new empty database named **membership_management** and select it. Import **db/membership_management.sql**. If that name is already in use, create **membership_management_demo** and change the default database name in **config/config.php**. If your MySQL account uses a password, set **MEMBERSHIP_DB_USER** and **MEMBERSHIP_DB_PASSWORD** for Apache, or update those defaults in **config/config.php**.
3. Open the [home page](http://localhost/membership_management/). Use **Register** to create an applicant account. The registration file is **auth/register.php**.
4. Open [first manager setup](http://localhost/membership_management/admin/setup.php) on the XAMPP computer. Create a manager with a different email address. From the manager dashboard, go to **User accounts → Create user account** and select **Membership Staff** for the staff account.

For a database from the previous project package, back it up and run **db/upgrade_delete_operations.sql** once in phpMyAdmin before using this update. Do not run that migration after importing the fresh **membership_management.sql** file.

### Delete permissions

Every application table has an `is_deleted` flag, and existing rows default to `0` (not deleted). Delete actions keep rows in MySQL and mark them deleted; pages with a Restore action can reactivate them. Membership Staff and Managers can soft-delete eligible accounts. Only a Manager can permanently delete an account, and only after it has first been soft-deleted. Permanent deletion can still be blocked by related records. Membership tiers, email templates, audit entries, and replaced application evidence use soft deletion; they have no permanent-delete action.

Use your email or generated user number to sign in. Use separate browser profiles or sign out between the applicant, staff, and manager steps. This project requires Oracle MySQL Server 8.0+, PHP 8.2+, Apache, local Bootstrap, HTML, CSS, and vanilla JavaScript. PHP connects to MySQL using the built-in mysqli extension. phpMyAdmin is used for import and inspection.

## Find each module

| Folder | Start here | Actions |
| --- | --- | --- |
| `auth/` | `register.php` and `login.php` | Register and sign in |
| `user/` | `user_find.php` | Create, search, view, edit, soft-delete, restore, and manager-only permanently delete accounts |
| `membership_tier/` | `category_list.php` | Browse tiers and fees. Managers can also create, view, edit, soft-delete, and restore entries |
| `membership_application/` | `application.php` or `review.php` | Submit, view, edit pending applications, withdraw, check evidence, approve, or reject |
| `memberships/` | `membership_view.php` or `membership_list.php` | Create a membership by verifying an approved application’s payment, view the record, edit member details, and cancel |
| `subscription/` | `subscription_create.php`, `subscription_update.php`, `subscription_delete.php`, `subscription_view.php` | Create subscription requests, update pending request notes, withdraw pending requests, and view subscription details/history. Subscription page-specific retrieval and access checks are kept in the CRUD pages; shared payment and membership rules continue to use the existing common includes. |
| `payments/` | `payment_view.php` | Record, view, edit, or withdraw unverified payments. Staff verify payments and issue PDF documents |
| `email__templates/` | `template_list.php` and `reminder_management.php` | Create, read, edit, soft-delete, or restore templates, run the reminder batch, and view delivery status |
| `audit_logs/` | `audit_list.php` | Read automatic events, create or edit manager notes, and soft-delete or restore entries |
| `admin/` | `settings.php` and `reports.php` | Update the reminder schedule, grace period, and account roles. View membership counts, verified collections, and export CSV |

### Try the full workflow

1. Register as an applicant. Open **My applications** and pick **Affiliate**, the related-to-finance background, and no formal qualification. Enter the remaining details and submit.
2. Sign in as staff and complete the check in **Applications**. Sign in as the manager and approve that checked application.
3. Sign in as the applicant and open **My payments**. Submit a Cash payment record with a sample reference. Choose Payment slip or Voucher to demonstrate uploading evidence.
4. Sign in as staff and verify the payment. The applicant now has a membership number, an active subscription, a PDF receipt, and a PDF certificate. Open **My membership** to request renewal, upgrade, or cancellation.
5. Use **Reports** and **Audit log** from the manager dashboard to review the test records.

The included fees and eligibility thresholds are examples. Edit them under **Membership tiers**. The joining fee applies to a first membership. Renewal uses the tier’s renewal fee. A blank upgrade fee uses the difference between tier fees, and the upgrade keeps the existing expiry date. Withdrawals, cancellations, and archiving preserve payment and membership history. The print view supports PDF text outside the built-in PDF font.

### Run the reminder batch

As a manager or staff member, choose **Run batch now** on the dashboard or under **Operations → Renewal reminders**. The batch queues reminders 30, 7, and 1 day before expiry by default. Once SMTP is configured, it processes up to 250 queued or failed renewal reminder emails per run. Registration notifications are attempted immediately after the account is created and are recorded in the email archive; they are not sent by the reminder batch. This project sends through PHPMailer SMTP (it does not use PHP’s `mail()` function). Configure these environment variables for the Apache process: `MEMBERSHIP_MAIL_FROM` (the sender address), `MEMBERSHIP_SMTP_USERNAME` (your SMTP login email), and `MEMBERSHIP_SMTP_PASSWORD` (your SMTP app password). Optional settings are `MEMBERSHIP_SMTP_HOST` (defaults to `smtp.gmail.com`), `MEMBERSHIP_SMTP_PORT` (defaults to `587` for TLS), and `MEMBERSHIP_SMTP_ENCRYPTION` (defaults to `tls`). After changing Windows environment variables, restart Apache so PHP can read them. For Gmail, use a Google App Password rather than your normal account password. For command-line or scheduled delivery, set it for the account that runs the job and use:

```powershell
& 'C:\xampp\php\php.exe' -c 'C:\xampp\php\php.ini' email__templates/send_reminders.php
```

For a daily run, use Windows Task Scheduler with the absolute script path. Membership status is calculated from dates when pages load. The **Renewal reminders** page shows which messages are queued, sent or failed. The reminder batch is limited to renewal reminder records. Registration and other transactional notifications must use their immediate notification flow.

For a database created from the exact original schema-only SQL, `db/upgrade_from_original.sql` applies the changes after a backup. For a database you have already customized, use a new database for this copy and compare the existing tables before transferring your data.


## Checked locally

The auth pages pass PHP syntax checks with PHP 8.2.12. Oracle MySQL 8.0+ integration must be verified using the target MySQL Server instance before the project is considered fully tested. Live email delivery requires your mail relay.


## Membership renewal and upgrade workflow

Members manage renewals and upgrades through the four CRUD pages: `subscription_create.php`, `subscription_update.php`, `subscription_delete.php`, and `subscription_view.php`. The view page contains the subscription listing, membership history, and individual request/payment details. Shared payment and membership business rules continue to use the existing common includes; no separate subscription helper page is required.
`subscription/subscription_view.php` provides both the subscription listing and individual record details; the former list redirect has been removed.

- Choose the current tier to request a renewal, or a higher-ranked tier to
  request an upgrade. Downgrades are not offered.
- A renewal uses the tier's configured renewal fee and starts the new annual
  period on the day after the existing membership ends.
- An upgrade uses the configured upgrade fee (or the positive difference
  between annual tier fees) and takes effect for the remainder of the current
  membership period after staff verifies payment.
- The existing staff payment verification, receipt and certificate workflow is
  retained. A request does not activate or extend membership until payment is
  verified successfully.
- Reminder settings are read from `membership_settings` (defaults: 30, 7 and
  1 days before expiry; 14-day grace period).
- Run `email__templates/send_reminders.php` once daily from the operating
  system's scheduler. It processes memberships that have passed the grace
  period, queues due reminders and sends queued reminder emails when SMTP is
  configured. The script is CLI-only; do not expose it as a public web page.

Example Windows Task Scheduler action (adjust the PHP and project paths):
`C:\\xampp\\php\\php.exe C:\\xampp\\htdocs\\membership_management\\email__templates\\send_reminders.php`
