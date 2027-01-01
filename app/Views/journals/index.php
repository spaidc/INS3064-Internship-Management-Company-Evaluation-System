<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Url;
use App\Core\View;
use App\Models\User;

/**
 * Weekly Journals Timeline & Editor (M3-07: FR-16, BR-06, BR-07, BR-23).
 * Matches Wireframe 05 (Monochrome Engineering × VNU-IS Portal).
 *
 * @var int|null $initialAssignmentId
 * @var int|null $initialWeek
 */
$currentUser = $user ?? Auth::user();
$role = $currentUser?->role ?? '';
$isStudent = $role === User::STUDENT;
?>
<div id="journal-page"
     class="journal-page"
     data-role="<?= View::e($role) ?>"
     data-initial-assignment="<?= View::e($initialAssignmentId !== null ? (string) $initialAssignmentId : '') ?>"
     data-initial-week="<?= View::e($initialWeek !== null ? (string) $initialWeek : '') ?>">

    <!-- Assignment Selector & Context Strip -->
    <div class="journal-toolbar app-card" id="journal-selector-bar">
        <div class="journal-toolbar-left">
            <label class="form-label mb-1 fw-semibold small" for="journal-assignment-select">
                <?= $isStudent ? 'Đợt thực tập của bạn' : 'Chọn phân công thực tập' ?>
            </label>
            <select id="journal-assignment-select" class="form-select form-select-sm" aria-label="Chọn phân công thực tập">
                <option value="">Đang tải danh sách phân công...</option>
            </select>
        </div>
        <div class="journal-toolbar-meta" id="journal-context-meta">
            Đang tải thông tin thực tập...
        </div>
    </div>

    <div id="journal-page-notice" role="status" aria-live="polite"></div>

    <!-- Loading / Empty / Error State Panel -->
    <div id="journal-state-panel" class="app-card journal-state-panel" hidden>
        <div id="journal-state-content"></div>
    </div>

    <!-- Main Timeline Content (shown once an assignment is loaded) -->
    <div id="journal-workspace" hidden>
        <!-- Hero Banner with Completion Rate Card (Wireframe 05) -->
        <section class="app-card journal-hero mb-4">
            <img src="<?= View::e(Url::to('/assets/images/hero-campus.jpg')) ?>"
                 alt=""
                 class="journal-hero-bg"
                 aria-hidden="true">
            <div class="journal-hero-fade" aria-hidden="true"></div>

            <div class="journal-hero-left">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2" id="journal-hero-badges"></div>
                <h1 id="journal-hero-title">Dòng thời gian nhật ký tuần</h1>
                <p id="journal-hero-subtitle">
                    Mỗi tuần tối đa 1 nhật ký (BR-06). Không nộp trước cho tuần chưa bắt đầu hoặc nộp lần đầu sau hạn chót (BR-23).
                </p>
            </div>

            <div class="journal-hero-right">
                <div class="journal-rate-card">
                    <img src="<?= View::e(Url::to('/assets/images/obj-iso-journal.svg')) ?>"
                         alt=""
                         aria-hidden="true">
                    <div class="journal-rate-body">
                        <span class="journal-rate-label">Tỷ lệ hoàn thành nhật ký</span>
                        <div class="journal-rate-value tabular-nums" id="journal-rate-value">0%</div>
                        <div class="journal-progress-track" aria-hidden="true">
                            <div class="journal-progress-fill" id="journal-rate-bar"></div>
                        </div>
                        <span class="journal-rate-sub tabular-nums" id="journal-rate-sub">0 / 0 tuần</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- Summary KPI Strip -->
        <div class="journal-kpi-strip mb-4" id="journal-kpi-strip" aria-label="Thống kê trạng thái nhật ký">
            <div class="journal-kpi-pill">
                <span class="journal-kpi-label">Đã duyệt</span>
                <strong class="tabular-nums" id="kpi-approved">0</strong>
            </div>
            <div class="journal-kpi-pill">
                <span class="journal-kpi-label">Đã nộp</span>
                <strong class="tabular-nums" id="kpi-submitted">0</strong>
            </div>
            <div class="journal-kpi-pill">
                <span class="journal-kpi-label">Cần chỉnh sửa</span>
                <strong class="tabular-nums" id="kpi-revision">0</strong>
            </div>
            <div class="journal-kpi-pill">
                <span class="journal-kpi-label">Bản nháp</span>
                <strong class="tabular-nums" id="kpi-draft">0</strong>
            </div>
            <div class="journal-kpi-pill">
                <span class="journal-kpi-label">Quá hạn / Thiếu</span>
                <strong class="tabular-nums" id="kpi-overdue">0</strong>
            </div>
            <div class="journal-kpi-pill">
                <span class="journal-kpi-label">Ngày chốt nhật ký</span>
                <strong class="tabular-nums" id="kpi-closing">—</strong>
            </div>
        </div>

        <!-- Split-Pane Week Timeline + Journal Editor -->
        <section class="journal-grid">
            <aside class="app-card journal-week-list" aria-label="Danh sách các tuần thực tập">
                <div class="journal-week-list-head">
                    <span id="journal-week-list-title">Tiến độ theo tuần</span>
                    <span class="tabular-nums" id="journal-week-list-meta"></span>
                </div>
                <div id="journal-weeks" class="journal-weeks-stack" role="listbox" aria-label="Chọn tuần nhật ký"></div>
            </aside>

            <article class="app-card journal-editor-panel" aria-live="polite">
                <div class="journal-editor-head">
                    <div>
                        <h2 id="week-detail-title">Chọn một tuần để xem nhật ký</h2>
                        <p class="journal-editor-dates tabular-nums" id="week-detail-dates">—</p>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2" id="week-detail-badges"></div>
                </div>

                <!-- Lock / Info Banner for Read-Only, Upcoming, Past-Final or Graded states -->
                <div id="week-lock-banner" class="app-form-alert" hidden></div>

                <!-- Feedback History (populated when journal has lecturer feedback) -->
                <div id="week-feedback-section" class="journal-feedback-section" hidden>
                    <div class="journal-feedback-heading">
                        <i class="bi bi-chat-left-text" aria-hidden="true"></i>
                        <span>Lịch sử phản hồi từ giảng viên</span>
                    </div>
                    <div id="week-feedback-list" class="journal-feedback-list"></div>
                </div>

                <!-- Empty prompt for started week with no journal yet -->
                <div id="week-empty-prompt" class="journal-empty-week" hidden>
                    <p id="week-empty-text" class="mb-3"></p>
                    <button type="button" class="btn-pill-primary" id="week-start-btn" hidden>
                        <i class="bi bi-plus-lg" aria-hidden="true"></i> Bắt đầu viết nhật ký tuần này
                    </button>
                </div>

                <!-- Journal Form -->
                <form id="journal-editor-form" class="journal-form" novalidate hidden>
                    <div class="app-form-alert" data-form-alert hidden></div>

                    <div class="journal-form-row-meta">
                        <div class="journal-field">
                            <label class="form-label fw-semibold" for="journal-hours">
                                Số giờ làm việc (0–168 giờ)
                            </label>
                            <input type="number"
                                   id="journal-hours"
                                   name="hours_worked"
                                   class="form-control tabular-nums"
                                   min="0"
                                   max="168"
                                   step="0.5"
                                   placeholder="VD: 40">
                            <div class="form-text">Không bắt buộc khi lưu nháp; chấp nhận tối đa 2 chữ số thập phân.</div>
                        </div>
                        <div class="journal-timestamps" id="journal-timestamps"></div>
                    </div>

                    <div class="journal-field">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                            <label class="form-label fw-semibold mb-0" for="journal-tasks">
                                Công việc đã thực hiện <span class="text-danger" id="tasks-required-mark">*</span>
                            </label>
                            <span class="text-muted small tabular-nums" id="count-tasks">0 / 5000</span>
                        </div>
                        <textarea id="journal-tasks"
                                  name="tasks_completed"
                                  class="form-control"
                                  rows="4"
                                  maxlength="5000"
                                  placeholder="Mô tả cụ thể các nhiệm vụ đã thực hiện trong tuần..."></textarea>
                    </div>

                    <div class="journal-two-col">
                        <div class="journal-field">
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                <label class="form-label fw-semibold mb-0" for="journal-learning">Kết quả &amp; kiến thức đạt được</label>
                                <span class="text-muted small tabular-nums" id="count-learning">0 / 5000</span>
                            </div>
                            <textarea id="journal-learning"
                                      name="learning_outcomes"
                                      class="form-control"
                                      rows="3"
                                      maxlength="5000"
                                      placeholder="Kỹ năng, công nghệ hoặc kết quả đạt được..."></textarea>
                        </div>

                        <div class="journal-field">
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                <label class="form-label fw-semibold mb-0" for="journal-challenges">Khó khăn &amp; vướng mắc</label>
                                <span class="text-muted small tabular-nums" id="count-challenges">0 / 5000</span>
                            </div>
                            <textarea id="journal-challenges"
                                      name="challenges"
                                      class="form-control"
                                      rows="3"
                                      maxlength="5000"
                                      placeholder="Những vấn đề gặp phải và cách xử lý..."></textarea>
                        </div>
                    </div>

                    <div class="journal-field">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                            <label class="form-label fw-semibold mb-0" for="journal-next-plan">Kế hoạch tuần tiếp theo</label>
                            <span class="text-muted small tabular-nums" id="count-next-plan">0 / 5000</span>
                        </div>
                        <textarea id="journal-next-plan"
                                  name="next_week_plan"
                                  class="form-control"
                                  rows="3"
                                  maxlength="5000"
                                  placeholder="Mục tiêu và công việc dự kiến cho tuần tới..."></textarea>
                    </div>

                    <div class="journal-actions-bar" id="journal-student-actions" hidden>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn-pill-outline" id="journal-save-btn" data-busy="Đang lưu...">
                                <i class="bi bi-floppy" aria-hidden="true"></i> Lưu nháp
                            </button>
                            <button type="button" class="btn-pill-primary" id="journal-submit-btn" data-busy="Đang nộp...">
                                <i class="bi bi-send" aria-hidden="true"></i> Gửi nhật ký
                            </button>
                        </div>
                        <button type="button" class="btn-pill-danger" id="journal-delete-btn" hidden>
                            <i class="bi bi-trash" aria-hidden="true"></i> Xóa bản nháp
                        </button>
                    </div>
                </form>
            </article>
        </section>
    </div>
</div>

<!-- Delete Draft Confirmation Modal -->
<div class="modal" id="journal-delete-modal" tabindex="-1" aria-labelledby="journal-delete-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="journal-delete-form">
            <div class="modal-header">
                <h2 class="modal-title fs-6 fw-semibold" id="journal-delete-modal-title">Xóa bản nháp nhật ký?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div class="app-form-alert" data-form-alert hidden></div>
                <p class="mb-0">
                    Bản nháp nhật ký <strong id="journal-delete-week-label"></strong> sẽ bị xóa vĩnh viễn. Bạn có thể tạo lại nếu vẫn còn trong hạn chót.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-pill-outline" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn-pill-danger" data-busy="Đang xóa...">Xóa bản nháp</button>
            </div>
        </form>
    </div>
</div>
