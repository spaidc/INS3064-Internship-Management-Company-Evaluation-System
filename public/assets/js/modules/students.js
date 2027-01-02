/**
 * Students (FR-03): one form for the account and the profile. Built like programs.js.
 * temporary-password.js shows the password of a new student, which the server sends only once.
 */
(async function () {
  'use strict';

  const ENDPOINT = '/api/students';
  const byId = (id) => document.getElementById(id);

  const form = byId('student-form');
  const formModal = new bootstrap.Modal(byId('student-modal'));
  const deleteForm = byId('student-delete-form');
  const deleteModal = new bootstrap.Modal(byId('student-delete-modal'));

  /** The student in the open modal; null while adding a new one. */
  let current = null;

  // The filter of the list and the form both need the programs, so they come first.
  const programs = await loadPrograms();

  const table = new DataTable('#student-table', {
    endpoint: ENDPOINT,
    searchPlaceholder: 'Tìm theo mã, tên hoặc email',
    filterDefs: [
      {
        name: 'program_id',
        label: 'Ngành',
        placeholder: 'Tất cả ngành',
        options: programs.map((program) => ({ value: program.program_id, label: programLabel(program) })),
      },
      {
        name: 'internship_eligible',
        label: 'Điều kiện thực tập',
        placeholder: 'Mọi điều kiện',
        options: [{ value: '1', label: 'Đủ điều kiện' }, { value: '0', label: 'Chưa đủ điều kiện' }],
      },
      {
        name: 'status',
        label: 'Tài khoản',
        placeholder: 'Mọi tài khoản',
        options: [{ value: 'ACTIVE', label: 'Đang hoạt động' }, { value: 'LOCKED', label: 'Bị khóa' }],
      },
    ],
    emptyTitle: 'Không có sinh viên',
    emptyDescription: 'Thử bỏ bớt điều kiện tìm kiếm, hoặc bấm "Thêm sinh viên".',
    columns: [
      { key: 'student_code', label: 'Mã sinh viên', className: 'fw-semibold' },
      { label: 'Họ tên', render: (row) => twoLines(row.full_name, row.email) },
      { label: 'Ngành', render: (row) => twoLines(row.program_name, row.cohort ? 'Khóa ' + row.cohort : '') },
      {
        label: 'Điều kiện thực tập',
        render: (row) => (row.internship_eligible
          ? StatusBadge.createElement('ACTIVE', 'Đủ điều kiện')
          : StatusBadge.createElement('INACTIVE', 'Chưa đủ điều kiện')),
      },
      { label: 'Tài khoản', render: (row) => StatusBadge.createElement(row.account_status) },
      {
        label: 'Thao tác',
        align: 'right',
        render: (row) => {
          const actions = document.createElement('div');
          actions.className = 'd-inline-flex gap-2';
          actions.append(
            iconButton('bi-pencil', 'Sửa sinh viên ' + row.student_code, () => openForm(row)),
            iconButton('bi-trash', 'Xóa sinh viên ' + row.student_code, () => openDelete(row))
          );
          return actions;
        },
      },
    ],
  });

  /** Also the programs that are no longer used, because old students still have them. */
  async function loadPrograms() {
    const all = [];
    let total = 1;
    for (let page = 1; all.length < total; page++) {
      const res = await Api.get('/api/programs', { page: page, per_page: 100 });
      if (!res.success) {
        showNotice('Không tải được danh sách ngành. Hãy tải lại trang.', false);
        break;
      }
      total = res.data.total;
      all.push(...res.data.items);
      if (res.data.items.length === 0) {
        break;
      }
    }
    return all;
  }

  function programLabel(program) {
    return program.program_code + ' – ' + program.program_name + (program.is_active ? '' : ' (ngừng sử dụng)');
  }

  function twoLines(first, second) {
    const box = document.createElement('div');
    box.textContent = first;
    if (second) {
      const small = document.createElement('div');
      small.className = 'text-muted small';
      small.textContent = second;
      box.append(small);
    }
    return box;
  }

  function iconButton(icon, label, onClick) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'app-icon-btn';
    button.title = label;
    button.setAttribute('aria-label', label);
    const image = document.createElement('i');
    image.className = 'bi ' + icon;
    image.setAttribute('aria-hidden', 'true');
    button.append(image);
    button.addEventListener('click', onClick);
    return button;
  }

  function openForm(student) {
    current = student;
    FormHelper.clearErrors(form);
    form.reset();
    byId('student-modal-title').textContent = student ? 'Sửa sinh viên' : 'Thêm sinh viên';
    // An old program is offered only to a student who already has it.
    form.elements.program_id.replaceChildren(
      new Option('Chọn ngành', ''),
      ...programs
        .filter((program) => program.is_active || (student && program.program_id === student.program_id))
        .map((program) => new Option(programLabel(program), program.program_id))
    );
    ['student_code', 'full_name', 'email', 'phone', 'program_id', 'cohort', 'profile_note'].forEach((name) => {
      form.elements[name].value = (student && student[name]) || '';
    });
    form.elements.account_status.value = student ? student.account_status : 'ACTIVE';
    form.elements.internship_eligible.checked = student ? student.internship_eligible : false;
    formModal.show();
  }

  function openDelete(student) {
    current = student;
    FormHelper.clearErrors(deleteForm);
    deleteForm.querySelector('[data-student-name]').textContent = student.full_name + ' (' + student.student_code + ')';
    deleteModal.show();
  }

  function showNotice(message, success) {
    const notice = document.createElement('div');
    notice.className = 'app-form-alert' + (success ? ' is-success' : '');
    notice.textContent = message;
    byId('student-notice').replaceChildren(notice);
  }

  /** Closes the modal, says what happened and shows the new data. */
  function finish(modal, message, page) {
    modal.hide();
    showNotice(message, true);
    table.load(page);
  }

  byId('student-add').addEventListener('click', () => openForm(null));
  byId('student-modal').addEventListener('shown.bs.modal', () => form.elements.student_code.focus());

  FormHelper.bind(form, {
    validate: (values) => {
      const errors = {};
      ['student_code', 'full_name', 'email'].forEach((name) => {
        if (values[name] === '') {
          errors[name] = 'Không được để trống.';
        }
      });
      if (!errors.email && form.elements.email.validity.typeMismatch) {
        errors.email = 'Email không hợp lệ.';
      }
      if (values.program_id === '') {
        errors.program_id = 'Hãy chọn ngành.';
      }
      return errors;
    },
    endpoint: () => (current ? ENDPOINT + '/' + current.student_id : ENDPOINT),
    // A getter, because the same form sends POST to add and PUT to edit.
    get method() {
      return current ? 'PUT' : 'POST';
    },
    silentSuccess: true,
    onSuccess: (res) => {
      finish(formModal, res.message, table.page);
      if (res.data.temporary_password) {
        TemporaryPassword.show(res.data, res.data.temporary_password);
      }
    },
    onError: (res) => {
      // For 409 "errors" holds a code; the message is the text for people.
      if (res.status === 409) {
        FormHelper.showErrors(form, { [Object.keys(res.errors)[0]]: res.message });
      }
    },
  });

  FormHelper.bind(deleteForm, {
    method: 'DELETE',
    endpoint: () => ENDPOINT + '/' + current.student_id,
    silentSuccess: true,
    // After the last row of a page is gone, go back one page.
    onSuccess: (res) => finish(deleteModal, res.message, table.items.length === 1 ? table.page - 1 : table.page),
    onError: (res) => FormHelper.showErrors(deleteForm, {}, res.message),
  });
})();
