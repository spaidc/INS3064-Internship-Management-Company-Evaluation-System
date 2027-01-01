/**
 * Company supervisor evaluation score list & modal form (M4-07: FR-21, FR-23, BR-08, BR-09).
 *
 * Uses DataTable, Api, FormHelper, and StatusBadge without full page reloads.
 * All dynamic content is constructed with createElement/textContent (XSS-safe).
 */
(function () {
  'use strict';

  const ENDPOINT = '/api/company-evaluations';
  const byId = (id) => document.getElementById(id);

  const pageEl = byId('company-eval-page');
  const canWrite = Boolean(pageEl && pageEl.dataset.canWrite === '1');

  const form = byId('company-eval-form');
  const modalEl = byId('company-eval-modal');
  const modal = new bootstrap.Modal(modalEl);
  const saveDraftBtn = byId('eval-save-draft-btn');
  const submitBtn = byId('eval-submit-btn');
  const scoreInput = byId('eval-score');
  const scoreBarFill = byId('eval-score-bar-fill');
  const scoreHint = byId('eval-score-hint');
  const commentInput = byId('eval-comment');
  const commentCount = byId('eval-comment-count');
  const submittedNote = byId('eval-submitted-note');

  const deleteForm = byId('company-eval-delete-form');
  const deleteModal = new bootstrap.Modal(byId('company-eval-delete-modal'));

  const kpiCards = Array.prototype.slice.call(document.querySelectorAll('[data-kpi-status]'));

  let current = null;
  let deleteTarget = null;
  let inFlight = false;
  let table = null;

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

  function validateScoreValue(raw, required) {
    const val = String(raw === undefined || raw === null ? '' : raw).trim();
    if (val === '') {
      return required ? 'Bắt buộc nhập điểm (0–100) trước khi gửi phiếu đánh giá.' : '';
    }
    if (!/^\d{1,3}(\.\d{1,2})?$/.test(val)) {
      return 'Điểm phải là số từ 0 đến 100, tối đa 2 chữ số thập phân.';
    }
    const num = Number(val);
    if (!Number.isFinite(num) || num < 0 || num > 100) {
      return 'Điểm phải nằm trong khoảng từ 0 đến 100.';
    }
    return '';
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

  function updateScoreVisual() {
    const raw = scoreInput.value.trim();
    while (scoreHint.firstChild) {
      scoreHint.removeChild(scoreHint.firstChild);
    }
    const dot = document.createElement('span');
    dot.className = 's-dot';
    dot.setAttribute('aria-hidden', 'true');
    scoreHint.appendChild(dot);

    if (raw === '') {
      scoreBarFill.style.width = '0%';
      scoreBarFill.dataset.tone = 'neutral';
      scoreHint.className = 'status-badge is-draft tabular-nums';
      scoreHint.appendChild(document.createTextNode('Chưa nhập điểm'));
      return;
    }

    const num = Number(raw);
    if (!Number.isFinite(num) || num < 0 || num > 100) {
      scoreBarFill.style.width = num > 100 ? '100%' : '0%';
      scoreBarFill.dataset.tone = 'risk';
      scoreHint.className = 'status-badge is-risk tabular-nums';
      scoreHint.appendChild(document.createTextNode('Ngoài khoảng 0–100'));
      return;
    }

    scoreBarFill.style.width = num + '%';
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
    scoreBarFill.dataset.tone = tone;
    scoreHint.className = 'status-badge ' + badgeClass + ' tabular-nums';
    scoreHint.appendChild(document.createTextNode(formatScore(raw) + ' / 100 · ' + label));
  }

  function updateCommentCount() {
    commentCount.textContent = commentInput.value.length + ' / 5000';
  }

  function setActionBusy(activeBtn, busy) {
    [saveDraftBtn, submitBtn].forEach((btn) => {
      if (busy) {
        if (!btn.dataset.origLabel) {
          btn.dataset.origLabel = btn.textContent.trim();
        }
        btn.disabled = true;
        if (btn === activeBtn) {
          const iconEl = btn.querySelector('i');
          if (iconEl) {
            iconEl.hidden = true;
          }
          const sp = document.createElement('span');
          sp.className = 'spinner-border spinner-border-sm me-1';
          sp.setAttribute('role', 'status');
          sp.setAttribute('aria-hidden', 'true');
          btn.replaceChildren(sp, document.createTextNode(btn.dataset.busy || 'Đang xử lý...'));
        }
      } else {
        btn.disabled = false;
        if (btn.dataset.origLabel) {
          const ic = document.createElement('i');
          ic.className = btn === saveDraftBtn ? 'bi bi-floppy' : 'bi bi-send';
          ic.setAttribute('aria-hidden', 'true');
          btn.replaceChildren(ic, document.createTextNode(' ' + btn.dataset.origLabel));
        }
      }
    });
  }

  function syncKpiSelection() {
    const selected = String((table && table.filters && table.filters.status) || '');
    kpiCards.forEach((card) => {
      const isSelected = card.dataset.kpiStatus === selected;
      card.classList.toggle('is-selected', isSelected);
      card.setAttribute('aria-pressed', String(isSelected));
    });
  }

  async function refreshSummaryStats() {
    const res = await Api.get(ENDPOINT, { per_page: 100 });
    if (!res.success || !res.data || !Array.isArray(res.data.items)) {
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
      ? 'Cần nhập điểm đánh giá'
      : 'Không còn sinh viên chờ chấm';
    byId('stat-draft-sub').textContent = counts.DRAFT > 0
      ? 'Chờ hoàn thiện & gửi chính thức'
      : 'Không có bản nháp đang lưu';
    byId('stat-submitted-sub').textContent = scoreCount > 0
      ? 'Điểm TB: ' + formatScore((scoreSum / scoreCount).toFixed(2)) + ' / 100'
      : 'Chưa có phiếu đã gửi';
  }

  function showNotice(message) {
    const notice = document.createElement('div');
    notice.className = 'app-form-alert is-success';
    notice.textContent = message;
    byId('company-eval-notice').replaceChildren(notice);
  }

  function openModal(row) {
    current = row;
    FormHelper.clearErrors(form);

    const status = row.evaluation_status || 'NOT_STARTED';
    const isEditable = canWrite && status !== 'SUBMITTED' && row.assignment_status === 'ACTIVE';

    byId('company-eval-modal-title').textContent = isEditable
      ? (status === 'DRAFT' ? 'Sửa bản nháp đánh giá doanh nghiệp' : 'Chấm điểm doanh nghiệp')
      : 'Chi tiết phiếu đánh giá doanh nghiệp';

    byId('eval-student-name').textContent = row.student_name || '—';
    byId('eval-student-meta').textContent = [row.student_code, row.program_code].filter(Boolean).join(' · ') || '—';
    byId('eval-position-meta').textContent = [row.position_title, row.company_name, row.semester_name].filter(Boolean).join(' · ') || '—';
    byId('eval-status-slot').replaceChildren(statusBadgeNode(status));

    scoreInput.value = row.score !== null && row.score !== undefined ? formatScore(row.score) : '';
    commentInput.value = row.comment || '';
    scoreInput.readOnly = !isEditable;
    commentInput.readOnly = !isEditable;

    saveDraftBtn.hidden = !isEditable;
    submitBtn.hidden = !isEditable;

    if (status === 'SUBMITTED' && row.submitted_at) {
      submittedNote.textContent = 'Phiếu đã gửi chính thức lúc ' + formatDateTime(row.submitted_at) + ' và đã được khóa. Liên hệ Admin nếu cần mở lại.';
      submittedNote.hidden = false;
    } else if (canWrite && row.assignment_status !== 'ACTIVE') {
      submittedNote.textContent = 'Phân công không còn ở trạng thái đang hoạt động nên không thể chỉnh sửa.';
      submittedNote.hidden = false;
    } else {
      submittedNote.hidden = true;
    }

    updateScoreVisual();
    updateCommentCount();
    modal.show();
  }

  function openDeleteModal(row) {
    deleteTarget = row;
    FormHelper.clearErrors(deleteForm);
    byId('company-eval-delete-name').textContent = (row.student_name || '') + ' (' + (row.student_code || '') + ')';
    deleteModal.show();
  }

  async function saveDraftAction() {
    if (inFlight || !current) {
      return;
    }
    const scoreErr = validateScoreValue(scoreInput.value, false);
    if (scoreErr) {
      FormHelper.showErrors(form, { score: scoreErr }, 'Vui lòng kiểm tra lại điểm đã nhập.');
      return;
    }
    if (commentInput.value.length > 5000) {
      FormHelper.showErrors(form, { comment: 'Tối đa 5000 ký tự.' }, 'Vui lòng kiểm tra lại nhận xét.');
      return;
    }

    const payload = {
      score: scoreInput.value.trim(),
      comment: commentInput.value.trim(),
    };
    inFlight = true;
    FormHelper.clearErrors(form);
    setActionBusy(saveDraftBtn, true);

    let res;
    if (current.evaluation_id) {
      res = await Api.put(ENDPOINT + '/' + current.evaluation_id, payload);
    } else {
      res = await Api.post(ENDPOINT, Object.assign({ assignment_id: current.assignment_id }, payload));
    }

    inFlight = false;
    setActionBusy(saveDraftBtn, false);

    if (res.success) {
      modal.hide();
      showNotice(res.message || 'Đã lưu nháp phiếu đánh giá.');
      table.reload();
      refreshSummaryStats();
    } else {
      FormHelper.showErrors(form, res.errors, res.message);
    }
  }

  async function submitEvaluationAction() {
    if (inFlight || !current) {
      return;
    }
    const scoreErr = validateScoreValue(scoreInput.value, true);
    if (scoreErr) {
      FormHelper.showErrors(form, { score: scoreErr }, 'Vui lòng nhập điểm hợp lệ trước khi gửi.');
      return;
    }
    if (commentInput.value.length > 5000) {
      FormHelper.showErrors(form, { comment: 'Tối đa 5000 ký tự.' }, 'Vui lòng kiểm tra lại nhận xét.');
      return;
    }

    const payload = {
      score: scoreInput.value.trim(),
      comment: commentInput.value.trim(),
    };
    inFlight = true;
    FormHelper.clearErrors(form);
    setActionBusy(submitBtn, true);

    let evaluationId = current.evaluation_id;
    let res;
    if (!evaluationId) {
      const draftRes = await Api.post(ENDPOINT, Object.assign({ assignment_id: current.assignment_id }, payload));
      if (!draftRes.success || !draftRes.data || !draftRes.data.evaluation_id) {
        inFlight = false;
        setActionBusy(submitBtn, false);
        FormHelper.showErrors(form, draftRes.errors, draftRes.message);
        return;
      }
      evaluationId = draftRes.data.evaluation_id;
      current = Object.assign({}, current, draftRes.data);
    }

    res = await Api.post(ENDPOINT + '/' + evaluationId + '/submit', payload);
    inFlight = false;
    setActionBusy(submitBtn, false);

    if (res.success) {
      modal.hide();
      showNotice(res.message || 'Đã gửi phiếu đánh giá doanh nghiệp.');
      table.reload();
      refreshSummaryStats();
    } else {
      FormHelper.showErrors(form, res.errors, res.message);
      table.reload();
      refreshSummaryStats();
    }
  }

  function buildTable(semesterOptions) {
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

    table = new DataTable('#company-eval-table', {
      endpoint: ENDPOINT,
      searchPlaceholder: 'Tìm theo tên, MSSV, vị trí hoặc công ty...',
      filterDefs: filterDefs,
      emptyTitle: 'Chưa có sinh viên cần chấm điểm',
      emptyDescription: 'Các phân công thực tập thuộc phạm vi của bạn sẽ hiển thị tại đây.',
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
            const meta = document.createElement('div');
            meta.className = 'sem-date-sub tabular-nums';
            meta.textContent = [row.student_code, row.program_code].filter(Boolean).join(' · ');
            wrap.append(name, meta);
            return wrap;
          },
        },
        {
          label: 'Vị trí & Kỳ',
          className: 'eval-position-col',
          render: (row) => {
            const wrap = document.createElement('div');
            const pos = document.createElement('div');
            pos.className = 'sem-date-main eval-truncate';
            pos.textContent = row.position_title || '—';
            pos.title = row.position_title || '';
            const sub = document.createElement('div');
            sub.className = 'sem-date-sub eval-truncate';
            sub.textContent = [row.company_name, row.semester_name].filter(Boolean).join(' · ');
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
            }
            return wrap;
          },
        },
        {
          label: 'Điểm DN',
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
            const status = row.evaluation_status || 'NOT_STARTED';
            const isEditable = canWrite && status !== 'SUBMITTED' && row.assignment_status === 'ACTIVE';
            actions.appendChild(
              iconButton(
                isEditable ? 'bi-pencil' : 'bi-eye',
                (isEditable ? 'Chấm điểm ' : 'Xem phiếu ') + (row.student_name || ''),
                () => openModal(row)
              )
            );
            if (canWrite && status === 'DRAFT' && row.evaluation_id) {
              actions.appendChild(
                iconButton('bi-trash', 'Xóa bản nháp ' + (row.student_name || ''), () => openDeleteModal(row))
              );
            }
            return actions;
          },
        },
      ],
    });
  }

  form.addEventListener('submit', (event) => event.preventDefault());
  saveDraftBtn.addEventListener('click', saveDraftAction);
  submitBtn.addEventListener('click', submitEvaluationAction);
  scoreInput.addEventListener('input', updateScoreVisual);
  commentInput.addEventListener('input', updateCommentCount);
  modalEl.addEventListener('shown.bs.modal', () => {
    if (!scoreInput.readOnly) {
      scoreInput.focus();
    }
  });

  FormHelper.bind(deleteForm, {
    method: 'DELETE',
    endpoint: () => ENDPOINT + '/' + deleteTarget.evaluation_id,
    silentSuccess: true,
    onSuccess: (res) => {
      deleteModal.hide();
      showNotice(res.message || 'Đã xóa bản nháp.');
      table.reload();
      refreshSummaryStats();
    },
    onError: (res) => FormHelper.showErrors(deleteForm, {}, res.message),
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

  Api.get('/api/semesters', { per_page: 100 }).then((res) => {
    const options = res.success && res.data && Array.isArray(res.data.items)
      ? res.data.items.map((s) => ({ value: String(s.semester_id), label: s.semester_name }))
      : [];
    buildTable(options);
    refreshSummaryStats();
  });
})();
