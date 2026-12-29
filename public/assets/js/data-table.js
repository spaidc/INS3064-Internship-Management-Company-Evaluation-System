/**
 * Shared DataTable component contract (M4, FR-26).
 *
 * Contract summary (implemented fully in M4-04):
 * - Fetches list data via window.Api.get(config.endpoint, filters + paging).
 * - Handles search input, filter selects, pagination, loading shimmer,
 *   empty state (with empty-state.png), error retry state, and responsive
 *   desktop-table -> mobile-card rendering.
 *
 * STUB until M4-04: stores container/config and exposes safe no-op methods.
 */
(function (global) {
  'use strict';

  class DataTable {
    /**
     * @param {HTMLElement|string} container
     * @param {object} [config]
     */
    constructor(container, config) {
      this.container = typeof container === 'string' && global.document
        ? global.document.querySelector(container)
        : container;
      this.config = Object.assign({
        endpoint: '',
        columns: [],
        filters: {},
        perPage: 10,
      }, config || {});
      this.page = 1;
    }

    /** @param {number} [page=1] */
    load(page) {
      this.page = page || 1;
      return Promise.resolve({ items: [], total: 0, page: this.page });
    }

    reload() {
      return this.load(this.page);
    }

    /**
     * @param {string} name
     * @param {string|number|null} value
     */
    setFilter(name, value) {
      this.config.filters[name] = value;
      return this.load(1);
    }

    resetFilters() {
      this.config.filters = {};
      return this.load(1);
    }

    destroy() {
      this.container = null;
    }
  }

  global.DataTable = DataTable;
})(window);
