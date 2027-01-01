/**
 * Semesters management screen (M4-06: FR-04, FR-20, BR-11, section 9 gap 4).
 *
 * Uses DataTable, Api, FormHelper, and StatusBadge without full page reloads.
 * All dynamic content is built with createElement/textContent (XSS-safe).
 */
(function () {
  'use strict';

  const ENDPOINT = '/api/semesters';
  const byId = (id) => document.getElementById(id);

  const pageEl = byId('semester-page');
  const assignmentsUrl = (pageEl && pageEl.dataset.assignmentsUrl) || '/assignments';

  const form = byId('semester-form');
  const formModalEl = byId('semester-modal');
  const formModal = new bootstrap.Modal(formModalEl);
  const blockingBox = byId('semester-blocking-box');
  const weightBadge = byId('weight-total-badge');

  const closeForm = byId('semester-close-form');
  const closeModal = new bootstrap.Modal(byId('semester-close-modal'));
  const closeLoading = byId('semester-close-loading');
  const closeBlocker = byId('semester-close-blocker');
  const closeReady = byId('semester-close-ready');
  const closeConfirm = byId('semester-close-confirm');
  const closeLink = byId('semester-close-link');

  const deleteForm = byId('semester-delete-form');
  const deleteModal = new bootstrap.Modal(byId('semester-delete-modal'));

  const DEFAULTS = {
    company_weight: '60',
    lecturer_weight: '40',
    passing_score: '50',
    journal_grace_days: '3',
    journal_late_days: '7',
    stale_after_days: '14',
    revision_due_days: '7',
    risk_missing_journals: '2',
    min_journal_rate: '80',
    evaluation_due_days: '14',
    status: 'DRAFT',
  };

  const PHASE_META = {
    DRAFT: { label: 'Bản nháp', icon: 'bi-pencil-square', live: false },
    BEFORE_REGISTRATION: { label: 'Chưa mở đăng ký', icon: 'bi-clock', live: false },
    REGISTRATION_OPEN: { label: 'Đang mở đăng ký', icon: 'bi-broadcast', live: true },
    BEFORE_INTERNSHIP: { label: 'Chờ bắt đầu thực tập', icon: 'bi-clock-history', live: false },
    IN_PROGRESS: { label: 'Đang thực tập', icon: 'bi-play-circle', live: true },
    ENDED: { label: 'Đã kết thúc thực tập', icon: 'bi-check2-circle', live: false },
    CLOSED: { label: 'Đã đóng', icon: 'bi-lock', live: false },
  };

  const kpiCards = Array.prototype.slice.call(document.querySelectorAll('[data-kpi-status]'));

  /** Semester currently open in modal; null while adding a new semester. */
  let current = null;
  let closingTarget = null;
  let closeCheckSeq = 0;

  function toHundredths(raw) {
    const str = String(raw === undefined || raw === null ? '' : raw).trim();
    if (!/^\d+(\.\d{1,2})?$/.test(str)) {
      return null;
    }
    const parts = str.split('.');
    const whole = parseInt(parts[0], 10);
    const frac = (parts[1] || '').padEnd(2, '0').slice(0, 2);
    return (whole * 100) + parseInt(frac, 10);
  }

  function formatHundredths(h) {
    const sign = h < 0 ? '-' : '';
    const abs = Math.abs(h);
    return sign + Math.floor(abs / 100) + '.' + String(abs % 100).padStart(2, '0');
  }

  function formatDate(isoDate) {
    if (!isoDate) {
      return '—';
    }
    const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(isoDate));
    return m ? m[3] + '/' + m[2] + '/' + m[1] : String(isoDate);
  }

  function formatDateRange(startIso, endIso) {
    const s = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(startIso || ''));
    const e = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(endIso || ''));
    if (!s || !e) {
      return formatDate(startIso) + ' – ' + formatDate(endIso);
    }
    const startText = s[1] === e[1] ? s[3] + '/' + s[2] : s[3] + '/' + s[2] + '/' + s[1].slice(-2);
    const endText = e[3] + '/' + e[2] + '/' + e[1].slice(-2);
    return startText + ' – ' + endText;
  }

  function formatNum(raw) {
    const str = String(raw === undefined || raw === null ? '' : raw).trim();
    if (!/^\d+(\.\d+)?$/.test(str)) {
      return str || '—';
    }
    return str.replace(/\.00$/, '').replace(/(\.\d)0$/, '$1');
  }

  function calcWeeks(startDate, endDate) {
    const s = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(startDate || ''));
    const e = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(endDate || ''));
    if (!s || !e) {
      return '';
    }
    const startMs = Date.UTC(parseInt(s[1], 10), parseInt(s[2], 10) - 1, parseInt(s[3], 10));
    const endMs = Date.UTC(parseInt(e[1], 10), parseInt(e[2], 10) - 1, parseInt(e[3], 10));
    const days = Math.floor((endMs - startMs) / 86400000) + 1;
    if (days <= 0) {
      return '';
    }
    return Math.max(1, Math.ceil(days / 7)) + ' tuần';
  }

  function syncKpiSelection() {
    const selected = String((table && table.filters && table.filters.status) || '');
    kpiCards.forEach((card) => {
      const isSelected = card.dataset.kpiStatus === selected;
      card.classList.toggle('is-selected', isSelected);
      card.setAttribute('aria-pressed', String(isSelected));
    });
  }

  function toInputDateTime(isoDt) {
    if (!isoDt) {
      return '';
    }
    const m = /^(\d{4}-\d{2}-\d{2})[ T](\d{2}:\d{2})/.exec(String(isoDt));
    return m ? m[1] + 'T' + m[2] : '';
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

  function updateWeightBadge() {
    const c = toHundredths(form.elements.company_weight.value);
    const l = toHundredths(form.elements.lecturer_weight.value);
    while (weightBadge.firstChild) {
      weightBadge.removeChild(weightBadge.firstChild);
    }
    const dot = document.createElement('span');
    dot.className = 's-dot';
    dot.setAttribute('aria-hidden', 'true');
    weightBadge.appendChild(dot);

    if (c === null || l === null) {
      weightBadge.className = 'status-badge is-pending tabular-nums';
      weightBadge.appendChild(document.createTextNode('Tổng trọng số: —'));
      return;
    }
    const sum = c + l;
    const isOk = sum === 10000;
    weightBadge.className = 'status-badge ' + (isOk ? 'is-open' : 'is-risk') + ' tabular-nums';
    weightBadge.appendChild(document.createTextNode('Tổng trọng số: ' + formatHundredths(sum) + '%'));
  }

  function buildAssignmentsWarning(items, showLink) {
    const wrap = document.createElement('div');
    const alert = document.createElement('div');
    alert.className = 'app-form-alert is-error mb-3';
    alert.setAttribute('role', 'alert');
    alert.textContent = 'Không thể đóng kỳ vì vẫn còn ' + items.length + ' phân công đang thực tập (ACTIVE) chưa hoàn thành.';
    wrap.appendChild(alert);

    const tableWrap = document.createElement('div');
    tableWrap.className = 'app-table-wrap border rounded-3 overflow-hidden';
    const tbl = document.createElement('table');
    tbl.className = 'app-table';

    const thead = document.createElement('thead');
    const hr = document.createElement('tr');
    ['Mã SV', 'Sinh viên', 'Doanh nghiệp', 'Vị trí', 'Trạng thái'].forEach((label) => {
      const th = document.createElement('th');
      th.textContent = label;
      hr.appendChild(th);
    });
    thead.appendChild(hr);
    tbl.appendChild(thead);

    const tbody = document.createElement('tbody');
    items.forEach((row) => {
      const tr = document.createElement('tr');

      const tdCode = document.createElement('td');
      tdCode.setAttribute('data-label', 'Mã SV');
      const codeEl = document.createElement('code');
      codeEl.textContent = row.student_code || ('#' + row.student_id);
      tdCode.appendChild(codeEl);

      const tdName = document.createElement('td');
      tdName.setAttribute('data-label', 'Sinh viên');
      tdName.className = 'fw-semibold';
      tdName.textContent = row.student_name || '';

      const tdComp = document.createElement('td');
      tdComp.setAttribute('data-label', 'Doanh nghiệp');
      tdComp.textContent = row.company_name || '';

      const tdPos = document.createElement('td');
      tdPos.setAttribute('data-label', 'Vị trí');
      tdPos.textContent = row.position_title || '';

      const tdStatus = document.createElement('td');
      tdStatus.setAttribute('data-label', 'Trạng thái');
      tdStatus.appendChild(StatusBadge.createElement(row.status || 'ACTIVE'));

      tr.append(tdCode, tdName, tdComp, tdPos, tdStatus);
      tbody.appendChild(tr);
    });
    tbl.appendChild(tbody);
    tableWrap.appendChild(tbl);
    wrap.appendChild(tableWrap);

    if (showLink) {
      const linkRow = document.createElement('div');
      linkRow.className = 'mt-2 text-end';
      const link = document.createElement('a');
      link.className = 'small fw-semibold';
      link.href = assignmentsUrl;
      link.textContent = 'Mở danh sách phân công để xử lý →';
      linkRow.appendChild(link);
      wrap.appendChild(linkRow);
    }

    return wrap;
  }

  function clearBlockingBox() {
    blockingBox.hidden = true;
    blockingBox.replaceChildren();
  }

  async function refreshSummaryStats() {
    const res = await Api.get(ENDPOINT, { per_page: 100 });
    if (!res.success || !res.data || !Array.isArray(res.data.items)) {
      return;
    }
    const counts = { ACTIVE: 0, DRAFT: 0, CLOSED: 0 };
    let activePositions = 0;
    let activeStudents = 0;
    res.data.items.forEach((row) => {
      if (Object.prototype.hasOwnProperty.call(counts, row.status)) {
        counts[row.status] += 1;
      }
      if (row.status === 'ACTIVE') {
        activePositions += Number(row.positions_count || 0);
        activeStudents += Number(row.active_assignments_count || 0);
      }
    });
    byId('stat-active').textContent = String(counts.ACTIVE);
    byId('stat-draft').textContent = String(counts.DRAFT);
    byId('stat-closed').textContent = String(counts.CLOSED);

    byId('stat-active-sub').textContent = counts.ACTIVE > 0
      ? activePositions + ' vị trí · ' + activeStudents + ' SV thực tập'
      : 'Chưa có kỳ đang hoạt động';
    byId('stat-draft-sub').textContent = counts.DRAFT > 0
      ? 'Chờ hoàn thiện & kích hoạt'
      : 'Không có bản nháp đang chờ';
    byId('stat-closed-sub').textContent = counts.CLOSED > 0
      ? 'Đã chốt sổ học vụ'
      : 'Chưa có kỳ đã đóng';
  }

  function setStatusOptions(semester) {
    const select = form.elements.status;
    Array.prototype.forEach.call(select.options, (opt) => {
      if (!semester) {
        opt.disabled = opt.value === 'CLOSED';
      } else if (semester.status === 'DRAFT') {
        opt.disabled = opt.value === 'CLOSED';
      } else if (semester.status === 'ACTIVE') {
        opt.disabled = opt.value === 'DRAFT';
      } else {
        opt.disabled = opt.value !== 'CLOSED';
      }
    });
  }

  function openForm(semester) {
    current = semester;
    FormHelper.clearErrors(form);
    clearBlockingBox();
    form.reset();

    byId('semester-modal-title').textContent = semester ? 'Sửa kỳ thực tập' : 'Thêm kỳ thực tập';
    setStatusOptions(semester);

    if (semester) {
      form.elements.semester_name.value = semester.semester_name || '';
      form.elements.status.value = semester.status || 'DRAFT';
      form.elements.registration_open_at.value = toInputDateTime(semester.registration_open_at);
      form.elements.registration_close_at.value = toInputDateTime(semester.registration_close_at);
      form.elements.internship_start_date.value = semester.internship_start_date || '';
      form.elements.internship_end_date.value = semester.internship_end_date || '';
      form.elements.company_weight.value = semester.company_weight !== undefined ? String(semester.company_weight) : DEFAULTS.company_weight;
      form.elements.lecturer_weight.value = semester.lecturer_weight !== undefined ? String(semester.lecturer_weight) : DEFAULTS.lecturer_weight;
      form.elements.passing_score.value = semester.passing_score !== undefined ? String(semester.passing_score) : DEFAULTS.passing_score;
      form.elements.journal_grace_days.value = String(semester.journal_grace_days ?? DEFAULTS.journal_grace_days);
      form.elements.journal_late_days.value = String(semester.journal_late_days ?? DEFAULTS.journal_late_days);
      form.elements.stale_after_days.value = String(semester.stale_after_days ?? DEFAULTS.stale_after_days);
      form.elements.revision_due_days.value = String(semester.revision_due_days ?? DEFAULTS.revision_due_days);
      form.elements.risk_missing_journals.value = String(semester.risk_missing_journals ?? DEFAULTS.risk_missing_journals);
      form.elements.min_journal_rate.value = String(semester.min_journal_rate ?? DEFAULTS.min_journal_rate);
      form.elements.evaluation_due_days.value = String(semester.evaluation_due_days ?? DEFAULTS.evaluation_due_days);
    } else {
      Object.keys(DEFAULTS).forEach((key) => {
        if (form.elements[key]) {
          form.elements[key].value = DEFAULTS[key];
        }
      });
    }

    updateWeightBadge();
    formModal.show();
  }

  async function openCloseModal(semester) {
    closingTarget = semester;
    const seq = ++closeCheckSeq;
    FormHelper.clearErrors(closeForm);
    byId('semester-close-name').textContent = semester.semester_name;
    closeBlocker.hidden = true;
    closeBlocker.replaceChildren();
    closeReady.hidden = true;
    closeLink.hidden = true;
    closeConfirm.disabled = true;
    closeLoading.hidden = false;
    closeModal.show();

    const res = await Api.get(ENDPOINT + '/' + semester.semester_id + '/active-assignments');
    if (seq !== closeCheckSeq) {
      return;
    }
    closeLoading.hidden = true;

    if (!res.success || !res.data) {
      FormHelper.showErrors(closeForm, {}, res.message || 'Không kiểm tra được danh sách phân công.');
      return;
    }

    const items = Array.isArray(res.data.items) ? res.data.items : [];
    if (items.length > 0) {
      closeBlocker.appendChild(buildAssignmentsWarning(items, false));
      closeBlocker.hidden = false;
      closeLink.hidden = false;
      closeConfirm.disabled = true;
    } else {
      closeReady.hidden = false;
      closeConfirm.disabled = false;
    }
  }

  function openDelete(semester) {
    current = semester;
    FormHelper.clearErrors(deleteForm);
    byId('semester-delete-name').textContent = semester.semester_name;
    deleteModal.show();
  }

  function showNotice(message) {
    const notice = document.createElement('div');
    notice.className = 'app-form-alert is-success';
    notice.textContent = message;
    byId('semester-notice').replaceChildren(notice);
  }

  function finish(modal, message, page) {
    modal.hide();
    showNotice(message);
    table.load(page);
    refreshSummaryStats();
  }

  function validateSemesterForm(values) {
    const errors = {};
    if (!values.semester_name) {
      errors.semester_name = 'Không được để trống.';
    }
    if (!values.registration_open_at) {
      errors.registration_open_at = 'Không được để trống.';
    }
    if (!values.registration_close_at) {
      errors.registration_close_at = 'Không được để trống.';
    }
    if (values.registration_open_at && values.registration_close_at && values.registration_open_at >= values.registration_close_at) {
      errors.registration_close_at = 'Thời điểm đóng đăng ký phải sau thời điểm mở đăng ký.';
    }
    if (!values.internship_start_date) {
      errors.internship_start_date = 'Không được để trống.';
    }
    if (!values.internship_end_date) {
      errors.internship_end_date = 'Không được để trống.';
    }
    if (values.internship_start_date && values.internship_end_date && values.internship_start_date >= values.internship_end_date) {
      errors.internship_end_date = 'Ngày kết thúc thực tập phải sau ngày bắt đầu thực tập.';
    }

    const cWeight = toHundredths(values.company_weight);
    const lWeight = toHundredths(values.lecturer_weight);
    if (cWeight === null || cWeight < 0 || cWeight > 10000) {
      errors.company_weight = 'Phải từ 0 đến 100 (tối đa 2 chữ số thập phân).';
    }
    if (lWeight === null || lWeight < 0 || lWeight > 10000) {
      errors.lecturer_weight = 'Phải từ 0 đến 100 (tối đa 2 chữ số thập phân).';
    }
    if (cWeight !== null && lWeight !== null && cWeight + lWeight !== 10000) {
      errors.lecturer_weight = 'Tổng trọng số doanh nghiệp và giảng viên phải bằng 100%.';
    }

    const passing = toHundredths(values.passing_score);
    if (passing === null || passing < 0 || passing > 10000) {
      errors.passing_score = 'Phải từ 0 đến 100 (tối đa 2 chữ số thập phân).';
    }

    if (values.min_journal_rate !== '') {
      const rate = toHundredths(values.min_journal_rate);
      if (rate === null || rate < 0 || rate > 10000) {
        errors.min_journal_rate = 'Phải từ 0 đến 100 (tối đa 2 chữ số thập phân).';
      }
    }

    const intRules = [
      ['journal_grace_days', 0, 60],
      ['journal_late_days', 0, 60],
      ['stale_after_days', 1, 180],
      ['revision_due_days', 1, 60],
      ['risk_missing_journals', 1, 52],
      ['evaluation_due_days', 1, 90],
    ];
    intRules.forEach(([field, min, max]) => {
      if (values[field] === '') {
        return;
      }
      if (!/^\d+$/.test(values[field])) {
        errors[field] = 'Phải là số nguyên từ ' + min + ' đến ' + max + '.';
        return;
      }
      const num = parseInt(values[field], 10);
      if (num < min || num > max) {
        errors[field] = 'Phải là số nguyên từ ' + min + ' đến ' + max + '.';
      }
    });

    return errors;
  }

  function buildFullPayloadFromRow(row, nextStatus) {
    return {
      semester_name: row.semester_name,
      registration_open_at: row.registration_open_at,
      registration_close_at: row.registration_close_at,
      internship_start_date: row.internship_start_date,
      internship_end_date: row.internship_end_date,
      company_weight: String(row.company_weight),
      lecturer_weight: String(row.lecturer_weight),
      passing_score: String(row.passing_score),
      journal_grace_days: row.journal_grace_days,
      journal_late_days: row.journal_late_days,
      stale_after_days: row.stale_after_days,
      revision_due_days: row.revision_due_days,
      risk_missing_journals: row.risk_missing_journals,
      min_journal_rate: String(row.min_journal_rate),
      evaluation_due_days: row.evaluation_due_days,
      status: nextStatus,
    };
  }

  const table = new DataTable('#semester-table', {
    endpoint: ENDPOINT,
    searchPlaceholder: 'Tìm theo tên kỳ thực tập...',
    filterDefs: [{
      name: 'status',
      label: 'Trạng thái',
      placeholder: 'Tất cả trạng thái',
      options: [
        { value: 'DRAFT', label: 'Bản nháp' },
        { value: 'ACTIVE', label: 'Đang hoạt động' },
        { value: 'CLOSED', label: 'Đã đóng' },
      ],
    }],
    emptyTitle: 'Chưa có kỳ thực tập',
    emptyDescription: 'Bấm "Thêm kỳ thực tập" để cấu hình kỳ đầu tiên.',
    onLoaded: () => syncKpiSelection(),
    columns: [
      {
        label: 'Kỳ thực tập',
        className: 'sem-title-col',
        render: (row) => {
          const wrap = document.createElement('div');
          const name = document.createElement('div');
          name.className = 'sem-title-main';
          name.textContent = row.semester_name;

          const meta = PHASE_META[row.phase] || { label: row.phase || '', icon: 'bi-circle', live: false };
          const phase = document.createElement('div');
          phase.className = 'sem-phase-pill' + (meta.live ? ' is-live' : '');
          const ic = document.createElement('i');
          ic.className = 'bi ' + meta.icon;
          ic.setAttribute('aria-hidden', 'true');
          phase.append(ic, document.createTextNode(meta.label));

          wrap.append(name, phase);
          return wrap;
        },
      },
      {
        label: 'Lịch trình',
        className: 'sem-cell-nowrap',
        render: (row) => {
          const wrap = document.createElement('div');

          const regRow = document.createElement('div');
          regRow.className = 'sem-schedule-row tabular-nums';
          const regTag = document.createElement('span');
          regTag.className = 'sem-schedule-tag';
          regTag.textContent = 'ĐK';
          const regVal = document.createElement('span');
          regVal.className = 'text-muted';
          regVal.textContent = formatDateRange(row.registration_open_at, row.registration_close_at);
          regRow.append(regTag, regVal);

          const intRow = document.createElement('div');
          intRow.className = 'sem-schedule-row tabular-nums';
          const intTag = document.createElement('span');
          intTag.className = 'sem-schedule-tag text-primary';
          intTag.textContent = 'TT';
          const intVal = document.createElement('span');
          intVal.className = 'fw-medium';
          const weeks = calcWeeks(row.internship_start_date, row.internship_end_date);
          intVal.textContent = formatDateRange(row.internship_start_date, row.internship_end_date)
            + (weeks ? ' · ' + weeks : '');
          intRow.append(intTag, intVal);

          wrap.append(regRow, intRow);
          return wrap;
        },
      },
      {
        label: 'Trọng số & Điểm',
        className: 'sem-cell-nowrap',
        render: (row) => {
          const wrap = document.createElement('div');
          const w = document.createElement('div');
          w.className = 'sem-date-main tabular-nums';
          w.textContent = 'DN ' + formatNum(row.company_weight) + '% / GV ' + formatNum(row.lecturer_weight) + '%';

          const bar = document.createElement('div');
          bar.className = 'sem-weight-bar';
          bar.setAttribute('aria-hidden', 'true');
          const fill = document.createElement('div');
          fill.className = 'sem-weight-bar-fill';
          const pct = Math.min(100, Math.max(0, Number(row.company_weight) || 0));
          fill.style.width = pct + '%';
          bar.appendChild(fill);

          const p = document.createElement('div');
          p.className = 'sem-date-sub tabular-nums';
          p.textContent = 'Đạt ≥ ' + formatNum(row.passing_score) + ' điểm';
          wrap.append(w, bar, p);
          return wrap;
        },
      },
      {
        label: 'Quy mô',
        className: 'sem-cell-nowrap',
        render: (row) => {
          const wrap = document.createElement('div');
          const posCount = Number(row.positions_count || 0);
          const activeCount = Number(row.active_assignments_count || 0);

          const posLine = document.createElement('div');
          posLine.className = 'sem-metric-line tabular-nums';
          const posIcon = document.createElement('i');
          posIcon.className = 'bi bi-briefcase text-muted';
          posIcon.setAttribute('aria-hidden', 'true');
          posLine.append(posIcon, document.createTextNode(posCount + ' vị trí'));

          const actLine = document.createElement('div');
          actLine.className = 'sem-metric-line tabular-nums ' + (activeCount > 0 ? 'is-highlight' : 'is-muted');
          const actIcon = document.createElement('i');
          actIcon.className = 'bi bi-people' + (activeCount > 0 ? '' : ' text-muted');
          actIcon.setAttribute('aria-hidden', 'true');
          actLine.append(actIcon, document.createTextNode(activeCount + ' SV thực tập'));

          wrap.append(posLine, actLine);
          return wrap;
        },
      },
      {
        key: 'status',
        label: 'Trạng thái',
        className: 'sem-cell-nowrap',
        format: 'status',
      },
      {
        label: 'Thao tác',
        className: 'sem-cell-nowrap',
        align: 'right',
        render: (row) => {
          const actions = document.createElement('div');
          actions.className = 'd-inline-flex gap-2';
          actions.appendChild(
            iconButton('bi-pencil', 'Sửa kỳ ' + row.semester_name, () => openForm(row))
          );
          if (row.status === 'ACTIVE') {
            actions.appendChild(
              iconButton('bi-lock', 'Đóng kỳ ' + row.semester_name, () => openCloseModal(row))
            );
          }
          if (row.status !== 'CLOSED') {
            actions.appendChild(
              iconButton('bi-trash', 'Xóa kỳ ' + row.semester_name, () => openDelete(row))
            );
          }
          return actions;
        },
      },
    ],
  });

  byId('semester-add').addEventListener('click', () => openForm(null));
  formModalEl.addEventListener('shown.bs.modal', () => form.elements.semester_name.focus());
  form.elements.company_weight.addEventListener('input', updateWeightBadge);
  form.elements.lecturer_weight.addEventListener('input', updateWeightBadge);

  FormHelper.bind(form, {
    validate: validateSemesterForm,
    endpoint: () => (current ? ENDPOINT + '/' + current.semester_id : ENDPOINT),
    get method() {
      return current ? 'PUT' : 'POST';
    },
    silentSuccess: true,
    onSuccess: (res) => finish(formModal, res.message, table.page),
    onError: async (res) => {
      clearBlockingBox();
      if (res.status === 409 && res.errors) {
        if (res.errors.semester_name === 'DUPLICATE') {
          FormHelper.showErrors(form, { semester_name: res.message });
          return;
        }
        if (res.errors.status === 'ACTIVE_ASSIGNMENTS' && current) {
          FormHelper.showErrors(form, { status: 'Không thể đóng khi còn sinh viên đang thực tập.' }, res.message);
          const check = await Api.get(ENDPOINT + '/' + current.semester_id + '/active-assignments');
          if (check.success && check.data && Array.isArray(check.data.items) && check.data.items.length > 0) {
            blockingBox.replaceChildren(buildAssignmentsWarning(check.data.items, true));
            blockingBox.hidden = false;
          }
          return;
        }
        if (res.errors.status === 'INVALID_TRANSITION') {
          FormHelper.showErrors(form, { status: res.message });
        }
      }
    },
  });

  FormHelper.bind(closeForm, {
    method: 'PUT',
    endpoint: () => ENDPOINT + '/' + closingTarget.semester_id,
    transform: () => buildFullPayloadFromRow(closingTarget, 'CLOSED'),
    silentSuccess: true,
    onSuccess: (res) => finish(closeModal, res.message || 'Đã đóng kỳ thực tập.', table.page),
    onError: async (res) => {
      if (res.status === 409 && res.errors && res.errors.status === 'ACTIVE_ASSIGNMENTS' && closingTarget) {
        const check = await Api.get(ENDPOINT + '/' + closingTarget.semester_id + '/active-assignments');
        if (check.success && check.data && Array.isArray(check.data.items) && check.data.items.length > 0) {
          closeReady.hidden = true;
          closeBlocker.replaceChildren(buildAssignmentsWarning(check.data.items, false));
          closeBlocker.hidden = false;
          closeLink.hidden = false;
          closeConfirm.disabled = true;
        }
      }
      FormHelper.showErrors(closeForm, {}, res.message);
    },
  });

  FormHelper.bind(deleteForm, {
    method: 'DELETE',
    endpoint: () => ENDPOINT + '/' + current.semester_id,
    silentSuccess: true,
    onSuccess: (res) => finish(deleteModal, res.message, table.items.length === 1 && table.page > 1 ? table.page - 1 : table.page),
    onError: (res) => FormHelper.showErrors(deleteForm, {}, res.message),
  });

  kpiCards.forEach((card) => {
    card.addEventListener('click', () => {
      const targetStatus = card.dataset.kpiStatus || '';
      const currentStatus = String((table.filters && table.filters.status) || '');
      table.setFilter('status', currentStatus === targetStatus ? '' : targetStatus);
      syncKpiSelection();
    });
  });

  refreshSummaryStats();
})();
