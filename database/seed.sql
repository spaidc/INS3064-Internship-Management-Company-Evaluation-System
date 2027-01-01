-- Internship Management & Company Evaluation System
-- Demo seed data — Parts 1 & 2 (M3-03, M3-06). Owner: M3.
-- Covers every demo scenario in spec section 11 and seed case in spec section 12.1.
--
-- All dates are relative to CURDATE()/NOW() so demo semesters A, B and C
-- always stay in the right state on presentation day.
--
-- Shared demo password for every seeded account: Demo@1234
-- Key demo accounts:
--   - admin@ins3064.edu.vn        (ADMIN, ACTIVE)
--   - lecturer1@ins3064.edu.vn    (LECTURER — TS. Trần Hoàng Nam)
--   - lecturer2@ins3064.edu.vn    (LECTURER — ThS. Lê Thị Thu Hương)
--   - lecturer3@ins3064.edu.vn    (LECTURER — TS. Phạm Quốc Dũng)
--   - supervisor1@fpt.demo.vn     (COMPANY_SUPERVISOR — FPT, company_id = 1)
--   - supervisor2@misa.demo.vn    (COMPANY_SUPERVISOR — MISA, company_id = 2)
--   - supervisor3@vng.demo.vn     (COMPANY_SUPERVISOR — VNG, company_id = 3)
--   - supervisor4@globaltech.demo.sg (COMPANY_SUPERVISOR — GlobalTech, company_id = 4)
--   - student01@ins3064.edu.vn    (STUDENT, MIS — Kỳ B steady/on-time; Kỳ A has PENDING proposal)
--   - student02@ins3064.edu.vn    (STUDENT, CS  — Kỳ B late + overdue NEEDS_REVISION; Kỳ A NEEDS_INFO proposal)
--   - student03@ins3064.edu.vn    (STUDENT, DS  — Kỳ B missing 2 weeks)
--   - student06@ins3064.edu.vn    (STUDENT, CS  — Kỳ B stale > 14 days, late-registered by Admin)
--   - student07@ins3064.edu.vn    (STUDENT, DS  — Kỳ C 2 evaluations SUBMITTED, 12/12 journals -> 85.20 PASSED)
--   - student08@ins3064.edu.vn    (STUDENT, MIS — Kỳ C missing company evaluation -> PENDING + overdue alert)
--   - student11@ins3064.edu.vn    (STUDENT, BA  — Kỳ C high score 90.00 but 8/12 journals (66.67%) -> FAILED)
--   - student12@ins3064.edu.vn    (STUDENT, MIS — internship_eligible = FALSE — BR-01 / Test 1)
--   - student13@ins3064.edu.vn    (STUDENT, CS  — must_change_password = TRUE — M1-04)
--   - student14@ins3064.edu.vn    (STUDENT, DS  — account_status = LOCKED — M1-04)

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
    CURDATE() + INTERVAL 104 DAY,
    60.00, 40.00, 50.00,
    3, 7, 14, 7, 2, 80.00, 14,
    'ACTIVE'),

-- Semester B: internship in progress, 6 full weeks elapsed (84 days = 12 weeks; today is day 1 of week 7)
(2, 'Kỳ B — Đang thực tập (tuần 7)',
    TIMESTAMP(CURDATE() - INTERVAL 70 DAY, '00:00:00'),
    TIMESTAMP(CURDATE() - INTERVAL 49 DAY, '23:59:59'),
    CURDATE() - INTERVAL 42 DAY,
    CURDATE() + INTERVAL 41 DAY,
    60.00, 40.00, 50.00,
    3, 7, 14, 7, 2, 80.00, 14,
    'ACTIVE'),

-- Semester C: ended 3 weeks (21 days) ago (84 days = 12 weeks); past 10-day closing date & 14-day eval due date
(3, 'Kỳ C — Đã kết thúc, chờ công bố điểm',
    TIMESTAMP(CURDATE() - INTERVAL 133 DAY, '00:00:00'),
    TIMESTAMP(CURDATE() - INTERVAL 112 DAY, '23:59:59'),
    CURDATE() - INTERVAL 104 DAY,
    CURDATE() - INTERVAL 21 DAY,
    60.00, 40.00, 50.00,
    3, 7, 14, 7, 2, 80.00, 14,
    'ACTIVE');

-- ---------------------------------------------------------------
-- 6. Internship positions (10 positions across semesters A, B and C; spec 12.1 requires 8-10)
-- ---------------------------------------------------------------

INSERT INTO internship_positions (
    position_id, company_id, semester_id, title, description, requirements,
    work_location, work_mode, capacity, application_deadline, status, created_at
) VALUES
-- Semester A (5 OPEN positions)
(1, 1, 1, 'Thực tập sinh Backend PHP/MySQL',
    'Tham gia phát triển REST API, chuẩn hóa cơ sở dữ liệu MariaDB và kiểm thử tích hợp cho hệ thống nội bộ.',
    'Nắm vững PHP 8, SQL và Git cơ bản; chấp nhận ngành MIS và CS.',
    'Khu CNC Hòa Lạc, Hà Nội', 'ONSITE', 3,
    TIMESTAMP(CURDATE() + INTERVAL 14 DAY, '23:59:59'), 'OPEN', NOW() - INTERVAL 10 DAY),

-- Position 2 is FULL (capacity = 1, 1 APPROVED application) -> Demo Step 3 / Test 3
(2, 1, 1, 'Thực tập sinh QA & Kiểm thử phần mềm',
    'Viết kịch bản kiểm thử chức năng, kiểm thử API và ghi nhận lỗi trên hệ thống quản lý dự án.',
    'Cẩn thận, hiểu quy trình kiểm thử hộp đen và REST API.',
    'Khu CNC Hòa Lạc, Hà Nội', 'HYBRID', 1,
    TIMESTAMP(CURDATE() + INTERVAL 14 DAY, '23:59:59'), 'OPEN', NOW() - INTERVAL 10 DAY),

-- Position 3 still has 2/3 capacity left, BUT company 2 (MISA) quota in Semester A is FULL (max_interns = 1) -> Test 3
(3, 2, 1, 'Thực tập sinh Phân tích Nghiệp vụ (BA)',
    'Thu thập yêu cầu người dùng, vẽ sơ đồ quy trình và phối hợp đội phát triển sản phẩm kế toán số.',
    'Tư duy hệ thống tốt, biết viết tài liệu đặc tả nghiệp vụ.',
    'Cầu Giấy, Hà Nội', 'ONSITE', 3,
    TIMESTAMP(CURDATE() + INTERVAL 14 DAY, '23:59:59'), 'OPEN', NOW() - INTERVAL 10 DAY),

(4, 3, 1, 'Thực tập sinh Khoa học Dữ liệu (Data Science)',
    'Làm sạch dữ liệu hành vi người dùng, xây dựng bảng tổng hợp KPI và mô hình dự báo cơ bản.',
    'Thành thạo Python, SQL và trực quan hóa dữ liệu.',
    'Quận 7, TP. Hồ Chí Minh', 'HYBRID', 2,
    TIMESTAMP(CURDATE() + INTERVAL 12 DAY, '23:59:59'), 'OPEN', NOW() - INTERVAL 9 DAY),

-- Position 5 was created from APPROVED company proposal #3
(5, 4, 1, 'Thực tập sinh Chuyển đổi số (Remote)',
    'Hỗ trợ khảo sát quy trình doanh nghiệp và thiết kế báo cáo phân tích vận hành từ xa.',
    'Giao tiếp tiếng Anh tốt, chủ động làm việc trực tuyến.',
    'Singapore (Remote)', 'REMOTE', 2,
    TIMESTAMP(CURDATE() + INTERVAL 10 DAY, '23:59:59'), 'OPEN', NOW() - INTERVAL 4 DAY),

-- Semester B (3 positions)
(6, 1, 2, 'Thực tập sinh Kỹ sư Phần mềm (Kỳ B)',
    'Phát triển module web theo mô hình MVC và viết kiểm thử tự động PHPUnit.',
    'Có kiến thức lập trình web và cơ sở dữ liệu quan hệ.',
    'Khu CNC Hòa Lạc, Hà Nội', 'ONSITE', 4,
    TIMESTAMP(CURDATE() - INTERVAL 49 DAY, '23:59:59'), 'CLOSED', NOW() - INTERVAL 72 DAY),

(7, 2, 2, 'Thực tập sinh Hệ thống Thông tin (Kỳ B)',
    'Hỗ trợ triển khai phần mềm ERP và phân tích dữ liệu vận hành doanh nghiệp.',
    'Hiểu quy trình nghiệp vụ doanh nghiệp và SQL.',
    'Cầu Giấy, Hà Nội', 'HYBRID', 3,
    TIMESTAMP(CURDATE() - INTERVAL 49 DAY, '23:59:59'), 'CLOSED', NOW() - INTERVAL 72 DAY),

-- Kept OPEN after reg close so late Admin registration (BR-24) is valid
(8, 3, 2, 'Thực tập sinh Phân tích Dữ liệu (Kỳ B)',
    'Phân tích dữ liệu sản phẩm số và xây dựng báo cáo tương tác.',
    'Biết SQL và Python phân tích dữ liệu.',
    'Quận 7, TP. Hồ Chí Minh', 'ONSITE', 2,
    TIMESTAMP(CURDATE() - INTERVAL 49 DAY, '23:59:59'), 'OPEN', NOW() - INTERVAL 72 DAY),

-- Semester C (2 positions)
(9, 1, 3, 'Thực tập sinh Phát triển Web (Kỳ C)',
    'Xây dựng giao diện quản trị và tích hợp REST API cho dự án khách hàng.',
    'HTML/CSS/JavaScript, PHP và SQL.',
    'Khu CNC Hòa Lạc, Hà Nội', 'ONSITE', 3,
    TIMESTAMP(CURDATE() - INTERVAL 112 DAY, '23:59:59'), 'CLOSED', NOW() - INTERVAL 135 DAY),

(10, 4, 3, 'Thực tập sinh Phân tích Kinh doanh (Kỳ C)',
    'Tổng hợp số liệu kinh doanh khu vực và xây dựng báo cáo quản trị.',
    'Kỹ năng phân tích dữ liệu và tiếng Anh đọc hiểu.',
    'Singapore (Remote)', 'REMOTE', 2,
    TIMESTAMP(CURDATE() - INTERVAL 112 DAY, '23:59:59'), 'CLOSED', NOW() - INTERVAL 135 DAY);

-- ---------------------------------------------------------------
-- 7. Position accepted programs (BR-13)
-- ---------------------------------------------------------------

INSERT INTO position_programs (position_id, program_id) VALUES
-- Position 1 (FPT Backend): MIS, CS (DS and BA will be refused by BR-13)
(1, 1), (1, 2),
-- Position 2 (FPT QA — full): MIS, CS, DS
(2, 1), (2, 2), (2, 3),
-- Position 3 (MISA BA — company quota full): MIS, BA
(3, 1), (3, 4),
-- Position 4 (VNG DS): CS, DS
(4, 2), (4, 3),
-- Position 5 (GlobalTech Remote): MIS, BA
(5, 1), (5, 4),
-- Semester B positions
(6, 1), (6, 2),
(7, 1), (7, 3), (7, 4),
(8, 2), (8, 3),
-- Semester C positions
(9, 1), (9, 2), (9, 3),
(10, 1), (10, 4);

-- ---------------------------------------------------------------
-- 8. Company semester quotas (BR-03)
-- Company 4 (GlobalTech) intentionally has no row -> position capacity only.
-- Company 2 (MISA) in Semester A has max_interns = 1 (already full via app #3).
-- ---------------------------------------------------------------

INSERT INTO company_semester_quotas (company_id, semester_id, max_interns, note) VALUES
(1, 1, 5, 'Chỉ tiêu tổng của FPT trong Kỳ A.'),
(2, 1, 1, 'MISA giới hạn 1 thực tập sinh trong Kỳ A (đã đủ chỉ tiêu dù vị trí BA còn chỗ).'),
(3, 1, 3, 'Chỉ tiêu tổng của VNG trong Kỳ A.'),
(1, 2, 4, 'Chỉ tiêu tổng của FPT trong Kỳ B.'),
(2, 2, 3, 'Chỉ tiêu tổng của MISA trong Kỳ B.');

-- ---------------------------------------------------------------
-- 9. Company proposals (all 5 statuses in Semester A: PENDING, NEEDS_INFO, APPROVED, REJECTED, WITHDRAWN)
-- ---------------------------------------------------------------

INSERT INTO company_proposals (
    proposal_id, student_id, semester_id,
    proposed_company_name, website, industry, address,
    contact_name, contact_email,
    position_title, position_description, work_mode, proposal_reason,
    status, submitted_at, reviewed_by, reviewed_at, review_note, approved_position_id
) VALUES
-- PENDING (ready for Admin to approve in Demo Step 4)
(1, 9, 1,
    'Công ty TNHH TechViet Solutions', 'https://techviet.example.vn', 'Phát triển phần mềm', 'Thanh Xuân, Hà Nội',
    'Nguyễn Hữu Thắng', 'thang.nh@techviet.demo.vn',
    'Thực tập sinh Phát triển Hệ thống MIS', 'Tham gia xây dựng cổng quản trị nội bộ bằng PHP và MariaDB.', 'HYBRID',
    'Em đã phỏng vấn đạt và nhận thư mời thực tập tại công ty.',
    'PENDING', NOW() - INTERVAL 3 DAY, NULL, NULL, NULL, NULL),

-- NEEDS_INFO (ready for student 10 to add info and resubmit)
(2, 10, 1,
    'Công ty Cổ phần FinData Việt Nam', 'https://findata.example.vn', 'Fintech', 'Ba Đình, Hà Nội',
    'Lê Minh Khoa', 'khoa.lm@findata.demo.vn',
    'Thực tập sinh Kỹ thuật Phần mềm', 'Hỗ trợ phát triển dịch vụ xử lý giao dịch và kiểm thử tự động.', 'ONSITE',
    'Công ty có chương trình đào tạo thực tập sinh bài bản.',
    'NEEDS_INFO', NOW() - INTERVAL 5 DAY, 1, NOW() - INTERVAL 4 DAY,
    'Vui lòng bổ sung mã số thuế dự kiến và mô tả rõ thời lượng làm việc mỗi tuần.', NULL),

-- APPROVED (linked to position_id = 5)
(3, 12, 1,
    'GlobalTech Singapore Pte. Ltd.', 'https://globaltech.example.sg', 'Tư vấn chuyển đổi số', 'One-North, Singapore (Remote)',
    'Marcus Tan', 'supervisor4@globaltech.demo.sg',
    'Thực tập sinh Chuyển đổi số (Remote)', 'Hỗ trợ khảo sát quy trình doanh nghiệp và thiết kế báo cáo phân tích vận hành từ xa.', 'REMOTE',
    'Em được giới thiệu vào nhóm phân tích chuyển đổi số làm việc từ xa.',
    'APPROVED', NOW() - INTERVAL 6 DAY, 1, NOW() - INTERVAL 4 DAY,
    'Doanh nghiệp đã có trong danh mục đối tác; đã tạo vị trí và đơn đã duyệt.', 5),

-- REJECTED
(4, 11, 1,
    'Nhóm Khởi nghiệp ABC Studio', NULL, 'Thiết kế web', 'Hà Đông, Hà Nội',
    'Phạm Văn Tuấn', 'tuan@abcstudio.demo.vn',
    'Thực tập sinh Dữ liệu', 'Thu thập dữ liệu thị trường và lập bảng tính.', 'REMOTE',
    'Em quen anh trưởng nhóm tại đây.',
    'REJECTED', NOW() - INTERVAL 6 DAY, 1, NOW() - INTERVAL 5 DAY,
    'Đơn vị chưa có tư cách pháp nhân và chưa có người hướng dẫn chuyên môn phù hợp.', NULL),

-- WITHDRAWN (auto-withdrawn per BR-25 when student 13 was approved on position 2)
(5, 13, 1,
    'Công ty TNHH Dữ liệu Xanh', 'https://greendata.example.vn', 'Phân tích dữ liệu', 'Cầu Giấy, Hà Nội',
    'Trần Ngọc Lan', 'lan.tn@greendata.demo.vn',
    'Thực tập sinh Quản trị Hệ thống', 'Hỗ trợ vận hành hệ thống và kiểm thử phần mềm.', 'ONSITE',
    'Em dự phòng thêm lựa chọn công ty ngoài danh mục.',
    'WITHDRAWN', NOW() - INTERVAL 6 DAY, NULL, NULL,
    'Tự động rút đề xuất do sinh viên đã có đơn đăng ký được duyệt trong kỳ.', NULL);

-- ---------------------------------------------------------------
-- 10. Internship applications (15 rows: all 5 statuses, Admin on-time & Admin late)
-- ---------------------------------------------------------------

INSERT INTO internship_applications (
    application_id, student_id, position_id, submitted_by,
    application_message, late_reason,
    proposed_lecturer_id, lecturer_proposal_reason,
    status, applied_at, reviewed_by, reviewed_at, review_note
) VALUES
-- Semester A (8 rows covering APPROVED, PENDING, REJECTED, WITHDRAWN, CANCELLED + Admin on-time)
-- app 1: APPROVED on pos 2 (fills pos 2 capacity = 1/1; ready for assignment in Demo Step 5)
(1, 13, 2, 13,
    'Em có kinh nghiệm kiểm thử chức năng web trong môn học nhóm.', NULL,
    2, 'Thầy Trần Hoàng Nam đã hướng dẫn đồ án cơ sở của em.',
    'APPROVED', NOW() - INTERVAL 5 DAY, 1, NOW() - INTERVAL 4 DAY, 'Hồ sơ phù hợp, đã duyệt.'),

-- app 2: PENDING on full pos 2 (BR-03 waiting student)
(2, 14, 2, 14,
    'Em mong muốn thực tập vị trí QA để nâng cao kỹ năng kiểm thử tự động.', NULL,
    NULL, NULL,
    'PENDING', NOW() - INTERVAL 4 DAY, NULL, NULL, NULL),

-- app 3: APPROVED on pos 3, submitted BY ADMIN on time (BR-14) -> fills MISA company quota = 1/1
(3, 19, 3, 1,
    'Nhà trường hỗ trợ đăng ký theo nguyện vọng chuyên ngành BA của sinh viên.', NULL,
    3, 'Cô Lê Thị Thu Hương có kinh nghiệm hướng dẫn phân tích nghiệp vụ.',
    'APPROVED', NOW() - INTERVAL 5 DAY, 1, NOW() - INTERVAL 4 DAY, 'Admin đăng ký thay trong hạn và duyệt.'),

-- app 4: APPROVED on pos 5 (created when proposal #3 was approved)
(4, 12, 5, 12,
    'Đơn đăng ký được tạo tự động khi duyệt đề xuất doanh nghiệp.', NULL,
    4, 'Thầy Phạm Quốc Dũng hướng dẫn định hướng dữ liệu kinh doanh.',
    'APPROVED', NOW() - INTERVAL 6 DAY, 1, NOW() - INTERVAL 4 DAY, 'Tạo từ đề xuất doanh nghiệp #3.'),

-- app 5: PENDING on open pos 4 (VNG DS) with lecturer proposal
(5, 15, 4, 15,
    'Em đã hoàn thành các học phần Machine Learning và SQL nâng cao.', NULL,
    2, 'Mong muốn được thầy Nam định hướng đề tài phân tích dữ liệu.',
    'PENDING', NOW() - INTERVAL 2 DAY, NULL, NULL, NULL),

-- app 6: REJECTED
(6, 16, 1, 16,
    'Em muốn ứng tuyển vị trí Backend PHP/MySQL tại FPT.', NULL,
    NULL, NULL,
    'REJECTED', NOW() - INTERVAL 6 DAY, 1, NOW() - INTERVAL 5 DAY, 'Hồ sơ cần bổ sung dự án thực hành SQL trước khi đăng ký lại.'),

-- app 7: WITHDRAWN
(7, 17, 1, 17,
    'Em đăng ký vị trí Backend tại FPT.', NULL,
    NULL, NULL,
    'WITHDRAWN', NOW() - INTERVAL 6 DAY, NULL, NULL, NULL),

-- app 8: CANCELLED
(8, 18, 4, 18,
    'Em đăng ký vị trí Data Science tại VNG.', NULL,
    NULL, NULL,
    'CANCELLED', NOW() - INTERVAL 6 DAY, 1, NOW() - INTERVAL 5 DAY, 'Hủy đơn theo đề nghị của sinh viên trước khi phân công.'),

-- Semester B (4 APPROVED applications -> assignments 1..4)
(9, 9, 6, 9,
    'Đăng ký thực tập kỹ sư phần mềm tại FPT Kỳ B.', NULL,
    2, 'Thầy Trần Hoàng Nam hướng dẫn chuyên môn Hệ thống Thông tin.',
    'APPROVED', NOW() - INTERVAL 60 DAY, 1, NOW() - INTERVAL 55 DAY, 'Đạt yêu cầu.'),

(10, 10, 6, 10,
    'Đăng ký thực tập kỹ sư phần mềm tại FPT Kỳ B.', NULL,
    2, 'Em muốn học hỏi định hướng phát triển phần mềm cùng thầy Nam.',
    'APPROVED', NOW() - INTERVAL 60 DAY, 1, NOW() - INTERVAL 55 DAY, 'Đạt yêu cầu.'),

(11, 11, 7, 11,
    'Đăng ký thực tập Hệ thống Thông tin tại MISA Kỳ B.', NULL,
    NULL, NULL,
    'APPROVED', NOW() - INTERVAL 58 DAY, 1, NOW() - INTERVAL 54 DAY, 'Đạt yêu cầu.'),

-- app 12: Admin LATE registration after Semester B close date (-49 DAY) with late_reason (BR-24)
(12, 14, 8, 1,
    'Nhà trường đăng ký bổ sung cho sinh viên vào VNG Kỳ B.',
    'Sinh viên gặp sự cố hủy vị trí cũ sau ngày đóng đăng ký, khoa hỗ trợ chuyển sang VNG.',
    4, 'Thầy Phạm Quốc Dũng phụ trách nhóm dữ liệu Kỳ B.',
    'APPROVED', NOW() - INTERVAL 45 DAY, 1, NOW() - INTERVAL 44 DAY, 'Duyệt đăng ký thay ngoài hạn có lý do hợp lệ.'),

-- Semester C (3 APPROVED applications -> assignments 5..7)
(13, 15, 9, 15,
    'Đăng ký thực tập Phát triển Web tại FPT Kỳ C.', NULL,
    2, 'Đề xuất thầy Trần Hoàng Nam hướng dẫn.',
    'APPROVED', NOW() - INTERVAL 120 DAY, 1, NOW() - INTERVAL 116 DAY, 'Đạt yêu cầu.'),

(14, 16, 9, 16,
    'Đăng ký thực tập Phát triển Web tại FPT Kỳ C.', NULL,
    3, 'Đề xuất cô Lê Thị Thu Hương hướng dẫn.',
    'APPROVED', NOW() - INTERVAL 120 DAY, 1, NOW() - INTERVAL 116 DAY, 'Đạt yêu cầu.'),

(15, 19, 10, 19,
    'Đăng ký thực tập Phân tích Kinh doanh tại GlobalTech Kỳ C.', NULL,
    4, 'Đề xuất thầy Phạm Quốc Dũng hướng dẫn.',
    'APPROVED', NOW() - INTERVAL 118 DAY, 1, NOW() - INTERVAL 115 DAY, 'Đạt yêu cầu.');

-- ---------------------------------------------------------------
-- 11. Internship assignments (7 ACTIVE assignments: 4 in Semester B, 3 in Semester C)
--   - asn 1: matches student's proposed lecturer (lecturer 2)
--   - asn 2: Admin chose a different lecturer (3 vs proposed 2) with lecturer_note (BR-26)
--   - asn 3: student proposed no lecturer
-- ---------------------------------------------------------------

INSERT INTO internship_assignments (
    assignment_id, application_id, lecturer_id, company_supervisor_id,
    lecturer_note, objectives, actual_start_date, actual_end_date,
    status, status_note, assigned_at
) VALUES
-- Semester B (started 42 days ago = 6 full weeks elapsed)
(1, 9, 2, 5,
    NULL,
    'Hoàn thành onboarding hệ thống PHP/MariaDB, xây dựng ít nhất 2 API nghiệp vụ có kiểm thử PHPUnit và báo cáo tổng kết.',
    CURDATE() - INTERVAL 42 DAY, NULL, 'ACTIVE', NULL, NOW() - INTERVAL 45 DAY),

(2, 10, 3, 5,
    'TS. Trần Hoàng Nam đã đủ số lượng sinh viên hướng dẫn; phân công ThS. Lê Thị Thu Hương phụ trách chuyên môn phần mềm.',
    'Thiết kế giao diện quản trị responsive và tích hợp AJAX không tải lại trang theo chuẩn dự án.',
    CURDATE() - INTERVAL 42 DAY, NULL, 'ACTIVE', NULL, NOW() - INTERVAL 45 DAY),

(3, 11, 3, 6,
    NULL,
    'Khảo sát quy trình kế toán doanh nghiệp và chuẩn hóa báo cáo dữ liệu vận hành tại MISA.',
    CURDATE() - INTERVAL 42 DAY, NULL, 'ACTIVE', NULL, NOW() - INTERVAL 45 DAY),

(4, 12, 4, 7,
    NULL,
    'Xây dựng pipeline làm sạch dữ liệu và bảng theo dõi chỉ số người dùng tại VNG.',
    CURDATE() - INTERVAL 42 DAY, NULL, 'ACTIVE', NULL, NOW() - INTERVAL 43 DAY),

-- Semester C (104 days ago -> 21 days ago = exact 84 inclusive days = 12 weeks)
(5, 13, 2, 5,
    NULL,
    'Xây dựng hệ thống web quản lý nội bộ và hoàn thiện kiểm thử nghiệm thu tại FPT.',
    CURDATE() - INTERVAL 104 DAY, NULL, 'ACTIVE', NULL, NOW() - INTERVAL 110 DAY),

(6, 14, 3, 5,
    NULL,
    'Phát triển module quản lý người dùng và tối ưu truy vấn cơ sở dữ liệu tại FPT.',
    CURDATE() - INTERVAL 104 DAY, NULL, 'ACTIVE', NULL, NOW() - INTERVAL 110 DAY),

(7, 15, 4, 8,
    NULL,
    'Phân tích dữ liệu bán hàng khu vực Đông Nam Á và lập báo cáo đề xuất cho GlobalTech.',
    CURDATE() - INTERVAL 104 DAY, NULL, 'ACTIVE', NULL, NOW() - INTERVAL 110 DAY);

-- ---------------------------------------------------------------
-- 12. Internship milestones (TODO, IN_PROGRESS, DONE; obeys ck_internship_milestones_done)
-- ---------------------------------------------------------------

INSERT INTO internship_milestones (
    milestone_id, assignment_id, title, description, due_date, completed_at, status, completion_note
) VALUES
(1, 1, 'Hoàn thành onboarding và cài đặt môi trường',
    'Nhận tài khoản Git nội bộ, dựng XAMPP/MariaDB và chạy thành công bộ test dự án.',
    CURDATE() - INTERVAL 35 DAY, NOW() - INTERVAL 36 DAY, 'DONE', 'Đã hoàn thành sớm 1 ngày, chạy xanh toàn bộ test.'),
(2, 1, 'Hoàn thành module API đầu tiên',
    'Thiết kế Repository, Service, Controller và kiểm thử phân quyền cho chức năng được giao.',
    CURDATE() + INTERVAL 7 DAY, NULL, 'IN_PROGRESS', NULL),
(3, 1, 'Nộp báo cáo tổng kết thực tập',
    'Hoàn thiện tài liệu kỹ thuật và slide bảo vệ cuối kỳ.',
    CURDATE() + INTERVAL 35 DAY, NULL, 'TODO', NULL),
(4, 2, 'Onboarding và đọc tài liệu thiết kế UI',
    'Nắm vững bộ biến CSS và quy chuẩn giao diện của đội sản phẩm.',
    CURDATE() - INTERVAL 35 DAY, NOW() - INTERVAL 34 DAY, 'DONE', 'Đã hoàn thành hướng dẫn ban đầu.'),
(5, 2, 'Hoàn thiện màn hình giữa kỳ',
    'Hoàn tất 3 màn hình CRUD bằng AJAX và kiểm tra responsive.',
    CURDATE() + INTERVAL 5 DAY, NULL, 'IN_PROGRESS', NULL),
(6, 3, 'Hoàn thành tài liệu khảo sát nghiệp vụ',
    'Tổng hợp quy trình nghiệp vụ và mô hình dữ liệu thực tế.',
    CURDATE() - INTERVAL 14 DAY, NULL, 'TODO', NULL);

-- ---------------------------------------------------------------
-- 13. Weekly journals (all 4 statuses: DRAFT, SUBMITTED, NEEDS_REVISION, APPROVED)
--     Semester B (asn 1..4):
--       - asn 1 (Student 9):  steady/on-time (W1-4 APPROVED, W5 SUBMITTED, W6 DRAFT)
--       - asn 2 (Student 10): late submission (W3) + overdue NEEDS_REVISION (W4) + W5 SUBMITTED
--       - asn 3 (Student 11): missing 2 weeks (W3 & W4 missing; W1-2 APPROVED, W5 SUBMITTED)
--       - asn 4 (Student 14): stale > 14 days (last submitted W2 28 days ago)
--     Semester C (asn 5..7, 12 weeks):
--       - asn 5 (Student 15): 12/12 APPROVED (100%)
--       - asn 6 (Student 16): 12/12 APPROVED (100%)
--       - asn 7 (Student 19):  8/12 APPROVED (66.67% < 80% -> FAILED per BR-16)
-- ---------------------------------------------------------------

INSERT INTO weekly_journals (
    journal_id, assignment_id, week_number,
    tasks_completed, hours_worked, learning_outcomes, challenges, next_week_plan,
    status, first_submitted_at, submitted_at, updated_at
) VALUES
-- Assignment 1 (Student 9 — steady / on-time)
(1, 1, 1, 'Làm quen quy trình làm việc nhóm, dựng môi trường PHP 8.2 và đọc tài liệu hệ thống.', 40.00,
    'Hiểu kiến trúc MVC và quy ước Git của công ty.', 'Cấu hình extension PHP ban đầu.', 'Đọc schema và viết truy vấn mẫu.',
    'APPROVED', NOW() - INTERVAL 35 DAY, NOW() - INTERVAL 35 DAY, NOW() - INTERVAL 34 DAY),
(2, 1, 2, 'Viết các truy vấn Repository bằng PDO prepared statements và kiểm thử đơn vị.', 40.00,
    'Nắm chắc phòng chống SQL injection và transaction.', 'Xử lý ngoại lệ trùng khóa.', 'Xây dựng lớp Service nghiệp vụ.',
    'APPROVED', NOW() - INTERVAL 28 DAY, NOW() - INTERVAL 28 DAY, NOW() - INTERVAL 27 DAY),
(3, 1, 3, 'Hoàn thiện Service kiểm tra nghiệp vụ và trả mã lỗi HTTP chuẩn JSON.', 42.00,
    'Biết tách biệt rõ Controller và Service.', 'Đồng bộ thông điệp lỗi tiếng Việt.', 'Tích hợp giao diện AJAX.',
    'APPROVED', NOW() - INTERVAL 21 DAY, NOW() - INTERVAL 21 DAY, NOW() - INTERVAL 20 DAY),
(4, 1, 4, 'Kết nối giao diện danh sách bằng fetch API và kiểm tra CSRF token.', 38.50,
    'Thành thạo xử lý bất đồng bộ với fetch và DOM an toàn.', 'Xử lý trạng thái tải và lỗi mạng.', 'Viết test tích hợp.',
    'APPROVED', NOW() - INTERVAL 14 DAY, NOW() - INTERVAL 14 DAY, NOW() - INTERVAL 13 DAY),
(5, 1, 5, 'Bổ sung kiểm thử tích hợp cho luồng CRUD và rà soát hiệu năng truy vấn.', 40.00,
    'Biết phân tích chỉ mục (index) trong MariaDB.', 'Tối ưu truy vấn tìm kiếm phân trang.', 'Chuẩn bị demo giữa kỳ.',
    'SUBMITTED', NOW() - INTERVAL 7 DAY, NOW() - INTERVAL 7 DAY, NOW() - INTERVAL 7 DAY),
(6, 1, 6, 'Tổng hợp kết quả tuần 6 và chuẩn bị bản nháp báo cáo tiến độ giữa kỳ.', 36.00,
    'Hệ thống hóa kiến thức đã thực hành trong nửa đầu kỳ.', 'Đang hoàn thiện số liệu minh họa.', 'Nộp nhật ký tuần 6 và demo với mentor.',
    'DRAFT', NULL, NULL, NOW() - INTERVAL 1 DAY),

-- Assignment 2 (Student 10 — late submission on W3 + overdue NEEDS_REVISION on W4)
(7, 2, 1, 'Cài đặt môi trường làm việc và tìm hiểu bộ thiết kế giao diện của nhóm.', 38.00,
    'Hiểu cách tổ chức CSS tokens và Bootstrap 5.', 'Chưa quen cấu trúc thư mục dự án.', 'Dựng khung màn hình đầu tiên.',
    'APPROVED', NOW() - INTERVAL 35 DAY, NOW() - INTERVAL 35 DAY, NOW() - INTERVAL 34 DAY),
(8, 2, 2, 'Hoàn thành layout responsive cho màn hình danh sách trên desktop và mobile.', 40.00,
    'Làm chủ kỹ thuật chuyển bảng sang dạng thẻ ở 375px.', 'Căn chỉnh khoảng cách trên màn hình nhỏ.', 'Kết nối API dữ liệu thật.',
    'APPROVED', NOW() - INTERVAL 28 DAY, NOW() - INTERVAL 28 DAY, NOW() - INTERVAL 27 DAY),
-- Week 3 ended -22 DAY, due -19 DAY, final -12 DAY -> submitted at -16 DAY (3 days LATE, still accepted!)
(9, 2, 3, 'Tích hợp gọi API lọc dữ liệu và xử lý thông báo lỗi cạnh từng trường nhập.', 35.00,
    'Hiểu cách xác thực dữ liệu hai lớp JS và PHP.', 'Bận thi học phần khác nên nộp trễ 3 ngày.', 'Hoàn thiện form cập nhật.',
    'APPROVED', NOW() - INTERVAL 16 DAY, NOW() - INTERVAL 16 DAY, NOW() - INTERVAL 15 DAY),
-- Week 4 NEEDS_REVISION (feedback created 10 days ago > 7 revision_due_days -> triggers OverdueRevisionRule!)
(10, 2, 4, 'Làm form cập nhật dữ liệu nhưng chưa mô tả rõ phần kiểm thử và kết quả đạt được.', 30.00,
    'Đang hoàn thiện phần xử lý lỗi 409.', 'Thiếu kiểm thử cho trường hợp dữ liệu trùng.', 'Bổ sung chi tiết và nộp lại.',
    'NEEDS_REVISION', NOW() - INTERVAL 13 DAY, NOW() - INTERVAL 13 DAY, NOW() - INTERVAL 10 DAY),
(11, 2, 5, 'Cập nhật giao diện lọc theo trạng thái và kiểm tra điều hướng bàn phím.', 39.00,
    'Cải thiện khả năng truy cập bàn phím và độ tương phản.', 'Chưa kịp sửa lại nhật ký tuần 4.', 'Sửa tuần 4 và viết tuần 6.',
    'SUBMITTED', NOW() - INTERVAL 6 DAY, NOW() - INTERVAL 6 DAY, NOW() - INTERVAL 6 DAY),

-- Assignment 3 (Student 11 — MISSING 2 weeks: W3 and W4 missing -> triggers MissingJournalRule!)
(12, 3, 1, 'Tham dự buổi định hướng tại MISA và tìm hiểu quy trình sản phẩm kế toán.', 40.00,
    'Hiểu tổng quan nghiệp vụ doanh nghiệp.', 'Nhiều thuật ngữ chuyên ngành mới.', 'Đọc tài liệu phân hệ kho.',
    'APPROVED', NOW() - INTERVAL 35 DAY, NOW() - INTERVAL 35 DAY, NOW() - INTERVAL 34 DAY),
(13, 3, 2, 'Phân tích dữ liệu danh mục sản phẩm và viết câu truy vấn tổng hợp.', 36.00,
    'Thực hành SQL nhóm dữ liệu và lọc điều kiện phức tạp.', 'Dữ liệu mẫu lớn cần kiểm tra kỹ.', 'Viết báo cáo tuần 3.',
    'APPROVED', NOW() - INTERVAL 28 DAY, NOW() - INTERVAL 28 DAY, NOW() - INTERVAL 27 DAY),
-- Weeks 3 and 4 intentionally missing (both past final deadline) -> missing_count = 2
(14, 3, 5, 'Quay lại cập nhật tiến độ sau hai tuần bỏ lỡ và hoàn thành báo cáo phân hệ bán hàng.', 38.00,
    'Hoàn thiện bảng đối chiếu số liệu.', 'Đã bỏ lỡ hạn nộp nhật ký tuần 3 và tuần 4.', 'Nộp đúng hạn các tuần còn lại.',
    'SUBMITTED', NOW() - INTERVAL 3 DAY, NOW() - INTERVAL 3 DAY, NOW() - INTERVAL 3 DAY),

-- Assignment 4 (Student 14 — STALE > 14 days: last submission was 28 days ago -> triggers StaleRule!)
(15, 4, 1, 'Nhận tài khoản làm việc tại VNG và thiết lập môi trường phân tích Python/SQL.', 40.00,
    'Làm quen quy trình xử lý dữ liệu lớn.', 'Cài đặt công cụ nội bộ.', 'Khám phá tập dữ liệu người dùng.',
    'APPROVED', NOW() - INTERVAL 35 DAY, NOW() - INTERVAL 35 DAY, NOW() - INTERVAL 34 DAY),
(16, 4, 2, 'Làm sạch bảng log truy cập và thống kê chỉ số hoạt động theo ngày.', 38.00,
    'Rèn kỹ năng làm sạch dữ liệu thiếu và trùng lặp.', 'Chưa thống nhất định dạng thời gian.', 'Xây dựng dashboard tuần 3.',
    'APPROVED', NOW() - INTERVAL 28 DAY, NOW() - INTERVAL 28 DAY, NOW() - INTERVAL 27 DAY),

-- Assignment 5 (Semester C, Student 15 — 12/12 APPROVED = 100%)
(17, 5, 1,  'Hoàn thành tuần 1 thực tập Phát triển Web tại FPT.', 40.00, 'Nắm quy trình dự án.', 'Không.', 'Tiếp tục tuần 2.', 'APPROVED', NOW() - INTERVAL 97 DAY, NOW() - INTERVAL 97 DAY, NOW() - INTERVAL 96 DAY),
(18, 5, 2,  'Hoàn thành tuần 2: thiết kế cơ sở dữ liệu.', 40.00, 'Chuẩn hóa 3NF.', 'Không.', 'Tiếp tục tuần 3.', 'APPROVED', NOW() - INTERVAL 90 DAY, NOW() - INTERVAL 90 DAY, NOW() - INTERVAL 89 DAY),
(19, 5, 3,  'Hoàn thành tuần 3: xây dựng tầng Repository.', 40.00, 'Prepared statements.', 'Không.', 'Tiếp tục tuần 4.', 'APPROVED', NOW() - INTERVAL 83 DAY, NOW() - INTERVAL 83 DAY, NOW() - INTERVAL 82 DAY),
(20, 5, 4,  'Hoàn thành tuần 4: xử lý nghiệp vụ Service.', 40.00, 'Kiểm tra ràng buộc.', 'Không.', 'Tiếp tục tuần 5.', 'APPROVED', NOW() - INTERVAL 76 DAY, NOW() - INTERVAL 76 DAY, NOW() - INTERVAL 75 DAY),
(21, 5, 5,  'Hoàn thành tuần 5: hoàn thiện REST API.', 40.00, 'Định dạng JSON thống nhất.', 'Không.', 'Tiếp tục tuần 6.', 'APPROVED', NOW() - INTERVAL 69 DAY, NOW() - INTERVAL 69 DAY, NOW() - INTERVAL 68 DAY),
(22, 5, 6,  'Hoàn thành tuần 6: báo cáo giữa kỳ.', 40.00, 'Trình bày tiến độ rõ ràng.', 'Không.', 'Tiếp tục tuần 7.', 'APPROVED', NOW() - INTERVAL 62 DAY, NOW() - INTERVAL 62 DAY, NOW() - INTERVAL 61 DAY),
(23, 5, 7,  'Hoàn thành tuần 7: giao diện AJAX CRUD.', 40.00, 'Fetch API và CSRF.', 'Không.', 'Tiếp tục tuần 8.', 'APPROVED', NOW() - INTERVAL 55 DAY, NOW() - INTERVAL 55 DAY, NOW() - INTERVAL 54 DAY),
(24, 5, 8,  'Hoàn thành tuần 8: phân quyền RBAC.', 40.00, 'Kiểm tra quyền sở hữu.', 'Không.', 'Tiếp tục tuần 9.', 'APPROVED', NOW() - INTERVAL 48 DAY, NOW() - INTERVAL 48 DAY, NOW() - INTERVAL 47 DAY),
(25, 5, 9,  'Hoàn thành tuần 9: tối ưu giao diện mobile.', 40.00, 'Responsive 375px.', 'Không.', 'Tiếp tục tuần 10.', 'APPROVED', NOW() - INTERVAL 41 DAY, NOW() - INTERVAL 41 DAY, NOW() - INTERVAL 40 DAY),
(26, 5, 10, 'Hoàn thành tuần 10: viết unit test PHPUnit.', 40.00, 'Kiểm thử tự động.', 'Không.', 'Tiếp tục tuần 11.', 'APPROVED', NOW() - INTERVAL 34 DAY, NOW() - INTERVAL 34 DAY, NOW() - INTERVAL 33 DAY),
(27, 5, 11, 'Hoàn thành tuần 11: sửa lỗi tích hợp.', 40.00, 'Rà soát chất lượng.', 'Không.', 'Hoàn thiện báo cáo.', 'APPROVED', NOW() - INTERVAL 27 DAY, NOW() - INTERVAL 27 DAY, NOW() - INTERVAL 26 DAY),
(28, 5, 12, 'Hoàn thành tuần 12: bàn giao mã nguồn và báo cáo cuối kỳ.', 40.00, 'Tổng kết toàn bộ quá trình.', 'Không.', 'Kết thúc thực tập.', 'APPROVED', NOW() - INTERVAL 20 DAY, NOW() - INTERVAL 20 DAY, NOW() - INTERVAL 19 DAY),

-- Assignment 6 (Semester C, Student 16 — 12/12 APPROVED = 100%; company score missing for Test 27)
(29, 6, 1,  'Hoàn thành tuần 1 tại FPT.', 40.00, 'Onboarding dự án.', 'Không.', 'Tuần 2.', 'APPROVED', NOW() - INTERVAL 97 DAY, NOW() - INTERVAL 97 DAY, NOW() - INTERVAL 96 DAY),
(30, 6, 2,  'Hoàn thành tuần 2: phân tích yêu cầu.', 40.00, 'Viết đặc tả.', 'Không.', 'Tuần 3.', 'APPROVED', NOW() - INTERVAL 90 DAY, NOW() - INTERVAL 90 DAY, NOW() - INTERVAL 89 DAY),
(31, 6, 3,  'Hoàn thành tuần 3: module tài khoản.', 40.00, 'Hash mật khẩu an toàn.', 'Không.', 'Tuần 4.', 'APPROVED', NOW() - INTERVAL 83 DAY, NOW() - INTERVAL 83 DAY, NOW() - INTERVAL 82 DAY),
(32, 6, 4,  'Hoàn thành tuần 4: phân quyền người dùng.', 40.00, 'Middleware RBAC.', 'Không.', 'Tuần 5.', 'APPROVED', NOW() - INTERVAL 76 DAY, NOW() - INTERVAL 76 DAY, NOW() - INTERVAL 75 DAY),
(33, 6, 5,  'Hoàn thành tuần 5: tối ưu chỉ mục SQL.', 40.00, 'Phân tích EXPLAIN.', 'Không.', 'Tuần 6.', 'APPROVED', NOW() - INTERVAL 69 DAY, NOW() - INTERVAL 69 DAY, NOW() - INTERVAL 68 DAY),
(34, 6, 6,  'Hoàn thành tuần 6: kiểm tra giữa kỳ.', 40.00, 'Hoàn tất mục tiêu giữa kỳ.', 'Không.', 'Tuần 7.', 'APPROVED', NOW() - INTERVAL 62 DAY, NOW() - INTERVAL 62 DAY, NOW() - INTERVAL 61 DAY),
(35, 6, 7,  'Hoàn thành tuần 7: API tìm kiếm.', 40.00, 'Phân trang & lọc.', 'Không.', 'Tuần 8.', 'APPROVED', NOW() - INTERVAL 55 DAY, NOW() - INTERVAL 55 DAY, NOW() - INTERVAL 54 DAY),
(36, 6, 8,  'Hoàn thành tuần 8: bảo mật CSRF/XSS.', 40.00, 'Escape đầu ra chuẩn.', 'Không.', 'Tuần 9.', 'APPROVED', NOW() - INTERVAL 48 DAY, NOW() - INTERVAL 48 DAY, NOW() - INTERVAL 47 DAY),
(37, 6, 9,  'Hoàn thành tuần 9: kiểm thử biên.', 40.00, 'Kiểm thử hộp đen.', 'Không.', 'Tuần 10.', 'APPROVED', NOW() - INTERVAL 41 DAY, NOW() - INTERVAL 41 DAY, NOW() - INTERVAL 40 DAY),
(38, 6, 10, 'Hoàn thành tuần 10: tài liệu API.', 40.00, 'Viết tài liệu rõ ràng.', 'Không.', 'Tuần 11.', 'APPROVED', NOW() - INTERVAL 34 DAY, NOW() - INTERVAL 34 DAY, NOW() - INTERVAL 33 DAY),
(39, 6, 11, 'Hoàn thành tuần 11: tinh chỉnh hiệu năng.', 40.00, 'Giảm truy vấn dư thừa.', 'Không.', 'Tuần 12.', 'APPROVED', NOW() - INTERVAL 27 DAY, NOW() - INTERVAL 27 DAY, NOW() - INTERVAL 26 DAY),
(40, 6, 12, 'Hoàn thành tuần 12: bàn giao và tổng kết.', 40.00, 'Đạt đủ chỉ tiêu thực tập.', 'Không.', 'Kết thúc.', 'APPROVED', NOW() - INTERVAL 20 DAY, NOW() - INTERVAL 20 DAY, NOW() - INTERVAL 19 DAY),

-- Assignment 7 (Semester C, Student 19 — ONLY 8/12 APPROVED = 66.67% < 80% -> FAILED despite score 90.00!)
(41, 7, 1, 'Hoàn thành tuần 1 thực tập từ xa tại GlobalTech.', 36.00, 'Làm quen đội nhóm quốc tế.', 'Lệch múi giờ nhẹ.', 'Tuần 2.', 'APPROVED', NOW() - INTERVAL 97 DAY, NOW() - INTERVAL 97 DAY, NOW() - INTERVAL 96 DAY),
(42, 7, 2, 'Hoàn thành tuần 2: tổng hợp dữ liệu bán hàng.', 38.00, 'Chuẩn hóa báo cáo Excel.', 'Không.', 'Tuần 3.', 'APPROVED', NOW() - INTERVAL 90 DAY, NOW() - INTERVAL 90 DAY, NOW() - INTERVAL 89 DAY),
(43, 7, 3, 'Hoàn thành tuần 3: phân tích xu hướng quý.', 38.00, 'Kỹ năng trực quan hóa.', 'Không.', 'Tuần 4.', 'APPROVED', NOW() - INTERVAL 83 DAY, NOW() - INTERVAL 83 DAY, NOW() - INTERVAL 82 DAY),
(44, 7, 4, 'Hoàn thành tuần 4: xây dựng chỉ số KPI.', 40.00, 'Định nghĩa thước đo kinh doanh.', 'Không.', 'Tuần 5.', 'APPROVED', NOW() - INTERVAL 76 DAY, NOW() - INTERVAL 76 DAY, NOW() - INTERVAL 75 DAY),
(45, 7, 5, 'Hoàn thành tuần 5: đối chiếu dữ liệu thị trường.', 36.00, 'Kiểm chứng độ tin cậy số liệu.', 'Không.', 'Tuần 6.', 'APPROVED', NOW() - INTERVAL 69 DAY, NOW() - INTERVAL 69 DAY, NOW() - INTERVAL 68 DAY),
(46, 7, 6, 'Hoàn thành tuần 6: trình bày báo cáo giữa kỳ.', 40.00, 'Thuyết trình tiếng Anh.', 'Không.', 'Tuần 7.', 'APPROVED', NOW() - INTERVAL 62 DAY, NOW() - INTERVAL 62 DAY, NOW() - INTERVAL 61 DAY),
(47, 7, 7, 'Hoàn thành tuần 7: phân tích phân khúc khách hàng.', 38.00, 'Phân cụm dữ liệu cơ bản.', 'Không.', 'Tuần 8.', 'APPROVED', NOW() - INTERVAL 55 DAY, NOW() - INTERVAL 55 DAY, NOW() - INTERVAL 54 DAY),
(48, 7, 8, 'Hoàn thành tuần 8: dự báo nhu cầu khu vực.', 38.00, 'Hoàn thiện mô hình dự báo.', 'Không.', 'Các tuần cuối quên nộp nhật ký.', 'APPROVED', NOW() - INTERVAL 48 DAY, NOW() - INTERVAL 48 DAY, NOW() - INTERVAL 47 DAY);

-- ---------------------------------------------------------------
-- 14. Journal feedback (including NEEDS_REVISION > 7 days ago on journal #10)
-- ---------------------------------------------------------------

INSERT INTO journal_feedback (feedback_id, journal_id, reviewer_id, feedback_text, decision, created_at) VALUES
(1, 1, 2, 'Báo cáo tuần đầu rõ ràng, bám sát mục tiêu onboarding.', 'APPROVED', NOW() - INTERVAL 34 DAY),
(2, 2, 2, 'Tốt, tiếp tục duy trì thói quen viết test sớm.', 'APPROVED', NOW() - INTERVAL 27 DAY),
(3, 3, 2, 'Cấu trúc Service tách lớp hợp lý.', 'APPROVED', NOW() - INTERVAL 20 DAY),
(4, 4, 2, 'Đã kiểm tra phần xử lý CSRF và thoát ký tự an toàn, đạt yêu cầu.', 'APPROVED', NOW() - INTERVAL 13 DAY),
(5, 7, 3, 'Tiến độ tuần 1 tốt.', 'APPROVED', NOW() - INTERVAL 34 DAY),
(6, 8, 3, 'Giao diện responsive gọn gàng.', 'APPROVED', NOW() - INTERVAL 27 DAY),
(7, 9, 3, 'Nội dung đạt yêu cầu nhưng lưu ý nộp đúng hạn ở các tuần tới.', 'APPROVED', NOW() - INTERVAL 15 DAY),
-- Feedback created 10 days ago (> 7 revision_due_days) -> triggers OverdueRevisionRule for Student 10!
(8, 10, 3, 'Cần bổ sung chi tiết các trường hợp kiểm thử form và mô tả cách xử lý lỗi 409.', 'NEEDS_REVISION', NOW() - INTERVAL 10 DAY),
(9, 12, 3, 'Tuần 1 hoàn thành đúng tiến độ.', 'APPROVED', NOW() - INTERVAL 34 DAY),
(10, 13, 3, 'Truy vấn SQL rõ ràng.', 'APPROVED', NOW() - INTERVAL 27 DAY),
(11, 15, 4, 'Khởi đầu tốt tại VNG.', 'APPROVED', NOW() - INTERVAL 34 DAY),
(12, 16, 4, 'Phần làm sạch dữ liệu tốt, tiếp tục cập nhật tuần 3 đúng hạn.', 'APPROVED', NOW() - INTERVAL 27 DAY);

-- ---------------------------------------------------------------
-- 15. Evaluations for Semester C (spec 12.1 — final_grades intentionally empty for Demo Steps 8-9)
--     - asn 5: Company 82.00 + Lecturer 90.00 (both SUBMITTED) -> 85.20 PASSED
--     - asn 6: Company DRAFT (missing) + Lecturer 85.00 SUBMITTED -> PENDING + overdue alert
--     - asn 7: Company 90.00 + Lecturer 90.00 (both SUBMITTED), journal_rate 66.67% -> FAILED (BR-16)
-- ---------------------------------------------------------------

INSERT INTO company_evaluations (evaluation_id, assignment_id, evaluator_id, score, comment, status, submitted_at, updated_at) VALUES
(1, 5, 5, 82.00, 'Sinh viên chủ động, hoàn thành tốt các API và phối hợp nhịp nhàng với nhóm.', 'SUBMITTED', NOW() - INTERVAL 10 DAY, NOW() - INTERVAL 10 DAY),
(2, 6, 5, NULL,  'Đang tổng hợp nhận xét từ trưởng nhóm kỹ thuật.', 'DRAFT', NULL, NOW() - INTERVAL 12 DAY),
(3, 7, 8, 90.00, 'Excellent analytical thinking and clear English presentations throughout the internship.', 'SUBMITTED', NOW() - INTERVAL 10 DAY, NOW() - INTERVAL 10 DAY);

INSERT INTO lecturer_evaluations (evaluation_id, assignment_id, evaluator_id, score, comment, status, submitted_at, updated_at) VALUES
(1, 5, 2, 90.00, 'Báo cáo chặt chẽ, nhật ký đầy đủ 12/12 tuần, nắm vững kiến thức chuyên môn.', 'SUBMITTED', NOW() - INTERVAL 9 DAY, NOW() - INTERVAL 9 DAY),
(2, 6, 3, 85.00, 'Hoàn thành tốt các mục tiêu thực tập và nộp đủ nhật ký đúng hạn.', 'SUBMITTED', NOW() - INTERVAL 10 DAY, NOW() - INTERVAL 10 DAY),
(3, 7, 4, 90.00, 'Chất lượng chuyên môn báo cáo rất tốt nhưng sinh viên bỏ nộp nhật ký 4 tuần cuối.', 'SUBMITTED', NOW() - INTERVAL 9 DAY, NOW() - INTERVAL 9 DAY);

-- ---------------------------------------------------------------
-- 16. Sample in-app notifications (dedupe_key = NULL so compliance reminders stay fresh)
-- ---------------------------------------------------------------

INSERT INTO notifications (
    notification_id, user_id, title, message, notification_type, related_url, dedupe_key, is_read, created_at
) VALUES
(1, 13, 'Đơn đăng ký thực tập đã được duyệt',
    'Đơn đăng ký vị trí "Thực tập sinh QA & Kiểm thử phần mềm" tại Công ty TNHH Phần mềm FPT (Kỳ A — Đang mở đăng ký) của bạn đã được duyệt. Vui lòng theo dõi thông tin phân công người hướng dẫn.',
    'APPLICATION', '/applications/1', NULL, FALSE, NOW() - INTERVAL 4 DAY),
(2, 14, 'Vị trí thực tập đã đủ chỉ tiêu',
    'Vị trí "Thực tập sinh QA & Kiểm thử phần mềm" tại Công ty TNHH Phần mềm FPT (Kỳ A — Đang mở đăng ký) hiện đã đủ chỉ tiêu. Đơn của bạn vẫn ở trạng thái chờ duyệt (PENDING); bạn nên rút đơn để chọn vị trí khác hoặc chờ nếu có chỗ trống trở lại.',
    'APPLICATION', '/applications/2', NULL, FALSE, NOW() - INTERVAL 4 DAY),
(3, 10, 'Đề xuất doanh nghiệp cần bổ sung thông tin',
    'Đề xuất công ty "Công ty Cổ phần FinData Việt Nam" cho vị trí "Thực tập sinh Kỹ thuật Phần mềm" (Kỳ A — Đang mở đăng ký) của bạn cần bổ sung thông tin. Yêu cầu từ quản trị viên: Vui lòng bổ sung mã số thuế dự kiến và mô tả rõ thời lượng làm việc mỗi tuần.',
    'PROPOSAL', '/proposals/2', NULL, FALSE, NOW() - INTERVAL 4 DAY),
(4, 10, 'Nhật ký tuần 4 cần chỉnh sửa',
    'Giảng viên ThS. Lê Thị Thu Hương yêu cầu chỉnh sửa nhật ký tuần 4 của bạn. Nhận xét: Cần bổ sung chi tiết các trường hợp kiểm thử form và mô tả cách xử lý lỗi 409.',
    'JOURNAL', '/journals/10', NULL, FALSE, NOW() - INTERVAL 10 DAY),
(5, 9, 'Nhật ký tuần 4 đã được duyệt',
    'Giảng viên TS. Trần Hoàng Nam đã duyệt nhật ký tuần 4 của bạn. Nhận xét: Đã kiểm tra phần xử lý CSRF và thoát ký tự an toàn, đạt yêu cầu.',
    'JOURNAL', '/journals/4', NULL, TRUE, NOW() - INTERVAL 13 DAY),
(6, 1, 'Chào mừng kỳ thực tập mới',
    'Hệ thống đã sẵn sàng dữ liệu mẫu cho Kỳ A (đang mở đăng ký), Kỳ B (đang thực tập tuần 7) và Kỳ C (chờ tính và công bố điểm).',
    'ANNOUNCEMENT', NULL, NULL, FALSE, NOW() - INTERVAL 1 DAY),
(7, 2, 'Phân công hướng dẫn sinh viên thực tập mới',
    'Bạn được phân công làm giảng viên hướng dẫn cho sinh viên Nguyễn Văn An (22070001) tại Công ty TNHH Phần mềm FPT — vị trí "Thực tập sinh Kỹ sư Phần mềm (Kỳ B)".',
    'ASSIGNMENT', '/assignments/1', NULL, TRUE, NOW() - INTERVAL 45 DAY),
(8, 5, 'Phân công hướng dẫn thực tập sinh mới',
    'Bạn được phân công hướng dẫn sinh viên Nguyễn Văn An (22070001) cho vị trí "Thực tập sinh Kỹ sư Phần mềm (Kỳ B)" tại Công ty TNHH Phần mềm FPT.',
    'ASSIGNMENT', '/assignments/1', NULL, TRUE, NOW() - INTERVAL 45 DAY);
