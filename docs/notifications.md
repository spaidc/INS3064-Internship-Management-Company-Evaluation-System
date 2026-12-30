# Notification & Reminder Wording Specification

**Owner:** M3 (Thịnh) — Task `M3-01`
**References:** `MASTER_IMPLEMENTATION_PLAN.md` (sections 3.2, 5.4, 9), `Expanded_Internship_Management_Project_Spec.md` (FR-19, FR-35, FR-37, BR-18, BR-21, BR-26, sections 5.2, 5.3, 6.2).

This document defines the exact Vietnamese wording, recipient rules, `notification_type`, `dedupe_key`, `related_url`, and email delivery rules for every event and daily-check reminder in the system. It is the single source of truth for `Event` classes (`M3-02`), `NotificationListener` (`M3-05`), `ComplianceService` (`M3-10`–`M3-12`), and `EmailListener` (`M3-14`).

---

## 1. Conventions

### 1.1. Database fields (`notifications`)

| Column | Rule |
| --- | --- |
| `title` | Concise Vietnamese plain text (no HTML tags), max 255 characters. |
| `message` | Clear Vietnamese plain text (no HTML tags) stating what happened, key context, and the next action. |
| `notification_type` | Must be one of the 8 exact `ENUM` values from Spec 5.3: `APPLICATION`, `PROPOSAL`, `ASSIGNMENT`, `JOURNAL`, `REMINDER`, `RISK`, `GRADE`, `ANNOUNCEMENT`. |
| `related_url` | Relative in-app route (e.g. `/applications/7`) or `NULL` when no specific detail page applies. |
| `dedupe_key` | `NULL` for event-driven notifications (section 2). Structured key for daily-check reminders (section 3), enforced by `UNIQUE (user_id, dedupe_key)` (BR-18). |
| `created_at` | Always set from `Clock::now()`. |

### 1.2. Formatting & safety

- **Dates in Vietnamese messages:** `dd/mm/YYYY` (for example `15/01/2027`).
- **Dates inside `dedupe_key`:** ISO `YYYY-MM-DD` (for example `risk_stale:12:2027-01-01`).
- **Numbers:** scores and percentages formatted cleanly (for example `85.20/100`, `80%`).
- **Escaping:** templates are stored as plain text; views escape with `htmlspecialchars()` in PHP and render with `textContent` in JavaScript (Spec 8.5).
- **Optional clauses:** clauses marked *(optional)* are appended only when the corresponding field is non-empty after `trim()`.
- **Email delivery (FR-35):**
  - Email subject: `[INS3064 Thực tập] {title}`.
  - Email body reuses `message` plus a direct link to `{APP_URL}{related_url}` (when `related_url` is not `NULL`).
  - Email failures must be logged and **must never** break the main business action or roll back the database transaction (`EventDispatcher` dispatches listeners only after commit).
- **Multi-recipient `dedupe_key`:** because the unique constraint is `(user_id, dedupe_key)`, notifying multiple recipients (e.g. Student + Lecturer for a risk alert, or Evaluator + Admin for an overdue score) safely reuses the same `dedupe_key` per recipient without colliding across users.

---

## 2. Event-Driven Notifications (11 Events)

All event-driven notifications use `dedupe_key = NULL`.

### Summary matrix

| # | Event | Raised by | `notification_type` | Recipients | Email (FR-35) |
| --- | --- | --- | --- | --- | --- |
| 1 | `ApplicationApproved` | M2 | `APPLICATION` | Student | Yes |
| 2 | `ApplicationRejected` | M2 | `APPLICATION` | Student | Yes |
| 3 | `PositionFilled` | M2 | `APPLICATION` | Students with `PENDING` applications on that position or company | Yes |
| 4 | `AssignmentCreated` | M2 | `ASSIGNMENT` | Student, Lecturer, Company Supervisor | Yes |
| 5 | `AssignmentChanged` | M2 | `ASSIGNMENT` | Student, Lecturer, Company Supervisor *(+ replaced evaluator if changed)* | Yes |
| 6 | `AssignmentCancelled` | M2 | `ASSIGNMENT` | Student, Lecturer, Company Supervisor | Yes |
| 7 | `AssignmentIncomplete` | M2 | `ASSIGNMENT` | Student, Lecturer, Company Supervisor | Yes |
| 8 | `ProposalReviewed` | M1 | `PROPOSAL` | Student | Yes |
| 9 | `JournalReviewed` | M3 | `JOURNAL` | Student | Yes |
| 10 | `GradePublished` | M4 | `GRADE` | Student | Yes |
| 11 | `AnnouncementPosted` | M3 | `ANNOUNCEMENT` | All `ACTIVE` users of chosen role, or all `ACTIVE` users | No *(in-app only)* |

---

### 2.1. `ApplicationApproved`

- **Raised by:** M2 (`ApplicationService`)
- **Recipients:** Student (`application.student_id`)
- **Type:** `APPLICATION` | **Email:** Yes | **URL:** `/applications/{application_id}`
- **Placeholders:** `{position_title}`, `{company_name}`, `{semester_name}`, `{application_id}`, `{review_note?}`

> **Title:**
> `Đơn đăng ký thực tập đã được duyệt`
>
> **Message:**
> `Đơn đăng ký vị trí "{position_title}" tại {company_name} ({semester_name}) của bạn đã được duyệt. Vui lòng theo dõi thông tin phân công người hướng dẫn (bạn có thể đề xuất giảng viên hướng dẫn trước khi được phân công).`
>
> *(Optional — if `{review_note}` is non-empty, append:)*
> ` Ghi chú của quản trị viên: {review_note}.`

---

### 2.2. `ApplicationRejected`

- **Raised by:** M2 (`ApplicationService`)
- **Recipients:** Student (`application.student_id`)
- **Type:** `APPLICATION` | **Email:** Yes | **URL:** `/applications/{application_id}`
- **Placeholders:** `{position_title}`, `{company_name}`, `{semester_name}`, `{application_id}`, `{review_note?}`

> **Title:**
> `Đơn đăng ký thực tập bị từ chối`
>
> **Message:**
> `Đơn đăng ký vị trí "{position_title}" tại {company_name} ({semester_name}) của bạn không được duyệt.`
>
> *(Optional — if `{review_note}` is non-empty, append:)*
> ` Lý do: {review_note}.`
>
> *(Always append:)*
> ` Bạn có thể đăng ký vị trí thực tập khác nếu kỳ vẫn còn mở đăng ký.`

---

### 2.3. `PositionFilled`

- **Raised by:** M2 (`ApplicationService`, when an approval fills either position `capacity` or company `max_interns` in that semester — BR-03, Test 31)
- **Recipients:** Every Student who still has a `PENDING` application on that position (`scope = POSITION`) or on any open position of that company in that semester (`scope = COMPANY`). Their applications stay `PENDING`.
- **Type:** `APPLICATION` | **Email:** Yes | **URL:** `/applications/{application_id}`
- **Placeholders:** `{scope}` (`POSITION` or `COMPANY`), `{position_title}`, `{company_name}`, `{semester_name}`, `{application_id}`

#### Variant A — Position capacity reached (`scope = POSITION`)

> **Title:**
> `Vị trí thực tập đã đủ chỉ tiêu`
>
> **Message:**
> `Vị trí "{position_title}" tại {company_name} ({semester_name}) hiện đã đủ chỉ tiêu. Đơn của bạn vẫn ở trạng thái chờ duyệt (PENDING); bạn nên rút đơn để chọn vị trí khác hoặc chờ nếu có chỗ trống trở lại.`

#### Variant B — Company semester quota reached (`scope = COMPANY`)

> **Title:**
> `Doanh nghiệp đã đủ chỉ tiêu kỳ thực tập`
>
> **Message:**
> `Công ty {company_name} trong kỳ {semester_name} hiện đã đủ tổng chỉ tiêu tiếp nhận (ảnh hưởng tới đơn đăng ký vị trí "{position_title}"). Đơn của bạn vẫn ở trạng thái chờ duyệt (PENDING); bạn nên rút đơn để chọn doanh nghiệp khác hoặc chờ nếu có chỗ trống trở lại.`

---

### 2.4. `AssignmentCreated`

- **Raised by:** M2 (`AssignmentService`)
- **Recipients:** Student, Lecturer (`lecturer_id`), Company Supervisor (`company_supervisor_id`)
- **Type:** `ASSIGNMENT` | **Email:** Yes | **URL:** `/assignments/{assignment_id}` *(Student may also view on `/my-internship`)*
- **Placeholders:** `{assignment_id}`, `{student_name}`, `{student_code}`, `{position_title}`, `{company_name}`, `{semester_name}`, `{lecturer_name}`, `{supervisor_name}`, `{actual_start_date}`, `{effective_end_date}`, `{lecturer_note?}`

#### To Student

> **Title:**
> `Bạn đã được phân công thực tập`
>
> **Message:**
> `Bạn đã được phân công thực tập vị trí "{position_title}" tại {company_name} (từ {actual_start_date} đến {effective_end_date}). Giảng viên hướng dẫn: {lecturer_name}; người hướng dẫn doanh nghiệp: {supervisor_name}.`
>
> *(Optional — if `{lecturer_note}` is non-empty, i.e. assigned lecturer differs from student's proposal per BR-26, append:)*
> ` Lý do chọn giảng viên hướng dẫn: {lecturer_note}.`

#### To Lecturer

> **Title:**
> `Phân công hướng dẫn sinh viên thực tập mới`
>
> **Message:**
> `Bạn được phân công làm giảng viên hướng dẫn cho sinh viên {student_name} ({student_code}) tại {company_name} — vị trí "{position_title}" (từ {actual_start_date} đến {effective_end_date}).`

#### To Company Supervisor

> **Title:**
> `Phân công hướng dẫn thực tập sinh mới`
>
> **Message:**
> `Bạn được phân công hướng dẫn sinh viên {student_name} ({student_code}) cho vị trí "{position_title}" tại {company_name} (từ {actual_start_date} đến {effective_end_date}). Giảng viên phụ trách: {lecturer_name}.`

---

### 2.5. `AssignmentChanged`

- **Raised by:** M2 (`AssignmentService`, when lecturer, company supervisor, or dates are updated, or when an `INCOMPLETE` assignment is reopened to `ACTIVE` per BR-21)
- **Recipients:** Student, current Lecturer, current Company Supervisor. If the lecturer or company supervisor was replaced, also notify the **previous** evaluator.
- **Type:** `ASSIGNMENT` | **Email:** Yes | **URL:** `/assignments/{assignment_id}` *(or `/assignments` for a replaced evaluator who no longer owns the record)*
- **Placeholders:** `{change_type}` (`UPDATED` or `REOPENED`), `{change_summary}`, `{assignment_id}`, `{student_name}`, `{student_code}`, `{position_title}`, `{company_name}`, `{semester_name}`, `{lecturer_name}`, `{supervisor_name}`, `{actual_start_date}`, `{effective_end_date}`, `{lecturer_note?}`, `{reopen_reason?}`

#### Variant A — General update (`change_type = UPDATED`)

- **To Student:**
  > **Title:**
  > `Thông tin phân công thực tập đã được cập nhật`
  >
  > **Message:**
  > `Phân công thực tập vị trí "{position_title}" tại {company_name} của bạn đã được cập nhật ({change_summary}). Giảng viên hướng dẫn: {lecturer_name}; người hướng dẫn doanh nghiệp: {supervisor_name}; thời gian: {actual_start_date} – {effective_end_date}.`
  >
  > *(Optional — if `{lecturer_note}` is non-empty per BR-26, append:)*
  > ` Lý do chọn giảng viên hướng dẫn: {lecturer_note}.`

- **To current Lecturer & current Company Supervisor:**
  > **Title:**
  > `Thông tin phân công thực tập đã được cập nhật`
  >
  > **Message:**
  > `Phân công thực tập của sinh viên {student_name} ({student_code}) tại {company_name} — vị trí "{position_title}" đã được cập nhật ({change_summary}). Thời gian: {actual_start_date} – {effective_end_date}.`

- **To replaced Lecturer or replaced Company Supervisor (if changed):**
  > **Title:**
  > `Thay đổi phân công hướng dẫn thực tập`
  >
  > **Message:**
  > `Bạn không còn được phân công hướng dẫn sinh viên {student_name} ({student_code}) tại {company_name} ({semester_name}).`
  > *(URL: `/assignments`)*

#### Variant B — Reopened from `INCOMPLETE` to `ACTIVE` (`change_type = REOPENED`, BR-21)

- **To Student, Lecturer, Company Supervisor:**
  > **Title:**
  > `Phân công thực tập đã được mở lại`
  >
  > **Message:**
  > `Phân công thực tập của sinh viên {student_name} ({student_code}) tại {company_name} — vị trí "{position_title}" đã được mở lại trạng thái Đang thực tập (ACTIVE). Lý do: {reopen_reason}.`

---

### 2.6. `AssignmentCancelled`

- **Raised by:** M2 (`AssignmentService`, BR-21 & Plan section 9 Gap 3)
- **Recipients:** Student, Lecturer, Company Supervisor
- **Type:** `ASSIGNMENT` | **Email:** Yes | **URL:** `/assignments/{assignment_id}`
- **Placeholders:** `{assignment_id}`, `{student_name}`, `{student_code}`, `{position_title}`, `{company_name}`, `{semester_name}`, `{status_note}` *(required by BR-21)*

#### To Student

> **Title:**
> `Phân công thực tập đã bị hủy`
>
> **Message:**
> `Phân công thực tập vị trí "{position_title}" tại {company_name} ({semester_name}) của bạn đã bị hủy. Lý do: {status_note}. Vui lòng liên hệ quản trị viên để được hỗ trợ đăng ký lại nếu cần.`

#### To Lecturer & Company Supervisor

> **Title:**
> `Phân công thực tập đã bị hủy`
>
> **Message:**
> `Phân công thực tập của sinh viên {student_name} ({student_code}) tại {company_name} — vị trí "{position_title}" ({semester_name}) đã bị hủy. Lý do: {status_note}.`

---

### 2.7. `AssignmentIncomplete`

- **Raised by:** M2 (`AssignmentService`, BR-21 & Plan section 9 Gap 3)
- **Recipients:** Student, Lecturer, Company Supervisor
- **Type:** `ASSIGNMENT` | **Email:** Yes | **URL:** `/assignments/{assignment_id}`
- **Placeholders:** `{assignment_id}`, `{student_name}`, `{student_code}`, `{position_title}`, `{company_name}`, `{semester_name}`, `{status_note}` *(required by BR-21)*

#### To Student

> **Title:**
> `Phân công thực tập bị đánh dấu chưa hoàn thành`
>
> **Message:**
> `Phân công thực tập vị trí "{position_title}" tại {company_name} ({semester_name}) của bạn bị đánh dấu chưa hoàn thành (INCOMPLETE). Lý do: {status_note}.`

#### To Lecturer & Company Supervisor

> **Title:**
> `Phân công thực tập bị đánh dấu chưa hoàn thành`
>
> **Message:**
> `Phân công thực tập của sinh viên {student_name} ({student_code}) tại {company_name} — vị trí "{position_title}" ({semester_name}) bị đánh dấu chưa hoàn thành (INCOMPLETE). Lý do: {status_note}.`

---

### 2.8. `ProposalReviewed`

- **Raised by:** M1 (`ProposalService`)
- **Recipients:** Student (`proposal.student_id`)
- **Type:** `PROPOSAL` | **Email:** Yes | **URL:** `/proposals/{proposal_id}`
- **Placeholders:** `{proposal_id}`, `{decision}` (`APPROVED`, `NEEDS_INFO`, `REJECTED`), `{proposed_company_name}`, `{position_title}`, `{semester_name}`, `{review_note?}`

#### Variant A — `APPROVED`

> **Title:**
> `Đề xuất doanh nghiệp đã được duyệt`
>
> **Message:**
> `Đề xuất công ty "{proposed_company_name}" cho vị trí "{position_title}" ({semester_name}) của bạn đã được duyệt. Hệ thống đã tự động tạo đơn đăng ký ở trạng thái đã duyệt cho bạn.`
>
> *(Optional — if `{review_note}` is non-empty, append:)*
> ` Ghi chú của quản trị viên: {review_note}.`

#### Variant B — `NEEDS_INFO`

> **Title:**
> `Đề xuất doanh nghiệp cần bổ sung thông tin`
>
> **Message:**
> `Đề xuất công ty "{proposed_company_name}" cho vị trí "{position_title}" ({semester_name}) của bạn cần bổ sung thông tin. Yêu cầu từ quản trị viên: {review_note}. Vui lòng cập nhật và gửi lại đề xuất.`

#### Variant C — `REJECTED`

> **Title:**
> `Đề xuất doanh nghiệp bị từ chối`
>
> **Message:**
> `Đề xuất công ty "{proposed_company_name}" cho vị trí "{position_title}" ({semester_name}) của bạn không được duyệt.`
>
> *(Optional — if `{review_note}` is non-empty, append:)*
> ` Lý do: {review_note}.`
>
> *(Always append:)*
> ` Bạn có thể đăng ký các vị trí đang mở hoặc gửi đề xuất khác nếu kỳ còn trong hạn.`

---

### 2.9. `JournalReviewed`

- **Raised by:** M3 (`JournalService` / `JournalFeedbackService`)
- **Recipients:** Student (`assignment.student_id`)
- **Type:** `JOURNAL` | **Email:** Yes | **URL:** `/journals/{journal_id}`
- **Placeholders:** `{journal_id}`, `{week_number}`, `{decision}` (`APPROVED` or `NEEDS_REVISION`), `{reviewer_name}`, `{feedback_text?}`, `{revision_due_date}` *(for `NEEDS_REVISION`)*, `{revision_due_days}` *(for `NEEDS_REVISION`)*

#### Variant A — `APPROVED`

> **Title:**
> `Nhật ký tuần {week_number} đã được duyệt`
>
> **Message:**
> `Giảng viên {reviewer_name} đã duyệt nhật ký tuần {week_number} của bạn.`
>
> *(Optional — if `{feedback_text}` is non-empty, append:)*
> ` Nhận xét: {feedback_text}.`

#### Variant B — `NEEDS_REVISION`

> **Title:**
> `Nhật ký tuần {week_number} cần chỉnh sửa`
>
> **Message:**
> `Giảng viên {reviewer_name} yêu cầu chỉnh sửa nhật ký tuần {week_number} của bạn. Nhận xét: {feedback_text}. Vui lòng chỉnh sửa và nộp lại trước ngày {revision_due_date} (trong vòng {revision_due_days} ngày).`

---

### 2.10. `GradePublished`

- **Raised by:** M4 (`GradeService`)
- **Recipients:** Student (`assignment.student_id`)
- **Type:** `GRADE` | **Email:** Yes | **URL:** `/my-result` *(or `/grades/{assignment_id}`)*
- **Placeholders:** `{assignment_id}`, `{semester_name}`, `{final_score}` (`adjusted_score ?? calculated_score`), `{pass_status}` (`PASSED` → `Đạt`, `FAILED` → `Không đạt`), `{journal_rate}`

> **Title:**
> `Điểm tổng kết thực tập đã được công bố`
>
> **Message:**
> `Điểm tổng kết thực tập kỳ {semester_name} của bạn đã được công bố: {final_score}/100 — Kết quả: {pass_status_label} (tỷ lệ nhật ký: {journal_rate}%). Vui lòng mở trang kết quả để xem chi tiết.`

---

### 2.11. `AnnouncementPosted`

- **Raised by:** M3 (Admin announcement form, `FR-19`)
- **Recipients:** All `ACTIVE` users matching `target_role` (`ADMIN`, `STUDENT`, `LECTURER`, `COMPANY_SUPERVISOR`), or all `ACTIVE` users when `target_role = ALL`.
- **Type:** `ANNOUNCEMENT` | **Email:** No *(in-app notification only, to avoid bulk SMTP latency/timeouts)* | **URL:** `NULL`
- **Placeholders:** `{title}` (Admin input), `{message}` (Admin input), `{author_name}`

> **Title:**
> `{title}`
>
> **Message:**
> `{message}`

---

## 3. Daily-Check Reminders & Risk Alerts (6 Types)

Created by `ComplianceService` during the daily check (triggered once per day in the background after login or via `php bin/compliance.php`). Every reminder carries a `dedupe_key` so repeated runs on the same day never create duplicates (BR-18, Test 18).

### Summary matrix

| # | Reminder | `dedupe_key` | `notification_type` | Recipients | Email (FR-35) |
| --- | --- | --- | --- | --- | --- |
| 1 | Journal due | `journal_due:{assignment}:{week}` | `REMINDER` | Student | Yes |
| 2 | Missing journals | `risk_missing:{assignment}:{count}` | `RISK` | Student, Lecturer | Yes |
| 3 | No recent update | `risk_stale:{assignment}:{last_submission_date}` | `RISK` | Student, Lecturer | Yes |
| 4 | Revision overdue | `risk_revision:{feedback}` | `RISK` | Student, Lecturer | Yes |
| 5 | Score due | `eval_due:{assignment}:{side}` | `REMINDER` | Missing Evaluator (`company` or `lecturer`) | Yes |
| 6 | Score overdue | `eval_overdue:{assignment}:{side}` | `REMINDER` | Missing Evaluator + all `ACTIVE` Admins | Yes |

> `{side}` is strictly `company` (label: `phía doanh nghiệp`) or `lecturer` (label: `phía giảng viên`).

---

### 3.1. Journal due (`journal_due:{assignment}:{week}`)

- **Condition (Spec 5.2):** Week `{week}` of an `ACTIVE` assignment has ended, no journal has been submitted for that week (`DRAFT` or missing), and `Clock::now()` has not passed the week's `final_deadline`.
- **Recipients:** Student
- **Type:** `REMINDER` | **Email:** Yes | **URL:** `/my-internship` *(or `/assignments/{assignment_id}/journals`)*
- **Placeholders:** `{assignment_id}`, `{week_number}`, `{week_start_date}`, `{week_end_date}`, `{due_date}`, `{final_deadline}`

> **Title:**
> `Nhắc nộp nhật ký tuần {week_number}`
>
> **Message:**
> `Tuần thực tập thứ {week_number} ({week_start_date} – {week_end_date}) đã kết thúc nhưng bạn chưa nộp nhật ký. Hạn nộp: {due_date} (hạn chót nhận nộp trễ: {final_deadline}). Vui lòng hoàn thành và gửi nhật ký sớm.`

---

### 3.2. Missing journals (`risk_missing:{assignment}:{count}`)

- **Condition (Spec 5.2):** `ACTIVE` assignment has `{missing_count} >= semesters.risk_missing_journals` (default `2`), where a week is missing once its `due_date` has passed with no submission.
- **Recipients:** Student, Lecturer (`assignment.lecturer_id`)
- **Type:** `RISK` | **Email:** Yes | **URL:** Student → `/my-internship`; Lecturer → `/compliance/at-risk`
- **Placeholders:** `{assignment_id}`, `{student_name}`, `{student_code}`, `{company_name}`, `{missing_count}`, `{threshold}`, `{missing_weeks}` *(comma-separated, e.g. `2, 3`)*, `{min_journal_rate}`

#### To Student

> **Title:**
> `Cảnh báo nguy cơ: thiếu {missing_count} nhật ký tuần`
>
> **Message:**
> `Bạn hiện thiếu {missing_count} nhật ký tuần đã quá hạn nộp (ngưỡng cảnh báo: {threshold} tuần; các tuần thiếu: {missing_weeks}). Nếu tỷ lệ nhật ký dưới {min_journal_rate}% sau ngày chốt nhật ký, bạn sẽ không đạt yêu cầu thực tập. Vui lòng nộp ngay các tuần còn trong hạn chót.`

#### To Lecturer

> **Title:**
> `Cảnh báo sinh viên có nguy cơ: thiếu {missing_count} nhật ký`
>
> **Message:**
> `Sinh viên {student_name} ({student_code}) tại {company_name} hiện thiếu {missing_count} nhật ký tuần đã quá hạn nộp (ngưỡng cảnh báo: {threshold} tuần; các tuần thiếu: {missing_weeks}). Vui lòng kiểm tra và nhắc nhở sinh viên.`

---

### 3.3. No recent update (`risk_stale:{assignment}:{last_submission_date}`)

- **Condition (Spec 5.2 & Test 27):** `ACTIVE` assignment, `Clock::now() <= effective_end_date` (do **not** trigger after the internship ends), and days elapsed since `{last_submission_date}` (`MAX(submitted_at)` or `actual_start_date` if never submitted) exceed `semesters.stale_after_days` (default `14`).
- **Key note:** `{last_submission_date}` in `dedupe_key` uses `YYYY-MM-DD` (falls back to `actual_start_date` when the student has never submitted).
- **Recipients:** Student, Lecturer (`assignment.lecturer_id`)
- **Type:** `RISK` | **Email:** Yes | **URL:** Student → `/my-internship`; Lecturer → `/compliance/at-risk`
- **Placeholders:** `{assignment_id}`, `{student_name}`, `{student_code}`, `{company_name}`, `{days_elapsed}`, `{reference_label}` (`lần nộp gần nhất` or `ngày bắt đầu thực tập`), `{last_submission_date_display}` (`dd/mm/YYYY`), `{stale_after_days}`

#### To Student

> **Title:**
> `Cảnh báo nguy cơ: lâu chưa cập nhật nhật ký`
>
> **Message:**
> `Đã {days_elapsed} ngày kể từ {reference_label} ({last_submission_date_display}) bạn chưa gửi nhật ký thực tập mới (ngưỡng cảnh báo: {stale_after_days} ngày). Vui lòng cập nhật và nộp nhật ký tuần sớm.`

#### To Lecturer

> **Title:**
> `Cảnh báo sinh viên có nguy cơ: lâu không cập nhật nhật ký`
>
> **Message:**
> `Sinh viên {student_name} ({student_code}) tại {company_name} đã {days_elapsed} ngày kể từ {reference_label} ({last_submission_date_display}) chưa gửi nhật ký mới (ngưỡng cảnh báo: {stale_after_days} ngày). Vui lòng liên hệ kiểm tra tiến độ.`

---

### 3.4. Revision overdue (`risk_revision:{feedback}`)

- **Condition (Spec 5.2):** Journal is still in `NEEDS_REVISION` and more than `semesters.revision_due_days` (default `7`) have elapsed since the latest `journal_feedback.created_at` (`feedback_id`).
- **Recipients:** Student, Lecturer (`assignment.lecturer_id`)
- **Type:** `RISK` | **Email:** Yes | **URL:** `/journals/{journal_id}`
- **Placeholders:** `{feedback_id}`, `{journal_id}`, `{week_number}`, `{student_name}`, `{student_code}`, `{company_name}`, `{feedback_date}`, `{revision_due_days}`, `{revision_due_date}`

#### To Student

> **Title:**
> `Cảnh báo nguy cơ: quá hạn chỉnh sửa nhật ký tuần {week_number}`
>
> **Message:**
> `Nhật ký tuần {week_number} của bạn bị yêu cầu chỉnh sửa từ ngày {feedback_date} đã quá hạn {revision_due_days} ngày (hạn sửa: {revision_due_date}) nhưng chưa được nộp lại. Vui lòng chỉnh sửa và gửi lại ngay.`

#### To Lecturer

> **Title:**
> `Cảnh báo sinh viên có nguy cơ: quá hạn sửa nhật ký tuần {week_number}`
>
> **Message:**
> `Sinh viên {student_name} ({student_code}) tại {company_name} đã quá hạn {revision_due_days} ngày để chỉnh sửa nhật ký tuần {week_number} (yêu cầu từ ngày {feedback_date}, hạn sửa: {revision_due_date}).`

---

### 3.5. Score due (`eval_due:{assignment}:{side}`)

- **Condition (Spec 5.2, FR-37):** `ACTIVE` assignment has ended (`Clock::now() > effective_end_date`), evaluation for `{side}` is not `SUBMITTED`, and `Clock::now() <= evaluation_due_date` (`effective_end_date + semesters.evaluation_due_days`).
- **Recipients:** Company Supervisor (`side = company`) or Lecturer (`side = lecturer`)
- **Type:** `REMINDER` | **Email:** Yes | **URL:** `/evaluations/{side}/{assignment_id}`
- **Placeholders:** `{assignment_id}`, `{side}`, `{side_label}`, `{student_name}`, `{student_code}`, `{position_title}`, `{company_name}`, `{effective_end_date}`, `{evaluation_due_date}`

> **Title:**
> `Nhắc chấm điểm thực tập cho sinh viên {student_name}`
>
> **Message:**
> `Sinh viên {student_name} ({student_code}) đã kết thúc thực tập vị trí "{position_title}" tại {company_name} vào ngày {effective_end_date}. Vui lòng hoàn tất và gửi phiếu đánh giá ({side_label}) trước ngày {evaluation_due_date}.`

---

### 3.6. Score overdue (`eval_overdue:{assignment}:{side}`)

- **Condition (Spec 5.2, FR-37, Test 27):** `ACTIVE` assignment has ended, evaluation for `{side}` is not `SUBMITTED`, and `Clock::now() > evaluation_due_date` (`effective_end_date + semesters.evaluation_due_days`).
- **Recipients:** Missing Evaluator (`company_supervisor_id` for `company`, `lecturer_id` for `lecturer`) **and** every `ACTIVE` Admin user.
- **Type:** `REMINDER` | **Email:** Yes | **URL:** Evaluator → `/evaluations/{side}/{assignment_id}`; Admin → `/grades` *(or `/assignments/{assignment_id}`)*
- **Placeholders:** `{assignment_id}`, `{side}`, `{side_label}`, `{evaluator_name}`, `{student_name}`, `{student_code}`, `{company_name}`, `{evaluation_due_days}`, `{evaluation_due_date}`

#### To Evaluator (Company Supervisor or Lecturer)

> **Title:**
> `Quá hạn chấm điểm thực tập cho sinh viên {student_name}`
>
> **Message:**
> `Phiếu đánh giá ({side_label}) cho sinh viên {student_name} ({student_code}) tại {company_name} đã quá hạn chấm {evaluation_due_days} ngày kể từ khi kết thúc thực tập (hạn chấm: {evaluation_due_date}). Vui lòng gửi phiếu đánh giá sớm để nhà trường tổng hợp điểm cuối kỳ.`

#### To Admin

> **Title:**
> `Cảnh báo quá hạn chấm điểm ({side_label}): {student_name}`
>
> **Message:**
> `Người chấm {evaluator_name} ({side_label}) chưa gửi phiếu đánh giá cho sinh viên {student_name} ({student_code}) tại {company_name}, đã quá hạn {evaluation_due_days} ngày (hạn chấm: {evaluation_due_date}). Vui lòng nhắc người chấm hoặc điều chỉnh phân công nếu cần.`
