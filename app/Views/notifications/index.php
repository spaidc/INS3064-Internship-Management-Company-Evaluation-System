<?php // FR-19: Personal notification inbox, filterable and interactive without page reload. ?>
<div class="app-page-header">
    <div>
        <h1>Thông báo</h1>
        <p>Theo dõi kết quả đăng ký, phân công, phản hồi nhật ký, nhắc nhở và thông báo chung.</p>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <span id="notification-unread-pill" class="status-badge is-pending" hidden>
            <span class="s-dot" aria-hidden="true"></span>
            <span id="notification-unread-text">0 chưa đọc</span>
        </span>
        <button type="button" class="btn-pill-outline" id="notification-mark-all" disabled>
            <i class="bi bi-check2-all" aria-hidden="true"></i> Đánh dấu tất cả đã đọc
        </button>
    </div>
</div>

<div id="notification-notice" role="status" aria-live="polite"></div>
<div id="notification-table" class="app-card overflow-hidden"></div>

<div class="modal" id="notification-delete-modal" tabindex="-1" aria-labelledby="notification-delete-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="notification-delete-form">
            <div class="modal-header">
                <h2 class="modal-title fs-6 fw-semibold" id="notification-delete-title">Xóa thông báo?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div class="app-form-alert" data-form-alert hidden></div>
                <p class="mb-0">Thông báo <strong id="notification-delete-name"></strong> sẽ bị xóa khỏi hộp thư của bạn.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-pill-outline" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn-pill-danger" data-busy="Đang xóa...">Xóa</button>
            </div>
        </form>
    </div>
</div>
