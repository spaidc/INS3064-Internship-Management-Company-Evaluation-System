# DANH SÁCH ĐỀ TÀI GỢI Ý – MULTIMEDIA DESIGN AND WEB DEVELOPMENT

## Trường Quốc tế – VNUIS – Đại học Quốc gia Hà Nội (2026)

---

## YÊU CẦU CHUNG VÀ TIÊU CHÍ ĐÁNH GIÁ

### Quy định nhóm & quy mô đề tài

| Tiêu chí | Yêu cầu tối thiểu |
| --- | --- |
| **Số lượng thành viên** | Tối đa **03 người/nhóm** |
| **Số bảng mỗi người** | Tối thiểu **03 bảng** do mỗi thành viên phụ trách |
| **Chức năng CRUD** | Mỗi bảng phải có đầy đủ Create – Read – Update – Delete |
| **Liên kết dữ liệu** | Các bảng phải có **quan hệ logic** với nhau (1-N, N-N, v.v.) |
| **Cơ sở dữ liệu** | Tự thiết kế, chuẩn hóa đúng chuẩn 3NF, có ERD nộp kèm |

> **Ví dụ phân công nhóm 3 người:** Mỗi người thiết kế và chịu trách nhiệm hoàn thiện ít nhất 3 bảng và toàn bộ CRUD tương ứng. Các bảng của 3 người phải liên kết với nhau thành một hệ thống nghiệp vụ hoàn chỉnh (tối thiểu 9 bảng, khuyến khích 10–15 bảng).

---

### Yêu cầu kỹ thuật bắt buộc

- **Backend tối thiểu:** PHP thuần → Web Application PHP + HTML + CSS + JS  
- **Giao diện:** Cơ bản nhưng phải rõ ràng, sạch đẹp, responsive  
- **Phân quyền:** Có ít nhất 2 vai trò người dùng (Admin và User/Sinh viên/Giảng viên...)  
- **Validation:** Kiểm tra dữ liệu đầu vào ở cả frontend (JS) và backend (PHP)  
- **Database:** MySQL / MariaDB, có file `.sql` export nộp kèm  

---

### Thang điểm & điểm cộng

| Mức độ | Mô tả kỹ thuật | Điểm cơ sở |
| --- | --- | --- |
| **Cơ bản** | PHP thuần, không dùng framework, MVC thủ công, HTML/CSS/JS cơ bản | Đủ điều kiện |
| **Trung bình** | Áp dụng mô hình **MVC** rõ ràng (tách Model/View/Controller), dùng PDO/MySQLi | +5–10% |
| **Khá** | Dùng **Singleton Pattern** cho kết nối DB, **Factory/Repository Pattern** cho Model | +10–15% |
| **Tốt** | Tích hợp **AJAX** cho thao tác CRUD không reload trang, cải thiện UX rõ rệt | +15–20% |
| **Xuất sắc** | Kết hợp nhiều pattern (MVC + Singleton + Observer/Strategy), REST API nội bộ, frontend dùng fetch/axios gọi API | +20–30% |

### TOPIC: 9. Hệ thống Quản lý Thực tập & Đánh giá Doanh nghiệp (Internship Manager)

- **Bối cảnh:** Sinh viên ISchool đi thực tập tại các công ty trong và ngoài nước; cần quản lý hồ sơ, tiến độ, nhận xét doanh nghiệp, kết nối với GVHD.
- **Mục tiêu Web:** Theo dõi toàn bộ vòng đời một kỳ thực tập, từ đăng ký, phê duyệt đến đánh giá cuối kỳ.
- **Yêu cầu chức năng (Backend Focus):**
  - **Matching & Approval:** Sinh viên chọn doanh nghiệp hoặc đề xuất mới; backend kiểm tra đúng ngành và không vượt quota doanh nghiệp.
  - **Dual Evaluation:** Doanh nghiệp chấm điểm; GV chấm điểm; backend hợp nhất theo trọng số cấu hình (ví dụ: DN 60%, GV 40%).
  - **Compliance Check:** Nhắc nộp nhật ký hàng tuần; cảnh báo SV lâu không cập nhật; báo cáo danh sách nguy cơ không đủ điều kiện.

**Gợi ý bảng CSDL (≥ 9 bảng):**

| Bảng | Mô tả | Người phụ trách |
| --- | --- | --- |
| `users` | Tài khoản hệ thống | Thành viên 1 |
| `companies` | Danh sách doanh nghiệp đối tác | Thành viên 1 |
| `internship_positions` | Vị trí thực tập tại doanh nghiệp | Thành viên 1 |
| `internship_registrations` | SV đăng ký vị trí thực tập | Thành viên 2 |
| `internship_assignments` | Phân công GVHD hướng dẫn | Thành viên 2 |
| `weekly_journals` | Nhật ký thực tập hàng tuần | Thành viên 2 |
| `company_evaluations` | Đánh giá từ phía doanh nghiệp | Thành viên 3 |
| `lecturer_evaluations` | Đánh giá từ phía giảng viên | Thành viên 3 |
| `final_grades` | Điểm tổng hợp kỳ thực tập | Thành viên 3 |

---

## BẢNG TÓM TẮT ĐIỂM THƯỞNG THEO MÔ HÌNH KỸ THUẬT

| Tính năng nâng cao | Điểm cộng | Ghi chú |
| --- | --- | --- |
| Mô hình MVC rõ ràng | +5–10% | Tách thư mục Model/View/Controller |
| Singleton Pattern (DB Connection) | +5% | Chỉ tạo 1 instance kết nối DB |
| Repository/DAO Pattern | +5–10% | Tách logic truy vấn DB khỏi Controller |
| AJAX CRUD (không reload trang) | +10–15% | Dùng fetch/XMLHttpRequest |
| REST API + fetch/axios frontend | +15–20% | Backend trả JSON, frontend gọi API |
| Phân quyền RBAC nhiều tầng | +5–10% | Middleware kiểm tra quyền |
| Export PDF/Excel | +5% | Xuất báo cáo dữ liệu |
| Gửi email thông báo | +5% | PHPMailer hoặc SMTP thuần |
| Responsive UI (Bootstrap/Tailwind) | +5% | Giao diện đẹp trên mobile |
| Tự đề xuất đề tài (được GV duyệt) | Tùy theo độ phức tạp | Phải có văn bản GV phê duyệt |
