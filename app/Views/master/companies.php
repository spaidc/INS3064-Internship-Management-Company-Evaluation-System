<?php // FR-05, BR-22. The limits are the column sizes in schema.sql; CompanyService checks everything again. ?>
<div class="app-page-header">
    <div>
        <h1>Doanh nghiệp</h1>
        <p>Các công ty nhà trường chấp nhận cho sinh viên thực tập.</p>
    </div>
    <button type="button" class="btn-pill-primary" id="company-add">
        <i class="bi bi-plus-lg" aria-hidden="true"></i> Thêm công ty
    </button>
</div>

<div id="company-notice" role="status"></div>
<div id="company-table" class="app-card overflow-hidden"></div>

<div class="modal" id="company-modal" tabindex="-1" aria-labelledby="company-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form class="modal-content" id="company-form" novalidate>
            <div class="modal-header">
                <h2 class="modal-title fs-6 fw-semibold" id="company-modal-title"></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div class="app-form-alert" data-form-alert hidden></div>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label" for="company_name">Tên công ty <span class="text-danger">*</span></label>
                        <input class="form-control" id="company_name" name="company_name" maxlength="200"
                               autocomplete="off" required>
                        <div class="form-check mt-2" id="same-name" hidden>
                            <input class="form-check-input" type="checkbox" id="confirm_same_name"
                                   name="confirm_same_name" value="1">
                            <label class="form-check-label" for="confirm_same_name">
                                Đây là một công ty khác, vẫn lưu với tên này
                            </label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="tax_code">Mã số thuế</label>
                        <input class="form-control" id="tax_code" name="tax_code" maxlength="30" autocomplete="off"
                               aria-describedby="tax_code-hint">
                        <div class="form-text" id="tax_code-hint">Để trống nếu công ty không có mã số thuế Việt Nam.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="status">Trạng thái <span class="text-danger">*</span></label>
                        <select class="form-select" id="status" name="status" aria-describedby="status-hint">
                            <option value="ACTIVE">Đang hợp tác</option>
                            <option value="INACTIVE">Ngừng hợp tác</option>
                        </select>
                        <div class="form-text" id="status-hint">Công ty ngừng hợp tác không mở được vị trí mới.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="contact_email">Email liên hệ</label>
                        <input class="form-control" type="email" id="contact_email" name="contact_email" maxlength="255"
                               autocomplete="off">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="contact_phone">Số điện thoại</label>
                        <input class="form-control" type="tel" id="contact_phone" name="contact_phone" maxlength="30"
                               autocomplete="off">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="industry">Lĩnh vực</label>
                        <input class="form-control" id="industry" name="industry" maxlength="150" autocomplete="off">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="website">Website</label>
                        <input class="form-control" type="url" id="website" name="website" maxlength="255"
                               placeholder="https://" autocomplete="off">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="address">Địa chỉ</label>
                        <input class="form-control" id="address" name="address" maxlength="255" autocomplete="off">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="description">Mô tả</label>
                        <textarea class="form-control" id="description" name="description" rows="3"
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

<div class="modal" id="company-delete-modal" tabindex="-1" aria-labelledby="company-delete-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="company-delete-form">
            <div class="modal-header">
                <h2 class="modal-title fs-6 fw-semibold" id="company-delete-title">Xóa công ty?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div class="app-form-alert" data-form-alert hidden></div>
                <p class="mb-0"><strong id="company-delete-name"></strong> sẽ bị xóa và không khôi phục được.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-pill-outline" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn-pill-danger" data-busy="Đang xóa...">Xóa</button>
            </div>
        </form>
    </div>
</div>
