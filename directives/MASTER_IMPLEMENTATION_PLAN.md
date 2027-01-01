# Master implementation plan

**Project:** Internship Management & Company Evaluation System, Group 10, INS3064
**Based on:** `Expanded_Internship_Management_Project_Spec.md` version 2.2 (18 tables, 37 FR, 26 BR, 32 acceptance tests)
**Period:** Sun 27 Dec 2026 to Tue 12 Jan 2027. The lecturer grades the repository on Thu 14 Jan; presentation around Mon 18 Jan
**Progress:** `TASK_STATUS.md`. **Rules for people and AI agents:** `AGENTS.md`

The spec says **what** to build. This plan says **who builds what, in which order, and how we know it is finished**. If the two disagree, the spec wins, except for the decisions in section 9, which add to it.

| Role in this plan | Name | Module | Backup |
| --- | --- | --- | --- |
| **M1** | Tú | Accounts, master data, proposals, system core | M2 |
| **M2** | Tâm | Matching, applications, assignments, schema | M1 |
| **M3** | Thịnh | Journals, compliance, notifications | M4 |
| **M4** | Kiên | Semesters, evaluation, grades, reports, UI kit | M3 |

---

## 1. Timeline

17 days, from **Sun 27 Dec 2026** to **Tue 12 Jan 2027**. Members do not have to work every day (section 5.1). The lecturer grades the repository on **Thu 14 Jan**, so Wed 13 Jan is the only spare day.

| Phase | Dates | Goal | Gate: we move on only when this is true |
| --- | --- | --- | --- |
| **0. Kick-off** | Sun 27 – Mon 28 Dec | Everyone can run the project; shared contracts agreed | **G0, Mon 28 Dec:** `schema.sql` imports on all 4 machines; all stubs are on `main` |
| **1. Foundation** | Tue 29 – Thu 31 Dec | Core, login, UI kit, seed data, one complete example | **G1, Thu 31 Dec:** all 4 roles can log in, and program CRUD works without a page reload |
| **2. Modules** | Fri 1 – Mon 4 Jan | Each member builds CRUD on their own tables | **G2, Mon 4 Jan:** a student applies and Admin approves, live. Journals and score forms work on seed data |
| **3. Connection** | Tue 5 – Fri 8 Jan | Modules joined into one flow | **G3, Fri 8 Jan:** registration to published grade works, with no manual database edits |
| **4. Bonus and polish** | Sat 9 – Sun 10 Jan | PDF/Excel, email, responsive | **G4, Sun 10 Jan:** feature freeze in the evening. Only bug fixes after this |
| **5. Test and fix** | Mon 11 – Tue 12 Jan | 32 acceptance tests, twice | **G5, Tue 12 Jan:** 32/32 pass on a clean install; `v1.0` is tagged on `main` |
| **Spare day** | Wed 13 Jan | Serious bugs only | `main` is ready for grading on Thu 14 Jan |
| **6. Rehearsal** | Fri 15 – Sun 17 Jan | Two full rehearsals | Ready to present, around Mon 18 Jan |

**If a gate is missed**, the whole group works on it before anyone starts new features. If Phase 3 runs late, take the time from Phase 4 using the cut order in section 8, never from Phase 5.

Three meetings are fixed: G0 (contracts), G2 (first integration) and G3 (full flow). Otherwise, post a short message on each work day: done, next, blocked.

---

## 2. Setup traps found on XAMPP

I tested these on this project's XAMPP (PHP 8.2.12, MariaDB 10.4.32). Every machine probably has them. All are fixed by the end of Phase 0.

| Trap | What happens | Fix | Owner |
| --- | --- | --- | --- |
| **MariaDB is not in strict mode** | Status `'WRONG'` is saved as blank and score `'abc'` as `0.00`, with no error | `Database` runs `SET SESSION sql_mode = 'STRICT_ALL_TABLES,...'` on connect. Same line at the top of `schema.sql` and `seed.sql` | M1, M2 |
| **PHP clock is set to Berlin** | PHP is 6 hours behind the database, so deadlines are wrong | `date_default_timezone_set('Asia/Ho_Chi_Minh')` and `SET time_zone = '+07:00'` | M1 |
| **PDO cannot nest transactions** | Approving a proposal (BR-15) calls `ApplicationService` inside a transaction, and PHP throws an error | `Database::transaction()` joins a transaction that is already open | M1 |
| `gd` and `zip` are off | PhpSpreadsheet cannot be installed | Enable both in `php.ini`, then restart Apache | All |
| Composer is not installed; `php` is not on PATH | Commands fail | Install Composer; add `C:\xampp\php` to PATH | All |

Three more points to respect:

- **Use Apache, not `php -S`.** PHP's built-in server handles one request at a time on Windows, so it would hide quota race problems (test 4).
- **Keep Bootstrap, fonts and icons in the project**, not on a CDN. The demo must work without internet.
- **The daily check must not slow down login.** After login, the page calls it in the background with `fetch`. That endpoint calls `session_write_close()` first, so the user's other requests are not blocked.

---

## 3. Contracts between modules

These let four people work at the same time. Agree on them at G0. Each provider commits a **stub** (correct name and parameters, fake result) by **Mon 28 Dec (G0)**, so nobody waits for finished code.

### 3.1. Shared code

| Provider | Contract | Used by | For |
| --- | --- | --- | --- |
| M1 | `Database::transaction(callable)`: joins an open transaction; the outermost call retries once on error 1213 | All | Spec 5.4 |
| M1 | `Clock::now()`: the only source of "now". Can be set to a fixed date in `.env` on local machines | All | Testing deadlines |
| M1 | `Auth::user()`, `Policy::authorize()`, `Response::ok()` and `Response::error()` | All | BR-12, spec 8.4 |
| M1 | `ProposalService::withdrawOpen(studentId, semesterId)` | M2 | BR-25 |
| M2 | `ApplicationService::createApproved(...)`: runs all checks inside the caller's transaction | M1 | BR-15 |
| M2 | `AssignmentRepository::findForUser(user, id)`: throws `NotFoundException` (404) if the assignment does not exist, and `ForbiddenException` (403) if the user has no right to it | M3, M4 | BR-12 |
| M2 | `AssignmentService::complete(assignmentId)` | M4 | On publishing |
| M3 | `EventDispatcher::dispatch(event)`: inside a transaction, waits until after commit | All | FR-19 |
| M3 | `JournalCalendar`: total weeks, week dates, due date, final date, closing date | M2, M4 | Spec 5.2 |
| M3 | `JournalStats::rate(assignmentId)` and `hasRevisionInTime(assignmentId)` | M4 | BR-10, BR-16 |
| M4 | `GradeRepository::exists(assignmentId)` | M3 | BR-07 |
| M4 | `EvaluationService::evaluatorChanged(assignmentId, side)` | M2 | BR-08 |
| M4 | `api.js`, `DataTable`, `FormHelper`, status badges | All | Every screen |

**Never use `NOW()`, `CURDATE()` or `new DateTime()` in application code.** Pass in `Clock::now()`. Without this, tests 2, 24, 25, 26, 27 and 28 cannot be run. `seed.sql` is the only exception.

### 3.2. Events

| Event | Raised by | Notifies |
| --- | --- | --- |
| `ApplicationApproved`, `ApplicationRejected` | M2 | Student |
| `PositionFilled` | M2 | Students still pending on that position or company |
| `AssignmentCreated`, `AssignmentChanged` | M2 | Student, lecturer, company supervisor |
| `AssignmentCancelled`, `AssignmentIncomplete` | M2 | Student, lecturer, company supervisor (see gap 3 in section 9) |
| `ProposalReviewed` | M1 | Student |
| `JournalReviewed` | M3 | Student |
| `GradePublished` | M4 | Student |
| `AnnouncementPosted` | M3 | Chosen role, or everyone |

Reminders from the daily check are not events. They use `dedupe_key`:

| Reminder | Key |
| --- | --- |
| Journal due | `journal_due:{assignment}:{week}` |
| Missing journals | `risk_missing:{assignment}:{count}` |
| No recent update | `risk_stale:{assignment}:{last submission date}` |
| Revision overdue | `risk_revision:{feedback}` |
| Score due / overdue | `eval_due:{assignment}:{side}` / `eval_overdue:{assignment}:{side}` |

---

## 4. Module ownership

| | M1 | M2 | M3 | M4 |
| --- | --- | --- | --- | --- |
| **Tables** | `users`, `academic_programs`, `student_profiles`, `companies`, `company_proposals` | `internship_positions`, `position_programs`, `company_semester_quotas`, `internship_applications`, `internship_assignments` | `internship_milestones`, `weekly_journals`, `journal_feedback`, `notifications` | `semesters`, `company_evaluations`, `lecturer_evaluations`, `final_grades` |
| **Requirements** | FR-01, 02, 03, 05, 10, 27, 28, 30 | FR-06, 07, 08, 09, 11, 12, 13, 29, 32, 33, 36 | FR-14, 15, 16, 17, 18, 19, 35, 37 | FR-04, 20, 21, 22, 23, 24, 25, 26, 31, 34 |
| **Rules** | BR-12, 15, 20, 22, 25 | BR-01, 02, 03, 04, 05, 13, 14, 19, 21, 24, 26 | BR-06, 07, 18, 23 | BR-08, 09, 10, 11, 16, 17 |
| **Tests** | 13, 15, 20, 21, 23, 24, 29 | 1, 2, 3, 4, 5, 6, 14, 19, 22, 28, 30, 31, 32 | 7, 8, 18, 25, 27 | 9, 10, 11, 12, 16, 17, 26 |
| **API** | `auth`, `users`, `students`, `programs`, `companies`, `proposals` | `positions`, `quotas`, `applications`, `assignments` | `milestones`, `journals`, `feedback`, `notifications`, `compliance` | `semesters`, `company-evaluations`, `lecturer-evaluations`, `final-grades`, `dashboard`, `reports` |

FR-33 has two parts: M2 does withdrawing an application, M1 does withdrawing a proposal.

**Screens**

- **M1:** login, change password, users, students, programs, companies, my proposals, proposal review queue.
- **M2:** position search and detail, position management, quota panel on the company page, my applications with lecturer proposal, application queue, register for a student, assignments.
- **M3:** my internship (objectives, milestones, journal timeline), journal editor, journal review, at-risk list, notifications, announcement form.
- **M4:** app layout and menus, dashboard for each role, semesters, score form, grade board, my result, reports.

**M2 carries the most risk**, with 11 of the 26 rules and 13 of the 32 tests. To help, M3 puts the seed data together and reviews M2's code, and M2 has no bonus work in Phase 4.

---

## 5. Tasks

Every member has 17 tasks. Progress is recorded in `TASK_STATUS.md`, not here.

- **Due** is the **latest** date. Finishing earlier is fine.
- **Needs** lists tasks from other members that must be on `main` first. Your own earlier tasks are always needed.
- **Commits:** `1` means the whole task is one commit. Larger tasks list their two commits. That gives about 22 commits per member; with pull requests and bug fixes, the whole project should stay **under 150**.
- **PR** marks the only points where a pull request to `main` is opened.

### 5.1. Work rhythm

Each member chooses: one task every day, or two tasks every second day. Both meet every due date. The limits are the same for everyone:

- **At most 2 tasks in one day.**
- **Never more than 2 days between two commits.**

Suggested days for the every-second-day rhythm (the numbers are the same for all members: `01` means M1-01, M2-01, M3-01 and M4-01):

| Day | 27 Dec | 29 Dec | 31 Dec | 2 Jan | 4 Jan | 6 Jan | 8 Jan | 10 Jan | 11 Jan | 12 Jan |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| **M2, M3, M4** | 01, 02 | 03, 04 | 05, 06 | 07, 08 | 09, 10 | 11, 12 | 13 | 14, 15 | 16 | 17 |
| **M1** | 01, 02 | 03, 04 | 05, 06 | 07, 08 | 09, 10 | 11 | 12, 13 | 14, 15 | 16 | 17 |

1 January is free in this rhythm. The last two days follow each other because bugs found in round 1 must be fixed before round 2.

**Two days where others wait for you.** These tasks must be on `main` by **midday**, because someone needs them the same afternoon:

| Day | Finish first | Who waits |
| --- | --- | --- |
| Sun 27 Dec | M1-01 | M2-02, M3-02, M4-02 |
| Tue 29 Dec | M1-03 | M2-04, M4-04 |
| Tue 29 Dec | M3-03 | M1-04 |

If something you need is still not on `main`, use its stub or do that task the next day. Its due date allows this.

### 5.2. M1 — Tú (branch `m1-tu`)

| ID | Due | Task | Needs | Commits | PR |
| --- | --- | --- | --- | --- | --- |
| M1-01 | Sun 27 Dec | Project skeleton from spec 8.3. All Composer packages (PHPMailer, Dompdf, PhpSpreadsheet, PHPUnit). One marked block per member in the route files. Send the lecturer the questions in section 9 | — | 1 | **PR** |
| M1-02 | Mon 28 Dec | `Database` Singleton (strict mode, time zone, `transaction()` that joins an open transaction), `Clock`; stubs for `Auth`, `Policy`, `Response`, `ProposalService::withdrawOpen` | — | 1 | **PR, G0** |
| M1-03 | Tue 29 Dec | Router, request/response, JSON format, error log, CSRF, validator | — | router and responses · CSRF and validator | **PR** |
| M1-04 | Wed 30 Dec | Login, logout, change password (FR-01, 02, 30). Three-layer permission check. Locked accounts are refused on **every** request; a new account can only open the change-password page | M3-03, M4-02 | auth and permission API · login and password screens | **PR** |
| M1-05 | Thu 31 Dec | `academic_programs` CRUD (FR-28), from database to screen. **This is the example everyone copies** | M4-04 | API · screen | **PR, G1** |
| M1-06 | Fri 1 Jan | User accounts (FR-27, BR-20): create, edit, lock, delete unused. Temporary password and reset (section 9, gap 1) | — | 1 | |
| M1-07 | Sat 2 Jan | Student profiles (FR-03): account and profile created together; eligibility | — | 1 | |
| M1-08 | Sun 3 Jan | Companies (FR-05, BR-22), with the warning for a duplicate name | — | 1 | |
| M1-09 | Mon 4 Jan | Proposals (FR-10, 33, BR-25): send, add information, withdraw, reject, request information; `withdrawOpen` for real | — | API · student screen | **PR, G2** |
| M1-10 | Tue 5 Jan | Approve a proposal in one transaction (BR-15) | M2-07 | 1 | |
| M1-11 | Wed 6 Jan | Proposal review queue and approval form for Admin | — | 1 | **PR** |
| M1-12 | Fri 8 Jan | Permission check of the API, part 1: list every endpoint; try the wrong role and another person's ID (BR-12) on accounts, master data, positions, applications and assignments | M2-11 | 1 | |
| M1-13 | Fri 8 Jan | Permission check, part 2: journals, evaluations, grades, notifications, dashboard | M3-11, M4-11 | 1 | **PR, G3** |
| M1-14 | Sun 10 Jan | Security check against spec 8.5, including the endpoints added on 7–8 Jan; friendly 403, 404 and 500 pages | M2-13, M3-13, M4-13 | 1 | |
| M1-15 | Sun 10 Jan | Check own screens at 375, 768 and 1280 px and with the keyboard; README with install steps, demo accounts and who did what | — | 1 | **PR, G4** |
| M1-16 | Mon 11 Jan | Test round 1: run **M2's** tests; fix the bugs reported in own module | — | bug fixes · test results | **PR** |
| M1-17 | Tue 12 Jan | Test round 2 on a **clean install** made only from the README. Tag `v1.0` after all four PRs are merged | — | 1 | **PR, G5** |

### 5.3. M2 — Tâm (branch `m2-tam`)

| ID | Due | Task | Needs | Commits | PR |
| --- | --- | --- | --- | --- | --- |
| M2-01 | Sun 27 Dec | `schema.sql` from spec 6.2: 18 tables with columns, primary keys and 32 foreign keys | — | tables · foreign keys | |
| M2-02 | Mon 28 Dec | Every `CHECK`, `UNIQUE` and index from spec 6.6; stubs for `ApplicationService`, `AssignmentRepository`, `AssignmentService` | M1-01 | 1 | **PR, G0** |
| M2-03 | Tue 29 Dec | Tests on the real schema in `tests/`: constraints, locks, and the proposal lock order that spec 5.4 says is not tested yet | M1-02 | 1 | |
| M2-04 | Wed 30 Dec | Positions API with accepted programs (FR-06, 07, BR-13), search and filters | M1-03 | 1 | |
| M2-05 | Thu 31 Dec | Position management, search and detail screens | M4-04 | 1 | |
| M2-06 | Fri 1 Jan | Company quotas (FR-29): the limit cannot go below the number already approved. `AssignmentRepository::findForUser` and `AssignmentService::complete` for real, because M3 and M4 need them | — | 1 | **PR** |
| M2-07 | Sat 2 Jan | `ApplicationService`: submit, register for a student, `createApproved` (FR-08, 09, 12, 32; BR-01, 02, 04, 13, 14, 24). Each refusal gives its own reason | — | checks and `createApproved` · submit and register API | |
| M2-08 | Sun 3 Jan | Withdraw (FR-33), approve and reject (FR-11) with row locks in the order from spec 5.4 (BR-03); `PositionFilled` event | M3-05 | approve and reject with locks · withdraw | |
| M2-09 | Mon 4 Jan | Screens: my applications, application queue, register for a student | — | 1 | **PR, G2** |
| M2-10 | Tue 5 Jan | Create an assignment (FR-13, BR-05); lecturer note rule (BR-26) | — | 1 | |
| M2-11 | Wed 6 Jan | Change, cancel, mark incomplete, reopen (BR-19, 21); date limits (section 9, gap 2) | M3-04 | 1 | **PR** |
| M2-12 | Thu 7 Jan | Student proposes a lecturer (FR-36, BR-26); assignment screens with each lecturer's student count | — | propose a lecturer · assignment screens | |
| M2-13 | Fri 8 Jan | Two approvals at the same time, through the real API and Apache (tests 4 and 31) | — | 1 | **PR, G3** |
| M2-14 | Sun 10 Jan | Fix problems found at G3; filters and paging on all M2 lists (FR-26) | — | 1 | |
| M2-15 | Sun 10 Jan | Check own screens at 375, 768 and 1280 px and with the keyboard; export the final ERD to `docs/` and check it against the real database | — | 1 | **PR, G4** |
| M2-16 | Mon 11 Jan | Test round 1: run **M3's** tests; fix the bugs reported in own module | — | bug fixes · test results | **PR** |
| M2-17 | Tue 12 Jan | Test round 2: run all M3 tests again on a clean install; check that `schema.sql` matches the ERD | — | 1 | **PR, G5** |

### 5.4. M3 — Thịnh (branch `m3-thinh`)

| ID | Due | Task | Needs | Commits | PR |
| --- | --- | --- | --- | --- | --- |
| M3-01 | Sun 27 Dec | Notification wording for every event and reminder in section 3.2, in `docs/notifications.md` | — | 1 | |
| M3-02 | Mon 28 Dec | Stubs for `EventDispatcher`, `JournalCalendar`, `JournalStats`; one class per event in section 3.2 | M1-01 | 1 | **PR, G0** |
| M3-03 | Tue 29 Dec | `seed.sql` part 1: 4 roles of accounts, programs, students, companies, semesters A, B and C; `bin/reset-demo.php` | M2-02 | 1 | **PR** |
| M3-04 | Wed 30 Dec | `JournalCalendar` (spec 5.2) with unit tests, including a short last week and a one-day internship | — | 1 | |
| M3-05 | Thu 31 Dec | `EventDispatcher`, `NotificationListener`, notifications API and list, bell icon (FR-19) | M1-04, M4-04 | dispatcher and listener · notifications API and bell | |
| M3-06 | Fri 1 Jan | `seed.sql` part 2: every case in spec 12.1 for positions, proposals, applications, assignments, journals and scores | — | 1 | **PR** |
| M3-07 | Sat 2 Jan | Journals (FR-16; BR-06, 07, 23): timeline, draft, submit; `JournalStats` for real | M2-06 | rules and API · screens | |
| M3-08 | Sun 3 Jan | Lecturer review and feedback history (FR-17) | — | 1 | |
| M3-09 | Mon 4 Jan | Objectives and milestones (FR-14, 15) on the "my internship" page | — | 1 | **PR, G2** |
| M3-10 | Tue 5 Jan | Three `RiskRule` classes and `ComplianceService` with unit tests (BR-18) | — | risk rules · `ComplianceService` | |
| M3-11 | Wed 6 Jan | `bin/compliance.php`, background run after login, at-risk list with the reason for each student (FR-18) | — | script and background run · at-risk screen | **PR** |
| M3-12 | Thu 7 Jan | Score reminders for evaluators and overdue alerts for Admin (FR-37) | M4-08 | 1 | |
| M3-13 | Fri 8 Jan | Announcement form; check that every event in section 3.2 creates its notification | M1-11, M2-11, M4-11 | 1 | **PR, G3** |
| M3-14 | Sun 10 Jan | Email through SMTP (FR-35) with a short timeout; a failed email never breaks the action; `log` mode saves emails to a file | — | 1 | |
| M3-15 | Sun 10 Jan | Check own screens at 375, 768 and 1280 px and with the keyboard; final demo data for spec section 11 | — | 1 | **PR, G4** |
| M3-16 | Mon 11 Jan | Test round 1: run **M4's** tests; fix the bugs reported in own module | — | bug fixes · test results | **PR** |
| M3-17 | Tue 12 Jan | Test round 2: run all M4 tests again on a clean install; run the 10 demo steps | — | 1 | **PR, G5** |

### 5.5. M4 — Kiên (branch `m4-kien`)

| ID | Due | Task | Needs | Commits | PR |
| --- | --- | --- | --- | --- | --- |
| M4-01 | Sun 27 Dec | Colours, font, CSS variables; wireframes for login, dashboard and position list, in `docs/wireframes/` | — | 1 | |
| M4-02 | Mon 28 Dec | Wireframes for application detail, journal timeline and grade board; stubs for `GradeRepository`, `EvaluationService`, `api.js`, `DataTable`, `FormHelper` | M1-01 | wireframes · stubs | **PR, G0** |
| M4-03 | Tue 29 Dec | Layout, menu for each role, status badges, responsive sidebar; Bootstrap, font and icons stored in the project | — | 1 | |
| M4-04 | Wed 30 Dec | `api.js` (CSRF, errors, return to login on 401), `DataTable` (FR-26: search, filter, paging; loading, empty and error states), `FormHelper` (errors next to fields, no double click) | M1-03 | `api.js` and `FormHelper` · `DataTable` | **PR** |
| M4-05 | Thu 31 Dec | Semesters API (FR-04, 20, BR-11): dates, weights, limits | M1-04 | 1 | |
| M4-06 | Fri 1 Jan | Semester screen; block closing while students are still active (section 9, gap 4) | — | 1 | **PR** |
| M4-07 | Sat 2 Jan | Company score form (FR-21, 23; BR-08, 09): draft, submit | M2-06 | 1 | |
| M4-08 | Sun 3 Jan | Lecturer score form (FR-22); Admin reopens a form; `evaluatorChanged` for real | — | score form · reopen and `evaluatorChanged` | |
| M4-09 | Mon 4 Jan | Dashboard frame for each role | — | 1 | **PR, G2** |
| M4-10 | Tue 5 Jan | Calculate grades (FR-24; BR-10, 16) with unit tests | M3-07 | 1 | |
| M4-11 | Wed 6 Jan | Adjust and publish grades (FR-31, BR-17) | M2-06 | 1 | **PR** |
| M4-12 | Thu 7 Jan | Admin grade board and student result page | — | 1 | |
| M4-13 | Fri 8 Jan | Dashboard numbers (FR-25) | M2-10, M3-11 | 1 | **PR, G3** |
| M4-14 | Sun 10 Jan | `Exporter` and PDF export of grades, at-risk students and assignments (FR-34) | — | 1 | |
| M4-15 | Sun 10 Jan | Excel export; check own screens at 375, 768 and 1280 px and with the keyboard. Dashboard charts only if everything else is finished | — | Excel · screen fixes | **PR, G4** |
| M4-16 | Mon 11 Jan | Test round 1: run **M1's** tests; fix the bugs reported in own module | — | bug fixes · test results | **PR** |
| M4-17 | Tue 12 Jan | Test round 2: run all M1 tests again on a clean install; check every screen on a phone | — | 1 | **PR, G5** |

### 5.6. Group checks at each gate

- **G0, Mon 28 Dec:** machines set up from section 2 (`php -v`, `composer -V` and `php -m` showing `gd` and `zip`). Review the schema, section 3 and the wireframes, then freeze them. Settle section 9.
- **G1, Thu 31 Dec:** 4 roles log in and see different menus; the wrong role gets 403; program CRUD works.
- **G2, Mon 4 Jan:** reset the data and run demo steps 1–3 and 6 from spec section 11. Approving an application shows a notification to the student.
- **G3, Fri 8 Jan:** run all 10 demo steps. Email and PDF/Excel are not expected yet.
- **G4, Sun 10 Jan:** feature freeze. Tag `v1.0-rc1`.
- **G5, Tue 12 Jan:** 32/32 tests pass on a clean install. Tag `v1.0`.

**Test rounds (M*-16 and M*-17).** Section 4 lists which tests belong to which module. Write the results in `docs/tests/M1.md` to `M4.md`, named after the module that was **tested**. Report each bug as a GitHub issue assigned to the module's owner, most serious first.

### 5.7. After grading: rehearsal (15–17 Jan)

- **All:** two full rehearsals of spec section 11, timed, on the presentation laptop, with Wi-Fi off once. Practise the questions in section 7. Explain your module to your backup.
- **M4:** record a video of the full demo as a backup.
- **M3:** on the morning of the presentation, run `bin/reset-demo.php`, because seed dates are relative to the day it runs.

---

## 6. Working rules

`AGENTS.md` is the full rule set for both people and AI agents. The main points:

- Each member works on **one personal branch** and never pushes to `main`. Code reaches `main` only through the pull requests marked in section 5.
- Pull requests are merged with **"Create a merge commit"**, never squash or rebase, so every member's commits stay visible.
- One commit per task, or two for the larger tasks in section 5. No separate commits for status updates.
- Each reviewer covers one member: **M2 reviews M1, M3 reviews M2, M4 reviews M3, M1 reviews M4.** Review on the same day.
- An agent reports briefly after each task and commits or pushes only after the member confirms.
- No member goes more than 2 days without a commit. No member does more than 2 tasks in one day. The rhythm is in section 5.1.
- Progress is shown on the Jira board (space `IMS`), one card per task. Commits and pull request titles carry the Jira key. The rules are in `AGENTS.md` section 12.
- Only M2 edits `schema.sql`. Only the owner edits a table's repository. Others ask.

**Automatic tests:** use PHPUnit only where mistakes are easy and hard to see: `JournalCalendar`, the three risk rules, grade calculation, and simultaneous approval. Run the rest by hand from the list in spec 12.2.

---

## 7. Where the marks come from

| Exam item | Bonus | Built in | Owner | What to show |
| --- | --- | --- | --- | --- |
| MVC | +5–10% | M1-01, M1-05 | M1 | Folder structure, one request from start to end |
| Singleton | +5% | M1-02 | M1 | `Database::getInstance()` |
| Repository | +5–10% | M1-05 onwards | All | No SQL in any controller |
| AJAX CRUD | +10–15% | M4-04 onwards | All | Network tab during a save |
| REST API + fetch | +15–20% | M1-03 onwards | All | JSON response, 409 and 422 codes |
| Multi-tier RBAC | +5–10% | M1-04, M1-12, M1-13 | M1 | Change the ID in the URL and get 403 |
| PDF/Excel | +5% | M4-14, M4-15 | M4 | Export the grade board |
| Email | +5% | M3-14 | M3 | A journal reminder arriving |
| Responsive UI | +5% | M4-03, M4-15 | M4 | Phone view |
| Observer | Top level | M3-05, M3-14 | M3 | One approval creates a notification and an email |
| Strategy | Top level | M3-10, M4-14 | M3, M4 | Risk rules, exporters |

**Questions to practise**

- Why do two approvals at the same time not go over quota? (M2)
- Is `final_grades` really in 3NF? (M4, spec 6.1)
- Why are there no rubric tables? (M4, spec 6.3)
- Why can some records only be cancelled, not deleted? (All, spec 9.2)
- What stops a student from reading another student's journal? (M1)
- What does "at risk" mean, exactly? (M3, spec 5.2)

---

## 8. Risks

| Risk | Early sign | Response |
| --- | --- | --- |
| M2 falls behind and blocks M3 and M4 | M2-08 not finished by Sun 3 Jan | M4 takes the application screens (M2-09) and builds the dashboard frame (M4-09) together with its numbers (M4-13). M3 continues on seed data |
| Modules do not fit together | A pull request in section 5 is a day late | Stubs by 28 Dec; update your branch from `main` at the start of every session; meetings at G2 and G3 |
| Only one spare day before grading on 14 Jan | A gate is missed | After G3 (8 Jan) `main` always holds a version we can submit. Use the cut order below early |
| Other exams or New Year | Someone is away for more than one day | Say so at G0 and do those tasks earlier; the backup takes over |
| No internet in the room | — | Local assets, `log` email mode, backup video |
| Demo data is out of date | Semester B no longer looks "in progress" | Reset the data that morning |

**Cut order if we are late:** charts → email → Excel (keep PDF). Never cut the REST API, the field and quota checks, or the compliance check.

---

## 9. Decisions needed at kick-off

If nobody objects by G0, we use the default.

**Questions for the lecturer (M1 sends them on Sun 27 Dec):** the four in spec section 13, plus what exactly must be in the repository on 14 Jan. AI agents are already settled: the lecturer encourages them.

**Already open in the spec (section 13)**

| Question | Default |
| --- | --- |
| Compliance limits in spec 5.2 | Keep the suggested values |
| Must the proposed lecturer agree first? Is there a maximum number of students each? | No to both; Admin decides |
| Interface language | Vietnamese, with code and database names in English |

**Gaps found while planning.** The spec does not cover these. If the group agrees, add them to it.

| # | Gap | Default | Owner |
| --- | --- | --- | --- |
| 1 | How a new user gets their first password, and what happens if they forget it | The system creates a temporary password and shows it to Admin once. Admin can reset it the same way | M1 |
| 2 | Assignment dates have no limits. A start date after the end date gives zero weeks, so the journal rate divides by zero. Shortening an internship can push the rate above 100% | Start must be on or before the end date. The end date cannot move before the start of the last week that has a journal | M2 |
| 3 | Nobody is told when an assignment is cancelled or marked incomplete | Notify the student, lecturer and company supervisor | M2 |
| 4 | A semester can be closed while students are still active in it | Block it, and list the assignments that are not finished | M4 |
| 5 | `findForUser` returned nothing in both cases, "does not exist" and "not yours", so test 13 could not get its 403 | Two different exceptions: 404 and 403 (section 3.1) | M2 |
