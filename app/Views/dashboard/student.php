<?php

declare(strict_types=1);

use App\Core\Url;
use App\Core\View;
?>
<!-- Student Dashboard Frame (M4-09; live numbers hydrated in M4-13, FR-25) -->
<section class="dash-bento-hero" aria-label="Thông tin kỳ thực tập và tiến độ cá nhân">
    <div class="dash-hero-card">
        <img class="dash-hero-art" src="<?= View::e(Url::to('/assets/images/hero-campus.jpg')) ?>" alt="" aria-hidden="true">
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
            <a class="btn-pill-primary" href="<?= View::e(Url::to('/journals')) ?>">
                <i class="bi bi-journal-text" aria-hidden="true"></i>
                Nhật ký tuần
            </a>
            <a class="btn-pill-outline" href="<?= View::e(Url::to('/positions')) ?>">
                Tìm vị trí thực tập
            </a>
        </div>
    </div>

    <div class="dash-kpi-stack">
        <a class="dash-kpi-card" href="<?= View::e(Url::to('/journals')) ?>">
            <div class="dash-kpi-copy">
                <span class="dash-kpi-label">Tiến độ nhật ký tuần</span>
                <span class="dash-kpi-value tabular-nums" data-metric="journal_progress">—</span>
                <span class="dash-kpi-link">Mở nhật ký tuần <span aria-hidden="true">→</span></span>
            </div>
            <img class="dash-kpi-obj" src="<?= View::e(Url::to('/assets/images/obj-iso-journal.svg')) ?>" alt="" aria-hidden="true">
        </a>

        <div class="dash-kpi-subgrid">
            <a class="dash-kpi-card" href="<?= View::e(Url::to('/applications')) ?>">
                <div class="dash-kpi-copy">
                    <span class="dash-kpi-label">Đơn của tôi</span>
                    <span class="dash-kpi-value tabular-nums" data-metric="my_applications">—</span>
                    <span class="dash-kpi-link">Xem trạng thái</span>
                </div>
                <img class="dash-kpi-obj" src="<?= View::e(Url::to('/assets/images/obj-3d-clipboard.png')) ?>" alt="" aria-hidden="true">
            </a>

            <a class="dash-kpi-card" href="<?= View::e(Url::to('/my-result')) ?>">
                <div class="dash-kpi-copy">
                    <span class="dash-kpi-label">Kết quả cuối kỳ</span>
                    <span class="dash-kpi-value tabular-nums" data-metric="my_final_grade">—</span>
                    <span class="dash-kpi-link">Xem bảng điểm</span>
                </div>
                <img class="dash-kpi-obj" src="<?= View::e(Url::to('/assets/images/obj-iso-grades.svg')) ?>" alt="" aria-hidden="true">
            </a>
        </div>
    </div>
</section>

<section class="dash-section" aria-label="Lối tắt sinh viên">
    <div class="dash-module-grid">
        <a class="dash-module-card" href="<?= View::e(Url::to('/positions')) ?>">
            <div class="dash-module-copy">
                <strong>Vị trí thực tập</strong>
                <span>Khám phá doanh nghiệp &amp; chỉ tiêu</span>
            </div>
            <span class="dash-module-arrow">Xem danh sách <span aria-hidden="true">→</span></span>
            <img class="dash-module-obj" src="<?= View::e(Url::to('/assets/images/obj-3d-briefcase.png')) ?>" alt="" aria-hidden="true">
        </a>

        <a class="dash-module-card" href="<?= View::e(Url::to('/applications')) ?>">
            <div class="dash-module-copy">
                <strong>Đơn của tôi</strong>
                <span>Theo dõi duyệt đơn &amp; phân công</span>
            </div>
            <span class="dash-module-arrow">Mở đơn đăng ký <span aria-hidden="true">→</span></span>
            <img class="dash-module-obj" src="<?= View::e(Url::to('/assets/images/obj-3d-clipboard.png')) ?>" alt="" aria-hidden="true">
        </a>

        <a class="dash-module-card" href="<?= View::e(Url::to('/proposals')) ?>">
            <div class="dash-module-copy">
                <strong>Đề xuất công ty</strong>
                <span>Gửi đề xuất doanh nghiệp tự tìm</span>
            </div>
            <span class="dash-module-arrow">Quản lý đề xuất <span aria-hidden="true">→</span></span>
            <img class="dash-module-obj" src="<?= View::e(Url::to('/assets/images/obj-iso-journal.svg')) ?>" alt="" aria-hidden="true">
        </a>

        <a class="dash-module-card" href="<?= View::e(Url::to('/my-result')) ?>">
            <div class="dash-module-copy">
                <strong>Kết quả cuối kỳ</strong>
                <span>Xem điểm sau khi được công bố</span>
            </div>
            <span class="dash-module-arrow">Xem kết quả <span aria-hidden="true">→</span></span>
            <img class="dash-module-obj" src="<?= View::e(Url::to('/assets/images/obj-iso-grades.svg')) ?>" alt="" aria-hidden="true">
        </a>
    </div>
</section>

<section class="dash-panel-grid" aria-label="Thông tin thực tập và thông báo">
    <div class="app-card dash-panel">
        <div class="dash-panel-head">
            <div>
                <h2>Thông tin thực tập hiện tại</h2>
                <p>Phân công chính thức và mốc nộp nhật ký kế tiếp.</p>
            </div>
            <a class="dash-text-link" href="<?= View::e(Url::to('/journals')) ?>">Mở nhật ký <span aria-hidden="true">→</span></a>
        </div>
        <div class="dash-metric-list">
            <div class="dash-metric-row">
                <span>Vị trí thực tập</span>
                <strong data-metric="my_position">—</strong>
            </div>
            <div class="dash-metric-row">
                <span>Doanh nghiệp tiếp nhận</span>
                <strong data-metric="my_company">—</strong>
            </div>
            <div class="dash-metric-row">
                <span>Giảng viên hướng dẫn</span>
                <strong data-metric="my_lecturer">—</strong>
            </div>
            <div class="dash-metric-row">
                <span>Hạn nộp nhật ký kế tiếp</span>
                <strong class="tabular-nums" data-metric="next_journal_due">—</strong>
            </div>
        </div>
    </div>

    <div class="app-card dash-panel">
        <div class="dash-panel-head">
            <div>
                <h2>Thông báo mới nhất</h2>
                <p>Kết quả duyệt đơn, phản hồi nhật ký và nhắc nộp bài.</p>
            </div>
            <a class="dash-text-link" href="<?= View::e(Url::to('/notifications')) ?>">Xem tất cả <span aria-hidden="true">→</span></a>
        </div>
        <div class="dash-placeholder-box" data-slot="notifications">
            <i class="bi bi-bell" aria-hidden="true"></i>
            <div>
                <strong>Chưa tải thông báo mới</strong>
                <span>Danh sách thông báo và nhắc nộp nhật ký sẽ được hiển thị tại bước M4-13.</span>
            </div>
        </div>
    </div>
</section>
