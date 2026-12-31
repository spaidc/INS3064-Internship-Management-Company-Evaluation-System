/**
 * Topbar notification bell badge updater (M3-05, FR-19).
 *
 * Updates #notification-unread-count in layouts/main.php using textContent only.
 * Exposes window.NotificationBell.update(count) and window.NotificationBell.refresh().
 */
(function (global) {
  'use strict';

  function updateBadge(rawCount) {
    const badge = global.document.getElementById('notification-unread-count');
    const bell = global.document.getElementById('notification-bell');
    const count = Math.max(0, Number(rawCount) || 0);

    if (badge) {
      if (count > 0) {
        badge.textContent = count > 99 ? '99+' : String(count);
        badge.hidden = false;
      } else {
        badge.textContent = '0';
        badge.hidden = true;
      }
    }

    if (bell) {
      bell.setAttribute(
        'aria-label',
        count > 0 ? 'Thông báo (' + count + ' chưa đọc)' : 'Thông báo'
      );
    }
  }

  async function refresh() {
    if (!global.Api || !global.document.getElementById('notification-bell')) {
      return;
    }
    const res = await global.Api.get('/api/notifications/unread-count', undefined, {
      redirectOn401: false,
    });
    if (res.success && res.data && typeof res.data.unread_count === 'number') {
      updateBadge(res.data.unread_count);
    }
  }

  global.NotificationBell = {
    update: updateBadge,
    refresh: refresh,
  };

  function boot() {
    // On /notifications, notifications.js updates the bell from the list payload to avoid a double fetch.
    if (global.document.getElementById('notification-table')) {
      return;
    }
    refresh();
  }

  if (global.document.readyState === 'loading') {
    global.document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})(window);
