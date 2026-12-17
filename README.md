# Crownpeak Student Project Tracking System

A mobile-first student project tracking system for students, administrators, developers, and referrers in Ghana. Crownpeak branding is retained from the supplied logo. The interface uses PHP, Bootstrap, custom CSS, vanilla JavaScript, and Font Awesome, with no framework or frontend build step.

## Front-end preview (no database)

The default app entry is the interactive front end. It does not connect to MySQL and does not send payments, email, or SMS. Changes are stored in the browser's `localStorage`; there is no visible preview banner or reset button.

1. Start Apache from the XAMPP Control Panel (MySQL can remain stopped).
2. Open `http://localhost/PROJECT_TRACKING_SYSTEM/`.
3. Use the **Workspace** selector in the top bar to switch among administrator, student, developer, and referrer views.
4. To restore sample data, clear this site's browser storage for the current origin.

The preview includes role-based administrator, super-administrator, student, developer, and referrer views; student registration with a local OTP step; administrator invitations with a local account-setup link; project requests that snapshot package terms and milestone templates; deposit/full-payment gates; assignment acceptance and reassignment history; milestone progress; public/internal project updates; file metadata; sample payment, refund, receipt, and commission flows; payout details; notification/template previews; date-filtered reports; and CSV export.

The public home page includes an accessible, browser-persisted dark-mode switch, responsive layouts, and motion effects that respect reduced-motion preferences.

These are browser-only simulations. Passwords are never stored, OTP/setup codes are displayed locally, payments and refunds are not processed, SMS/email messages are not delivered, and file contents are not uploaded or retained (only allowed file metadata is stored). Changes remain in this browser's `localStorage`; they are not shared across devices and must not be used as real business records.

## Database-backed application (optional, later)

The original PHP/MySQL application remains available when you choose to set it up. Start MySQL and open `http://localhost/PROJECT_TRACKING_SYSTEM/setup.php` to create the database and first administrator. After that, open `http://localhost/PROJECT_TRACKING_SYSTEM/?backend=1` to switch into the database-backed app; this choice is remembered in a browser cookie. Open `http://localhost/PROJECT_TRACKING_SYSTEM/?preview=1` to return to the no-database front-end preview. The first setup needs a MySQL account with permission to create a database and tables. Do not leave a publicly accessible, unfinished installer on a production host.

Use PHP 8.0+ with `pdo_mysql`, `curl`, `fileinfo`, and `openssl` enabled. Local defaults expect MySQL on `127.0.0.1`, database `project_tracking_system`, user `root`, and an empty password. Override these using `PTS_DB_HOST`, `PTS_DB_NAME`, `PTS_DB_USER`, and `PTS_DB_PASS` environment variables. Once installed, add categories, packages, milestone templates, add-ons, and referral commission rules from the admin workspace.

## Local OTP and account setup

In the default `PTS_ENV=development` mode, registration OTP codes and password-reset links are shown in the local browser to support testing before an SMS/email provider is selected. This mode is for local development only. Set `PTS_ENV=production` before deployment; development codes and links will no longer be shown.

Accounts created by an administrator receive a one-time password setup link through the SMS queue. Until a provider is configured, an administrator can copy that queued link from **Settings → SMS delivery log** and share it securely.

## Paystack

Set these environment variables for the PHP/Apache process; never place live secrets in source control:

- `PTS_PAYSTACK_PUBLIC_KEY`
- `PTS_PAYSTACK_SECRET_KEY`
- `PTS_PAYSTACK_MODE` (`test` or `live`)
- `PTS_APP_URL` (the public base URL of this installation)

In the Paystack dashboard, configure the webhook URL as:

`https://your-domain.example/PROJECT_TRACKING_SYSTEM/paystack-webhook.php`

Only server-verified transactions update project balances. Webhook signatures are checked with HMAC SHA-512, transaction references are idempotent, and amount/currency are compared with the pending payment. A browser redirect alone never marks a payment successful.

## SMS and email providers

The PRD leaves the provider selection open. Workers use a provider-neutral JSON HTTP contract; configure credentials as environment variables after selecting a compatible provider.

SMS variables: `PTS_SMS_API_URL`, `PTS_SMS_API_KEY`, `PTS_SMS_SENDER_ID`.

The SMS API receives a `POST` JSON body with `to`, `message`, and `sender_id`; successful responses should be JSON containing `"success": true`, and may include `message_id` and `cost_pesewas`.

Email variables: `PTS_EMAIL_API_URL`, `PTS_EMAIL_API_KEY`, `PTS_EMAIL_SENDER`.

The email API receives `to`, `from`, `subject`, and `message`; successful responses should be JSON containing `"success": true`, with optional `message_id`.

Workers retry a queued item up to three attempts and log provider failures. Run workers from the project directory using the XAMPP PHP executable, for example:

```powershell
C:\xamp\php\php.exe C:\xamp\htdocs\PROJECT_TRACKING_SYSTEM\workers\sms-worker.php
C:\xamp\php\php.exe C:\xamp\htdocs\PROJECT_TRACKING_SYSTEM\workers\email-worker.php
C:\xamp\php\php.exe C:\xamp\htdocs\PROJECT_TRACKING_SYSTEM\workers\recheck-payments.php
C:\xamp\php\php.exe C:\xamp\htdocs\PROJECT_TRACKING_SYSTEM\workers\recheck-refunds.php
C:\xamp\php\php.exe C:\xamp\htdocs\PROJECT_TRACKING_SYSTEM\workers\expire-assignments.php
```

Schedule the SMS/email workers frequently, payment rechecks at least daily, refund rechecks hourly, and assignment expiry every 15 minutes using Windows Task Scheduler or the production host's scheduler. The workers are CLI-only and reject browser requests.

Administrators can queue one-off SMS announcements to active student, developer, referrer, admin, or all-account groups. Only users with non-essential SMS enabled are included. The settings page estimates the send cost from provider-reported costs for sent messages in the previous 30 days; this is an estimate, not a live quote. The provider-neutral HTTP contract has no wallet-balance endpoint, so it cannot report a provider wallet balance or trigger a provider-specific low-wallet alert. Standard GSM-7 messages are limited to 160 characters in the broadcast form; Unicode encoding may reduce a single segment to 70 characters, and split messages may cost more.

## Upload limits

The app validates project files to 20 MB and permits PDF, DOC/DOCX, common images, ZIP, XLSX, and PPTX where applicable. PHP must also allow the request size. In `php.ini`, set at least:

```ini
upload_max_filesize = 20M
post_max_size = 25M
```

Restart Apache after changing `php.ini`. Local uploads are stored under `storage/uploads` and are served only through the authenticated `file.php` access check.

## Production checklist

- Use HTTPS, production database credentials, least-privilege database access, and `PTS_ENV=production`.
- Configure Paystack, SMS/email providers, worker scheduling, and webhook delivery before accepting live payments.
- Set a unique secret in the server environment; never commit credentials.
- Configure production object storage, signed expiring links, off-site daily backups, restore tests, retention/deletion requests, monitoring, and availability controls. The current local XAMPP implementation uses protected local upload storage and does not provide cloud storage or high-availability hosting.
- Review the privacy policy and applicable Ghanaian data-protection obligations, including the Data Protection Act, 2012 (Act 843), with the business before onboarding real students.
- Consider adding rate limiting at the web server level, periodic log review, database backup monitoring, and production security testing.

## Included workflows

- Student registration, OTP verification, referral attribution, privacy consent, and password reset.
- Role-aware admin, developer, referrer, and student workspaces.
- Package/category setup, price snapshots, add-ons, discounts, project requests, progress notes, milestones, file permissions, and delivery balance gating.
- Paystack checkout/verification/webhooks, manual payment records, receipts, partial/full Paystack refund requests, refund rechecks, and referral commission reversals.
- Referral links, configurable commission rules, hold period, approvals, and manual payout records.
- In-app/SMS/email queues, editable templates, delivery logs, role-limited reports, CSV export, and audit history.
