<?php

declare(strict_types=1);

use App\Core\Url;
use App\Core\View;

/**
 * Position search and list screen, with the Admin form to add, edit and delete (M2-05, FR-06, FR-07, FR-26).
 *
 * The table is built by modules/positions.js with the shared DataTable, which
 * reads from GET /api/positions. The API decides what each role may see, so an
 * admin gets every position and a student only the open ones. The modals are only
 * sent to an admin; PositionService checks every value again.
 *
 * @var bool $isAdmin
 */
?>
<header class="app-page-header">
    <div>
        <h1>Vị trí thực tập</h1>
        <p><?= $isAdmin
            ? 'Tất cả vị trí thực tập, gồm cả bản nháp và đã đóng.'
            : 'Các vị trí đang mở trong kỳ thực tập hiện tại.' ?></p>
    </div>
    <?php if ($isAdmin) : ?>
        <button type="button" class="btn-pill-primary" id="position-add">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> Thêm vị trí
        </button>
    <?php endif; ?>
</header>

<div id="position-notice" role="status"></div>

<div id="positions-table" class="app-card overflow-hidden"
     data-endpoint="<?= View::e(Url::to('/api/positions')) ?>"
     data-detail-base="<?= View::e(Url::to('/positions')) ?>"
     data-is-admin="<?= $isAdmin ? '1' : '0' ?>"></div>

<?php if ($isAdmin) : ?>
<div class="modal" id="position-modal" tabindex="-1" aria-labelledby="position-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" id="position-form" novalidate>
            <div class="modal-header">
                <h2 class="modal-title fs-6 fw-semibold" id="position-modal-title"></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div class="app-form-alert" data-form-alert hidden></div>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label" for="title">Tên vị trí <span class="text-danger">*</span></label>
                        <input class="form-control" id="title" name="title" maxlength="200" autocomplete="off" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="company_id">Công ty <span class="text-danger">*</span></label>
                        <select class="form-select" id="company_id" name="company_id" required></select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="semester_id">Kỳ thực tập <span class="text-danger">*</span></label>
                        <select class="form-select" id="semester_id" name="semester_id" required></select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="work_mode">Hình thức <span class="text-danger">*</span></label>
                        <select class="form-select" id="work_mode" name="work_mode" required>
                            <option value="ONSITE">Tại văn phòng</option>
                            <option value="REMOTE">Từ xa</option>
                            <option value="HYBRID">Kết hợp</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="work_location">Nơi làm việc</label>
                        <input class="form-control" id="work_location" name="work_location" maxlength="255"
                               autocomplete="off">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="capacity">Chỉ tiêu <span class="text-danger">*</span></label>
                        <input class="form-control" type="number" id="capacity" name="capacity" min="1" max="1000"
                               step="1" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="application_deadline">Hạn nộp hồ sơ <span class="text-danger">*</span></label>
                        <input class="form-control" type="datetime-local" id="application_deadline"
                               name="application_deadline" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="status">Trạng thái <span class="text-danger">*</span></label>
                        <select class="form-select" id="status" name="status" aria-describedby="status-hint" required>
                            <option value="DRAFT">Bản nháp</option>
                            <option value="OPEN">Đang mở</option>
                            <option value="CLOSED">Đã đóng</option>
                        </select>
                        <div class="form-text" id="status-hint">Sinh viên chỉ đăng ký được vị trí đang mở.</div>
                    </div>
                    <div class="col-12">
                        <fieldset>
                            <legend class="form-label fs-6">Ngành nhận</legend>
                            <div class="row row-cols-1 row-cols-md-2 g-1" id="position-programs"></div>
                            <p class="app-field-error" data-field-error="program_ids" hidden></p>
                            <div class="form-text">Phải chọn ít nhất một ngành trước khi mở vị trí.</div>
                        </fieldset>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="description">Mô tả</label>
                        <textarea class="form-control" id="description" name="description" rows="3"
                                  maxlength="5000"></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="requirements">Yêu cầu</label>
                        <textarea class="form-control" id="requirements" name="requirements" rows="3"
                                  maxlength="5000"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-pill-outline" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn-pill-primary" data-busy="Đang lưu...">Lưu</button>
            </div>
        </form>
    </div>
</div>

<div class="modal" id="position-delete-modal" tabindex="-1" aria-labelledby="position-delete-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="position-delete-form">
            <div class="modal-header">
                <h2 class="modal-title fs-6 fw-semibold" id="position-delete-title">Xóa vị trí?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div class="app-form-alert" data-form-alert hidden></div>
                <p class="mb-0">Vị trí <strong id="position-delete-name"></strong> sẽ bị xóa và không khôi phục được.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-pill-outline" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn-pill-danger" data-busy="Đang xóa...">Xóa</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
