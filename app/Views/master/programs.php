<?php // FR-28. The limits are the column sizes in schema.sql; ProgramService checks everything again.
// The modals have no "fade": Bootstrap ignores hide() while a modal is still fading in. ?>
<div class="app-page-header">
    <div>
        <h1>Chương trình học</h1>
        <p>Các ngành dùng cho hồ sơ sinh viên và điều kiện của vị trí thực tập.</p>
    </div>
    <button type="button" class="btn-pill-primary" id="program-add">
        <i class="bi bi-plus-lg" aria-hidden="true"></i> Thêm ngành
    </button>
</div>

<div id="program-notice" role="status"></div>
<div id="program-table" class="app-card overflow-hidden"></div>

<div class="modal" id="program-modal" tabindex="-1" aria-labelledby="program-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="program-form" novalidate>
            <div class="modal-header">
                <h2 class="modal-title fs-6 fw-semibold" id="program-modal-title"></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div class="app-form-alert" data-form-alert hidden></div>
                <div class="mb-3">
                    <label class="form-label" for="program_code">Mã ngành <span class="text-danger">*</span></label>
                    <input class="form-control" id="program_code" name="program_code" maxlength="30"
                           autocomplete="off" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="program_name">Tên ngành <span class="text-danger">*</span></label>
                    <input class="form-control" id="program_name" name="program_name" maxlength="200"
                           autocomplete="off" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="department_name">Khoa</label>
                    <input class="form-control" id="department_name" name="department_name" maxlength="200"
                           autocomplete="off">
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"
                           aria-describedby="is_active-hint">
                    <label class="form-check-label" for="is_active">Đang sử dụng</label>
                    <div class="form-text" id="is_active-hint">
                        Ngành ngừng sử dụng không chọn được cho vị trí mới; dữ liệu cũ vẫn giữ nguyên.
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

<div class="modal" id="program-delete-modal" tabindex="-1" aria-labelledby="program-delete-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="program-delete-form">
            <div class="modal-header">
                <h2 class="modal-title fs-6 fw-semibold" id="program-delete-title">Xóa ngành học?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div class="app-form-alert" data-form-alert hidden></div>
                <p class="mb-0">Ngành <strong id="program-delete-name"></strong> sẽ bị xóa và không khôi phục được.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-pill-outline" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn-pill-danger" data-busy="Đang xóa...">Xóa</button>
            </div>
        </form>
    </div>
</div>
