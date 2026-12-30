MemberConnect - cash payment handling changes

Replace only these four files in your existing project, keeping the same folder paths:
- includes/payments.php
- payments/payment_create.php
- payments/payment_update.php
- payments/payment_view.php

No database schema change is required.

Behaviour:
- Cash does not require a transaction reference or payment evidence upload.
- A cash payment is recorded as Pending until Membership Staff confirms that the cash has physically been received.
- When staff confirms cash receipt, the existing successful-payment workflow activates the membership/subscription and issues the existing receipt/certificate records.
- Card, Payment slip and Voucher retain their existing reference/evidence and staff-verification workflow.
- The same payment flow is used by initial membership purchases and renewal/upgrade subscriptions.

Important: selecting Cash does not automatically mark the payment as Success. This prevents a member from activating a membership merely by selecting Cash without actually paying the institute.
