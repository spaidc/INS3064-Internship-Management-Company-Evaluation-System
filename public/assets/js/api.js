/**
 * Shared API client (M4-04).
 *
 * - Reads the CSRF token from <meta name="csrf-token" content="...">.
 * - Sends it back in the X-CSRF-Token header for every non-GET/HEAD request.
 * - Prefixes paths with the project base URL so subfolder deploys work (/internship).
 * - Normalises every response to the spec 8.4 shape:
 *     { success: boolean, status: number, aborted: boolean, data: any, message: string, errors: Record<string, string> }
 * - Redirects to /login when the backend returns HTTP 401 (unless redirectOn401: false).
 * - Never throws on network, abort, or invalid JSON errors.
 */
(function (global) {
  'use strict';

  const NETWORK_ERROR_MESSAGE = 'Không kết nối được máy chủ. Vui lòng thử lại.';
  const STATUS_FALLBACK_MESSAGES = {
    401: 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.',
    403: 'Bạn không có quyền thực hiện thao tác này.',
    404: 'Không tìm thấy dữ liệu yêu cầu.',
    409: 'Dữ liệu bị xung đột hoặc đã thay đổi. Vui lòng tải lại.',
    422: 'Vui lòng kiểm tra lại các trường thông tin.',
  };

  function csrfToken() {
    const doc = global.document;
    const meta = doc && doc.querySelector ? doc.querySelector('meta[name="csrf-token"]') : null;
    return meta ? (meta.getAttribute('content') || '') : '';
  }

  function baseUrl() {
    if (typeof global.APP_BASE_URL === 'string' && global.APP_BASE_URL !== '') {
      return global.APP_BASE_URL.replace(/\/+$/, '');
    }
    const doc = global.document;
    const meta = doc && doc.querySelector ? doc.querySelector('meta[name="app-base"]') : null;
    const raw = meta ? (meta.getAttribute('content') || '') : '';
    return raw.replace(/\/+$/, '');
  }

  function appendParams(targetUrl, params) {
    if (!params || typeof params !== 'object') {
      return targetUrl;
    }
    const search = new global.URLSearchParams();
    Object.keys(params).forEach(function (key) {
      const value = params[key];
      if (value === undefined || value === null || value === '') {
        return;
      }
      if (Array.isArray(value)) {
        value.forEach(function (item) {
          if (item !== undefined && item !== null && item !== '') {
            search.append(key, String(item));
          }
        });
      } else {
        search.append(key, String(value));
      }
    });
    const qs = search.toString();
    if (!qs) {
      return targetUrl;
    }
    const hashIdx = targetUrl.indexOf('#');
    const hash = hashIdx >= 0 ? targetUrl.slice(hashIdx) : '';
    const withoutHash = hashIdx >= 0 ? targetUrl.slice(0, hashIdx) : targetUrl;
    const sep = withoutHash.indexOf('?') >= 0 ? '&' : '?';
    return withoutHash + sep + qs + hash;
  }

  /**
   * Resolves a project-relative path (or full http(s) URL) with optional query params.
   * Prevents double-prefixing when path already starts with APP_BASE_URL.
   *
   * @param {string} path
   * @param {Record<string, any>} [params]
   * @returns {string}
   */
  function url(path, params) {
    const raw = String(path || '');
    let resolved;
    if (/^https?:\/\//i.test(raw)) {
      resolved = raw;
    } else {
      const base = baseUrl();
      const suffix = raw.startsWith('/') ? raw : '/' + raw;
      if (base && (suffix === base || suffix.startsWith(base + '/'))) {
        resolved = suffix;
      } else {
        resolved = base + suffix;
      }
    }
    return appendParams(resolved, params);
  }

  function fallbackMessage(status) {
    if (STATUS_FALLBACK_MESSAGES[status]) {
      return STATUS_FALLBACK_MESSAGES[status];
    }
    if (status >= 500) {
      return 'Hệ thống gặp sự cố. Vui lòng thử lại sau.';
    }
    return '';
  }

  function normalizeErrors(rawErrors) {
    if (!rawErrors || typeof rawErrors !== 'object' || Array.isArray(rawErrors)) {
      return {};
    }
    const out = {};
    Object.keys(rawErrors).forEach(function (key) {
      const val = rawErrors[key];
      if (val !== undefined && val !== null && val !== '') {
        out[key] = Array.isArray(val) ? String(val[0]) : String(val);
      }
    });
    return out;
  }

  function isFormData(value) {
    return typeof global.FormData === 'function' && value instanceof global.FormData;
  }

  /**
   * Performs an HTTP request and always resolves with the normalised API shape.
   *
   * @param {string} method
   * @param {string} path
   * @param {object|FormData|null} [body]
   * @param {object} [options]
   * @returns {Promise<{success: boolean, status: number, aborted: boolean, data: any, message: string, errors: Record<string, string>}>}
   */
  async function request(method, path, body, options) {
    const opts = options && typeof options === 'object' ? options : {};
    const upperMethod = String(method || 'GET').toUpperCase();
    const isReadOnly = upperMethod === 'GET' || upperMethod === 'HEAD';
    const targetUrl = url(path, opts.params);

    const headers = Object.assign({
      Accept: 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
    }, opts.headers || {});

    if (!isReadOnly) {
      headers['X-CSRF-Token'] = csrfToken();
    }

    const fetchInit = {
      method: upperMethod,
      headers: headers,
      credentials: 'same-origin',
    };

    if (opts.signal) {
      fetchInit.signal = opts.signal;
    }

    if (!isReadOnly && body !== null && body !== undefined) {
      if (isFormData(body)) {
        // Let the browser set the multipart boundary Content-Type automatically.
        fetchInit.body = body;
      } else {
        if (!headers['Content-Type'] && !headers['content-type']) {
          headers['Content-Type'] = 'application/json';
        }
        fetchInit.body = typeof body === 'string' ? body : JSON.stringify(body);
      }
    }

    let response;
    try {
      response = await global.fetch(targetUrl, fetchInit);
    } catch (error) {
      if (error && error.name === 'AbortError') {
        return {
          success: false,
          status: 0,
          aborted: true,
          data: null,
          message: '',
          errors: {},
        };
      }
      return {
        success: false,
        status: 0,
        aborted: false,
        data: null,
        message: NETWORK_ERROR_MESSAGE,
        errors: {},
      };
    }

    let parsed = {};
    if (response.status !== 204) {
      try {
        const text = await response.text();
        if (text) {
          const json = JSON.parse(text);
          if (json && typeof json === 'object') {
            parsed = json;
          }
        }
      } catch (error) {
        parsed = {};
      }
    }

    const success = typeof parsed.success === 'boolean' ? parsed.success : response.ok;
    const message = typeof parsed.message === 'string' && parsed.message !== ''
      ? parsed.message
      : (success ? '' : fallbackMessage(response.status));
    const errors = normalizeErrors(parsed.errors);
    const data = Object.prototype.hasOwnProperty.call(parsed, 'data') ? parsed.data : null;

    if (response.status === 401 && opts.redirectOn401 !== false && global.location && typeof global.location.replace === 'function') {
      global.location.replace(url(opts.loginPath || '/login'));
    }

    return {
      success: success,
      status: response.status,
      aborted: false,
      data: data,
      message: message,
      errors: errors,
    };
  }

  function get(path, params, options) {
    const opts = Object.assign({}, options || {});
    if (params !== undefined) {
      opts.params = params;
    }
    return request('GET', path, null, opts);
  }

  function post(path, body, options) {
    return request('POST', path, body !== undefined ? body : {}, options);
  }

  function put(path, body, options) {
    return request('PUT', path, body !== undefined ? body : {}, options);
  }

  function patch(path, body, options) {
    return request('PATCH', path, body !== undefined ? body : {}, options);
  }

  function del(path, body, options) {
    return request('DELETE', path, body !== undefined ? body : null, options);
  }

  global.Api = {
    csrfToken: csrfToken,
    baseUrl: baseUrl,
    url: url,
    request: request,
    get: get,
    post: post,
    put: put,
    patch: patch,
    delete: del,
  };
})(typeof window !== 'undefined' ? window : globalThis);
