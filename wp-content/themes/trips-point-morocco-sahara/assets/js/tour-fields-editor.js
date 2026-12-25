/**
 * Tour editor: the "one per line" text boxes become rows you can add, move and remove.
 * Each text box stays in the form and holds the value, so saving is unchanged.
 */
(function () {
  'use strict';

  function parse(text, priced) {
    return String(text).split(/\r?\n/).map(function (line) { return line.trim(); }).filter(Boolean).map(function (line) {
      var cut = priced ? line.indexOf('|') : -1;
      return cut < 0 ? [line] : [line.slice(0, cut).trim(), line.slice(cut + 1).trim()];
    });
  }

  function serialize(rows, priced) {
    return rows.map(function (row) {
      var name = String(row[0] || '').replace(/[\r\n]+/g, ' ').trim();
      if (!priced) return name;
      name = name.replace(/\|/g, '/');
      var price = String(row[1] || '').trim();
      return name && price ? name + ' | ' + price : name;
    }).filter(Boolean).join('\n');
  }

  function escapeText(text) {
    return text.replace(/\u00a0/g, ' ').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
  }

  // Only bold, italic and safe links survive; everything else keeps just its text.
  function clean(node) {
    return [].map.call(node.childNodes, function (child) {
      if (child.nodeType === 3) return escapeText(child.nodeValue);
      if (child.nodeName === 'BR') return ' ';
      if (child.nodeType !== 1 || /^(SCRIPT|STYLE)$/.test(child.nodeName)) return '';
      var inner = clean(child);
      if (!inner.trim()) return inner;
      if (/^(B|STRONG)$/.test(child.nodeName)) return '<strong>' + inner + '</strong>';
      if (/^(I|EM)$/.test(child.nodeName)) return '<em>' + inner + '</em>';
      var href = child.nodeName === 'A' ? (child.getAttribute('href') || '') : '';
      if (/^(https?:|mailto:|tel:|\/|#)/i.test(href)) return '<a href="' + escapeText(href).replace(/"/g, '&quot;') + '">' + inner + '</a>';
      return inner;
    }).join('');
  }

  var DATE = /^\d{4}-\d{2}-\d{2}$/;

  // Blocked date lines: "2027-01-05" or "2027-01-05..2027-01-09". Null when any line is something else.
  function parseDates(text) {
    var rows = [];
    var ok = String(text).split(/\r?\n/).every(function (line) {
      line = line.trim();
      if (!line) return true;
      var parts = line.split('..').map(function (part) { return part.trim(); });
      if (parts.length > 2 || !parts.every(function (part) { return DATE.test(part); })) return false;
      rows.push(parts);
      return true;
    });
    return ok ? rows : null;
  }

  function serializeDates(rows) {
    return rows.map(function (row) {
      var from = row[0] || row[1] || '';
      var to = row[1] || '';
      if (!to || to === from) return from;
      return from < to ? from + '..' + to : to + '..' + from;
    }).filter(Boolean).join('\n');
  }

  // Group price rows ([from, to, price] as typed) → the columns that will be saved, and what is wrong.
  function priceCheck(rows) {
    var columns = [];
    var notes = [];
    rows.forEach(function (row) {
      var min = parseInt(row[0], 10) || 0;
      var max = parseInt(row[1], 10) || 0;
      var price = parseFloat(row[2]) || 0;
      if (min >= 1 && price > 0) columns.push({ min: min, max: Math.max(min, max), price: price });
      else if (row.join('') !== '') notes.push('A group without both “From” and a price is not saved.');
    });
    columns.sort(function (a, b) { return a.min - b.min; });
    var covered = columns.length ? columns[0].max : 0;
    columns.slice(1).forEach(function (column) {
      if (column.min <= covered) notes.push('Two groups include ' + column.min + ' adults.');
      else if (column.min > covered + 1) notes.push('No group price for ' + (covered + 1) + (column.min > covered + 2 ? '–' + (column.min - 1) : '') + ' adults.');
      covered = Math.max(covered, column.max);
    });
    return { columns: columns, notes: notes };
  }

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = { parse: parse, serialize: serialize, parseDates: parseDates, serializeDates: serializeDates, priceCheck: priceCheck };
    return;
  }

  function el(tag, cls, text) {
    var node = document.createElement(tag);
    if (cls) node.className = cls;
    if (text) node.textContent = text;
    return node;
  }

  function richBox(html, what) {
    var box = el('div', 'tpm9-rows__rich');
    box.contentEditable = 'true';
    box.setAttribute('role', 'textbox');
    box.setAttribute('aria-label', what);
    // DOMParser never runs anything in the stored text.
    box.innerHTML = clean(new DOMParser().parseFromString(html || '', 'text/html').body);
    var plain = function (event, data) {
      event.preventDefault();
      if (data) document.execCommand('insertText', false, data.getData('text/plain').replace(/\s+/g, ' '));
    };
    box.addEventListener('paste', function (event) { plain(event, event.clipboardData); });
    box.addEventListener('drop', function (event) { plain(event); });
    return box;
  }

  function addLink(box) {
    var selection = window.getSelection();
    if (!selection.rangeCount || !box.contains(selection.anchorNode)) return;
    var range = selection.getRangeAt(0).cloneRange();
    // shortcut: the browser's own prompt for the address; a custom popover if editors need more.
    var url = window.prompt('Link address (leave empty to remove the link)', 'https://');
    if (url === null) return;
    box.focus();
    selection.removeAllRanges();
    selection.addRange(range);
    url = url.trim();
    if (!url || url === 'https://') document.execCommand('unlink');
    else if (range.collapsed) window.alert('Select the words to turn into a link first.');
    else document.execCommand('createLink', false, url);
    box.dispatchEvent(new Event('input', { bubbles: true }));
  }

  var FIELD = 'input, .tpm9-rows__rich';

  function enhance(area) {
    var stay = area.id === 'tpm9-stays';
    var priced = stay || area.id === 'tpm9-activities';
    var label = document.querySelector('label[for="' + area.id + '"]');
    var name = label ? label.textContent.split('—')[0].trim() : area.name;
    var box = el('div', 'tpm9-rows');
    var list = el('ol', 'tpm9-rows__list');
    var add = el('button', 'button tpm9-rows__add', stay ? 'Add stay' : priced ? 'Add extra' : 'Add item');
    add.type = 'button';

    function write() {
      area.value = serialize([].map.call(list.children, function (item) {
        return [].map.call(item.querySelectorAll('input, .tpm9-rows__rich'), function (field) {
          return field.tagName === 'INPUT' ? field.value : clean(field);
        });
      }), priced);
      area.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function button(icon, what, action) {
      var b = el('button', 'button-link tpm9-rows__btn');
      b.type = 'button';
      b.setAttribute('aria-label', what);
      b.title = what;
      var span = el('span', 'dashicons dashicons-' + icon);
      span.setAttribute('aria-hidden', 'true');
      b.appendChild(span);
      b.addEventListener('click', action);
      return b;
    }

    function row(values) {
      var item = el('li', 'tpm9-rows__row' + (priced ? ' is-priced' : ''));
      if (priced) {
        var text = el('input');
        text.type = 'text';
        text.value = values[0] || '';
        text.setAttribute('aria-label', stay ? 'Hotel, riad or camp' : 'Extra name');
        text.placeholder = stay ? 'Riad Dades' : 'Quad biking';
        item.appendChild(text);
        var price = el('input');
        price.type = 'text';
        price.inputMode = 'decimal';
        price.value = values[1] || '';
        price.placeholder = stay ? 'Included' : 'Price';
        price.setAttribute('aria-label', 'Price per person');
        item.appendChild(price);
      } else {
        var rich = richBox(values[0], name);
        item.appendChild(rich);
        var format = function (icon, what, action) {
          var b = button(icon, what, function () { rich.focus(); action(); write(); });
          // Keep the selected words selected while the button is pressed.
          b.addEventListener('mousedown', function (event) { event.preventDefault(); });
          item.appendChild(b);
        };
        format('editor-bold', 'Bold', function () { document.execCommand('bold'); });
        format('editor-italic', 'Italic', function () { document.execCommand('italic'); });
        format('admin-links', 'Link', function () { addLink(rich); });
      }
      item.addEventListener('input', write);
      // Enter adds the next row instead of saving the whole tour.
      item.addEventListener('keydown', function (event) {
        if (event.key !== 'Enter' || !event.target.matches('input, .tpm9-rows__rich')) return;
        event.preventDefault();
        var next = row([]);
        item.after(next);
        next.querySelector(FIELD).focus();
      });
      item.append(
        button('arrow-up-alt2', 'Move up', function () {
          if (item.previousElementSibling) list.insertBefore(item, item.previousElementSibling);
          write();
          this.focus();
        }),
        button('arrow-down-alt2', 'Move down', function () {
          if (item.nextElementSibling) list.insertBefore(item.nextElementSibling, item);
          write();
          this.focus();
        }),
        button('trash', 'Remove', function () {
          var other = item.nextElementSibling || item.previousElementSibling;
          item.remove();
          write();
          (other ? other.querySelector(FIELD) : add).focus();
        })
      );
      return item;
    }

    parse(area.value, priced).forEach(function (values) { list.appendChild(row(values)); });
    add.addEventListener('click', function () {
      var item = row([]);
      list.appendChild(item);
      item.querySelector(FIELD).focus();
    });
    box.append(list, add);
    area.hidden = true;
    area.after(box);
    // The label now points at rows, so a click on it goes to the first one.
    if (label) label.addEventListener('click', function () { (list.querySelector(FIELD) || add).focus(); });
  }

  function dates(area) {
    var rows = parseDates(area.value);
    // A line in another form stays in the plain box, so nothing is lost.
    if (!rows) return;
    var box = el('div', 'tpm9-rows');
    var list = el('ol', 'tpm9-rows__list');
    var add = el('button', 'button tpm9-rows__add', 'Add blocked date');
    add.type = 'button';
    function write() {
      area.value = serializeDates([].map.call(list.children, function (item) {
        return [].map.call(item.querySelectorAll('input'), function (input) { return input.value; });
      }));
      area.dispatchEvent(new Event('change', { bubbles: true }));
    }
    function row(values) {
      var item = el('li', 'tpm9-rows__row is-date');
      ['From', 'To (optional)'].forEach(function (what, i) {
        var label = el('label', '', what);
        var input = el('input');
        input.type = 'date';
        input.value = values[i] || '';
        label.appendChild(input);
        item.appendChild(label);
      });
      var remove = el('button', 'button-link tpm9-rows__btn');
      remove.type = 'button';
      remove.setAttribute('aria-label', 'Remove date');
      var icon = el('span', 'dashicons dashicons-trash');
      icon.setAttribute('aria-hidden', 'true');
      remove.appendChild(icon);
      remove.addEventListener('click', function () { item.remove(); write(); add.focus(); });
      item.appendChild(remove);
      item.addEventListener('input', write);
      item.addEventListener('change', function (event) { event.stopPropagation(); write(); });
      return item;
    }
    rows.forEach(function (values) { list.appendChild(row(values)); });
    add.addEventListener('click', function () {
      var item = row([]);
      list.appendChild(item);
      item.querySelector('input').focus();
    });
    box.append(list, add);
    area.hidden = true;
    area.after(box);
  }

  // Private tour prices: only the groups in use, with a preview of the price table.
  function prices(table) {
    var body = table.tBodies[0];
    var currency = (table.querySelector('thead th:last-child').textContent.match(/\(([^)]*)\)/) || [])[1] || '';
    var preview = el('div', 'tpm9-prices__preview');
    var notes = el('ul', 'tpm9-prices__notes');
    notes.setAttribute('role', 'status');
    var add = el('button', 'button tpm9-rows__add', 'Add group size');
    add.type = 'button';
    function values(row) {
      return [].map.call(row.querySelectorAll('input'), function (input) { return input.value.trim(); });
    }
    function refresh() {
      var result = priceCheck([].map.call(body.rows, values));
      preview.replaceChildren();
      result.columns.forEach(function (column) {
        var card = el('div', 'tpm9-prices__card');
        var people = column.max > column.min ? column.min + '–' + column.max : String(column.min);
        card.append(el('span', '', people + (column.max === 1 ? ' adult' : ' adults')), el('strong', '', column.price + ' ' + currency), el('small', '', 'per adult'));
        preview.appendChild(card);
      });
      notes.replaceChildren.apply(notes, result.notes.map(function (note) { return el('li', '', note); }));
      add.disabled = !body.querySelector('tr[hidden]');
    }
    [].forEach.call(body.rows, function (row) {
      row.hidden = values(row).join('') === '';
      var cell = row.insertCell();
      var remove = el('button', 'button-link tpm9-rows__btn');
      remove.type = 'button';
      remove.setAttribute('aria-label', 'Remove group size');
      var icon = el('span', 'dashicons dashicons-trash');
      icon.setAttribute('aria-hidden', 'true');
      remove.appendChild(icon);
      remove.addEventListener('click', function () {
        row.querySelectorAll('input').forEach(function (input) { input.value = ''; });
        row.hidden = true;
        refresh();
        add.focus();
      });
      cell.appendChild(remove);
    });
    table.tHead.rows[0].appendChild(el('th', 'tpm9-prices__remove'));
    add.addEventListener('click', function () {
      var row = body.querySelector('tr[hidden]');
      if (!row) return;
      var columns = priceCheck([].map.call(body.rows, values)).columns;
      body.appendChild(row);
      row.hidden = false;
      var inputs = row.querySelectorAll('input');
      // Start after the biggest group so far.
      inputs[0].value = columns.length ? Math.max.apply(null, columns.map(function (c) { return c.max; })) + 1 : 1;
      refresh();
      inputs[2].focus();
    });
    table.addEventListener('input', refresh);
    table.after(add, notes, preview);
    refresh();
  }

  document.querySelectorAll('#tpm9-group-prices table.tpm9-group-prices').forEach(prices);

  // Timeline steps and reviews: each one folds to a single line you can scan.
  function card(item, position, summarise, closed) {
    if (item.dataset.tpm9Card) return;
    item.dataset.tpm9Card = '1';
    item.classList.add('tpm9-card');
    var head = el('button', 'tpm9-card__head');
    head.type = 'button';
    function refresh() { head.textContent = summarise(item); }
    function set(shut) {
      item.classList.toggle('is-closed', shut);
      head.setAttribute('aria-expanded', String(!shut));
    }
    head.addEventListener('click', function () { set(!item.classList.contains('is-closed')); });
    item.addEventListener('input', refresh);
    item.addEventListener('change', refresh);
    item.addEventListener('tpm9:fold', function (event) { set(event.detail); });
    position(head);
    refresh();
    set(closed);
  }

  function cards(list, selector, position, summarise) {
    if (!list) return;
    list.querySelectorAll(selector).forEach(function (item) { card(item, position(item), summarise, true); });
    // Rows added later open, ready to type in.
    new MutationObserver(function () {
      list.querySelectorAll(selector).forEach(function (item) { card(item, position(item), summarise, false); });
    }).observe(list, { childList: true });
    var all = el('button', 'button-link tpm9-card__all', 'Open or close all');
    all.type = 'button';
    all.addEventListener('click', function () {
      var shut = !!list.querySelector(selector + ':not(.is-closed)');
      list.querySelectorAll(selector).forEach(function (item) { item.dispatchEvent(new CustomEvent('tpm9:fold', { detail: shut })); });
    });
    list.before(all);
  }

  function value(item, selector) {
    var field = item.querySelector(selector);
    return field ? field.value.trim() : '';
  }

  // Bold, italic and link buttons for one formatted box.
  function formatButtons(box, write) {
    return [['editor-bold', 'Bold', 'bold'], ['editor-italic', 'Italic', 'italic'], ['admin-links', 'Link', '']].map(function (tool) {
      var b = el('button', 'button-link tpm9-rows__btn');
      b.type = 'button';
      b.setAttribute('aria-label', tool[1]);
      b.title = tool[1];
      var icon = el('span', 'dashicons dashicons-' + tool[0]);
      icon.setAttribute('aria-hidden', 'true');
      b.appendChild(icon);
      b.addEventListener('mousedown', function (event) { event.preventDefault(); });
      b.addEventListener('click', function (event) {
        event.preventDefault();
        box.focus();
        if (tool[2]) document.execCommand(tool[2]); else addLink(box);
        write();
      });
      return b;
    });
  }

  // A timeline step's Details: the hidden input still holds what is saved.
  function detailBox(item) {
    var input = item.querySelector('input[name="tpm9_timeline_detail[]"]');
    if (!input || item.querySelector('.tpm9-detail')) return;
    var wrap = el('div', 'tpm9-detail');
    var box = richBox(input.value, 'Details');
    box.dataset.placeholder = input.placeholder;
    function write() {
      input.value = clean(box).trim();
      input.dispatchEvent(new Event('change', { bubbles: true }));
    }
    box.addEventListener('input', write);
    box.addEventListener('keydown', function (event) { if (event.key === 'Enter') event.preventDefault(); });
    var bar = el('div', 'tpm9-detail__bar');
    bar.append(el('span', '', 'Details'));
    formatButtons(box, write).forEach(function (b) { bar.appendChild(b); });
    wrap.append(bar, box);
    // The old one-line field's label goes; its input stays in the form.
    var label = input.closest('label');
    label.hidden = true;
    label.after(wrap);
  }

  var timeline = document.querySelector('[data-tpm9-timeline] [data-tl-list]');
  cards(timeline, '[data-tl-row]', function (item) {
    detailBox(item);
    return function (head) { item.prepend(head); };
  }, function (item) {
    var type = item.querySelector('select[name="tpm9_timeline_type[]"]');
    var day = value(item, 'input[name="tpm9_timeline_day[]"]');
    var title = value(item, 'input[name="tpm9_timeline_title[]"]') || type.options[type.selectedIndex].text;
    var links = item.querySelectorAll('[data-tl-link]').length;
    return [day ? 'Day ' + day : '', title, value(item, 'input[name="tpm9_timeline_duration[]"]'), links ? links + (links > 1 ? ' links' : ' link') : ''].filter(Boolean).join(' · ');
  });

  function stars(item) {
    var select = item.querySelector('select[name$="[rating]"]');
    if (!select || item.querySelector('.tpm9-stars')) return;
    var row = el('span', 'tpm9-stars');
    row.setAttribute('role', 'group');
    row.setAttribute('aria-label', 'Rating');
    function paint() {
      [].forEach.call(row.children, function (star, i) {
        star.textContent = i < +select.value ? '\u2605' : '\u2606';
        star.setAttribute('aria-pressed', String(i + 1 === +select.value));
      });
    }
    [1, 2, 3, 4, 5].forEach(function (n) {
      var star = el('button', 'tpm9-stars__star');
      star.type = 'button';
      star.setAttribute('aria-label', n + (n > 1 ? ' stars' : ' star'));
      star.addEventListener('click', function (event) {
        // Inside the field's label: stop the click from being passed on to the list.
        event.preventDefault();
        select.value = String(n);
        paint();
        select.dispatchEvent(new Event('change', { bubbles: true }));
      });
      row.appendChild(star);
    });
    paint();
    select.hidden = true;
    select.after(row);
  }

  var reviews = document.querySelector('[data-review-list]');
  cards(reviews, '[data-review-slot]', function (item) {
    stars(item);
    return function (head) { item.querySelector('legend').replaceChildren(head); };
  }, function (item) {
    var name = value(item, 'input[name$="[name]"]');
    var rating = +value(item, 'select[name$="[rating]"]');
    var shown = item.querySelector('input[type="checkbox"]').checked;
    return name ? name + ' · ' + '\u2605'.repeat(rating) + ' · ' + (shown ? 'published' : 'hidden') : 'Empty review';
  });

  var blocked = document.getElementById('tpmtours3_blocked_dates');
  if (blocked) dates(blocked);

  ['highlights', 'included', 'excluded', 'important_info', 'not_suitable'].map(function (key) {
    return 'tpmtours3_' + key;
  }).concat('tpm9-stays', 'tpm9-activities').forEach(function (id) {
    var area = document.getElementById(id);
    if (area && area.tagName === 'TEXTAREA') enhance(area);
  });
})();
