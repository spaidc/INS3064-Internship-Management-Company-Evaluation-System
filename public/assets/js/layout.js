/**
 * Shared layout interactions & XSS-safe StatusBadge helper (M4-03).
 *
 * - Persists desktop sidebar collapse state in localStorage.
 * - Handles mobile sidebar drawer toggle, backdrop click, and Escape key.
 * - Wires [data-app-logout] buttons with X-CSRF-Token header.
 * - Exposes window.StatusBadge for DataTable and module scripts (textContent only).
 */
(function (global) {
  'use strict';

  const STORAGE_KEY = 'ims.sidebar.collapsed';
  const DESKTOP_BP = 1024;

  const STATUS_MAP = {
    // Gray (draft / closed / inactive)
    DRAFT: { variant: 'is-draft', label: 'Bản nháp' },
    CLOSED: { variant: 'is-draft', label: 'Đã đóng' },
    WITHDRAWN: { variant: 'is-draft', label: 'Đã rút' },
    CANCELLED: { variant: 'is-draft', label: 'Đã hủy' },
    INACTIVE: { variant: 'is-draft', label: 'Ngừng hoạt động' },
    TODO: { variant: 'is-draft', label: 'Chưa làm' },

    // Yellow (pending / submitted / in progress)
    PENDING: { variant: 'is-pending', label: 'Chờ duyệt' },
    SUBMITTED: { variant: 'is-pending', label: 'Đã nộp' },
    IN_PROGRESS: { variant: 'is-pending', label: 'Đang làm' },
    CALCULATED: { variant: 'is-pending', label: 'Đã tính' },

    // Orange (needs revision / info / incomplete)
    NEEDS_REVISION: { variant: 'is-revision', label: 'Cần chỉnh sửa' },
    NEEDS_INFO: { variant: 'is-revision', label: 'Cần bổ sung' },
    INCOMPLETE: { variant: 'is-revision', label: 'Chưa hoàn thành' },

    // Green (approved / passed / active / open / done)
    APPROVED: { variant: 'is-open', label: 'Đã duyệt' },
    PASSED: { variant: 'is-open', label: 'Đạt' },
    ACTIVE: { variant: 'is-open', label: 'Đang hoạt động' },
    OPEN: { variant: 'is-open', label: 'Đang mở' },
    COMPLETED: { variant: 'is-open', label: 'Hoàn thành' },
    DONE: { variant: 'is-open', label: 'Hoàn thành' },
    PUBLISHED: { variant: 'is-open', label: 'Đã công bố' },

    // Red (rejected / failed / locked / risk / full)
    REJECTED: { variant: 'is-risk', label: 'Từ chối' },
    FAILED: { variant: 'is-risk', label: 'Không đạt' },
    LOCKED: { variant: 'is-risk', label: 'Bị khóa' },
    AT_RISK: { variant: 'is-risk', label: 'Có nguy cơ' },
    OVERDUE: { variant: 'is-risk', label: 'Quá hạn' },
    FULL: { variant: 'is-risk', label: 'Hết chỗ' },
  };

  /**
   * Returns { code, variant, label } for a status string.
   * @param {string} status
   * @param {string} [customLabel]
   */
  function badgeMeta(status, customLabel) {
    const code = String(status || '').trim().toUpperCase();
    const found = STATUS_MAP[code] || { variant: 'is-draft', label: code || 'Không rõ' };
    return {
      code: code,
      variant: found.variant,
      label: customLabel || found.label,
    };
  }

  /**
   * Builds a Neutral Halo-Dot status badge DOM element safely without innerHTML.
   * @param {string} status
   * @param {string} [customLabel]
   * @param {boolean} [frosted=false]
   * @returns {HTMLSpanElement}
   */
  function createBadgeElement(status, customLabel, frosted) {
    const meta = badgeMeta(status, customLabel);
    const el = global.document.createElement('span');
    el.className = 'status-badge ' + meta.variant + (frosted ? ' is-frosted' : '');
    el.setAttribute('data-status', meta.code);
    el.title = meta.code;

    const dot = global.document.createElement('span');
    dot.className = 's-dot';
    dot.setAttribute('aria-hidden', 'true');

    el.appendChild(dot);
    el.appendChild(global.document.createTextNode(meta.label));
    return el;
  }

  global.StatusBadge = {
    meta: badgeMeta,
    createElement: createBadgeElement,
  };

  function readCollapsed() {
    try {
      return global.localStorage.getItem(STORAGE_KEY) === '1';
    } catch (error) {
      return false;
    }
  }

  function writeCollapsed(value) {
    try {
      global.localStorage.setItem(STORAGE_KEY, value ? '1' : '0');
    } catch (error) {
      // Ignore storage errors (private mode / quota).
    }
  }

  function initSidebar() {
    const sidebar = global.document.getElementById('app-sidebar');
    const toggle = global.document.getElementById('sidebar-toggle');
    const backdrop = global.document.getElementById('app-backdrop');
    if (!sidebar || !toggle) {
      return;
    }

    if (global.innerWidth >= DESKTOP_BP && readCollapsed()) {
      sidebar.classList.add('is-collapsed');
      toggle.setAttribute('aria-expanded', 'false');
    }

    function closeMobileDrawer() {
      sidebar.classList.remove('is-open');
      if (backdrop) {
        backdrop.classList.remove('is-open');
      }
      if (global.innerWidth < DESKTOP_BP) {
        toggle.setAttribute('aria-expanded', 'false');
      }
    }

    toggle.addEventListener('click', function () {
      if (global.innerWidth < DESKTOP_BP) {
        const isOpen = sidebar.classList.toggle('is-open');
        if (backdrop) {
          backdrop.classList.toggle('is-open', isOpen);
        }
        toggle.setAttribute('aria-expanded', String(isOpen));
        return;
      }
      const isCollapsed = sidebar.classList.toggle('is-collapsed');
      writeCollapsed(isCollapsed);
      toggle.setAttribute('aria-expanded', String(!isCollapsed));
    });

    if (backdrop) {
      backdrop.addEventListener('click', closeMobileDrawer);
    }

    global.document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && sidebar.classList.contains('is-open')) {
        closeMobileDrawer();
      }
    });
  }

  function initLogoutButtons() {
    const buttons = global.document.querySelectorAll('[data-app-logout]');
    buttons.forEach(function (button) {
      button.addEventListener('click', async function () {
        button.disabled = true;
        const meta = global.document.querySelector('meta[name="csrf-token"]');
        const token = meta ? meta.getAttribute('content') || '' : '';
        try {
          const response = await global.fetch(button.dataset.appLogout, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-Token': token,
            },
            body: JSON.stringify({}),
          });
          if (response.status === 200 || response.status === 401) {
            global.location.replace(button.dataset.login);
            return;
          }
          const payload = await response.json().catch(function () {
            return { message: 'Không thể đăng xuất. Vui lòng thử lại.' };
          });
          button.disabled = false;
          global.alert(payload.message || 'Không thể đăng xuất. Vui lòng thử lại.');
        } catch (error) {
          button.disabled = false;
          global.alert('Không kết nối được máy chủ. Vui lòng thử lại.');
        }
      });
    });
  }

  function boot() {
    initSidebar();
    initLogoutButtons();
  }

  if (global.document.readyState === 'loading') {
    global.document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})(window);
