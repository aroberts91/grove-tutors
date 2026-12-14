# Grove Tutors rebuild — plan

Rulings: `../decisions.md` (D1–D9, 2026-12-10). Source inventory: `inventory.md`.

## 1. Target stack

| Layer | Choice |
|---|---|
| Runtime | PHP 8.5 (host maximum; PHP 8.6 not offered) |
| Framework | Symfony 8.2; move to 8.4 LTS when released (Nov 2027) |
| Persistence | Doctrine ORM + migrations on MariaDB/MySQL (host version) |
| UI | Twig + Symfony UX: Turbo, Stimulus, Twig Components, Live Components; Symfony Form for every form |
| Assets | Vite via `pentatrion/vite-bundle`, packages via yarn; Tailwind v4 via `@tailwindcss/vite`; Stimulus controllers bundled by Vite (`vite-plugin-symfony` Stimulus bridge). No AssetMapper/importmap (D13) |
| Tables | server-side sort/filter/paginate (Turbo frames) |
| CMS editor | TipTap (npm packages) in a Stimulus controller |
| Auth | Symfony Security, form login, remember-me, roles + voters, CSRF everywhere |
| Workflows | Symfony Workflow: arrangement, first lesson, tutor onboarding |
| Async | Messenger (Doctrine transport) + Scheduler, worker launched by cron each minute (D4) |
| Email | Symfony Mailer, Gmail API transport (D5), Twig templates |
| SMS | Symfony Notifier, ClickSend |
| Documents | PDF (Dompdf or mPDF), DOCX (PhpWord template processor), XLSX (PhpSpreadsheet) |
| Files | Flysystem local adapter outside the web root, streamed through voters |
| Secrets | Symfony secrets vault |
| Quality gates | `make check`: PHP-CS-Fixer (house `php-cs-fixer-config`), PHPStan max, PHPUnit against a real MariaDB 10.11 test service; `yarn check`: ESLint, Prettier, Vite build |
| Local dev | Docker Compose with own Docker Hub images (D14): `adamroberts91/php85-fpm:1.0.0` (+ xdebug variant), `adamroberts91/nginx:1.3.0`, `adamroberts91/node:24.21`, `mariadb:10.11`, `axllent/mailpit` |
| CI/CD | GitHub Actions (D17): CI gates on every push/PR; push to `staging` / `production` builds a release and rsyncs it to the host, then clears cache and runs migrations; layout in §5 |

## 2. Roles and authorisation

| Legacy group | New role | Notes |
|---|---|---|
| Tutors (11) | `ROLE_TUTOR` | |
| Assistant (17) | `ROLE_ASSISTANT` | |
| Consultant (13) | `ROLE_CONSULTANT` | inherits Assistant |
| Tutor Admin (10) | `ROLE_ADMIN` | inherits Consultant |
| Super Users (8) | `ROLE_SUPER_ADMIN` | inherits Admin, can impersonate (`switch_user`) |

- Voters for ownership: a tutor sees only their own timesheets, documents, bank details, arrangements.
- "Act on behalf of tutor" becomes explicit admin routes (`/admin/tutors/{id}/…`) or `switch_user`, not a session `t_id`.
- Existing bcrypt hashes migrate as-is.
- Optional TOTP 2FA for staff (`scheb/2fa-bundle`).

## 3. Cron → scheduler / events

One crontab line runs the worker every minute; Scheduler decides what is due. Every outbound notification writes `notification_log` (type, subject id, period) — this alone fixes the dedupe defects in inventory §6.

| Legacy | New trigger |
|---|---|
| `update_experience.php` | **event**: `TimesheetSubmitted` → recompute experience tier and persist |
| `update_student_school_year.php` | **removed**: school year derived from stored year + academic year at read time |
| `first-lesson-feedback-reminder.php` | scheduled workflow transition the day after `first_lesson_date` → event → email |
| `edit-arrangement-remind-job.php` (not scheduled live) | migrated as a scheduled task, disabled by default (D10) |
| `registered-tutors-reminder.php` (not scheduled live) | migrated with dedupe, disabled by default (D10) |
| `profile_not_completed_reminder.php` | scheduled daily: +1 week, +3 weeks |
| 3 timesheet reminders, 2 overdue notices, 2 SMS | one timesheet-chase schedule with configurable stages and channels |
| `first-sms-lesson-reminder.php`, `meeting_reminder.php` | scheduled, day before |
| holiday ×4, year-11/13, consultant log/fees, degree finish, birthdays | scheduled campaigns |
| Stripe "paid" (manual today) | **event**: Stripe webhook `invoice.paid` → mark paid + email client |
| Status-change emails (approve/reject tutor, consultant assigned, arrangement deactivated, timesheet submitted) | domain events + email listeners |

## 4. Delivery slices (tests first, gates green, stop for review after each)

1. **Foundations** — Symfony skeleton, Docker Compose (D14), quality gates, Vite + Tailwind + Stimulus/Turbo, base layout in the `jp-classic` look, GitHub Actions CI/CD (first deploy to the host per D11/D12).
2. **Domain schema + legacy importer** — entities for tutors, clients, students, arrangements, consultant assignments, job shares, timesheets, sessions, invoices, fees, lookups; idempotent `app:import-legacy` normalising statuses/dates/JSON; reconciliation report (row counts, invoice totals).
3. **Auth + users** — login, password reset, roles, voters, hash migration, staff 2FA.
4. **Tutor onboarding** — registration, profile, documents, bank details (re-encrypted), onboarding pipeline + emails, admin tutor list/search.
5. **Clients & arrangements** — enquiry form, clients, students, arrangement workflow, consultant assignments, job sharing + geocoded matching, tutor response page, first-lesson confirmations.
6. **Timesheets & payments** — timesheets, sessions, submit, payment orders, payroll admin, XLSX/ZIP exports.
7. **Client invoicing** — generation, PDFs, fees, Stripe + webhook, BACS, shared invoices, reminders, exports; VAT invoicing behind a flag (D19).
8. **Notifications engine** — notification log, SMS, every reminder in §3.
9. **Analytics & insights** — consultant/global dashboards, tutor insights, KID document.
10. **Public site + CMS** — pages, TipTap editor, media library, testimonials, blog, locations, FAQ accordions, per-page asides, sitemap, 301s for every legacy URL (menu paths and `index.php?option=…` links), GA4.
11. **Cutover** — FoxContact CSV export, file migration (CVs, documents, PDFs, `/images`), final import, switch document root, rollback plan, decommission Joomla.

## 5. Host (checked 2026-12-10 over SSH)

| Fact | Value |
|---|---|
| Host | `poseidon.hostns.io`, LiteSpeed, CloudLinux, DirectAdmin; SSH `u63719@grovetutors.co.uk:22` (key `~/.ssh/grove_directadmin`, alias `grove-host`) |
| Database | MariaDB 10.11.18 |
| PHP | CloudLinux PHP Selector, **one version per account**, currently 7.4 (Joomla). alt-php 5.2 → 8.5.13 installed |
| PHP per directory | `AddHandler application/x-httpd-alt-php85___lsphp .php` in `.htaccess` switches a directory to 8.5.13, but only with global default extensions (pdo_mysql, opcache, ctype). intl, mbstring, sodium, gd, zip, dom are missing; selector per-user extensions and `PHP_INI_SCAN_DIR` do not apply in handler mode |
| PHP CLI | `/opt/alt/php85/usr/bin/php`; extensions load with `-d extension=…` (intl, mbstring, sodium, gd, zip, dom, fileinfo verified) → console and cron are fine |
| Disabled functions | `exec`, `system`, `passthru`, `shell_exec`, `proc_close`, `popen`, posix process functions → no Symfony Process / shell-outs at runtime (no ffprobe, no wkhtmltopdf) |
| Cron | every minute allowed; a 55 s process survives (3 consecutive runs verified, test removed) → Scheduler worker per D4 is viable |
| Tools | git, rsync, unzip, Composer 2.8.9; no Node |
| Domains | `grovetutors.co.uk` (live Joomla), `dev.grovetutors.co.uk` (old Joomla copy from 2019–2023, behind Basic Auth) |
| Layout | `~/domains/<domain>/{public_html, private_html → public_html, logs, stats, public_ftp}`; Apache `FollowSymLinks` in use |

Deploy layout: project root `~/domains/<domain>/`, Symfony public dir = `public_html` (`composer.json` `extra.public-dir`), code, `var/` and private files above the web root.

## 6. Open items

| # | Item | Status |
|---|---|---|
| H6 | Files from live | done: `images`, `tutor_cv`, `tutor_documents`, `admin_invoices`, `client_invoices` in `C:\Users\adamj\Downloads\`; `payorders/` (4,500 PDFs, 2016–2025, 36 MB) and `pdf/` (Mock Lesson Information.pdf) pulled over SSH to `~/grove-legacy-files/` (owner-only permissions) |

Resolved 2026-12-10: P1, P2, P3 — see `../decisions.md` D10–D12.
