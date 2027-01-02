/**
 * Shared dashboard frame behavior (M4-09).
 *
 * Loads semester metadata from GET /api/semesters?per_page=100, populates the
 * semester selector, updates hero card metadata without full page reload, and
 * exposes window.DashboardFrame for M4-13 live metric hydration.
 * All dynamic DOM updates use createElement/textContent (XSS-safe).
 */
(function (global) {
  'use strict';

  const byId = (id) => document.getElementById(id);
  const selectEl = byId('dashboard-semester-select');
  const noticeEl = byId('dashboard-notice');

  let semesters = [];
  let selectedSemesterId = null;
  const listeners = [];

  function formatDate(isoDate) {
    const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(isoDate || ''));
    return m ? m[3] + '/' + m[2] + '/' + m[1] : '—';
  }

  function formatDateTime(isoDt) {
    const m = /^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/.exec(String(isoDt || ''));
    if (!m) {
      return formatDate(isoDt);
    }
    return m[3] + '/' + m[2] + '/' + m[1] + ' ' + m[4] + ':' + m[5];
  }

  function formatNumber(raw) {
    if (raw === null || raw === undefined || String(raw).trim() === '') {
      return '—';
    }
    const str = String(raw).trim();
    if (!/^\d+(\.\d+)?$/.test(str)) {
      return str;
    }
    return str.replace(/\.00$/, '').replace(/(\.\d)0$/, '$1');
  }

  function setText(id, value) {
    const node = byId(id);
    if (node) {
      node.textContent = value;
    }
  }

  function renderStatusBadge(status) {
    const slot = byId('dash-semester-badge');
    if (!slot || !global.StatusBadge) {
      return;
    }
    let badgeStatus = 'DRAFT';
    let label = 'Bản nháp';
    if (status === 'ACTIVE') {
      badgeStatus = 'APPROVED';
      label = 'Đang hoạt động';
    } else if (status === 'CLOSED') {
      badgeStatus = 'CLOSED';
      label = 'Đã đóng';
    }
    slot.replaceChildren(global.StatusBadge.createElement(badgeStatus, label));
  }

  function showNotice(message, isError) {
    if (!noticeEl) {
      return;
    }
    if (!message) {
      noticeEl.replaceChildren();
      return;
    }
    const alert = document.createElement('div');
    alert.className = 'app-form-alert ' + (isError ? 'is-error' : 'is-success');
    alert.setAttribute('role', isError ? 'alert' : 'status');
    alert.textContent = message;
    noticeEl.replaceChildren(alert);
  }

  function renderSemester(sem) {
    if (!sem) {
      setText('dash-semester-name', 'Chưa có kỳ thực tập');
      setText('dash-internship-dates', '—');
      setText('dash-reg-close', '—');
      setText('dash-weights', '—');
      setText('dash-passing-score', '—');
      const slot = byId('dash-semester-badge');
      if (slot && global.StatusBadge) {
        slot.replaceChildren(global.StatusBadge.createElement('DRAFT', 'Chưa cấu hình'));
      }
      return;
    }

    renderStatusBadge(sem.status);
    setText('dash-semester-name', sem.semester_name || 'Kỳ thực tập');
    setText(
      'dash-internship-dates',
      formatDate(sem.internship_start_date) + ' – ' + formatDate(sem.internship_end_date)
    );
    setText('dash-reg-close', formatDateTime(sem.registration_close_at));
    setText(
      'dash-weights',
      'DN ' + formatNumber(sem.company_weight) + '% · GV ' + formatNumber(sem.lecturer_weight) + '%'
    );
    setText('dash-passing-score', formatNumber(sem.passing_score) + ' / 100');
  }

  function notifyListeners() {
    listeners.forEach((fn) => {
      try {
        fn(selectedSemesterId);
      } catch (err) {
        // Keep other listeners running.
      }
    });
  }

  function populateSelect() {
    if (!selectEl) {
      return;
    }
    while (selectEl.firstChild) {
      selectEl.removeChild(selectEl.firstChild);
    }
    if (semesters.length === 0) {
      const opt = document.createElement('option');
      opt.value = '';
      opt.textContent = 'Chưa có kỳ thực tập';
      selectEl.appendChild(opt);
      selectEl.disabled = true;
      return;
    }

    const statusText = { ACTIVE: 'Đang hoạt động', DRAFT: 'Bản nháp', CLOSED: 'Đã đóng' };
    semesters.forEach((sem) => {
      const opt = document.createElement('option');
      opt.value = String(sem.semester_id);
      const suffix = statusText[sem.status] ? ' · ' + statusText[sem.status] : '';
      opt.textContent = (sem.semester_name || ('Kỳ #' + sem.semester_id)) + suffix;
      if (String(sem.semester_id) === String(selectedSemesterId)) {
        opt.selected = true;
      }
      selectEl.appendChild(opt);
    });
    selectEl.disabled = false;
  }

  function findSemesterById(id) {
    return semesters.find((s) => String(s.semester_id) === String(id)) || null;
  }

  global.DashboardFrame = {
    getSemesterId: () => selectedSemesterId,
    onSemesterChange: (callback) => {
      if (typeof callback === 'function') {
        listeners.push(callback);
      }
    },
  };

  if (selectEl) {
    selectEl.addEventListener('change', () => {
      const val = selectEl.value;
      selectedSemesterId = val ? Number(val) : null;
      renderSemester(findSemesterById(selectedSemesterId));
      notifyListeners();
    });
  }

  if (!byId('dashboard-page') || !global.Api) {
    return;
  }

  global.Api.get('/api/semesters', { per_page: 100 }).then((res) => {
    if (!res.success || !res.data || !Array.isArray(res.data.items)) {
      semesters = [];
      selectedSemesterId = null;
      populateSelect();
      renderSemester(null);
      if (res && res.message) {
        showNotice(res.message, true);
      }
      return;
    }

    showNotice('', false);
    semesters = res.data.items;
    const active = semesters.find((s) => s.status === 'ACTIVE');
    const initial = active || semesters[0] || null;
    selectedSemesterId = initial ? Number(initial.semester_id) : null;

    populateSelect();
    renderSemester(initial);
    notifyListeners();
  });
})(typeof window !== 'undefined' ? window : globalThis);
