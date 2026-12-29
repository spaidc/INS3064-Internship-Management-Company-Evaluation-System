# Thiết kế giao diện & Wireframes — Monochrome Engineering × VNU-IS Portal (M4)

Tài liệu mô tả hệ thống design tokens (`public/assets/css/tokens.css`), badge trạng thái tối giản kiểu **Neutral Halo-Dot**, hệ thống chuyển động (motion), bộ **16 hình ảnh sáng đồng bộ (PNG 3D tách nền trong suốt + SVG isometric kính Cobalt + ảnh kiến trúc editorial)** trong `public/assets/images/`, và danh mục 6 wireframe theo mục 9.3 của `Expanded_Internship_Management_Project_Spec.md`.

> **100% tài nguyên cục bộ:** Toàn bộ CSS, icon SVG inline và hình ảnh đều được lưu nội bộ trong repo — **không dùng bất kỳ CDN nào**.

---

## 1. Bảng màu & độ tương phản (WCAG AA >= 4.5:1)

| Vai trò | Biến CSS | Mã màu | Cặp chữ / nền | Tỷ lệ tương phản |
| --- | --- | --- | --- | --- |
| Primary (Charcoal) | `--color-primary` | `#18181B` | `#FFFFFF` trên `#18181B` | **17.72:1** (AAA) |
| Primary hover | `--color-primary-hover` | `#27272A` | `#FFFFFF` trên `#27272A` | **14.89:1** (AAA) |
| Accent (Cobalt) | `--color-accent` | `#2563EB` | `#FFFFFF` trên `#2563EB` | **5.17:1** (AA) |
| Nền trang | `--color-bg` | `#FAFAFA` | `#18181B` trên `#FAFAFA` | **16.97:1** (AAA) |
| Bề mặt thẻ | `--color-surface` | `#FFFFFF` | `#18181B` trên `#FFFFFF` | **17.72:1** (AAA) |
| Văn bản phụ | `--color-text-muted` | `#52525B` | `#52525B` trên `#FAFAFA` | **7.41:1** (AAA) |
| Chữ sidebar tối | `--color-sidebar-text` | `#E4E4E7` | `#E4E4E7` trên `#18181B` | **13.96:1** (AAA) |
| Banner lỗi | `--status-rejected-text` | `#991B1B` | `#991B1B` trên `#FEF2F2` | **7.60:1** (AAA) |
| Banner thông tin | `--color-accent-hover` | `#1D4ED8` | `#1D4ED8` trên `#EFF6FF` | **6.16:1** (AA) |

## 2. Badge trạng thái — Neutral Halo-Dot (không dùng viền màu kẹo)

Theo phản hồi thẩm mỹ ở `M4-01`, badge trạng thái dùng **nền trắng trung tính (`#FFFFFF` / kính mờ trên ảnh), viền mảnh `#E4E4E7`, bóng đổ rất nhẹ**, kết hợp **chấm tròn màu có quầng sáng (halo ring)** và **nhãn tiếng Việt rõ nghĩa** (gắn `title` mã spec khi cần).

| Nhóm màu (spec 9.3) | Dot / Ring / Text trên `#FFFFFF` | Ví dụ nhãn tiếng Việt (mã spec 5.3) | Tương phản chữ |
| --- | --- | --- | --- |
| Xám (`draft`) | `#71717A` / `18%` / `#52525B` | Nháp (`DRAFT`), Đã đóng (`CLOSED`), Đã rút (`WITHDRAWN`), Đã hủy (`CANCELLED`) | **7.73:1** |
| Vàng (`pending`) | `#EAB308` / `22%` / `#854D0E` | Chờ duyệt (`PENDING`), Đã nộp (`SUBMITTED`), Đang làm (`IN_PROGRESS`) | **6.85:1** |
| Cam (`revision`) | `#F97316` / `20%` / `#9A3412` | Cần chỉnh sửa (`NEEDS_REVISION`), Cần bổ sung (`NEEDS_INFO`), Chưa hoàn thành (`INCOMPLETE`) | **7.31:1** |
| Xanh lá (`approved`) | `#16A34A` / `18%` / `#166534` | Đang mở (`OPEN`), Đang hoạt động (`ACTIVE`), Đã duyệt (`APPROVED`), Đạt (`PASSED`) | **7.13:1** |
| Đỏ (`rejected`) | `#DC2626` / `18%` / `#991B1B` | Có nguy cơ, Quá hạn, Hết chỗ, Từ chối (`REJECTED`), Bị khóa (`LOCKED`), Không đạt (`FAILED`) | **8.31:1** |

## 3. Bộ hình ảnh sáng đồng bộ (`public/assets/images/`)

Toàn bộ thẻ KPI, thẻ phân hệ, banner và bìa vị trí dùng **nền trắng / xanh băng sáng** (`#FFFFFF` / `#F5F9FF`) — chỉ giữ sidebar và header bảng màu than `#18181B` để tạo độ tương phản chuẩn Monochrome Engineering.

| File | Loại | Mục đích sử dụng |
| --- | --- | --- |
| `login-cinema.jpg` | Ảnh kiến trúc | Khung kính vòm & bầu trời Cobalt bên trái trang Đăng nhập (`01-login.html`) |
| `avatar-coordinator.jpg` | Avatar 3D | Ảnh đại diện 3D trên Topbar & Hero (`02-dashboard.html`) |
| `hero-role-admin.svg` | SVG isometric sáng | Nền ô 1 cho vai trò **Admin** — Trung tâm điều phối (`02-dashboard.html`) |
| `hero-campus.jpg` | Ảnh kiến trúc tan trắng | Nền ô 1 cho vai trò **Sinh viên** & thẻ QA (`02`, `03`) |
| `hero-role-lecturer.svg` | SVG isometric sáng | Nền ô 1 cho vai trò **Giảng viên** — Phòng duyệt rubric & nhật ký (`02`) |
| `hero-role-company.svg` | SVG isometric sáng | Nền ô 1 cho vai trò **Doanh nghiệp** — Tháp trụ sở đối tác (`02`) |
| `obj-3d-clipboard.png` | PNG 3D nền trong suốt | Icon 3D tách nền thả nổi trên thẻ trắng Đơn & Phân công (`02`) |
| `obj-3d-briefcase.png` | PNG 3D nền trong suốt | Icon 3D tách nền thả nổi trên thẻ trắng Vị trí thực tập (`02`) |
| `obj-3d-alert.png` | PNG 3D nền trong suốt | Icon 3D tách nền thả nổi trên thẻ trắng SV có nguy cơ (`02`) |
| `obj-iso-journal.svg` | SVG isometric trong suốt | Đồ họa kính Cobalt xếp lớp cho thẻ trắng Nhật ký tuần (`02`) |
| `obj-iso-grades.svg` | SVG isometric trong suốt | Đồ họa cột điểm & vòng tiến độ Cobalt cho thẻ trắng Bảng điểm (`02`) |
| `banner-positions-light.svg` | SVG isometric sáng | Banner sáng đầu trang Danh sách vị trí (`03-position-list.html`) |
| `cover-backend-light.svg` | SVG isometric sáng | Ảnh bìa kính Cobalt stack server cho vị trí Backend PHP (`03`) |
| `cover-data-light.svg` | SVG isometric sáng | Ảnh bìa cột dữ liệu kính Cobalt cho vị trí Phân tích dữ liệu (`03`) |
| `cover-isometric-light.jpg` | Ảnh 3D sáng | Ảnh bìa mặt phẳng kính sáng isometric cho vị trí UI/UX Design (`03`) |
| `empty-state.png` | PNG minh họa | Minh họa isometric line-art cho trạng thái danh sách Trống (`02`, `03`) |

## 4. Hệ thống chuyển động (Motion)

Khai báo trong `public/assets/css/tokens.css`: `--ease-out-expo`, `--ease-spring`, `@keyframes` (`fadeInUp`, `fadeIn`, `floatSlow`, `shimmer`, `pulseDot`, `spin`, `drawRing`, `growBar`), hiệu ứng phóng nhẹ ảnh bìa khi hover, nút pill phản hồi nhấn nhẹ (`scale(0.97)`) và hỗ trợ `prefers-reduced-motion: reduce`.

## 5. Danh mục wireframes

| # | Màn hình | File | Task | Trạng thái |
| --- | --- | --- | --- | --- |
| 1 | Đăng nhập (Cinematic Glass × Monochrome) | [`01-login.html`](./01-login.html) | `M4-01` | Đã hoàn thành |
| 2 | Tổng quan (3D Bento × VNU-IS Portal) | [`02-dashboard.html`](./02-dashboard.html) | `M4-01` | Đã hoàn thành |
| 3 | Danh sách vị trí (Visual Card Grid ↔ DataTable) | [`03-position-list.html`](./03-position-list.html) | `M4-01` | Đã hoàn thành |
| 4 | Chi tiết đơn đăng ký (Split-Pane + Stepper + BR Checks) | [`04-application-detail.html`](./04-application-detail.html) | `M4-02` | Đã hoàn thành |
| 5 | Dòng thời gian nhật ký (12 tuần + Lịch sử phản hồi) | [`05-journal-timeline.html`](./05-journal-timeline.html) | `M4-02` | Đã hoàn thành |
| 6 | Bảng điểm cuối kỳ (Admin + Kết quả SV + Modal BR-17) | [`06-grade-board.html`](./06-grade-board.html) | `M4-02` | Đã hoàn thành |
