<?php

declare(strict_types=1);

use App\Core\Url;
use App\Core\View;

// Admin evaluation overview & reopen screen (M4-08 part 2: FR-21, FR-22, BR-09).
// EvaluationService enforces Admin-only reopen and final_grades publish locks on the server.
// Modals omit "fade" so Bootstrap never ignores hide() while fading in.
?>
<div id="admin-eval-page">
    <div class="app-page-header">
        <div>
            <h1>Phiếu đánh giá</h1>
            <p>
                Theo dõi phiếu đánh giá từ doanh nghiệp và giảng viên trên toàn hệ thống. Mở lại phiếu đã nộp khi cần chỉnh sửa trước khi công bố điểm tổng kết.
            </p>
        </div>
    </div>

    <div id="admin-eval-notice" role="status"></div>

    <div class="eval-side-tabs mb-4" role="tablist" aria-label="Loại phiếu đánh giá">
        <button type="button"
                class="eval-side-tab is-active"
                role="tab"
                id="tab-side-company"
                data-side="company"
                aria-selected="true"
                aria-controls="admin-eval-table">
            <i class="bi bi-building" aria-hidden="true"></i>
            <span>Đánh giá doanh nghiệp</span>
        </button>
        <button type="button"
                class="eval-side-tab"
                role="tab"
                id="tab-side-lecturer"
                data-side="lecturer"
                aria-selected="false"
                aria-controls="admin-eval-table">
            <i class="bi bi-mortarboard" aria-hidden="true"></i>
            <span>Đánh giá giảng viên</span>
        </button>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <button type="button" class="sem-kpi-card is-draft-tone" data-kpi-status="NOT_STARTED" aria-pressed="false">
                <div class="sem-kpi-content">
                    <?= View::render('layouts/status-badge', ['status' => 'TODO', 'label' => 'Chưa chấm']) ?>
                    <div class="sem-kpi-value tabular-nums" id="stat-not-started">—</div>
                    <div class="sem-kpi-sub" id="stat-not-started-sub">Đang tải số liệu...</div>
                </div>
                <img class="sem-kpi-art" src="<?= View::e(Url::to('/assets/images/obj-3d-clipboard.png')) ?>" alt="" aria-hidden="true">
            </button>
        </div>
        <div class="col-12 col-md-4">
            <button type="button" class="sem-kpi-card is-pending-tone" data-kpi-status="DRAFT" aria-pressed="false">
                <div class="sem-kpi-content">
                    <?= View::render('layouts/status-badge', ['status' => 'DRAFT', 'label' => 'Bản nháp']) ?>
                    <div class="sem-kpi-value tabular-nums" id="stat-draft">—</div>
                    <div class="sem-kpi-sub" id="stat-draft-sub">Đang soạn, chưa gửi</div>
                </div>
                <img class="sem-kpi-art" style="animation-delay: -1.8s;" src="<?= View::e(Url::to('/assets/images/obj-iso-journal.svg')) ?>" alt="" aria-hidden="true">
            </button>
        </div>
        <div class="col-12 col-md-4">
            <button type="button" class="sem-kpi-card is-active-tone" data-kpi-status="SUBMITTED" aria-pressed="false">
                <div class="sem-kpi-content">
                    <?= View::render('layouts/status-badge', ['status' => 'APPROVED', 'label' => 'Đã nộp']) ?>
                    <div class="sem-kpi-value tabular-nums" id="stat-submitted">—</div>
                    <div class="sem-kpi-sub" id="stat-submitted-sub">Điểm TB: —</div>
                </div>
                <img class="sem-kpi-art" style="animation-delay: -3.2s;" src="<?= View::e(Url::to('/assets/images/obj-iso-grades.svg')) ?>" alt="" aria-hidden="true">
            </button>
        </div>
    </div>

    <div id="admin-eval-table" class="app-card overflow-hidden"></div>
</div>

<!-- Modal 1: Evaluation Detail (Read-only for Admin, with Reopen action when SUBMITTED) -->
<div class="modal" id="admin-eval-detail-modal" tabindex="-1" aria-labelledby="admin-eval-detail-title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-6 fw-semibold" id="admin-eval-detail-title">Chi tiết phiếu đánh giá</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div class="eval-summary-box mb-3">
                    <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
                        <div>
                            <div class="fw-semibold fs-6" id="detail-student-name">—</div>
                            <div class="text-muted small" id="detail-student-meta">—</div>
                            <div class="text-muted small mt-1" id="detail-position-meta">—</div>
                            <div class="text-muted small mt-1" id="detail-evaluator-meta">—</div>
                        </div>
                        <div id="detail-status-slot"></div>
                    </div>
                </div>

                <div class="mb-4">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
                        <span class="form-label mb-0 fw-semibold" id="detail-score-label">Điểm đánh giá (0–100)</span>
                        <span id="detail-score-hint" class="status-badge is-draft tabular-nums">
                            <span class="s-dot" aria-hidden="true"></span>Chưa nhập điểm
                        </span>
                    </div>
                    <input class="form-control form-control-lg tabular-nums"
                           type="text"
                           id="detail-score"
                           readonly
                           value="">
                    <div class="eval-score-gauge mt-2" aria-hidden="true">
                        <div class="eval-score-gauge-fill" id="detail-score-bar-fill"></div>
                    </div>
                </div>

                <div>
                    <label class="form-label mb-1 fw-semibold" for="detail-comment">Nhận xét</label>
                    <textarea class="form-control" id="detail-comment" rows="5" readonly></textarea>
                </div>

                <div id="detail-submitted-note" class="app-form-alert is-success mt-3 mb-0" hidden></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-pill-outline" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="btn-pill-primary" id="admin-eval-detail-reopen-btn" hidden>
                    <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Mở lại phiếu
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal 2: Confirm Reopen Evaluation -->
<div class="modal" id="admin-eval-reopen-modal" tabindex="-1" aria-labelledby="admin-eval-reopen-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="admin-eval-reopen-form" novalidate>
            <div class="modal-header">
                <h2 class="modal-title fs-6 fw-semibold" id="admin-eval-reopen-title">Mở lại phiếu đánh giá?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div class="app-form-alert" data-form-alert hidden></div>
                <p class="mb-2">
                    Phiếu đánh giá <strong id="reopen-side-label"></strong> của sinh viên
                    <strong id="reopen-student-name"></strong> sẽ chuyển từ trạng thái
                    <strong>Đã nộp</strong> về <strong>Bản nháp</strong> để người chấm chỉnh sửa và gửi lại.
                </p>
                <div class="eval-summary-box small text-muted">
                    <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                    Nếu phân công đã có bản tính điểm tổng kết <strong>chưa công bố</strong>, hệ thống sẽ tự động xóa bản tính đó để tính lại sau khi nộp điểm mới. Nếu điểm tổng kết đã công bố, thao tác sẽ bị từ chối.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-pill-outline" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn-pill-primary" data-busy="Đang mở lại...">
                    <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Xác nhận mở lại
                </button>
            </div>
        </form>
    </div>
</div>
