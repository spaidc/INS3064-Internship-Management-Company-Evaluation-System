<?php

declare(strict_types=1);

use App\Core\Url;
use App\Core\View;

// FR-04, FR-20, BR-11, section 9 gap 4. SemesterService enforces every rule on the server.
// Modals omit "fade" so Bootstrap never ignores hide() while fading in.
$assignmentsUrl = Url::to('/assignments');
?>
<div id="semester-page" data-assignments-url="<?= View::e($assignmentsUrl) ?>">
    <div class="app-page-header">
        <div>
            <h1>Kỳ thực tập</h1>
            <p>Cấu hình thời gian đăng ký, thời gian thực tập, trọng số đánh giá và ngưỡng cảnh báo cho từng kỳ.</p>
        </div>
        <button type="button" class="btn-pill-primary" id="semester-add">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> Thêm kỳ thực tập
        </button>
    </div>

    <div id="semester-notice" role="status"></div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <button type="button" class="sem-kpi-card is-active-tone" data-kpi-status="ACTIVE" aria-pressed="false">
                <div class="sem-kpi-content">
                    <?= View::render('layouts/status-badge', ['status' => 'ACTIVE']) ?>
                    <div class="sem-kpi-value tabular-nums" id="stat-active">—</div>
                    <div class="sem-kpi-sub" id="stat-active-sub">Đang tải số liệu...</div>
                </div>
                <img class="sem-kpi-art" src="<?= View::e(Url::to('/assets/images/obj-3d-briefcase.png')) ?>" alt="" aria-hidden="true">
            </button>
        </div>
        <div class="col-12 col-md-4">
            <button type="button" class="sem-kpi-card is-draft-tone" data-kpi-status="DRAFT" aria-pressed="false">
                <div class="sem-kpi-content">
                    <?= View::render('layouts/status-badge', ['status' => 'DRAFT']) ?>
                    <div class="sem-kpi-value tabular-nums" id="stat-draft">—</div>
                    <div class="sem-kpi-sub" id="stat-draft-sub">Chờ cấu hình &amp; mở đăng ký</div>
                </div>
                <img class="sem-kpi-art" style="animation-delay: -1.8s;" src="<?= View::e(Url::to('/assets/images/obj-3d-clipboard.png')) ?>" alt="" aria-hidden="true">
            </button>
        </div>
        <div class="col-12 col-md-4">
            <button type="button" class="sem-kpi-card is-closed-tone" data-kpi-status="CLOSED" aria-pressed="false">
                <div class="sem-kpi-content">
                    <?= View::render('layouts/status-badge', ['status' => 'CLOSED']) ?>
                    <div class="sem-kpi-value tabular-nums" id="stat-closed">—</div>
                    <div class="sem-kpi-sub" id="stat-closed-sub">Lưu trữ hồ sơ học vụ</div>
                </div>
                <img class="sem-kpi-art" style="animation-delay: -3.2s;" src="<?= View::e(Url::to('/assets/images/obj-iso-grades.svg')) ?>" alt="" aria-hidden="true">
            </button>
        </div>
    </div>

    <div id="semester-table" class="app-card overflow-hidden"></div>
</div>

<!-- Modal 1: Add / Edit Semester -->
<div class="modal" id="semester-modal" tabindex="-1" aria-labelledby="semester-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" id="semester-form" novalidate>
            <div class="modal-header">
                <h2 class="modal-title fs-6 fw-semibold" id="semester-modal-title"></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div class="app-form-alert" data-form-alert hidden></div>
                <div id="semester-blocking-box" class="mb-3" hidden></div>

                <!-- 1. Thông tin & Thời gian -->
                <div class="mb-4">
                    <h3 class="text-uppercase text-muted fw-bold mb-3" style="font-size: 11px; letter-spacing: 0.06em;">
                        1. Thông tin &amp; Thời gian
                    </h3>
                    <div class="row g-3">
                        <div class="col-12 col-md-8">
                            <label class="form-label" for="semester_name">Tên kỳ thực tập <span class="text-danger">*</span></label>
                            <input class="form-control" id="semester_name" name="semester_name" maxlength="100"
                                   placeholder="VD: HK1 2026-2027" autocomplete="off" required>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label" for="semester_status">Trạng thái <span class="text-danger">*</span></label>
                            <select class="form-select" id="semester_status" name="status" required>
                                <option value="DRAFT">Bản nháp (DRAFT)</option>
                                <option value="ACTIVE">Đang hoạt động (ACTIVE)</option>
                                <option value="CLOSED">Đã đóng (CLOSED)</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="registration_open_at">Mở đăng ký <span class="text-danger">*</span></label>
                            <input class="form-control" type="datetime-local" id="registration_open_at" name="registration_open_at" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="registration_close_at">Đóng đăng ký <span class="text-danger">*</span></label>
                            <input class="form-control" type="datetime-local" id="registration_close_at" name="registration_close_at" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="internship_start_date">Bắt đầu thực tập <span class="text-danger">*</span></label>
                            <input class="form-control" type="date" id="internship_start_date" name="internship_start_date" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="internship_end_date">Kết thúc thực tập <span class="text-danger">*</span></label>
                            <input class="form-control" type="date" id="internship_end_date" name="internship_end_date" required>
                        </div>
                    </div>
                </div>

                <hr class="my-3" style="border-color: var(--color-border);">

                <!-- 2. Trọng số & Điểm đạt -->
                <div class="mb-4">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <h3 class="text-uppercase text-muted fw-bold mb-0" style="font-size: 11px; letter-spacing: 0.06em;">
                            2. Trọng số &amp; Điểm đạt (BR-11)
                        </h3>
                        <span id="weight-total-badge" class="status-badge is-open tabular-nums">
                            <span class="s-dot" aria-hidden="true"></span>Tổng trọng số: 100.00%
                        </span>
                    </div>
                    <div class="row g-3">
                        <div class="col-12 col-sm-4">
                            <label class="form-label" for="company_weight">Trọng số DN (%) <span class="text-danger">*</span></label>
                            <input class="form-control tabular-nums" type="number" id="company_weight" name="company_weight"
                                   min="0" max="100" step="0.01" required>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label" for="lecturer_weight">Trọng số GV (%) <span class="text-danger">*</span></label>
                            <input class="form-control tabular-nums" type="number" id="lecturer_weight" name="lecturer_weight"
                                   min="0" max="100" step="0.01" required>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label" for="passing_score">Điểm đạt (0–100) <span class="text-danger">*</span></label>
                            <input class="form-control tabular-nums" type="number" id="passing_score" name="passing_score"
                                   min="0" max="100" step="0.01" required>
                        </div>
                    </div>
                </div>

                <hr class="my-3" style="border-color: var(--color-border);">

                <!-- 3. Ngưỡng kiểm tra tuân thủ -->
                <div>
                    <h3 class="text-uppercase text-muted fw-bold mb-3" style="font-size: 11px; letter-spacing: 0.06em;">
                        3. Ngưỡng kiểm tra tuân thủ (Spec 5.2)
                    </h3>
                    <div class="row g-3">
                        <div class="col-6 col-md-4">
                            <label class="form-label" for="journal_grace_days">Hạn nộp sau tuần (ngày)</label>
                            <input class="form-control tabular-nums" type="number" id="journal_grace_days" name="journal_grace_days" min="0" max="60">
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label" for="journal_late_days">Cho nộp trễ thêm (ngày)</label>
                            <input class="form-control tabular-nums" type="number" id="journal_late_days" name="journal_late_days" min="0" max="60">
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label" for="stale_after_days">Lâu không cập nhật (ngày)</label>
                            <input class="form-control tabular-nums" type="number" id="stale_after_days" name="stale_after_days" min="1" max="180">
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label" for="revision_due_days">Hạn sửa nhật ký (ngày)</label>
                            <input class="form-control tabular-nums" type="number" id="revision_due_days" name="revision_due_days" min="1" max="60">
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label" for="risk_missing_journals">Thiếu tối đa (bài)</label>
                            <input class="form-control tabular-nums" type="number" id="risk_missing_journals" name="risk_missing_journals" min="1" max="52">
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label" for="min_journal_rate">Tỷ lệ nhật ký đạt (%)</label>
                            <input class="form-control tabular-nums" type="number" id="min_journal_rate" name="min_journal_rate" min="0" max="100" step="0.01">
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label" for="evaluation_due_days">Hạn chấm điểm (ngày)</label>
                            <input class="form-control tabular-nums" type="number" id="evaluation_due_days" name="evaluation_due_days" min="1" max="90">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-pill-outline" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn-pill-primary" data-busy="Đang lưu...">Lưu kỳ thực tập</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 2: Dedicated Close Semester Modal (Section 9, Gap 4) -->
<div class="modal" id="semester-close-modal" tabindex="-1" aria-labelledby="semester-close-title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" id="semester-close-form">
            <div class="modal-header">
                <h2 class="modal-title fs-6 fw-semibold" id="semester-close-title">Đóng kỳ thực tập</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div class="app-form-alert" data-form-alert hidden></div>
                <p class="mb-3">Kiểm tra điều kiện trước khi đóng kỳ <strong id="semester-close-name"></strong>:</p>

                <div id="semester-close-loading" hidden>
                    <div class="d-flex align-items-center gap-2 text-muted small py-3">
                        <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                        <span>Đang kiểm tra các phân công còn hoạt động...</span>
                    </div>
                </div>

                <div id="semester-close-blocker" hidden></div>

                <div id="semester-close-ready" class="app-form-alert is-success mb-0" hidden>
                    Không còn sinh viên nào đang thực tập (<code>ACTIVE</code>). Bạn có thể đóng kỳ thực tập này; sau khi đóng sẽ không thể mở lại hoặc xóa.
                </div>
            </div>
            <div class="modal-footer">
                <a class="btn-pill-outline text-decoration-none" id="semester-close-link" href="<?= View::e($assignmentsUrl) ?>" hidden>
                    <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> Xem phân công
                </a>
                <button type="button" class="btn-pill-outline" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn-pill-primary" id="semester-close-confirm" data-busy="Đang đóng..." disabled>
                    Xác nhận đóng kỳ
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 3: Delete Semester Confirmation -->
<div class="modal" id="semester-delete-modal" tabindex="-1" aria-labelledby="semester-delete-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="semester-delete-form">
            <div class="modal-header">
                <h2 class="modal-title fs-6 fw-semibold" id="semester-delete-title">Xóa kỳ thực tập?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div class="app-form-alert" data-form-alert hidden></div>
                <p class="mb-0">
                    Kỳ thực tập <strong id="semester-delete-name"></strong> sẽ bị xóa và không khôi phục được.
                    Nếu kỳ đã có vị trí, đề xuất hoặc chỉ tiêu công ty, hệ thống sẽ từ chối xóa.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-pill-outline" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn-pill-danger" data-busy="Đang xóa...">Xóa</button>
            </div>
        </form>
    </div>
</div>
