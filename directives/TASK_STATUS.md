# Task status

Progress of every task in section 5 of `MASTER_IMPLEMENTATION_PLAN.md`. The plan explains each task; this file only says how far it is. If a due date differs, the plan is right.

## How to update

- Edit **only your own member's section**. Four people edit this file at the same time, and staying in your own section avoids merge conflicts.
- **Due** is the latest date. You may finish earlier, with at most 2 tasks in one day.
- Set `DOING` when you start, but do not commit it on its own. Have only one task `DOING` at a time.
- Set `DONE` only when everything in `AGENTS.md` section 9 is true **and** the work is pushed. Put this change in the task's last commit; never make a commit only for this file. Fill in **Done on** with the real date. If it is late, leave **Due** unchanged.
- **Notes:** PR number, what is left, or what blocks the task. For example `PR #12` or `waiting for M4-04`.
- Never delete a row or change **Due**.

| Status | Meaning |
| --- | --- |
| `TODO` | Not started |
| `DOING` | In progress |
| `BLOCKED` | Cannot continue; the blocker is in Notes |
| `DONE` | Finished and pushed to the member's branch |

`DONE` does not mean the code is on `main`. This file on `main` is only as new as the last merged PR, so read another member's latest progress from their branch:

```text
git fetch origin
git show origin/m2-tam:directives/TASK_STATUS.md
```

---

## Gates (M1 updates these after each check)

| Gate | Date | Status | Notes |
| --- | --- | --- | --- |
| G0 Contracts agreed | Mon 28 Dec | `DONE` | Confirmed by M1 on Fri 1 Jan |
| G1 Foundation | Thu 31 Dec | `DONE` | Confirmed by M1 on Fri 1 Jan |
| G2 Modules | Mon 4 Jan | `TODO` | |
| G3 Full flow | Fri 8 Jan | `TODO` | |
| G4 Feature freeze | Sun 10 Jan | `TODO` | |
| G5 32/32 tests, `v1.0` | Tue 12 Jan | `TODO` | |

---

## M1 — Tú (`m1-tu`)

| ID | Task | Due | PR | Status | Done on | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| M1-01 | Project skeleton, Composer, install steps | Sun 27 Dec | PR | `DONE` | Sun 27 Dec | Lecturer questions sent |
| M1-02 | Database, Clock, stubs | Mon 28 Dec | PR | `DONE` | Sun 27 Dec | `Auth::user` and `withdrawOpen` are stubs |
| M1-03 | Router, response, CSRF, validator | Tue 29 Dec | PR | `DONE` | Mon 28 Dec | Route roles are checked from M1-04 on |
| M1-04 | Login, change password, permission check | Wed 30 Dec | PR | `DONE` | Wed 30 Dec | Tests set the user with `Auth::actAs()`; `/` is a simple page until M4-09 |
| M1-05 | Program CRUD (the example) | Thu 31 Dec | PR | `DONE` | Thu 31 Dec | Copy it for your lists: `Program*` classes, `master/programs.php`, `modules/programs.js`. New repositories can use `Database::query()` |
| M1-06 | User accounts | Fri 1 Jan | | `DONE` | Fri 1 Jan | Lists for a form: `GET /api/users?role=LECTURER&status=ACTIVE`, or `role=COMPANY_SUPERVISOR&company_id=1`. Admin only. Student accounts come with M1-07 |
| M1-07 | Student profiles | Sat 2 Jan | | `DONE` | Sat 2 Jan | `/students` and `/api/students` (Admin only): account and profile together. List for a form: `GET /api/students?internship_eligible=1&status=ACTIVE&program_id=1` |
| M1-08 | Companies | Sun 3 Jan | | `DONE` | Thu 31 Dec | Done early, with its own PR, because M2-05 needs `GET /api/companies`. `/companies/{id}` is the page for M2's quota panel |
| M1-09 | Proposals: send, withdraw, reject, request info | Mon 4 Jan | PR | `TODO` | | |
| M1-10 | Approve a proposal in one transaction | Tue 5 Jan | | `TODO` | | |
| M1-11 | Proposal review queue and approval form | Wed 6 Jan | PR | `TODO` | | |
| M1-12 | API permission check, part 1 | Fri 8 Jan | | `TODO` | | |
| M1-13 | API permission check, part 2 | Fri 8 Jan | PR | `TODO` | | |
| M1-14 | Security check, error pages | Sun 10 Jan | | `TODO` | | |
| M1-15 | Responsive check, README | Sun 10 Jan | PR | `TODO` | | |
| M1-16 | Test round 1 on M2, fix own bugs | Mon 11 Jan | PR | `TODO` | | |
| M1-17 | Test round 2, clean install, tag v1.0 | Tue 12 Jan | PR | `TODO` | | |

---

## M2 — Tâm (`m2-tam`)

| ID | Task | Due | PR | Status | Done on | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| M2-01 | schema.sql: 18 tables, 32 foreign keys | Sun 27 Dec | | `DONE` | Sun 27 Dec | |
| M2-02 | CHECK, UNIQUE, indexes, stubs | Mon 28 Dec | PR | `DONE` | Sun 27 Dec | |
| M2-03 | Constraint and lock tests | Tue 29 Dec | | `DONE` | Mon 28 Dec | For M1-10: lock the quota before inserting the position |
| M2-04 | Positions API | Wed 30 Dec | | `DONE` | Wed 30 Dec | Lists return `items`, `page`, `per_page`, `total`; roles are enforced from M1-04 on |
| M2-05 | Position screens | Thu 31 Dec | | `BLOCKED` | | Waiting for M4-03 (layout) and M4-04 (`DataTable`, `FormHelper`) |
| M2-06 | Company quotas, findForUser | Fri 1 Jan | PR | `DONE` | Wed 30 Dec | API at `/api/quotas/{companyId}/{semesterId}`; the quota panel waits for the company page (M1-08) |
| M2-07 | Submit and register: all checks | Sat 2 Jan | | `TODO` | | |
| M2-08 | Withdraw, approve and reject with locks | Sun 3 Jan | | `TODO` | | |
| M2-09 | Application screens | Mon 4 Jan | PR | `TODO` | | |
| M2-10 | Create an assignment | Tue 5 Jan | | `TODO` | | |
| M2-11 | Change, cancel, incomplete, reopen | Wed 6 Jan | PR | `TODO` | | |
| M2-12 | Student proposes a lecturer, assignment screens | Thu 7 Jan | | `TODO` | | |
| M2-13 | Two approvals at the same time | Fri 8 Jan | PR | `TODO` | | |
| M2-14 | G3 fixes, filters on all lists | Sun 10 Jan | | `TODO` | | |
| M2-15 | Responsive check, final ERD | Sun 10 Jan | PR | `TODO` | | |
| M2-16 | Test round 1 on M3, fix own bugs | Mon 11 Jan | PR | `TODO` | | |
| M2-17 | Test round 2 on M3, schema matches ERD | Tue 12 Jan | PR | `TODO` | | |

---

## M3 — Thịnh (`m3-thinh`)

| ID | Task | Due | PR | Status | Done on | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| M3-01 | Notification wording | Sun 27 Dec | | `DONE` | Sun 27 Dec | `docs/notifications.md` |
| M3-02 | Stubs and event classes | Mon 28 Dec | PR | `DONE` | Mon 28 Dec | 3 stubs + 11 event classes (G0) |
| M3-03 | Seed part 1, reset-demo script | Tue 29 Dec | PR | `DONE` | Tue 29 Dec | `database/seed.sql` part 1 + `bin/reset-demo.php` |
| M3-04 | JournalCalendar with unit tests | Wed 30 Dec | | `DONE` | Tue 29 Dec | `JournalCalendar` + 15 unit tests |
| M3-05 | Event dispatcher, notifications, bell | Thu 31 Dec | | `DONE` | Thu 31 Dec | Dispatcher, listener, API, inbox & bell JS |
| M3-06 | Seed part 2: all demo cases | Fri 1 Jan | PR | `DONE` | Fri 1 Jan | Full Spec 12.1 seed data + reset-demo summary |
| M3-07 | Journals: timeline, draft, submit | Sat 2 Jan | | `TODO` | | |
| M3-08 | Lecturer review and feedback history | Sun 3 Jan | | `TODO` | | |
| M3-09 | Objectives and milestones | Mon 4 Jan | PR | `TODO` | | |
| M3-10 | Risk rules, ComplianceService | Tue 5 Jan | | `TODO` | | |
| M3-11 | Daily check, at-risk list | Wed 6 Jan | PR | `TODO` | | |
| M3-12 | Score reminders, overdue alerts | Thu 7 Jan | | `TODO` | | |
| M3-13 | Announcements, check every event | Fri 8 Jan | PR | `TODO` | | |
| M3-14 | Email through SMTP | Sun 10 Jan | | `TODO` | | |
| M3-15 | Responsive check, final demo data | Sun 10 Jan | PR | `TODO` | | |
| M3-16 | Test round 1 on M4, fix own bugs | Mon 11 Jan | PR | `TODO` | | |
| M3-17 | Test round 2 on M4, demo steps | Tue 12 Jan | PR | `TODO` | | |

---

## M4 — Kiên (`m4-kien`)

| ID | Task | Due | PR | Status | Done on | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| M4-01 | Colours, font, 3 wireframes | Sun 27 Dec | | `DONE` | Tue 29 Dec | |
| M4-02 | 3 more wireframes, stubs | Mon 28 Dec | PR | `DONE` | Tue 29 Dec | |
| M4-03 | Layout, menus, badges, local assets | Tue 29 Dec | | `DONE` | Wed 30 Dec | |
| M4-04 | api.js, DataTable, FormHelper | Wed 30 Dec | PR | `DONE` | Wed 30 Dec | Api (CSRF + 401 redirect), FormHelper (422 field errors + anti double-click), DataTable (FR-26: q/page/per_page) |
| M4-05 | Semesters API | Thu 31 Dec | | `DONE` | Thu 31 Dec | GET/POST/PUT/DELETE /api/semesters (FR-04, FR-20, BR-11); active-student closing block in M4-06 |
| M4-06 | Semester screen, closing check | Fri 1 Jan | PR | `DONE` | Thu 31 Dec | /semesters screen + GET /api/semesters/{id}/active-assignments + 409 block on close (gap 4) |
| M4-07 | Company score form | Sat 2 Jan | | `DONE` | Fri 1 Jan | /api/company-evaluations + /company-evaluations screen (FR-21, FR-23, BR-08, BR-09) |
| M4-08 | Lecturer score form, reopen | Sun 3 Jan | | `TODO` | | |
| M4-09 | Dashboard frame for each role | Mon 4 Jan | PR | `TODO` | | |
| M4-10 | Calculate grades with unit tests | Tue 5 Jan | | `TODO` | | |
| M4-11 | Adjust and publish grades | Wed 6 Jan | PR | `TODO` | | |
| M4-12 | Grade board, student result page | Thu 7 Jan | | `TODO` | | |
| M4-13 | Dashboard numbers | Fri 8 Jan | PR | `TODO` | | |
| M4-14 | Exporter, PDF export | Sun 10 Jan | | `TODO` | | |
| M4-15 | Excel export, responsive check | Sun 10 Jan | PR | `TODO` | | |
| M4-16 | Test round 1 on M1, fix own bugs | Mon 11 Jan | PR | `TODO` | | |
| M4-17 | Test round 2 on M1, phone check | Tue 12 Jan | PR | `TODO` | | |
