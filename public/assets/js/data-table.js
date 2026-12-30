/**
 * Shared DataTable component (M4-04, FR-26).
 *
 * - Fetches list data via window.Api.get(endpoint, filters + paging).
 * - Supports M2's { items, page, per_page, total }, { data: [], meta: {} }, and bare arrays.
 * - Includes debounced search input, select/checkbox filters, reset button, pagination,
 *   AbortController race protection, loading shimmer, empty state (empty-state.png),
 *   error retry state, and responsive desktop-table -> mobile-card rendering.
 * - Safe DOM construction only (textContent + StatusBadge.createElement, never innerHTML with API data).
 */
(function (global) {
  'use strict';

  function doc() {
    return global.document;
  }

  function el(tag, className, text) {
    const node = doc().createElement(tag);
    if (className) {
      node.className = className;
    }
    if (text !== undefined && text !== null) {
      node.textContent = String(text);
    }
    return node;
  }

  function icon(biClass) {
    const i = doc().createElement('i');
    i.className = 'bi ' + biClass;
    i.setAttribute('aria-hidden', 'true');
    return i;
  }

  function buildPageNumbers(current, totalPages) {
    if (totalPages <= 7) {
      const list = [];
      for (let p = 1; p <= totalPages; p++) {
        list.push(p);
      }
      return list;
    }
    const pages = [1];
    const start = Math.max(2, current - 1);
    const end = Math.min(totalPages - 1, current + 1);
    if (start > 2) {
      pages.push('…');
    }
    for (let p = start; p <= end; p++) {
      pages.push(p);
    }
    if (end < totalPages - 1) {
      pages.push('…');
    }
    pages.push(totalPages);
    return pages;
  }

  function defaultParseResponse(res, fallbackPage, fallbackPerPage) {
    const payload = res && res.data !== undefined ? res.data : res;
    if (Array.isArray(payload)) {
      return {
        items: payload,
        page: fallbackPage,
        perPage: fallbackPerPage,
        total: payload.length,
      };
    }
    if (payload && typeof payload === 'object') {
      if (Array.isArray(payload.items)) {
        return {
          items: payload.items,
          page: Number(payload.page) || fallbackPage,
          perPage: Number(payload.per_page || payload.perPage) || fallbackPerPage,
          total: payload.total !== undefined ? Number(payload.total) : payload.items.length,
        };
      }
      if (Array.isArray(payload.data)) {
        const meta = payload.meta && typeof payload.meta === 'object' ? payload.meta : {};
        return {
          items: payload.data,
          page: Number(meta.page || payload.page) || fallbackPage,
          perPage: Number(meta.per_page || payload.per_page) || fallbackPerPage,
          total: meta.total !== undefined ? Number(meta.total) : (payload.total !== undefined ? Number(payload.total) : payload.data.length),
        };
      }
    }
    return { items: [], page: fallbackPage, perPage: fallbackPerPage, total: 0 };
  }

  class DataTable {
    /**
     * @param {HTMLElement|string} container
     * @param {object} [config]
     */
    constructor(container, config) {
      this.container = typeof container === 'string' && doc()
        ? doc().querySelector(container)
        : container;

      this.config = Object.assign({
        endpoint: '',
        columns: [],
        filters: {},
        filterDefs: [],
        perPage: 10,
        toolbar: true,
        searchable: true,
        searchParam: 'q',
        searchPlaceholder: 'Tìm kiếm...',
        emptyTitle: 'Chưa có dữ liệu',
        emptyDescription: 'Hiện chưa có bản ghi nào phù hợp.',
        emptyImage: '/assets/images/empty-state.png',
        skeletonRows: 5,
        autoLoad: true,
        parseResponse: null,
        onLoaded: null,
        onError: null,
      }, config || {});

      this.defaultFilters = Object.assign({}, this.config.filters || {});
      this.filters = Object.assign({}, this.config.filters || {});
      this.page = 1;
      this.total = 0;
      this.items = [];
      this.abortController = null;
      this.searchTimer = null;
      this.cleanups = [];
      this.filterControls = {};

      if (this.container) {
        this._buildShell();
        if (this.config.autoLoad !== false && this.config.endpoint) {
          this.load(1);
        }
      }
    }

    _listen(target, type, handler) {
      if (!target) {
        return;
      }
      target.addEventListener(type, handler);
      this.cleanups.push(function () {
        target.removeEventListener(type, handler);
      });
    }

    _buildShell() {
      while (this.container.firstChild) {
        this.container.removeChild(this.container.firstChild);
      }
      this.rootEl = el('div', 'app-dt');

      if (this.config.toolbar !== false && (this.config.searchable || (this.config.filterDefs && this.config.filterDefs.length > 0))) {
        this.toolbarEl = this._buildToolbar();
        this.rootEl.appendChild(this.toolbarEl);
      }

      this.bodyEl = el('div', 'app-dt-body');
      this.footerEl = el('div', 'app-dt-footer');
      this.footerEl.hidden = true;

      this.rootEl.appendChild(this.bodyEl);
      this.rootEl.appendChild(this.footerEl);
      this.container.appendChild(this.rootEl);
    }

    _buildToolbar() {
      const self = this;
      const bar = el('div', 'app-dt-toolbar');
      const controls = el('div', 'app-dt-controls');

      if (this.config.searchable) {
        const searchWrap = el('div', 'app-dt-search');
        searchWrap.appendChild(icon('bi-search app-dt-search-icon'));

        const input = el('input', 'form-control app-dt-search-input');
        input.type = 'search';
        input.placeholder = this.config.searchPlaceholder;
        input.setAttribute('aria-label', this.config.searchPlaceholder);
        input.value = String(this.filters[this.config.searchParam] || '');

        const clearBtn = el('button', 'app-dt-search-clear');
        clearBtn.type = 'button';
        clearBtn.setAttribute('aria-label', 'Xóa từ khóa tìm kiếm');
        clearBtn.appendChild(icon('bi-x-lg'));
        clearBtn.hidden = input.value === '';

        this._listen(input, 'input', function () {
          clearBtn.hidden = input.value === '';
          if (self.searchTimer) {
            global.clearTimeout(self.searchTimer);
          }
          self.searchTimer = global.setTimeout(function () {
            self.setFilter(self.config.searchParam, input.value.trim());
          }, 300);
        });

        this._listen(input, 'keydown', function (event) {
          if (event.key === 'Enter') {
            event.preventDefault();
            if (self.searchTimer) {
              global.clearTimeout(self.searchTimer);
            }
            self.setFilter(self.config.searchParam, input.value.trim());
          }
        });

        this._listen(clearBtn, 'click', function () {
          input.value = '';
          clearBtn.hidden = true;
          if (self.searchTimer) {
            global.clearTimeout(self.searchTimer);
          }
          self.setFilter(self.config.searchParam, '');
          input.focus();
        });

        this.searchInput = input;
        this.searchClearBtn = clearBtn;
        searchWrap.appendChild(input);
        searchWrap.appendChild(clearBtn);
        controls.appendChild(searchWrap);
      }

      (this.config.filterDefs || []).forEach(function (def) {
        if (!def || !def.name) {
          return;
        }
        if (def.type === 'checkbox') {
          const wrap = el('label', 'app-dt-check');
          const box = doc().createElement('input');
          box.type = 'checkbox';
          box.className = 'form-check-input mt-0';
          box.checked = Boolean(self.filters[def.name]);
          self._listen(box, 'change', function () {
            self.setFilter(def.name, box.checked ? (def.checkedValue !== undefined ? def.checkedValue : 1) : '');
          });
          wrap.appendChild(box);
          wrap.appendChild(doc().createTextNode(def.label || def.name));
          self.filterControls[def.name] = { type: 'checkbox', node: box };
          controls.appendChild(wrap);
          return;
        }

        const select = el('select', 'form-select app-dt-select');
        select.setAttribute('aria-label', def.label || def.placeholder || def.name);

        const placeholderOpt = doc().createElement('option');
        placeholderOpt.value = '';
        placeholderOpt.textContent = def.placeholder || def.label || 'Tất cả';
        select.appendChild(placeholderOpt);

        (def.options || []).forEach(function (opt) {
          const option = doc().createElement('option');
          option.value = String(opt.value);
          option.textContent = String(opt.label);
          select.appendChild(option);
        });

        const currentVal = self.filters[def.name];
        select.value = currentVal !== undefined && currentVal !== null ? String(currentVal) : '';

        self._listen(select, 'change', function () {
          self.setFilter(def.name, select.value);
        });

        self.filterControls[def.name] = { type: 'select', node: select };
        controls.appendChild(select);
      });

      const resetBtn = el('button', 'btn-pill-outline app-dt-reset-btn');
      resetBtn.type = 'button';
      resetBtn.appendChild(icon('bi-arrow-counterclockwise'));
      resetBtn.appendChild(doc().createTextNode('Đặt lại'));
      resetBtn.hidden = !this._hasActiveFilters();
      this._listen(resetBtn, 'click', function () {
        self.resetFilters();
      });
      this.resetBtn = resetBtn;

      bar.appendChild(controls);
      bar.appendChild(resetBtn);
      return bar;
    }

    _hasActiveFilters() {
      const keys = Object.keys(this.filters);
      for (let i = 0; i < keys.length; i++) {
        const key = keys[i];
        const val = this.filters[key];
        const defVal = this.defaultFilters[key];
        if (val !== undefined && val !== null && val !== '' && String(val) !== String(defVal === undefined || defVal === null ? '' : defVal)) {
          return true;
        }
      }
      return false;
    }

    _syncToolbarState() {
      if (this.resetBtn) {
        this.resetBtn.hidden = !this._hasActiveFilters();
      }
      if (this.searchInput && this.searchClearBtn) {
        const searchVal = String(this.filters[this.config.searchParam] || '');
        if (doc().activeElement !== this.searchInput) {
          this.searchInput.value = searchVal;
        }
        this.searchClearBtn.hidden = this.searchInput.value === '';
      }
      const self = this;
      Object.keys(this.filterControls).forEach(function (name) {
        const ctrl = self.filterControls[name];
        const val = self.filters[name];
        if (ctrl.type === 'checkbox') {
          ctrl.node.checked = Boolean(val);
        } else {
          ctrl.node.value = val !== undefined && val !== null ? String(val) : '';
        }
      });
    }

    _buildQueryParams(page) {
      const query = Object.assign({}, this.filters, {
        page: page,
        per_page: this.config.perPage,
      });
      Object.keys(query).forEach(function (key) {
        if (query[key] === undefined || query[key] === null || query[key] === '') {
          delete query[key];
        }
      });
      return query;
    }

    _renderLoading() {
      if (!this.bodyEl) {
        return;
      }
      while (this.bodyEl.firstChild) {
        this.bodyEl.removeChild(this.bodyEl.firstChild);
      }
      const wrap = el('div', 'app-state-loading app-dt-skeleton');
      wrap.setAttribute('aria-busy', 'true');
      wrap.setAttribute('aria-live', 'polite');

      const colCount = Math.max(3, (this.config.columns || []).length);
      for (let r = 0; r < this.config.skeletonRows; r++) {
        const row = el('div', 'app-dt-skeleton-row');
        for (let c = 0; c < colCount; c++) {
          const cell = el('div', 'app-shimmer app-dt-skeleton-cell');
          if (c === 0) {
            cell.style.width = '18%';
          } else if (c === colCount - 1) {
            cell.style.width = '14%';
          }
          row.appendChild(cell);
        }
        wrap.appendChild(row);
      }
      this.bodyEl.appendChild(wrap);
      if (this.footerEl) {
        this.footerEl.hidden = true;
      }
    }

    _renderError(message) {
      if (!this.bodyEl) {
        return;
      }
      const self = this;
      while (this.bodyEl.firstChild) {
        this.bodyEl.removeChild(this.bodyEl.firstChild);
      }
      const wrap = el('div', 'app-state-error');
      const box = el('div', 'app-state-error-box');
      box.setAttribute('role', 'alert');

      const msgWrap = el('div', 'd-flex align-items-center gap-2');
      msgWrap.appendChild(icon('bi-exclamation-triangle-fill'));
      msgWrap.appendChild(el('span', '', message || 'Không thể tải dữ liệu. Vui lòng thử lại.'));

      const retryBtn = el('button', 'btn-pill-outline');
      retryBtn.type = 'button';
      retryBtn.appendChild(icon('bi-arrow-clockwise'));
      retryBtn.appendChild(doc().createTextNode('Thử lại'));
      retryBtn.addEventListener('click', function () {
        self.reload();
      });

      box.appendChild(msgWrap);
      box.appendChild(retryBtn);
      wrap.appendChild(box);
      this.bodyEl.appendChild(wrap);

      if (this.footerEl) {
        this.footerEl.hidden = true;
      }
    }

    _renderEmpty() {
      if (!this.bodyEl) {
        return;
      }
      const self = this;
      while (this.bodyEl.firstChild) {
        this.bodyEl.removeChild(this.bodyEl.firstChild);
      }
      const wrap = el('div', 'app-state-empty');

      if (this.config.emptyImage) {
        const img = doc().createElement('img');
        img.src = global.Api && typeof global.Api.url === 'function'
          ? global.Api.url(this.config.emptyImage)
          : this.config.emptyImage;
        img.alt = '';
        wrap.appendChild(img);
      }

      wrap.appendChild(el('h3', '', this.config.emptyTitle));
      wrap.appendChild(el('p', '', this._hasActiveFilters()
        ? 'Không tìm thấy kết quả khớp với bộ lọc hiện tại.'
        : this.config.emptyDescription));

      if (this._hasActiveFilters()) {
        const btn = el('button', 'btn-pill-outline mt-3');
        btn.type = 'button';
        btn.appendChild(icon('bi-x-circle'));
        btn.appendChild(doc().createTextNode('Xóa bộ lọc'));
        btn.addEventListener('click', function () {
          self.resetFilters();
        });
        wrap.appendChild(btn);
      }

      this.bodyEl.appendChild(wrap);
      if (this.footerEl) {
        this.footerEl.hidden = true;
      }
    }

    _renderTable(items) {
      while (this.bodyEl.firstChild) {
        this.bodyEl.removeChild(this.bodyEl.firstChild);
      }
      const wrap = el('div', 'app-table-wrap');
      const table = el('table', 'app-table');
      const thead = doc().createElement('thead');
      const headRow = doc().createElement('tr');

      (this.config.columns || []).forEach(function (col) {
        const th = el('th', col.className || '', col.label || col.key || '');
        if (col.align === 'right' || col.align === 'end') {
          th.classList.add('text-end');
        } else if (col.align === 'center') {
          th.classList.add('text-center');
        }
        headRow.appendChild(th);
      });
      thead.appendChild(headRow);
      table.appendChild(thead);

      const tbody = doc().createElement('tbody');
      const columns = this.config.columns || [];

      items.forEach(function (row) {
        const tr = doc().createElement('tr');
        columns.forEach(function (col) {
          const td = doc().createElement('td');
          if (col.label) {
            td.setAttribute('data-label', col.label);
          }
          if (col.className) {
            td.className = col.className;
          }
          if (col.align === 'right' || col.align === 'end') {
            td.classList.add('text-end');
          } else if (col.align === 'center') {
            td.classList.add('text-center');
          }

          if (typeof col.render === 'function') {
            const rendered = col.render(row, td);
            if (Array.isArray(rendered)) {
              rendered.forEach(function (child) {
                if (child && typeof child.nodeType === 'number') {
                  td.appendChild(child);
                } else if (child !== undefined && child !== null) {
                  td.appendChild(doc().createTextNode(String(child)));
                }
              });
            } else if (rendered && typeof rendered.nodeType === 'number') {
              td.appendChild(rendered);
            } else if (rendered !== undefined && rendered !== null) {
              td.textContent = String(rendered);
            }
          } else {
            const rawVal = col.key ? row[col.key] : undefined;
            if (col.format === 'status') {
              if (global.StatusBadge && typeof global.StatusBadge.createElement === 'function') {
                td.appendChild(global.StatusBadge.createElement(rawVal, col.statusLabel ? col.statusLabel(row) : undefined));
              } else {
                td.textContent = rawVal !== undefined && rawVal !== null && rawVal !== '' ? String(rawVal) : '—';
              }
            } else {
              td.textContent = rawVal !== undefined && rawVal !== null && rawVal !== '' ? String(rawVal) : '—';
            }
          }
          tr.appendChild(td);
        });
        tbody.appendChild(tr);
      });

      table.appendChild(tbody);
      wrap.appendChild(table);
      this.bodyEl.appendChild(wrap);
    }

    _renderPagination(page, perPage, total, itemCount) {
      if (!this.footerEl) {
        return;
      }
      const self = this;
      while (this.footerEl.firstChild) {
        this.footerEl.removeChild(this.footerEl.firstChild);
      }

      if (total <= 0) {
        this.footerEl.hidden = true;
        return;
      }

      const totalPages = Math.max(1, Math.ceil(total / Math.max(1, perPage)));
      const start = ((page - 1) * perPage) + 1;
      const end = Math.min(total, start + itemCount - 1);

      const summary = el('div', 'app-dt-summary tabular-nums', 'Hiển thị ' + start + '–' + end + ' / ' + total + ' mục');
      const pagesWrap = el('nav', 'app-dt-pages');
      pagesWrap.setAttribute('aria-label', 'Phân trang');

      const prevBtn = el('button', 'app-dt-page-btn');
      prevBtn.type = 'button';
      prevBtn.setAttribute('aria-label', 'Trang trước');
      prevBtn.disabled = page <= 1;
      prevBtn.appendChild(icon('bi-chevron-left'));
      prevBtn.addEventListener('click', function () {
        if (page > 1) {
          self.load(page - 1);
        }
      });
      pagesWrap.appendChild(prevBtn);

      buildPageNumbers(page, totalPages).forEach(function (entry) {
        if (entry === '…') {
          pagesWrap.appendChild(el('span', 'app-dt-ellipsis', '…'));
          return;
        }
        const btn = el('button', 'app-dt-page-btn tabular-nums' + (entry === page ? ' is-active' : ''), String(entry));
        btn.type = 'button';
        btn.setAttribute('aria-label', 'Trang ' + entry);
        if (entry === page) {
          btn.setAttribute('aria-current', 'page');
        }
        btn.addEventListener('click', function () {
          if (entry !== page) {
            self.load(entry);
          }
        });
        pagesWrap.appendChild(btn);
      });

      const nextBtn = el('button', 'app-dt-page-btn');
      nextBtn.type = 'button';
      nextBtn.setAttribute('aria-label', 'Trang sau');
      nextBtn.disabled = page >= totalPages;
      nextBtn.appendChild(icon('bi-chevron-right'));
      nextBtn.addEventListener('click', function () {
        if (page < totalPages) {
          self.load(page + 1);
        }
      });
      pagesWrap.appendChild(nextBtn);

      this.footerEl.appendChild(summary);
      this.footerEl.appendChild(pagesWrap);
      this.footerEl.hidden = false;
    }

    /**
     * Fetches and renders the requested page. Aborts any previous in-flight call.
     *
     * @param {number} [page=1]
     */
    async load(page) {
      if (!this.container || !this.config.endpoint) {
        return { items: [], total: 0, page: 1 };
      }

      const targetPage = Math.max(1, Number(page) || 1);
      this.page = targetPage;
      this._syncToolbarState();

      if (this.abortController) {
        this.abortController.abort();
      }
      this.abortController = typeof global.AbortController === 'function' ? new global.AbortController() : null;
      const currentController = this.abortController;

      this._renderLoading();

      const query = this._buildQueryParams(targetPage);
      const res = await global.Api.get(
        this.config.endpoint,
        query,
        currentController ? { signal: currentController.signal } : undefined
      );

      // Ignore aborted or superseded responses.
      if (res.aborted || (currentController && currentController !== this.abortController)) {
        return { items: this.items, total: this.total, page: this.page, aborted: true };
      }
      this.abortController = null;

      if (!res.success) {
        this._renderError(res.message);
        if (typeof this.config.onError === 'function') {
          this.config.onError(res);
        }
        return { items: [], total: 0, page: targetPage, error: res.message };
      }

      const parser = typeof this.config.parseResponse === 'function'
        ? this.config.parseResponse
        : defaultParseResponse;
      const parsed = parser(res, targetPage, this.config.perPage);

      this.items = parsed.items;
      this.total = parsed.total;
      this.page = parsed.page;

      if (parsed.items.length === 0) {
        this._renderEmpty();
      } else {
        this._renderTable(parsed.items);
        this._renderPagination(parsed.page, parsed.perPage, parsed.total, parsed.items.length);
      }

      if (typeof this.config.onLoaded === 'function') {
        this.config.onLoaded(parsed, res);
      }
      return parsed;
    }

    reload() {
      return this.load(this.page);
    }

    /**
     * @param {string} name
     * @param {string|number|boolean|null} value
     */
    setFilter(name, value) {
      if (value === undefined || value === null || value === '' || value === false) {
        delete this.filters[name];
      } else {
        this.filters[name] = value;
      }
      this._syncToolbarState();
      return this.load(1);
    }

    resetFilters() {
      this.filters = Object.assign({}, this.defaultFilters);
      if (this.searchInput) {
        this.searchInput.value = String(this.filters[this.config.searchParam] || '');
      }
      this._syncToolbarState();
      return this.load(1);
    }

    destroy() {
      if (this.searchTimer) {
        global.clearTimeout(this.searchTimer);
        this.searchTimer = null;
      }
      if (this.abortController) {
        this.abortController.abort();
        this.abortController = null;
      }
      this.cleanups.forEach(function (fn) { fn(); });
      this.cleanups = [];
      if (this.container) {
        while (this.container.firstChild) {
          this.container.removeChild(this.container.firstChild);
        }
      }
      this.container = null;
    }
  }

  global.DataTable = DataTable;
})(typeof window !== 'undefined' ? window : globalThis);
