/**
 * Weekly Journals Timeline & Editor (M3-07: FR-16, BR-06, BR-07, BR-23).
 *
 * Talks to /api/journals/* via window.Api without page reloads.
 * Validates inputs in JS before calling the API; server rules remain authoritative.
 * Uses DOM nodes and textContent only (XSS-safe).
 */
(function () {
  'use strict';

  const ENDPOINT = '/api/journals';
  const MAX_TEXT = 5000;
  const byId = (id) => document.getElementById(id);

  const pageEl = byId('journal-page');
  if (!pageEl) {
    return;
  }

  const assignmentSelect = byId('journal-assignment-select');
  const contextMeta = byId('journal-context-meta');
  const pageNotice = byId('journal-page-notice');
  const statePanel = byId('journal-state-panel');
  const stateContent = byId('journal-state-content');
  const workspace = byId('journal-workspace');

  const heroBadges = byId('journal-hero-badges');
  const heroTitle = byId('journal-hero-title');
  const heroSubtitle = byId('journal-hero-subtitle');
  const rateValue = byId('journal-rate-value');
  const rateBar = byId('journal-rate-bar');
  const rateSub = byId('journal-rate-sub');

  const weekListTitle = byId('journal-week-list-title');
  const weekListMeta = byId('journal-week-list-meta');
  const weeksContainer = byId('journal-weeks');

  const detailTitle = byId('week-detail-title');
  const detailDates = byId('week-detail-dates');
  const detailBadges = byId('week-detail-badges');
  const lockBanner = byId('week-lock-banner');
  const feedbackSection = byId('week-feedback-section');
  const feedbackList = byId('week-feedback-list');
  const emptyPrompt = byId('week-empty-prompt');
  const emptyText = byId('week-empty-text');
  const startBtn = byId('week-start-btn');

  const form = byId('journal-editor-form');
  const hoursInput = byId('journal-hours');
  const tasksInput = byId('journal-tasks');
  const learningInput = byId('journal-learning');
  const challengesInput = byId('journal-challenges');
  const nextPlanInput = byId('journal-next-plan');
  const timestampsBox = byId('journal-timestamps');
  const studentActions = byId('journal-student-actions');
  const saveBtn = byId('journal-save-btn');
  const submitBtn = byId('journal-submit-btn');
  const deleteBtn = byId('journal-delete-btn');
  const requiredMark = byId('tasks-required-mark');

  const deleteForm = byId('journal-delete-form');
  const deleteModal = new bootstrap.Modal(byId('journal-delete-modal'));

  const initialAssignmentId = Number(pageEl.dataset.initialAssignment) || 0;
  const initialWeek = Number(pageEl.dataset.initialWeek) || 0;

  let assignments = [];
  let timelineData = null;
  let selectedWeek = 0;
  let creatingNewWeek = false;
  let inFlight = false;

  const DISPLAY_BADGES = {
    APPROVED: { code: 'APPROVED', label: 'Đã duyệt' },
    SUBMITTED: { code: 'SUBMITTED', label: 'Đã nộp' },
    NEEDS_REVISION: { code: 'NEEDS_REVISION', label: 'Cần chỉnh sửa' },
    DRAFT: { code: 'DRAFT', label: 'Bản nháp' },
    OVERDUE: { code: 'OVERDUE', label: 'Quá hạn' },
    OPEN: { code: 'OPEN', label: 'Chưa viết' },
    UPCOMING: { code: 'TODO', label: 'Chưa mở' },
  };

  function formatDate(ymd) {
    const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(ymd || ''));
    return m ? m[3] + '/' + m[2] + '/' + m[1] : '—';
  }

  function formatShortRange(startYmd, endYmd) {
    const s = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(startYmd || ''));
    const e = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(endYmd || ''));
    if (!s || !e) {
      return '—';
    }
    const left = s[1] === e[1] ? s[3] + '/' + s[2] : s[3] + '/' + s[2] + '/' + s[1];
    return left + ' – ' + e[3] + '/' + e[2] + '/' + e[1];
  }

  function formatDateTime(sqlDt) {
    const m = /^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/.exec(String(sqlDt || ''));
    return m ? m[3] + '/' + m[2] + '/' + m[1] + ' ' + m[4] + ':' + m[5] : '';
  }

  function formatNumber(raw) {
    if (raw === null || raw === undefined || String(raw).trim() === '') {
      return '';
    }
    const str = String(raw).trim();
    if (!/^\d+(\.\d+)?$/.test(str)) {
      return str;
    }
    return str.replace(/\.00$/, '').replace(/(\.\d)0$/, '$1');
  }

  function clearPageNotice() {
    pageNotice.replaceChildren();
  }

  function showPageNotice(message, isError) {
    const alert = document.createElement('div');
    alert.className = 'app-form-alert ' + (isError ? 'is-error' : 'is-success');
    alert.textContent = message;
    pageNotice.replaceChildren(alert);
  }

  function showStatePanel(mode, title, description, retryFn) {
    workspace.hidden = true;
    statePanel.hidden = false;

    const wrap = document.createElement('div');
    if (mode === 'loading') {
      const spinner = document.createElement('div');
      spinner.className = 'spinner-border spinner-border-sm text-secondary mb-2';
      spinner.setAttribute('role', 'status');
      spinner.setAttribute('aria-hidden', 'true');
      wrap.append(spinner);
    }

    const h2 = document.createElement('h2');
    h2.textContent = title;
    const p = document.createElement('p');
    p.textContent = description;
    wrap.append(h2, p);

    if (typeof retryFn === 'function') {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'btn-pill-outline mt-3';
      btn.textContent = 'Thử tải lại';
      btn.addEventListener('click', retryFn);
      wrap.append(btn);
    }

    stateContent.replaceChildren(wrap);
  }

  function updateCounters() {
    byId('count-tasks').textContent = tasksInput.value.length + ' / ' + MAX_TEXT;
    byId('count-learning').textContent = learningInput.value.length + ' / ' + MAX_TEXT;
    byId('count-challenges').textContent = challengesInput.value.length + ' / ' + MAX_TEXT;
    byId('count-next-plan').textContent = nextPlanInput.value.length + ' / ' + MAX_TEXT;
  }

  function setBusy(activeBtn, busy) {
    [saveBtn, submitBtn, deleteBtn].forEach((btn) => {
      if (!btn) {
        return;
      }
      if (busy) {
        if (!btn.dataset.origHtmlLabel) {
          btn.dataset.origHtmlLabel = btn.textContent.trim();
        }
        btn.disabled = true;
        if (btn === activeBtn) {
          const sp = document.createElement('span');
          sp.className = 'spinner-border spinner-border-sm me-1';
          sp.setAttribute('role', 'status');
          sp.setAttribute('aria-hidden', 'true');
          btn.replaceChildren(sp, document.createTextNode(btn.dataset.busy || 'Đang xử lý...'));
        }
      } else {
        btn.disabled = false;
        if (btn.dataset.origHtmlLabel) {
          const iconClass = btn === saveBtn
            ? 'bi bi-floppy'
            : (btn === submitBtn ? 'bi bi-send' : 'bi bi-trash');
          const icon = document.createElement('i');
          icon.className = iconClass;
          icon.setAttribute('aria-hidden', 'true');
          btn.replaceChildren(icon, document.createTextNode(' ' + btn.dataset.origHtmlLabel));
        }
      }
    });
  }

  function validateForm(isSubmit) {
    const errors = {};
    const tasks = tasksInput.value.trim();
    const hours = hoursInput.value.trim();
    const learning = learningInput.value.trim();
    const challenges = challengesInput.value.trim();
    const nextPlan = nextPlanInput.value.trim();

    if (isSubmit && tasks === '') {
      errors.tasks_completed = 'Vui lòng mô tả công việc đã thực hiện trước khi gửi nhật ký.';
    }
    if (tasks.length > MAX_TEXT) {
      errors.tasks_completed = 'Tối đa ' + MAX_TEXT + ' ký tự.';
    }
    if (hours !== '') {
      if (!/^\d{1,3}(\.\d{1,2})?$/.test(hours) || Number(hours) < 0 || Number(hours) > 168) {
        errors.hours_worked = 'Số giờ phải từ 0 đến 168, tối đa 2 chữ số thập phân.';
      }
    }
    if (learning.length > MAX_TEXT) {
      errors.learning_outcomes = 'Tối đa ' + MAX_TEXT + ' ký tự.';
    }
    if (challenges.length > MAX_TEXT) {
      errors.challenges = 'Tối đa ' + MAX_TEXT + ' ký tự.';
    }
    if (nextPlan.length > MAX_TEXT) {
      errors.next_week_plan = 'Tối đa ' + MAX_TEXT + ' ký tự.';
    }

    return errors;
  }

  function collectPayload() {
    return {
      tasks_completed: tasksInput.value.trim(),
      hours_worked: hoursInput.value.trim(),
      learning_outcomes: learningInput.value.trim(),
      challenges: challengesInput.value.trim(),
      next_week_plan: nextPlanInput.value.trim(),
    };
  }

  function currentWeekObj() {
    if (!timelineData || !Array.isArray(timelineData.weeks)) {
      return null;
    }
    return timelineData.weeks.find((w) => w.week_number === selectedWeek) || null;
  }

  function pickDefaultWeek(weeks, preferredWeek) {
    if (preferredWeek > 0 && weeks.some((w) => w.week_number === preferredWeek)) {
      return preferredWeek;
    }
    const revision = weeks.find((w) => w.display_status === 'NEEDS_REVISION');
    if (revision) {
      return revision.week_number;
    }
    const draft = weeks.find((w) => w.display_status === 'DRAFT');
    if (draft) {
      return draft.week_number;
    }
    const open = weeks.find((w) => w.display_status === 'OPEN');
    if (open) {
      return open.week_number;
    }
    const started = weeks.filter((w) => w.has_started);
    if (started.length > 0) {
      return started[started.length - 1].week_number;
    }
    return weeks.length > 0 ? weeks[0].week_number : 0;
  }

  function renderAssignmentOptions(items, selectedId) {
    assignmentSelect.replaceChildren();
    items.forEach((item) => {
      const opt = document.createElement('option');
      opt.value = String(item.assignment_id);
      opt.textContent = item.student_name + ' (' + item.student_code + ') · ' + item.company_name + ' · ' + item.semester_name;
      if (item.assignment_id === selectedId) {
        opt.selected = true;
      }
      assignmentSelect.append(opt);
    });
  }

  function renderHeaderAndKpis() {
    const a = timelineData.assignment;
    const s = timelineData.summary;

    contextMeta.textContent = 'SV: ' + a.student_name + ' (' + a.student_code + ') · '
      + a.company_name + ' · GVHD: ' + a.lecturer_name;

    heroBadges.replaceChildren(
      StatusBadge.createElement(a.assignment_status, null, true),
      StatusBadge.createElement('DRAFT', a.semester_name, true)
    );
    if (a.is_graded) {
      heroBadges.append(StatusBadge.createElement('LOCKED', 'Đã khóa do có điểm tổng kết', true));
    }

    heroTitle.textContent = a.position_title || 'Dòng thời gian nhật ký tuần';
    heroSubtitle.textContent = 'Thời gian thực tập: ' + formatShortRange(a.actual_start_date, a.effective_end_date)
      + ' · Hạn nộp: +' + a.journal_grace_days + ' ngày · Hạn chót: +' + (a.journal_grace_days + a.journal_late_days) + ' ngày (BR-23).';

    const rateText = formatNumber(s.journal_rate) + '%';
    rateValue.textContent = rateText;
    rateBar.style.width = Math.min(100, Math.max(0, Number(s.journal_rate) || 0)) + '%';
    rateBar.classList.toggle('is-ok', Boolean(s.meets_min_rate));
    rateBar.classList.toggle('is-risk', !s.meets_min_rate && s.opened_weeks > 0);
    rateSub.textContent = s.counted_weeks + ' / ' + s.total_weeks + ' tuần đã tính · Tối thiểu '
      + formatNumber(s.min_journal_rate) + '% (đã mở ' + s.opened_weeks + ' tuần)';

    byId('kpi-approved').textContent = String(s.counts.APPROVED || 0);
    byId('kpi-submitted').textContent = String(s.counts.SUBMITTED || 0);
    byId('kpi-revision').textContent = String(s.counts.NEEDS_REVISION || 0);
    byId('kpi-draft').textContent = String(s.counts.DRAFT || 0);
    byId('kpi-overdue').textContent = String(s.counts.OVERDUE || 0);
    byId('kpi-closing').textContent = formatDate(s.closing_date);

    weekListTitle.textContent = 'Tiến độ ' + s.total_weeks + ' tuần';
    weekListMeta.textContent = 'Hôm nay: ' + formatDate(s.today);
  }

  function renderWeekList() {
    weeksContainer.replaceChildren();
    timelineData.weeks.forEach((w) => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'journal-week-item'
        + (w.week_number === selectedWeek ? ' is-selected' : '')
        + (!w.has_started ? ' is-upcoming' : '');
      btn.setAttribute('role', 'option');
      btn.setAttribute('aria-selected', String(w.week_number === selectedWeek));
      btn.dataset.week = String(w.week_number);

      const info = document.createElement('div');
      info.className = 'journal-week-info';

      const title = document.createElement('span');
      title.className = 'journal-week-title';
      title.append(document.createTextNode('Tuần ' + w.week_number));
      if (w.is_late) {
        const lateTag = document.createElement('span');
        lateTag.className = 'journal-late-tag';
        lateTag.textContent = 'Nộp trễ';
        title.append(lateTag);
      }

      const date = document.createElement('span');
      date.className = 'journal-week-date';
      date.textContent = formatShortRange(w.start_date, w.end_date);

      info.append(title, date);

      const meta = DISPLAY_BADGES[w.display_status] || { code: 'DRAFT', label: w.display_status };
      const badge = StatusBadge.createElement(meta.code, meta.label);

      btn.append(info, badge);
      btn.addEventListener('click', () => {
        selectedWeek = w.week_number;
        creatingNewWeek = false;
        clearPageNotice();
        renderWeekList();
        renderWeekDetail();
      });
      weeksContainer.append(btn);
    });
  }

  function renderFeedbackHistory(journal) {
    const items = journal && Array.isArray(journal.feedback) ? journal.feedback : [];
    if (items.length === 0) {
      feedbackSection.hidden = true;
      feedbackList.replaceChildren();
      return;
    }

    feedbackSection.hidden = false;
    feedbackList.replaceChildren();

    items.forEach((fb) => {
      const box = document.createElement('div');
      box.className = 'journal-feedback-box' + (fb.decision === 'APPROVED' ? ' is-approved' : '');

      const meta = document.createElement('div');
      meta.className = 'journal-feedback-meta';

      const left = document.createElement('span');
      left.textContent = (fb.reviewer_name || 'Giảng viên') + ' · '
        + (fb.decision === 'APPROVED' ? 'Đã duyệt' : 'Yêu cầu chỉnh sửa');

      const time = document.createElement('span');
      time.className = 'journal-feedback-time';
      let timeText = formatDateTime(fb.created_at);
      if (fb.decision === 'NEEDS_REVISION' && journal.status === 'NEEDS_REVISION' && journal.revision_due_at) {
        timeText += ' · Hạn sửa: ' + formatDate(journal.revision_due_at);
      }
      time.textContent = timeText;

      meta.append(left, time);

      const body = document.createElement('p');
      body.className = 'journal-feedback-text';
      body.textContent = fb.feedback_text || '';

      box.append(meta, body);
      feedbackList.append(box);
    });
  }

  function renderTimestamps(week) {
    const j = week.journal;
    timestampsBox.replaceChildren();
    const lines = [
      'Hạn nộp đúng hạn: ' + formatDate(week.due_date),
      'Hạn chót nộp trễ: ' + formatDate(week.final_date),
    ];
    if (j && j.first_submitted_at) {
      lines.push('Gửi lần đầu: ' + formatDateTime(j.first_submitted_at) + (week.is_late ? ' (Trễ hạn)' : ' (Đúng hạn)'));
    }
    if (j && j.submitted_at && j.submitted_at !== j.first_submitted_at) {
      lines.push('Gửi lại gần nhất: ' + formatDateTime(j.submitted_at));
    }
    if (j && j.updated_at) {
      lines.push('Cập nhật gần nhất: ' + formatDateTime(j.updated_at));
    }
    lines.forEach((text) => {
      const line = document.createElement('div');
      line.textContent = text;
      timestampsBox.append(line);
    });
  }

  function setLockBanner(text, isError) {
    if (!text) {
      lockBanner.hidden = true;
      lockBanner.textContent = '';
      lockBanner.classList.remove('is-error', 'is-success');
      return;
    }
    lockBanner.hidden = false;
    lockBanner.textContent = text;
    lockBanner.classList.toggle('is-error', Boolean(isError));
    lockBanner.classList.toggle('is-success', !isError);
  }

  function renderWeekDetail() {
    const week = currentWeekObj();
    if (!week) {
      return;
    }

    FormHelper.clearErrors(form);
    const a = timelineData.assignment;
    const j = week.journal;

    detailTitle.textContent = 'Tuần ' + week.week_number + ' · Nhật ký thực tập';
    detailDates.textContent = formatShortRange(week.start_date, week.end_date)
      + ' · Hạn nộp: ' + formatDate(week.due_date)
      + ' · Hạn chót: ' + formatDate(week.final_date);

    const meta = DISPLAY_BADGES[week.display_status] || { code: 'DRAFT', label: week.display_status };
    detailBadges.replaceChildren(StatusBadge.createElement(meta.code, meta.label));
    if (week.is_late) {
      detailBadges.append(StatusBadge.createElement('NEEDS_REVISION', 'Nộp trễ'));
    }

    renderFeedbackHistory(j);

    // Explain why a week is locked or what rule applies.
    if (a.is_graded) {
      setLockBanner('Phân công đã có điểm tổng kết nên toàn bộ nhật ký đã bị khóa (BR-07).', true);
    } else if (a.assignment_status !== 'ACTIVE') {
      setLockBanner('Phân công hiện không ở trạng thái đang hoạt động nên chỉ có thể xem.', false);
    } else if (!week.has_started) {
      setLockBanner('Tuần ' + week.week_number + ' chưa bắt đầu (mở từ ' + formatDate(week.start_date) + '). Chưa thể tạo nhật ký trước (BR-23).', false);
    } else if (j && j.status === 'APPROVED') {
      setLockBanner('Nhật ký đã được giảng viên duyệt và khóa chỉnh sửa (BR-07).', false);
    } else if (j && j.status === 'SUBMITTED') {
      setLockBanner('Nhật ký đã được gửi và đang chờ giảng viên phản hồi. Không thể chỉnh sửa trong lúc chờ duyệt (BR-07).', false);
    } else if (j && j.status === 'NEEDS_REVISION') {
      const revText = j.revision_due_at
        ? ' Hạn sửa đề xuất: ' + formatDate(j.revision_due_at) + (j.is_revision_overdue ? ' (đã quá hạn sửa).' : '.')
        : '';
      setLockBanner('Giảng viên yêu cầu chỉnh sửa nhật ký này.' + revText + ' Bạn có thể cập nhật và gửi lại (không bị chặn bởi hạn chót nộp lần đầu theo BR-23).', true);
    } else if (week.is_permanently_missing) {
      setLockBanner('Đã quá hạn chót nộp lần đầu (' + formatDate(week.final_date) + '). Tuần này bị tính là thiếu vĩnh viễn theo BR-23.', true);
    } else if (week.is_past_due && !j) {
      setLockBanner('Đã qua hạn nộp đúng hạn (' + formatDate(week.due_date) + '). Bạn vẫn có thể nộp trễ đến hết ngày ' + formatDate(week.final_date) + '.', true);
    } else {
      setLockBanner('', false);
    }

    const showForm = j !== null || (creatingNewWeek && week.can_create);
    if (!showForm) {
      form.hidden = true;
      emptyPrompt.hidden = false;

      if (!week.has_started) {
        emptyText.textContent = 'Tuần ' + week.week_number + ' sẽ mở vào ngày ' + formatDate(week.start_date) + '.';
        startBtn.hidden = true;
      } else if (week.is_permanently_missing) {
        emptyText.textContent = 'Chưa có nhật ký nào được gửi cho tuần ' + week.week_number + ' trước hạn chót ' + formatDate(week.final_date) + '.';
        startBtn.hidden = true;
      } else if (week.can_create) {
        emptyText.textContent = 'Bạn chưa tạo nhật ký cho tuần ' + week.week_number + '. Hãy ghi nhận công việc và lưu nháp hoặc gửi ngay.';
        startBtn.hidden = false;
      } else {
        emptyText.textContent = 'Sinh viên chưa tạo nhật ký cho tuần ' + week.week_number + '.';
        startBtn.hidden = true;
      }
      return;
    }

    emptyPrompt.hidden = true;
    form.hidden = false;

    const editable = j === null ? week.can_create : week.can_edit;
    hoursInput.value = j && j.hours_worked !== null ? formatNumber(j.hours_worked) : '';
    tasksInput.value = (j && j.tasks_completed) || '';
    learningInput.value = (j && j.learning_outcomes) || '';
    challengesInput.value = (j && j.challenges) || '';
    nextPlanInput.value = (j && j.next_week_plan) || '';

    [hoursInput, tasksInput, learningInput, challengesInput, nextPlanInput].forEach((el) => {
      el.readOnly = !editable;
    });
    requiredMark.hidden = !editable;

    renderTimestamps(week);
    updateCounters();

    studentActions.hidden = !editable && !(j && week.can_delete);
    saveBtn.hidden = !editable;
    submitBtn.hidden = !editable;
    deleteBtn.hidden = !(j && week.can_delete);

    const isResubmit = j && j.status === 'NEEDS_REVISION';
    submitBtn.replaceChildren(
      Object.assign(document.createElement('i'), { className: 'bi bi-send' }),
      document.createTextNode(isResubmit ? ' Gửi lại nhật ký' : ' Gửi nhật ký')
    );
    saveBtn.replaceChildren(
      Object.assign(document.createElement('i'), { className: 'bi bi-floppy' }),
      document.createTextNode(isResubmit ? ' Lưu bản sửa' : ' Lưu nháp')
    );
    delete saveBtn.dataset.origHtmlLabel;
    delete submitBtn.dataset.origHtmlLabel;
  }

  async function loadTimeline(assignmentId, preferredWeek) {
    showStatePanel('loading', 'Đang tải dòng thời gian nhật ký...', 'Vui lòng chờ trong giây lát.');
    const res = await Api.get(ENDPOINT + '/timeline/' + assignmentId);
    if (!res.success || !res.data) {
      showStatePanel(
        'error',
        'Không thể tải dòng thời gian nhật ký',
        res.message || 'Đã xảy ra lỗi khi tải dữ liệu.',
        () => loadTimeline(assignmentId, preferredWeek)
      );
      return;
    }

    timelineData = res.data;
    selectedWeek = pickDefaultWeek(timelineData.weeks || [], preferredWeek || 0);
    creatingNewWeek = false;
    statePanel.hidden = true;
    workspace.hidden = false;

    renderHeaderAndKpis();
    renderWeekList();
    renderWeekDetail();
  }

  async function loadAssignments() {
    showStatePanel('loading', 'Đang tải danh sách phân công...', 'Vui lòng chờ trong giây lát.');
    const res = await Api.get(ENDPOINT + '/assignments');
    if (!res.success || !res.data) {
      showStatePanel(
        'error',
        'Không thể tải dữ liệu thực tập',
        res.message || 'Vui lòng thử lại sau.',
        loadAssignments
      );
      return;
    }

    assignments = Array.isArray(res.data.items) ? res.data.items : [];
    if (assignments.length === 0) {
      assignmentSelect.replaceChildren();
      const opt = document.createElement('option');
      opt.value = '';
      opt.textContent = 'Chưa có phân công thực tập';
      assignmentSelect.append(opt);
      contextMeta.textContent = '';
      showStatePanel(
        'empty',
        'Chưa có phân công thực tập nào',
        'Khi đơn thực tập được duyệt và có phân công hướng dẫn, dòng thời gian nhật ký tuần sẽ hiển thị tại đây.'
      );
      return;
    }

    const chosen = (initialAssignmentId && assignments.find((a) => a.assignment_id === initialAssignmentId))
      || assignments[0];
    renderAssignmentOptions(assignments, chosen.assignment_id);
    await loadTimeline(chosen.assignment_id, initialWeek);
  }

  async function handleSaveDraft() {
    const week = currentWeekObj();
    if (inFlight || !week) {
      return;
    }

    const errors = validateForm(false);
    if (Object.keys(errors).length > 0) {
      FormHelper.showErrors(form, errors, 'Vui lòng kiểm tra lại thông tin đã nhập.');
      return;
    }

    const payload = collectPayload();
    inFlight = true;
    FormHelper.clearErrors(form);
    clearPageNotice();
    setBusy(saveBtn, true);

    const res = week.journal
      ? await Api.put(ENDPOINT + '/' + week.journal.journal_id, payload)
      : await Api.post(ENDPOINT, Object.assign({
        assignment_id: timelineData.assignment.assignment_id,
        week_number: week.week_number,
      }, payload));

    inFlight = false;
    setBusy(saveBtn, false);

    if (res.success) {
      showPageNotice(res.message || 'Đã lưu nhật ký tuần.', false);
      await loadTimeline(timelineData.assignment.assignment_id, week.week_number);
    } else {
      FormHelper.showErrors(form, res.errors, res.message);
    }
  }

  async function handleSubmitJournal() {
    const week = currentWeekObj();
    if (inFlight || !week) {
      return;
    }

    const errors = validateForm(true);
    if (Object.keys(errors).length > 0) {
      FormHelper.showErrors(form, errors, 'Vui lòng điền đầy đủ công việc đã thực hiện trước khi gửi.');
      return;
    }

    const payload = collectPayload();
    inFlight = true;
    FormHelper.clearErrors(form);
    clearPageNotice();
    setBusy(submitBtn, true);

    let journalId = week.journal ? week.journal.journal_id : null;
    if (!journalId) {
      const created = await Api.post(ENDPOINT, Object.assign({
        assignment_id: timelineData.assignment.assignment_id,
        week_number: week.week_number,
      }, payload));
      if (!created.success || !created.data || !created.data.journal_id) {
        inFlight = false;
        setBusy(submitBtn, false);
        FormHelper.showErrors(form, created.errors, created.message);
        return;
      }
      journalId = created.data.journal_id;
    }

    const res = await Api.post(ENDPOINT + '/' + journalId + '/submit', payload);
    inFlight = false;
    setBusy(submitBtn, false);

    if (res.success) {
      showPageNotice(res.message || 'Đã nộp nhật ký tuần thành công.', false);
      await loadTimeline(timelineData.assignment.assignment_id, week.week_number);
    } else {
      FormHelper.showErrors(form, res.errors, res.message);
      await loadTimeline(timelineData.assignment.assignment_id, week.week_number);
    }
  }

  // Event wiring
  assignmentSelect.addEventListener('change', () => {
    const id = Number(assignmentSelect.value);
    if (id > 0) {
      clearPageNotice();
      loadTimeline(id, 0);
    }
  });

  startBtn.addEventListener('click', () => {
    creatingNewWeek = true;
    renderWeekDetail();
    tasksInput.focus();
  });

  form.addEventListener('submit', (event) => event.preventDefault());
  saveBtn.addEventListener('click', handleSaveDraft);
  submitBtn.addEventListener('click', handleSubmitJournal);
  [tasksInput, learningInput, challengesInput, nextPlanInput].forEach((el) => {
    el.addEventListener('input', updateCounters);
  });

  deleteBtn.addEventListener('click', () => {
    const week = currentWeekObj();
    if (!week || !week.journal) {
      return;
    }
    FormHelper.clearErrors(deleteForm);
    byId('journal-delete-week-label').textContent = 'Tuần ' + week.week_number;
    deleteModal.show();
  });

  FormHelper.bind(deleteForm, {
    method: 'DELETE',
    endpoint: () => {
      const week = currentWeekObj();
      return ENDPOINT + '/' + (week && week.journal ? week.journal.journal_id : 0);
    },
    silentSuccess: true,
    onSuccess: async (res) => {
      deleteModal.hide();
      showPageNotice(res.message || 'Đã xóa bản nháp nhật ký tuần.', false);
      const keepWeek = selectedWeek;
      await loadTimeline(timelineData.assignment.assignment_id, keepWeek);
    },
    onError: (res) => FormHelper.showErrors(deleteForm, {}, res.message),
  });

  loadAssignments();
})();
