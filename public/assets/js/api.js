/**
 * Shared API client contract (M4).
 *
 * Contract summary (implemented fully in M4-04):
 * - Reads the CSRF token from <meta name="csrf-token" content="...">.
 * - Sends it back in the X-CSRF-Token header for every non-GET request.
 * - Prefixes paths with the project base URL so subfolder deploys work (/internship).
 * - Normalises every response to the spec 8.4 shape:
 *     { success: boolean, data: any, message: string, errors: Record<string, string> }
 * - Redirects to /login when the backend returns HTTP 401.
 *
 * STUB until M4-04: request() resolves cleanly without making a network call.
 */
(function (global) {
  'use strict';

  function csrfToken() {
    const meta = global.document && global.document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') || '' : '';
  }

  function url(path) {
    const base = (global.APP_BASE_URL || '').replace(/\/+$/, '');
    const suffix = String(path || '').startsWith('/') ? path : '/' + String(path || '');
    return base + suffix;
  }

  /**
   * @param {string} method
   * @param {string} path
   * @param {object|FormData|null} [body]
   * @param {object} [options]
   * @returns {Promise<{success: boolean, data: any, message: string, errors: object}>}
   */
  function request(method, path, body, options) {
    void method;
    void path;
    void body;
    void options;
    return Promise.resolve({
      success: true,
      data: null,
      message: '',
      errors: {},
    });
  }

  function get(path, params) {
    void params;
    return request('GET', path, null);
  }

  function post(path, body) {
    return request('POST', path, body || {});
  }

  function put(path, body) {
    return request('PUT', path, body || {});
  }

  function del(path) {
    return request('DELETE', path, null);
  }

  global.Api = {
    csrfToken: csrfToken,
    url: url,
    request: request,
    get: get,
    post: post,
    put: put,
    delete: del,
  };
})(window);
