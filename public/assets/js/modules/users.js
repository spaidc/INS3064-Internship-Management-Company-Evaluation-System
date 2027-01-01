/**
 * Accounts (FR-27, BR-20). Built like programs.js, with two more modals: one resets a password,
 * and one shows the temporary password, which the server sends only once.
 */
(function () {
  'use strict';

  const ENDPOINT = '/api/users';
  const SUPERVISOR = 'COMPANY_SUPERVISOR';
  const ROLES = {
    ADMIN: 'Quản trị viên',
    LECTURER: 'Giảng viên',
    COMPANY_SUPERVISOR: 'Người hướng dẫn của công ty',
    STUDENT: 'Sinh viên',
  };
  const byId = (id) => document.getElementById(id);

  const ownId = Number(byId('user-table').dataset.ownId);
  const form = byId('user-form');
  const formModal = new bootstrap.Modal(byId('user-modal'));
  const deleteForm = byId('user-delete-form');
  const deleteModal = new bootstrap.Modal(byId('user-delete-modal'));
  const resetForm = byId('user-reset-form');
  const resetModal = new bootstrap.Modal(byId('user-reset-modal'));
  const passwordModal = new bootstrap.Modal(byId('password-modal'));
  const passwordInput = byId('temporary-password');

  /** The account in the open modal; null while adding a new one. */
  let current = null;

  const table = new DataTable('#user-table', {
    endpoint: ENDPOINT,
    searchPlaceholder: 'Tìm theo tên, email hoặc số điện thoại',
    filterDefs: [
      {
        name: 'role',
        label: 'Vai trò',
        placeholder: 'Tất cả vai trò',
        options: Object.keys(ROLES).map((role) => ({ value: role, label: ROLES[role] })),
      },
      {
        name: 'status',
        label: 'Trạng thái',
        placeholder: 'Tất cả trạng thái',
        options: [{ value: 'ACTIVE', label: 'Đang hoạt động' }, { value: 'LOCKED', label: 'Bị khóa' }],
      },
    ],
    emptyTitle: 'Không có tài khoản',
    emptyDescription: 'Thử bỏ bớt điều kiện tìm kiếm.',
    columns: [
      { key: 'full_name', label: 'Họ tên', className: 'fw-semibold' },
      { key: 'email', label: 'Email' },
      {
        label: 'Vai trò',
        render: (row) => twoLines(ROLES[row.role], row.company_name),
      },
      { label: 'Trạng thái', render: (row) => StatusBadge.createElement(row.account_status) },
      {
        label: 'Đăng nhập gần nhất',
        render: (row) => twoLines(
          row.last_login_at ? formatTime(row.last_login_at) : 'Chưa đăng nhập',
          row.must_change_password ? 'Đang dùng mật khẩu tạm' : ''
        ),
      },
      {
        label: 'Thao tác',
        align: 'right',
        render: (row) => {
          const actions = document.createElement('div');
          actions.className = 'd-inline-flex gap-2';
          actions.append(iconButton('bi-pencil', 'Sửa ' + row.email, () => openForm(row)));
          // The server refuses these for your own account, so the buttons are not offered.
          if (row.user_id !== ownId) {
            actions.append(
              iconButton('bi-key', 'Đặt lại mật khẩu ' + row.email, () => openConfirm(resetForm, resetModal, row)),
              iconButton('bi-trash', 'Xóa ' + row.email, () => openConfirm(deleteForm, deleteModal, row))
            );
          }
          return actions;
        },
      },
    ],
  });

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

  /** "2027-01-05 08:00:00" to "05/01/2027 08:00", without a time zone in between. */
  function formatTime(value) {
    const [date, time] = value.split(' ');
    return date.split('-').reverse().join('/') + ' ' + time.slice(0, 5);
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

  /** All companies, also inactive ones: their supervisors may still have students. */
  async function loadCompanies(selectedId) {
    const select = form.elements.company_id;
    select.replaceChildren(new Option('Đang tải...', ''));
    const companies = [];
    let total = 1;
    for (let page = 1; companies.length < total; page++) {
      const res = await Api.get('/api/companies', { page: page, per_page: 100 });
      if (!res.success) {
        select.replaceChildren(new Option('Không tải được danh sách công ty', ''));
        return;
      }
      total = res.data.total;
      companies.push(...res.data.items);
      if (res.data.items.length === 0) {
        break;
      }
    }
    // Another form may have been opened while this was loading.
    if ((current ? current.company_id : null) !== selectedId) {
      return;
    }
    select.replaceChildren(
      new Option('Chọn công ty', ''),
      ...companies.map((company) => new Option(company.company_name, company.company_id))
    );
    select.value = selectedId || '';
  }

  function showCompanyField() {
    byId('company-field').hidden = form.elements.role.value !== SUPERVISOR;
  }

  function openForm(user) {
    current = user;
    FormHelper.clearErrors(form);
    form.reset();
    byId('user-modal-title').textContent = user ? 'Sửa tài khoản' : 'Thêm tài khoản';
    ['full_name', 'email', 'phone', 'role'].forEach((name) => {
      form.elements[name].value = (user && user[name]) || '';
    });
    form.elements.account_status.value = user ? user.account_status : 'ACTIVE';
    // A student keeps the role (BR-20), and nobody locks or changes their own account.
    const own = user !== null && user.user_id === ownId;
    form.elements.role.disabled = own || (user !== null && user.role === 'STUDENT');
    form.elements.account_status.disabled = own;
    showCompanyField();
    loadCompanies(user ? user.company_id : null);
    formModal.show();
  }

  function openConfirm(confirmForm, modal, user) {
    current = user;
    FormHelper.clearErrors(confirmForm);
    confirmForm.querySelector('[data-user-name]').textContent = user.full_name + ' (' + user.email + ')';
    modal.show();
  }

  /** Closes the modal, says what happened and shows the new data. */
  function finish(modal, message, page) {
    modal.hide();
    const notice = document.createElement('div');
    notice.className = 'app-form-alert is-success';
    notice.textContent = message;
    byId('user-notice').replaceChildren(notice);
    table.load(page);
  }

  function showPassword(user, password) {
    byId('password-modal').querySelector('[data-user-name]').textContent = user.full_name + ' (' + user.email + ')';
    passwordInput.value = password;
    byId('password-copy').textContent = 'Sao chép';
    passwordModal.show();
  }

  byId('user-add').addEventListener('click', () => openForm(null));
  byId('user-modal').addEventListener('shown.bs.modal', () => form.elements.full_name.focus());
  form.elements.role.addEventListener('change', showCompanyField);

  byId('password-modal').addEventListener('shown.bs.modal', () => passwordInput.select());
  byId('password-modal').addEventListener('hidden.bs.modal', () => {
    passwordInput.value = '';
  });
  byId('password-copy').addEventListener('click', async () => {
    passwordInput.select();
    try {
      await navigator.clipboard.writeText(passwordInput.value);
      byId('password-copy').textContent = 'Đã sao chép';
    } catch (error) {
      // Without HTTPS the browser may refuse; the text is selected, so Ctrl+C works.
      byId('password-copy').textContent = 'Nhấn Ctrl+C';
    }
  });

  FormHelper.bind(form, {
    validate: (values) => {
      const errors = {};
      ['full_name', 'email'].forEach((name) => {
        if (values[name] === '') {
          errors[name] = 'Không được để trống.';
        }
      });
      if (!errors.email && form.elements.email.validity.typeMismatch) {
        errors.email = 'Email không hợp lệ.';
      }
      if (form.elements.role.value === '') {
        errors.role = 'Hãy chọn vai trò.';
      }
      if (form.elements.role.value === SUPERVISOR && values.company_id === '') {
        errors.company_id = 'Hãy chọn công ty của người hướng dẫn.';
      }
      return errors;
    },
    // A disabled field is not in "values", and only a supervisor has a company.
    transform: (values) => ({
      ...values,
      role: form.elements.role.value,
      account_status: form.elements.account_status.value,
      company_id: form.elements.role.value === SUPERVISOR ? values.company_id : '',
    }),
    endpoint: () => (current ? ENDPOINT + '/' + current.user_id : ENDPOINT),
    // A getter, because the same form sends POST to add and PUT to edit.
    get method() {
      return current ? 'PUT' : 'POST';
    },
    silentSuccess: true,
    onSuccess: (res) => {
      finish(formModal, res.message, table.page);
      if (res.data.temporary_password) {
        showPassword(res.data, res.data.temporary_password);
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
    endpoint: () => ENDPOINT + '/' + current.user_id,
    silentSuccess: true,
    // After the last row of a page is gone, go back one page.
    onSuccess: (res) => finish(deleteModal, res.message, table.items.length === 1 ? table.page - 1 : table.page),
    onError: (res) => FormHelper.showErrors(deleteForm, {}, res.message),
  });

  FormHelper.bind(resetForm, {
    method: 'POST',
    endpoint: () => ENDPOINT + '/' + current.user_id + '/reset-password',
    silentSuccess: true,
    onSuccess: (res) => {
      finish(resetModal, res.message, table.page);
      showPassword(current, res.data.temporary_password);
    },
    onError: (res) => FormHelper.showErrors(resetForm, {}, res.message),
  });
})();
