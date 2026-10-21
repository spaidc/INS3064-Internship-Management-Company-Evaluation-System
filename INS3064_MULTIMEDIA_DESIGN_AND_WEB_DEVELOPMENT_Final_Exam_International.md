# PROJECT TOPICS – MULTIMEDIA DESIGN AND WEB DEVELOPMENT

## International School – VNUIS – Vietnam National University, Hanoi (2026)

---

## GENERAL REQUIREMENTS & GRADING CRITERIA

### Group Size & Project Scope

| Criteria | Minimum Requirement |
| --- | --- |
| **Team size** | Maximum **3 members per group** |
| **Tables per member** | At least **3 database tables** per member |
| **CRUD functions** | Each table must have full Create – Read – Update – Delete |
| **Data relationships** | Tables must have **logical relationships** (1-N, N-N, etc.) |
| **Database** | Self-designed, normalized to 3NF, ERD diagram required |

> **Example for a 3-member group:** Each member designs and is responsible for at least 3 tables and all corresponding CRUD operations. The tables across all 3 members must connect into one complete business system (minimum 9 tables, 10–15 recommended).

---

### Mandatory Technical Requirements

- **Minimum backend:** Plain PHP → Web Application using PHP + HTML + CSS + JS
- **Interface:** Basic but clean, clear, and responsive
- **Authorization:** At least 2 user roles (Admin and User/Student/Lecturer...)
- **Validation:** Input validation on both frontend (JS) and backend (PHP)
- **Database:** MySQL / MariaDB, with exported `.sql` file submitted

---

### Grading Scale & Bonus Points

| Level | Technical Description | Base Score |
| --- | --- | --- |
| **Basic** | Plain PHP, no framework, manual MVC, basic HTML/CSS/JS | Eligible |
| **Intermediate** | Clear **MVC** pattern (separated Model/View/Controller), uses PDO/MySQLi | +5–10% |
| **Good** | **Singleton Pattern** for DB connection, **Factory/Repository Pattern** for Models | +10–15% |
| **Very Good** | **AJAX** integration for CRUD without page reload, noticeably improved UX | +15–20% |
| **Excellent** | Multiple patterns (MVC + Singleton + Observer/Strategy), internal REST API, frontend uses fetch/axios | +20–30% |

---

### TOPIC: 9. Internship Management & Company Evaluation System

- **Context:** ISchool students intern at local and international companies; the system needs to manage profiles, progress, company feedback, and supervisor connections.
- **Web Goal:** Track the full lifecycle of an internship semester — from registration and approval to final evaluation.
- **Functional Requirements (Backend Focus):**
  - **Matching & Approval:** Students select a company or propose a new one; backend validates field alignment and company quota.
  - **Dual Evaluation:** Company grades the student; lecturer grades the student; backend merges scores using configurable weights (e.g., Company 60%, Lecturer 40%).
  - **Compliance Check:** Remind students to submit weekly journals; alert students who haven't updated in a while; report students at risk of failing the internship requirement.

**Suggested Database Tables (≥ 9):**

| Table | Description | Assigned To |
| --- | --- | --- |
| `users` | System accounts | Member 1 |
| `companies` | Partner company list | Member 1 |
| `internship_positions` | Internship positions at companies | Member 1 |
| `internship_registrations` | Student position registrations | Member 2 |
| `internship_assignments` | Supervisor assignments | Member 2 |
| `weekly_journals` | Weekly internship journals | Member 2 |
| `company_evaluations` | Company-side evaluations | Member 3 |
| `lecturer_evaluations` | Lecturer-side evaluations | Member 3 |
| `final_grades` | Aggregated internship grades | Member 3 |

---

## BONUS POINTS SUMMARY BY TECHNICAL IMPLEMENTATION

| Advanced Feature | Bonus | Notes |
| --- | --- | --- |
| Clear MVC architecture | +5–10% | Separate Model/View/Controller folders |
| Singleton Pattern (DB Connection) | +5% | Only one DB connection instance |
| Repository/DAO Pattern | +5–10% | Separate DB query logic from Controller |
| AJAX CRUD (no page reload) | +10–15% | Use fetch/XMLHttpRequest |
| REST API + fetch/axios frontend | +15–20% | Backend returns JSON, frontend calls API |
| Multi-tier RBAC authorization | +5–10% | Permission-checking middleware |
| PDF/Excel export | +5% | Export data reports |
| Email notifications | +5% | PHPMailer or plain SMTP |
| Responsive UI (Bootstrap/Tailwind) | +5% | Mobile-friendly interface |
| Self-proposed topic (instructor-approved) | Varies by complexity | Written instructor approval required |
