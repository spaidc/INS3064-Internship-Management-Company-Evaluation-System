<?php

declare(strict_types=1);

use App\Core\View;

// FR-03, BR-20. One form for the account and the profile; StudentService checks everything again.
?>
<div class="app-page-header">
    <div>
        <h1>Sinh viên</h1>
        <p>Hồ sơ và tài khoản của sinh viên. Chỉ sinh viên đủ điều kiện mới đăng ký thực tập được.</p>
    </div>
    <button type="button" class="btn-pill-primary" id="student-add">
        <i class="bi bi-plus-lg" aria-hidden="true"></i> Thêm sinh viên
    </button>
</div>

<div id="student-notice" role="status"></div>
<div id="student-table" class="app-card overflow-hidden"></div>

<div class="modal" id="student-modal" tabindex="-1" aria-labelledby="student-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form class="modal-content" id="student-form" novalidate>
            <div class="modal-header">
                <h2 class="modal-title fs-6 fw-semibold" id="student-modal-title"></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div class="app-form-alert" data-form-alert hidden></div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="student_code">Mã sinh viên <span class="text-danger">*</span></label>
                        <input class="form-control" id="student_code" name="student_code" maxlength="30"
                               autocomplete="off" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="full_name">Họ tên <span class="text-danger">*</span></label>
                        <input class="form-control" id="full_name" name="full_name" maxlength="150" autocomplete="off"
                               required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="email">Email đăng nhập <span class="text-danger">*</span></label>
                        <input class="form-control" type="email" id="email" name="email" maxlength="255"
                               autocomplete="off" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="phone">Số điện thoại</label>
                        <input class="form-control" type="tel" id="phone" name="phone" maxlength="30" autocomplete="off">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="program_id">Ngành <span class="text-danger">*</span></label>
                        <select class="form-select" id="program_id" name="program_id"></select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="cohort">Khóa</label>
                        <input class="form-control" id="cohort" name="cohort" maxlength="30" autocomplete="off"
                               placeholder="Ví dụ: K22">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="account_status">Tài khoản <span class="text-danger">*</span></label>
                        <select class="form-select" id="account_status" name="account_status">
                            <option value="ACTIVE">Đang hoạt động</option>
                            <option value="LOCKED">Bị khóa</option>
                        </select>
                    </div>
                    <div class="col-md-6 d-flex align-items-end">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" id="internship_eligible"
                                   name="internship_eligible" value="1">
                            <label class="form-check-label" for="internship_eligible">Đủ điều kiện thực tập</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="profile_note">Ghi chú</label>
                        <textarea class="form-control" id="profile_note" name="profile_note" rows="2" maxlength="2000"
                                  placeholder="Ví dụ: lý do chưa đủ điều kiện"></textarea>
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

<div class="modal" id="student-delete-modal" tabindex="-1" aria-labelledby="student-delete-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="student-delete-form">
            <div class="modal-header">
                <h2 class="modal-title fs-6 fw-semibold" id="student-delete-title">Xóa sinh viên?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div class="app-form-alert" data-form-alert hidden></div>
                <p class="mb-0 text-break">
                    Hồ sơ và tài khoản của <strong data-student-name></strong> sẽ bị xóa và không khôi phục được.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-pill-outline" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn-pill-danger" data-busy="Đang xóa...">Xóa</button>
            </div>
        </form>
    </div>
</div>

<?= View::render('master/temporary-password') ?>
