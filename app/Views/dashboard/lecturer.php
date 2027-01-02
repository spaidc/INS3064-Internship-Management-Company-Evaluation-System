<?php

declare(strict_types=1);

use App\Core\Url;
use App\Core\View;
?>
<!-- Lecturer Dashboard Frame (M4-09; live numbers hydrated in M4-13, FR-25) -->
<section class="dash-bento-hero" aria-label="Thông tin kỳ thực tập và nhiệm vụ giảng viên">
    <div class="dash-hero-card">
        <img class="dash-hero-art" src="<?= View::e(Url::to('/assets/images/hero-role-lecturer.svg')) ?>" alt="" aria-hidden="true">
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
                <i class="bi bi-journal-check" aria-hidden="true"></i>
                Duyệt nhật ký tuần
            </a>
            <a class="btn-pill-outline" href="<?= View::e(Url::to('/lecturer-evaluations')) ?>">
                Chấm điểm sinh viên
            </a>
        </div>
    </div>

    <div class="dash-kpi-stack">
        <a class="dash-kpi-card" href="<?= View::e(Url::to('/journals')) ?>">
            <div class="dash-kpi-copy">
                <span class="dash-kpi-label">Nhật ký chờ phản hồi</span>
                <span class="dash-kpi-value tabular-nums" data-metric="journals_pending_review">—</span>
                <span class="dash-kpi-link">Mở danh sách duyệt <span aria-hidden="true">→</span></span>
            </div>
            <img class="dash-kpi-obj" src="<?= View::e(Url::to('/assets/images/obj-iso-journal.svg')) ?>" alt="" aria-hidden="true">
        </a>

        <div class="dash-kpi-subgrid">
            <a class="dash-kpi-card" href="<?= View::e(Url::to('/assignments')) ?>">
                <div class="dash-kpi-copy">
                    <span class="dash-kpi-label">Sinh viên phụ trách</span>
                    <span class="dash-kpi-value tabular-nums" data-metric="assigned_students">—</span>
                    <span class="dash-kpi-link">Xem danh sách</span>
                </div>
                <img class="dash-kpi-obj" src="<?= View::e(Url::to('/assets/images/obj-3d-clipboard.png')) ?>" alt="" aria-hidden="true">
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

<section class="dash-section" aria-label="Công việc giảng viên">
    <div class="dash-module-grid">
        <a class="dash-module-card" href="<?= View::e(Url::to('/assignments')) ?>">
            <div class="dash-module-copy">
                <strong>Sinh viên phụ trách</strong>
                <span>Danh sách SV &amp; doanh nghiệp thực tập</span>
            </div>
            <span class="dash-module-arrow">Xem phân công <span aria-hidden="true">→</span></span>
            <img class="dash-module-obj" src="<?= View::e(Url::to('/assets/images/obj-3d-briefcase.png')) ?>" alt="" aria-hidden="true">
        </a>

        <a class="dash-module-card" href="<?= View::e(Url::to('/journals')) ?>">
            <div class="dash-module-copy">
                <strong>Duyệt nhật ký</strong>
                <span>Nhận xét &amp; yêu cầu chỉnh sửa</span>
            </div>
            <span class="dash-module-arrow">Mở nhật ký <span aria-hidden="true">→</span></span>
            <img class="dash-module-obj" src="<?= View::e(Url::to('/assets/images/obj-iso-journal.svg')) ?>" alt="" aria-hidden="true">
        </a>

        <a class="dash-module-card" href="<?= View::e(Url::to('/lecturer-evaluations')) ?>">
            <div class="dash-module-copy">
                <strong>Chấm điểm sinh viên</strong>
                <span>Lưu nháp &amp; gửi phiếu đánh giá GV</span>
            </div>
            <span class="dash-module-arrow">Mở bảng chấm <span aria-hidden="true">→</span></span>
            <img class="dash-module-obj" src="<?= View::e(Url::to('/assets/images/obj-iso-grades.svg')) ?>" alt="" aria-hidden="true">
        </a>

        <a class="dash-module-card" href="<?= View::e(Url::to('/compliance/at-risk')) ?>">
            <div class="dash-module-copy">
                <strong>Sinh viên có nguy cơ</strong>
                <span>Theo dõi cảnh báo tuân thủ nhật ký</span>
            </div>
            <span class="dash-module-arrow">Xem cảnh báo <span aria-hidden="true">→</span></span>
            <img class="dash-module-obj" src="<?= View::e(Url::to('/assets/images/obj-3d-alert.png')) ?>" alt="" aria-hidden="true">
        </a>
    </div>
</section>

<section class="dash-panel-grid" aria-label="Tiến độ chấm điểm và lưu ý">
    <div class="app-card dash-panel">
        <div class="dash-panel-head">
            <div>
                <h2>Tiến độ chấm điểm giảng viên</h2>
                <p>Tóm tắt phiếu đánh giá thuộc nhóm sinh viên bạn hướng dẫn.</p>
            </div>
            <a class="dash-text-link" href="<?= View::e(Url::to('/lecturer-evaluations')) ?>">Chấm điểm <span aria-hidden="true">→</span></a>
        </div>
        <div class="dash-metric-list">
            <div class="dash-metric-row">
                <span>Chưa bắt đầu chấm</span>
                <strong class="tabular-nums" data-metric="lecturer_eval_not_started">—</strong>
            </div>
            <div class="dash-metric-row">
                <span>Bản nháp đang lưu</span>
                <strong class="tabular-nums" data-metric="lecturer_eval_draft">—</strong>
            </div>
            <div class="dash-metric-row">
                <span>Đã gửi chính thức</span>
                <strong class="tabular-nums" data-metric="lecturer_eval_submitted">—</strong>
            </div>
        </div>
    </div>

    <div class="app-card dash-panel">
        <div class="dash-panel-head">
            <div>
                <h2>Sinh viên cần lưu ý</h2>
                <p>Các trường hợp thiếu nhật ký hoặc quá hạn chỉnh sửa phản hồi.</p>
            </div>
            <a class="dash-text-link" href="<?= View::e(Url::to('/compliance/at-risk')) ?>">Xem tất cả <span aria-hidden="true">→</span></a>
        </div>
        <div class="dash-placeholder-box" data-slot="at_risk_summary">
            <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
            <div>
                <strong>Chưa tải danh sách cảnh báo</strong>
                <span>Số liệu sinh viên cần lưu ý sẽ được nạp tự động từ hệ thống ở bước M4-13.</span>
            </div>
        </div>
    </div>
</section>
