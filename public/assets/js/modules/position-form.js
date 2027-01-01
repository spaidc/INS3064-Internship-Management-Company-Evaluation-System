/**
 * Admin form for positions (M2-05, FR-06, FR-07). Built like companies.js.
 *
 * positions.js owns the table: it shows PositionManager.actions(row) in the last column and calls
 * PositionManager.init(endpoint, table) once. The list has no description, so editing first
 * reads the whole position from GET /api/positions/{id}.
 */
(function () {
  'use strict';

  const TEXT_FIELDS = ['title', 'work_location', 'capacity', 'description', 'requirements'];
  const REQUIRED = ['title', 'company_id', 'semester_id', 'capacity', 'application_deadline'];
  const byId = (id) => document.getElementById(id);

  const form = byId('position-form');
  const formModal = new bootstrap.Modal(byId('position-modal'));
  const deleteForm = byId('position-delete-form');
  const deleteModal = new bootstrap.Modal(byId('position-delete-modal'));
  const programBox = byId('position-programs');

  let endpoint = '';
  let table = null;
  /** The position in the open modal; null while adding a new one. */
  let current = null;
  /** True while the data for the form is on its way, so that two clicks cannot open two forms. */
  let opening = false;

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

  function actions(row) {
    const box = document.createElement('div');
    box.className = 'd-inline-flex gap-2';
    box.append(
      iconButton('bi-pencil', 'Sửa ' + row.title, () => openForm(row.position_id)),
      iconButton('bi-trash', 'Xóa ' + row.title, () => openDelete(row))
    );
    return box;
  }

  function notify(message, kind) {
    const notice = document.createElement('div');
    notice.className = 'app-form-alert ' + kind;
    notice.textContent = message;
    byId('position-notice').replaceChildren(notice);
  }

  /** Every page of a list, because the API returns at most 100 rows at a time. */
  async function loadAll(path, query) {
    const items = [];
    for (let page = 1; ; page += 1) {
      const res = await Api.get(path, { ...query, per_page: 100, page });
      if (!res.success) {
        throw new Error(res.message);
      }
      items.push(...res.data.items);
      if (res.data.items.length === 0 || items.length >= res.data.total) {
        return items;
      }
    }
  }

  async function loadPosition(id) {
    const res = await Api.get(endpoint + '/' + id);
    if (!res.success) {
      throw new Error(res.message);
    }
    return res.data;
  }

  function option(value, label) {
    const node = document.createElement('option');
    node.value = value;
    node.textContent = label;
    return node;
  }

  /** The value an old position already has stays in the list, even if it may no longer be chosen. */
  function fillSelect(select, placeholder, choices, old) {
    select.replaceChildren(option('', placeholder), ...choices.map(([id, name]) => option(id, name)));
    if (old && !choices.some(([id]) => id === old[0])) {
      select.append(option(old[0], old[1] + ' (không còn hoạt động)'));
    }
    select.value = old ? old[0] : '';
  }

  function fillPrograms(programs, chosen) {
    const ids = programs.map((program) => program.program_id);
    const old = chosen.filter((program) => !ids.includes(program.program_id));
    const chosenIds = chosen.map((program) => program.program_id);

    programBox.replaceChildren(...[...programs, ...old].map((program) => {
      const col = document.createElement('div');
      col.className = 'col';
      const check = document.createElement('div');
      check.className = 'form-check';
      const input = document.createElement('input');
      input.className = 'form-check-input';
      input.type = 'checkbox';
      input.name = 'program_ids[]';
      input.id = 'program-' + program.program_id;
      input.value = program.program_id;
      input.checked = chosenIds.includes(program.program_id);
      const label = document.createElement('label');
      label.className = 'form-check-label';
      label.htmlFor = input.id;
      label.textContent = program.program_code + ' – ' + program.program_name
        + (old.includes(program) ? ' (ngừng sử dụng)' : '');
      check.append(input, label);
      col.append(check);
      return col;
    }));
  }

  /** @param {number|null} id null to add a new position */
  async function openForm(id) {
    if (opening) {
      return;
    }
    opening = true;
    byId('position-notice').replaceChildren();
    try {
      const [position, companies, semesters, programs] = await Promise.all([
        id === null ? null : loadPosition(id),
        loadAll('/api/companies', { status: 'ACTIVE' }),
        loadAll('/api/semesters', {}),
        loadAll('/api/programs', { is_active: 1 }),
      ]);

      current = position;
      FormHelper.clearErrors(form);
      form.reset();
      byId('position-modal-title').textContent = position ? 'Sửa vị trí thực tập' : 'Thêm vị trí thực tập';
      fillSelect(
        form.elements.company_id, 'Chọn công ty',
        companies.map((company) => [company.company_id, company.company_name]),
        position && [position.company_id, position.company_name]
      );
      fillSelect(
        form.elements.semester_id, 'Chọn kỳ thực tập',
        semesters.filter((semester) => semester.status !== 'CLOSED')
          .map((semester) => [semester.semester_id, semester.semester_name]),
        position && [position.semester_id, position.semester_name]
      );
      fillPrograms(programs, position ? position.programs : []);
      if (position) {
        TEXT_FIELDS.forEach((name) => {
          form.elements[name].value = position[name] ?? '';
        });
        form.elements.work_mode.value = position.work_mode;
        form.elements.status.value = position.status;
        // '2027-01-31 23:59:00' -> '2027-01-31T23:59'
        form.elements.application_deadline.value = position.application_deadline.slice(0, 16).replace(' ', 'T');
      }
      formModal.show();
    } catch (error) {
      notify(error.message || 'Không tải được dữ liệu. Vui lòng thử lại.', 'is-error');
    } finally {
      opening = false;
    }
  }

  function openDelete(row) {
    current = row;
    FormHelper.clearErrors(deleteForm);
    byId('position-delete-name').textContent = row.title + ' – ' + row.company_name;
    deleteModal.show();
  }

  /** Closes the modal, says what happened and shows the new data. */
  function finish(modal, message, page) {
    modal.hide();
    notify(message, 'is-success');
    table.load(page);
  }

  function validate(values) {
    const errors = {};
    REQUIRED.forEach((name) => {
      if (!values[name]) {
        errors[name] = 'Không được để trống.';
      }
    });
    // A half-typed number or date reads as empty; the browser still knows that it is wrong.
    if (!form.elements.capacity.validity.valid) {
      errors.capacity = 'Chỉ tiêu phải là số nguyên từ 1 đến 1000.';
    }
    if (form.elements.application_deadline.validity.badInput) {
      errors.application_deadline = 'Thời gian không hợp lệ.';
    }
    if (values.status === 'OPEN' && (values.program_ids || []).length === 0) {
      errors.program_ids = 'Phải chọn ít nhất một ngành trước khi mở vị trí.';
    }
    return errors;
  }

  function init(apiPath, dataTable) {
    endpoint = apiPath;
    table = dataTable;

    byId('position-add').addEventListener('click', () => openForm(null));
    byId('position-modal').addEventListener('shown.bs.modal', () => form.elements.title.focus());
    // FormHelper only watches the first box of a group; any box answers this error.
    programBox.addEventListener('change', () => {
      programBox.querySelectorAll('.is-invalid').forEach((box) => {
        box.classList.remove('is-invalid');
        box.removeAttribute('aria-invalid');
      });
      form.querySelector('[data-field-error="program_ids"]').hidden = true;
    });

    FormHelper.bind(form, {
      validate,
      endpoint: () => (current ? endpoint + '/' + current.position_id : endpoint),
      // A getter, because the same form sends POST to add and PUT to edit.
      get method() {
        return current ? 'PUT' : 'POST';
      },
      silentSuccess: true,
      onSuccess: (res) => finish(formModal, res.message, current ? table.page : 1),
      onError: (res) => {
        // For 409 "errors" holds a code; the message is the text for people.
        const field = Object.keys(res.errors)[0];
        if (res.status === 409 && field) {
          FormHelper.showErrors(form, { [field]: res.message });
        }
      },
    });

    FormHelper.bind(deleteForm, {
      method: 'DELETE',
      endpoint: () => endpoint + '/' + current.position_id,
      silentSuccess: true,
      // After the last row of a page is gone, go back one page.
      onSuccess: (res) => finish(
        deleteModal, res.message, table.items.length === 1 ? Math.max(1, table.page - 1) : table.page
      ),
      onError: (res) => FormHelper.showErrors(deleteForm, {}, res.message),
    });
  }

  window.PositionManager = { actions, init };
})();
