/** Login, password change and logout (FR-01, FR-30). */
(function () {
  'use strict';

  const NETWORK_ERROR = 'Không kết nối được máy chủ. Vui lòng thử lại.';

  /** Sends JSON and returns { status, message, errors }. It never throws. */
  async function post(url, body) {
    try {
      const response = await fetch(url, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content,
        },
        body: JSON.stringify(body),
      });
      const answer = await response.json();
      return { status: response.status, message: answer.message, errors: answer.errors };
    } catch (error) {
      return { status: 0, message: NETWORK_ERROR, errors: {} };
    }
  }

  // The server checks the same rules again in AuthService.
  const checks = {
    login(form) {
      const errors = required(form, ['email', 'password']);
      if (!errors.email && !form.elements.email.validity.valid) {
        errors.email = 'Email không hợp lệ.';
      }
      return errors;
    },
    'change-password'(form) {
      const errors = required(form, ['current_password', 'new_password', 'new_password_confirmation']);
      const next = form.elements.new_password.value;
      if (!errors.new_password) {
        // Counts characters the way PHP does, so an emoji is one.
        if (Array.from(next).length < 8) {
          errors.new_password = 'Mật khẩu mới cần ít nhất 8 ký tự.';
        } else if (next === form.elements.current_password.value) {
          errors.new_password = 'Mật khẩu mới phải khác mật khẩu hiện tại.';
        } else if (!errors.new_password_confirmation && next !== form.elements.new_password_confirmation.value) {
          errors.new_password_confirmation = 'Mật khẩu nhập lại không khớp.';
        }
      }
      return errors;
    },
  };

  function required(form, names) {
    const errors = {};
    names.forEach(function (name) {
      if (form.elements[name].value === '') {
        errors[name] = 'Không được để trống.';
      }
    });
    return errors;
  }

  function show(form, message, errors) {
    const alert = form.querySelector('.auth-alert');
    alert.textContent = message;
    alert.hidden = message === '';

    form.querySelectorAll('.auth-error').forEach(function (text) {
      const input = form.elements[text.id.replace(/-error$/, '')];
      const error = errors[input.name] || '';
      text.textContent = error;
      text.hidden = error === '';
      input.setAttribute('aria-invalid', String(error !== ''));
    });
    const first = form.querySelector('[aria-invalid="true"]');
    if (first) {
      first.focus();
    }
  }

  document.querySelectorAll('form[data-form]').forEach(function (form) {
    const button = form.querySelector('[type="submit"]');
    const label = button.textContent;

    form.addEventListener('submit', async function (event) {
      event.preventDefault();
      if (button.disabled) {
        return;
      }
      const errors = checks[form.dataset.form](form);
      show(form, '', errors);
      if (Object.keys(errors).length > 0) {
        return;
      }

      button.disabled = true;
      button.textContent = button.dataset.busy;
      const answer = await post(form.dataset.api, Object.fromEntries(new FormData(form)));
      if (answer.status === 200) {
        window.location.replace(form.dataset.next);
        return;
      }
      if (answer.status === 401) {
        window.location.replace(form.dataset.login);
        return;
      }
      button.disabled = false;
      button.textContent = label;
      show(form, answer.message, answer.errors);
    });
  });

  document.querySelectorAll('[data-toggle]').forEach(function (button) {
    const input = document.getElementById(button.dataset.toggle);
    button.addEventListener('click', function () {
      const visible = input.type === 'password';
      input.type = visible ? 'text' : 'password';
      button.textContent = visible ? 'Ẩn' : 'Hiện';
      button.setAttribute('aria-pressed', String(visible));
    });
  });

  document.querySelectorAll('[data-logout]').forEach(function (button) {
    button.addEventListener('click', async function () {
      button.disabled = true;
      const answer = await post(button.dataset.logout, {});
      // 401 means that the session had already ended.
      if (answer.status === 200 || answer.status === 401) {
        window.location.replace(button.dataset.login);
        return;
      }
      button.disabled = false;
      window.alert(answer.message);
    });
  });
})();
