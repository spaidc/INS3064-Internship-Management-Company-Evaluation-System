# Master implementation plan

**Project:** Internship Management & Company Evaluation System, Group 10, INS3064
**Based on:** `Expanded_Internship_Management_Project_Spec.md` version 2.2 (18 tables, 37 FR, 26 BR, 32 acceptance tests)
**Period:** Tue 22 Dec 2026 to the presentation, around Mon 18 Jan 2027

The spec says **what** to build. This plan says **who builds what, in which order, and how we know it is finished**. If the two disagree, the spec wins.

| Role in this plan | Name | Module | Backup |
| --- | --- | --- | --- |
| **M1** | Tú | Accounts, master data, proposals, system core | M2 |
| **M2** | Tâm | Matching, applications, assignments, schema | M1 |
| **M3** | Thịnh | Journals, compliance, notifications | M4 |
| **M4** | Kiên | Semesters, evaluation, grades, reports, UI kit | M3 |

---

## 1. Timeline

| Phase | Dates | Goal | Gate: we move on only when this is true |
| --- | --- | --- | --- |
| **0. Kick-off** | Tue 22 – Wed 23 Dec | Everyone can run the project; shared contracts agreed | **G0:** `schema.sql` imports on all 4 machines |
| **1. Foundation** | Thu 24 – Mon 28 Dec | Core, login, UI kit, seed data, one complete example | **G1:** all 4 roles can log in, and program CRUD works without a page reload |
| **2. Modules** | Tue 29 Dec – Sun 3 Jan | Each member builds CRUD on their own tables | **G2:** a student applies and Admin approves, live. Journals and score forms work on seed data |
| **3. Connection** | Mon 4 – Fri 8 Jan | Modules joined into one flow | **G3:** registration to published grade works, with no manual database edits |
| **4. Bonus and polish** | Sat 9 – Mon 11 Jan | PDF/Excel, email, responsive | **G4:** feature freeze on Monday evening. Only bug fixes after this |
| **5. Test and fix** | Tue 12 – Fri 15 Jan | 32 acceptance tests, twice | **G5:** 32/32 pass on a clean install |
| **6. Rehearsal** | Sat 16 – Sun 17 Jan | Two full rehearsals | Ready to present on Mon 18 Jan |

**If a gate is missed**, the whole group works on it before anyone starts new features. If Phase 3 runs late, take the time from Phase 4 using the cut order in section 8, never from Phase 5.

Three meetings are fixed: G0 (contracts), G2 (first integration) and G3 (full flow). Otherwise, post a short daily message: done, next, blocked.

---

## 2. Setup traps found on XAMPP

I tested these on this project's XAMPP (PHP 8.2.12, MariaDB 10.4.32). Every machine probably has them. All are fixed once, in Phase 0 or 1.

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

These let four people work at the same time. Agree on them at G0. Each provider commits a **stub** (correct name and parameters, fake result) by **Sat 26 Dec**, so nobody waits for finished code.

### 3.1. Shared code

| Provider | Contract | Used by | For |
| --- | --- | --- | --- |
| M1 | `Database::transaction(callable)`: joins an open transaction; the outermost call retries once on error 1213 | All | Spec 5.4 |
| M1 | `Clock::now()`: the only source of "now". Can be set to a fixed date in `.env` on local machines | All | Testing deadlines |
| M1 | `Auth::user()`, `Policy::authorize()`, `Response::ok()` and `Response::error()` | All | BR-12, spec 8.4 |
| M1 | `ProposalService::withdrawOpen(studentId, semesterId)` | M2 | BR-25 |
| M2 | `ApplicationService::createApproved(...)`: runs all checks inside the caller's transaction | M1 | BR-15 |
| M2 | `AssignmentRepository::findForUser(user, id)`: returns nothing if the user has no right to it | M3, M4 | BR-12 |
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

Tick tasks off here as they are merged to `main`.

### Phase 0 — Kick-off (22–23 Dec)

- [ ] **0.1 All** — Fill in the names above. Settle the decisions in section 9.
- [ ] **0.2 All** — Send the lecturer the four questions from spec section 13, **plus the submission date and what must be submitted**.
- [ ] **0.3 All** — Set up the machine using section 2. *Done when* `php -v`, `composer -V` and `php -m` (showing `gd` and `zip`) all work.
- [ ] **0.4 M1** — Project skeleton from spec 8.3: folders, `composer.json`, `.gitignore`, `.env.example`, install steps in the README.
- [ ] **0.5 M2** — `schema.sql` from spec 6.2 and 6.6: 18 tables, 32 foreign keys, every `CHECK`, `UNIQUE` and index.
- [ ] **0.6 M3** — Notification wording for every row in section 3.2.
- [ ] **0.7 M4** — Colours, font and 3 wireframes: login, dashboard, position list.
- [ ] **0.8 All** — **G0 meeting:** review the schema, section 3 and the wireframes, then freeze them.

### Phase 1 — Foundation (24–28 Dec)

**M1 — Core**

- [ ] **1.1** Router, request/response, JSON format, error log, `Database` Singleton, `Clock`, CSRF, validator.
- [ ] **1.2** Login, logout, change password. Three-layer permission check. Locked accounts are refused on **every** request, and a new account can only open the change-password page.
- [ ] **1.3** `academic_programs` CRUD, complete from database to screen. **This is the example everyone copies.** *Needs 1.5 and 1.8; finish by Sun 27 Dec.*

**M2 — Database**

- [ ] **1.4** Constraint and lock tests on the real schema, in `tests/`. Include the proposal lock order, which spec 5.4 says is not tested yet.

**M4 — UI kit**

- [ ] **1.5** Layout, menu for each role, CSS variables, status badges, responsive sidebar.
- [ ] **1.6** The other 3 wireframes: application detail, journal timeline, grade board.
- [ ] **1.7** `FormHelper`: shows API errors next to each field, blocks double clicks.
- [ ] **1.8** `api.js` (CSRF, errors, return to login on 401) and `DataTable` (search, filter, paging, and loading, empty and error states).

**M3 — Events and data**

- [ ] **1.9** `EventDispatcher`, `NotificationListener`, notifications API, bell icon.
- [ ] **1.10** `JournalCalendar` with unit tests, including a short last week and a one-day internship.
- [ ] **1.11** `seed.sql` with semesters A, B and C (spec 12.1), plus `bin/reset-demo.php` to rebuild everything with one command. Everyone sends M3 the cases they need.

- [ ] **1.12 All** — **G1 check:** 4 roles log in and see different menus; the wrong role gets 403; program CRUD works; a test event shows a notification.

### Phase 2 — Modules (29 Dec – 3 Jan)

**M1**

- [ ] **2.1** Users and student profiles (BR-20): the account and profile are created together. First password and reset as in section 9, gap 1.
- [ ] **2.2** Companies (BR-22), including the warning for a duplicate name.
- [ ] **2.3** Proposals: send, add information, withdraw, reject, request information (BR-25).

**M2**

- [ ] **2.4** Positions with accepted programs (BR-13), search and filters.
- [ ] **2.5** Company quotas: the limit cannot go below the number already approved.
- [ ] **2.6** Submit, withdraw, and register for a student (BR-01, 02, 04, 13, 14, 24). Each refusal gives its own reason.
- [ ] **2.7** Approve and reject with row locks in the order from spec 5.4 (BR-03), plus `PositionFilled`.

**M3** (on seed data)

- [ ] **2.8** Objectives and milestones.
- [ ] **2.9** Journal timeline, draft, submit (BR-06, 07, 23).
- [ ] **2.10** Lecturer review and feedback history.

**M4** (on seed data)

- [ ] **2.11** Semesters: dates, weights, limits (BR-11).
- [ ] **2.12** Company and lecturer score forms: draft, submit, reopen (BR-08, 09).
- [ ] **2.13** Dashboard frame for each role.

- [ ] **2.14 All** — **G2 meeting, Sun 3 Jan:** merge everything, reset the data, and run demo steps 1–3 and 6 from spec section 11.

### Phase 3 — Connection (4–8 Jan)

**M1**

- [ ] **3.1** Approve a proposal in one transaction (BR-15). *Needs 2.6 and 2.7.*
- [ ] **3.2** Permission check of the **whole** API: for every endpoint, try the wrong role and another person's ID (BR-12).

**M2**

- [ ] **3.3** Student proposes a lecturer (FR-36, BR-26).
- [ ] **3.4** Assignments: create, change, cancel, mark incomplete, reopen (BR-05, 19, 21, 26). **Merge by Tue 5 Jan**, because M3 and M4 need it.
- [ ] **3.5** Two approvals at the same time, through the real API (tests 4 and 31).

**M3**

- [ ] **3.6** Three `RiskRule` classes, `ComplianceService`, `bin/compliance.php`, background run after login (BR-18).
- [ ] **3.7** At-risk list with the reason for each student (FR-18).
- [ ] **3.8** Score reminders for evaluators, and overdue alerts for Admin (FR-37).

**M4**

- [ ] **3.9** Calculate, adjust and publish grades (BR-10, 16, 17).
- [ ] **3.10** Student result page and Admin grade board.
- [ ] **3.11** Dashboard numbers (FR-25).

- [ ] **3.12 All** — **G3 meeting, Fri 8 Jan:** run all 10 demo steps.

### Phase 4 — Bonus and polish (9–11 Jan)

- [ ] **4.1 M4** — PDF export, then Excel, for grades, at-risk students and assignments (FR-34).
- [ ] **4.2 M3** — Email through SMTP (FR-35), with a short timeout. A failed email never breaks the action. Add a `log` mode that saves emails to a file, as a backup for the demo.
- [ ] **4.3 M1** — Security check against spec 8.5; friendly 403, 404 and 500 pages.
- [ ] **4.4 M2** — Fix problems from G3; check filters on all M2 lists (FR-26).
- [ ] **4.5 All** — Check your own screens at 375, 768 and 1280 px, with the keyboard only, and in loading, empty and error states.
- [ ] **4.6 M4** — Dashboard charts, only if everything above is finished.
- [ ] **4.7 All** — **G4: feature freeze, Mon 11 Jan evening.** Tag `v1.0-rc1`.

### Phase 5 — Test and fix (12–15 Jan)

- [ ] **5.1 All** — Tue 12: first run of all 32 tests. **Test someone else's module:** M1 tests M2, M2 tests M3, M3 tests M4, M4 tests M1.
- [ ] **5.2 All** — Wed 13 – Thu 14: fix, most serious first.
- [ ] **5.3 M2** — Export the final ERD as an image and check it matches the real database.
- [ ] **5.4 M1** — Final README: install steps, demo accounts, who did what.
- [ ] **5.5 All** — Fri 15: second run on a **clean install** made only from the README.
- [ ] **5.6 All** — Explain your module to your backup, who then explains it back to you.

### Phase 6 — Rehearsal (16–18 Jan)

- [ ] **6.1 All** — Two full rehearsals of spec section 11, timed, on the presentation laptop, **with Wi-Fi off once**.
- [ ] **6.2 M4** — Record a video of the full demo as a backup.
- [ ] **6.3 All** — Practise the questions in section 7.
- [ ] **6.4 M3** — On the morning of the presentation, run `bin/reset-demo.php`, because seed dates are relative to the day it runs.

---

## 6. Working rules

**Git**

- One branch per task, for example `m2/2.6-submit-application`. Merge into `main` through a pull request reviewed by one other member.
- Merge at least every two days. `main` must always run.
- Everyone commits from their own account, so individual work is visible.
- Never commit `.env`, `vendor/` or passwords. If the lecturer needs a ZIP file, add `vendor/` to the ZIP only.

**Changing a contract**

- Only M2 edits `schema.sql`. Ask in the group chat, get a yes from everyone affected, then everyone runs `bin/reset-demo.php`.
- Only the owner edits a table's repository. Others ask for a method.

**A task is finished when**

1. It works through the API and the screen, without a page reload.
2. Input is checked in JavaScript **and** PHP.
3. Its route states which roles may use it, and record ownership is checked.
4. SQL is only in a repository, and uses prepared statements.
5. Its business rules return a clear reason when they refuse.
6. Its acceptance tests pass, and another member has reviewed it.

**Automatic tests:** use PHPUnit only where mistakes are easy and hard to see: `JournalCalendar`, the three risk rules, grade calculation, and simultaneous approval. Run the rest by hand from the list in spec 12.2.

---

## 7. Where the marks come from

| Exam item | Bonus | Built in | Owner | What to show |
| --- | --- | --- | --- | --- |
| MVC | +5–10% | 0.4, 1.3 | M1 | Folder structure, one request from start to end |
| Singleton | +5% | 1.1 | M1 | `Database::getInstance()` |
| Repository | +5–10% | 1.3 onwards | All | No SQL in any controller |
| AJAX CRUD | +10–15% | 1.8 onwards | All | Network tab during a save |
| REST API + fetch | +15–20% | 1.1 onwards | All | JSON response, 409 and 422 codes |
| Multi-tier RBAC | +5–10% | 1.2, 3.2 | M1 | Change the ID in the URL and get 403 |
| PDF/Excel | +5% | 4.1 | M4 | Export the grade board |
| Email | +5% | 4.2 | M3 | A journal reminder arriving |
| Responsive UI | +5% | 1.5, 4.5 | M4 | Phone view |
| Observer | Top level | 1.9 | M3 | One approval creates a notification and an email |
| Strategy | Top level | 3.6, 4.1 | M3, M4 | Risk rules, exporters |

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
| M2 falls behind and blocks M3 and M4 | 2.7 not merged by 3 Jan | M1 takes 2.5. M3 and M4 continue on seed data |
| Modules do not fit together | A branch more than 2 days old | Stubs by 26 Dec; meetings at G2 and G3 |
| The date moves earlier, or files are due before the presentation | The lecturer's answer to 0.2 | After G3 (8 Jan) there is always a version we can present |
| Other exams or New Year | Someone is away for 2 days or more | Say so at G0; the backup takes over |
| No internet in the room | — | Local assets, `log` email mode, backup video |
| Demo data is out of date | Semester B no longer looks "in progress" | Reset the data that morning |

**Cut order if we are late:** charts → email → Excel (keep PDF). Never cut the REST API, the field and quota checks, or the compliance check.

---

## 9. Decisions needed at kick-off

If nobody objects by G0, we use the default.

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
