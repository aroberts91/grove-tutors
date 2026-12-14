# Slice 2 — data model and legacy import (proposal)

Status: **agreed** (rulings in §6, decisions.md D18). Source: legacy schema (`legacy-schema-tz.sql`) and a column
profile of the local copy (July 2026). Row counts below are from that copy.

## 1. Approach

- New Doctrine schema, designed for the rules in `inventory.md`, not a copy of the `tz_*` tables.
- One idempotent console command, `app:import-legacy`, reads the legacy database through a second, read-only DBAL
  connection (`LEGACY_DATABASE_URL`) and writes the new schema. Re-running it replaces imported data, so it can be run
  many times in development and once more at cutover against a fresh production copy.
- Every importer step ends with a reconciliation check (row counts, sums of money columns, spot checks) that fails
  the command on a mismatch.
- Legacy free-text statuses become PHP enums; every legacy value maps to exactly one enum case (§4). An unmapped value
  stops the import, so new spellings at cutover cannot slip through silently.

## 2. Delivery in sub-slices

Each sub-slice: entities + migration + importer step + reconciliation, test-first, then review.

| # | Scope | Legacy tables |
|---|---|---|
| 2a | Lookups, users and staff, tutors (profile, subjects, degrees, qualifications, onboarding record, milestones) | `quc7o_users`, `quc7o_user_usergroup_map`, `tz_tutors`, `tz_tutors_*`, `tz_tutor_*`, `tz_academic_subjects`, `tz_instruments`, `tz_levels`, `tz_arrangement_levels`, `tz_postcodes`, `tz_spam_email` |
| 2b | Clients and students | `tz_clients`, `tz_tutees` |
| 2c | Arrangements, consultant assignments, job offers | `tz_arr`, `tz_arr_consultants`, `tz_arr_share_job` |
| 2d | Timesheets, lessons, per-arrangement timesheet notes | `tz_timesheets`, `tz_sessions`, `tz_tutor_comments`, `tz_timesheets_one_lesson_reasons` |
| 2e | Client invoices and fees | `tz_invoices`, `tz_invoice_fees` |

Not in slice 2: bank details (slice 4, re-encryption), uploaded files (slice 4 / 11), CMS content (slice 10).

## 3. Entities

| Entity | From | Notes |
|---|---|---|
| `User` | `quc7o_users` + group map | login for staff and tutors; email, name, bcrypt hash kept, roles, blocked, registered/last login |
| `StaffMember` | staff users + names found in history | consultants and admins, including former staff without a login (Q3) |
| `Tutor` | `tz_tutors` | 1:1 with `User`; status enum (Registered, PendingReview, Approved, Unapproved), type enum, experience, availability, tuition preferences, DBS, referee, address (embeddable) |
| `TutorSubject` | `tz_tutors_subjects` | subject **or** instrument, plus a set of levels (legacy JSON `[3,4,7]`) |
| `TutorDegree`, `TutorQualification` | `tz_tutors_degrees`, `tz_tutors_qualifications` | qualification stage enum: `Gcse` (legacy `1416`), `ALevel` (`1618`) |
| `TutorOnboarding` | `tz_tutors_insights` | intro call, meeting/mock lesson, references, profile review, ID check, DBS check, unapproved reason, SEN expertise, flag, feedback counts; each step = status enum + date + staff member + notes |
| `TutorMilestone` | `tz_tutor_milestones` | hours milestone reached |
| `Client` | `tz_clients` | contact, home and tuition address (embeddables), type, referral source, payment method, Stripe customer, invoice-share partner, consultant, readiness flags |
| `Student` | `tz_tutees` | date of birth (date, not unix time), school, school year (§5), SEN and SEMH as sets |
| `Arrangement` | `tz_arr` | status enum replaces the `(active, enquiry_status)` pair: Open, Active, Inactive, Closed; first-lesson stage enum; **tutor nullable** (Q2); `ConsultantCommission` embeddable (Q6) |
| `ConsultantAssignment` | `tz_arr_consultants` | arrangement, staff member, from month, to month |
| `JobOffer` | `tz_arr_share_job` | status enum (Pending, Available, Unavailable, Suggested, Assigned, Excluded), response token, shared/reminded/closed dates, rate snapshot |
| `Timesheet` | `tz_timesheets` | tutor + month, submitted at, paid, edit requested |
| `Lesson` | `tz_sessions` with a date | date, duration in minutes, subject label snapshot, rate snapshot, tag enum (Cancelled, NoShow, Finished) |
| `TimesheetArrangementNote` | `tz_tutor_comments` + `tz_sessions` with date 0 (1,707 rows) + `tz_timesheets_one_lesson_reasons` | one row per timesheet × arrangement: tutor comment, "no lessons this month" reasons, "only one lesson" reasons. Legacy stored the no-lesson reasons as fake zero-date sessions |
| `Invoice`, `InvoiceFee` | `tz_invoices`, `tz_invoice_fees` | client + month, manual flag, sent/reminder dates, paid, total, Stripe invoice id |
| `Subject`, `Instrument`, `Level` | lookup tables | the two legacy level tables merge into one ordered list; historical values become retired entries (Q5) |
| `PostcodeLocation`, `BlockedEmail` | `tz_postcodes`, `tz_spam_email` | geocode cache, enquiry block-list |

Money is stored as integer pence. Months are stored as the first day of the month (`date`).

## 4. Status normalisation (proposed merges, Q4)

| Field | Legacy values → enum case |
|---|---|
| Intro call | `Successful` + `Call Successful` → Successful; `Unsuccessful` + `Call Unsuccessful` + `Call Failed` → Unsuccessful; `Invited (1/2/3)` → Invited 1/2/3; `Call Made / Voicemail Left`, `Call Made / No Voicemail Left`, `No Response`, `Call Rescheduled` kept as retired cases (not offered for new records) |
| ID check | `Checked` + `2) ID Checked` → Checked; `1) ID Requested` → Requested; `Not Checked` → NotChecked |
| DBS check | `Checked` + `5) Certificate Checked` → CertificateChecked; `3) ID Checked`, `4) Certificate Requested`, `1) Application Requested` kept |
| Profile review | `yes` + `2) Successful` → Successful; `1) CV Requested`, `3) Unsuccessful` kept |
| References | `Details Requested` (current option) + `Awaiting Details` + `Awaiting Reference Details` → DetailsRequested; `Reference Requested (1/2)`, `Positive`, `Negative` kept |
| Mock lesson | current options Passed, Failed, No Show, First - Scheduled, Second - Scheduled; `First/Second - To Be Scheduled`, `To Be Scheduled (Future)`, `Scheduled` kept as retired cases |
| Termination reason | `Switch F2F / Online` + `Switch F2F/Online` + `Switch Online` → SwitchTuitionType; `Tutor Switch (Tutor)` + `Tutor Switch - Tutor` → TutorSwitchTutor; others kept |
| Closure reason | `No Suitable Tutor` + `No Suitable Tutor Available` → NoSuitableTutor; others kept |
| First lesson stage | `(1)` … `(8)`; stage `(5) Tutor Feedback` exists in code but has no rows |

## 5. School year

Legacy stores the current year group and a 1 September cron adds one (and double-adds if rerun). New model stores the
year group **at a reference academic year** and derives the current year group, so no cron is needed. Codes: Reception
(−1), Years 1–13, Adult Learner (14), University Student (999). The importer takes the reference academic year from
the date of the legacy copy it reads (the July 2026 copy is still academic year 2025/26; production at cutover will be
after 1 September).

## 6. Rulings (2026-12-10, decisions.md D18)

| # | Topic | Outcome |
|---|---|---|
| Q1 | IDs | New auto-increment IDs. Imported rows carry a `legacyId` (unique, nullable). Routes that take an ID resolve either the new ID or, through an explicit legacy route/parameter, the legacy ID. New records never get a legacy ID, so old IDs phase out |
| Q2 | Unassigned enquiries | Arrangement tutor is optional; the fake user 1108 "[Unassigned]" is not imported |
| Q3 | Staff | One staff record per person; former staff (Yvette Castillo, Dan McDowell, Olivia Stocks) kept without a login. The Joomla-backend-only Super User accounts (95 Nick, 2137 Adam) are not imported; logins come from the consultant/admin accounts 99 (Nick) and 2136 (Adam). 1358 and 271 are not imported |
| Q4 | Status merges | Accepted as in §4 |
| Q5 | Subject / level | Both are picked from the lookup tables (`tz_academic_subjects`, `tz_arrangement_levels`) and stored by name. Every value that is not in the tables is historical: none is on an active arrangement and the last lesson for any of them was in 2021 (instruments, Philosophy and Ethics, ICT, "Beginner", KS2, …). Import them as **retired** lookup entries: history keeps a real reference, and retired entries cannot be picked for new records |
| Q6 | Arrangement `amount_due` / `payment_*` / `paid` | Confirmed from `analytics-arrangements.php` and `analytics_arrangements_ajax.php`: consultant commission. Each consultant's Analytics → Arrangements page lists the arrangements they handled with "Amount Due", "Payment Month" and "Payment Status"; only a tutor admin toggles paid; a CSV per consultant per payment month is exported. Modelled as `ConsultantCommission` (amount, payable month, paid) on the arrangement |
| Q7 | Unused columns | Checked against current code and live data (below). Dropped: only columns that are always empty and never written |
| Q8 | Orphans | 34 tutors without a login imported as tutors without a login; 2 orphan onboarding records dropped |
| Q9 | Manual invoices | Confirmed from `admin_invoices.php` (confirmation "A manual invoice already exists for this client in this month. Are you sure you wish to add an additional manual invoice?"): several manual invoices per client per month are allowed; one monthly invoice per client per month |
| Q10 | History | Import everything |

### Column review (Q7)

| Column | Code | Live data | Outcome |
|---|---|---|---|
| tutor `face_to_face_rate`, `online_rate` | current profile form ("Face-to-Face Rate (Unique)" / "Online Rate (Unique)"), used in job-share emails and tutor search | ~50 tutors, 14 with active arrangements and December 2026 timesheets | **keep**: per-tutor rate override |
| insights `hourly_rate_*` | current insights form | 38 rows, latest 2026-11-17 | keep |
| `utility_file_name_2` | current documents form | empty | keep (feature exists, no uploads yet) |
| arrangement `management_task` | current arrangement form | 5 "Yes", latest 2026-05 | keep |
| client `extra`, `telephone2`, `county`; student `extra`, `skype_id` | current forms | in use | keep |
| insights `contact_methods`, `nickname` | current insights form | in use | keep |
| tutor `zoom_email` | replaced by preferred platform / meeting link on 2025-11-15 (commit `0fd155db`) | set on tutors registered up to 2025-10 | keep the value in the tutor's read-only `legacyData`; not a field in the new model |
| tutor `subjects`, `county`, `telephone2` | not written by current code | only on tutors registered 2016–2019 | `legacyData` |
| tutor `london_tutor` | only in commented-out code | 15 "Yes" (2017–2024) | `legacyData` |
| tutor `skype_id`, `contact_methods`, `nickname` | not written by current tutor code (contact methods and nickname moved to insights) | old rows only | `legacyData` |
| insights `mock_date`, `mock_type`, `mock_consultant` | never written | always empty | **drop** |
| invoice `extra_desc`, `extra_cost` | never written | always empty | **drop** |

`legacyData` is a read-only JSON column on the imported entity, shown to admins on a "Legacy details" panel, so superseded values are not lost and do not clutter the new forms.

## 7. Import results

### 2a (2026-12-10, live copy of 2026-12-10 14:52)

| Step | Legacy rows | Imported | Merged | Skipped |
|---|---|---|---|---|
| lookups | 2,683 | 2,676 | 5 levels in both level tables, 1 duplicate postcode | 1 empty spam email |
| staff | 6 accounts | 3 logins (Nick, Isabelle, Adam) | 2 second accounts (95, 2137) | 1 (1358 Assistant) |
| tutors | 2,406 | 2,405 | | 1 "[Unassigned]" |
| tutor details | 16,792 | 16,054 | | 738 rows of deleted tutors |
| onboarding | 2,389 | 2,386 | | 3 rows of deleted tutors |

- 3 former staff without a login: Dan McDowell, Olivia Stocks, Yvette Castillo.
- 38 tutors without a login: 36 profiles whose Joomla account was deleted, 2 accounts that shared an email with a newer account.
- 5 tutor accounts had no profile (registered 2021–22) and are imported as Registered.
- 718 qualification rows belong to 107 deleted tutors: legacy `admin_tutor_remove.php` deletes subjects, degrees and bank details but not qualifications. In the new model they cascade with the tutor.
- Deleted lookup rows still referenced by tutor profiles become retired entries. Subject #56 is **Proofreading** (recovered from the Laragon copy of Dec 2025; already gone from the live dump of 15 Jan 2026). Subjects #35, #41, #72, #73, #82 and instrument levels #8–#11 are in no database copy (Laragon Dec 2025 / Jul 2026, live dumps Jan–Mar 2026) and no commit since the repository started (Oct 2022), so they stay "Unknown … (legacy #N)". Their tutors last logged in by 2022.
- Run time: 25 s.

### 2b (2026-12-10, same copy)

| Step | Legacy rows | Imported |
|---|---|---|
| clients | 1892 | 1892 |
| students | 1354 | 1354 |

Mapping rules (from code and live data):
- Client and student "active" are derived from active arrangements (`admin_list_clients.php`, `view_client.php`, `edit_student.php` never read the columns). The legacy columns go to `legacyData`.
- `difficulty_level`/`engagement_level` (removed from the insights form 2026-04-26), `testimonial_*` and `location` (no code reads or writes them) go to `legacyData`.
- Empty `payment_method` → BACS (the form pre-selects BACS). `first_contact_year` 0, `school_year` 0 and miles-to-station 0.0 → not recorded.
- Tuition address is imported only when `use_address_type` contains `tuition`.
- Consultant references accept a Joomla user id or, in old rows, a staff name; anything else stops the import.
- School year is stored with the academic year of the copy (`app:import-legacy --copy-taken-on=YYYY-MM-DD`, default today) and derived afterwards (`App\ValueObject\SchoolYear`).
- `vat_invoicing` / `invoice_recipient` are imported now; the VAT invoice feature is built behind a flag in slice 7 (D19).
