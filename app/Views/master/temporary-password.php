<?php // For users.php and students.php; temporary-password.js fills it in. The backdrop is static:
// a click beside the modal must not lose the password, which is shown only once. ?>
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
