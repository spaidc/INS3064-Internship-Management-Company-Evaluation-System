<?php

declare(strict_types=1);

use App\Core\View;

/**
 * FR-27, BR-20. The limits are the column sizes in schema.sql; UserService checks everything again.
 *
 * @var int $ownId the logged-in Admin, who cannot lock or delete this account
 */
?>
<div class="app-page-header">
    <div>
        <h1>Tài khoản</h1>
        <p>Người dùng của hệ thống. Tài khoản sinh viên được tạo cùng hồ sơ ở trang Sinh viên.</p>
    </div>
    <button type="button" class="btn-pill-primary" id="user-add">
        <i class="bi bi-plus-lg" aria-hidden="true"></i> Thêm tài khoản
    </button>
</div>

<div id="user-notice" role="status"></div>
<div id="user-table" class="app-card overflow-hidden" data-own-id="<?= View::e($ownId) ?>"></div>

<div class="modal" id="user-modal" tabindex="-1" aria-labelledby="user-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="user-form" novalidate>
            <div class="modal-header">
                <h2 class="modal-title fs-6 fw-semibold" id="user-modal-title"></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div class="app-form-alert" data-form-alert hidden></div>
                <div class="mb-3">
                    <label class="form-label" for="full_name">Họ tên <span class="text-danger">*</span></label>
                    <input class="form-control" id="full_name" name="full_name" maxlength="150" autocomplete="off"
                           required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="email">Email đăng nhập <span class="text-danger">*</span></label>
                    <input class="form-control" type="email" id="email" name="email" maxlength="255"
                           autocomplete="off" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="phone">Số điện thoại</label>
                    <input class="form-control" type="tel" id="phone" name="phone" maxlength="30" autocomplete="off">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="role">Vai trò <span class="text-danger">*</span></label>
                    <select class="form-select" id="role" name="role">
                        <option value="">Chọn vai trò</option>
                        <option value="LECTURER">Giảng viên</option>
                        <option value="COMPANY_SUPERVISOR">Người hướng dẫn của công ty</option>
                        <option value="ADMIN">Quản trị viên</option>
                        <option value="STUDENT" hidden>Sinh viên</option>
                    </select>
                </div>
                <div class="mb-3" id="company-field" hidden>
                    <label class="form-label" for="company_id">Công ty <span class="text-danger">*</span></label>
                    <select class="form-select" id="company_id" name="company_id"></select>
                </div>
                <div>
                    <label class="form-label" for="account_status">Trạng thái <span class="text-danger">*</span></label>
                    <select class="form-select" id="account_status" name="account_status">
                        <option value="ACTIVE">Đang hoạt động</option>
                        <option value="LOCKED">Bị khóa</option>
                    </select>
                    <div class="form-text">Người bị khóa không đăng nhập được; dữ liệu cũ vẫn giữ nguyên.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-pill-outline" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn-pill-primary" data-busy="Đang lưu...">Lưu</button>
            </div>
        </form>
    </div>
</div>

<div class="modal" id="user-delete-modal" tabindex="-1" aria-labelledby="user-delete-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="user-delete-form">
            <div class="modal-header">
                <h2 class="modal-title fs-6 fw-semibold" id="user-delete-title">Xóa tài khoản?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div class="app-form-alert" data-form-alert hidden></div>
                <p class="mb-0 text-break">
                    Tài khoản <strong data-user-name></strong> sẽ bị xóa và không khôi phục được.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-pill-outline" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn-pill-danger" data-busy="Đang xóa...">Xóa</button>
            </div>
        </form>
    </div>
</div>

<div class="modal" id="user-reset-modal" tabindex="-1" aria-labelledby="user-reset-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="user-reset-form">
            <div class="modal-header">
                <h2 class="modal-title fs-6 fw-semibold" id="user-reset-title">Đặt lại mật khẩu?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div class="app-form-alert" data-form-alert hidden></div>
                <p class="mb-0 text-break">
                    Mật khẩu hiện tại của <strong data-user-name></strong> sẽ không dùng được nữa.
                    Hệ thống tạo một mật khẩu tạm để bạn gửi cho người dùng.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-pill-outline" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn-pill-primary" data-busy="Đang đặt lại...">Đặt lại</button>
            </div>
        </form>
    </div>
</div>

<?php // A static backdrop: a click beside the modal must not lose the password, which is shown only once. ?>
<div class="modal" id="password-modal" tabindex="-1" aria-labelledby="password-title" aria-hidden="true"
     data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-6 fw-semibold" id="password-title">Mật khẩu tạm</h2>
            </div>
            <div class="modal-body">
                <p class="text-break">
                    Gửi mật khẩu này cho <strong data-user-name></strong>.
                    <strong>Mật khẩu chỉ hiện một lần</strong>; người dùng phải đổi khi đăng nhập.
                </p>
                <label class="form-label" for="temporary-password">Mật khẩu tạm</label>
                <div class="input-group">
                    <input class="form-control font-monospace" id="temporary-password" readonly autocomplete="off">
                    <button type="button" class="btn btn-outline-secondary" id="password-copy">Sao chép</button>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-pill-primary" data-bs-dismiss="modal">Đã lưu lại, đóng</button>
            </div>
        </div>
    </div>
</div>
