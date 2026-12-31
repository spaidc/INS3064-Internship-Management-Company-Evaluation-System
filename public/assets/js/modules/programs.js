/**
 * Academic programs (FR-28), the example for every other list with a form:
 * DataTable shows the list, one modal adds and edits, another one deletes. The page never reloads.
 */
(function () {
  'use strict';

  const ENDPOINT = '/api/programs';
  const byId = (id) => document.getElementById(id);

  const form = byId('program-form');
  const formModal = new bootstrap.Modal(byId('program-modal'));
  const deleteForm = byId('program-delete-form');
  const deleteModal = new bootstrap.Modal(byId('program-delete-modal'));

  /** The program in the open modal; null while adding a new one. */
  let current = null;

  const table = new DataTable('#program-table', {
    endpoint: ENDPOINT,
    searchPlaceholder: 'Tìm theo mã, tên ngành hoặc khoa',
    filterDefs: [{
      name: 'is_active',
      label: 'Trạng thái',
      placeholder: 'Tất cả trạng thái',
      options: [{ value: '1', label: 'Đang sử dụng' }, { value: '0', label: 'Ngừng sử dụng' }],
    }],
    emptyTitle: 'Chưa có ngành học',
    emptyDescription: 'Bấm "Thêm ngành" để tạo ngành đầu tiên.',
    columns: [
      { key: 'program_code', label: 'Mã ngành', className: 'fw-semibold' },
      { key: 'program_name', label: 'Tên ngành' },
      { key: 'department_name', label: 'Khoa' },
      {
        label: 'Trạng thái',
        render: (row) => (row.is_active
          ? StatusBadge.createElement('ACTIVE', 'Đang sử dụng')
          : StatusBadge.createElement('INACTIVE', 'Ngừng sử dụng')),
      },
      {
        label: 'Thao tác',
        align: 'right',
        render: (row) => {
          const actions = document.createElement('div');
          actions.className = 'd-inline-flex gap-2';
          actions.append(
            iconButton('bi-pencil', 'Sửa ngành ' + row.program_code, () => openForm(row)),
            iconButton('bi-trash', 'Xóa ngành ' + row.program_code, () => openDelete(row))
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

  function openForm(program) {
    current = program;
    FormHelper.clearErrors(form);
    form.reset();
    byId('program-modal-title').textContent = program ? 'Sửa ngành học' : 'Thêm ngành học';
    form.elements.program_code.value = program ? program.program_code : '';
    form.elements.program_name.value = program ? program.program_name : '';
    form.elements.department_name.value = (program && program.department_name) || '';
    form.elements.is_active.checked = program ? program.is_active : true;
    formModal.show();
  }

  function openDelete(program) {
    current = program;
    FormHelper.clearErrors(deleteForm);
    byId('program-delete-name').textContent = program.program_code + ' – ' + program.program_name;
    deleteModal.show();
  }

  /** Closes the modal, says what happened and shows the new data. */
  function finish(modal, message, page) {
    modal.hide();
    const notice = document.createElement('div');
    notice.className = 'app-form-alert is-success';
    notice.textContent = message;
    byId('program-notice').replaceChildren(notice);
    table.load(page);
  }

  byId('program-add').addEventListener('click', () => openForm(null));
  byId('program-modal').addEventListener('shown.bs.modal', () => form.elements.program_code.focus());

  FormHelper.bind(form, {
    validate: (values) => {
      const errors = {};
      ['program_code', 'program_name'].forEach((name) => {
        if (values[name] === '') {
          errors[name] = 'Không được để trống.';
        }
      });
      return errors;
    },
    endpoint: () => (current ? ENDPOINT + '/' + current.program_id : ENDPOINT),
    // A getter, because the same form sends POST to add and PUT to edit.
    get method() {
      return current ? 'PUT' : 'POST';
    },
    silentSuccess: true,
    onSuccess: (res) => finish(formModal, res.message, table.page),
    onError: (res) => {
      // For 409 "errors" holds a code such as DUPLICATE; the message is the text for people.
      if (res.status === 409) {
        FormHelper.showErrors(form, { program_code: res.message });
      }
    },
  });

  FormHelper.bind(deleteForm, {
    method: 'DELETE',
    endpoint: () => ENDPOINT + '/' + current.program_id,
    silentSuccess: true,
    // After the last row of a page is gone, go back one page.
    onSuccess: (res) => finish(deleteModal, res.message, table.items.length === 1 ? table.page - 1 : table.page),
    onError: (res) => FormHelper.showErrors(deleteForm, {}, res.message),
  });
})();
