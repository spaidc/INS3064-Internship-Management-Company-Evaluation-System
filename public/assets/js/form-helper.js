/**
 * Shared FormHelper (M4-04).
 *
 * - Displays backend 422 field errors next to matching inputs (textContent only, XSS-safe).
 * - Displays top-level error/success banners inside the form.
 * - Disables the submit button with loading spinner to prevent double clicks.
 * - Serialises form values (arrays, checkboxes, FormData) and submits via window.Api.
 */
(function (global) {
  'use strict';

  const generatedErrorSeq = { value: 0 };

  function doc() {
    return global.document;
  }

  function escapeAttr(name) {
    if (global.CSS && typeof global.CSS.escape === 'function') {
      return global.CSS.escape(name);
    }
    return String(name).replace(/["\\]/g, '\\$&');
  }

  function findAlertNode(form, createIfMissing) {
    let alertEl = form.querySelector('[data-form-alert], .app-form-alert');
    if (!alertEl && createIfMissing) {
      alertEl = doc().createElement('div');
      alertEl.className = 'app-form-alert';
      alertEl.setAttribute('data-form-alert', 'true');
      alertEl.hidden = true;
      form.insertBefore(alertEl, form.firstChild);
    }
    return alertEl;
  }

  function findFieldElement(form, fieldName) {
    if (!form || !fieldName) {
      return null;
    }
    const candidates = [fieldName, fieldName + '[]'];
    for (let i = 0; i < candidates.length; i++) {
      const name = candidates[i];
      const byElements = form.elements ? form.elements[name] : null;
      if (byElements) {
        if (typeof byElements.nodeType === 'number') {
          return byElements;
        }
        if (byElements.length && byElements[0] && typeof byElements[0].nodeType === 'number') {
          return byElements[0];
        }
      }
      const selector = '[name="' + escapeAttr(name) + '"]';
      const byQuery = form.querySelector(selector);
      if (byQuery) {
        return byQuery;
      }
    }
    return null;
  }

  function findStaticErrorNode(form, fieldName) {
    return form.querySelector('[data-field-error="' + escapeAttr(fieldName) + '"]');
  }

  function clearSingleFieldError(control, errorNode) {
    if (control) {
      control.classList.remove('is-invalid');
      control.removeAttribute('aria-invalid');
      if (errorNode && errorNode.id) {
        const described = (control.getAttribute('aria-describedby') || '')
          .split(/\s+/)
          .filter(function (id) { return id && id !== errorNode.id; });
        if (described.length) {
          control.setAttribute('aria-describedby', described.join(' '));
        } else {
          control.removeAttribute('aria-describedby');
        }
      }
    }
    if (errorNode) {
      if (errorNode.getAttribute('data-generated') === 'true') {
        if (errorNode.parentNode) {
          errorNode.parentNode.removeChild(errorNode);
        }
      } else {
        errorNode.textContent = '';
        errorNode.hidden = true;
      }
    }
  }

  function attachDescribedBy(control, errorId) {
    if (!control || !errorId) {
      return;
    }
    const parts = (control.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean);
    if (parts.indexOf(errorId) === -1) {
      parts.push(errorId);
      control.setAttribute('aria-describedby', parts.join(' '));
    }
  }

  function clearErrors(form) {
    if (!form) {
      return;
    }
    const alertEl = findAlertNode(form, false);
    if (alertEl) {
      alertEl.textContent = '';
      alertEl.classList.remove('is-error', 'is-success');
      alertEl.removeAttribute('role');
      alertEl.hidden = true;
    }

    form.querySelectorAll('.is-invalid').forEach(function (el) {
      el.classList.remove('is-invalid');
    });
    form.querySelectorAll('[aria-invalid]').forEach(function (el) {
      el.removeAttribute('aria-invalid');
    });
    form.querySelectorAll('[data-field-error]').forEach(function (node) {
      node.textContent = '';
      node.hidden = true;
    });
    form.querySelectorAll('.app-field-error[data-generated="true"]').forEach(function (node) {
      if (node.parentNode) {
        node.parentNode.removeChild(node);
      }
    });
  }

  /**
   * Renders field-level and top-level errors safely using textContent.
   *
   * @param {HTMLFormElement} form
   * @param {Record<string, string>} [errors]
   * @param {string} [message]
   */
  function showErrors(form, errors, message) {
    if (!form) {
      return;
    }
    clearErrors(form);

    const errMap = errors && typeof errors === 'object' ? errors : {};
    const unmapped = [];
    let firstInvalid = null;

    Object.keys(errMap).forEach(function (fieldName) {
      const rawMsg = errMap[fieldName];
      const text = Array.isArray(rawMsg) ? String(rawMsg[0] || '') : String(rawMsg || '');
      if (!text) {
        return;
      }

      const control = findFieldElement(form, fieldName);
      let errorNode = findStaticErrorNode(form, fieldName);

      if (!control && !errorNode) {
        unmapped.push(text);
        return;
      }

      if (control) {
        control.classList.add('is-invalid');
        control.setAttribute('aria-invalid', 'true');
        if (!firstInvalid && typeof control.focus === 'function') {
          firstInvalid = control;
        }
      }

      if (!errorNode && control) {
        errorNode = doc().createElement('p');
        errorNode.className = 'app-field-error';
        errorNode.setAttribute('data-generated', 'true');
        errorNode.setAttribute('role', 'alert');
        generatedErrorSeq.value += 1;
        errorNode.id = 'app-field-err-' + generatedErrorSeq.value;

        const inputGroup = control.closest ? control.closest('.input-group') : null;
        const anchor = inputGroup || control;
        if (anchor.parentNode) {
          anchor.parentNode.insertBefore(errorNode, anchor.nextSibling);
        }
      } else if (errorNode) {
        if (!errorNode.id) {
          generatedErrorSeq.value += 1;
          errorNode.id = 'app-field-err-' + generatedErrorSeq.value;
        }
        errorNode.setAttribute('role', 'alert');
        errorNode.hidden = false;
      }

      if (errorNode) {
        errorNode.textContent = text;
        if (control) {
          attachDescribedBy(control, errorNode.id);
        }
      }

      if (control) {
        const clearOnEdit = function () {
          clearSingleFieldError(control, errorNode);
          control.removeEventListener('input', clearOnEdit);
          control.removeEventListener('change', clearOnEdit);
        };
        control.addEventListener('input', clearOnEdit);
        control.addEventListener('change', clearOnEdit);
      }
    });

    const bannerParts = [];
    if (message && String(message).trim() !== '') {
      bannerParts.push(String(message).trim());
    }
    unmapped.forEach(function (item) {
      if (bannerParts.indexOf(item) === -1) {
        bannerParts.push(item);
      }
    });

    if (bannerParts.length > 0) {
      const alertEl = findAlertNode(form, true);
      alertEl.textContent = bannerParts.join(' ');
      alertEl.classList.remove('is-success');
      alertEl.classList.add('is-error');
      alertEl.setAttribute('role', 'alert');
      alertEl.hidden = false;
    }

    if (firstInvalid) {
      firstInvalid.focus();
    }
  }

  /**
   * Displays a top-level success banner inside the form safely.
   *
   * @param {HTMLFormElement} form
   * @param {string} message
   */
  function showSuccess(form, message) {
    if (!form) {
      return;
    }
    clearErrors(form);
    if (!message || String(message).trim() === '') {
      return;
    }
    const alertEl = findAlertNode(form, true);
    alertEl.textContent = String(message).trim();
    alertEl.classList.remove('is-error');
    alertEl.classList.add('is-success');
    alertEl.setAttribute('role', 'status');
    alertEl.hidden = false;
  }

  function findSubmitButtons(form) {
    if (!form) {
      return [];
    }
    const list = form.querySelectorAll('button[type="submit"], input[type="submit"]');
    return Array.prototype.slice.call(list);
  }

  /**
   * Toggles loading state + spinner on form submit buttons using DOM nodes only.
   *
   * @param {HTMLFormElement} form
   * @param {boolean} isLoading
   * @param {string} [busyLabel]
   */
  function setLoading(form, isLoading, busyLabel) {
    const buttons = findSubmitButtons(form);
    buttons.forEach(function (button) {
      const isInput = button.tagName === 'INPUT';
      if (isLoading) {
        if (!button.dataset.origLabel) {
          button.dataset.origLabel = isInput ? button.value : button.textContent;
        }
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        const label = button.dataset.busy || busyLabel || 'Đang xử lý...';
        if (isInput) {
          button.value = label;
        } else {
          while (button.firstChild) {
            button.removeChild(button.firstChild);
          }
          const spinner = doc().createElement('span');
          spinner.className = 'spinner-border spinner-border-sm me-2';
          spinner.setAttribute('role', 'status');
          spinner.setAttribute('aria-hidden', 'true');
          button.appendChild(spinner);
          button.appendChild(doc().createTextNode(label));
        }
      } else {
        button.disabled = false;
        button.removeAttribute('aria-busy');
        if (button.dataset.origLabel !== undefined) {
          if (isInput) {
            button.value = button.dataset.origLabel;
          } else {
            while (button.firstChild) {
              button.removeChild(button.firstChild);
            }
            button.appendChild(doc().createTextNode(button.dataset.origLabel));
          }
          delete button.dataset.origLabel;
        }
      }
    });
  }

  /**
   * Serialises a form to a plain object (supporting multi-value fields and checkboxes)
   * or returns a raw FormData object when options.multipart is true.
   *
   * @param {HTMLFormElement} form
   * @param {{multipart?: boolean, trim?: boolean}} [options]
   * @returns {Record<string, any>|FormData}
   */
  function serialize(form, options) {
    const opts = options && typeof options === 'object' ? options : {};
    if (!form || typeof global.FormData !== 'function') {
      return {};
    }
    const fd = new global.FormData(form);
    if (opts.multipart) {
      return fd;
    }

    const data = {};
    const arrayKeys = {};
    const checkboxGroups = {};

    Array.prototype.slice.call(form.elements || []).forEach(function (el) {
      if (!el.name || el.disabled) {
        return;
      }
      if (el.name.endsWith('[]')) {
        arrayKeys[el.name.slice(0, -2)] = true;
      }
      if (el.type === 'checkbox') {
        const cleanName = el.name.endsWith('[]') ? el.name.slice(0, -2) : el.name;
        checkboxGroups[cleanName] = (checkboxGroups[cleanName] || 0) + 1;
      }
    });

    fd.forEach(function (rawValue, rawKey) {
      const value = (opts.trim !== false && typeof rawValue === 'string') ? rawValue.trim() : rawValue;
      const isArrayField = rawKey.endsWith('[]') || arrayKeys[rawKey];
      const key = rawKey.endsWith('[]') ? rawKey.slice(0, -2) : rawKey;

      if (isArrayField) {
        if (!Array.isArray(data[key])) {
          data[key] = [];
        }
        data[key].push(value);
      } else if (Object.prototype.hasOwnProperty.call(data, key)) {
        if (!Array.isArray(data[key])) {
          data[key] = [data[key]];
        }
        data[key].push(value);
      } else {
        data[key] = value;
      }
    });

    // Ensure unchecked single checkboxes submit false and empty multi-checkbox groups submit [].
    Object.keys(checkboxGroups).forEach(function (name) {
      if (!Object.prototype.hasOwnProperty.call(data, name)) {
        if (arrayKeys[name] || checkboxGroups[name] > 1) {
          data[name] = [];
        } else {
          data[name] = false;
        }
      }
    });

    return data;
  }

  /**
   * Binds AJAX submission, client validation, anti-double-click, and 422 error display.
   *
   * @param {HTMLFormElement} form
   * @param {object} [options]
   * @returns {() => void} detach function
   */
  function bind(form, options) {
    if (!form) {
      return function detach() {};
    }
    const opts = options && typeof options === 'object' ? options : {};
    let inFlight = false;

    async function handleSubmit(event) {
      event.preventDefault();
      if (inFlight) {
        return;
      }

      const rawValues = serialize(form, { multipart: !!opts.multipart, trim: opts.trim });

      if (typeof opts.validate === 'function') {
        const clientErrors = opts.validate(rawValues, form);
        if (clientErrors && typeof clientErrors === 'object' && Object.keys(clientErrors).length > 0) {
          showErrors(form, clientErrors, opts.validationMessage || 'Vui lòng kiểm tra lại các trường thông tin.');
          return;
        }
      }

      const endpoint = typeof opts.endpoint === 'function'
        ? opts.endpoint(rawValues, form)
        : (opts.endpoint || form.dataset.api || form.getAttribute('action') || '');
      const method = String(opts.method || form.dataset.method || form.getAttribute('method') || 'POST').toUpperCase();
      const payload = typeof opts.transform === 'function' ? opts.transform(rawValues, form) : rawValues;

      inFlight = true;
      clearErrors(form);
      setLoading(form, true, opts.busyLabel);

      let res = { success: false, status: 0, aborted: false, data: null, message: '', errors: {} };
      try {
        if (!global.Api || typeof global.Api.request !== 'function') {
          throw new Error('window.Api is not loaded.');
        }
        res = await global.Api.request(method, endpoint, payload, opts.apiOptions);
      } catch (error) {
        res = {
          success: false,
          status: 0,
          aborted: false,
          data: null,
          message: 'Không thể gửi biểu mẫu. Vui lòng thử lại.',
          errors: {},
        };
      } finally {
        // Keep disabled if redirecting to login on 401.
        if (res.status !== 401 || (opts.apiOptions && opts.apiOptions.redirectOn401 === false)) {
          inFlight = false;
          setLoading(form, false);
        }
      }

      if (res.aborted) {
        return;
      }

      if (res.success) {
        if (opts.resetOnSuccess) {
          form.reset();
        }
        const okMsg = res.message || opts.successMessage || '';
        if (!opts.silentSuccess && okMsg) {
          showSuccess(form, okMsg);
        } else {
          clearErrors(form);
        }
        if (typeof opts.onSuccess === 'function') {
          opts.onSuccess(res, form);
        }
      } else {
        if (res.status === 401 && !(opts.apiOptions && opts.apiOptions.redirectOn401 === false)) {
          return;
        }
        showErrors(form, res.errors, res.message);
        if (typeof opts.onError === 'function') {
          opts.onError(res, form);
        }
      }
    }

    form.addEventListener('submit', handleSubmit);
    return function detach() {
      form.removeEventListener('submit', handleSubmit);
    };
  }

  global.FormHelper = {
    clearErrors: clearErrors,
    showErrors: showErrors,
    showSuccess: showSuccess,
    setLoading: setLoading,
    serialize: serialize,
    bind: bind,
  };
})(typeof window !== 'undefined' ? window : globalThis);
