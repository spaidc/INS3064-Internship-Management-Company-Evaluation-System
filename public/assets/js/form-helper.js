/**
 * Shared FormHelper contract (M4).
 *
 * Contract summary (implemented fully in M4-04):
 * - Displays backend 422 field errors next to matching inputs (using textContent).
 * - Displays top-level error/success banners inside the form.
 * - Disables the submit button with loading spinner to prevent double clicks.
 * - Serialises form values and submits through window.Api.
 *
 * STUB until M4-04: safe no-op helpers preserving the final public signatures.
 */
(function (global) {
  'use strict';

  function clearErrors(form) {
    void form;
  }

  /**
   * @param {HTMLFormElement} form
   * @param {Record<string, string>} [errors]
   * @param {string} [message]
   */
  function showErrors(form, errors, message) {
    void form;
    void errors;
    void message;
  }

  /**
   * @param {HTMLFormElement} form
   * @param {boolean} isLoading
   */
  function setLoading(form, isLoading) {
    void form;
    void isLoading;
  }

  /**
   * @param {HTMLFormElement} form
   * @returns {Record<string, any>}
   */
  function serialize(form) {
    if (!form || typeof global.FormData !== 'function') {
      return {};
    }
    const data = {};
    const fd = new global.FormData(form);
    fd.forEach(function (value, key) {
      data[key] = value;
    });
    return data;
  }

  /**
   * @param {HTMLFormElement} form
   * @param {object} [options]
   * @returns {() => void} detach function
   */
  function bind(form, options) {
    void form;
    void options;
    return function detach() {};
  }

  global.FormHelper = {
    clearErrors: clearErrors,
    showErrors: showErrors,
    setLoading: setLoading,
    serialize: serialize,
    bind: bind,
  };
})(window);
