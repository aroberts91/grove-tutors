# Decisions

Rulings on the rebuild. Newest last. Each entry: decision, reason, consequences.

## 2026-12-10 — Rebuild foundations (D1–D9)

### D1 No React; Symfony UX front end
- **Decision:** server-rendered Symfony app throughout. Interactivity via Symfony UX (Turbo, Stimulus, Twig Components, Live Components). No SPA, no JSON API layer for the app.
- **Reason:** the CMS donor code (spaces-react) is not being reused wholesale, so React adds a second stack, a build pipeline and an API surface without a matching payoff. The heavy screens (arrangement editor, tutor profile with repeatable rows, timesheet session grid, invoice admin) are form-driven and suit Live Components and Symfony form collections.
- **Consequences:** assets built by Vite (superseded by D13; originally AssetMapper). A small React island remains allowed later if one screen needs it.

### D2 Small in-house CMS
- **Decision:** Page (slug, title, meta, publish status, access level, TipTap JSON + rendered HTML), FAQ/accordion block, testimonials, blog posts, per-page aside (illustration + testimonial), media library, slug redirects. Menus defined in code.
- **Reason:** content is simple HTML, but the client edits FAQs, fees, handbook and resources several times a year.
- **Consequences:** port patterns (not code wholesale) from community-platform-bundle: Article → Page, Media, `SluggableListener` + `SlugRedirect`, `PublishStatus`. TipTap runs as plain JS in a Stimulus controller; extensions from spaces-react are portable because they are framework-agnostic TipTap.

### D3 MySQL/MariaDB
- **Decision:** MariaDB/MySQL, matching the version on the host.
- **Reason:** the DirectAdmin host only offers MySQL/MariaDB databases.
- **Consequences:** tests run against a real MariaDB container of the same version (testcontainers), never SQLite.

### D4 Stay on the current DirectAdmin shared host
- **Decision:** deploy to the existing host. No Docker, no long-running workers.
- **Consequences:**
  - Background work runs from crontab. First choice: Symfony Scheduler + Messenger (Doctrine transport) consumed by a cron-launched, time-limited worker every minute (`messenger:consume scheduler_default async --time-limit=55`), with a stateful, locked schedule so runs are neither missed nor doubled. Fallback, if the host forbids per-minute cron or kills the process: one crontab line per console command.
  - Every reminder writes a `notification_log` row (type, subject, period) for dedupe, whichever runner is used.
  - Async email waits up to one cron tick.
  - Document root points to `public/`; private files (CVs, ID/DBS documents, PDFs) live outside the web root.
  - Host offers PHP up to 8.5 → PHP 8.5 + Symfony 8.2 (confirmed 2026-12-10). The PHP version is account-wide; how the new site gets 8.5 alongside Joomla on 7.4 is open (plan §6 P2).
  - Verified 2026-12-10: per-minute cron allowed, 55 s processes survive; MariaDB 10.11.18; `exec`/`proc_close`/`popen` disabled, so no runtime shell-outs.

### D5 Email unchanged
- **Decision:** keep sending through the Gmail API service account, from the same mailboxes (info@, tutors@, jobs@, consultants).
- **Consequences:** custom Symfony Mailer transport wrapping the Gmail API; Twig templates replace inline HTML.

### D6 Fix known bugs
- **Decision:** fix every defect in `migration/inventory.md` §6 and §10, each covered by a test.

### D7 Drop dead features, export history
- **Decision:** drop everything in `migration/inventory.md` §11 and unpublished pages. Export FoxContact enquiries to CSV for the client; do not import them.

### D8 Tailwind CSS
- **Decision:** Tailwind, themed to match `jp-classic`. Built through Vite (`@tailwindcss/vite`) per D13.

### D9 Order and cutover
- **Decision:** back office first, public site later. Joomla stays live until the rebuild is dev complete; then a single cutover.

## 2026-12-10 — Host and unscheduled jobs (D10–D12)

### D10 Unscheduled legacy jobs kept, inactive
- **Decision:** migrate `edit-arrangement-remind-job.php` and `registered-tutors-reminder.php` as scheduled tasks that are disabled by default (config switch), with `notification_log` dedupe.
- **Reason:** neither runs on live today; keep the capability without changing behaviour.

### D11 Whole-account switch to PHP 8.5 at cutover
- **Decision:** no PHP 8.5 web runtime on the host before cutover. At cutover, out of hours, switch the account's PHP Selector to 8.5 with the required extensions and retire Joomla in the same window.
- **Consequences:** development and testing run locally (Docker, PHP 8.5, MariaDB 10.11). The deploy workflow (D17) is built in slice 1 but first runs against the host per D12.

### D12 Staging on `dev.grovetutors.co.uk`
- **Decision:** when ready to test on the server, wipe the 2019–2023 Joomla copy on `dev.grovetutors.co.uk` and use it for staging.
- **Consequences:** staging on the host needs PHP 8.5 web, so it happens in the cutover window (D11) or if the host later enables extensions for per-directory 8.5.

## 2026-12-10 — Tooling (D13–D15)

### D13 Vite + yarn, no AssetMapper
- **Decision:** front-end assets built with Vite (`pentatrion/vite-bundle`), dependencies via yarn/npx. Stimulus stays. No AssetMapper or importmap.
- **Reason:** past projects hit third-party libraries AssetMapper could not handle.
- **Consequences:** Node runs in Docker locally and in the build step only; the host receives compiled assets.

### D14 Local development in Docker with own images
- **Decision:** Compose file built on the user's Docker Hub images: `adamroberts91/php85-fpm:1.0.0` (Alpine, PHP 8.5 with intl, mbstring, sodium, gd, zip, dom, xdebug), `adamroberts91/nginx:1.3.0` (`DOCUMENT_ROOT` env), `adamroberts91/node:24.21`; plus `mariadb:10.11` to match the host, and Mailpit. Pattern follows `fine-fusion-carpentry/docker-compose.yaml`.
- **Consequences:** tests hit a real MariaDB 10.11 service in the same Compose project.

### D15 Ask, don't assume
- **Decision:** unknown business logic or data questions are asked, not guessed. Legacy data is read from the local DB copy (July 2026) or, for current production state, with read-only `SELECT`s over SSH using the live Joomla DB credentials (approved 2026-12-10). **Never write to the live database** — no `INSERT`/`UPDATE`/`DELETE`/DDL, no session-modifying statements beyond the connection itself. Anything else goes to the user.

### D16 Test-driven development
- **Decision:** every behaviour is written test-first (red → green → refactor). Test layers:
  - **Unit** (`tests/Unit`, plain PHPUnit `TestCase`): pure domain logic — rates, bands, state machines, date rules. No kernel, no DB.
  - **Integration** (`tests/Integration`, `KernelTestCase`): repositories, importer, services against the real MariaDB 10.11 test database; each test wrapped in a rolled-back transaction (`dama/doctrine-test-bundle`).
  - **Functional** (`tests/Functional`, `WebTestCase`): HTTP in, HTML/redirect/email out — routing, forms, access control, CSRF, mailer assertions.
  - **JavaScript** (Vitest): only Stimulus controllers that hold logic.
- Test data via Foundry factories (`zenstruck/foundry`), not shared fixture files, so each test states the data it depends on.
- Tests assert consumer-visible behaviour, not wiring.
- **Consequences:** `make check` (lint, CS, PHPStan max, PHPUnit) and `yarn check` must be green before any slice is presented.
- PHP-CS-Fixer rules: the user's own rule set (from `~/projects/php-cs-fixer-config`) inlined into `.php-cs-fixer.dist.php`, because both packaged house configs belong to employers (Temper, Destination) and are private/proprietary.

## 2026-12-10 — Delivery (D17)

### D17 CI/CD in GitHub Actions
- **Decision:** no local deploy command. GitHub Actions runs the quality gates on every push and pull request (`ci.yml`) and deploys from branches (`deploy.yml`): `staging` → dev.grovetutors.co.uk, `production` → grovetutors.co.uk. Deploys run only after the gates pass. Replaces the `bin/deploy` script from slice 1.
- **Consequences:**
  - Gate commands live in `composer.json` / `package.json` scripts; the `Makefile` and CI both call them, so local and CI checks are identical.
  - CI's backend job runs in the same `adamroberts91/php85-fpm` image as local development, against a MariaDB 10.11 service.
  - Per-environment SSH settings, pinned host keys and a dedicated deploy key live in GitHub environments `staging` and `production` (`docs/deploy.md`). The `production` environment requires a reviewer's approval.
  - Runtime-written files (uploads, generated PDFs, cache) must live under `var/` on the server: every deployed path is synchronised with `--delete`.
  - Deploys stay unused until the cutover window: the account-wide PHP 7.4 (D11) means no domain on the host can run the app before then, staging included. CI runs from day one.
  - Ruling 2026-12-10: when a server test is needed before cutover, the account's PHP is switched to 8.5 out of hours, `dev.grovetutors.co.uk` is tested, and the account is switched back to 7.4. Day-to-day testing is local. The repository's default branch is `master`.

## 2026-12-10 — Data model and import (D18)

### D18 Legacy data rules
- **Decision:** details and evidence in `migration/data-model.md` §6.
  - New IDs everywhere; imported rows keep a nullable, unique `legacyId`, and routes accept either. New records never get a legacy ID.
  - Arrangement tutor is optional; the "[Unassigned]" placeholder user is not imported.
  - One staff record per person, former staff without a login; only accounts 99 (Nick) and 2136 (Adam) become staff logins.
  - Duplicate status spellings merge into fixed enums (`data-model.md` §4); an unknown value stops the import.
  - Historical subject/level values not in the lookup tables become retired lookup entries.
  - Arrangement `amount_due` / `payment_*` / `paid` = consultant commission.
  - Superseded columns with data go to a read-only `legacyData` JSON field; only always-empty, never-written columns are dropped.
  - Several manual invoices per client per month are allowed; one monthly invoice per client per month.
  - All history is imported.

## 2026-12-14 — Invoicing (D19)

### D19 VAT invoicing built in behind a feature flag
- **Decision:** the unreleased VAT invoicing work (legacy branch `feature/invoice-updates`, `VAT_INVOICING_PLAN.md`; inventory §12) is part of the client invoicing slice, built on the main line behind a flag that is off by default. Switching it on is a configuration change, not a release. Chosen over a long-lived branch so invoicing changes made before then never conflict with it.
- **Consequences:**
  - Flag off: invoices, the admin invoice copy and the invoice export look as they do today (Grove Tuition Limited footer and wording, ex-VAT hourly rate).
  - Flag on: each client's VAT invoicing choice (Simplified, the default, or Full) selects the template; Lightwell Education Limited footer with VAT number; margin/VAT/total rate fields on arrangements; VAT columns in the admin copy and export.
  - The flag and the VAT number are server configuration (environment variables); the VAT number is required when the flag is on.
  - Following the legacy plan ("released in one go"), the whole batch sits behind the flag: invoice recipients (primary and/or secondary email, one email), invoice paid date in the export, and removal of Cheque as a payment method (1 live client). Until then invoices go to the primary email and Cheque stays.
  - The BACS payment block stays as today on every template (pinned in the legacy plan).
  - Per-client VAT invoicing choice and invoice recipients are already imported (slice 2b).

## 2026-12-14 — Job emails (D20)

### D20 Rate format in job emails
- **Decision:** carry over legacy branch `feature/pricing-display`: tutor rates in share-job and remind-job emails show whole pounds without decimals (£35) and otherwise two decimals (£35.50). Applies to the rate and to the 2:1 and travel allowances.
- **Consequences:** built in the arrangements/job offers work (slice 2c onwards) with a unit test for the format.
