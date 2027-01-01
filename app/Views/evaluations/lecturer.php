<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Url;
use App\Core\View;
use App\Models\User;

// FR-22, FR-23, BR-08, BR-09. EvaluationService enforces every rule on the server.
// Modals omit "fade" so Bootstrap never ignores hide() while fading in.
$currentUser = $user ?? Auth::user();
$canWrite = $currentUser !== null && $currentUser->role === User::LECTURER;
?>
<div id="lecturer-eval-page" data-can-write="<?= $canWrite ? '1' : '0' ?>">
    <div class="app-page-header">
        <div>
            <h1>Chấm điểm sinh viên</h1>
            <p>
                <?php if ($canWrite): ?>
                    Nhập điểm (0–100) và nhận xét chuyên môn cho sinh viên bạn đang phụ trách. Lưu nháp để chỉnh sửa sau hoặc gửi chính thức.
                <?php else: ?>
                    Theo dõi tiến độ chấm điểm từ giảng viên hướng dẫn trên toàn hệ thống.
                <?php endif ?>
            </p>
        </div>
    </div>

    <div id="lecturer-eval-notice" role="status"></div>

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

    <div id="lecturer-eval-table" class="app-card overflow-hidden"></div>
</div>

<!-- Modal 1: Lecturer Evaluation Score Form -->
<div class="modal" id="lecturer-eval-modal" tabindex="-1" aria-labelledby="lecturer-eval-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" id="lecturer-eval-form" novalidate>
            <div class="modal-header">
                <h2 class="modal-title fs-6 fw-semibold" id="lecturer-eval-modal-title">Phiếu đánh giá giảng viên</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div class="eval-summary-box mb-3">
                    <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
                        <div>
                            <div class="fw-semibold fs-6" id="eval-student-name">—</div>
                            <div class="text-muted small" id="eval-student-meta">—</div>
                            <div class="text-muted small mt-1" id="eval-position-meta">—</div>
                        </div>
                        <div id="eval-status-slot"></div>
                    </div>
                </div>

                <div class="app-form-alert" data-form-alert hidden></div>

                <div class="mb-4">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
                        <label class="form-label mb-0 fw-semibold" for="eval-score">
                            Điểm đánh giá giảng viên (0–100) <span class="text-danger">*</span>
                        </label>
                        <span id="eval-score-hint" class="status-badge is-draft tabular-nums">
                            <span class="s-dot" aria-hidden="true"></span>Chưa nhập điểm
                        </span>
                    </div>
                    <input class="form-control form-control-lg tabular-nums"
                           type="number"
                           id="eval-score"
                           name="score"
                           min="0"
                           max="100"
                           step="0.01"
                           placeholder="VD: 88.5">
                    <div class="eval-score-gauge mt-2" aria-hidden="true">
                        <div class="eval-score-gauge-fill" id="eval-score-bar-fill"></div>
                    </div>
                    <div class="form-text">
                        Bắt buộc nhập khi gửi chính thức; tối đa 2 chữ số thập phân. Có thể để trống khi lưu nháp.
                    </div>
                </div>

                <div>
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                        <label class="form-label mb-0 fw-semibold" for="eval-comment">Nhận xét (không bắt buộc)</label>
                        <span class="text-muted small tabular-nums" id="eval-comment-count">0 / 5000</span>
                    </div>
                    <textarea class="form-control"
                              id="eval-comment"
                              name="comment"
                              rows="5"
                              maxlength="5000"
                              placeholder="Đánh giá mức độ hoàn thành mục tiêu, chất lượng nhật ký tuần và báo cáo thực tập..."></textarea>
                </div>

                <div id="eval-submitted-note" class="app-form-alert is-success mt-3 mb-0" hidden></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-pill-outline" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="btn-pill-outline" id="eval-save-draft-btn" data-busy="Đang lưu nháp..." hidden>
                    <i class="bi bi-floppy" aria-hidden="true"></i> Lưu nháp
                </button>
                <button type="button" class="btn-pill-primary" id="eval-submit-btn" data-busy="Đang gửi..." hidden>
                    <i class="bi bi-send" aria-hidden="true"></i> Gửi phiếu điểm
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 2: Delete Draft Confirmation -->
<div class="modal" id="lecturer-eval-delete-modal" tabindex="-1" aria-labelledby="lecturer-eval-delete-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="lecturer-eval-delete-form">
            <div class="modal-header">
                <h2 class="modal-title fs-6 fw-semibold" id="lecturer-eval-delete-title">Xóa bản nháp?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div class="app-form-alert" data-form-alert hidden></div>
                <p class="mb-0">
                    Bản nháp đánh giá giảng viên cho sinh viên <strong id="lecturer-eval-delete-name"></strong> sẽ bị xóa. Bạn có thể tạo lại phiếu mới sau.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-pill-outline" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn-pill-danger" data-busy="Đang xóa...">Xóa bản nháp</button>
            </div>
        </form>
    </div>
</div>
