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

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = { parse: parse, serialize: serialize };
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

  ['highlights', 'included', 'excluded', 'important_info', 'not_suitable'].map(function (key) {
    return 'tpmtours3_' + key;
  }).concat('tpm9-stays', 'tpm9-activities').forEach(function (id) {
    var area = document.getElementById(id);
    if (area && area.tagName === 'TEXTAREA') enhance(area);
  });
})();
