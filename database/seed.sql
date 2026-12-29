-- Internship Management & Company Evaluation System
-- Demo seed data — Part 1 (M3-03). Owner: M3.
-- Part 2 (M3-06) will add positions, quotas, proposals, applications,
-- assignments, milestones, journals, feedback, evaluations and notifications.
--
-- All dates are relative to CURDATE()/NOW() so demo semesters A, B and C
-- always stay in the right state on presentation day (spec 11 & 12.1).
--
-- Shared demo password for every seeded account: Demo@1234
-- Special test accounts for M1-04 and BR-01:
--   - admin@ins3064.edu.vn        (ADMIN, ACTIVE)
--   - lecturer1@ins3064.edu.vn    (LECTURER, ACTIVE)
--   - supervisor1@fpt.demo.vn     (COMPANY_SUPERVISOR, company_id = 1, ACTIVE)
--   - student01@ins3064.edu.vn    (STUDENT, MIS, eligible, ACTIVE)
--   - student12@ins3064.edu.vn    (STUDENT, MIS, internship_eligible = FALSE — BR-01 / Test 1)
--   - student13@ins3064.edu.vn    (STUDENT, CS,  must_change_password = TRUE — M1-04)
--   - student14@ins3064.edu.vn    (STUDENT, DS,  account_status = LOCKED — M1-04)

SET NAMES utf8mb4;
SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';
SET time_zone = '+07:00';

-- ---------------------------------------------------------------
-- 1. Academic programs (4 programs; spec 12.1 requires >= 3)
-- ---------------------------------------------------------------

INSERT INTO academic_programs (program_id, program_code, program_name, department_name, is_active) VALUES
(1, 'MIS', 'Quản trị Hệ thống Thông tin', 'Khoa Công nghệ và Khoa học Dữ liệu', TRUE),
(2, 'CS',  'Khoa học Máy tính',            'Khoa Công nghệ và Khoa học Dữ liệu', TRUE),
(3, 'DS',  'Khoa học Dữ liệu',             'Khoa Công nghệ và Khoa học Dữ liệu', TRUE),
(4, 'BA',  'Phân tích Dữ liệu Kinh doanh', 'Khoa Kinh tế và Quản lý',            TRUE);

-- ---------------------------------------------------------------
-- 2. Companies (5 companies: 3 domestic active, 1 foreign NULL tax_code, 1 inactive)
-- ---------------------------------------------------------------

INSERT INTO companies (
    company_id, company_name, tax_code, contact_email, contact_phone,
    industry, website, address, description, status, created_at
) VALUES
(1, 'Công ty TNHH Phần mềm FPT', '0101601092', 'hr@fpt.demo.vn', '024-7300-8866',
    'Công nghệ thông tin', 'https://fptsoftware.example.com', 'Khu CNC Hòa Lạc, Hà Nội',
    'Đối tác chiến lược tiếp nhận thực tập sinh phát triển phần mềm và hệ thống thông tin.',
    'ACTIVE', NOW() - INTERVAL 180 DAY),
(2, 'Công ty Cổ phần MISA', '0101243150', 'tuyendung@misa.demo.vn', '024-3795-9595',
    'Phần mềm doanh nghiệp', 'https://misa.example.com', 'Cầu Giấy, Hà Nội',
    'Phát triển phần mềm kế toán, quản trị doanh nghiệp và phân tích dữ liệu.',
    'ACTIVE', NOW() - INTERVAL 170 DAY),
(3, 'Công ty Cổ phần VNG', '0303490096', 'campus@vng.demo.vn', '028-3962-3888',
    'Internet & Cloud', 'https://vng.example.com', 'Quận 7, TP. Hồ Chí Minh',
    'Hệ sinh thái sản phẩm số, điện toán đám mây và khoa học dữ liệu.',
    'ACTIVE', NOW() - INTERVAL 160 DAY),
(4, 'GlobalTech Singapore Pte. Ltd.', NULL, 'interns@globaltech.demo.sg', '+65-6123-4567',
    'Tư vấn chuyển đổi số', 'https://globaltech.example.sg', 'One-North, Singapore (Remote)',
    'Doanh nghiệp nước ngoài không có mã số thuế Việt Nam (BR-22), nhận thực tập từ xa.',
    'ACTIVE', NOW() - INTERVAL 150 DAY),
(5, 'Công ty TNHH Công nghệ Sao Việt', '0109876543', 'contact@saoviet.demo.vn', '024-3555-0105',
    'Giải pháp số', 'https://saoviet.example.vn', 'Đống Đa, Hà Nội',
    'Công ty tạm ngưng hợp tác thực tập (INACTIVE, không mở vị trí mới).',
    'INACTIVE', NOW() - INTERVAL 200 DAY);

-- ---------------------------------------------------------------
-- 3. Users (all 4 roles: 1 Admin, 3 Lecturers, 4 Company Supervisors, 14 Students)
-- Password hash below is bcrypt for 'Demo@1234'.
-- ---------------------------------------------------------------

INSERT INTO users (
    user_id, role, company_id, full_name, email, phone,
    password_hash, must_change_password, account_status, created_at, last_login_at
) VALUES
-- Admin (1)
(1, 'ADMIN', NULL, 'Nguyễn Minh Quản', 'admin@ins3064.edu.vn', '0901000001',
    '$2y$10$wD2i6SJowV8XTgS0oHIWjOUfhZgH3SsgB6ckZgMlKGVpcuxTr0oC6', FALSE, 'ACTIVE', NOW() - INTERVAL 180 DAY, NOW() - INTERVAL 1 DAY),

-- Lecturers (3)
(2, 'LECTURER', NULL, 'TS. Trần Hoàng Nam', 'lecturer1@ins3064.edu.vn', '0902000001',
    '$2y$10$wD2i6SJowV8XTgS0oHIWjOUfhZgH3SsgB6ckZgMlKGVpcuxTr0oC6', FALSE, 'ACTIVE', NOW() - INTERVAL 175 DAY, NOW() - INTERVAL 2 DAY),
(3, 'LECTURER', NULL, 'ThS. Lê Thị Thu Hương', 'lecturer2@ins3064.edu.vn', '0902000002',
    '$2y$10$wD2i6SJowV8XTgS0oHIWjOUfhZgH3SsgB6ckZgMlKGVpcuxTr0oC6', FALSE, 'ACTIVE', NOW() - INTERVAL 175 DAY, NOW() - INTERVAL 3 DAY),
(4, 'LECTURER', NULL, 'TS. Phạm Quốc Dũng', 'lecturer3@ins3064.edu.vn', '0902000003',
    '$2y$10$wD2i6SJowV8XTgS0oHIWjOUfhZgH3SsgB6ckZgMlKGVpcuxTr0oC6', FALSE, 'ACTIVE', NOW() - INTERVAL 175 DAY, NOW() - INTERVAL 5 DAY),

-- Company Supervisors (4, one per active company)
(5, 'COMPANY_SUPERVISOR', 1, 'Đỗ Văn Hải', 'supervisor1@fpt.demo.vn', '0903000001',
    '$2y$10$wD2i6SJowV8XTgS0oHIWjOUfhZgH3SsgB6ckZgMlKGVpcuxTr0oC6', FALSE, 'ACTIVE', NOW() - INTERVAL 160 DAY, NOW() - INTERVAL 2 DAY),
(6, 'COMPANY_SUPERVISOR', 2, 'Vũ Thị Mai Anh', 'supervisor2@misa.demo.vn', '0903000002',
    '$2y$10$wD2i6SJowV8XTgS0oHIWjOUfhZgH3SsgB6ckZgMlKGVpcuxTr0oC6', FALSE, 'ACTIVE', NOW() - INTERVAL 155 DAY, NOW() - INTERVAL 4 DAY),
(7, 'COMPANY_SUPERVISOR', 3, 'Hoàng Đức Long', 'supervisor3@vng.demo.vn', '0903000003',
    '$2y$10$wD2i6SJowV8XTgS0oHIWjOUfhZgH3SsgB6ckZgMlKGVpcuxTr0oC6', FALSE, 'ACTIVE', NOW() - INTERVAL 150 DAY, NOW() - INTERVAL 3 DAY),
(8, 'COMPANY_SUPERVISOR', 4, 'Marcus Tan', 'supervisor4@globaltech.demo.sg', '+65-9123-0004',
    '$2y$10$wD2i6SJowV8XTgS0oHIWjOUfhZgH3SsgB6ckZgMlKGVpcuxTr0oC6', FALSE, 'ACTIVE', NOW() - INTERVAL 145 DAY, NOW() - INTERVAL 6 DAY),

-- Students (14: 11 standard eligible, 1 ineligible, 1 must_change_password, 1 locked)
(9,  'STUDENT', NULL, 'Nguyễn Văn An', 'student01@ins3064.edu.vn', '0904000001',
    '$2y$10$wD2i6SJowV8XTgS0oHIWjOUfhZgH3SsgB6ckZgMlKGVpcuxTr0oC6', FALSE, 'ACTIVE', NOW() - INTERVAL 140 DAY, NOW() - INTERVAL 1 DAY),
(10, 'STUDENT', NULL, 'Trần Thị Bình', 'student02@ins3064.edu.vn', '0904000002',
    '$2y$10$wD2i6SJowV8XTgS0oHIWjOUfhZgH3SsgB6ckZgMlKGVpcuxTr0oC6', FALSE, 'ACTIVE', NOW() - INTERVAL 140 DAY, NOW() - INTERVAL 1 DAY),
(11, 'STUDENT', NULL, 'Lê Hoàng Cường', 'student03@ins3064.edu.vn', '0904000003',
    '$2y$10$wD2i6SJowV8XTgS0oHIWjOUfhZgH3SsgB6ckZgMlKGVpcuxTr0oC6', FALSE, 'ACTIVE', NOW() - INTERVAL 140 DAY, NOW() - INTERVAL 2 DAY),
(12, 'STUDENT', NULL, 'Phạm Ngọc Dung', 'student04@ins3064.edu.vn', '0904000004',
    '$2y$10$wD2i6SJowV8XTgS0oHIWjOUfhZgH3SsgB6ckZgMlKGVpcuxTr0oC6', FALSE, 'ACTIVE', NOW() - INTERVAL 140 DAY, NOW() - INTERVAL 2 DAY),
(13, 'STUDENT', NULL, 'Hoàng Gia Em', 'student05@ins3064.edu.vn', '0904000005',
    '$2y$10$wD2i6SJowV8XTgS0oHIWjOUfhZgH3SsgB6ckZgMlKGVpcuxTr0oC6', FALSE, 'ACTIVE', NOW() - INTERVAL 140 DAY, NOW() - INTERVAL 3 DAY),
(14, 'STUDENT', NULL, 'Vũ Minh Giang', 'student06@ins3064.edu.vn', '0904000006',
    '$2y$10$wD2i6SJowV8XTgS0oHIWjOUfhZgH3SsgB6ckZgMlKGVpcuxTr0oC6', FALSE, 'ACTIVE', NOW() - INTERVAL 140 DAY, NOW() - INTERVAL 3 DAY),
(15, 'STUDENT', NULL, 'Đặng Thu Hà', 'student07@ins3064.edu.vn', '0904000007',
    '$2y$10$wD2i6SJowV8XTgS0oHIWjOUfhZgH3SsgB6ckZgMlKGVpcuxTr0oC6', FALSE, 'ACTIVE', NOW() - INTERVAL 140 DAY, NOW() - INTERVAL 4 DAY),
(16, 'STUDENT', NULL, 'Bùi Quang Huy', 'student08@ins3064.edu.vn', '0904000008',
    '$2y$10$wD2i6SJowV8XTgS0oHIWjOUfhZgH3SsgB6ckZgMlKGVpcuxTr0oC6', FALSE, 'ACTIVE', NOW() - INTERVAL 140 DAY, NOW() - INTERVAL 5 DAY),
(17, 'STUDENT', NULL, 'Ngô Khánh Linh', 'student09@ins3064.edu.vn', '0904000009',
    '$2y$10$wD2i6SJowV8XTgS0oHIWjOUfhZgH3SsgB6ckZgMlKGVpcuxTr0oC6', FALSE, 'ACTIVE', NOW() - INTERVAL 140 DAY, NOW() - INTERVAL 1 DAY),
(18, 'STUDENT', NULL, 'Đinh Tuấn Kiệt', 'student10@ins3064.edu.vn', '0904000010',
    '$2y$10$wD2i6SJowV8XTgS0oHIWjOUfhZgH3SsgB6ckZgMlKGVpcuxTr0oC6', FALSE, 'ACTIVE', NOW() - INTERVAL 140 DAY, NOW() - INTERVAL 2 DAY),
(19, 'STUDENT', NULL, 'Phan Mỹ Linh', 'student11@ins3064.edu.vn', '0904000011',
    '$2y$10$wD2i6SJowV8XTgS0oHIWjOUfhZgH3SsgB6ckZgMlKGVpcuxTr0oC6', FALSE, 'ACTIVE', NOW() - INTERVAL 140 DAY, NOW() - INTERVAL 2 DAY),
-- Ineligible student (BR-01 / Test 1)
(20, 'STUDENT', NULL, 'Tô Minh Nhật', 'student12@ins3064.edu.vn', '0904000012',
    '$2y$10$wD2i6SJowV8XTgS0oHIWjOUfhZgH3SsgB6ckZgMlKGVpcuxTr0oC6', FALSE, 'ACTIVE', NOW() - INTERVAL 140 DAY, NULL),
-- New student account that must change password on first login (M1-04)
(21, 'STUDENT', NULL, 'Lý Thanh Phương', 'student13@ins3064.edu.vn', '0904000013',
    '$2y$10$wD2i6SJowV8XTgS0oHIWjOUfhZgH3SsgB6ckZgMlKGVpcuxTr0oC6', TRUE,  'ACTIVE', NOW() - INTERVAL 10 DAY, NULL),
-- Locked student account refused on every request (M1-04)
(22, 'STUDENT', NULL, 'Trịnh Quốc Vinh', 'student14@ins3064.edu.vn', '0904000014',
    '$2y$10$wD2i6SJowV8XTgS0oHIWjOUfhZgH3SsgB6ckZgMlKGVpcuxTr0oC6', FALSE, 'LOCKED', NOW() - INTERVAL 140 DAY, NOW() - INTERVAL 30 DAY);

-- ---------------------------------------------------------------
-- 4. Student profiles (14 profiles across all 4 programs)
-- ---------------------------------------------------------------

INSERT INTO student_profiles (student_id, student_code, program_id, cohort, internship_eligible, profile_note) VALUES
(9,  '22070001', 1, 'K22', TRUE,  NULL),
(10, '22070002', 2, 'K22', TRUE,  NULL),
(11, '22070003', 3, 'K22', TRUE,  NULL),
(12, '22070004', 4, 'K22', TRUE,  NULL),
(13, '22070005', 1, 'K22', TRUE,  NULL),
(14, '22070006', 2, 'K22', TRUE,  NULL),
(15, '22070007', 3, 'K22', TRUE,  NULL),
(16, '22070008', 1, 'K22', TRUE,  NULL),
(17, '22070009', 2, 'K22', TRUE,  NULL),
(18, '22070010', 3, 'K22', TRUE,  NULL),
(19, '22070011', 4, 'K22', TRUE,  NULL),
(20, '22070012', 1, 'K22', FALSE, 'Chưa đủ số tín chỉ tích lũy theo quy định để đăng ký thực tập.'),
(21, '22070013', 2, 'K22', TRUE,  'Tài khoản mới tạo, cần đổi mật khẩu lần đầu.'),
(22, '22070014', 3, 'K22', TRUE,  'Tài khoản tạm khóa để kiểm thử bảo mật đăng nhập.');

-- ---------------------------------------------------------------
-- 5. Semesters A, B and C (spec 11 & 12.1, weights 60/40, spec 5.2 defaults)
-- ---------------------------------------------------------------

INSERT INTO semesters (
    semester_id, semester_name,
    registration_open_at, registration_close_at,
    internship_start_date, internship_end_date,
    company_weight, lecturer_weight, passing_score,
    journal_grace_days, journal_late_days, stale_after_days,
    revision_due_days, risk_missing_journals, min_journal_rate, evaluation_due_days,
    status
) VALUES
-- Semester A: registration currently open (opened 7 days ago, closes in 14 days)
(1, 'Kỳ A — Đang mở đăng ký',
    TIMESTAMP(CURDATE() - INTERVAL 7 DAY, '00:00:00'),
    TIMESTAMP(CURDATE() + INTERVAL 14 DAY, '23:59:59'),
    CURDATE() + INTERVAL 21 DAY,
    CURDATE() + INTERVAL 105 DAY,
    60.00, 40.00, 50.00,
    3, 7, 14, 7, 2, 80.00, 14,
    'ACTIVE'),

-- Semester B: internship in progress, 6 weeks elapsed (started 42 days ago, 6 weeks left)
(2, 'Kỳ B — Đang thực tập (tuần 7)',
    TIMESTAMP(CURDATE() - INTERVAL 70 DAY, '00:00:00'),
    TIMESTAMP(CURDATE() - INTERVAL 49 DAY, '23:59:59'),
    CURDATE() - INTERVAL 42 DAY,
    CURDATE() + INTERVAL 42 DAY,
    60.00, 40.00, 50.00,
    3, 7, 14, 7, 2, 80.00, 14,
    'ACTIVE'),

-- Semester C: ended 3 weeks (21 days) ago, past 10-day journal closing date and 14-day eval due date
(3, 'Kỳ C — Đã kết thúc, chờ công bố điểm',
    TIMESTAMP(CURDATE() - INTERVAL 133 DAY, '00:00:00'),
    TIMESTAMP(CURDATE() - INTERVAL 112 DAY, '23:59:59'),
    CURDATE() - INTERVAL 105 DAY,
    CURDATE() - INTERVAL 21 DAY,
    60.00, 40.00, 50.00,
    3, 7, 14, 7, 2, 80.00, 14,
    'ACTIVE');
