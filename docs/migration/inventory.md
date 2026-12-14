# Grove Tutors — legacy system inventory

Scan of `/mnt/c/laragon/www/grovetutors` (git HEAD `fe08bb0e`) and its local database copy
(`/mnt/c/laragon/data/mariadb-10/grove`, last written 2026-07-13). Everything listed here must be
carried over, consciously replaced, or consciously dropped. Companion files:

- `legacy-schema-tz.sql` — DDL of every custom `tz_*` table (no data).
- `plan.md` — proposed rebuild plan and open decisions.

## 1. Platform as found

| Item | Value |
|---|---|
| CMS | Joomla 3.x (EOL Aug 2023), template `jp-classic` 1.0.004 (JoomlaPlates, Warp 7 + UIkit 2 + Bootstrap 2), 2014 |
| Runtime | PHP 7.4 (compose image `php74-fpm`), MariaDB 10.5 locally, live on DirectAdmin shared hosting (`/home/u63719/domains/grovetutors.co.uk/public_html`, no root; PHP up to 8.5 offered) |
| Custom app | `tutorzone/` — ~100 PHP files mounted into Joomla pages through **com_jumi** (45 Jumi apps, menu item → PHP file) |
| Third-party extensions | Jumi, JCE editor, FoxContact (forms), RokSprocket (sliders/quotes), Regular Labs Sliders (`{slider}` accordions), JS Jobs (job board), Akeeba Backup, OSMap, EasyScript (empty), Google Analytics plugin (Universal Analytics `UA-…`, dead since July 2023), Weblinks |
| Libraries in `tutorzone/` | mPDF (PDFs), OpenTBS (DOCX merge), xlsxwriter (XLSX), Defuse php-encryption (bank details, key file `tutorzone/lib/s.key`), Stripe SDK, Google API client (Gmail), ClickSend SDK |
| Not in the git repo | `/images` (all CMS media, `images/Documents/Client_Terms.pdf`, `Privacy_Policy.pdf`, illustrations), uploaded tutor CVs/documents, generated invoice/payment-order PDFs — gitignored. Downloaded from live 2026-12-10 to `C:\Users\adamj\Downloads\` (`images.zip`, `tutor_cv.zip`, `tutor_documents.zip`, `admin_invoices.zip`, `client_invoices.zip`); `payorders/` and `pdf/` not yet downloaded |
| Live cron schedule | DirectAdmin crontab, 23 entries, captured 2026-12-10 (§6). Each runs `sleep $((RANDOM % 60)) && /usr/local/bin/php -f …/tutorzone/cron/<script>.php` |

## 2. Users, roles and access

| Joomla group | id | Users | Meaning today | Helper |
|---|---|---|---|---|
| Super Users | 8 | 2 | Joomla super admin | — |
| Tutor Admin | 10 | 2 | Owner/admin | `istutoradmin()` |
| Consultant | 13 | 3 | Staff who run arrangements | `isconsultant()`, `istutoradmin()` |
| Assistant | 17 | 1 | Admin assistant | `istutoradmin()` |
| Tutors | 11 | 2,272 | Tutors (all onboarding statuses) | `istutor()` |
| Registered | 2 | 1 | — | — |

- 2,279 user rows; 2,278 bcrypt (`$2y$`) hashes — verifiable by Symfony's native hasher, no forced reset needed. 113 blocked. 309 logged in since 2025-01-01. No 2FA in use.
- View levels used by menus: Public, Tutors (17,13,10,11), Tutor Admin (10), Just Tutors (11), Consultant (17,13,10).
- Authorisation is **per file**: each script calls (or forgets to call) `istutor()`/`istutoradmin()`. Admins act on a tutor's behalf by setting a session `t_id`. No CSRF tokens on any AJAX mutation.
- Admin invoicing page checks groups 13/17 only, so group 10 is excluded — inconsistent with every other admin page.

## 3. Public website (CMS content)

65 published articles, 7 menus, 187 modules. Content is **structurally simple**: plain HTML (`p`, `h3/h4`, `ul/ol`, links, 5 small tables, 26 images), UIkit 2 grid classes, Font Awesome icons, 6 inline `<style>` blocks, 738 inline `style=` attributes. Only shortcodes: 71 `{slider}` (FAQ accordions) and 3 `{loadposition}` (RokSprocket testimonial/featured-tutor blocks). ~200 internal links use raw `index.php?option=com_content&id=…` URLs and must be rewritten.

Client edits are regular: Fees and Client FAQ (2026-03), Tutor FAQ (2026-03), Online Tutoring (2026-02), Online Tuition (2026-01), Handbook (2025-12), Resources (2025-11).

### 3.1 Main menu (public)

| URL | Article | Notes |
|---|---|---|
| `/` | 75 Grove Tutors | Home; most-viewed page (221k hits) |
| `/tuition` | 124 Tuition | |
| `/tuition/online-tuition` | 179 | |
| `/tuition/client-faq` | 168 | accordion |
| `/tuition/our-process` | 180 | numbered circles layout |
| `/tuition/11-plus-tutor`, `english-tutor`, `maths-tutor`, `science-tutor`, `biology-tutor`, `chemistry-tutor`, `physics-tutor`, `french-tutor`, `german-tutor`, `spanish-tutor`, `italian-tutor`, `business-studies-tutor` | 137, 92, 85, 86, 139, 138, 140, 173, 175, 174, 176, 177 | subject landing pages (SEO) |
| `/tuition/fees` | 62 | |
| `/tuition/subjects` | 127 | |
| `/testimonials` | 76 | renders RokSprocket "Testimonials" (54 quotes) |
| `/tutors` | 170 | |
| `/tutors/tutor-testimonials` | 82 | RokSprocket "Tutor Testimonials" (10 quotes) |
| `/tutors/tutor-registration-faq` | 169 | accordion |
| `/tutor-registration` | Jumi `register_tutor.php` | "Become a Tutor" |
| `/contact` | Jumi `contact.php` | "Request a Tutor" |
| `/tutor-login` | com_users login | "Tutor Zone" |
| `/blog` | category 7 | 10 published posts (2020–2024) |
| `/locations` + `/locations/{berkshire,surrey,london}` + 14 town pages | 96–141 | local-SEO landing pages |
| linked, no menu | 172 Schools, 136 Primary Tuition, 152 "Private Tuition" template | |
| `/sitemap.xml` | static file | OSMap installed but static file served |

Unpublished menu items (About Us, Homeschooling, Refer a Friend, Computer Science, Minimum Requirements, Mock Lesson Information) — drop unless told otherwise.

### 3.2 Page furniture (modules)

- **Right sidebar per page** (~60 `mod_custom`): one illustration image + one testimonial quote, assigned per menu item. Model as a per-page "aside" (image + testimonial).
- Header bar, logo, footer contact block (desktop + mobile variants), breadcrumbs, off-canvas mobile menu, area map (unassigned).
- Footer: company (Lightwell Education Limited), address, links to Blog, Client Terms PDF, Privacy Policy PDF, Site Map.
- RokSprocket "Tutor FAQ" (13 items) and "Featured Tutors" are assigned to positions no page uses — orphaned.
- Template `tracking_code` holds custom jQuery + CSS (menu class tweaks).

### 3.3 Public forms

| Form | Implementation | Behaviour |
|---|---|---|
| Request a Tutor | `tutorzone/contact.php` | reCAPTCHA v3; spam block-list `tz_spam_email` (+ hard-coded name check, silent "thank you"); creates client + tutee + Open arrangement (placeholder `tutor_id = 1108`, status `(1) Enquiry Details`); emails info@ and the client |
| Become a Tutor | `tutorzone/register_tutor.php` | reCAPTCHA v3; creates Joomla user (group 11), `tz_tutors` (status 0 Registered) + `tz_tutors_insights`; welcome email; auto-login |
| Client Key Terms | `tutorzone/client_terms.php` | 6 acknowledgement checkboxes; emails admin + client; **nothing persisted** |
| Refer a Friend (tutor zone) | FoxContact menu 455 + `refer_a_friend.php` | 49 FoxContact enquiries stored 2023–2026 |
| Support (tutor zone) | `support.php` (formerly FoxContact, 197 stored enquiries 2020–2026) | email only |

## 4. Tutor Zone (tutors; admins can act on behalf)

| Feature | Files | Rules / side effects |
|---|---|---|
| Tutor Zone home | article 77 | links into the app |
| Account details | `my_account_details.php`, `my_profile_ajax.php` | name/email/password, availability; admin-only status change (Approved/Unapproved sends templated email), block, delete; email change notifies admin |
| Profile | `mp_my_profile.php`, `mp_my_profile_ajax.php`, `mp-my-profile.js` | personal details, minimum-requirements checklist (only while status 0/1), online/F2F + rates, platform, weekly/term availability (JSON), DBS, subjects×levels/instruments (`tz_tutors_subjects`), degrees, qualifications, referee, CV upload (pdf/doc/docx ≤500 KB → `tutor_cv/`); computes band via `calc_tutor_band()` |
| Documents | `mp_my_documents*.php` | passport, licence, DBS, 2× utility bill, degree certificate → `tutor_documents/{type}/`; only status 1/2; served via `file_view.php` with ownership check |
| Bank details | `mp_my_bank*.php` | re-enter password to reveal; Defuse-encrypted in `tz_tutors_bank`; email tutors@ on update |
| My students | `my_students.php` | own arrangements Active (admins see Open/Inactive/Closed too) |
| Timesheets | `my_timesheets.php`, `edit_timesheet*.php`, `submit_timesheet*.php` | one per tutor/month; can only create for months on/after an active arrangement's first month; sessions (date, h:m, arrangement, tag `cancel`/`no_show`/`finish`, rates snapshot); copy/duplicate-date guard; "one lesson only" reasons; submit → emails admin + tutor (pay date = 15th of next month, next working day), first-ever submission nudges bank details, tagged sessions email the consultant; edit requests until the 3rd of next month; admin can unsubmit (deletes payment order PDF) |
| Payment orders | `create_tutor_invoice.php` | mPDF per timesheet → `payorders/{y}/{m}/INV{id}.pdf` |
| Job availability response | `share-job.php`, `share-job-ajax.php` | reached by emailed unique link (`tz_arr_share_job.uid`, no login); Available/Unavailable + reasons + refer a friend; computes engagement % (non-Pending ÷ all); emails consultant + tutor |
| Insights | `mp_insights*.php`, `mp_job_insights.php` | feedback score (pos 5 / neu 3.5 / neg 1), job response stats |
| KID document | `kid.php` | merges tutor name/phone/email into `docs/KID.docx` (OpenTBS) |
| Support, Refer a Friend | `support.php`, `refer_a_friend.php` | email only; referral fees £25 tutor / £50 teacher / £25 parent-student (manual payout) |
| Request deletion | `request_deletion.php` | emails tutors@; **no auth, takes any `?user=`** |
| Info pages (access Tutors) | 61 Resources (120 KB link library, ~290 rows), 163 Online Tutoring, 162 Tutor Rates, 149 DBS Information, 164 Tutor FAQ (37 KB, accordions), 181 Handbook (24 KB), 81 Tutor Terms (menu unpublished) | CMS content |

## 5. Admin / Consultant area

| Feature | Files | Rules / side effects |
|---|---|---|
| Tutors list | `admin_tutor.php` | tabs Active/Approved/Pending/Registered/Unapproved (datatables) |
| Add / remove tutor | `admin_tutor_add*.php`, `admin_tutor_remove.php` | add creates user with random password **emailed in plaintext**; remove cascades, blocked if arrangement history (`allowDelete`) — **callable by any tutor** |
| Tutor search / matching | `admin_tutor_search*.php` | subject/level/postcode matching |
| Onboarding pipeline | `admin_email_{introductory_call,meeting_confirmation,meeting_passed,profile_confirmation,reference_request}_ajax.php`, `tz_tutors_insights` | intro call → meeting/mock lesson → references → profile review → ID/DBS checks; each step sends a templated email (TidyCal booking link) |
| Clients | `admin_list_clients.php`, `new_client.php`, `edit_client*.php`, `view_client*.php`, `view_client_insights*.php` | home vs tuition address, Stripe customer, invoice sharing partner, `town_ready`/`client_type_ready` gates; deactivating client deactivates its arrangements |
| Students | `edit_student*.php` | DOB (unix ts), school/year, SEN/SEMH (comma strings) |
| Arrangements | `arrangements.php`, `edit_arrangement*.php`, `view_arrangement*.php` | see state machine §7; consultant assignment history; first-lesson pipeline; Zoom details (manual) |
| Job sharing | `edit-arrangement-{share-job,share-job-global,remind-job,close-job,request-call}-ajax.php` | email one tutor or all eligible tutors (availability, subject+level, tuition type/location, tutor type/gender preference, 10-mile radius via Google Geocoding + haversine, blocked when travel allowance > 0); exclude tutor; remind; close; "we tried calling" |
| First-lesson confirmations | `admin_send_confirmation_email_to_{tutor,client}_ajax.php` | require Active + `(4) First Lesson - Scheduled` + Approved tutor |
| Deletes | `admin_{client,tutee,arrangement}_remove.php` | guarded by `allowDelete*`; client "spam" mode cascades and records email in `tz_spam_email` |
| Timesheets admin | `admin_timesheets*.php` | per month; mark paid (emails tutor); zip payment orders; "total due to tutors" XLSX |
| Client invoicing | `admin_invoices*.php`, `create_invoice*.php`, `invoice_fee*.php`, `download_invoices*.php` | monthly per-client invoice from sessions `(tutor_rate + agency_rate) × hours` + additional fees; manual (fee-only) invoices; PDF `client_invoices/{y}/{m}/GT{client}.pdf` + admin version with commission; email via Stripe hosted invoice (Customer/InvoiceItem/Invoice/finalize) or BACS wording; shared invoices always say "50% due"; reminders; mark paid manually (emails client); ZIP and XLSX exports. Template render writes `grand_total` back to DB. `invoice_fee_ajax.php` callable by any tutor on any invoice |
| Analytics | `analytics*.php` | consultant-scoped vs global; arrangement hours histogram; consultant/insights dashboards |
| Email exports | `admin_email_export_ajax.php`, `admin_client_email_export_ajax.php` | CSV of emails by status |
| Admin info pages | 162 Tutor Rates, 61 Resources, 181 Handbook, 163, 149, 164 | same articles as tutor zone |

## 6. Background jobs (`tutorzone/cron/`, 25 scripts, 23 scheduled)

Schedule from the live crontab (server time, minute 0 plus a random 0–59 s delay).

| Script | Live schedule | Purpose | Dedupe today | Defect |
|---|---|---|---|---|
| `first-timesheet-reminder.php` | 27th, 10:00 | timesheet due reminder | none (schedule only) | — |
| `second-timesheet-reminder.php` | 1st, 10:00 | timesheet due reminder | none | — |
| `third-timesheet-reminder.php` | 3rd, 10:00 | final "due today" reminder | none | — |
| `first-sms-timesheet-reminder.php` | 3rd, 10:00 | SMS "due today" (ClickSend) | none | credentials hard-coded |
| `first-timesheet-overdue.php` | 4th, 10:00 | overdue notice + admin summary | none | — |
| `second-sms-timesheet-reminder.php` | 4th, 10:00 | SMS "overdue" | none | credentials hard-coded |
| `second-timesheet-overdue.php` | 5th, 10:00 | second overdue notice + admin summary | none | — |
| `update_experience.php` | 1st, 12:00 | experience tier from logged minutes/arrangements | **none** | never saves the new value → same email every month |
| `consultant_invoice_fees_reminder.php` | 2nd, 10:00 | consultants: invoice fees due on the 4th | none | — |
| `consultant_log_reminder.php` | 8th, 10:00 | consultants: update logs | none | — |
| `profile_not_completed_reminder.php` | daily 10:00 | +1 week / +3 weeks after registration | `sendReminderEmail1/2` flags | — (good model) |
| `meeting_reminder.php` | daily 08:00 | tutor reminder day before meeting/mock | date filter | — |
| `first-lesson-feedback-reminder.php` | daily 09:00 | chase feedback day after first lesson | moves status to `(5)` | — |
| `first-sms-lesson-reminder.php` | daily 10:00 | SMS tutor + client day before first lesson | date filter | credentials hard-coded |
| `tutor_birthday_wisher.php` | daily 10:00 | birthday email | date match | — |
| `update_student_school_year.php` | 1 Sep, 09:00 | +1 school year | **none** | double-increments on rerun |
| `scheduled-task-for-students.php` | 1 Aug, 10:00 | undergrad/postgrad degree finishing this year → reclassify | **none** | relies on running only on 1 Aug |
| `year-11-arrangements-reminder.php`, `year-13-arrangements-reminder.php` | 1 Jun, 08:00 | consultant lists of Year 11/13 students | none | — |
| `holiday-lessons-reminder-easter.php` | 15 Mar, 10:00 | seasonal tutor reminder | none | — |
| `holiday-lessons-reminder-summer.php` | 15 Jun, 10:00 | seasonal tutor reminder | none | — |
| `holiday-lessons-reminder-new-term.php` | 15 Aug, 10:00 | seasonal tutor reminder | none | — |
| `holiday-lessons-reminder-christmas.php` | 15 Dec, 10:00 | seasonal tutor reminder | none | — |
| `edit-arrangement-remind-job.php` | **not scheduled** | re-send job share after 2 days with no response (manual "remind" button exists in the arrangement editor) | `tutor_responded` only | — |
| `registered-tutors-reminder.php` | **not scheduled** | nudge every status-0 tutor | **none** | emails all status-0 tutors per run; superseded by `profile_not_completed_reminder.php` |
| `sms-test.php` | not scheduled | dead | — | delete |

`cli/` contains only stock Joomla maintenance scripts.

## 7. Domain model (custom tables)

| Table | Rows | Role |
|---|---|---|
| `tz_tutors` | 2,304 | tutor profile; `status` 0 Registered / 1 Pending Review / 2 Approved / 3 Unapproved; type 1 Qualified Teacher / 2 Graduate / 3 Postgraduate / 4 Undergraduate |
| `tz_tutors_insights` | 2,233 | onboarding pipeline (intro call, mock, references, profile review, ID/DBS) — **free-text statuses with inconsistent values** (`Successful` vs `Call Successful`, `yes` vs `2) Successful`) |
| `tz_tutors_subjects` / `_degrees` / `_qualifications` / `_bank` | 4,436 / 1,677 / 10,396 / 266 | |
| `tz_tutor_comments`, `tz_tutor_milestones` | 8,763 / 57 | timesheet comments per arrangement |
| `tz_clients` / `tz_tutees` | 1,781 / 1,231 | |
| `tz_arr` | 1,954 | arrangement (62 columns): Open (active 0, enquiry 1) / Active (1, NULL) / Inactive (0, NULL) / Closed (0, 2); first-lesson pipeline `(1) Enquiry Details` … `(8) First Lesson - Unsuccessful` |
| `tz_arr_consultants` | 1,665 | consultant assignment by month range (contiguous, no gaps) |
| `tz_arr_share_job` | 2,720 | job offers to tutors: Pending / Available / Unavailable / Suggested / Assigned / Excluded |
| `tz_timesheets` / `tz_sessions` | 4,661 / 27,379 | monthly timesheet, lesson rows with rate snapshot |
| `tz_invoices` / `tz_invoice_fees` | 6,489 / 1,167 | client invoices, extra fee lines |
| `tz_academic_subjects`, `tz_levels`, `tz_arrangement_levels`, `tz_instruments` | 72 / 5 / 8 / 26 | lookups |
| `tz_postcodes` | 1,975 | geocode cache |
| `tz_spam_email` | 484 | enquiry block-list |

Data quality to fix on import: dates as unix `bigint` and as `date` mixed; legacy `tz_arr.consultant` text kept alongside `tz_arr_consultants`; comma-joined SEN/SEMH; JSON in text columns; month/year split ints.

## 8. Integrations

| Integration | Use | Notes |
|---|---|---|
| Gmail API (service account, domain-wide delegation) | all transactional email via `sendEmail()`, sending as info@, tutors@, jobs@, consultants | a few legacy scripts use Joomla SMTP |
| Google Geocoding | postcode → coordinates, cached | job radius matching |
| Stripe | client invoices (hosted invoice URL) | no webhooks; "paid" set manually |
| ClickSend | SMS reminders (cron) | credentials hard-coded in 4 files |
| reCAPTCHA v3 | contact + registration | |
| TidyCal | booking links in emails | link only |
| Zoom | meeting URL/ID/passcode stored manually | no API |
| Google Analytics | Universal Analytics | defunct since 2023 |

## 9. Generated and stored files

| Directory | Contents | Protection today |
|---|---|---|
| `tutor_cv/`, `tutor_documents/{type}/` | CVs, passports, licences, DBS, utility bills, degree certificates | `Deny from all` + `file_view.php` |
| `client_invoices/`, `admin_invoices/` | invoice PDFs | Basic Auth with a hard-coded host path |
| `payorders/` | payment order PDFs + zips | **none** |
| `pdf/` | Mock Lesson Information PDF | **none** (public) |
| `docs/KID.docx` | template | — |

## 10. Security findings (carry-over must not reproduce)

1. No auth: `request_deletion.php`, `client_arrangement_to_search_ajax.php` (client address lookup), `test-email.php`, `testemailformat.php`.
2. Over-broad roles: any tutor can delete a tutor (`admin_tutor_remove.php`) or edit any invoice's fees (`invoice_fee_ajax.php`).
3. No CSRF protection on any mutation; authorisation scattered per file.
3a. SQL injection: `analytics_arrangements_ajax.php` (`save_arrangements`) builds `UPDATE tz_arr SET <key> = '<value>'` from request keys and values without quoting (consultant-accessible).
4. Plaintext password emailed on admin-created accounts.
5. Secrets in code (ClickSend) and in a web-root key file (`lib/s.key`); `credentials/google_service_account.json` in the web root.
6. Payment orders and `pdf/` publicly reachable; invoice dirs rely on a non-portable `.htpasswd` path.
7. Joomla 3 / PHP 7.4 both end-of-life.

### Data integrity findings

- `admin_tutor_remove.php` deletes a tutor's subjects, degrees and bank details but not `tz_tutors_qualifications` (718 rows left from 107 deleted tutors).
- Rows of `tz_levels` (instrument levels #8–#11) and `tz_academic_subjects` (#35, #41, #56, #72, #73, #82) were deleted while tutor profiles still reference them.
- Hours milestones (`tz_tutor_milestones`, set in `submit_timesheet_ajax.php`): when a tutor's total logged hours pass 50, 100, 150, 200 and then every further 100, staff are emailed once; the table keeps the last milestone announced.

## 11. Dead code / features to drop

`*_old.php`, `my_profile.php`, `common_functions_old.php`, `mp_insights_old.php`, `test-email.php`, `testemailformat.php`, `cron/sms-test.php`, commented ClickSend block in `edit-arrangement-remind-job-ajax.php`, broken `$mailer->Send()` in `jobs_button_ajax.php`, Jumi app 24 (`tutor_activation.php`, file missing), JS Jobs job board (menu unpublished, 5 sample jobs), Featured Tutors, Weblinks, Akeeba, OSMap, EasyScript, sample/demo articles (trashed), custom fields `full-width-paragraph` (test data) and `tutorzone-visibility` (all 57 values `all`, never `approved`), 27,722 unpublished redirect-log rows.

## 12. Live code vs repository (checked 2026-12-10)

The live `tutorzone/` differs from `main` of the legacy repo. Live is authoritative.
- Small edits only on live: reference status `Details Requested` (repo: `Awaiting Details`) in `admin_tutor.php`; closure reason `Student Availability` in `edit_arrangement.php`; invoice CSS classes; holiday-reminder wording.
- Live-only files: `cron/first-sms-lesson-reminder-tutor.php`, `create_invoice_client_{simplified,full}_vat.php` (uploaded, not wired in), `register_tutor_old.php`.
- Unreleased branch `feature/invoice-updates` (VAT invoicing, `VAT_INVOICING_PLAN.md`): per-client Simplified/Full VAT invoice, invoice recipients, Lightwell Education Limited footer, margin/VAT/total rate fields, `tz_invoices.paid_date`, drop Cheque. Planned release "next year" when VAT registered. Its DB columns already exist on live (`tz_clients.vat_invoicing`, `invoice_recipient`, `tz_arr_share_job.total_rate`).
- Branch `feature/pricing-display` (1 commit, 2025-12-24): rate format in share/remind job emails; unmerged, carried over (D20).
