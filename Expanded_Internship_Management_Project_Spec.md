# Internship Management & Company Evaluation System

> **Phiên bản 2.2 — 22/12/2026.** So với bản 2.1 (đã cập nhật theo `SPEC_AUDIT.md`), bản này thêm việc sinh viên đề xuất giảng viên hướng dẫn và sửa bảy điểm hở về nghiệp vụ: hạn nhận nhật ký, thời điểm tính điểm, cảnh báo sau khi kết thúc thực tập, đăng ký thay ngoài hạn, dữ liệu khi duyệt đề xuất, nhắc chấm điểm và số đề xuất của mỗi sinh viên. Thuyết trình dự kiến: khoảng **18/01/2027**.

## 1. Định hướng phát triển đề tài

### 1.1. Giữ nguyên ý tưởng gốc

Dự án vẫn là **hệ thống quản lý toàn bộ vòng đời kỳ thực tập của sinh viên IS**, từ lúc mở kỳ thực tập, quản lý doanh nghiệp và vị trí tuyển thực tập, sinh viên đăng ký hoặc đề xuất doanh nghiệp mới, xét duyệt và phân công người hướng dẫn, theo dõi tiến độ qua nhật ký hằng tuần, đến đánh giá cuối kỳ từ doanh nghiệp và giảng viên.

Điểm cần nâng cấp không phải là thêm thật nhiều chức năng rời rạc, mà là làm rõ các **quy tắc nghiệp vụ** và làm cho hệ thống có thể giải thích được vì sao một hồ sơ được duyệt, vì sao một sinh viên có nguy cơ không đạt, và điểm cuối kỳ được tính như thế nào.

### 1.2. Tên đề tài

**Internship Management & Company Evaluation System**  
Hệ thống Quản lý Thực tập & Đánh giá Doanh nghiệp.

Giữ đúng tên đề tài số 9 trong đề thi, không đổi tên.

### 1.3. Vấn đề thực tế cần giải quyết

Nếu quản lý bằng biểu mẫu, email và bảng tính riêng lẻ, nhà trường có thể gặp những vấn đề như:

- Thông tin sinh viên, công ty, vị trí thực tập và người hướng dẫn nằm ở nhiều nơi, khó kiểm tra tính nhất quán.
- Sinh viên đăng ký vị trí đã đủ chỉ tiêu hoặc vị trí không phù hợp với ngành học.
- Việc đề xuất doanh nghiệp mới không có quy trình xét duyệt rõ ràng.
- Giảng viên khó biết ai chưa nộp nhật ký, ai đã lâu không cập nhật và ai đang có nguy cơ không hoàn thành kỳ thực tập.
- Đánh giá của doanh nghiệp và giảng viên được lưu riêng, cách tính điểm cuối kỳ không minh bạch hoặc khó thay đổi theo từng kỳ.
- Điều phối viên khó tổng hợp số liệu về số sinh viên đã được bố trí, vị trí còn trống, hồ sơ chờ duyệt và kết quả cuối kỳ.

Hệ thống giải quyết các vấn đề trên bằng một nguồn dữ liệu tập trung, quy trình xét duyệt có trạng thái, quy tắc nghiệp vụ chạy ở backend và dashboard tổng hợp.

### 1.4. Phạm vi

Xây dựng một ứng dụng web học thuật có dữ liệu mẫu nhưng quy trình nghiệp vụ thực tế. Không tích hợp hệ thống thật của trường, chữ ký số hoặc nền tảng tuyển dụng bên ngoài.

**Phạm vi cốt lõi:** quản lý tài khoản và kỳ thực tập; quản lý công ty và vị trí; đăng ký/đề xuất công ty; phân công; mốc tiến độ và nhật ký; nhắc việc và cảnh báo; đánh giá hai phía; tính điểm cuối kỳ; báo cáo tổng hợp; REST API nội bộ và CRUD bằng `fetch`.

**Không làm:** tự động ghép sinh viên với công ty, AI, chat thời gian thực, ứng dụng di động riêng, tích hợp HRM bên ngoài, chấm công GPS, gửi SMS trả phí.

### 1.5. Các điểm đã chốt

| # | Vấn đề | Quyết định |
| --- | --- | --- |
| 1 | Quy mô nhóm | 4 thành viên. Đề thi ghi tối đa 3 nhưng cả 12 nhóm trong lớp đều có 4 người |
| 2 | Ý nghĩa của "Matching" | Hệ thống **kiểm tra** ngành của sinh viên có đáp ứng yêu cầu của doanh nghiệp hay không. Hệ thống **không tự phân công** công ty |
| 3 | Cách sinh viên có chỗ thực tập | Sinh viên tự tìm, hoặc cán bộ nhà trường hỗ trợ kết nối với công ty đối tác |
| 4 | Tiêu chí chấm điểm | Mỗi giảng viên và doanh nghiệp có rubric riêng, nên hệ thống **chỉ lưu điểm tổng (0–100) và nhận xét**, không quản lý rubric |
| 5 | REST API, AJAX, Singleton, Repository, Observer, Strategy | Làm ngay từ module đầu tiên, không để cuối |
| 6 | Số đơn của một sinh viên | Tối đa một đơn đang chờ hoặc đã duyệt trong mỗi kỳ; được rút đơn đang chờ |
| 7 | Thời điểm giữ chỗ | Khi đơn được **duyệt**, không phải khi gửi đơn |
| 8 | Kế hoạch thực tập | Bỏ bảng `internship_plans`; mục tiêu và milestone gắn thẳng vào assignment |
| 9 | Vai trò người dùng | Bốn vai trò cố định, lưu ở cột `users.role` (`VARCHAR` + `CHECK`). Không có bảng `roles`; mỗi tài khoản có đúng một vai trò |
| 10 | Chọn giảng viên hướng dẫn | Sinh viên **được đề xuất** một giảng viên, không bắt buộc. Admin quyết định cuối cùng; chọn người khác thì phải ghi lý do |

---

## 2. Vai trò người dùng và quyền hạn

Hệ thống có bốn vai trò, dùng chung bảng `users` và phân quyền theo cột `users.role`. Mỗi tài khoản có đúng một vai trò.

| Vai trò | Trách nhiệm chính | Chức năng điển hình |
| --- | --- | --- |
| **Admin / Internship Coordinator** | Quản trị dữ liệu và quy trình; là cán bộ nhà trường hỗ trợ sinh viên tìm chỗ thực tập | Quản lý tài khoản, chương trình học, kỳ thực tập, công ty, chỉ tiêu, vị trí; duyệt đề xuất công ty; **đăng ký thay sinh viên** vào công ty đối tác; duyệt đơn; phân công, có xem giảng viên mà sinh viên đề xuất; cấu hình trọng số và ngưỡng cảnh báo; công bố điểm; xem báo cáo |
| **Student** | Đăng ký và ghi nhận quá trình thực tập | Xem vị trí phù hợp; đăng ký hoặc rút đơn; đề xuất doanh nghiệp hoặc rút đề xuất; đề xuất giảng viên hướng dẫn; xem trạng thái hồ sơ và phân công; cập nhật mục tiêu, milestone; nộp nhật ký tuần; nhận phản hồi; xem kết quả cuối kỳ |
| **Lecturer / Academic Supervisor** | Theo dõi và đánh giá sinh viên được phân công | Xem danh sách sinh viên phụ trách; xem milestone và nhật ký; phản hồi nhật ký; chấm điểm cuối kỳ; theo dõi sinh viên có nguy cơ không đạt |
| **Company Supervisor** | Đánh giá quá trình làm việc tại doanh nghiệp | Xem các sinh viên được giao hướng dẫn tại công ty và thông tin thực tập cần thiết; chấm điểm cuối kỳ phía doanh nghiệp |

### Quy tắc phân quyền

- Người dùng chỉ được xem và sửa dữ liệu thuộc phạm vi quyền của mình.
- Sinh viên chỉ được chỉnh sửa nhật ký ở trạng thái `DRAFT` hoặc `NEEDS_REVISION`, và khi chưa tính điểm cuối kỳ.
- Giảng viên chỉ được xem/đánh giá sinh viên được phân công cho mình. Được sinh viên đề xuất thì chưa có quyền xem hồ sơ.
- Company Supervisor chỉ được xem sinh viên thuộc công ty mình và được phân công hướng dẫn.
- Phiếu điểm đã `SUBMITTED` bị khóa. Admin chỉ được mở lại khi điểm cuối kỳ chưa công bố.
- Điểm cuối kỳ đã công bố bị khóa. Nếu cần sửa, Admin nhập điểm điều chỉnh kèm lý do; điểm hệ thống đã tính vẫn được giữ nguyên.
- Kiểm tra quyền theo ba tầng ở backend, trên từng request: **đã đăng nhập → đúng vai trò → đúng quyền sở hữu bản ghi**. Ẩn nút trên giao diện không được coi là bảo vệ dữ liệu.

---

## 3. Luồng nghiệp vụ đầu-cuối

### Giai đoạn A — Chuẩn bị kỳ thực tập

1. Admin tạo kỳ thực tập, đặt ngày mở/đóng đăng ký, ngày bắt đầu/kết thúc, điểm đạt, trọng số đánh giá và ngưỡng cảnh báo.
2. Admin quản lý danh mục chương trình/ngành học, hồ sơ sinh viên, công ty đối tác và chỉ tiêu của từng công ty trong kỳ.
3. Admin tạo các vị trí thực tập, mô tả công việc, **các ngành học được chấp nhận**, số lượng tuyển và hạn đăng ký.
4. Hệ thống chỉ hiển thị vị trí đang mở trong kỳ phù hợp. Vị trí hết hạn hoặc đủ chỉ tiêu không nhận đơn mới.

### Giai đoạn B — Tìm chỗ thực tập

Hệ thống không tự ghép sinh viên với công ty. Có ba cách để sinh viên có chỗ:

| Cách | Người thực hiện | Diễn biến |
| --- | --- | --- |
| 1. Tự đăng ký | Student | Tìm vị trí của công ty đối tác và gửi đơn |
| 2. Đề xuất doanh nghiệp mới | Student | Tự tìm được công ty chưa có trong danh mục và gửi đề xuất để nhà trường duyệt |
| 3. Nhà trường hỗ trợ | Admin | Trao đổi với sinh viên rồi gửi đơn thay vào một công ty đối tác |

Cả ba cách đều đi qua **cùng một bộ kiểm tra ở backend**: ngành phù hợp, đủ điều kiện, còn trong hạn, còn chỉ tiêu, không trùng đơn. Chỉ có hai trường hợp riêng, và cả hai đều về thời hạn:

- Với đề xuất doanh nghiệp, hạn đăng ký tính theo lúc gửi đề xuất.
- Admin được đăng ký thay sau khi hết hạn nếu ghi lý do. Admin không được bỏ qua bất kỳ kiểm tra nào khác.

**Đăng ký vị trí**

1. Sinh viên lọc vị trí theo ngành học, công ty, địa điểm, hình thức làm việc và hạn đăng ký.
2. Sinh viên gửi đơn. Backend chạy bộ kiểm tra và trả về lý do cụ thể nếu từ chối.
3. Khi đơn còn chờ duyệt, sinh viên có thể rút đơn. Sau khi rút hoặc bị từ chối, sinh viên được đăng ký vị trí khác.
4. Admin duyệt/từ chối. Khi duyệt, backend kiểm tra lại chỉ tiêu và giữ chỗ. Sinh viên nhận thông báo.
5. Nếu lượt duyệt đó làm vị trí hoặc công ty hết chỗ, những sinh viên còn đơn chờ ở đó được báo ngay để rút đơn và chọn nơi khác. Đơn không bị tự động từ chối, vì chỗ có thể trống lại.
6. Sau ngày đóng đăng ký, sinh viên bị từ chối muộn hoặc bị hủy phân công không tự gửi đơn được nữa, nên Admin đăng ký thay kèm lý do. Khi được phân công lại, assignment mới có ngày bắt đầu và nhật ký riêng.

**Đề xuất doanh nghiệp**

1. Sinh viên gửi thông tin công ty, người liên hệ, **tên, mô tả và hình thức làm việc của vị trí thực tập**, lý do đề xuất. Mỗi sinh viên chỉ có một đề xuất đang mở trong một kỳ, và được rút khi chưa có kết quả.
2. Admin có thể yêu cầu bổ sung (`NEEDS_INFO`), từ chối, hoặc duyệt. Việc bổ sung không làm đổi thời điểm gửi đề xuất.
3. Khi duyệt, Admin nhập mã số thuế, số điện thoại công ty, số lượng tuyển, hạn đăng ký của vị trí (mặc định là ngày đóng đăng ký của kỳ) và chọn các ngành được chấp nhận, trong đó phải có ngành của sinh viên đề xuất. Nếu công ty thực ra đã có trong danh mục (trùng mã số thuế) thì chọn công ty đó.
4. Trong **một transaction**, hệ thống tạo công ty (nếu mới; email liên hệ lấy từ đề xuất), vị trí ở trạng thái `OPEN`, tài khoản người hướng dẫn (nếu người liên hệ chưa có tài khoản ở công ty đó) và đơn đăng ký đã duyệt cho chính sinh viên đề xuất. Nhờ vậy sinh viên không bị người khác lấy mất chỗ mình tìm được.
5. Nếu một đơn khác của sinh viên được duyệt trước, đề xuất đang mở của sinh viên đó tự chuyển sang `WITHDRAWN`.

**Lưu ý thiết kế:** `company_proposals` tách khỏi `companies`. Đề xuất là một yêu cầu cần thẩm định; công ty là dữ liệu danh mục đã được nhà trường chấp nhận.

### Giai đoạn C — Phân công

1. Sinh viên có thể **đề xuất giảng viên hướng dẫn**: chọn một giảng viên trong danh sách và ghi lý do. Việc này làm được từ lúc có đơn đến trước khi được phân công, và áp dụng như nhau cho cả ba cách tìm chỗ ở giai đoạn B.
2. Khi đơn được duyệt, Admin tạo bản ghi phân công với một giảng viên, một người hướng dẫn tại doanh nghiệp và ngày bắt đầu thực tế. Form điền sẵn giảng viên được đề xuất và hiện số sinh viên mỗi giảng viên đang phụ trách. Admin quyết định cuối cùng; chọn người khác với đề xuất thì phải ghi lý do.
3. Hệ thống kiểm tra đúng vai trò của hai người này và người hướng dẫn doanh nghiệp thuộc đúng công ty của vị trí.
4. Sinh viên, giảng viên và người hướng dẫn doanh nghiệp nhận thông báo và xem được thông tin phân công. Nếu giảng viên khác với người đã đề xuất, sinh viên xem được lý do.
5. Sinh viên ghi mục tiêu thực tập và tạo các milestone như hoàn thành onboarding, nhiệm vụ đầu tiên, giữa kỳ, báo cáo cuối kỳ.

### Giai đoạn D — Theo dõi nhật ký và rủi ro

1. Tuần 1 bắt đầu từ **ngày bắt đầu thực tế** của sinh viên. Mỗi tuần có tối đa một nhật ký. Sinh viên chỉ viết được nhật ký cho tuần đã bắt đầu, và bài nộp trễ chỉ được nhận đến **hạn chót** của tuần đó (mục 5.2).
2. Sinh viên lưu nháp rồi gửi nhật ký. Giảng viên nhận xét và duyệt hoặc yêu cầu chỉnh sửa.
3. Mỗi ngày một lần, hệ thống chạy kiểm tra tuân thủ cho mọi assignment đang hoạt động và tạo nhắc nhở/cảnh báo theo ngưỡng của kỳ (mục 5.2).
4. Thông báo hiện trong ứng dụng và gửi qua email.
5. Admin và giảng viên xem danh sách sinh viên có nguy cơ, kèm **lý do cụ thể** cho từng sinh viên.

Việc kiểm tra hằng ngày được kích hoạt bởi lượt đăng nhập đầu tiên trong ngày của bất kỳ người dùng nào, hoặc bằng lệnh `php bin/compliance.php` (có thể đặt lịch bằng Task Scheduler/cron). Nhờ vậy sinh viên không đăng nhập vẫn nhận được email nhắc.

### Giai đoạn E — Đánh giá và chốt điểm

1. Company Supervisor nhập điểm (0–100) và nhận xét. Lecturer nhập điểm (0–100) và nhận xét. Mỗi bên tự dùng rubric của mình bên ngoài hệ thống.
2. Mỗi bên có thể lưu nháp; sau khi gửi thì phiếu điểm bị khóa.
3. Khi sinh viên kết thúc thực tập, hệ thống nhắc người chấm chưa gửi phiếu. Quá hạn chấm thì nhắc lại và báo Admin.
4. Khi đã đủ hai phiếu và đã qua **ngày chốt nhật ký** (mục 5.2), hệ thống tính điểm tổng kết theo trọng số của kỳ và xét điều kiện đạt. Không tính sớm hơn, vì lúc đó sinh viên vẫn còn được nộp nhật ký cuối.
5. Admin xem bảng điểm, điều chỉnh kèm lý do nếu cần, rồi công bố.
6. Nếu thiếu một phiếu điểm, **không có điểm tổng kết và không công bố**. Admin nhắc hoặc đổi người chấm. Đánh dấu assignment là `INCOMPLETE` kèm lý do là lựa chọn cuối cùng, và Admin mở lại được khi kỳ chưa đóng.

Ví dụ: điểm doanh nghiệp 82, điểm giảng viên 90, trọng số 60% và 40%. Điểm tổng kết là `(82 × 60 + 90 × 40) / 100 = 85.2`.

---

## 4. Yêu cầu chức năng

Mã FR giữ nguyên so với bản trước; các mã từ FR-27 là phần bổ sung.

### 4.1. Quản lý tài khoản và dữ liệu nền

- **FR-01 — Đăng nhập/đăng xuất:** sử dụng email và mật khẩu; lưu mật khẩu dạng hash, không lưu plaintext.
- **FR-02 — Phân quyền:** Admin, Student, Lecturer và Company Supervisor có menu và quyền truy cập tương ứng.
- **FR-27 — Quản lý tài khoản:** Admin tạo, sửa, khóa tài khoản và chọn một trong bốn vai trò cố định; xóa được tài khoản chưa phát sinh dữ liệu.
- **FR-30 — Đổi mật khẩu:** người dùng tự đổi mật khẩu; tài khoản mới phải đổi mật khẩu ở lần đăng nhập đầu.
- **FR-28 — Quản lý chương trình học:** CRUD danh mục ngành/chương trình.
- **FR-03 — Hồ sơ sinh viên:** quản lý mã sinh viên, chương trình học, khóa và trạng thái đủ điều kiện thực tập; số điện thoại nằm trong tài khoản.
- **FR-04 — Quản lý kỳ thực tập:** cấu hình thời gian, hạn đăng ký, điểm đạt, trọng số đánh giá và ngưỡng cảnh báo.
- **FR-05 — Quản lý doanh nghiệp:** lưu mã số thuế, thông tin cơ bản, email và số điện thoại liên hệ, trạng thái đối tác và tài khoản người hướng dẫn của công ty.

### 4.2. Quản lý vị trí và đăng ký

- **FR-06 — Quản lý vị trí thực tập:** CRUD vị trí, mô tả, yêu cầu, địa điểm, hình thức làm việc, hạn đăng ký, chỉ tiêu và trạng thái.
- **FR-07 — Phù hợp ngành học:** một vị trí chấp nhận một hoặc nhiều chương trình/ngành học.
- **FR-29 — Chỉ tiêu doanh nghiệp:** CRUD tổng số sinh viên mà một công ty nhận trong một kỳ.
- **FR-08 — Kiểm tra điều kiện:** backend từ chối đơn nếu **ngành của sinh viên không nằm trong các ngành vị trí chấp nhận**, kỳ chưa mở/đã đóng, vị trí hết hạn hoặc không hoạt động, sinh viên không đủ điều kiện, vị trí hoặc công ty đã đủ chỉ tiêu. Thông báo nêu rõ lý do. Riêng thời hạn có ngoại lệ cho Admin (FR-32).
- **FR-09 — Đăng ký vị trí:** sinh viên gửi đơn, xem trạng thái và các đơn trước đây của mình.
- **FR-32 — Nhà trường đăng ký thay:** Admin gửi đơn thay sinh viên vào công ty đối tác; hệ thống ghi lại người gửi. Sau khi hết hạn đăng ký, Admin vẫn gửi thay được nếu ghi lý do.
- **FR-33 — Rút đơn và rút đề xuất:** sinh viên rút đơn đang chờ duyệt, hoặc rút đề xuất doanh nghiệp chưa có kết quả.
- **FR-10 — Đề xuất doanh nghiệp:** sinh viên gửi thông tin công ty, vị trí, hình thức làm việc, người liên hệ và lý do; mỗi kỳ có tối đa một đề xuất đang mở; Admin yêu cầu bổ sung, duyệt hoặc từ chối.
- **FR-11 — Duyệt đơn:** Admin xem đơn, ghi chú, chấp nhận hoặc từ chối; hệ thống cập nhật trạng thái và thông báo, kể cả cho sinh viên còn đơn chờ ở vị trí vừa hết chỗ.
- **FR-12 — Chống đăng ký trùng:** mỗi sinh viên có tối đa một đơn `PENDING` hoặc `APPROVED` trong cùng một kỳ. Muốn đăng ký lại phải rút đơn, bị từ chối, hoặc được Admin hủy phân công. Sau ngày đóng đăng ký thì phải nhờ Admin đăng ký thay.

### 4.3. Phân công và theo dõi

- **FR-36 — Đề xuất giảng viên hướng dẫn:** sinh viên chọn một giảng viên và ghi lý do; đổi hoặc bỏ đề xuất được cho đến khi được phân công.
- **FR-13 — Phân công người hướng dẫn:** gán giảng viên và người hướng dẫn doanh nghiệp cho đơn được duyệt; hiện giảng viên sinh viên đề xuất và số sinh viên mỗi giảng viên đang phụ trách.
- **FR-14 — Mục tiêu thực tập:** sinh viên ghi và cập nhật mục tiêu trên assignment.
- **FR-15 — Mốc tiến độ:** tạo và cập nhật milestone, hạn hoàn thành và trạng thái.
- **FR-16 — Nhật ký tuần:** sinh viên tạo, xem, cập nhật, gửi nhật ký; mỗi assignment có tối đa một nhật ký cho một tuần; không viết trước cho tuần chưa bắt đầu và không nộp sau hạn chót.
- **FR-17 — Phản hồi nhật ký:** giảng viên nhận xét và chuyển trạng thái sang `APPROVED` hoặc `NEEDS_REVISION`.
- **FR-18 — Theo dõi tuân thủ:** dashboard chỉ ra số nhật ký đã nộp, thiếu, nộp trễ, bị yêu cầu sửa và quá hạn; danh sách sinh viên có nguy cơ kèm lý do.
- **FR-19 — Thông báo:** kết quả duyệt đơn, vị trí đã hết chỗ khi đơn còn chờ, kết quả đề xuất, phân công mới (kèm lý do nếu giảng viên khác với đề xuất), phản hồi nhật ký, nhắc nộp nhật ký, cảnh báo nguy cơ, nhắc chấm điểm, công bố điểm, thông báo chung của Admin.
- **FR-35 — Email:** gửi các thông báo quan trọng ở FR-19 qua SMTP bằng PHPMailer. Lỗi gửi email không được làm hỏng thao tác chính.

### 4.4. Đánh giá và báo cáo

- **FR-20 — Cấu hình tính điểm:** Admin đặt trọng số doanh nghiệp/giảng viên và điểm đạt cho từng kỳ.
- **FR-21 — Đánh giá doanh nghiệp:** Company Supervisor nhập điểm và nhận xét cho sinh viên mình hướng dẫn.
- **FR-22 — Đánh giá giảng viên:** Lecturer nhập điểm và nhận xét cho sinh viên mình phụ trách.
- **FR-23 — Kiểm tra đánh giá:** điểm nằm trong khoảng 0–100; bắt buộc có điểm khi gửi, nhận xét không bắt buộc.
- **FR-37 — Nhắc chấm điểm:** hệ thống nhắc người chấm chưa gửi phiếu khi sinh viên kết thúc thực tập; quá hạn chấm thì nhắc lại và báo Admin.
- **FR-24 — Tính điểm cuối kỳ:** tính theo trọng số của kỳ khi đủ hai phiếu điểm và đã qua ngày chốt nhật ký; xét đạt/không đạt.
- **FR-31 — Điều chỉnh và công bố điểm:** Admin điều chỉnh kèm lý do, công bố; sinh viên chỉ thấy điểm sau khi công bố.
- **FR-25 — Dashboard và báo cáo:** số sinh viên đã bố trí/chưa bố trí, số đơn chờ duyệt, số vị trí còn chỗ, mức hoàn thành nhật ký, sinh viên có nguy cơ không đạt và bảng điểm cuối kỳ.
- **FR-34 — Xuất PDF/Excel:** xuất bảng điểm, danh sách sinh viên có nguy cơ và danh sách phân công.
- **FR-26 — Tìm kiếm/lọc/phân trang:** danh sách có thể lọc theo kỳ, trạng thái, ngành học, công ty, giảng viên hoặc sinh viên, không tải lại trang.

---

## 5. Quy tắc nghiệp vụ phải có ở backend

### 5.1. Danh sách quy tắc

| Mã | Quy tắc | Cách xử lý |
| --- | --- | --- |
| BR-01 | Chỉ sinh viên đủ điều kiện mới đăng ký | Kiểm tra `student_profiles.internship_eligible` |
| BR-02 | Đơn chỉ được gửi trong hạn | Kỳ ở trạng thái `ACTIVE`, thời điểm hiện tại nằm trong khoảng mở/đóng đăng ký của kỳ **và** chưa quá `application_deadline` của vị trí. Ngoại lệ: BR-15 và BR-24 |
| BR-03 | Không vượt chỉ tiêu vị trí và công ty | Đếm số đơn `APPROVED` của vị trí so với `capacity`, và của công ty trong kỳ so với `max_interns`. Không có dòng trong `company_semester_quotas` nghĩa là chỉ áp dụng chỉ tiêu vị trí. Khóa dữ liệu theo mục 5.4. Khi một lượt duyệt làm hết chỗ, báo cho sinh viên còn đơn `PENDING` ở vị trí (hoặc công ty) đó |
| BR-04 | Không đăng ký trùng | Tối đa một đơn `PENDING`/`APPROVED` cho mỗi sinh viên trong mỗi kỳ. Khóa dòng `student_profiles` trước khi kiểm tra |
| BR-05 | Phân công đúng người | `lecturer_id` có vai trò `LECTURER`; `company_supervisor_id` có vai trò `COMPANY_SUPERVISOR` và `users.company_id` trùng công ty của vị trí; cả hai đang `ACTIVE` |
| BR-06 | Mỗi tuần tối đa một nhật ký/assignment | Unique key `(assignment_id, week_number)` |
| BR-07 | Không sửa nhật ký đã khóa | Chỉ cho sửa khi `DRAFT` hoặc `NEEDS_REVISION`. Khi assignment đã có dòng `final_grades`, khóa toàn bộ nhật ký và phản hồi để `journal_rate` đã chụp không bị lệch |
| BR-08 | Mỗi phía có đúng một phiếu điểm cho một assignment | Unique key `assignment_id` trên từng bảng đánh giá; người chấm phải là người được phân công. Khi đổi người chấm, phiếu `DRAFT` của người cũ bị xóa, phiếu `SUBMITTED` được giữ |
| BR-09 | Điểm hợp lệ | `0 <= score <= 100`; kiểm tra ở JavaScript, PHP và `CHECK` |
| BR-10 | Chỉ tính điểm khi đủ dữ liệu | Cần đủ ba điều kiện: hai phiếu `SUBMITTED`; đã qua ngày chốt nhật ký; không còn nhật ký `NEEDS_REVISION` nào đang trong hạn sửa. Thiếu thì hiển thị `PENDING`, không coi là 0, không cho công bố |
| BR-11 | Trọng số hợp lệ | Lưu theo phần trăm; `company_weight + lecturer_weight = 100`, có `CHECK` |
| BR-12 | Quyền truy cập theo vai trò và quan hệ phân công | Kiểm tra ba tầng trên mọi endpoint |
| **BR-13** | **Ngành phải phù hợp** | `student_profiles.program_id` phải có trong `position_programs` của vị trí. Không ai được bỏ qua, kể cả Admin. Vị trí phải có ít nhất một ngành mới được chuyển sang `OPEN` |
| BR-14 | Đăng ký thay dùng chung quy tắc | Đơn do Admin gửi chạy cùng `ApplicationService`; lưu `submitted_by`. Chỉ thời hạn được nới, theo BR-24 |
| BR-15 | Duyệt đề xuất là một khối | Công ty (nếu mới), vị trí, tài khoản người hướng dẫn (nếu chưa có) và đơn đã duyệt được tạo trong một transaction; lỗi một bước thì hủy tất cả. Nếu email người liên hệ đã là tài khoản `COMPANY_SUPERVISOR` của đúng công ty đó thì dùng lại; nếu thuộc vai trò hoặc công ty khác thì báo lỗi. Kiểm tra BR-01, BR-03, BR-04, BR-13 như đơn thường. Riêng thời hạn (BR-02) tính theo `company_proposals.submitted_at`, tức lúc sinh viên **gửi đề xuất** lần đầu, nên Admin vẫn duyệt được sau ngày đóng đăng ký. Vị trí lấy `work_mode` từ đề xuất và `application_deadline` do Admin nhập. Mỗi đề xuất tạo đúng một vị trí mới |
| BR-16 | Điều kiện đạt | `điểm cuối >= passing_score` **và** `journal_rate >= min_journal_rate` |
| BR-17 | Điều chỉnh điểm phải truy vết được | Lưu điểm điều chỉnh, người, thời điểm, lý do; không ghi đè `calculated_score`. `pass_status` được xét lại theo điểm điều chỉnh |
| BR-18 | Không tạo trùng nhắc nhở | Unique key `(user_id, dedupe_key)` trên `notifications` |
| BR-19 | Không đổi mốc tính tuần giữa chừng | `actual_start_date` không được sửa khi assignment đã có nhật ký |
| BR-20 | Vai trò hợp lệ và ổn định | `users.role` chỉ nhận bốn giá trị, có `CHECK`. Chỉ `COMPANY_SUPERVISOR` có `company_id`, và bắt buộc phải có. Tài khoản `STUDENT` được tạo cùng `student_profiles`. Không đổi vai trò khi tài khoản đã phát sinh dữ liệu |
| BR-21 | Hủy hoặc đánh dấu không hoàn thành phải có lý do | `internship_assignments.status_note` bắt buộc khi chuyển sang `CANCELLED` hoặc `INCOMPLETE`, có `CHECK`. Admin được mở lại `INCOMPLETE` → `ACTIVE` khi kỳ chưa `CLOSED`; lý do mở lại ghi nối vào `status_note`, không xóa lý do cũ. `CANCELLED` không mở lại được |
| BR-22 | Không nhập trùng công ty | `companies.tax_code` là `UNIQUE`. Công ty không có mã số thuế Việt Nam thì lưu `NULL` (không lưu chuỗi rỗng); khi trùng tên, hệ thống cảnh báo để Admin quyết định |
| BR-23 | Nhật ký chỉ nhận đúng thời gian | `week_number` không vượt tổng số tuần; tuần đó đã bắt đầu; lần gửi đầu tiên không muộn hơn hạn chót (mục 5.2). Gửi lại sau khi bị yêu cầu sửa không bị giới hạn bởi hạn chót này |
| BR-24 | Đăng ký thay ngoài hạn phải có lý do | Sau ngày đóng đăng ký của kỳ hoặc sau hạn của vị trí, chỉ Admin gửi được đơn và phải có `late_reason`. Kỳ vẫn phải `ACTIVE` và chưa qua `internship_end_date`; vị trí vẫn phải `OPEN`. BR-01, BR-03, BR-04, BR-13 giữ nguyên |
| BR-25 | Mỗi sinh viên một đề xuất đang mở | Tối đa một đề xuất `PENDING`/`NEEDS_INFO` cho mỗi sinh viên trong mỗi kỳ. Không nhận đề xuất nếu sinh viên đã có đơn `APPROVED` trong kỳ. Khi một đơn khác được duyệt, đề xuất đang mở chuyển sang `WITHDRAWN` trong cùng transaction |
| BR-26 | Đề xuất giảng viên | Chỉ sinh viên của đơn được đề xuất, khi đơn đang `PENDING`/`APPROVED` và chưa có assignment. Người được đề xuất phải có vai trò `LECTURER` và đang `ACTIVE`. Nếu Admin phân công hoặc đổi sang giảng viên khác với đề xuất thì `internship_assignments.lecturer_note` là bắt buộc |

### 5.2. Ngưỡng kiểm tra tuân thủ

Lưu trong `semesters` để thay đổi được theo từng kỳ. Giá trị mặc định:

| Cột | Mặc định | Ý nghĩa |
| --- | --- | --- |
| `journal_grace_days` | 3 | Số ngày được nộp sau khi tuần kết thúc |
| `journal_late_days` | 7 | Số ngày còn nhận bài nộp trễ, tính từ hạn nộp |
| `stale_after_days` | 14 | Số ngày không gửi nhật ký thì cảnh báo |
| `revision_due_days` | 7 | Số ngày để sửa nhật ký bị yêu cầu chỉnh sửa |
| `risk_missing_journals` | 2 | Số nhật ký thiếu để bị coi là có nguy cơ |
| `min_journal_rate` | 80 | Tỷ lệ % nhật ký tối thiểu để đủ điều kiện đạt |
| `evaluation_due_days` | 14 | Số ngày để hai phía gửi phiếu điểm sau khi kết thúc thực tập |

**Cách tính**

- Ngày kết thúc thực tập = `actual_end_date`, nếu trống thì lấy `internship_end_date` của kỳ.
- Tổng số tuần = làm tròn lên của (số ngày thực tập / 7).
- Tuần N bắt đầu vào ngày `actual_start_date + 7 × (N − 1)` và kết thúc vào ngày `actual_start_date + 7 × N − 1`. Riêng tuần cuối kết thúc vào ngày kết thúc thực tập.
- Hạn nộp = ngày tuần kết thúc + `journal_grace_days`. **Hạn chót** = hạn nộp + `journal_late_days`; sau hạn chót, tuần chưa gửi bị tính là thiếu vĩnh viễn.
- **Ngày chốt nhật ký** = hạn chót của tuần cuối, tức ngày kết thúc thực tập + `journal_grace_days` + `journal_late_days`. Với giá trị mặc định là 10 ngày sau khi kết thúc.
- **Thiếu:** đã quá hạn nộp mà chưa gửi lần nào. **Nộp trễ:** `first_submitted_at` sau hạn nộp.
- **Lâu không cập nhật:** quá `stale_after_days` tính từ lần gửi gần nhất, hoặc từ ngày bắt đầu nếu chưa gửi lần nào. Chỉ xét đến hết ngày kết thúc thực tập, để sinh viên đã nộp đủ không bị cảnh báo trong lúc chờ điểm.
- **Quá hạn sửa:** nhật ký vẫn `NEEDS_REVISION` sau `revision_due_days` tính từ phản hồi gần nhất.
- `journal_rate` = số nhật ký `SUBMITTED` hoặc `APPROVED` / tổng số tuần × 100.

**Kết quả**

| Mức | Điều kiện | Hành động |
| --- | --- | --- |
| Nhắc nhở | Tuần đã kết thúc, chưa gửi nhật ký, còn trong hạn | Thông báo và email cho sinh viên |
| Có nguy cơ | Thiếu từ `risk_missing_journals` nhật ký, **hoặc** lâu không cập nhật, **hoặc** quá hạn sửa | Báo sinh viên và giảng viên; vào danh sách nguy cơ kèm lý do |
| Không đủ điều kiện | Đã qua ngày chốt nhật ký mà `journal_rate < min_journal_rate` | Không đạt theo BR-16 |
| Nhắc chấm điểm | Đã kết thúc thực tập mà phiếu điểm chưa `SUBMITTED` | Thông báo và email cho người chấm |
| Quá hạn chấm | Như trên, và đã quá `evaluation_due_days` | Nhắc lại người chấm và báo Admin |

### 5.3. Trạng thái và chuyển trạng thái

| Bảng | Giá trị | Chuyển trạng thái |
| --- | --- | --- |
| `users.account_status` | `ACTIVE`, `LOCKED` | Admin khóa/mở |
| `companies.status` | `ACTIVE`, `INACTIVE` | Admin; công ty `INACTIVE` không được mở vị trí mới |
| `semesters.status` | `DRAFT`, `ACTIVE`, `CLOSED` | Admin: `DRAFT` → `ACTIVE` → `CLOSED`. Đang mở đăng ký hay đang thực tập được suy ra từ ngày |
| `company_proposals.status` | `PENDING`, `NEEDS_INFO`, `APPROVED`, `REJECTED`, `WITHDRAWN` | Admin: `PENDING` → `NEEDS_INFO`/`APPROVED`/`REJECTED`. Sinh viên bổ sung: `NEEDS_INFO` → `PENDING`. Sinh viên rút, hoặc hệ thống khi đơn khác được duyệt: `PENDING`/`NEEDS_INFO` → `WITHDRAWN` |
| `internship_positions.status` | `DRAFT`, `OPEN`, `CLOSED` | Admin. "Hết chỗ" được tính, không lưu |
| `internship_applications.status` | `PENDING`, `APPROVED`, `REJECTED`, `WITHDRAWN`, `CANCELLED` | Admin: `PENDING` → `APPROVED`/`REJECTED`. Sinh viên: `PENDING` → `WITHDRAWN`. Admin hủy: `APPROVED` → `CANCELLED`, trả lại chỗ. Đơn đã có phân công thì phải hủy từ assignment |
| `internship_assignments.status` | `ACTIVE`, `COMPLETED`, `INCOMPLETE`, `CANCELLED` | Công bố điểm: `ACTIVE` → `COMPLETED`. Admin: `ACTIVE` → `INCOMPLETE`/`CANCELLED`, và `INCOMPLETE` → `ACTIVE` khi kỳ chưa đóng. Cả ba phải ghi `status_note`. Hủy assignment thì đơn cũng chuyển `CANCELLED` |
| `internship_milestones.status` | `TODO`, `IN_PROGRESS`, `DONE` | Sinh viên. Chuyển sang `DONE` thì hệ thống ghi `completed_at`; mở lại thì xóa `completed_at` |
| `weekly_journals.status` | `DRAFT`, `SUBMITTED`, `NEEDS_REVISION`, `APPROVED` | Sinh viên: `DRAFT`/`NEEDS_REVISION` → `SUBMITTED`. Giảng viên: `SUBMITTED` → `NEEDS_REVISION`/`APPROVED` |
| `journal_feedback.decision` | `NEEDS_REVISION`, `APPROVED` | Quyết định của giảng viên cho lần phản hồi đó |
| `company_evaluations.status`, `lecturer_evaluations.status` | `DRAFT`, `SUBMITTED` | Người chấm: `DRAFT` → `SUBMITTED`. Admin mở lại: `SUBMITTED` → `DRAFT` khi chưa công bố; điểm tổng kết chưa công bố bị xóa để tính lại |
| `final_grades.pass_status` | `PASSED`, `FAILED` | Hệ thống tính theo BR-16 |

Các giá trị phân loại khác:

- `users.role`: `ADMIN`, `STUDENT`, `LECTURER`, `COMPANY_SUPERVISOR`.
- `internship_positions.work_mode`: `ONSITE`, `REMOTE`, `HYBRID`.
- `notifications.notification_type`: `APPLICATION`, `PROPOSAL`, `ASSIGNMENT`, `JOURNAL`, `REMINDER`, `RISK`, `GRADE`, `ANNOUNCEMENT`.

Tình trạng của điểm cuối kỳ được suy ra, không lưu thêm cột: chưa có dòng là `PENDING`; có dòng nhưng `published_at` trống là đã tính; có `published_at` là đã công bố.

### 5.4. Chống vượt chỉ tiêu khi duyệt đồng thời

Chỉ dùng transaction là **chưa đủ**. Kết quả thử trên MariaDB 10.4 (bản trong XAMPP), vị trí có 1 chỗ, hai lượt duyệt cùng lúc:

| Cách làm | Số đơn được duyệt |
| --- | --- |
| Chỉ dùng transaction | 2 (sai) |
| Đọc đơn bằng `SELECT` thường, sau đó khóa vị trí bằng `FOR UPDATE` | 2 (sai) |
| Mọi lệnh đọc trong transaction đều dùng `FOR UPDATE` | 1 (đúng) |

Lý do: lệnh `SELECT` thường đầu tiên cố định dữ liệu mà transaction nhìn thấy, nên lần đếm sau đó dùng số liệu cũ dù đã khóa vị trí.

**Quy tắc cho `ApplicationService`:** trong transaction gửi đơn và duyệt đơn, mọi lệnh đọc, kể cả lệnh đếm, đều dùng `SELECT ... FOR UPDATE`.

- Luôn khóa theo đúng thứ tự: `student_profiles` → `company_semester_quotas` → `internship_positions` → `internship_applications`. Đã thử khóa vị trí trước chỉ tiêu công ty: hai lượt duyệt vào hai vị trí khác nhau của cùng một công ty bị deadlock.
- Thao tác có đụng đến đề xuất doanh nghiệp (gửi, rút, duyệt đề xuất, duyệt đơn) cũng khóa `student_profiles` trước tiên và khóa `company_proposals` sau cùng. Phần này chưa thử trên MariaDB.
- Khi duyệt, đọc sinh viên, vị trí, công ty và kỳ của đơn **trước khi** mở transaction; sau khi khóa xong thì kiểm tra lại đơn vẫn đang `PENDING`.
- Nếu vẫn gặp lỗi deadlock (mã 1213), rollback và thử lại một lần.

---

## 6. Thiết kế database

### 6.1. Nguyên tắc thiết kế

- Dùng MySQL/MariaDB và InnoDB để hỗ trợ khóa ngoại và transaction; bảng mã `utf8mb4`.
- Khóa chính dạng `INT UNSIGNED AUTO_INCREMENT`, trừ bảng liên kết và `student_profiles`.
- Dùng `DECIMAL(5,2)` cho điểm và trọng số; không dùng `FLOAT`. Mọi trọng số và tỷ lệ lưu theo **phần trăm (0–100)**.
- Trạng thái dùng `ENUM` với đúng các giá trị ở mục 5.3.
- Vai trò dùng `VARCHAR(30)` kèm `CHECK`. Cột đặt collation `ascii_bin` để phân biệt chữ hoa/thường; với collation mặc định, giá trị `admin` vẫn lọt qua `CHECK` nhưng lại không khớp `ADMIN` khi so sánh trong PHP.
- Không lưu giá trị có thể suy ra. Ví dụ: số chỗ còn lại, ngày đầu/cuối của tuần nhật ký, trạng thái "hết chỗ".
- Khóa ngoại dùng `RESTRICT` cho dữ liệu học vụ. Chỉ dùng `CASCADE` cho `position_programs`.

**Chuẩn 3NF và ngoại lệ có chủ đích.** Các bảng đều đạt 3NF, trừ hai chỗ cần giải thích được khi bảo vệ:

- `final_grades` lưu điểm hai phía, trọng số, ngưỡng và kết quả tại thời điểm tính. Đây là **bản chụp hồ sơ chính thức**: nếu cấu hình kỳ thay đổi sau đó, điểm đã công bố vẫn giữ nguyên và vẫn giải thích được.
- `semesters.lecturer_weight` luôn bằng 100 trừ `company_weight`. Lưu cả hai cho rõ ràng và dùng `CHECK` để không thể lệch nhau.

### 6.2. Danh sách bảng (18 bảng)

Tên bảng và cột dùng tiếng Anh, theo snake_case.

#### Nhóm A — Tài khoản, danh mục và đề xuất công ty

| # | Bảng | Các trường | Mục đích / ràng buộc chính |
| --- | --- | --- | --- |
| 1 | `users` | `user_id PK`, `role`, `company_id FK NULL`, `full_name`, `email UNIQUE`, `phone NULL`, `password_hash`, `must_change_password`, `account_status`, `created_at`, `last_login_at NULL` | Tài khoản đăng nhập. `role` có `CHECK` bốn giá trị; `company_id` chỉ có giá trị với tài khoản phía công ty |
| 2 | `academic_programs` | `program_id PK`, `program_code UNIQUE`, `program_name`, `department_name NULL`, `is_active` | Danh mục chương trình/ngành học |
| 3 | `student_profiles` | `student_id PK/FK -> users.user_id`, `student_code UNIQUE`, `program_id FK`, `cohort NULL`, `internship_eligible`, `profile_note NULL` | Thông tin riêng của sinh viên; `program_id` dùng để kiểm tra ngành (BR-13) |
| 4 | `companies` | `company_id PK`, `company_name`, `tax_code UNIQUE NULL`, `contact_email NULL`, `contact_phone NULL`, `industry NULL`, `website NULL`, `address NULL`, `description NULL`, `status`, `created_at` | Danh mục doanh nghiệp đã được nhà trường chấp nhận. `tax_code` chống nhập trùng |
| 5 | `company_proposals` | `proposal_id PK`, `student_id FK -> student_profiles.student_id`, `semester_id FK`, `proposed_company_name`, `website NULL`, `industry NULL`, `address NULL`, `contact_name`, `contact_email`, `position_title`, `position_description`, `work_mode`, `proposal_reason`, `status`, `submitted_at`, `reviewed_by FK -> users.user_id NULL`, `reviewed_at NULL`, `review_note NULL`, `approved_position_id FK UNIQUE -> internship_positions.position_id NULL` | Đề xuất công ty của sinh viên. Mỗi đề xuất được duyệt ứng với đúng một vị trí; công ty suy ra từ vị trí. `submitted_at` là lúc gửi lần đầu, không đổi khi bổ sung thông tin |

#### Nhóm B — Vị trí, đăng ký và phân công

| # | Bảng | Các trường | Mục đích / ràng buộc chính |
| --- | --- | --- | --- |
| 6 | `internship_positions` | `position_id PK`, `company_id FK`, `semester_id FK`, `title`, `description NULL`, `requirements NULL`, `work_location NULL`, `work_mode`, `capacity`, `application_deadline`, `status`, `created_at` | Vị trí tuyển thực tập trong một kỳ; `capacity > 0`; `work_mode`: `ONSITE`, `REMOTE`, `HYBRID` |
| 7 | `position_programs` | `position_id PK/FK`, `program_id PK/FK` | Bảng N-N: các ngành mà vị trí chấp nhận |
| 8 | `company_semester_quotas` | `company_id PK/FK`, `semester_id PK/FK`, `max_interns`, `note NULL` | Chỉ tiêu tổng của một công ty trong một kỳ. **Bắt buộc theo đề thi** |
| 9 | `internship_applications` | `application_id PK`, `student_id FK -> student_profiles.student_id`, `position_id FK`, `submitted_by FK -> users.user_id`, `application_message NULL`, `late_reason NULL`, `proposed_lecturer_id FK -> users.user_id NULL`, `lecturer_proposal_reason NULL`, `status`, `applied_at`, `reviewed_by FK -> users.user_id NULL`, `reviewed_at NULL`, `review_note NULL` | Đơn đăng ký vị trí. `submitted_by` khác `student_id` nghĩa là nhà trường đăng ký thay; `late_reason` chỉ dùng khi đăng ký thay ngoài hạn. `proposed_lecturer_id` là giảng viên sinh viên đề xuất |
| 10 | `internship_assignments` | `assignment_id PK`, `application_id FK UNIQUE`, `lecturer_id FK -> users.user_id`, `company_supervisor_id FK -> users.user_id`, `lecturer_note NULL`, `objectives NULL`, `actual_start_date`, `actual_end_date NULL`, `status`, `status_note NULL`, `assigned_at` | Phân công chính thức từ đơn đã duyệt. Sinh viên và công ty truy xuất qua application và position. `status_note` ghi lý do hủy, không hoàn thành hoặc mở lại. `lecturer_note` ghi lý do khi giảng viên khác với đề xuất của sinh viên |

#### Nhóm C — Theo dõi tiến độ và thông báo

| # | Bảng | Các trường | Mục đích / ràng buộc chính |
| --- | --- | --- | --- |
| 11 | `internship_milestones` | `milestone_id PK`, `assignment_id FK`, `title`, `description NULL`, `due_date`, `completed_at NULL`, `status`, `completion_note NULL` | Các mốc tiến độ của assignment. `completed_at` có giá trị khi và chỉ khi `status = 'DONE'` |
| 12 | `weekly_journals` | `journal_id PK`, `assignment_id FK`, `week_number`, `tasks_completed NULL`, `hours_worked NULL`, `learning_outcomes NULL`, `challenges NULL`, `next_week_plan NULL`, `status`, `first_submitted_at NULL`, `submitted_at NULL`, `updated_at` | Nhật ký theo tuần; unique `(assignment_id, week_number)`. `first_submitted_at` không đổi khi gửi lại, dùng để biết nộp trễ |
| 13 | `journal_feedback` | `feedback_id PK`, `journal_id FK`, `reviewer_id FK -> users.user_id`, `feedback_text`, `decision`, `created_at` | Phản hồi của giảng viên. Một nhật ký có thể có nhiều lần phản hồi |
| 14 | `notifications` | `notification_id PK`, `user_id FK`, `title`, `message`, `notification_type`, `related_url NULL`, `dedupe_key NULL`, `is_read`, `created_at` | Thông báo trong ứng dụng. `dedupe_key` (ví dụ `journal_due:12:5`) chống nhắc trùng; để NULL với thông báo sự kiện |

#### Nhóm D — Kỳ thực tập, đánh giá và điểm tổng kết

| # | Bảng | Các trường | Mục đích / ràng buộc chính |
| --- | --- | --- | --- |
| 15 | `semesters` | `semester_id PK`, `semester_name UNIQUE`, `registration_open_at`, `registration_close_at`, `internship_start_date`, `internship_end_date`, `company_weight`, `lecturer_weight`, `passing_score`, `journal_grace_days`, `journal_late_days`, `stale_after_days`, `revision_due_days`, `risk_missing_journals`, `min_journal_rate`, `evaluation_due_days`, `status` | Cấu hình kỳ thực tập, trọng số và ngưỡng cảnh báo |
| 16 | `company_evaluations` | `evaluation_id PK`, `assignment_id FK UNIQUE`, `evaluator_id FK -> users.user_id`, `score NULL`, `comment NULL`, `status`, `submitted_at NULL`, `updated_at` | Điểm và nhận xét từ phía doanh nghiệp |
| 17 | `lecturer_evaluations` | `evaluation_id PK`, `assignment_id FK UNIQUE`, `evaluator_id FK -> users.user_id`, `score NULL`, `comment NULL`, `status`, `submitted_at NULL`, `updated_at` | Điểm và nhận xét từ phía giảng viên |
| 18 | `final_grades` | `final_grade_id PK`, `assignment_id FK UNIQUE`, `company_score`, `lecturer_score`, `company_weight`, `lecturer_weight`, `passing_score`, `journal_rate`, `min_journal_rate`, `calculated_score`, `adjusted_score NULL`, `adjusted_by FK -> users.user_id NULL`, `adjusted_at NULL`, `adjust_reason NULL`, `pass_status`, `calculated_at`, `published_at NULL` | Kết quả tổng kết. Điểm cuối = `adjusted_score` nếu có, ngược lại là `calculated_score` |

### 6.3. Vì sao không có bảng rubric

Mỗi giảng viên và doanh nghiệp dùng tiêu chí chấm khác nhau, nên hệ thống chỉ nhận điểm tổng. Ba bảng `evaluation_templates`, `evaluation_criteria`, `evaluation_scores` của bản trước được bỏ. Hai bảng `company_evaluations` và `lecturer_evaluations` giữ đúng tên gợi ý trong đề thi.

Nhờ vậy cả 9 bảng gợi ý của đề đều có mặt; `internship_registrations` trong đề tương ứng với `internship_applications`.

### 6.4. Quan hệ giữa các bảng

- `companies` 0/1-N `users`.
- `users` 1-0/1 `student_profiles`; `academic_programs` 1-N `student_profiles`.
- `student_profiles` 1-N `company_proposals` và 1-N `internship_applications`.
- `companies` 1-N `internship_positions`; `semesters` 1-N `internship_positions` và 1-N `company_proposals`.
- `internship_positions` 0/1-0/1 `company_proposals`: vị trí được tạo từ đề xuất nào, nếu có.
- `internship_positions` N-N `academic_programs` thông qua `position_programs`.
- `companies` N-N `semesters` thông qua `company_semester_quotas`.
- `internship_positions` 1-N `internship_applications`; `internship_applications` 1-0/1 `internship_assignments`.
- `users` 1-N `internship_assignments` hai lần: một với vai trò giảng viên, một với vai trò người hướng dẫn doanh nghiệp.
- `users` 0/1-N `internship_applications`: giảng viên được sinh viên đề xuất, nếu có. Giảng viên chính thức nằm ở `internship_assignments.lecturer_id`.
- `internship_assignments` 1-N `internship_milestones` và 1-N `weekly_journals`; `weekly_journals` 1-N `journal_feedback`.
- `internship_assignments` 1-0/1 `company_evaluations`, 1-0/1 `lecturer_evaluations`, 1-0/1 `final_grades`.
- `users` 1-N `notifications`.
- `users` 1-N với các bảng ghi lại người thao tác: `reviewed_by`, `submitted_by`, `reviewer_id`, `evaluator_id`, `adjusted_by`.

### 6.5. ERD dạng Mermaid

Sơ đồ thể hiện đủ 18 bảng, 32 khóa ngoại và **toàn bộ cột** của từng bảng. `PK` là khóa chính, `FK` là khóa ngoại, `UK` là khóa duy nhất; ghi chú `NULL` nghĩa là được để trống.

```mermaid
erDiagram
    COMPANIES |o--o{ USERS : employs
    USERS ||--o| STUDENT_PROFILES : has
    ACADEMIC_PROGRAMS ||--o{ STUDENT_PROFILES : includes
    STUDENT_PROFILES ||--o{ COMPANY_PROPOSALS : proposes
    SEMESTERS ||--o{ COMPANY_PROPOSALS : receives
    USERS |o--o{ COMPANY_PROPOSALS : reviews
    INTERNSHIP_POSITIONS |o--o| COMPANY_PROPOSALS : approved_as
    COMPANIES ||--o{ INTERNSHIP_POSITIONS : offers
    SEMESTERS ||--o{ INTERNSHIP_POSITIONS : contains
    INTERNSHIP_POSITIONS ||--o{ POSITION_PROGRAMS : accepts
    ACADEMIC_PROGRAMS ||--o{ POSITION_PROGRAMS : matches
    COMPANIES ||--o{ COMPANY_SEMESTER_QUOTAS : limited_by
    SEMESTERS ||--o{ COMPANY_SEMESTER_QUOTAS : configures
    STUDENT_PROFILES ||--o{ INTERNSHIP_APPLICATIONS : applies
    INTERNSHIP_POSITIONS ||--o{ INTERNSHIP_APPLICATIONS : receives
    USERS ||--o{ INTERNSHIP_APPLICATIONS : submits
    USERS |o--o{ INTERNSHIP_APPLICATIONS : reviews
    USERS |o--o{ INTERNSHIP_APPLICATIONS : proposed_as_lecturer
    INTERNSHIP_APPLICATIONS ||--o| INTERNSHIP_ASSIGNMENTS : creates
    USERS ||--o{ INTERNSHIP_ASSIGNMENTS : lecturer_of
    USERS ||--o{ INTERNSHIP_ASSIGNMENTS : company_supervisor_of
    INTERNSHIP_ASSIGNMENTS ||--o{ INTERNSHIP_MILESTONES : has
    INTERNSHIP_ASSIGNMENTS ||--o{ WEEKLY_JOURNALS : records
    WEEKLY_JOURNALS ||--o{ JOURNAL_FEEDBACK : receives
    USERS ||--o{ JOURNAL_FEEDBACK : writes
    USERS ||--o{ NOTIFICATIONS : receives
    INTERNSHIP_ASSIGNMENTS ||--o| COMPANY_EVALUATIONS : scored_by_company
    USERS ||--o{ COMPANY_EVALUATIONS : submits
    INTERNSHIP_ASSIGNMENTS ||--o| LECTURER_EVALUATIONS : scored_by_lecturer
    USERS ||--o{ LECTURER_EVALUATIONS : submits
    INTERNSHIP_ASSIGNMENTS ||--o| FINAL_GRADES : results_in
    USERS |o--o{ FINAL_GRADES : adjusts

    USERS {
        int user_id PK
        varchar role "CHECK 4 vai trò"
        int company_id FK "NULL"
        varchar full_name
        varchar email UK
        varchar phone "NULL"
        varchar password_hash
        boolean must_change_password
        enum account_status
        datetime created_at
        datetime last_login_at "NULL"
    }
    ACADEMIC_PROGRAMS {
        int program_id PK
        varchar program_code UK
        varchar program_name
        varchar department_name "NULL"
        boolean is_active
    }
    STUDENT_PROFILES {
        int student_id PK, FK
        varchar student_code UK
        int program_id FK
        varchar cohort "NULL"
        boolean internship_eligible
        text profile_note "NULL"
    }
    COMPANIES {
        int company_id PK
        varchar company_name
        varchar tax_code UK "NULL"
        varchar contact_email "NULL"
        varchar contact_phone "NULL"
        varchar industry "NULL"
        varchar website "NULL"
        varchar address "NULL"
        text description "NULL"
        enum status
        datetime created_at
    }
    COMPANY_PROPOSALS {
        int proposal_id PK
        int student_id FK
        int semester_id FK
        varchar proposed_company_name
        varchar website "NULL"
        varchar industry "NULL"
        varchar address "NULL"
        varchar contact_name
        varchar contact_email
        varchar position_title
        text position_description
        enum work_mode
        text proposal_reason
        enum status
        datetime submitted_at
        int reviewed_by FK "NULL"
        datetime reviewed_at "NULL"
        text review_note "NULL"
        int approved_position_id FK, UK "NULL"
    }
    INTERNSHIP_POSITIONS {
        int position_id PK
        int company_id FK
        int semester_id FK
        varchar title
        text description "NULL"
        text requirements "NULL"
        varchar work_location "NULL"
        enum work_mode
        int capacity
        datetime application_deadline
        enum status
        datetime created_at
    }
    POSITION_PROGRAMS {
        int position_id PK, FK
        int program_id PK, FK
    }
    COMPANY_SEMESTER_QUOTAS {
        int company_id PK, FK
        int semester_id PK, FK
        int max_interns
        varchar note "NULL"
    }
    INTERNSHIP_APPLICATIONS {
        int application_id PK
        int student_id FK
        int position_id FK
        int submitted_by FK
        text application_message "NULL"
        text late_reason "NULL"
        int proposed_lecturer_id FK "NULL"
        text lecturer_proposal_reason "NULL"
        enum status
        datetime applied_at
        int reviewed_by FK "NULL"
        datetime reviewed_at "NULL"
        text review_note "NULL"
    }
    INTERNSHIP_ASSIGNMENTS {
        int assignment_id PK
        int application_id FK, UK
        int lecturer_id FK
        int company_supervisor_id FK
        text lecturer_note "NULL"
        text objectives "NULL"
        date actual_start_date
        date actual_end_date "NULL"
        enum status
        text status_note "NULL"
        datetime assigned_at
    }
    INTERNSHIP_MILESTONES {
        int milestone_id PK
        int assignment_id FK
        varchar title
        text description "NULL"
        date due_date
        datetime completed_at "NULL"
        enum status
        text completion_note "NULL"
    }
    WEEKLY_JOURNALS {
        int journal_id PK
        int assignment_id FK "UK cùng week_number"
        int week_number "UK cùng assignment_id"
        text tasks_completed "NULL"
        decimal hours_worked "NULL"
        text learning_outcomes "NULL"
        text challenges "NULL"
        text next_week_plan "NULL"
        enum status
        datetime first_submitted_at "NULL"
        datetime submitted_at "NULL"
        datetime updated_at
    }
    JOURNAL_FEEDBACK {
        int feedback_id PK
        int journal_id FK
        int reviewer_id FK
        text feedback_text
        enum decision
        datetime created_at
    }
    NOTIFICATIONS {
        int notification_id PK
        int user_id FK "UK cùng dedupe_key"
        varchar title
        text message
        enum notification_type
        varchar related_url "NULL"
        varchar dedupe_key "NULL, UK cùng user_id"
        boolean is_read
        datetime created_at
    }
    SEMESTERS {
        int semester_id PK
        varchar semester_name UK
        datetime registration_open_at
        datetime registration_close_at
        date internship_start_date
        date internship_end_date
        decimal company_weight
        decimal lecturer_weight
        decimal passing_score
        int journal_grace_days
        int journal_late_days
        int stale_after_days
        int revision_due_days
        int risk_missing_journals
        decimal min_journal_rate
        int evaluation_due_days
        enum status
    }
    COMPANY_EVALUATIONS {
        int evaluation_id PK
        int assignment_id FK, UK
        int evaluator_id FK
        decimal score "NULL"
        text comment "NULL"
        enum status
        datetime submitted_at "NULL"
        datetime updated_at
    }
    LECTURER_EVALUATIONS {
        int evaluation_id PK
        int assignment_id FK, UK
        int evaluator_id FK
        decimal score "NULL"
        text comment "NULL"
        enum status
        datetime submitted_at "NULL"
        datetime updated_at
    }
    FINAL_GRADES {
        int final_grade_id PK
        int assignment_id FK, UK
        decimal company_score
        decimal lecturer_score
        decimal company_weight
        decimal lecturer_weight
        decimal passing_score
        decimal journal_rate
        decimal min_journal_rate
        decimal calculated_score
        decimal adjusted_score "NULL"
        int adjusted_by FK "NULL"
        datetime adjusted_at "NULL"
        text adjust_reason "NULL"
        enum pass_status
        datetime calculated_at
        datetime published_at "NULL"
    }
```

### 6.6. Index và constraint quan trọng

**UNIQUE và khóa chính kép**

- `users.email`, `companies.tax_code` (cho phép nhiều `NULL`), `academic_programs.program_code`, `student_profiles.student_code`, `semesters.semester_name`.
- `position_programs(position_id, program_id)` và `company_semester_quotas(company_id, semester_id)`: khóa chính kép.
- `internship_assignments.application_id`, `company_proposals.approved_position_id`.
- `weekly_journals(assignment_id, week_number)`.
- `notifications(user_id, dedupe_key)`; nhiều dòng `dedupe_key = NULL` vẫn hợp lệ.
- `company_evaluations.assignment_id`, `lecturer_evaluations.assignment_id`, `final_grades.assignment_id`.

**CHECK**

- `users.role` thuộc bốn vai trò; `company_id` có giá trị khi và chỉ khi `role = 'COMPANY_SUPERVISOR'`.
- `internship_assignments`: có `status_note` khi `status` là `CANCELLED` hoặc `INCOMPLETE`.
- `internship_applications`: chỉ có `late_reason` khi `submitted_by` khác `student_id`.
- `internship_milestones`: `completed_at` có giá trị khi và chỉ khi `status = 'DONE'`.
- `semesters`: `company_weight + lecturer_weight = 100`; mỗi trọng số trong 0–100; `registration_open_at < registration_close_at`; `internship_start_date < internship_end_date`.
- `internship_positions.capacity > 0`; `company_semester_quotas.max_interns >= 0`.
- `weekly_journals.week_number >= 1`; `hours_worked` trong 0–168.
- Điểm trong 0–100 ở ba bảng điểm.

**INDEX**

- `internship_positions(semester_id, status, application_deadline)`.
- `internship_applications(student_id, status)` và `(position_id, status)`.
- `company_proposals(student_id, semester_id, status)`.
- `internship_assignments(lecturer_id, status)` và `(company_supervisor_id, status)`.
- `notifications(user_id, is_read, created_at)`.

Các quy tắc liên quan nhiều bảng (chỉ tiêu, trùng đơn, ngành phù hợp, đúng vai trò, giảng viên khác đề xuất, thời gian nhận nhật ký) phải xử lý ở backend.

---

## 7. Chia việc cho 4 thành viên

Mỗi người phụ trách ít nhất 4 bảng (đề yêu cầu tối thiểu 3) và một phần dùng chung của cả nhóm.

| Thành viên | Module | Bảng | Chức năng nghiệp vụ | Phần dùng chung |
| --- | --- | --- | --- | --- |
| **Member 1** | Accounts, Master Data & Proposals | `users`, `academic_programs`, `student_profiles`, `companies`, `company_proposals` (5) | Đăng nhập, đổi mật khẩu; quản lý tài khoản, ngành, sinh viên, công ty; luồng gửi, rút và duyệt đề xuất doanh nghiệp | Lõi hệ thống: router, `Database` Singleton, middleware phân quyền, CSRF, định dạng JSON |
| **Member 2** | Matching & Placement | `internship_positions`, `position_programs`, `company_semester_quotas`, `internship_applications`, `internship_assignments` (5) | Tìm/lọc vị trí; CRUD vị trí và chỉ tiêu; gửi, rút, đăng ký thay, duyệt đơn; toàn bộ kiểm tra ngành và chỉ tiêu; đề xuất giảng viên; phân công | `schema.sql` và khóa dữ liệu khi duyệt đồng thời |
| **Member 3** | Progress & Compliance | `internship_milestones`, `weekly_journals`, `journal_feedback`, `notifications` (4) | Milestone; nhật ký và phản hồi; kiểm tra tuân thủ hằng ngày; danh sách nguy cơ; nhắc chấm điểm | Observer cho thông báo, gửi email |
| **Member 4** | Evaluation, Grades & Reporting | `semesters`, `company_evaluations`, `lecturer_evaluations`, `final_grades` (4) | CRUD kỳ, trọng số, ngưỡng; hai phiếu điểm; tính, điều chỉnh, công bố điểm; dashboard tổng; xuất PDF/Excel | Layout, bộ giao diện chung, `api.js`, thành phần bảng có tìm kiếm/lọc/phân trang |

**Cân bằng khối lượng.** Member 1 và Member 2 cùng có 5 bảng: Member 1 làm thêm lõi hệ thống, Member 2 giữ các quy tắc khó nhất. Member 3 và Member 4 có ít bảng hơn nên nhận thêm phần kiểm tra tuân thủ, email, báo cáo và giao diện chung. Member 4 làm giao diện chung trước, vì phần điểm chỉ chạy được khi đã có assignment.

### Quy ước làm việc chung

- Thống nhất schema, tên cột, trạng thái và định dạng JSON **trước khi** viết code; không tự ý tạo bảng hoặc đổi tên.
- `schema.sql` và `seed.sql` có từ đầu để mỗi người làm được module của mình mà không phải chờ người khác.
- Mỗi module nêu rõ: bảng mình sở hữu, endpoint, role được phép truy cập và dữ liệu cần từ module khác.
- Mỗi module một Git branch; merge thường xuyên; không push thẳng lên `main`.
- Có một buổi tích hợp giữa kỳ để xác nhận luồng từ tạo vị trí đến công bố điểm chạy được với dữ liệu mẫu.
- Mỗi người phải giải thích được code và quy tắc nghiệp vụ của module mình khi thuyết trình.

---

## 8. Yêu cầu kỹ thuật và cấu trúc PHP

### 8.1. Stack

- PHP thuần (không framework), HTML, CSS, JavaScript; chạy trên XAMPP (PHP 8.2, MariaDB 10.4).
- PDO với prepared statements; session để quản lý đăng nhập.
- Bootstrap 5 cho responsive UI. Đề thi có nêu Bootstrap trong phần điểm cộng nên được phép dùng.
- Thư viện qua Composer: PHPMailer (email), Dompdf (PDF), PhpSpreadsheet (Excel).
- **Lưu ý cài đặt:** PhpSpreadsheet cần extension `gd` và `zip`; XAMPP mặc định đang tắt hai extension này, mỗi máy phải bật trong `php.ini`.

### 8.2. Đối chiếu với điểm cộng của đề

| Hạng mục trong đề | Điểm cộng | Cách làm trong dự án |
| --- | --- | --- |
| MVC rõ ràng | +5–10% | Tách `Models`, `Views`, `Controllers` |
| Singleton Pattern | +5% | `App\Core\Database::getInstance()` |
| Repository Pattern | +5–10% | Mỗi bảng một class trong `Repositories`; controller không chứa SQL |
| AJAX CRUD | +10–15% | Mọi form và bảng dữ liệu dùng `fetch`, không tải lại trang |
| REST API + fetch | +15–20% | Nhóm route `/api/*` trả JSON |
| RBAC nhiều tầng | +5–10% | `AuthMiddleware` → `RoleMiddleware` → `Policies` kiểm tra quyền sở hữu |
| Xuất PDF/Excel | +5% | Bảng điểm, danh sách nguy cơ, danh sách phân công |
| Email | +5% | PHPMailer qua SMTP |
| Responsive UI | +5% | Bootstrap 5, kiểm tra ở 375 px, 768 px và 1280 px |

Mức "Xuất sắc" yêu cầu kết hợp thêm Observer hoặc Strategy. Dự án dùng cả hai, ở chỗ thật sự cần:

- **Observer:** `ApplicationApproved`, `PositionFilled`, `JournalReviewed`, `GradePublished`... được phát qua `EventDispatcher`. `NotificationListener` và `EmailListener` lắng nghe. Module nghiệp vụ không cần biết thông báo được gửi như thế nào.
- **Strategy:** mỗi điều kiện nguy cơ là một class cài đặt `RiskRule` (`MissingJournalRule`, `StaleRule`, `OverdueRevisionRule`). `ComplianceService` chạy lần lượt và gom lý do. Xuất báo cáo cũng dùng chung interface `Exporter` cho PDF và Excel.

### 8.3. Cấu trúc thư mục

```text
project/
  app/
    Core/           Database (Singleton), Router, Request, Response, Session, Csrf, Validator, EventDispatcher
    Controllers/
      Web/          Trả về trang HTML
      Api/          Trả về JSON
    Middleware/     AuthMiddleware, RoleMiddleware, CsrfMiddleware
    Policies/       Kiểm tra quyền sở hữu bản ghi
    Models/
    Repositories/   Toàn bộ câu lệnh SQL
    Services/       ApplicationService, ProposalService, ComplianceService, GradeService, MailService
      Risk/         RiskRule và các quy tắc nguy cơ
      Export/       Exporter, PdfExporter, ExcelExporter
    Listeners/      NotificationListener, EmailListener
    Views/
      layouts/  auth/  dashboard/  master/  positions/  applications/
      assignments/  journals/  evaluations/  reports/  notifications/
  bin/
    compliance.php  Kiểm tra tuân thủ hằng ngày
  config/           database.php, mail.php, .env.example
  public/           Thư mục duy nhất trình duyệt truy cập được
    index.php
    assets/css/  assets/js/api.js  assets/js/modules/
  routes/
    web.php
    api.php
  database/
    schema.sql
    seed.sql
  docs/             ERD, wireframe
  storage/          Log, file xuất, ngày chạy kiểm tra gần nhất
  composer.json
```

### 8.4. Quy ước REST API

| Thao tác | Method và đường dẫn | Ví dụ |
| --- | --- | --- |
| Danh sách | `GET /api/{resource}?page=1&q=...&status=...` | `GET /api/positions?program_id=2` |
| Chi tiết | `GET /api/{resource}/{id}` | `GET /api/journals/15` |
| Tạo | `POST /api/{resource}` | `POST /api/applications` |
| Sửa | `PUT /api/{resource}/{id}` | `PUT /api/companies/3` |
| Xóa | `DELETE /api/{resource}/{id}` | `DELETE /api/milestones/8` |
| Hành động nghiệp vụ | `POST /api/{resource}/{id}/{action}` | `POST /api/applications/7/approve` |

Các hành động nghiệp vụ chính: `applications` (`approve`, `reject`, `withdraw`, `cancel`, `propose-lecturer`), `assignments` (`cancel`, `mark-incomplete`, `reopen`), `proposals` (`approve`, `reject`, `request-info`, `withdraw`), `journals` (`submit`, `review`), `company-evaluations` và `lecturer-evaluations` (`submit`, `reopen`), `final-grades` (`calculate`, `adjust`, `publish`), `notifications` (`read`).

Mọi phản hồi dùng một định dạng:

```json
{ "success": false, "data": null, "message": "Vị trí đã đủ chỉ tiêu.", "errors": { "position_id": "FULL" } }
```

| Mã | Khi nào |
| --- | --- |
| 200 / 201 | Thành công / đã tạo |
| 401 | Chưa đăng nhập |
| 403 | Sai quyền hoặc CSRF token không hợp lệ |
| 404 | Không tìm thấy |
| 409 | Xung đột nghiệp vụ: hết chỉ tiêu, trùng đơn, sai trạng thái |
| 422 | Dữ liệu không hợp lệ |

### 8.5. Bảo mật bắt buộc

- `PDO` prepared statements; không nối trực tiếp input người dùng vào SQL.
- `password_hash()` và `password_verify()`; gọi `session_regenerate_id(true)` khi đăng nhập.
- CSRF token cho mọi request thay đổi dữ liệu, gửi qua header `X-CSRF-Token`.
- Validate ở cả frontend và backend; backend là nguồn kiểm tra cuối cùng.
- Escape bằng `htmlspecialchars()` trong PHP; trong JavaScript dùng `textContent`, không chèn dữ liệu người dùng bằng `innerHTML`.
- Không hiển thị lỗi DB hoặc stack trace cho người dùng; ghi vào log.
- Mật khẩu DB và SMTP nằm trong `.env`, không commit lên Git.

---

## 9. CRUD và giao diện

### 9.1. Giao diện tối thiểu cho từng nhóm bảng

| Nhóm | Giao diện tối thiểu | Điểm cần kiểm tra |
| --- | --- | --- |
| Tài khoản/ngành/sinh viên | Danh sách, tìm kiếm, form tạo/sửa, xem chi tiết | Email/mã sinh viên không trùng; vai trò hợp lệ (BR-20) |
| Kỳ thực tập | Danh sách, form cấu hình thời gian, trọng số, ngưỡng | Ngày hợp lệ; trọng số tổng 100 |
| Công ty/chỉ tiêu/vị trí | Danh sách vị trí, bộ lọc, trang chi tiết, form CRUD, chỉ tiêu theo kỳ | Mã số thuế không trùng; công ty đang hoạt động; chỉ tiêu dương và không thấp hơn số đơn đã duyệt; có ít nhất một ngành |
| Đề xuất/đăng ký | Danh sách của sinh viên; hàng đợi duyệt và form đăng ký thay của Admin; trang chi tiết | Đủ các quy tắc BR-01 đến BR-04, BR-13, BR-24, BR-25 |
| Phân công | Form sinh viên đề xuất giảng viên; danh sách assignment; form gán giảng viên và supervisor, có hiện giảng viên được đề xuất và số sinh viên đang phụ trách | Đơn đã được duyệt; đúng vai trò; đúng công ty; có lý do khi khác đề xuất (BR-26) |
| Milestone/nhật ký | Danh sách milestone; dòng thời gian nhật ký theo tuần; chi tiết có phản hồi | Không trùng tuần; đúng thời gian nhận (BR-23); chỉ cho sửa theo trạng thái |
| Thông báo | Danh sách, đánh dấu đã đọc, xóa; form thông báo chung của Admin | Người dùng chỉ thao tác thông báo của mình |
| Đánh giá/điểm | Form nhập điểm; bảng điểm; form điều chỉnh; nút công bố | Điểm 0–100; không tính điểm trước ngày chốt nhật ký; không công bố khi thiếu phiếu |

### 9.2. CRUD của các bảng đặc biệt

Đề yêu cầu mỗi bảng có đủ CRUD. Các bảng dưới đây không có trang CRUD thông thường, nên cách thực hiện được quy định rõ:

| Bảng | Create | Update | Delete |
| --- | --- | --- | --- |
| `position_programs` | Chọn ngành trong form vị trí | Đổi lựa chọn | Bỏ chọn ngành |
| `company_semester_quotas` | Trong trang chi tiết công ty | Đổi chỉ tiêu, không thấp hơn số đã duyệt | Xóa dòng, chỉ còn áp dụng chỉ tiêu vị trí |
| `internship_applications` | Sinh viên hoặc Admin gửi | Sửa lời nhắn khi `PENDING`; đề xuất giảng viên trước khi phân công; duyệt/từ chối | Rút hoặc hủy (đổi trạng thái) |
| `internship_assignments` | Từ đơn đã duyệt | Đổi người hướng dẫn, ngày; đánh dấu `INCOMPLETE` hoặc mở lại, kèm lý do | Hủy kèm lý do (đổi trạng thái) |
| `journal_feedback` | Giảng viên nhận xét | Đến khi sinh viên gửi lại | Như cột Update |
| `notifications` | Hệ thống, hoặc thông báo chung của Admin | Đánh dấu đã đọc | Chủ sở hữu xóa |
| `company_evaluations`, `lecturer_evaluations` | Người chấm lưu nháp | Khi còn `DRAFT` | Khi còn `DRAFT` |
| `final_grades` | Tính điểm | Điều chỉnh kèm lý do | Chỉ khi chưa công bố |

**Quy tắc xóa:** dữ liệu nháp hoặc chưa được tham chiếu thì xóa thật. Dữ liệu chính thức đã duyệt/đã gửi thì đổi trạng thái thay vì xóa vật lý. Khi trình bày, giải thích đây là lựa chọn bảo toàn hồ sơ học vụ.

### 9.3. Thiết kế giao diện

Đây là môn Multimedia Design, nên giao diện là một phần sản phẩm chứ không làm sau cùng.

- **Wireframe trước khi code** cho 6 màn hình: đăng nhập, dashboard, danh sách vị trí, chi tiết đơn, dòng thời gian nhật ký, bảng điểm.
- **Màu:** một màu chính, một màu nhấn và thang màu xám; khai báo bằng CSS variables trong một file.
- **Màu trạng thái dùng thống nhất toàn hệ thống:** xám `DRAFT`, vàng `PENDING`/`SUBMITTED`, cam `NEEDS_REVISION`/`NEEDS_INFO`, xanh lá `APPROVED`/`PASSED`, đỏ `REJECTED`/`FAILED`/có nguy cơ. Luôn kèm chữ, không chỉ dựa vào màu.
- **Font:** một font hỗ trợ đầy đủ tiếng Việt, ví dụ Be Vietnam Pro hoặc Inter.
- **Bố cục:** sidebar trên desktop, menu thu gọn trên mobile; bảng dữ liệu chuyển thành dạng thẻ ở màn hình nhỏ.
- **Mọi màn hình dữ liệu** có đủ trạng thái đang tải, trống, lỗi và thành công.
- **Truy cập:** độ tương phản chữ tối thiểu 4.5:1; form có `label`; thao tác được bằng bàn phím.

---

## 10. Thứ tự ưu tiên

### Mức 1 — Bắt buộc

1. Lõi hệ thống: router, Singleton DB, phân quyền ba tầng, CSRF, định dạng JSON, layout và `api.js`.
2. CRUD tài khoản, ngành, sinh viên, kỳ, công ty, chỉ tiêu và vị trí qua REST API.
3. Sinh viên đăng ký/rút đơn; nhà trường đăng ký thay; đề xuất công ty; Admin duyệt; đủ kiểm tra **ngành**, thời gian, điều kiện và chỉ tiêu.
4. Sinh viên đề xuất giảng viên; Admin phân công giảng viên và người hướng dẫn công ty.
5. Milestone, nhật ký tuần và phản hồi.
6. Kiểm tra tuân thủ: nhắc nhở, cảnh báo, danh sách nguy cơ kèm lý do, nhắc chấm điểm.
7. Hai phiếu điểm; tính, điều chỉnh và công bố điểm.
8. Dashboard và báo cáo; ERD; `schema.sql` và `seed.sql`.

### Mức 2 — Điểm cộng, làm khi Mức 1 đã chạy trọn luồng

9. Xuất PDF/Excel.
10. Gửi email qua SMTP.
11. Biểu đồ trên dashboard.

### Chỉ làm nếu còn thời gian

- `application_status_history` để lưu toàn bộ lịch sử thay đổi trạng thái.
- `journal_attachments` để đính kèm tài liệu.
- Import CSV danh sách sinh viên.

**Nếu bị trễ**, cắt theo thứ tự: biểu đồ → email → Excel (giữ PDF). Không cắt REST API, kiểm tra ngành/chỉ tiêu hoặc kiểm tra tuân thủ.

---

## 11. Kịch bản demo

Một kỳ vừa tạo không thể có nhật ký bị thiếu của các tuần trước, nên demo dùng ba kỳ đã chuẩn bị sẵn trong seed data:

| Kỳ | Tình trạng | Dùng để demo |
| --- | --- | --- |
| A | Đang mở đăng ký | Tìm vị trí, đăng ký, đề xuất, duyệt |
| B | Đang thực tập, đã qua 6 tuần | Nhật ký, phản hồi, cảnh báo |
| C | Kết thúc 3 tuần trước, đã qua ngày chốt nhật ký, chưa công bố điểm | Nhắc chấm điểm, chấm điểm, tính điểm, công bố |

1. **Kỳ A.** Admin mở cấu hình kỳ: trọng số 60/40 và ngưỡng cảnh báo.
2. Sinh viên tìm vị trí và gửi đơn vào vị trí **không đúng ngành**: backend từ chối và nêu lý do.
3. Sinh viên gửi đơn vào vị trí đã hết chỉ tiêu: bị từ chối. Gửi đơn hợp lệ: thành công.
4. Admin đăng ký thay một sinh viên khác vào công ty đối tác; duyệt một đề xuất công ty và cho thấy công ty, vị trí, đơn được tạo cùng lúc.
5. Sinh viên đề xuất giảng viên hướng dẫn. Admin duyệt đơn, phân công theo đề xuất và gán người hướng dẫn doanh nghiệp.
6. **Kỳ B.** Sinh viên gửi nhật ký; giảng viên yêu cầu sửa; sinh viên gửi lại; giảng viên duyệt. Không tải lại trang.
7. Chạy kiểm tra tuân thủ; mở danh sách nguy cơ có lý do cụ thể; cho xem thông báo và email.
8. **Kỳ C.** Company Supervisor và Lecturer nhập điểm. Trước khi đủ hai phiếu, hệ thống hiển thị `PENDING`.
9. Tính điểm, công bố, xuất PDF/Excel. Cho thấy một sinh viên điểm cao nhưng **không đạt vì thiếu nhật ký**.
10. Sửa ID trên URL để xem hồ sơ người khác: hệ thống trả về 403.

---

## 12. Dữ liệu demo và kiểm thử

### 12.1. Seed data

Ngày trong `seed.sql` tính **tương đối theo ngày chạy**, ví dụ `CURDATE() - INTERVAL 6 WEEK`, để dữ liệu luôn đúng tình trạng vào hôm thuyết trình.

- 1 Admin, 3 Lecturer, 4 Company Supervisor, 12–15 Student thuộc ít nhất 3 ngành, trong đó có 1 sinh viên không đủ điều kiện.
- 3 kỳ A, B, C như mục 11. Kỳ C kết thúc 3 tuần trước ngày chạy, vì điểm chỉ tính được sau ngày chốt nhật ký (10 ngày).
- 4–5 công ty, 8–10 vị trí; có vị trí đã đủ chỗ và công ty đã đủ chỉ tiêu dù vị trí còn chỗ.
- Đề xuất ở đủ trạng thái `PENDING`, `NEEDS_INFO`, `APPROVED`, `REJECTED`, `WITHDRAWN`.
- Đơn ở đủ trạng thái, có ít nhất một đơn do Admin đăng ký thay trong hạn và một đơn đăng ký thay ngoài hạn.
- Có assignment theo đúng giảng viên sinh viên đề xuất, một assignment Admin chọn người khác kèm lý do, và một assignment sinh viên không đề xuất ai.
- Nhật ký ở đủ bốn trạng thái; có sinh viên nộp đều, nộp trễ, thiếu 2 tuần và lâu không cập nhật.
- Kỳ C: một assignment đủ hai phiếu, một assignment thiếu một phiếu, một sinh viên điểm cao nhưng `journal_rate` dưới 80%.

### 12.2. Kiểm thử chấp nhận

| # | Tình huống | Kết quả mong đợi | Quy tắc |
| --- | --- | --- | --- |
| 1 | Sinh viên không đủ điều kiện gửi đơn | Từ chối | BR-01 |
| 2 | Sinh viên gửi đơn trước ngày mở, sau ngày đóng, sau hạn của vị trí | Từ chối cả ba | BR-02 |
| 3 | Vị trí hết chỗ; công ty hết chỉ tiêu nhưng vị trí còn chỗ | Từ chối cả hai | BR-03 |
| 4 | Hai Admin duyệt cùng lúc cho chỗ cuối cùng | Chỉ một đơn được duyệt | BR-03 |
| 5 | Đã có đơn chờ, gửi thêm đơn; rút đơn rồi gửi lại | Từ chối; thành công | BR-04 |
| 6 | Gán supervisor của công ty khác, hoặc gán sinh viên làm giảng viên | Từ chối | BR-05 |
| 7 | Tạo hai nhật ký cho cùng một tuần | Từ chối | BR-06 |
| 8 | Sửa nhật ký đã `APPROVED` | Từ chối | BR-07 |
| 9 | Tạo phiếu điểm thứ hai, hoặc chấm sinh viên không phụ trách | Từ chối | BR-08 |
| 10 | Nhập điểm −1, 101, chữ; gửi khi trống điểm | Từ chối | BR-09 |
| 11 | Công bố khi thiếu một phiếu điểm | Từ chối, hiển thị `PENDING` | BR-10 |
| 12 | Trọng số 60/50; điểm 82 và 90 với trọng số 60/40 | Từ chối; ra 85.2 | BR-11 |
| 13 | Sửa ID trên URL/API để xem hồ sơ người khác | 403 | BR-12 |
| 14 | Sinh viên sai ngành tự gửi đơn; Admin gửi thay sinh viên sai ngành | Từ chối cả hai | BR-13, BR-14 |
| 15 | Duyệt đề xuất khi email người liên hệ thuộc công ty khác; khi email là supervisor sẵn có của đúng công ty | Không tạo gì cả, báo lỗi; thành công, dùng lại tài khoản | BR-15 |
| 16 | Điểm 90 nhưng `journal_rate` 70% | `FAILED` | BR-16 |
| 17 | Điều chỉnh điểm đã công bố | Giữ điểm gốc, lưu người, lý do | BR-17 |
| 18 | Chạy kiểm tra tuân thủ hai lần trong ngày | Không có thông báo trùng | BR-18 |
| 19 | Sửa ngày bắt đầu khi đã có nhật ký | Từ chối | BR-19 |
| 20 | Gửi request không có CSRF token | 403 | Bảo mật |
| 21 | Tạo tài khoản với vai trò `admin` (chữ thường) hoặc `GUEST`; supervisor không có công ty; đổi vai trò của sinh viên đã có đơn | Từ chối cả bốn | BR-20 |
| 22 | Hủy assignment nhưng không ghi lý do | Từ chối | BR-21 |
| 23 | Thêm công ty trùng mã số thuế; thêm hai công ty nước ngoài không có mã số thuế | Từ chối; thành công | BR-22 |
| 24 | Duyệt đề xuất của sinh viên đang có đơn chờ; duyệt đề xuất gửi đúng hạn sau ngày đóng đăng ký | Từ chối; thành công | BR-15 |
| 25 | Tạo nhật ký cho tuần chưa bắt đầu; cho tuần vượt tổng số tuần; gửi lần đầu sau hạn chót | Từ chối cả ba | BR-23 |
| 26 | Đủ hai phiếu điểm nhưng chưa qua ngày chốt nhật ký thì tính điểm | Từ chối, hiển thị `PENDING` | BR-10 |
| 27 | Chạy kiểm tra tuân thủ 15 ngày sau khi kết thúc thực tập; sinh viên đã nộp đủ nhật ký; công ty chưa chấm | Sinh viên không bị cảnh báo; người chấm được nhắc lại; Admin được báo | Mục 5.2 |
| 28 | Sau ngày đóng đăng ký, Admin đăng ký thay: không ghi lý do; có lý do; có lý do nhưng sai ngành | Từ chối; thành công; từ chối | BR-24, BR-13 |
| 29 | Gửi đề xuất thứ hai khi còn một đề xuất đang mở; rút rồi gửi lại; duyệt đơn của sinh viên đang có đề xuất mở | Từ chối; thành công; đề xuất tự chuyển `WITHDRAWN` | BR-25 |
| 30 | Đề xuất một người không phải giảng viên; Admin chọn giảng viên khác mà không ghi lý do; phân công khi sinh viên không đề xuất ai | Từ chối; từ chối; thành công | BR-26 |
| 31 | Duyệt đơn lấy chỗ cuối cùng khi vị trí còn đơn chờ khác | Các đơn kia vẫn `PENDING`, sinh viên nhận thông báo hết chỗ | BR-03 |
| 32 | Mở lại assignment `INCOMPLETE`: không ghi lý do; có lý do; khi kỳ đã `CLOSED` | Từ chối; thành công; từ chối | BR-21 |

---

## 13. Tóm tắt và việc cần xác nhận

Trọng tâm của dự án là **quy trình thực tập và tính toàn vẹn dữ liệu**, trình bày trên một REST API và giao diện hoàn chỉnh. Ba điểm nổi bật khi thuyết trình:

1. **Kiểm tra nghiệp vụ thật ở backend:** ngành học, thời gian, chỉ tiêu (kể cả khi duyệt đồng thời) và quyền truy cập.
2. **Theo dõi tiến độ có ý nghĩa:** ngưỡng cấu hình được, cảnh báo có lý do, và thiếu nhật ký ảnh hưởng đến kết quả đạt.
3. **Điểm minh bạch:** trọng số theo kỳ, bản chụp cấu hình, điều chỉnh có truy vết.

**Nên hỏi giảng viên:**

1. CRUD trong form cha và "hủy/lưu trữ" thay cho xóa hồ sơ chính thức có được chấp nhận không?
2. Các mức điểm cộng được cộng dồn thế nào, có giới hạn tối đa không? Hai bảng trong đề ghi khác nhau cho AJAX.
3. "Đánh giá Doanh nghiệp" chỉ là doanh nghiệp chấm sinh viên, hay còn cần sinh viên đánh giá doanh nghiệp? Bản này chỉ làm phần đầu.
4. Có được dùng thư viện Composer cho PDF và Excel không? Đề đã nêu PHPMailer.

**Nhóm cần xác nhận:**

1. Các giá trị ngưỡng ở mục 5.2, gồm hai ngưỡng mới: nhận nộp trễ 7 ngày và hạn chấm điểm 14 ngày.
2. Theo quy định của trường, giảng viên được đề xuất có phải **đồng ý** trước không, và mỗi giảng viên có **giới hạn số sinh viên** không? Bản này để Admin quyết định và chưa có hai quy tắc đó.
3. Ngôn ngữ giao diện: tiếng Việt hay tiếng Anh.
