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

  function enhance(area) {
    var priced = area.id === 'tpm9-activities';
    var label = document.querySelector('label[for="' + area.id + '"]');
    var name = label ? label.textContent.split('—')[0].trim() : area.name;
    var box = el('div', 'tpm9-rows');
    var list = el('ol', 'tpm9-rows__list');
    var add = el('button', 'button tpm9-rows__add', priced ? 'Add activity' : 'Add item');
    add.type = 'button';

    function write() {
      area.value = serialize([].map.call(list.children, function (item) {
        return [].map.call(item.querySelectorAll('input'), function (input) { return input.value; });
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
      var text = el('input');
      text.type = 'text';
      text.value = values[0] || '';
      text.setAttribute('aria-label', priced ? 'Activity name' : name);
      if (priced) text.placeholder = 'Quad biking';
      item.appendChild(text);
      if (priced) {
        var price = el('input');
        price.type = 'text';
        price.inputMode = 'decimal';
        price.value = values[1] || '';
        price.placeholder = 'Price';
        price.setAttribute('aria-label', 'Price per person');
        item.appendChild(price);
      }
      item.addEventListener('input', write);
      // Enter adds the next row instead of saving the whole tour.
      item.addEventListener('keydown', function (event) {
        if (event.key !== 'Enter' || event.target.tagName !== 'INPUT') return;
        event.preventDefault();
        var next = row([]);
        item.after(next);
        next.querySelector('input').focus();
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
          (other ? other.querySelector('input') : add).focus();
        })
      );
      return item;
    }

    parse(area.value, priced).forEach(function (values) { list.appendChild(row(values)); });
    add.addEventListener('click', function () {
      var item = row([]);
      list.appendChild(item);
      item.querySelector('input').focus();
    });
    box.append(list, add);
    area.hidden = true;
    area.after(box);
    // The label now points at rows, so a click on it goes to the first one.
    if (label) label.addEventListener('click', function () { (list.querySelector('input') || add).focus(); });
  }

  ['highlights', 'included', 'excluded', 'important_info', 'not_suitable'].map(function (key) {
    return 'tpmtours3_' + key;
  }).concat('tpm9-activities').forEach(function (id) {
    var area = document.getElementById(id);
    if (area && area.tagName === 'TEXTAREA') enhance(area);
  });
})();
