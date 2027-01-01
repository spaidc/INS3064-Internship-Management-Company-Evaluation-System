/**
 * Companies (FR-05, BR-22). Built like programs.js; the difference is the warning for a name that
 * is already used: Admin ticks a box to say that it is another company, and saves again.
 */
(function () {
  'use strict';

  const ENDPOINT = '/api/companies';
  const FIELDS = [
    'company_name', 'tax_code', 'contact_email', 'contact_phone', 'industry', 'website', 'address', 'description',
  ];
  const byId = (id) => document.getElementById(id);

  const form = byId('company-form');
  const formModal = new bootstrap.Modal(byId('company-modal'));
  const deleteForm = byId('company-delete-form');
  const deleteModal = new bootstrap.Modal(byId('company-delete-modal'));

  /** The company in the open modal; null while adding a new one. */
  let current = null;

  const table = new DataTable('#company-table', {
    endpoint: ENDPOINT,
    searchPlaceholder: 'Tìm theo tên, mã số thuế, lĩnh vực hoặc email',
    filterDefs: [{
      name: 'status',
      label: 'Trạng thái',
      placeholder: 'Tất cả trạng thái',
      options: [{ value: 'ACTIVE', label: 'Đang hợp tác' }, { value: 'INACTIVE', label: 'Ngừng hợp tác' }],
    }],
    emptyTitle: 'Chưa có công ty',
    emptyDescription: 'Bấm "Thêm công ty" để tạo công ty đầu tiên.',
    columns: [
      {
        label: 'Tên công ty',
        render: (row) => {
          const link = document.createElement('a');
          link.className = 'fw-semibold';
          link.href = Api.baseUrl() + '/companies/' + row.company_id;
          link.textContent = row.company_name;
          return link;
        },
      },
      { key: 'tax_code', label: 'Mã số thuế' },
      { key: 'industry', label: 'Lĩnh vực' },
      { key: 'contact_email', label: 'Email liên hệ' },
      { key: 'contact_phone', label: 'Số điện thoại' },
      {
        label: 'Trạng thái',
        render: (row) => StatusBadge.createElement(
          row.status, row.status === 'ACTIVE' ? 'Đang hợp tác' : 'Ngừng hợp tác'
        ),
      },
      {
        label: 'Thao tác',
        align: 'right',
        render: (row) => {
          const actions = document.createElement('div');
          actions.className = 'd-inline-flex gap-2';
          actions.append(
            iconButton('bi-pencil', 'Sửa ' + row.company_name, () => openForm(row)),
            iconButton('bi-trash', 'Xóa ' + row.company_name, () => openDelete(row))
          );
          return actions;
        },
      },
    ],
  });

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

  /** The box is only there after the server warned about this name. */
  function askSameName(show) {
    byId('same-name').hidden = !show;
    form.elements.confirm_same_name.checked = false;
  }

  function openForm(company) {
    current = company;
    FormHelper.clearErrors(form);
    form.reset();
    askSameName(false);
    byId('company-modal-title').textContent = company ? 'Sửa công ty' : 'Thêm công ty';
    FIELDS.forEach((name) => {
      form.elements[name].value = (company && company[name]) || '';
    });
    form.elements.status.value = company ? company.status : 'ACTIVE';
    formModal.show();
  }

  function openDelete(company) {
    current = company;
    FormHelper.clearErrors(deleteForm);
    byId('company-delete-name').textContent = company.company_name;
    deleteModal.show();
  }

  /** Closes the modal, says what happened and shows the new data. */
  function finish(modal, message, page) {
    modal.hide();
    const notice = document.createElement('div');
    notice.className = 'app-form-alert is-success';
    notice.textContent = message;
    byId('company-notice').replaceChildren(notice);
    table.load(page);
  }

  byId('company-add').addEventListener('click', () => openForm(null));
  byId('company-modal').addEventListener('shown.bs.modal', () => form.elements.company_name.focus());
  // A yes is only for the name that was shown in the warning.
  form.elements.company_name.addEventListener('input', () => askSameName(false));

  FormHelper.bind(form, {
    validate: (values) => {
      const errors = {};
      if (values.company_name === '') {
        errors.company_name = 'Không được để trống.';
      }
      if (!form.elements.contact_email.validity.valid) {
        errors.contact_email = 'Email không hợp lệ.';
      }
      if (values.website !== '' && (!/^https?:\/\//i.test(values.website) || !URL.canParse(values.website))) {
        errors.website = 'Địa chỉ web phải bắt đầu bằng http:// hoặc https://.';
      }
      return errors;
    },
    endpoint: () => (current ? ENDPOINT + '/' + current.company_id : ENDPOINT),
    // A getter, because the same form sends POST to add and PUT to edit.
    get method() {
      return current ? 'PUT' : 'POST';
    },
    silentSuccess: true,
    onSuccess: (res) => finish(formModal, res.message, table.page),
    onError: (res) => {
      if (res.status !== 409) {
        return;
      }
      // For 409 "errors" holds a code; the message is the text for people.
      const field = Object.keys(res.errors)[0];
      FormHelper.showErrors(form, { [field]: res.message });
      if (res.errors[field] === 'SAME_NAME') {
        askSameName(true);
      }
    },
  });

  FormHelper.bind(deleteForm, {
    method: 'DELETE',
    endpoint: () => ENDPOINT + '/' + current.company_id,
    silentSuccess: true,
    // After the last row of a page is gone, go back one page.
    onSuccess: (res) => finish(deleteModal, res.message, table.items.length === 1 ? table.page - 1 : table.page),
    onError: (res) => FormHelper.showErrors(deleteForm, {}, res.message),
  });
})();
