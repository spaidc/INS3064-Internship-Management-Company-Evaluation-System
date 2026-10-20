# Spec audit: Internship Management & Company Evaluation System

**Audited:** `Expanded_Internship_Management_Project_Spec.md`, against both final exam files (Vietnamese and English, which state the same requirements)
**Date:** 2026-12-22
**Status:** resolved in version 2 of the spec, except the open questions in section 3. The findings below describe **version 1** and are kept as a record.

"L123" means line 123 of version 1. Those line numbers do not match the current spec.

## Resolution

| Finding | Outcome in version 2 | Where |
|---|---|---|
| A1 Group size | Not a concern: all 12 groups in the class have 4 members | 1.5 |
| A2 Field check | Added as BR-13 and FR-08. It also applies when school staff register a student | 5.1 |
| A3 Company quota | Now mandatory | 5.1, 6.2 |
| A4 Compliance | Thresholds, formulas, daily check, no duplicate reminders | 5.2 |
| A5 Technical features | REST API, AJAX and the patterns are in the core from the first module | 8, 10 |
| B1 Quota race | Fixed. **The fix first given in this audit was incomplete**, see B1 | 5.4 |
| B2 Multiple applications | One active application per semester, with withdraw | FR-12, BR-04 |
| B3 Statuses | Full list with allowed changes | 5.3 |
| B4 Missing evaluation | Never published without both scores | BR-10 |
| B5 Rubrics | Removed: lecturers and companies use their own, so only the score is stored | 6.3 |
| B6 Passing without journals | Journal rate is now a condition for passing | BR-16 |
| B7 Grade changes | Original score kept; who, when and why recorded | BR-17 |
| B8 Approved proposals | Company, position, supervisor account and application created together | BR-15 |
| B9 Demo | Three prepared semesters, with dates relative to today | 11, 12.1 |
| B10 Full CRUD | Defined for each special table | 9.2 |
| C1–C7 Database | All applied. 18 tables, 31 foreign keys after the ERD review below | 6 |
| D1–D8 Smaller gaps | All applied | 4, 7, 8.5, 9.3, 12.2 |
| D9 Schedule | Presentation date recorded; the schedule belongs in the implementation plan | Header |

### ERD review (version 2.1, 2026-12-22)

| Change | Reason |
|---|---|
| Removed `roles`; added `users.role` as `VARCHAR` with a `CHECK` | The four roles are fixed in code, so a separate table added nothing. This replaces the `roles` row in B10 |
| `users.company_id` must be set for company supervisors only (`CHECK`) | Was a written rule with no enforcement |
| `company_proposals` to `internship_positions` is now one-to-one | Each approved proposal creates exactly one position |
| `phone` moved to `users`; `companies` has `contact_email` and `contact_phone` | Staff need to contact companies |
| `companies.tax_code` is unique | Duplicate companies would break the company quota |
| `internship_assignments.status_note` | A reason is required when cancelling or marking incomplete |
| `internship_milestones`: `completed_at` is set only when `status` is `DONE` (`CHECK`) | The two columns could contradict each other |
| ERD shows every column | Needed for submission |
| Five logic gaps closed | Deadline and supervisor account when approving a proposal; pass status after adjustment; cancelling an application that already has an assignment; Admin announcements |

## Verdict

The core design is sound and worth keeping: the lifecycle, the four roles, the 22-table schema and the snapshot of grade weights. It is not ready to build from yet, for three reasons:

1. **The group may break the exam's size rule.** The maximum is 3 members and we have 4.
2. **Parts of all three mandatory functions are missing, optional or undefined** (field check, company quota, compliance rules).
3. **The features worth the most marks are left as "if there is time"** or not mentioned.

---

## 1. Exam requirements

| Requirement | Spec | Result |
|---|---|---|
| Max 3 members | Plans for 4 (L313) and never mentions the limit | **Conflict** (A1) |
| At least 3 tables per member | 6 / 6 / 5 / 5 | Met |
| Full CRUD on every table | Hedged for link tables and official records (L398, L410) | **Risk** (B10) |
| Logical relationships, 3NF | Yes | Met, with points to defend (C6) |
| ERD | Mermaid draft | Incomplete (C1) |
| PHP + HTML/CSS/JS, MySQL/MariaDB, `.sql` file | Yes | Met |
| At least 2 roles | 4 roles | Met |
| Validation in JS and PHP | Yes | Met |
| Clean, responsive interface | One passing mention of Bootstrap (L345) | **Weak** (D2) |
| Matching: field alignment | Not in the rules | **Gap** (A2) |
| Matching: company quota | Marked optional | **Gap** (A3) |
| Dual evaluation with configurable weights | Yes | Met, with logic gaps (B4, B5) |
| Compliance: remind, alert, report | No thresholds or rules | **Gap** (A4) |

---

## 2. Findings

### A. Fix before anything else

**A1. Four members, but the exam allows three.**
Both exam files say maximum 3. Get the lecturer's approval in writing. With 4 members the minimum becomes 12 tables, which the spec exceeds.

**A2. The field-of-study check is missing from the rules.**
The exam requires the backend to validate it. The spec stores the data (`position_programs`) and tests for it (L469), but it is absent from the application flow (L73), FR-08 (L124), all twelve business rules (L156–167) and the MVP (L420). Anyone coding from the rules would skip it.
*Fix:* add a rule: the student's `program_id` must be in `position_programs` for that position.

**A3. Company quota is treated as optional.**
L158 and L205 call `company_semester_quotas` an extension, but the exam asks for *company* quota, and the spec's own test requires it (L470).
*Fix:* make it core. Also define what a missing quota row means. Recommended: no row means only position capacity applies.

**A4. The compliance check cannot be built as written.**
- "Many days without an update" and "at risk" have no numbers (L91), and no business rule covers them.
- There is no due date for a journal or for a requested revision, so "overdue" cannot be calculated.
- Alerts are created when someone opens the dashboard (L95). Nobody opening it means no reminder, and opening it repeatedly creates duplicates.

*Fix:* store thresholds per semester. Suggested starting values, for the group to confirm:

| Setting | Value |
|---|---|
| Journal due | 3 days after the week ends |
| Inactive alert | 14 days without a submission |
| Revision overdue | 7 days after it was requested |
| At risk | 2 or more missing journals, or either alert above |
| Not eligible to pass | Under 80% of required journals submitted |

Run the check once a day, triggered by the first login of any user, with a script that Task Scheduler can also run. Add a unique key to `notifications` so the same reminder is never created twice.

**A5. The highest-value technical features are deferred or absent.**

| Exam bonus | Marks | In the spec |
|---|---|---|
| REST API + fetch | +15–20% | "If time allows" (L434), after everything else (L481) |
| AJAX CRUD | +10–15% | "If time allows", mostly for filters and status changes (L344, L433) |
| Clear MVC | +5–10% | Planned |
| Repository pattern | +5–10% | One passing mention (L380), no folder for it |
| Multi-tier RBAC | +5–10% | Planned: role plus ownership checks |
| Singleton DB connection | +5% | Never mentioned |
| PDF/Excel export | +5% | Never mentioned; only CSV as an extra |
| Email | +5% | Commercial email called unnecessary (L31); SMTP listed as an extra (L430) |
| Responsive UI | +5% | Bootstrap "if allowed" (L345). The exam names Bootstrap, so it is |

The exam's top level also asks for Observer or Strategy, which the spec never mentions. Both fit naturally: Observer for notifications, Strategy for grade calculation.

*Fix:* decide this **before coding**. Adding an API later means rewriting every controller. Recommended: JSON endpoints and `fetch` for CRUD from the first module.

### B. Contradictions and undefined logic

**B1. The quota protection does not work as described.**
The spec relies on a transaction (L158, L309, L390). I tested this on MariaDB 10.4, the version in XAMPP, with capacity 1 and two approvals at the same time:

| Method | Approved |
|---|---|
| Transaction only | **2** (over quota) |
| Transaction + `SELECT ... FOR UPDATE` on the position row | 1 (correct) |

*Fix:* lock the position row and the company quota row before counting.

*Correction (same day):* locking those rows is not enough. If the code first reads the application with an ordinary `SELECT`, both approvals still succeed, because that read fixes the data the transaction sees. Every read in the transaction, including the count, must use `FOR UPDATE`. The lock order matters too: locking the position before the company quota caused a deadlock in all 3 test runs, while quota first worked in 10 out of 10.

Also state when a seat is taken. L158 says "assignments/approved applications", which are different counts. Recommended: a seat is taken on **approval**.

**B2. Can a student have several pending applications?**
FR-12 (L128) blocks only students who already have an assignment. BR-04 (L159) also blocks pending ones. There is no way to withdraw an application either.
*Fix (recommended):* one pending or approved application per semester, with a withdraw action and the right to reapply after rejection. A plain unique key cannot enforce this, because the table has no semester column and rejected rows must remain. Lock the student's row during the check.

**B3. Status values are never listed.**
L179 promises valid values are documented, but only proposals and journals have them. Two are already broken:
- Admin can "request more information" on a proposal (L75), but no such status exists (L74).
- A grade can be `PENDING` (L165), but `final_grades` has no column for it.

*Fix:* add one table listing every status, who can change it, and to what.

**B4. A missing evaluation is handled two ways.**
L104 lets Admin "handle" missing evaluations. L165 and L408 say no grade is calculated or published without both.
*Fix (recommended):* never publish without both. Admin can reassign the evaluator or mark the internship incomplete.

**B5. Rubrics can silently change results.**
- Criteria can be edited after students have been scored.
- Nothing stops two active company rubrics in one semester, so one student could have two company scores.
- Criteria can be optional (`is_required`, L224), but skipping one means the weights no longer total 100%.
- The formula for a rubric score is never written.

*Fix:* lock a rubric once it is used, allow one active rubric per type per semester, make all criteria required, and state the formula: `sum(score / max_score × weight_percent)`.

**B6. A student can pass without submitting any journals.**
Passing depends only on `final_score` against `passing_score`, so the at-risk list has no consequence.
*Fix:* add the journal minimum from A4 as a condition for passing.

**B7. Grade changes cannot be traced.**
Admin may adjust locked results (L56), but only one `admin_note` is stored: not who, when, or the original score. `passing_score` is also not copied into `final_grades`, although the weights are.
*Fix:* add `adjusted_score`, `adjusted_by`, `adjusted_at` and `passing_score`. Never overwrite the calculated score.

**B8. An approved company proposal leads to a dead end.**
- The proposal does not record a position or field of study, so the field check cannot run.
- The new company has no supervisor account, but an assignment requires one (L207).
- The new position is open to everyone, so another student could take the proposer's place.

*Fix:* add position title and description to the proposal. On approval, create the company, position, supervisor account and the proposer's application together, in one transaction.

**B9. The demo script cannot run live as written.**
Steps 1–7 (L443–449) create a new semester and then show missing weekly journals. A semester created that day has no past weeks.
*Fix:* demo registration on a new semester, then switch to a prepared one already in progress. Write seed dates relative to today (`CURDATE() - INTERVAL 6 WEEK`) so the data never goes stale.

**B10. "Full CRUD on every table" needs an answer for the awkward tables.**
With 22 tables, that is 88 operations. Agree on these with the lecturer:

| Table | Create | Update | Delete |
|---|---|---|---|
| `roles` | Admin adds a role | Rename | Only if unused; the 4 system roles are protected |
| `position_programs` | Inside the position form | Change the selection | Remove a program |
| `evaluation_scores` | Inside the evaluation form | While draft | With the draft |
| `journal_feedback` | Lecturer comments | Until the student resubmits | Same |
| `notifications` | System, or Admin announcement | Mark as read | Owner deletes |
| `final_grades` | Calculate | Adjust with a reason | Only if unpublished |

### C. Database and ERD

**C1. The ERD is incomplete.** The tables define 35 foreign keys but the diagram has 31 links. Missing: `company_proposals.reviewed_by`, `internship_applications.reviewed_by`, `internship_plans.approved_by`, and a separate link for `company_supervisor_id`. `COMPANIES ||--o{ USERS` (L262) says every user belongs to a company, but `company_id` can be empty. No columns or keys are shown.

**C2. Student foreign keys point to the wrong table.** L239 links applications and proposals to `users`, so the database would accept a lecturer as an applicant. Point them to `student_profiles`. Likewise, check in PHP that `lecturer_id` is a lecturer and `company_supervisor_id` is a company supervisor; BR-05 checks only the company.

**C3. `internship_plans` has an approval with no process.** It has `approved_by` and `plan_status`, but no rule says who approves, or what happens on rejection. The exam does not ask for plans. *Recommended:* drop the table and attach milestones directly to the assignment, leaving 21 tables.

**C4. "Week 1" is undefined.** It could start from the semester date or the student's `actual_start_date`. *Recommended:* the student's actual start date. Also add `first_submitted_at`, because resubmitting overwrites `submitted_at` and hides lateness.

**C5. Weights use two units.** Rubrics total 100, while semester weights are "1 or 100" (L166, L195). Use percentages everywhere, with a database `CHECK` that they total 100.

**C6. Prepare 3NF answers.** The lecturer may question the stored totals (`total_score`, `final_score`), `lecturer_weight` (always 100 minus company weight) and `week_end_date` (always start + 6). Totals are justified as historical snapshots. Drop `week_end_date`.

**C7. Unused columns.** `application_deadline` is stored, but BR-02 checks only the semester dates. `preferred_level` has no purpose: remove it.

### D. Smaller gaps

- **D1. Missing requirements.** There is no FR for managing users, programs or company quotas, for changing a password, or for publishing and adjusting grades.
- **D2. No design section.** For a multimedia design course, the spec has no wireframes, colours, typography or mobile layouts.
- **D3. Half the rules are untested.** The acceptance tests (L469–475) skip BR-01, 02, 04, 05, 07 and 08.
- **D4. Security.** CSRF protection is "if possible" (L388). Make it mandatory, and renew the session ID at login.
- **D5. Notifications.** FR-19 omits inactivity alerts, proposal results and new assignments.
- **D6. Unowned work.** Nobody owns the shared layout, router and middleware, the main dashboard (FR-25), or search and pagination (FR-26).
- **D7. Workload.** Member 2 has the hardest rules. Consider moving `company_proposals` to Member 1, who already owns `companies`.
- **D8. Project name.** L13 renames the project and drops "Company Evaluation". Keep the official title.
- **D9. No schedule.** Neither the exam files nor the spec gives a submission date.

---

## 3. Still open

**For the lecturer**

1. Is CRUD inside a parent form, and cancel or archive instead of delete for official records, acceptable?
2. How do the bonuses add up? The two tables differ (AJAX is +15–20% in one and +10–15% in the other), and no cap is stated.
3. Does "Company Evaluation" mean only companies grading students, or also students reviewing companies? The spec covers only the first.
4. Are Composer libraries allowed for PDF and Excel? The exam names PHPMailer, which suggests yes.

**For the group**

1. Confirm the compliance thresholds in section 5.2 of the spec. They are suggested values.
2. Choose the interface language: Vietnamese or English.
