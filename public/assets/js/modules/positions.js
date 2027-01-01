/**
 * Internship position screens (M2-05, FR-06, FR-07, FR-26).
 *
 * - List/search screen (#positions-table): the shared DataTable reads
 *   GET /api/positions with the search box and the status/work mode/available
 *   filters. The API decides what each role may see. For an admin,
 *   position-form.js adds the buttons and forms to add, edit and delete.
 * - Detail screen (#position-detail): loads GET /api/positions/{id} and fills
 *   the card without a page reload.
 *
 * Every value from the API is written with textContent or the StatusBadge
 * helper, never innerHTML, so a title or description cannot inject markup.
 */
(function (global) {
  'use strict';

  var doc = global.document;

  var WORK_MODE_LABELS = {
    ONSITE: 'Tại văn phòng',
    REMOTE: 'Từ xa',
    HYBRID: 'Kết hợp',
  };

  function workModeLabel(code) {
    return WORK_MODE_LABELS[String(code || '').toUpperCase()] || (code ? String(code) : '—');
  }

  /** '2027-01-31 00:00:00' -> '31/01/2027 00:00'. Returns '—' for anything unparseable. */
  function formatDateTime(value) {
    if (!value) {
      return '—';
    }
    var match = String(value).match(/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/);
    if (!match) {
      return String(value);
    }
    return match[3] + '/' + match[2] + '/' + match[1] + ' ' + match[4] + ':' + match[5];
  }

  function el(tag, className, text) {
    var node = doc.createElement(tag);
    if (className) {
      node.className = className;
    }
    if (text !== undefined && text !== null && text !== '') {
      node.textContent = String(text);
    }
    return node;
  }

  function detailHref(base, id) {
    var clean = String(base || '').replace(/\/+$/, '');
    return clean + '/' + encodeURIComponent(String(id));
  }

  // ---- List / search screen ------------------------------------------------

  function initList(container) {
    if (!global.DataTable || !global.Api) {
      container.textContent = 'Không tải được bảng dữ liệu. Vui lòng tải lại trang.';
      return;
    }

    var endpoint = container.getAttribute('data-endpoint') || '/api/positions';
    var detailBase = container.getAttribute('data-detail-base') || '/positions';
    var isAdmin = container.getAttribute('data-is-admin') === '1';

    var columns = [
      {
        key: 'title',
        label: 'Vị trí',
        render: function (row) {
          var link = el('a', 'fw-semibold', row.title || ('#' + row.position_id));
          link.href = detailHref(detailBase, row.position_id);
          return link;
        },
      },
      { key: 'company_name', label: 'Công ty' },
      { key: 'semester_name', label: 'Kỳ thực tập' },
      {
        key: 'work_mode',
        label: 'Hình thức',
        render: function (row) {
          return workModeLabel(row.work_mode);
        },
      },
      {
        key: 'capacity',
        label: 'Chỉ tiêu',
        align: 'center',
        render: function (row) {
          var approved = row.approved_count !== undefined && row.approved_count !== null ? row.approved_count : 0;
          var capacity = row.capacity !== undefined && row.capacity !== null ? row.capacity : '—';
          var frag = [el('span', 'tabular-nums', approved + '/' + capacity)];
          if (Number(row.is_full) === 1 || row.is_full === true) {
            frag.push(el('span', 'text-muted ms-1', '(hết chỗ)'));
          }
          return frag;
        },
      },
      {
        key: 'application_deadline',
        label: 'Hạn nộp',
        render: function (row) {
          return formatDateTime(row.application_deadline);
        },
      },
      { key: 'status', label: 'Trạng thái', format: 'status' },
    ];

    var manager = isAdmin && global.PositionManager ? global.PositionManager : null;
    if (manager) {
      columns.push({ label: 'Thao tác', align: 'right', render: manager.actions });
    }

    var filterDefs = [];
    if (isAdmin) {
      filterDefs.push({
        name: 'status',
        label: 'Trạng thái',
        placeholder: 'Mọi trạng thái',
        options: [
          { value: 'DRAFT', label: 'Bản nháp' },
          { value: 'OPEN', label: 'Đang mở' },
          { value: 'CLOSED', label: 'Đã đóng' },
        ],
      });
    }
    filterDefs.push({
      name: 'work_mode',
      label: 'Hình thức',
      placeholder: 'Mọi hình thức',
      options: [
        { value: 'ONSITE', label: 'Tại văn phòng' },
        { value: 'REMOTE', label: 'Từ xa' },
        { value: 'HYBRID', label: 'Kết hợp' },
      ],
    });
    filterDefs.push({
      name: 'available',
      type: 'checkbox',
      label: 'Còn chỗ và chưa hết hạn',
      checkedValue: '1',
    });

    var table = new global.DataTable(container, {
      endpoint: endpoint,
      columns: columns,
      filterDefs: filterDefs,
      searchParam: 'q',
      searchPlaceholder: 'Tìm theo tên vị trí hoặc công ty…',
      perPage: 10,
      emptyTitle: 'Chưa có vị trí nào',
      emptyDescription: isAdmin
        ? 'Chưa có vị trí thực tập nào khớp bộ lọc.'
        : 'Hiện chưa có vị trí thực tập nào đang mở.',
    });
    if (manager) {
      manager.init(endpoint, table);
    }
    return table;
  }

  // ---- Detail screen -------------------------------------------------------

  function addRow(dl, label, valueNode) {
    var dt = el('dt', 'col-5 col-sm-4 col-md-3 text-muted', label);
    var dd = doc.createElement('dd');
    dd.className = 'col-7 col-sm-8 col-md-9';
    if (valueNode && typeof valueNode.nodeType === 'number') {
      dd.appendChild(valueNode);
    } else {
      dd.textContent = valueNode !== undefined && valueNode !== null && valueNode !== '' ? String(valueNode) : '—';
    }
    dl.appendChild(dt);
    dl.appendChild(dd);
  }

  function statusNode(status) {
    if (global.StatusBadge && typeof global.StatusBadge.createElement === 'function') {
      return global.StatusBadge.createElement(status);
    }
    return doc.createTextNode(status ? String(status) : '—');
  }

  function programsNode(programs) {
    if (!Array.isArray(programs) || programs.length === 0) {
      return doc.createTextNode('—');
    }
    var ul = el('ul', 'list-unstyled mb-0');
    programs.forEach(function (p) {
      var code = p.program_code ? p.program_code : '';
      var name = p.program_name ? p.program_name : '';
      var text = code && name ? code + ' — ' + name : (code || name || ('#' + p.program_id));
      ul.appendChild(el('li', null, text));
    });
    return ul;
  }

  function paragraphNode(text) {
    if (!text) {
      return doc.createTextNode('—');
    }
    var wrap = el('div', 'text-prewrap');
    wrap.style.whiteSpace = 'pre-wrap';
    wrap.textContent = String(text);
    return wrap;
  }

  function renderDetail(container, p) {
    while (container.firstChild) {
      container.removeChild(container.firstChild);
    }

    var head = el('div', 'd-flex align-items-center flex-wrap gap-2 mb-3');
    head.appendChild(el('h2', 'h4 mb-0', p.title || ('Vị trí #' + p.position_id)));
    head.appendChild(statusNode(p.status));
    if (Number(p.is_full) === 1 || p.is_full === true) {
      head.appendChild(statusNode('FULL'));
    }
    container.appendChild(head);

    var dl = el('dl', 'row mb-0');
    addRow(dl, 'Công ty', p.company_name);
    addRow(dl, 'Kỳ thực tập', p.semester_name);
    addRow(dl, 'Hình thức', workModeLabel(p.work_mode));
    addRow(dl, 'Nơi làm việc', p.work_location);
    var approved = p.approved_count !== undefined && p.approved_count !== null ? p.approved_count : 0;
    addRow(dl, 'Chỉ tiêu', approved + '/' + (p.capacity !== undefined && p.capacity !== null ? p.capacity : '—'));
    addRow(dl, 'Hạn nộp hồ sơ', formatDateTime(p.application_deadline));
    addRow(dl, 'Ngành nhận', programsNode(p.programs));
    addRow(dl, 'Mô tả', paragraphNode(p.description));
    addRow(dl, 'Yêu cầu', paragraphNode(p.requirements));
    container.appendChild(dl);
  }

  function messageNode(container, text) {
    while (container.firstChild) {
      container.removeChild(container.firstChild);
    }
    container.appendChild(el('p', 'text-muted mb-0', text));
  }

  function initDetail(container) {
    if (!global.Api || typeof global.Api.get !== 'function') {
      messageNode(container, 'Không tải được dữ liệu. Vui lòng tải lại trang.');
      return;
    }
    var endpoint = container.getAttribute('data-endpoint');
    if (!endpoint) {
      return;
    }

    global.Api.get(endpoint).then(function (res) {
      if (res && res.success && res.data) {
        renderDetail(container, res.data);
        return;
      }
      if (res && res.status === 404) {
        messageNode(container, 'Không tìm thấy vị trí thực tập này.');
      } else if (res && res.status === 403) {
        messageNode(container, 'Bạn không có quyền xem vị trí này.');
      } else {
        messageNode(container, (res && res.message) || 'Không tải được dữ liệu vị trí.');
      }
    });
  }

  function ready(fn) {
    if (doc.readyState === 'loading') {
      doc.addEventListener('DOMContentLoaded', fn);
    } else {
      fn();
    }
  }

  ready(function () {
    var list = doc.getElementById('positions-table');
    if (list) {
      initList(list);
    }
    var detail = doc.getElementById('position-detail');
    if (detail) {
      initDetail(detail);
    }
  });
})(typeof window !== 'undefined' ? window : globalThis);
