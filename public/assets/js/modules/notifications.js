/**
 * Personal notifications inbox (M3-05, FR-19).
 * Lists, filters, marks read, marks all read, and deletes notifications via /api/notifications
 * without reloading the page. Uses textContent / DOM nodes only.
 */
(function () {
  'use strict';

  const ENDPOINT = '/api/notifications';
  const byId = (id) => document.getElementById(id);

  const TYPE_LABELS = {
    APPLICATION: { status: 'PENDING', label: 'Đơn đăng ký' },
    PROPOSAL: { status: 'NEEDS_INFO', label: 'Đề xuất DN' },
    ASSIGNMENT: { status: 'OPEN', label: 'Phân công' },
    JOURNAL: { status: 'SUBMITTED', label: 'Nhật ký' },
    REMINDER: { status: 'PENDING', label: 'Nhắc nhở' },
    RISK: { status: 'AT_RISK', label: 'Cảnh báo nguy cơ' },
    GRADE: { status: 'PUBLISHED', label: 'Điểm tổng kết' },
    ANNOUNCEMENT: { status: 'ACTIVE', label: 'Thông báo chung' },
  };

  const markAllBtn = byId('notification-mark-all');
  const unreadPill = byId('notification-unread-pill');
  const unreadText = byId('notification-unread-text');
  const noticeBox = byId('notification-notice');
  const deleteForm = byId('notification-delete-form');
  const deleteModal = new bootstrap.Modal(byId('notification-delete-modal'));

  let current = null;

  function showNotice(message, isError) {
    const alert = document.createElement('div');
    alert.className = 'app-form-alert ' + (isError ? 'is-error' : 'is-success');
    alert.textContent = message;
    noticeBox.replaceChildren(alert);
  }

  function syncUnreadCount(rawCount) {
    const count = Math.max(0, Number(rawCount) || 0);
    if (window.NotificationBell) {
      window.NotificationBell.update(count);
    }
    if (unreadPill && unreadText) {
      unreadText.textContent = count + ' chưa đọc';
      unreadPill.hidden = count === 0;
    }
    if (markAllBtn) {
      markAllBtn.disabled = count === 0;
    }
  }

  function formatTimestamp(sqlDateTime) {
    if (!sqlDateTime || typeof sqlDateTime !== 'string') {
      return '';
    }
    const parts = sqlDateTime.split(' ');
    const dateParts = (parts[0] || '').split('-');
    if (dateParts.length !== 3) {
      return sqlDateTime;
    }
    const timePart = (parts[1] || '').slice(0, 5);
    return dateParts[2] + '/' + dateParts[1] + '/' + dateParts[0] + (timePart ? ' ' + timePart : '');
  }

  function iconButton(icon, label, onClick, extraClass) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'app-icon-btn' + (extraClass ? ' ' + extraClass : '');
    button.title = label;
    button.setAttribute('aria-label', label);
    const glyph = document.createElement('i');
    glyph.className = 'bi ' + icon;
    glyph.setAttribute('aria-hidden', 'true');
    button.append(glyph);
    button.addEventListener('click', onClick);
    return button;
  }

  async function handleMarkRead(row, navigateToUrl) {
    if (!row.is_read) {
      const res = await Api.post(ENDPOINT + '/' + row.notification_id + '/read', {});
      if (!res.success) {
        showNotice(res.message || 'Không thể đánh dấu đã đọc.', true);
        return;
      }
      if (res.data && typeof res.data.unread_count === 'number') {
        syncUnreadCount(res.data.unread_count);
      }
      if (!navigateToUrl) {
        showNotice(res.message || 'Đã đánh dấu thông báo là đã đọc.', false);
        table.load(table.page);
      }
    }
    if (navigateToUrl) {
      window.location.assign(Api.url(navigateToUrl));
    }
  }

  function openDelete(row) {
    current = row;
    FormHelper.clearErrors(deleteForm);
    byId('notification-delete-name').textContent = row.title;
    deleteModal.show();
  }

  const table = new DataTable('#notification-table', {
    endpoint: ENDPOINT,
    perPage: 15,
    searchPlaceholder: 'Tìm theo tiêu đề hoặc nội dung thông báo',
    filterDefs: [
      {
        name: 'is_read',
        label: 'Trạng thái đọc',
        placeholder: 'Tất cả trạng thái',
        options: [
          { value: '0', label: 'Chưa đọc' },
          { value: '1', label: 'Đã đọc' },
        ],
      },
      {
        name: 'type',
        label: 'Phân loại',
        placeholder: 'Tất cả phân loại',
        options: Object.keys(TYPE_LABELS).map((key) => ({
          value: key,
          label: TYPE_LABELS[key].label,
        })),
      },
    ],
    emptyTitle: 'Chưa có thông báo nào',
    emptyDescription: 'Khi có kết quả đăng ký, phân công, nhật ký hoặc nhắc nhở, thông báo sẽ hiện tại đây.',
    onLoaded: (_parsed, res) => {
      if (res && res.data && typeof res.data.unread_count === 'number') {
        syncUnreadCount(res.data.unread_count);
      }
    },
    columns: [
      {
        label: 'Phân loại',
        render: (row) => {
          const meta = TYPE_LABELS[row.notification_type] || { status: 'DRAFT', label: row.notification_type };
          return StatusBadge.createElement(meta.status, meta.label);
        },
      },
      {
        label: 'Nội dung',
        render: (row) => {
          const wrap = document.createElement('div');
          const title = document.createElement('div');
          title.className = row.is_read ? 'fw-medium' : 'fw-bold';
          title.textContent = row.title;

          const body = document.createElement('div');
          body.className = 'text-muted small mt-1';
          body.textContent = row.message;

          wrap.append(title, body);
          return wrap;
        },
      },
      {
        label: 'Trạng thái',
        render: (row) => (row.is_read
          ? StatusBadge.createElement('CLOSED', 'Đã đọc')
          : StatusBadge.createElement('PENDING', 'Chưa đọc')),
      },
      {
        label: 'Thời gian',
        className: 'text-nowrap text-muted small',
        render: (row) => document.createTextNode(formatTimestamp(row.created_at)),
      },
      {
        label: 'Thao tác',
        align: 'right',
        render: (row) => {
          const actions = document.createElement('div');
          actions.className = 'd-inline-flex gap-2';

          if (row.related_url) {
            actions.append(
              iconButton('bi-box-arrow-up-right', 'Mở liên kết chi tiết', () => handleMarkRead(row, row.related_url))
            );
          }
          if (!row.is_read) {
            actions.append(
              iconButton('bi-check2', 'Đánh dấu đã đọc', () => handleMarkRead(row, null))
            );
          }
          actions.append(
            iconButton('bi-trash', 'Xóa thông báo', () => openDelete(row))
          );
          return actions;
        },
      },
    ],
  });

  if (markAllBtn) {
    markAllBtn.addEventListener('click', async () => {
      markAllBtn.disabled = true;
      const res = await Api.post(ENDPOINT + '/read-all', {});
      if (!res.success) {
        markAllBtn.disabled = false;
        showNotice(res.message || 'Không thể đánh dấu tất cả đã đọc.', true);
        return;
      }
      syncUnreadCount(0);
      showNotice(res.message || 'Đã đánh dấu tất cả thông báo là đã đọc.', false);
      table.load(table.page);
    });
  }

  FormHelper.bind(deleteForm, {
    method: 'DELETE',
    endpoint: () => ENDPOINT + '/' + current.notification_id,
    silentSuccess: true,
    onSuccess: (res) => {
      deleteModal.hide();
      if (res.data && typeof res.data.unread_count === 'number') {
        syncUnreadCount(res.data.unread_count);
      }
      showNotice(res.message || 'Đã xóa thông báo.', false);
      table.load(table.items.length === 1 && table.page > 1 ? table.page - 1 : table.page);
    },
    onError: (res) => FormHelper.showErrors(deleteForm, {}, res.message),
  });
})();
