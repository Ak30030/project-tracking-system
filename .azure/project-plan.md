# Student Project Tracking System — Project Plan

## Status

Approved by the user for a complete v1 build.

## Product

A mobile-first project-tracking web application for students, administrators, developers, and referrers in Ghana. Students register, verify their phone, submit one or more project requests, pay in GHS, and follow milestones through delivery. Administrators manage users, packages, pricing, assignments, payments, referral commissions, notifications, and reports. Developers update assigned work. Referrers track referred students and commissions.

## Approved product decisions

- Build the complete v1 scope in one implementation.
- Use plain PHP, CSS, vanilla JavaScript, Bootstrap, and Font Awesome; no application framework or additional frontend framework.
- Use MySQL/MariaDB for persistent storage on the existing XAMPP/PHP environment.
- Integrate Paystack using server-side PHP requests and signed, verified, idempotent webhooks; business absorbs fees. Never store card data.
- Keep SMS behind a provider-neutral adapter until a provider is selected.
- New packages default to a 50% deposit; admins can set each package's payment plan.
- Referral commission rules are created by admins; do not assume a default commission.
- Students may also have referrer capabilities. Developer pay remains outside the application.
- Show students the assigned developer's name.
- Set correction rounds per package.
- Apply the supplied Crownpeak Business Hub logo and derive the project palette from its navy, gold, and white colors. The supplied source image is `C:\Users\AKWASI FREDRICO\AppData\Roaming\Code\User\workspaceStorage\vscode-chat-images\image-1797271677655.jpeg`.

## Roles and access

- Super admin: all admin capabilities, admin account management, payment/SMS settings, and audit logs.
- Admin: manage users, categories/packages, assignments, payments/refunds, commissions, and operational reports.
- Developer: assigned projects, milestones, progress notes, and project files.
- Referrer: referral link/code, referred-student payment summaries, commission status, and payout details.
- Student: registration, project requests, payments, progress, comments/corrections, receipts, and eligible downloads.
- Students self-register; all other roles are created by an administrator. Enforce role checks on every server route.

## Application areas

1. Public landing, registration, login, referral links, phone OTP, password reset, and account setup.
2. Role-specific dashboards and profile/preferences.
3. Admin setup for categories, packages, milestones, add-ons, discounts, payment plans, commission rules, message templates, and user accounts.
4. Student project intake, file uploads (PDF/DOCX/images, 20 MB per file), pricing summary, cancellation before payment, and project timeline.
5. Admin assignment queue, developer workload, lead/support assignments, reassignment history, and internal project controls.
6. Developer workspace for accepting/declining assignments, milestones, visible/internal progress notes, and work-in-progress/deliverable uploads.
7. Paystack full/deposit/balance payments, verified webhook processing, pending-payment rechecks, manual payments/refunds, payment history, and downloadable receipts.
8. Referral attribution, commission ledger and reversals, admin approval/payout records, and referrer bank details with admin-only access.
9. SMS queue/logging/retries, configurable templates, matching email/in-app notifications, low-wallet alert, and user notification preferences. Provider connection remains configurable until selected.
10. Admin reporting, filters, CSV exports, immutable audit history, and operational settings.
11. Student delivery confirmation/correction requests and balance-gated deliverable downloads.

## Key workflows and rules

- Validate registration data and consent; verify phone by OTP before allowing payment. Rate-limit login and OTP attempts.
- Referral attribution is fixed at sign-up, supports code or 30-day referral-link cookie, and blocks self-referral. Admin-only changes are audited.
- Snapshot package pricing on project creation so later price edits do not change existing orders. Store money as integer pesewas.
- Only server-verified Paystack transactions in GHS update balances. Verify webhook signatures and transaction amounts/currency; deduplicate by reference.
- Create commissions only for verified money received; refunds reverse the associated commission. Admins set the applicable rules and mark approved commissions paid manually.
- Paid/deposit-paid projects enter the oldest-first assignment queue. Record assignment history and calculate progress from completed milestones.
- Keep status changes, actor, timestamps, and notes in a project timeline. Deliverables remain unavailable until the balance is paid.
- Preserve deactivated users' history. Log all administrative money, pricing, account, and assignment changes.

## Technical approach and boundaries

- PHP server-rendered pages and PHP request handlers; MySQL/MariaDB schema and migrations/setup scripts.
- Bootstrap responsive components, custom CSS design tokens, vanilla JavaScript for progressive enhancement, and Font Awesome icons.
- PHP cURL for Paystack and the selected SMS gateway; secrets belong in local configuration outside versioned source files.
- Local filesystem storage for development uploads, with access checks and download authorization. The PRD's cloud object storage, signed cloud links, deployment HA, and production backup operations require production infrastructure and are not represented as available from a local-only PHP/XAMPP app.
- Implement durable database-backed notification/webhook work queues and retryable workers runnable through PHP CLI/cron; hosting must schedule those workers in production.
- Do not add a framework, package manager dependency, frontend build pipeline, or other programming language.

## UX and visual direction

- Mobile-first role-specific navigation with clear current location, concise action labels, predictable tables/cards, and accessible forms.
- Use the supplied logo and colors consistently across login, header/sidebar, buttons, focus states, and status indicators.
- Restrained transitions and feedback animations; respect reduced-motion preferences.
- Show explicit empty, loading, validation, success, and error states. Use confirmation for irreversible or financial actions.

## Initial implementation sequence

1. Establish PHP/MySQL configuration, schema/setup, shared layout, authentication, role authorization, and branded responsive shell.
2. Implement account administration, student registration/OTP, categories, packages, pricing snapshots, and project intake.
3. Implement Paystack/manual payment flows, webhook verification/idempotency, receipts, assignment, developer workspaces, milestones, files, and delivery gates.
4. Implement referrals/commissions, SMS/email/in-app notification infrastructure, audit log, dashboards, reports, and CSV export.
5. Validate role boundaries, financial invariants, core workflows, responsive behavior, and setup instructions.

## Acceptance criteria

- The application runs in the existing XAMPP environment using PHP and MySQL/MariaDB without a frontend build step.
- Each role sees only its authorized actions and data.
- Students can register, verify a phone, create projects, make verified payments, and track work.
- Admins can manage packages/users, assign projects, record payments, view reports, and audit critical changes.
- Developers can progress assigned projects; referrers can view attributed referrals and commissions.
- Repeated payment webhooks do not duplicate balances or commissions; unpaid balances prevent deliverable downloads.
- Key pages work on mobile and desktop and use the provided logo-derived brand colors.

## Inputs still needed

- Production SMS gateway credentials/provider selection and Paystack live credentials; these must be configured locally and must not be committed.
- Production hosting details for cloud storage, worker scheduling, backups, and high availability.
