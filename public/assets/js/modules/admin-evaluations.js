/**
 * Admin evaluation overview & reopen screen (M4-08 part 2: FR-21, FR-22, BR-09).
 *
 * Allows Admin to inspect company & lecturer evaluations side-by-side via pill tabs,
 * filter by KPI cards/status/semester, and reopen SUBMITTED evaluations back to DRAFT.
 * All dynamic content is built with createElement/textContent (XSS-safe).
 */
(function () {
  'use strict';

  const SIDES = {
    company: {
      endpoint: '/api/company-evaluations',
      scoreLabel: 'Điểm DN',
      sideTitle: 'doanh nghiệp',
      evaluatorLabel: 'Người hướng dẫn DN',
      searchPlaceholder: 'Tìm theo tên, MSSV, vị trí hoặc công ty...',
      emptyTitle: 'Chưa có phiếu đánh giá doanh nghiệp',
      emptyDescription: 'Các phân công thực tập và phiếu đánh giá từ doanh nghiệp sẽ hiển thị tại đây.',
    },
    lecturer: {
      endpoint: '/api/lecturer-evaluations',
      scoreLabel: 'Điểm GV',
      sideTitle: 'giảng viên',
      evaluatorLabel: 'Giảng viên hướng dẫn',
      searchPlaceholder: 'Tìm theo tên, MSSV, vị trí hoặc công ty...',
      emptyTitle: 'Chưa có phiếu đánh giá giảng viên',
      emptyDescription: 'Các phân công thực tập và phiếu đánh giá từ giảng viên sẽ hiển thị tại đây.',
    },
  };

  const byId = (id) => document.getElementById(id);

  const tabButtons = Array.prototype.slice.call(document.querySelectorAll('[data-side]'));
  const kpiCards = Array.prototype.slice.call(document.querySelectorAll('[data-kpi-status]'));

  const detailModalEl = byId('admin-eval-detail-modal');
  const detailModal = new bootstrap.Modal(detailModalEl);
  const detailReopenBtn = byId('admin-eval-detail-reopen-btn');

  const reopenForm = byId('admin-eval-reopen-form');
  const reopenModalEl = byId('admin-eval-reopen-modal');
  const reopenModal = new bootstrap.Modal(reopenModalEl);

  let activeSide = 'company';
  let semesterOptions = [];
  let table = null;
  let currentDetail = null;
  let reopenTarget = null;
  let statsRequestId = 0;

  function sideMeta() {
    return SIDES[activeSide] || SIDES.company;
  }

  function formatDateRange(startIso, endIso) {
    const s = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(startIso || ''));
    const e = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(endIso || ''));
    if (!s || !e) {
      return '—';
    }
    const startText = s[1] === e[1] ? s[3] + '/' + s[2] : s[3] + '/' + s[2] + '/' + s[1].slice(-2);
    const endText = e[3] + '/' + e[2] + '/' + e[1].slice(-2);
    return startText + ' – ' + endText;
  }

  function formatDateTime(isoDt) {
    if (!isoDt) {
      return '';
    }
    const m = /^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/.exec(String(isoDt));
    return m ? m[3] + '/' + m[2] + '/' + m[1] + ' ' + m[4] + ':' + m[5] : String(isoDt);
  }

  function formatScore(raw) {
    if (raw === null || raw === undefined || String(raw).trim() === '') {
      return '';
    }
    const str = String(raw).trim();
    if (!/^\d+(\.\d+)?$/.test(str)) {
      return str;
    }
    return str.replace(/\.00$/, '').replace(/(\.\d)0$/, '$1');
  }

  function statusBadgeNode(status) {
    if (status === 'SUBMITTED') {
      return StatusBadge.createElement('APPROVED', 'Đã nộp');
    }
    if (status === 'DRAFT') {
      return StatusBadge.createElement('DRAFT', 'Bản nháp');
    }
    return StatusBadge.createElement('TODO', 'Chưa chấm');
  }

  function iconButton(iconClass, label, onClick) {
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'app-icon-btn sem-action-btn';
    btn.title = label;
    btn.setAttribute('aria-label', label);
    const i = document.createElement('i');
    i.className = 'bi ' + iconClass;
    i.setAttribute('aria-hidden', 'true');
    btn.appendChild(i);
    btn.addEventListener('click', onClick);
    return btn;
  }

  function showNotice(message) {
    const notice = document.createElement('div');
    notice.className = 'app-form-alert is-success';
    notice.textContent = message;
    byId('admin-eval-notice').replaceChildren(notice);
  }

  function updateScoreVisual(raw) {
    const fill = byId('detail-score-bar-fill');
    const hint = byId('detail-score-hint');
    while (hint.firstChild) {
      hint.removeChild(hint.firstChild);
    }
    const dot = document.createElement('span');
    dot.className = 's-dot';
    dot.setAttribute('aria-hidden', 'true');
    hint.appendChild(dot);

    const text = formatScore(raw);
    if (!text) {
      fill.style.width = '0%';
      fill.dataset.tone = 'neutral';
      hint.className = 'status-badge is-draft tabular-nums';
      hint.appendChild(document.createTextNode('Chưa nhập điểm'));
      return;
    }

    const num = Math.min(100, Math.max(0, Number(raw) || 0));
    fill.style.width = num + '%';
    let label;
    let badgeClass;
    let tone;
    if (num >= 85) {
      label = 'Xuất sắc';
      badgeClass = 'is-open';
      tone = 'ok';
    } else if (num >= 70) {
      label = 'Khá / Tốt';
      badgeClass = 'is-open';
      tone = 'accent';
    } else if (num >= 50) {
      label = 'Đạt';
      badgeClass = 'is-pending';
      tone = 'warn';
    } else {
      label = 'Dưới 50';
      badgeClass = 'is-risk';
      tone = 'risk';
    }
    fill.dataset.tone = tone;
    hint.className = 'status-badge ' + badgeClass + ' tabular-nums';
    hint.appendChild(document.createTextNode(text + ' / 100 · ' + label));
  }

  function syncKpiSelection() {
    const selected = String((table && table.filters && table.filters.status) || '');
    kpiCards.forEach((card) => {
      const isSelected = card.dataset.kpiStatus === selected;
      card.classList.toggle('is-selected', isSelected);
      card.setAttribute('aria-pressed', String(isSelected));
    });
  }

  function syncTabs() {
    tabButtons.forEach((btn) => {
      const isActive = btn.dataset.side === activeSide;
      btn.classList.toggle('is-active', isActive);
      btn.setAttribute('aria-selected', String(isActive));
    });
  }

  async function refreshSummaryStats() {
    const reqId = ++statsRequestId;
    const res = await Api.get(sideMeta().endpoint, { per_page: 100 });
    if (reqId !== statsRequestId || !res.success || !res.data || !Array.isArray(res.data.items)) {
      return;
    }

    const counts = { NOT_STARTED: 0, DRAFT: 0, SUBMITTED: 0 };
    let scoreSum = 0;
    let scoreCount = 0;

    res.data.items.forEach((row) => {
      const st = row.evaluation_status || 'NOT_STARTED';
      if (Object.prototype.hasOwnProperty.call(counts, st)) {
        counts[st] += 1;
      }
      if (st === 'SUBMITTED' && row.score !== null && row.score !== undefined && row.score !== '') {
        scoreSum += Number(row.score);
        scoreCount += 1;
      }
    });

    byId('stat-not-started').textContent = String(counts.NOT_STARTED);
    byId('stat-draft').textContent = String(counts.DRAFT);
    byId('stat-submitted').textContent = String(counts.SUBMITTED);

    byId('stat-not-started-sub').textContent = counts.NOT_STARTED > 0
      ? 'Chờ ' + sideMeta().sideTitle + ' nhập điểm'
      : 'Không còn sinh viên chờ chấm';
    byId('stat-draft-sub').textContent = counts.DRAFT > 0
      ? 'Đang soạn, chưa gửi chính thức'
      : 'Không có bản nháp đang lưu';
    byId('stat-submitted-sub').textContent = scoreCount > 0
      ? 'Điểm TB: ' + formatScore((scoreSum / scoreCount).toFixed(2)) + ' / 100'
      : 'Chưa có phiếu đã gửi';
  }

  function openDetailModal(row) {
    currentDetail = row;
    const meta = sideMeta();
    const status = row.evaluation_status || 'NOT_STARTED';

    byId('admin-eval-detail-title').textContent = 'Chi tiết phiếu đánh giá ' + meta.sideTitle;
    byId('detail-student-name').textContent = row.student_name || '—';
    byId('detail-student-meta').textContent = [row.student_code, row.program_code].filter(Boolean).join(' · ') || '—';
    byId('detail-position-meta').textContent = [row.position_title, row.company_name, row.semester_name].filter(Boolean).join(' · ') || '—';
    byId('detail-evaluator-meta').textContent = meta.evaluatorLabel + ': ' + (row.assigned_evaluator_name || '—');
    byId('detail-status-slot').replaceChildren(statusBadgeNode(status));
    byId('detail-score-label').textContent = meta.scoreLabel + ' (0–100)';

    const scoreStr = formatScore(row.score);
    byId('detail-score').value = scoreStr ? scoreStr + ' / 100' : 'Chưa nhập điểm';
    byId('detail-comment').value = row.comment || '';
    updateScoreVisual(row.score);

    const submittedNote = byId('detail-submitted-note');
    if (status === 'SUBMITTED' && row.submitted_at) {
      submittedNote.textContent = 'Phiếu đã gửi chính thức lúc ' + formatDateTime(row.submitted_at) + '.';
      submittedNote.hidden = false;
    } else if (row.assignment_status === 'CANCELLED') {
      submittedNote.textContent = 'Phân công đã bị hủy nên không thể mở lại phiếu đánh giá.';
      submittedNote.hidden = false;
    } else {
      submittedNote.hidden = true;
    }

    const canReopen = status === 'SUBMITTED' && row.evaluation_id && row.assignment_status !== 'CANCELLED';
    detailReopenBtn.hidden = !canReopen;
    detailModal.show();
  }

  function openReopenModal(row) {
    reopenTarget = { side: activeSide, row: row };
    FormHelper.clearErrors(reopenForm);
    byId('reopen-side-label').textContent = sideMeta().sideTitle;
    byId('reopen-student-name').textContent = (row.student_name || '') + ' (' + (row.student_code || '') + ')';
    reopenModal.show();
  }

  function buildTable() {
    if (table) {
      table.destroy();
      table = null;
    }

    const meta = sideMeta();
    const filterDefs = [{
      name: 'status',
      label: 'Trạng thái',
      placeholder: 'Tất cả trạng thái',
      options: [
        { value: 'NOT_STARTED', label: 'Chưa chấm' },
        { value: 'DRAFT', label: 'Bản nháp' },
        { value: 'SUBMITTED', label: 'Đã nộp' },
      ],
    }];

    if (semesterOptions.length > 0) {
      filterDefs.push({
        name: 'semester_id',
        label: 'Kỳ thực tập',
        placeholder: 'Tất cả kỳ thực tập',
        options: semesterOptions,
      });
    }

    table = new DataTable('#admin-eval-table', {
      endpoint: meta.endpoint,
      searchPlaceholder: meta.searchPlaceholder,
      filterDefs: filterDefs,
      emptyTitle: meta.emptyTitle,
      emptyDescription: meta.emptyDescription,
      onLoaded: () => syncKpiSelection(),
      columns: [
        {
          label: 'Sinh viên',
          className: 'eval-student-col',
          render: (row) => {
            const wrap = document.createElement('div');
            const name = document.createElement('div');
            name.className = 'sem-title-main';
            name.textContent = row.student_name || '—';
            const sub = document.createElement('div');
            sub.className = 'sem-date-sub tabular-nums';
            sub.textContent = [row.student_code, row.program_code].filter(Boolean).join(' · ');
            wrap.append(name, sub);
            return wrap;
          },
        },
        {
          label: 'Vị trí & Người chấm',
          className: 'eval-position-col',
          render: (row) => {
            const wrap = document.createElement('div');
            const pos = document.createElement('div');
            pos.className = 'sem-date-main eval-truncate';
            pos.textContent = row.position_title || '—';
            pos.title = row.position_title || '';
            const sub = document.createElement('div');
            sub.className = 'sem-date-sub eval-truncate';
            sub.textContent = [row.assigned_evaluator_name, row.company_name].filter(Boolean).join(' · ');
            sub.title = sub.textContent;
            wrap.append(pos, sub);
            return wrap;
          },
        },
        {
          label: 'Thời gian',
          className: 'sem-cell-nowrap',
          render: (row) => {
            const wrap = document.createElement('div');
            const range = document.createElement('div');
            range.className = 'sem-date-main tabular-nums';
            range.textContent = formatDateRange(row.actual_start_date, row.effective_end_date);
            wrap.appendChild(range);
            if (row.submitted_at) {
              const sub = document.createElement('div');
              sub.className = 'sem-date-sub tabular-nums';
              sub.textContent = 'Gửi ' + formatDateTime(row.submitted_at);
              wrap.appendChild(sub);
            } else if (row.semester_name) {
              const sub = document.createElement('div');
              sub.className = 'sem-date-sub';
              sub.textContent = row.semester_name;
              wrap.appendChild(sub);
            }
            return wrap;
          },
        },
        {
          label: meta.scoreLabel,
          className: 'sem-cell-nowrap',
          render: (row) => {
            const wrap = document.createElement('div');
            const scoreStr = formatScore(row.score);
            if (!scoreStr) {
              const empty = document.createElement('span');
              empty.className = 'text-muted small';
              empty.textContent = 'Chưa nhập';
              wrap.appendChild(empty);
              return wrap;
            }
            const label = document.createElement('div');
            label.className = 'sem-date-main tabular-nums';
            label.textContent = scoreStr + ' / 100';

            const bar = document.createElement('div');
            bar.className = 'sem-weight-bar eval-mini-bar';
            bar.setAttribute('aria-hidden', 'true');
            const fill = document.createElement('div');
            fill.className = 'sem-weight-bar-fill';
            const num = Math.min(100, Math.max(0, Number(row.score) || 0));
            fill.style.width = num + '%';
            if (num < 50) {
              fill.style.background = 'var(--status-rejected-dot)';
            } else if (num >= 80) {
              fill.style.background = 'var(--status-approved-dot)';
            }
            bar.appendChild(fill);

            wrap.append(label, bar);
            return wrap;
          },
        },
        {
          label: 'Trạng thái',
          className: 'sem-cell-nowrap',
          render: (row) => statusBadgeNode(row.evaluation_status || 'NOT_STARTED'),
        },
        {
          label: 'Thao tác',
          className: 'sem-cell-nowrap',
          align: 'right',
          render: (row) => {
            const actions = document.createElement('div');
            actions.className = 'd-inline-flex gap-2';
            actions.appendChild(
              iconButton('bi-eye', 'Xem phiếu ' + (row.student_name || ''), () => openDetailModal(row))
            );
            const canReopen = (row.evaluation_status || '') === 'SUBMITTED'
              && row.evaluation_id
              && row.assignment_status !== 'CANCELLED';
            if (canReopen) {
              actions.appendChild(
                iconButton('bi-arrow-counterclockwise', 'Mở lại phiếu ' + (row.student_name || ''), () => openReopenModal(row))
              );
            }
            return actions;
          },
        },
      ],
    });
  }

  function switchSide(side) {
    if (!SIDES[side] || side === activeSide) {
      return;
    }
    activeSide = side;
    syncTabs();
    buildTable();
    refreshSummaryStats();
  }

  tabButtons.forEach((btn) => {
    btn.addEventListener('click', () => switchSide(btn.dataset.side));
  });

  kpiCards.forEach((card) => {
    card.addEventListener('click', () => {
      if (!table) {
        return;
      }
      const targetStatus = card.dataset.kpiStatus || '';
      const currentStatus = String((table.filters && table.filters.status) || '');
      table.setFilter('status', currentStatus === targetStatus ? '' : targetStatus);
      syncKpiSelection();
    });
  });

  detailReopenBtn.addEventListener('click', () => {
    if (!currentDetail) {
      return;
    }
    const row = currentDetail;
    detailModal.hide();
    openReopenModal(row);
  });

  FormHelper.bind(reopenForm, {
    method: 'POST',
    endpoint: () => SIDES[reopenTarget.side].endpoint + '/' + reopenTarget.row.evaluation_id + '/reopen',
    silentSuccess: true,
    onSuccess: (res) => {
      reopenModal.hide();
      showNotice(res.message || 'Đã mở lại phiếu đánh giá.');
      table.reload();
      refreshSummaryStats();
    },
    onError: (res) => FormHelper.showErrors(reopenForm, {}, res.message),
  });

  Api.get('/api/semesters', { per_page: 100 }).then((res) => {
    semesterOptions = res.success && res.data && Array.isArray(res.data.items)
      ? res.data.items.map((s) => ({ value: String(s.semester_id), label: s.semester_name }))
      : [];
    syncTabs();
    buildTable();
    refreshSummaryStats();
  });
})();
