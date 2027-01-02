<?php

declare(strict_types=1);

use App\Core\Url;
use App\Core\View;
?>
<!-- Company Supervisor Dashboard Frame (M4-09; live numbers hydrated in M4-13, FR-25) -->
<section class="dash-bento-hero" aria-label="Thông tin kỳ thực tập và nhiệm vụ doanh nghiệp">
    <div class="dash-hero-card">
        <img class="dash-hero-art" src="<?= View::e(Url::to('/assets/images/hero-role-company.svg')) ?>" alt="" aria-hidden="true">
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
            <a class="btn-pill-primary" href="<?= View::e(Url::to('/company-evaluations')) ?>">
                <i class="bi bi-clipboard-check" aria-hidden="true"></i>
                Chấm điểm doanh nghiệp
            </a>
            <a class="btn-pill-outline" href="<?= View::e(Url::to('/assignments')) ?>">
                Sinh viên hướng dẫn
            </a>
        </div>
    </div>

    <div class="dash-kpi-stack">
        <a class="dash-kpi-card" href="<?= View::e(Url::to('/company-evaluations')) ?>">
            <div class="dash-kpi-copy">
                <span class="dash-kpi-label">Phiếu đánh giá chưa gửi</span>
                <span class="dash-kpi-value tabular-nums" data-metric="pending_company_evals">—</span>
                <span class="dash-kpi-link">Mở form chấm điểm <span aria-hidden="true">→</span></span>
            </div>
            <img class="dash-kpi-obj" src="<?= View::e(Url::to('/assets/images/obj-iso-grades.svg')) ?>" alt="" aria-hidden="true">
        </a>

        <div class="dash-kpi-subgrid">
            <a class="dash-kpi-card" href="<?= View::e(Url::to('/assignments')) ?>">
                <div class="dash-kpi-copy">
                    <span class="dash-kpi-label">SV đang hướng dẫn</span>
                    <span class="dash-kpi-value tabular-nums" data-metric="supervised_students">—</span>
                    <span class="dash-kpi-link">Xem danh sách</span>
                </div>
                <img class="dash-kpi-obj" src="<?= View::e(Url::to('/assets/images/obj-3d-briefcase.png')) ?>" alt="" aria-hidden="true">
            </a>

            <a class="dash-kpi-card is-risk" href="<?= View::e(Url::to('/company-evaluations')) ?>">
                <div class="dash-kpi-copy">
                    <span class="dash-kpi-label">Quá hạn chấm điểm</span>
                    <span class="dash-kpi-value tabular-nums" data-metric="overdue_company_evals">—</span>
                    <span class="dash-kpi-link">Kiểm tra ngay</span>
                </div>
                <img class="dash-kpi-obj" src="<?= View::e(Url::to('/assets/images/obj-3d-alert.png')) ?>" alt="" aria-hidden="true">
            </a>
        </div>
    </div>
</section>

<section class="dash-section" aria-label="Công việc doanh nghiệp">
    <div class="dash-module-grid is-3col">
        <a class="dash-module-card" href="<?= View::e(Url::to('/assignments')) ?>">
            <div class="dash-module-copy">
                <strong>Sinh viên hướng dẫn</strong>
                <span>Xem danh sách thực tập sinh được gán</span>
            </div>
            <span class="dash-module-arrow">Mở danh sách <span aria-hidden="true">→</span></span>
            <img class="dash-module-obj" src="<?= View::e(Url::to('/assets/images/obj-3d-briefcase.png')) ?>" alt="" aria-hidden="true">
        </a>

        <a class="dash-module-card" href="<?= View::e(Url::to('/company-evaluations')) ?>">
            <div class="dash-module-copy">
                <strong>Chấm điểm doanh nghiệp</strong>
                <span>Lưu nháp &amp; gửi đánh giá cuối kỳ</span>
            </div>
            <span class="dash-module-arrow">Chấm điểm ngay <span aria-hidden="true">→</span></span>
            <img class="dash-module-obj" src="<?= View::e(Url::to('/assets/images/obj-iso-grades.svg')) ?>" alt="" aria-hidden="true">
        </a>

        <a class="dash-module-card" href="<?= View::e(Url::to('/notifications')) ?>">
            <div class="dash-module-copy">
                <strong>Thông báo</strong>
                <span>Theo dõi nhắc nhở &amp; cập nhật phân công</span>
            </div>
            <span class="dash-module-arrow">Mở hộp thư <span aria-hidden="true">→</span></span>
            <img class="dash-module-obj" src="<?= View::e(Url::to('/assets/images/obj-3d-clipboard.png')) ?>" alt="" aria-hidden="true">
        </a>
    </div>
</section>

<section class="dash-panel-grid" aria-label="Tiến độ đánh giá và nhắc nhở">
    <div class="app-card dash-panel">
        <div class="dash-panel-head">
            <div>
                <h2>Tiến độ chấm điểm doanh nghiệp</h2>
                <p>Tình trạng hoàn thành phiếu đánh giá cho thực tập sinh của bạn.</p>
            </div>
            <a class="dash-text-link" href="<?= View::e(Url::to('/company-evaluations')) ?>">Chấm điểm <span aria-hidden="true">→</span></a>
        </div>
        <div class="dash-metric-list">
            <div class="dash-metric-row">
                <span>Chưa bắt đầu chấm</span>
                <strong class="tabular-nums" data-metric="company_eval_not_started">—</strong>
            </div>
            <div class="dash-metric-row">
                <span>Bản nháp đang lưu</span>
                <strong class="tabular-nums" data-metric="company_eval_draft">—</strong>
            </div>
            <div class="dash-metric-row">
                <span>Đã gửi chính thức</span>
                <strong class="tabular-nums" data-metric="company_eval_submitted">—</strong>
            </div>
        </div>
    </div>

    <div class="app-card dash-panel">
        <div class="dash-panel-head">
            <div>
                <h2>Nhắc nhở &amp; Hạn chấm điểm</h2>
                <p>Cảnh báo sắp đến hạn và thông báo phân công thực tập sinh.</p>
            </div>
            <a class="dash-text-link" href="<?= View::e(Url::to('/notifications')) ?>">Xem tất cả <span aria-hidden="true">→</span></a>
        </div>
        <div class="dash-placeholder-box" data-slot="notifications">
            <i class="bi bi-bell" aria-hidden="true"></i>
            <div>
                <strong>Chưa tải danh sách nhắc nhở</strong>
                <span>Thông tin hạn nộp điểm và nhắc nhở sẽ được đồng bộ tự động tại bước M4-13.</span>
            </div>
        </div>
    </div>
</section>
