<?php

declare(strict_types=1);

use App\Core\Url;
use App\Core\View;
?>
<!-- Admin Dashboard Frame (M4-09; live numbers hydrated in M4-13, FR-25) -->
<section class="dash-bento-hero" aria-label="Thông tin kỳ thực tập và chỉ số ưu tiên">
    <div class="dash-hero-card">
        <img class="dash-hero-art" src="<?= View::e(Url::to('/assets/images/hero-role-admin.svg')) ?>" alt="" aria-hidden="true">
        <div class="dash-hero-fade" aria-hidden="true"></div>

        <div class="dash-hero-inner">
            <div class="dash-hero-head">
                <div id="dash-semester-badge">
                    <?= View::render('layouts/status-badge', ['status' => 'DRAFT', 'label' => 'Đang tải kỳ']) ?>
                </div>
                <h2 class="dash-hero-title" id="dash-semester-name">Kỳ thực tập hiện tại</h2>
            </div>

            <div class="dash-hero-meta">
                <div class="dash-meta-item">
                    <span>Thời gian thực tập</span>
                    <strong class="tabular-nums" id="dash-internship-dates">—</strong>
                </div>
                <div class="dash-meta-item">
                    <span>Hạn đăng ký / đề xuất</span>
                    <strong class="tabular-nums" id="dash-reg-close">—</strong>
                </div>
                <div class="dash-meta-item">
                    <span>Trọng số chấm điểm</span>
                    <strong class="tabular-nums" id="dash-weights">—</strong>
                </div>
                <div class="dash-meta-item">
                    <span>Điểm đạt tối thiểu</span>
                    <strong class="tabular-nums" id="dash-passing-score">—</strong>
                </div>
            </div>
        </div>

        <div class="dash-hero-actions">
            <a class="btn-pill-primary" href="<?= View::e(Url::to('/semesters')) ?>">
                <i class="bi bi-calendar3" aria-hidden="true"></i>
                Quản lý kỳ thực tập
            </a>
            <a class="btn-pill-outline" href="<?= View::e(Url::to('/applications')) ?>">
                Xem đơn đăng ký
            </a>
        </div>
    </div>

    <div class="dash-kpi-stack">
        <a class="dash-kpi-card" href="<?= View::e(Url::to('/applications')) ?>">
            <div class="dash-kpi-copy">
                <span class="dash-kpi-label">Đơn &amp; đề xuất chờ duyệt</span>
                <span class="dash-kpi-value tabular-nums" data-metric="pending_approvals">—</span>
                <span class="dash-kpi-link">Mở hàng đợi duyệt <span aria-hidden="true">→</span></span>
            </div>
            <img class="dash-kpi-obj" src="<?= View::e(Url::to('/assets/images/obj-3d-clipboard.png')) ?>" alt="" aria-hidden="true">
        </a>

        <div class="dash-kpi-subgrid">
            <a class="dash-kpi-card" href="<?= View::e(Url::to('/positions')) ?>">
                <div class="dash-kpi-copy">
                    <span class="dash-kpi-label">Vị trí còn chỗ</span>
                    <span class="dash-kpi-value tabular-nums" data-metric="open_positions">—</span>
                    <span class="dash-kpi-link">Xem vị trí</span>
                </div>
                <img class="dash-kpi-obj" src="<?= View::e(Url::to('/assets/images/obj-3d-briefcase.png')) ?>" alt="" aria-hidden="true">
            </a>

            <a class="dash-kpi-card is-risk" href="<?= View::e(Url::to('/compliance/at-risk')) ?>">
                <div class="dash-kpi-copy">
                    <span class="dash-kpi-label">SV có nguy cơ</span>
                    <span class="dash-kpi-value tabular-nums" data-metric="at_risk_students">—</span>
                    <span class="dash-kpi-link">Xem cảnh báo</span>
                </div>
                <img class="dash-kpi-obj" src="<?= View::e(Url::to('/assets/images/obj-3d-alert.png')) ?>" alt="" aria-hidden="true">
            </a>
        </div>
    </div>
</section>

<section class="dash-section" aria-label="Phân hệ chính">
    <div class="dash-module-grid">
        <a class="dash-module-card" href="<?= View::e(Url::to('/positions')) ?>">
            <div class="dash-module-copy">
                <strong>Vị trí thực tập</strong>
                <span>Tìm kiếm, chỉ tiêu &amp; ngành học</span>
            </div>
            <span class="dash-module-arrow">Khám phá <span aria-hidden="true">→</span></span>
            <img class="dash-module-obj" src="<?= View::e(Url::to('/assets/images/obj-3d-briefcase.png')) ?>" alt="" aria-hidden="true">
        </a>

        <a class="dash-module-card" href="<?= View::e(Url::to('/assignments')) ?>">
            <div class="dash-module-copy">
                <strong>Đơn &amp; Phân công</strong>
                <span>Duyệt đơn &amp; gán GV/DN</span>
            </div>
            <span class="dash-module-arrow">Mở phân công <span aria-hidden="true">→</span></span>
            <img class="dash-module-obj" src="<?= View::e(Url::to('/assets/images/obj-3d-clipboard.png')) ?>" alt="" aria-hidden="true">
        </a>

        <a class="dash-module-card" href="<?= View::e(Url::to('/evaluations')) ?>">
            <div class="dash-module-copy">
                <strong>Phiếu đánh giá</strong>
                <span>Theo dõi &amp; mở lại phiếu DN/GV</span>
            </div>
            <span class="dash-module-arrow">Xem phiếu điểm <span aria-hidden="true">→</span></span>
            <img class="dash-module-obj" src="<?= View::e(Url::to('/assets/images/obj-iso-journal.svg')) ?>" alt="" aria-hidden="true">
        </a>

        <a class="dash-module-card" href="<?= View::e(Url::to('/final-grades')) ?>">
            <div class="dash-module-copy">
                <strong>Bảng điểm &amp; Báo cáo</strong>
                <span>Tính điểm &amp; xuất PDF / Excel</span>
            </div>
            <span class="dash-module-arrow">Xem kết quả <span aria-hidden="true">→</span></span>
            <img class="dash-module-obj" src="<?= View::e(Url::to('/assets/images/obj-iso-grades.svg')) ?>" alt="" aria-hidden="true">
        </a>
    </div>

    <div class="dash-shortcut-bar">
        <span class="dash-shortcut-label">Truy cập nhanh:</span>
        <a class="dash-shortcut-pill" href="<?= View::e(Url::to('/users')) ?>">Tài khoản</a>
        <a class="dash-shortcut-pill" href="<?= View::e(Url::to('/programs')) ?>">Chương trình học</a>
        <a class="dash-shortcut-pill" href="<?= View::e(Url::to('/semesters')) ?>">Kỳ thực tập</a>
        <a class="dash-shortcut-pill" href="<?= View::e(Url::to('/companies')) ?>">Doanh nghiệp</a>
        <a class="dash-shortcut-pill" href="<?= View::e(Url::to('/proposals')) ?>">Duyệt đề xuất</a>
        <a class="dash-shortcut-pill" href="<?= View::e(Url::to('/compliance/at-risk')) ?>">Sinh viên nguy cơ</a>
        <a class="dash-shortcut-pill" href="<?= View::e(Url::to('/reports')) ?>">Xuất báo cáo</a>
    </div>
</section>

<section class="dash-panel-grid" aria-label="Tiến độ và thông báo">
    <div class="app-card dash-panel">
        <div class="dash-panel-head">
            <div>
                <h2>Tiến độ bố trí &amp; Tuân thủ (FR-25)</h2>
                <p>Số liệu tổng hợp trực tiếp theo kỳ thực tập đang chọn.</p>
            </div>
            <a class="dash-text-link" href="<?= View::e(Url::to('/final-grades')) ?>">Bảng điểm <span aria-hidden="true">→</span></a>
        </div>
        <div class="dash-metric-list">
            <div class="dash-metric-row">
                <span>Đã bố trí thực tập</span>
                <strong class="tabular-nums" data-metric="assigned_students">—</strong>
            </div>
            <div class="dash-metric-row">
                <span>Chưa bố trí thực tập</span>
                <strong class="tabular-nums" data-metric="unassigned_students">—</strong>
            </div>
            <div class="dash-metric-row">
                <span>Hoàn thành nhật ký</span>
                <strong class="tabular-nums" data-metric="journal_completion_rate">—</strong>
            </div>
            <div class="dash-metric-row">
                <span>Điểm đã công bố</span>
                <strong class="tabular-nums" data-metric="published_grades">—</strong>
            </div>
        </div>
    </div>

    <div class="app-card dash-panel">
        <div class="dash-panel-head">
            <div>
                <h2>Thông báo &amp; Nhắc việc mới</h2>
                <p>Cập nhật hệ thống và nhắc nhở quá hạn.</p>
            </div>
            <a class="dash-text-link" href="<?= View::e(Url::to('/notifications')) ?>">Xem tất cả <span aria-hidden="true">→</span></a>
        </div>
        <div class="dash-placeholder-box" data-slot="notifications">
            <i class="bi bi-bell" aria-hidden="true"></i>
            <div>
                <strong>Chưa tải danh sách nhắc việc</strong>
                <span>Số liệu tự động và thông báo mới nhất sẽ được đồng bộ tại bước M4-13.</span>
            </div>
        </div>
    </div>
</section>

<section class="app-card dash-panel" aria-label="Sinh viên có nguy cơ không đạt">
    <div class="dash-panel-head">
        <div>
            <h2>Sinh viên có nguy cơ không đạt (FR-18)</h2>
            <p>Theo dõi các trường hợp thiếu nhật ký, không cập nhật hoặc trễ hạn chỉnh sửa.</p>
        </div>
        <a class="dash-text-link" href="<?= View::e(Url::to('/compliance/at-risk')) ?>">Mở danh sách <span aria-hidden="true">→</span></a>
    </div>
    <div class="dash-empty-frame" data-slot="at_risk_table">
        <img src="<?= View::e(Url::to('/assets/images/empty-state.png')) ?>" alt="" aria-hidden="true">
        <div>
            <strong>Khung theo dõi sẵn sàng</strong>
            <p>Danh sách sinh viên có nguy cơ kèm lý do chi tiết sẽ được nạp tự động từ hệ thống ở bước M4-13.</p>
        </div>
    </div>
</section>
