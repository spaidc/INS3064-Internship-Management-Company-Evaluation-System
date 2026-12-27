-- Internship Management & Company Evaluation System
-- Database schema: 18 tables (spec 6.2). Owner: M2.
--
-- Import into an empty utf8mb4 database (MariaDB 10.4, XAMPP).
-- Date and time columns have no automatic value on purpose:
-- the application always writes them from Clock::now().
--
-- Constraint names: uq_ unique, ix_ index, ck_ check, fk_ foreign key.
-- A CHECK accepts NULL, so nullable columns such as score may stay empty.

SET NAMES utf8mb4;
SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';

-- ---------------------------------------------------------------
-- Group A: accounts, master data and company proposals
-- ---------------------------------------------------------------

-- role uses ascii_bin so that 'admin' and 'ADMIN' are different values.
CREATE TABLE users (
    user_id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    role                 VARCHAR(30) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    company_id           INT UNSIGNED NULL,
    full_name            VARCHAR(150) NOT NULL,
    email                VARCHAR(255) NOT NULL,
    phone                VARCHAR(30) NULL,
    password_hash        VARCHAR(255) NOT NULL,
    must_change_password BOOLEAN NOT NULL DEFAULT TRUE,
    account_status       ENUM('ACTIVE', 'LOCKED') NOT NULL DEFAULT 'ACTIVE',
    created_at           DATETIME NOT NULL,
    last_login_at        DATETIME NULL,
    PRIMARY KEY (user_id),
    UNIQUE KEY uq_users_email (email),
    CONSTRAINT ck_users_role CHECK (role IN ('ADMIN', 'STUDENT', 'LECTURER', 'COMPANY_SUPERVISOR')),
    CONSTRAINT ck_users_company CHECK ((role = 'COMPANY_SUPERVISOR') = (company_id IS NOT NULL))
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE academic_programs (
    program_id      INT UNSIGNED NOT NULL AUTO_INCREMENT,
    program_code    VARCHAR(30) NOT NULL,
    program_name    VARCHAR(200) NOT NULL,
    department_name VARCHAR(200) NULL,
    is_active       BOOLEAN NOT NULL DEFAULT TRUE,
    PRIMARY KEY (program_id),
    UNIQUE KEY uq_academic_programs_code (program_code)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- student_id is the user_id of the student's account.
CREATE TABLE student_profiles (
    student_id          INT UNSIGNED NOT NULL,
    student_code        VARCHAR(30) NOT NULL,
    program_id          INT UNSIGNED NOT NULL,
    cohort              VARCHAR(30) NULL,
    internship_eligible BOOLEAN NOT NULL,
    profile_note        TEXT NULL,
    PRIMARY KEY (student_id),
    UNIQUE KEY uq_student_profiles_code (student_code)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- tax_code is NULL, never '', for a company without a Vietnamese tax code.
CREATE TABLE companies (
    company_id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    company_name  VARCHAR(200) NOT NULL,
    tax_code      VARCHAR(30) NULL,
    contact_email VARCHAR(255) NULL,
    contact_phone VARCHAR(30) NULL,
    industry      VARCHAR(150) NULL,
    website       VARCHAR(255) NULL,
    address       VARCHAR(255) NULL,
    description   TEXT NULL,
    status        ENUM('ACTIVE', 'INACTIVE') NOT NULL DEFAULT 'ACTIVE',
    created_at    DATETIME NOT NULL,
    PRIMARY KEY (company_id),
    UNIQUE KEY uq_companies_tax_code (tax_code)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- submitted_at is the first submission and never changes (BR-15).
CREATE TABLE company_proposals (
    proposal_id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id            INT UNSIGNED NOT NULL,
    semester_id           INT UNSIGNED NOT NULL,
    proposed_company_name VARCHAR(200) NOT NULL,
    website               VARCHAR(255) NULL,
    industry              VARCHAR(150) NULL,
    address               VARCHAR(255) NULL,
    contact_name          VARCHAR(150) NOT NULL,
    contact_email         VARCHAR(255) NOT NULL,
    position_title        VARCHAR(200) NOT NULL,
    position_description  TEXT NOT NULL,
    work_mode             ENUM('ONSITE', 'REMOTE', 'HYBRID') NOT NULL,
    proposal_reason       TEXT NOT NULL,
    status                ENUM('PENDING', 'NEEDS_INFO', 'APPROVED', 'REJECTED', 'WITHDRAWN') NOT NULL DEFAULT 'PENDING',
    submitted_at          DATETIME NOT NULL,
    reviewed_by           INT UNSIGNED NULL,
    reviewed_at           DATETIME NULL,
    review_note           TEXT NULL,
    approved_position_id  INT UNSIGNED NULL,
    PRIMARY KEY (proposal_id),
    UNIQUE KEY uq_company_proposals_position (approved_position_id),
    KEY ix_company_proposals_student (student_id, semester_id, status)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- Group B: positions, applications and assignments
-- ---------------------------------------------------------------

-- "Full" is calculated from approved applications, never stored.
CREATE TABLE internship_positions (
    position_id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    company_id           INT UNSIGNED NOT NULL,
    semester_id          INT UNSIGNED NOT NULL,
    title                VARCHAR(200) NOT NULL,
    description          TEXT NULL,
    requirements         TEXT NULL,
    work_location        VARCHAR(255) NULL,
    work_mode            ENUM('ONSITE', 'REMOTE', 'HYBRID') NOT NULL,
    capacity             INT NOT NULL,
    application_deadline DATETIME NOT NULL,
    status               ENUM('DRAFT', 'OPEN', 'CLOSED') NOT NULL DEFAULT 'DRAFT',
    created_at           DATETIME NOT NULL,
    PRIMARY KEY (position_id),
    KEY ix_internship_positions_open (semester_id, status, application_deadline),
    CONSTRAINT ck_internship_positions_capacity CHECK (capacity > 0)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE position_programs (
    position_id INT UNSIGNED NOT NULL,
    program_id  INT UNSIGNED NOT NULL,
    PRIMARY KEY (position_id, program_id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- No row for a company and semester means only position capacity applies (BR-03).
CREATE TABLE company_semester_quotas (
    company_id  INT UNSIGNED NOT NULL,
    semester_id INT UNSIGNED NOT NULL,
    max_interns INT NOT NULL,
    note        VARCHAR(255) NULL,
    PRIMARY KEY (company_id, semester_id),
    CONSTRAINT ck_company_semester_quotas_max CHECK (max_interns >= 0)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- submitted_by differs from student_id when Admin registers for the student.
CREATE TABLE internship_applications (
    application_id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id               INT UNSIGNED NOT NULL,
    position_id              INT UNSIGNED NOT NULL,
    submitted_by             INT UNSIGNED NOT NULL,
    application_message      TEXT NULL,
    late_reason              TEXT NULL,
    proposed_lecturer_id     INT UNSIGNED NULL,
    lecturer_proposal_reason TEXT NULL,
    status                   ENUM('PENDING', 'APPROVED', 'REJECTED', 'WITHDRAWN', 'CANCELLED') NOT NULL DEFAULT 'PENDING',
    applied_at               DATETIME NOT NULL,
    reviewed_by              INT UNSIGNED NULL,
    reviewed_at              DATETIME NULL,
    review_note              TEXT NULL,
    PRIMARY KEY (application_id),
    KEY ix_internship_applications_student (student_id, status),
    KEY ix_internship_applications_position (position_id, status),
    CONSTRAINT ck_internship_applications_late CHECK (late_reason IS NULL OR submitted_by <> student_id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- actual_end_date NULL means the semester's internship_end_date applies.
CREATE TABLE internship_assignments (
    assignment_id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    application_id        INT UNSIGNED NOT NULL,
    lecturer_id           INT UNSIGNED NOT NULL,
    company_supervisor_id INT UNSIGNED NOT NULL,
    lecturer_note         TEXT NULL,
    objectives            TEXT NULL,
    actual_start_date     DATE NOT NULL,
    actual_end_date       DATE NULL,
    status                ENUM('ACTIVE', 'COMPLETED', 'INCOMPLETE', 'CANCELLED') NOT NULL DEFAULT 'ACTIVE',
    status_note           TEXT NULL,
    assigned_at           DATETIME NOT NULL,
    PRIMARY KEY (assignment_id),
    UNIQUE KEY uq_internship_assignments_application (application_id),
    KEY ix_internship_assignments_lecturer (lecturer_id, status),
    KEY ix_internship_assignments_supervisor (company_supervisor_id, status),
    CONSTRAINT ck_internship_assignments_note CHECK (status NOT IN ('CANCELLED', 'INCOMPLETE')
        OR (status_note IS NOT NULL AND TRIM(status_note) <> ''))
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- Group C: progress and notifications
-- ---------------------------------------------------------------

CREATE TABLE internship_milestones (
    milestone_id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    assignment_id   INT UNSIGNED NOT NULL,
    title           VARCHAR(200) NOT NULL,
    description     TEXT NULL,
    due_date        DATE NOT NULL,
    completed_at    DATETIME NULL,
    status          ENUM('TODO', 'IN_PROGRESS', 'DONE') NOT NULL DEFAULT 'TODO',
    completion_note TEXT NULL,
    PRIMARY KEY (milestone_id),
    CONSTRAINT ck_internship_milestones_done CHECK ((status = 'DONE') = (completed_at IS NOT NULL))
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- first_submitted_at never changes on resubmission; it shows late journals.
CREATE TABLE weekly_journals (
    journal_id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    assignment_id      INT UNSIGNED NOT NULL,
    week_number        INT NOT NULL,
    tasks_completed    TEXT NULL,
    hours_worked       DECIMAL(5,2) NULL,
    learning_outcomes  TEXT NULL,
    challenges         TEXT NULL,
    next_week_plan     TEXT NULL,
    status             ENUM('DRAFT', 'SUBMITTED', 'NEEDS_REVISION', 'APPROVED') NOT NULL DEFAULT 'DRAFT',
    first_submitted_at DATETIME NULL,
    submitted_at       DATETIME NULL,
    updated_at         DATETIME NOT NULL,
    PRIMARY KEY (journal_id),
    UNIQUE KEY uq_weekly_journals_week (assignment_id, week_number),
    CONSTRAINT ck_weekly_journals_week CHECK (week_number >= 1),
    CONSTRAINT ck_weekly_journals_hours CHECK (hours_worked BETWEEN 0 AND 168)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE journal_feedback (
    feedback_id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    journal_id    INT UNSIGNED NOT NULL,
    reviewer_id   INT UNSIGNED NOT NULL,
    feedback_text TEXT NOT NULL,
    decision      ENUM('NEEDS_REVISION', 'APPROVED') NOT NULL,
    created_at    DATETIME NOT NULL,
    PRIMARY KEY (feedback_id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- dedupe_key stops repeated reminders (BR-18); NULL for event notifications.
CREATE TABLE notifications (
    notification_id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id           INT UNSIGNED NOT NULL,
    title             VARCHAR(200) NOT NULL,
    message           TEXT NOT NULL,
    notification_type ENUM('APPLICATION', 'PROPOSAL', 'ASSIGNMENT', 'JOURNAL', 'REMINDER', 'RISK', 'GRADE', 'ANNOUNCEMENT') NOT NULL,
    related_url       VARCHAR(255) NULL,
    dedupe_key        VARCHAR(100) NULL,
    is_read           BOOLEAN NOT NULL DEFAULT FALSE,
    created_at        DATETIME NOT NULL,
    PRIMARY KEY (notification_id),
    UNIQUE KEY uq_notifications_dedupe (user_id, dedupe_key),
    KEY ix_notifications_unread (user_id, is_read, created_at)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- Group D: semesters, evaluations and final grades
-- ---------------------------------------------------------------

-- Weights, scores and rates are percentages (0-100).
-- Default limits come from spec 5.2.
CREATE TABLE semesters (
    semester_id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    semester_name         VARCHAR(100) NOT NULL,
    registration_open_at  DATETIME NOT NULL,
    registration_close_at DATETIME NOT NULL,
    internship_start_date DATE NOT NULL,
    internship_end_date   DATE NOT NULL,
    company_weight        DECIMAL(5,2) NOT NULL,
    lecturer_weight       DECIMAL(5,2) NOT NULL,
    passing_score         DECIMAL(5,2) NOT NULL,
    journal_grace_days    INT NOT NULL DEFAULT 3,
    journal_late_days     INT NOT NULL DEFAULT 7,
    stale_after_days      INT NOT NULL DEFAULT 14,
    revision_due_days     INT NOT NULL DEFAULT 7,
    risk_missing_journals INT NOT NULL DEFAULT 2,
    min_journal_rate      DECIMAL(5,2) NOT NULL DEFAULT 80.00,
    evaluation_due_days   INT NOT NULL DEFAULT 14,
    status                ENUM('DRAFT', 'ACTIVE', 'CLOSED') NOT NULL DEFAULT 'DRAFT',
    PRIMARY KEY (semester_id),
    UNIQUE KEY uq_semesters_name (semester_name),
    CONSTRAINT ck_semesters_company_weight CHECK (company_weight BETWEEN 0 AND 100),
    CONSTRAINT ck_semesters_lecturer_weight CHECK (lecturer_weight BETWEEN 0 AND 100),
    CONSTRAINT ck_semesters_weight_total CHECK (company_weight + lecturer_weight = 100),
    CONSTRAINT ck_semesters_registration CHECK (registration_open_at < registration_close_at),
    CONSTRAINT ck_semesters_internship CHECK (internship_start_date < internship_end_date)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE company_evaluations (
    evaluation_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    assignment_id INT UNSIGNED NOT NULL,
    evaluator_id  INT UNSIGNED NOT NULL,
    score         DECIMAL(5,2) NULL,
    comment       TEXT NULL,
    status        ENUM('DRAFT', 'SUBMITTED') NOT NULL DEFAULT 'DRAFT',
    submitted_at  DATETIME NULL,
    updated_at    DATETIME NOT NULL,
    PRIMARY KEY (evaluation_id),
    UNIQUE KEY uq_company_evaluations_assignment (assignment_id),
    CONSTRAINT ck_company_evaluations_score CHECK (score BETWEEN 0 AND 100)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE lecturer_evaluations (
    evaluation_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    assignment_id INT UNSIGNED NOT NULL,
    evaluator_id  INT UNSIGNED NOT NULL,
    score         DECIMAL(5,2) NULL,
    comment       TEXT NULL,
    status        ENUM('DRAFT', 'SUBMITTED') NOT NULL DEFAULT 'DRAFT',
    submitted_at  DATETIME NULL,
    updated_at    DATETIME NOT NULL,
    PRIMARY KEY (evaluation_id),
    UNIQUE KEY uq_lecturer_evaluations_assignment (assignment_id),
    CONSTRAINT ck_lecturer_evaluations_score CHECK (score BETWEEN 0 AND 100)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- A snapshot of the official result: later changes to the semester
-- do not change a grade that was already calculated (spec 6.1).
CREATE TABLE final_grades (
    final_grade_id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    assignment_id    INT UNSIGNED NOT NULL,
    company_score    DECIMAL(5,2) NOT NULL,
    lecturer_score   DECIMAL(5,2) NOT NULL,
    company_weight   DECIMAL(5,2) NOT NULL,
    lecturer_weight  DECIMAL(5,2) NOT NULL,
    passing_score    DECIMAL(5,2) NOT NULL,
    journal_rate     DECIMAL(5,2) NOT NULL,
    min_journal_rate DECIMAL(5,2) NOT NULL,
    calculated_score DECIMAL(5,2) NOT NULL,
    adjusted_score   DECIMAL(5,2) NULL,
    adjusted_by      INT UNSIGNED NULL,
    adjusted_at      DATETIME NULL,
    adjust_reason    TEXT NULL,
    pass_status      ENUM('PASSED', 'FAILED') NOT NULL,
    calculated_at    DATETIME NOT NULL,
    published_at     DATETIME NULL,
    PRIMARY KEY (final_grade_id),
    UNIQUE KEY uq_final_grades_assignment (assignment_id),
    CONSTRAINT ck_final_grades_company CHECK (company_score BETWEEN 0 AND 100),
    CONSTRAINT ck_final_grades_lecturer CHECK (lecturer_score BETWEEN 0 AND 100),
    CONSTRAINT ck_final_grades_calculated CHECK (calculated_score BETWEEN 0 AND 100),
    CONSTRAINT ck_final_grades_adjusted CHECK (adjusted_score BETWEEN 0 AND 100)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- Foreign keys (32)
-- Added after all tables exist, because users, companies, positions
-- and proposals refer to each other.
-- RESTRICT keeps academic records. The only CASCADE removes a
-- position's program list together with the position; a program that
-- a position still accepts cannot be deleted (BR-13).
-- ---------------------------------------------------------------

ALTER TABLE users
    ADD CONSTRAINT fk_users_company_id FOREIGN KEY (company_id)
        REFERENCES companies (company_id) ON DELETE RESTRICT;

ALTER TABLE student_profiles
    ADD CONSTRAINT fk_student_profiles_student_id FOREIGN KEY (student_id)
        REFERENCES users (user_id) ON DELETE RESTRICT,
    ADD CONSTRAINT fk_student_profiles_program_id FOREIGN KEY (program_id)
        REFERENCES academic_programs (program_id) ON DELETE RESTRICT;

ALTER TABLE company_proposals
    ADD CONSTRAINT fk_company_proposals_student_id FOREIGN KEY (student_id)
        REFERENCES student_profiles (student_id) ON DELETE RESTRICT,
    ADD CONSTRAINT fk_company_proposals_semester_id FOREIGN KEY (semester_id)
        REFERENCES semesters (semester_id) ON DELETE RESTRICT,
    ADD CONSTRAINT fk_company_proposals_reviewed_by FOREIGN KEY (reviewed_by)
        REFERENCES users (user_id) ON DELETE RESTRICT,
    ADD CONSTRAINT fk_company_proposals_approved_position_id FOREIGN KEY (approved_position_id)
        REFERENCES internship_positions (position_id) ON DELETE RESTRICT;

ALTER TABLE internship_positions
    ADD CONSTRAINT fk_internship_positions_company_id FOREIGN KEY (company_id)
        REFERENCES companies (company_id) ON DELETE RESTRICT,
    ADD CONSTRAINT fk_internship_positions_semester_id FOREIGN KEY (semester_id)
        REFERENCES semesters (semester_id) ON DELETE RESTRICT;

ALTER TABLE position_programs
    ADD CONSTRAINT fk_position_programs_position_id FOREIGN KEY (position_id)
        REFERENCES internship_positions (position_id) ON DELETE CASCADE,
    ADD CONSTRAINT fk_position_programs_program_id FOREIGN KEY (program_id)
        REFERENCES academic_programs (program_id) ON DELETE RESTRICT;

ALTER TABLE company_semester_quotas
    ADD CONSTRAINT fk_company_semester_quotas_company_id FOREIGN KEY (company_id)
        REFERENCES companies (company_id) ON DELETE RESTRICT,
    ADD CONSTRAINT fk_company_semester_quotas_semester_id FOREIGN KEY (semester_id)
        REFERENCES semesters (semester_id) ON DELETE RESTRICT;

ALTER TABLE internship_applications
    ADD CONSTRAINT fk_internship_applications_student_id FOREIGN KEY (student_id)
        REFERENCES student_profiles (student_id) ON DELETE RESTRICT,
    ADD CONSTRAINT fk_internship_applications_position_id FOREIGN KEY (position_id)
        REFERENCES internship_positions (position_id) ON DELETE RESTRICT,
    ADD CONSTRAINT fk_internship_applications_submitted_by FOREIGN KEY (submitted_by)
        REFERENCES users (user_id) ON DELETE RESTRICT,
    ADD CONSTRAINT fk_internship_applications_reviewed_by FOREIGN KEY (reviewed_by)
        REFERENCES users (user_id) ON DELETE RESTRICT,
    ADD CONSTRAINT fk_internship_applications_proposed_lecturer_id FOREIGN KEY (proposed_lecturer_id)
        REFERENCES users (user_id) ON DELETE RESTRICT;

ALTER TABLE internship_assignments
    ADD CONSTRAINT fk_internship_assignments_application_id FOREIGN KEY (application_id)
        REFERENCES internship_applications (application_id) ON DELETE RESTRICT,
    ADD CONSTRAINT fk_internship_assignments_lecturer_id FOREIGN KEY (lecturer_id)
        REFERENCES users (user_id) ON DELETE RESTRICT,
    ADD CONSTRAINT fk_internship_assignments_company_supervisor_id FOREIGN KEY (company_supervisor_id)
        REFERENCES users (user_id) ON DELETE RESTRICT;

ALTER TABLE internship_milestones
    ADD CONSTRAINT fk_internship_milestones_assignment_id FOREIGN KEY (assignment_id)
        REFERENCES internship_assignments (assignment_id) ON DELETE RESTRICT;

ALTER TABLE weekly_journals
    ADD CONSTRAINT fk_weekly_journals_assignment_id FOREIGN KEY (assignment_id)
        REFERENCES internship_assignments (assignment_id) ON DELETE RESTRICT;

ALTER TABLE journal_feedback
    ADD CONSTRAINT fk_journal_feedback_journal_id FOREIGN KEY (journal_id)
        REFERENCES weekly_journals (journal_id) ON DELETE RESTRICT,
    ADD CONSTRAINT fk_journal_feedback_reviewer_id FOREIGN KEY (reviewer_id)
        REFERENCES users (user_id) ON DELETE RESTRICT;

ALTER TABLE notifications
    ADD CONSTRAINT fk_notifications_user_id FOREIGN KEY (user_id)
        REFERENCES users (user_id) ON DELETE RESTRICT;

ALTER TABLE company_evaluations
    ADD CONSTRAINT fk_company_evaluations_assignment_id FOREIGN KEY (assignment_id)
        REFERENCES internship_assignments (assignment_id) ON DELETE RESTRICT,
    ADD CONSTRAINT fk_company_evaluations_evaluator_id FOREIGN KEY (evaluator_id)
        REFERENCES users (user_id) ON DELETE RESTRICT;

ALTER TABLE lecturer_evaluations
    ADD CONSTRAINT fk_lecturer_evaluations_assignment_id FOREIGN KEY (assignment_id)
        REFERENCES internship_assignments (assignment_id) ON DELETE RESTRICT,
    ADD CONSTRAINT fk_lecturer_evaluations_evaluator_id FOREIGN KEY (evaluator_id)
        REFERENCES users (user_id) ON DELETE RESTRICT;

ALTER TABLE final_grades
    ADD CONSTRAINT fk_final_grades_assignment_id FOREIGN KEY (assignment_id)
        REFERENCES internship_assignments (assignment_id) ON DELETE RESTRICT,
    ADD CONSTRAINT fk_final_grades_adjusted_by FOREIGN KEY (adjusted_by)
        REFERENCES users (user_id) ON DELETE RESTRICT;
