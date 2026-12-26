/* Canvas: makes the marked parts of a tour or page editable. Server side: inc/canvas*.php. */
(function () {
  "use strict";
  const cfg = window.tpm9Canvas;
  if (!cfg) return;
  const t = cfg.text;
  const q = (s, r = document) => r.querySelector(s);
  const qa = (s, r = document) => Array.from(r.querySelectorAll(s));
  const el = (tag, props = {}, ...kids) => {
    const node = Object.assign(document.createElement(tag), props);
    node.append(...kids);
    return node;
  };
  const plain = (node) => node.textContent.replace(/\s+/g, " ").trim();
  const wasOpen = new WeakSet();
  function html(node) {
    if (!plain(node) && !q("img", node)) return "";
    if (!page || !q("details", node)) return node.innerHTML.trim();
    // Questions written in the text itself: leave out empty ones, and that they are open for editing.
    const copy = node.cloneNode(true);
    const shown = qa("details", node);
    qa("details", copy).forEach((item, i) => {
      if (!plain(item)) item.remove();
      else item.toggleAttribute("open", wasOpen.has(shown[i]));
    });
    return copy.innerHTML.trim();
  }
  document.documentElement.classList.add("tpm9-canvas");
  document.execCommand("defaultParagraphSeparator", false, "p");
  document.execCommand("styleWithCSS", false, false);

  /* Editable parts ------------------------------------------------------ */

  /** kind: "plain" one line of text, "rich" one line with bold, italic and links, "body" paragraphs. */
  function editable(node, kind, label) {
    if (!node) return;
    if (!plain(node) && !q("img", node)) node.textContent = "";
    node.contentEditable = "true";
    node.dataset.tpm9Edit = kind;
    node.dataset.tpm9Hint = label || t.write;
    node.setAttribute("role", "textbox");
    node.setAttribute("aria-label", label || t.write);
  }

  function setupItem(item, key) {
    if (key === "timeline") {
      item.tpm9Step = JSON.parse(q("[data-tpm9-step]", item).dataset.tpm9Step);
      editable(q('[data-tpm9-part="title"]', item), "plain");
      editable(q('[data-tpm9-part="detail"]', item), "rich", t.detail);
      editable(q('[data-tpm9-part="duration"]', item), "plain", t.duration);
    } else if (key === "faq") {
      item.removeAttribute("name");
      item.open = true;
      editable(q("summary > span", item), "plain");
      editable(q(".tp-accordion__body", item), "body");
    } else {
      editable(q(":scope > span", item) || item, "rich");
    }
  }

  /** Questions stay open while editing; this also stops the page's own scripts closing the others. */
  const held = new WeakSet();
  function holdOpen(node) {
    held.add(node);
    node.addEventListener("toggle", (e) => {
      e.stopImmediatePropagation();
      if (!e.target.open) e.target.open = true;
    }, true);
    node.addEventListener("click", (e) => e.target.closest("summary") && e.preventDefault());
  }

  /** A question written in the text itself, not a block of its own. */
  function holdText(item) {
    if (item.open) wasOpen.add(item);
    item.open = true;
    holdOpen(item);
  }

  const lists = {};
  qa("[data-tpm9-list]").forEach((list) => {
    const key = list.dataset.tpm9List;
    lists[key] = list;
    if (key === "faq") holdOpen(list);
    Array.from(list.children).forEach((item) => setupItem(item, key));
  });
  const page = cfg.page;

  // Sections of a page: a marker stands before each one, and one after the last.
  const sectionEnd = q("template[data-tpm9-end]");
  const isMarker = (node) => node.nodeName === "TEMPLATE" && (node.dataset.tpm9Section !== undefined || node === sectionEnd);
  const markers = qa("template[data-tpm9-section]");
  let rows = markers.map((marker) => {
    const nodes = [];
    for (let node = marker.nextSibling; node && !isMarker(node); node = node.nextSibling) nodes.push(node);
    const look = JSON.parse(marker.dataset.tpm9Look);
    return { entry: { n: Number(marker.dataset.tpm9Section) }, copy: marker.dataset.tpm9Copy !== undefined, nodes, look, saved: look };
  });
  // Some layouts (Accommodation) spread the sections over the page; there they cannot be moved.
  const canArrange = !!sectionEnd && markers.every((marker) => marker.parentNode === sectionEnd.parentNode);
  if (!canArrange) rows = [];
  markers.forEach((marker) => marker.remove());
  /** The row's visible box. A live section's wrapper has none on the homepage, so there it is the section inside. */
  const rowElement = (row) => {
    const node = row.nodes.find((x) => x.nodeType === 1 && !x.matches("style, script, link"));
    return node?.isConnected && getComputedStyle(node).display === "contents" ? node.firstElementChild : node;
  };

  const title = q(".tpm92-title, .tp-page-header__title");
  editable(title, "plain");
  const texts = qa("[data-tpm9-text]");
  texts.forEach((node) => editable(node, node.dataset.tpm9Rich === undefined ? "plain" : "rich", node.dataset.tpm9Label));
  // Headings on tour lists that are theme settings, shared by all of them.
  Object.entries(cfg.marks || {}).forEach(([selector, [setting, link]]) => {
    const node = q(selector);
    if (!node) return;
    node.dataset.tpm9Setting = setting;
    if (link) node.dataset.tpm9Link = link;
    node.title = cfg.shared;
  });
  const blocks = [];
  const settings = [];
  const linked = [];
  const images = [];
  /** Makes everything marked inside a node editable. raw: the saved HTML by key; a copied section has none and keeps its text. */
  function setup(root, raw) {
    const find = (s) => (root.matches?.(s) ? [root] : []).concat(qa(s, root));
    find("[data-tpm9-block]").forEach((node) => {
      // On a page, edit the saved HTML: what is shown has extras such as automatic links.
      if (raw) node.innerHTML = raw[node.dataset.tpm9Block];
      if (!plain(node) && q("svg, iframe, video, input", node)) return;
      blocks.push(node);
      editable(node, node.dataset.tpm9Block === "all" || node.dataset.tpm9Kind === "body" ? "body" : "rich");
      const question = page && node.closest("details");
      if (question && !held.has(question)) {
        question.removeAttribute("name");
        question.open = true;
        holdOpen(question);
      }
      if (page && node.dataset.tpm9Kind === "body") qa("details", node).forEach(holdText);
    });
    find("[data-tpm9-setting]").forEach((node) => {
      settings.push(node);
      editable(node, "plain");
    });
    find(".tp-ourstory__rows").forEach((list) => (list.tpm9Flip = !!list.firstElementChild?.matches(".tp-ourstory__row--flip")));
    linked.push(...find("a[data-tpm9-link]"));
    const photos = page?.images ? find("img[data-tpm9-image]") : [];
    images.push(...photos);
    return photos;
  }
  setup(document, page?.raw);
  let cover = page ? page.cover : cfg.cover;

  function readItem(item, key) {
    const part = (name) => q(`[data-tpm9-part="${name}"]`, item);
    if (key === "timeline") {
      return { ...item.tpm9Step, title: plain(part("title")), detail: html(part("detail")), duration: plain(part("duration")) };
    }
    if (key === "faq") {
      return { title: plain(q("summary > span", item)), body: html(q(".tp-accordion__body", item)) };
    }
    return html(q(":scope > span", item) || item);
  }

  let price = structuredClone(cfg.price);
  let photos = cfg.photos;
  let style = cfg.style ? { scope: cfg.style.scope, ...structuredClone(cfg.style.current) } : { sections: {}, order: [] };

  // The header and footer, or null when this person may not change them.
  const site = cfg.site && { ...cfg.site.values };
  const ts = cfg.site?.text;
  const siteTexts = site ? qa("[data-tpm9-site]") : [];
  siteTexts.forEach((node) => {
    const key = node.dataset.tpm9Site;
    editable(node, key === "mde_footer_about" ? "body" : "plain", cfg.site.labels[key]);
  });

  /** Everything on the page, by part, so only edited parts are sent. */
  function read() {
    const parts = { price, photos, style, cover };
    if (title) parts.title = plain(title);
    texts.forEach((node) => (parts["text." + node.dataset.tpm9Text] = node.dataset.tpm9Edit === "rich" ? html(node) : plain(node)));
    const here = (node) => node.isConnected; // Not in a section that was removed.
    if (canArrange) parts.sections = rows.map((row) => (JSON.stringify(row.look) === JSON.stringify(row.saved) ? row.entry : { ...row.entry, look: row.look }));
    blocks.filter(here).forEach((node) => (parts["blocks." + node.dataset.tpm9Block] = html(node)));
    settings.filter(here).forEach((node) => (parts["settings." + node.dataset.tpm9Setting] = plain(node)));
    linked.filter(here).forEach((node) => (parts["links." + node.dataset.tpm9Link] = node.getAttribute("href")));
    images.filter(here).forEach((node) => (parts["images." + node.dataset.tpm9Image] = Number(node.dataset.tpm9Photo || 0)));
    qa("[data-tpm9-item]").forEach((node) => {
      const [list, n] = node.dataset.tpm9Item.split(":");
      const id = node.dataset.tpm9Added;
      (parts["items." + list] = parts["items." + list] || []).push(id ? { copy: Number(n), id } : { n: Number(n) });
    });
    Object.keys(site || {}).forEach((key) => (parts["site." + key] = site[key]));
    siteTexts.forEach((node) => (parts["site." + node.dataset.tpm9Site] = node.dataset.tpm9Edit === "body" ? html(node) : plain(node)));
    Object.keys(lists).forEach((key) => {
      parts["lists." + key] = Array.from(lists[key].children).map((item) => readItem(item, key));
    });
    return parts;
  }
  const original = {};
  Object.entries(read()).forEach(([key, value]) => (original[key] = JSON.stringify(value)));

  function changes() {
    const out = {};
    Object.entries(read()).forEach(([key, value]) => {
      if (JSON.stringify(value) === original[key]) return;
      const [group, name] = key.split(".");
      if (name === undefined) out[group] = value;
      else (out[group] = out[group] || {})[name] = value;
    });
    return out;
  }
  const isDirty = () => Object.keys(changes()).length > 0;

  /* Bar ----------------------------------------------------------------- */

  const button = (label, run, className = "") => {
    const b = el("button", { type: "button", textContent: label, className });
    b.addEventListener("click", run);
    return b;
  };
  const status = el("span", { className: "tpm9-cv-status", textContent: t.hint });
  status.setAttribute("role", "status");
  const saveButton = button(t.save, () => save(), "is-main");
  saveButton.disabled = true;
  const undoButton = button(t.undo, () => send({ undo: true }, t.undone));
  undoButton.hidden = !cfg.undo;
  const bar = el("div", { className: "tpm9-cv-bar" }, status);
  if (cfg.price) bar.append(button(t.price, () => openPrice()));
  if (cfg.photos) bar.append(button(t.photos, () => openPhotos()));
  if (typeof cover === "number") {
    const off = button(t.coverOff, () => {
      cover = 0;
      off.hidden = true;
      const shown = q(".tp-page-header__background");
      if (shown) shown.hidden = true;
      changed(page ? "" : t.photosSet); // A tour list shows a tour's photo instead, after saving.
    });
    off.hidden = !cover;
    bar.append(button(t.cover, () => pickPhoto((photo) => {
      cover = photo.id;
      off.hidden = false;
      const shown = q(".tp-page-header__background, .tpm-landscape__photo");
      if (shown) {
        swap(shown, photo);
        shown.hidden = false;
      }
      changed(t.photosSet);
    })), off);
  }
  const backButton = button(t.putBack, () => putBack());
  backButton.hidden = true;
  if (page) bar.append(backButton);
  if (canArrange) bar.append(button(t.addTitle, () => openAdd(rows[rows.length - 1])));
  if (site) bar.append(button(ts.open, () => openSite()));
  bar.append(undoButton, button(t.exit, () => (location.href = cfg.exit)), saveButton);
  document.body.append(bar);

  const flash = sessionStorage.getItem("tpm9Canvas");
  if (flash) {
    status.textContent = flash;
    sessionStorage.removeItem("tpm9Canvas");
  }

  let busy = false;
  function changed(message) {
    if (busy) return;
    const dirty = isDirty();
    saveButton.disabled = !dirty;
    undoButton.disabled = dirty;
    status.classList.remove("is-error");
    status.textContent = dirty ? message || t.unsaved : t.hint;
  }
  document.addEventListener("input", (e) => e.target.closest?.("[data-tpm9-edit]") && changed());

  window.addEventListener("beforeunload", (e) => {
    if (!busy && isDirty()) e.preventDefault();
  });

  async function send(body, message) {
    if (busy) return;
    busy = saveButton.disabled = undoButton.disabled = true;
    status.classList.remove("is-error");
    status.textContent = t.saving;
    let error = "";
    try {
      const response = await fetch(cfg.url, {
        method: "POST",
        credentials: "same-origin",
        headers: { "Content-Type": "application/json", "X-WP-Nonce": cfg.nonce },
        body: JSON.stringify({ ...body, modified: cfg.modified }),
      });
      const result = await response.json();
      if (!response.ok || !result.saved) error = result.message || t.failed;
    } catch (e) {
      error = t.failed;
    }
    if (!error) {
      sessionStorage.setItem("tpm9Canvas", message);
      location.reload(); // busy stays true, so nothing asks about unsaved changes.
      return;
    }
    busy = false;
    changed();
    status.textContent = error;
    status.classList.add("is-error");
  }
  function save() {
    if (!isDirty()) return;
    const body = changes();
    if (body.site) body.siteWas = cfg.site.values; // Refused if someone changed the header meanwhile.
    send(body, t.saved);
  }

  /* Tools beside the text being edited ---------------------------------- */

  let active = null;
  /** The question the cursor is in, when the questions are part of one text. */
  const textItem = (node) => {
    const at = getSelection().anchorNode;
    const item = page && node?.dataset.tpm9Kind === "body" && node.contains(at) && (at.closest ? at : at.parentElement).closest("details");
    return item && node.contains(item) ? item : null;
  };
  /** The item before or after; on a page only one of the same kind. */
  const beside = (item, by) => {
    const other = by < 0 ? item.previousElementSibling : item.nextElementSibling;
    const list = (x) => x.dataset.tpm9Item?.split(":")[0];
    return !page || (other && other.nodeName === item.nodeName && list(other) === list(item)) ? other : null;
  };
  const itemOf = (node) => {
    const list = node?.closest("[data-tpm9-list]");
    if (!list) {
      const item = textItem(node) || node?.closest("[data-tpm9-item]");
      return item ? { item, page: true } : null;
    }
    let item = node;
    while (item.parentElement !== list) item = item.parentElement;
    return { list, item, key: list.dataset.tpm9List };
  };
  const format = (command) => () => {
    active.focus();
    document.execCommand(command);
    changed();
  };
  const icon = (label, sign, run) => {
    const b = button(sign, run);
    b.title = label;
    b.setAttribute("aria-label", label);
    return b;
  };
  const letterTools = [icon(t.bold, "B", format("bold")), icon(t.italic, "I", format("italic"))];
  const textTools = el("span", {}, ...letterTools,
    button(t.link, () => {
      if (active.dataset.tpm9Link) {
        const url = prompt(t.buttonAsk, active.getAttribute("href"));
        if (url?.trim()) active.setAttribute("href", url.trim());
        active.focus();
        changed();
        return;
      }
      const selection = getSelection();
      const range = selection.rangeCount ? selection.getRangeAt(0).cloneRange() : null;
      const current = selection.anchorNode?.parentElement?.closest("a");
      const url = prompt(t.linkAsk, current ? current.getAttribute("href") : "https://");
      if (url === null || !range) return;
      active.focus();
      selection.removeAllRanges();
      selection.addRange(range);
      if (current && selection.isCollapsed) selection.selectAllChildren(current);
      if (current && url.trim()) current.setAttribute("href", url.trim()); // Keeps a button looking like a button.
      else if (url.trim() && url.trim() !== "https://") document.execCommand("createLink", false, url.trim());
      else document.execCommand("unlink");
      changed();
    }));
  const typeSelect = el("select", { title: t.type }, ...Object.entries(cfg.types).map(([value, label]) => el("option", { value, textContent: label })));
  const daySelect = el("select", { title: t.day }, el("option", { value: "", textContent: t.day + " –" }));
  for (let d = 1; d <= 30; d++) daySelect.append(el("option", { value: String(d), textContent: t.day + " " + d }));
  typeSelect.setAttribute("aria-label", t.type);
  daySelect.setAttribute("aria-label", t.day);
  const stepTools = el("span", {}, typeSelect, daySelect);
  typeSelect.addEventListener("change", () => {
    const { item } = itemOf(active);
    item.classList.replace("tpm92-timeline__step--" + item.tpm9Step.type, "tpm92-timeline__step--" + typeSelect.value);
    item.tpm9Step.type = typeSelect.value;
    changed();
  });
  daySelect.addEventListener("change", () => {
    itemOf(active).item.tpm9Step.day = daySelect.value;
    dayLabels();
    changed();
  });
  const removeTool = icon(t.remove, "×", () => remove());
  const itemTools = el("span", {},
    icon(t.up, "↑", () => move(-1)),
    icon(t.down, "↓", () => move(1)),
    icon(t.add, "+", () => add()),
    removeTool);
  const rowOf = (node) => rows.find((row) => row.nodes.some((n) => n.contains(node)));
  /** A single text or list has no room for a handle, so its section button is in the text tools. */
  const isBare = (row) => rowElement(row)?.matches("[data-tpm9-block], ul, ol");
  const rowTool = button(t.section, () => openRow(rowOf(active)));
  const tools = el("div", { className: "tpm9-cv-tools", hidden: true }, textTools, stepTools, itemTools, rowTool);
  // Keep the text selected while a tool button is pressed.
  tools.addEventListener("mousedown", (e) => e.target.closest("button") && e.preventDefault());
  document.body.append(tools);

  function placeTools() {
    if (!active || tools.hidden) return;
    const box = (textItem(active) || active).getBoundingClientRect();
    const above = box.top - tools.offsetHeight - 8;
    const top = above > 90 ? above : box.bottom + 8;
    tools.style.top = Math.min(top, innerHeight - tools.offsetHeight - bar.offsetHeight - 8) + "px";
    tools.style.left = Math.max(8, Math.min(box.left, document.documentElement.clientWidth - tools.offsetWidth - 8)) + "px";
  }
  addEventListener("scroll", placeTools, { passive: true });
  addEventListener("resize", placeTools);

  document.addEventListener("focusin", (e) => {
    const node = e.target.closest("[data-tpm9-edit]");
    if (!node) {
      if (!tools.contains(e.target)) tools.hidden = true;
      return;
    }
    active = node;
    showTools();
  });
  // In a text with questions, the tools follow the cursor.
  document.addEventListener("selectionchange", () => page && active?.dataset.tpm9Kind === "body" && active === document.activeElement && showTools());
  function showTools() {
    const node = active;
    const found = itemOf(node);
    const isPlain = node.dataset.tpm9Edit === "plain";
    letterTools.forEach((b) => (b.hidden = isPlain));
    textTools.hidden = isPlain && !node.dataset.tpm9Link;
    itemTools.hidden = !found;
    removeTool.hidden = !!found?.page && !beside(found.item, -1) && !beside(found.item, 1); // One always stays.
    stepTools.hidden = found?.key !== "timeline";
    if (found?.key === "timeline") {
      typeSelect.value = found.item.tpm9Step.type;
      daySelect.value = found.item.tpm9Step.day;
    }
    const row = rowOf(node);
    rowTool.hidden = !row || !isBare(row);
    tools.hidden = textTools.hidden && itemTools.hidden && rowTool.hidden;
    placeTools();
  }
  document.addEventListener("mousedown", (e) => {
    if (!tools.contains(e.target) && !e.target.closest("[data-tpm9-edit]")) tools.hidden = true;
  });

  /** Shows each day's name once, on its first step. */
  function dayLabels() {
    let shown = "";
    Array.from(lists.timeline.children).forEach((item) => {
      const day = item.tpm9Step.day;
      let label = q(".tpm92-timeline__day", item);
      if (day && !label) {
        label = el("span", { className: "tpm92-timeline__day" });
        q(".tpm92-timeline__text", item).prepend(label);
      }
      if (!label) return;
      label.hidden = !day || day === shown;
      label.textContent = cfg.day.replace("%d", day);
      if (day) shown = day;
    });
  }

  function afterMove(item, key) {
    if (key === "timeline") {
      dayLabels();
      Array.from(lists.timeline.children).forEach((x, i, all) => x.classList.toggle("is-last", i === all.length - 1));
    }
    if (page) flipRows(item);
    const own = item.matches("[data-tpm9-edit]") ? item : q("[data-tpm9-edit]", item);
    if (own) own.focus();
    else {
      active.focus();
      getSelection().collapse(q("summary", item), 0);
    }
    showTools();
    changed();
  }
  /** Story rows have their photo left and right in turn; the server does the same. */
  function flipRows(item) {
    if (!item.matches(".tp-ourstory__row")) return;
    const all = qa(":scope > .tp-ourstory__row", item.parentElement);
    all.forEach((x, i) => x.classList.toggle("tp-ourstory__row--flip", (i % 2 === 0) === item.parentElement.tpm9Flip));
  }
  function move(by) {
    const { item, key } = itemOf(active);
    const other = beside(item, by);
    if (!other) return;
    if (by < 0) other.before(item);
    else other.after(item);
    afterMove(item, key);
  }
  function add() {
    const { item, key, page: onPage } = itemOf(active);
    if (onPage) {
      addItem(item);
      return;
    }
    const copy = item.cloneNode(true);
    (copy.matches("[data-tpm9-edit]") ? [copy] : qa("[data-tpm9-edit]", copy)).forEach((node) => (node.textContent = ""));
    if (key === "timeline") {
      const { type: from, day } = item.tpm9Step;
      const type = from === "travel" ? "travel" : "stop";
      copy.classList.replace("tpm92-timeline__step--" + from, "tpm92-timeline__step--" + type);
      q("[data-tpm9-step]", copy).dataset.tpm9Step = JSON.stringify({ type, day, links: [] });
      q(".tpm92-timeline__links", copy)?.remove();
      q(".tpm92-timeline__badge", copy)?.remove();
    }
    item.after(copy);
    setupItem(copy, key);
    afterMove(copy, key);
  }
  /** One more of the same, empty. */
  function addItem(item) {
    const copy = item.cloneNode(true);
    qa(".tpm9-cv-handle", copy).forEach((x) => x.remove());
    if (!item.dataset.tpm9Item) {
      const answer = el("p", {}, el("br"));
      const question = q("summary", copy);
      question.textContent = "";
      copy.replaceChildren(question, answer);
      item.after(copy);
      holdOpen(copy);
      afterMove(copy);
      return;
    }
    // Lists inside it start with one line.
    const seen = {};
    qa("[data-tpm9-item]", copy).forEach((node) => {
      const [list] = node.dataset.tpm9Item.split(":");
      if (seen[list]) node.remove();
      seen[list] = true;
    });
    const place = item.dataset.tpm9Item;
    copy.dataset.tpm9Added = "i" + nextKey;
    const sources = rekey([copy], "i" + nextKey++, copy);
    copy.dataset.tpm9Item = place;
    (copy.dataset.tpm9Block === undefined ? [] : [copy]).concat(qa("[data-tpm9-block]", copy)).forEach((node) => (node.textContent = ""));
    item.after(copy);
    setup(copy, null).forEach(addPhotoButton);
    remember(sources);
    afterMove(copy);
  }
  function remove() {
    const { list, item, key, page: onPage } = itemOf(active);
    if (onPage) {
      const near = beside(item, -1) || beside(item, 1);
      if (!near) return;
      const { parentNode, nextSibling } = item;
      removed.push(() => {
        parentNode.insertBefore(item, nextSibling?.parentNode === parentNode ? nextSibling : null);
        flipRows(item);
        return item;
      });
      item.remove();
      backButton.hidden = false;
      afterMove(near);
      changed(t.itemGone);
      return;
    }
    if (list.children.length === 1) add(); // Always leave one line to write in.
    const next = item.previousElementSibling || item.nextElementSibling;
    item.remove();
    afterMove(next, key);
  }

  document.addEventListener("keydown", (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === "s") {
      e.preventDefault();
      save();
      return;
    }
    const node = e.target.closest?.("[data-tpm9-edit]");
    if (!node || e.isComposing) return;
    const kind = node.dataset.tpm9Edit;
    if (e.key === " " && node.closest("summary")) {
      e.preventDefault(); // A space would open or close the question.
      document.execCommand("insertText", false, " ");
    } else if (e.key === "Enter" && kind !== "body") {
      e.preventDefault();
      if (node.matches("li[data-tpm9-item]")) add();
      else if (node.dataset.tpm9Block !== undefined) document.execCommand("insertLineBreak");
      else if (itemOf(node)) add();
    } else if (kind === "plain" && (e.ctrlKey || e.metaKey) && /^[biu]$/i.test(e.key)) {
      e.preventDefault();
    } else if (e.key === "Escape") {
      node.blur();
      tools.hidden = true;
    }
  });
  document.addEventListener("keyup", (e) => {
    if (e.key === " " && e.target.closest?.("summary")) e.preventDefault();
  });
  document.addEventListener("paste", (e) => {
    const node = e.target.closest?.("[data-tpm9-edit]");
    if (!node) return;
    e.preventDefault();
    const text = e.clipboardData.getData("text/plain");
    document.execCommand("insertText", false, node.dataset.tpm9Edit === "body" ? text : text.replace(/\s+/g, " "));
  });
  document.addEventListener("drop", (e) => e.target.closest?.("[data-tpm9-edit]") && e.preventDefault());

  /* Price --------------------------------------------------------------- */

  function openPrice() {
    const inputs = {};
    const field = (key, label) => {
      inputs[key] = el("input", { type: "text", value: price[key] });
      return el("label", {}, label, inputs[key]);
    };
    const body = el("tbody");
    for (let i = 0; i < cfg.maxRows; i++) {
      const row = price.rows[i] || {};
      body.append(el("tr", {}, ...["min", "max", "price"].map((key) => {
        const input = el("input", { type: "number", min: key === "price" ? 0 : 1, step: key === "price" ? "0.01" : 1, value: row[key] ?? "" });
        input.setAttribute("aria-label", { min: t.from, max: t.to, price: t.adult }[key] + " " + (i + 1));
        return el("td", {}, input);
      })));
    }
    const form = el("form", { method: "dialog" },
      el("h2", { textContent: t.price }),
      field("price", t.adult), field("old_price", t.old), field("currency", t.currency),
      field("private_shared", t.style), field("languages", t.languages),
      el("h3", { textContent: t.groups }),
      el("table", {}, el("thead", {}, el("tr", {}, ...[t.from, t.to, t.adult].map((x) => el("th", { textContent: x })))), body),
      el("p", { textContent: t.note }),
      el("button", { className: "is-main", textContent: t.done }));
    const dialog = el("dialog", { className: "tpm9-cv-dialog" }, form);
    form.addEventListener("submit", () => {
      const next = {};
      Object.keys(inputs).forEach((key) => (next[key] = inputs[key].value.trim()));
      next.rows = Array.from(body.rows)
        .map((tr) => qa("input", tr).map((x) => Number(x.value)))
        .filter(([min, , amount]) => min >= 1 && amount > 0)
        .map(([min, max, amount]) => ({ min, max: Math.max(min, max), price: amount }));
      price = next;
      changed();
    });
    dialog.addEventListener("close", () => dialog.remove());
    document.body.append(dialog);
    dialog.showModal();
  }
  q("#tour-prices table")?.addEventListener("click", openPrice);

  /* Style and order ----------------------------------------------------- */

  const s = cfg.style || { parts: {}, movable: [] };
  const st = cfg.style?.text || page?.look.text;
  const sections = {};
  Object.entries(s.parts).forEach(([key, [selector]]) => {
    const node = q(selector);
    if (node) sections[key] = node;
  });
  const sheet = el("style");
  document.head.append(sheet);
  function showStyle() {
    sheet.textContent = Object.entries(style.sections)
      .flatMap(([key, row]) => Object.entries(row).map(([name, value]) =>
        s.rules[name].replaceAll("{s}", `body ${s.parts[key][0]}:not(#_)`).replaceAll("{k}", key).replaceAll("{v}", value)))
      .join("");
  }
  function showOrder() {
    if (!s.movable.length) return;
    const tabs = q(".tpm92-tabs ul");
    style.order.forEach((key) => {
      const node = sections[key];
      if (!node) return;
      const extra = node.nextElementSibling?.matches(".tpm92-fit") ? node.nextElementSibling : null;
      node.parentElement.append(node, ...(extra ? [extra] : []));
      const tab = q(`a[href="#${key}"]`, tabs)?.parentElement;
      if (tab) tabs.append(tab);
    });
  }
  showStyle();

  let panel = null;
  function closePanel() {
    panel?.remove();
    panel = null;
    qa(".is-tpm9-styling").forEach((node) => node.classList.remove("is-tpm9-styling"));
  }
  /** The colour, size and spacing controls for one section. row() gives its settings and put(settings) shows new ones. */
  function styleControls(node, names, row, put) {
    const set = (name, value) => {
      const next = { ...row() };
      if (value === null) delete next[name];
      else next[name] = value;
      // Rebuilt in a fixed order, so setting something back counts as no change.
      put(Object.fromEntries(["bg", "color", "size", "pad", "hide"].filter((n) => n in next).map((n) => [n, next[n]])));
      changed();
    };
    const control = (name, input, clearTo) => {
      const value = el("span", { className: "tpm9-cv-value" });
      const clear = button(st.clear, () => {
        set(name, null);
        refresh();
      });
      const refresh = () => {
        const now = row()[name];
        clear.hidden = now === undefined;
        value.textContent = now === undefined ? st.current : name === "size" ? now + "%" : name === "pad" ? now + "px" : now;
        input.value = now ?? clearTo();
      };
      input.addEventListener("input", () => {
        set(name, input.type === "range" ? Number(input.value) : input.value);
        if (name === "bg" && row().color === undefined) {
          set("color", textOn(input.value)); // Keep the text readable on the new background.
          controls.forEach((c) => c.refresh());
        }
        refresh();
      });
      refresh();
      return { name, refresh, node: el("div", { className: "tpm9-cv-field" }, el("label", {}, st[name], input), value, clear) };
    };
    const css = getComputedStyle(node);
    const hex = (rgb, fallback) => {
      const n = rgb.match(/^rgb\((\d+), (\d+), (\d+)\)$/);
      return n ? "#" + n.slice(1).map((x) => Number(x).toString(16).padStart(2, "0")).join("") : fallback;
    };
    const was = { bg: hex(css.backgroundColor, "#ffffff"), color: hex(css.color, "#000000"), pad: parseInt(css.paddingTop, 10) || 0 };
    const controls = [
      control("bg", el("input", { type: "color" }), () => was.bg),
      control("color", el("input", { type: "color" }), () => was.color),
      control("size", el("input", { type: "range", min: 80, max: 150, step: 5 }), () => 100),
      control("pad", el("input", { type: "range", min: 0, max: 160, step: 4 }), () => was.pad),
    ].filter((c) => names.includes(c.name));
    const hide = el("input", { type: "checkbox", checked: !!row().hide });
    hide.addEventListener("change", () => set("hide", hide.checked ? 1 : null));
    return { fields: controls.map((c) => c.node), hide, nodes: [...controls.map((c) => c.node), el("label", { className: "tpm9-cv-check" }, hide, st.hide)] };
  }
  function openStyle(key) {
    closePanel();
    tools.hidden = true;
    const node = sections[key];
    node.classList.add("is-tpm9-styling");
    const put = (next) => {
      const all = { ...style.sections, [key]: next };
      style.sections = Object.fromEntries(Object.keys(s.parts).filter((k) => all[k] && Object.keys(all[k]).length).map((k) => [k, all[k]]));
      showStyle();
    };
    const { fields, hide, nodes } = styleControls(node, ["bg", "color", "size", "pad"], () => style.sections[key] || {}, put);

    const present = () => style.order.filter((k) => sections[k]);
    const shift = (by) => {
      const shown = present();
      const other = shown[shown.indexOf(key) + by];
      if (!other) return;
      const order = style.order.filter((k) => k !== key);
      order.splice(order.indexOf(other) + (by > 0 ? 1 : 0), 0, key);
      style.order = order;
      showOrder();
      moves();
      node.scrollIntoView({ block: "start", behavior: "instant" });
      changed();
    };
    const up = button("↑ " + t.up, () => shift(-1));
    const down = button("↓ " + t.down, () => shift(1));
    const moves = () => {
      const shown = present();
      up.disabled = shown[0] === key;
      down.disabled = shown[shown.length - 1] === key;
    };
    moves();

    const scope = el("select", {},
      el("option", { value: "tour", textContent: st.tour }),
      ...(s.all ? [el("option", { value: "all", textContent: st.allOpt })] : []),
      el("option", { value: "shared", textContent: st.shared }));
    scope.value = style.scope;
    const note = el("p", { textContent: st.allNote, hidden: style.scope !== "all" });
    scope.addEventListener("change", () => {
      style = { ...(scope.value === "shared" ? structuredClone(s.shared) : style), scope: scope.value };
      style = { scope: style.scope, order: style.order, sections: style.sections };
      showStyle();
      showOrder();
      changed();
      openStyle(key);
    });

    const close = button(st.close, () => {
      closePanel();
      q(".tpm9-cv-handle", node)?.focus();
    });
    panel = el("div", { className: "tpm9-cv-panel" },
      el("div", { className: "tpm9-cv-panel__head" }, el("h2", { textContent: s.parts[key][1] }), close),
      ...(s.movable.includes(key) ? [el("div", { className: "tpm9-cv-moves" }, up, down)] : []),
      ...nodes,
      button(st.reset, () => {
        put({});
        changed();
        openStyle(key);
      }),
      el("label", { className: "tpm9-cv-scope" }, st.scope, scope), note);
    panel.setAttribute("role", "dialog");
    panel.setAttribute("aria-label", st.style + ": " + s.parts[key][1]);
    panel.addEventListener("keydown", (e) => e.key === "Escape" && close.click());
    // Changing how a section looks makes a shared style this tour's own, unless "All tours" is chosen.
    if (style.scope === "shared") {
      [...fields, hide, up, down].forEach((x) => x.addEventListener(x === hide ? "change" : x === up || x === down ? "click" : "input", () => {
        style = { ...style, scope: "tour" };
        scope.value = "tour";
        changed();
      }));
    }
    document.body.append(panel);
    close.focus({ preventScroll: true });
  }
  function textOn(background) {
    const [r, g, b] = [1, 3, 5].map((i) => {
      const c = parseInt(background.slice(i, i + 2), 16) / 255;
      return c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
    });
    return 0.2126 * r + 0.7152 * g + 0.0722 * b > 0.179 ? "#1a1a1a" : "#ffffff";
  }
  Object.entries(sections).forEach(([key, node]) => {
    const handle = button(st.style + ": " + s.parts[key][1], () => openStyle(key), "tpm9-cv-handle");
    node.classList.add("tpm9-cv-host");
    node.append(handle);
  });

  /* Photos -------------------------------------------------------------- */

  function pickPhoto(use) {
    const frame = wp.media({ title: t.photo, library: { type: "image" }, multiple: false });
    frame.on("select", () => use(frame.state().get("selection").first().toJSON()));
    frame.open();
  }
  function swap(img, photo) {
    img.removeAttribute("srcset");
    img.removeAttribute("sizes");
    img.src = photo.sizes?.large?.url || photo.url;
    img.alt = photo.alt || "";
  }
  function addPhotoButton(img) {
    const change = button(t.photo, () => pickPhoto((photo) => {
      swap(img, photo);
      img.dataset.tpm9Photo = photo.id;
      changed();
    }), "tpm9-cv-handle");
    const host = img.closest(".wp-block-cover, .wp-block-media-text__media, figure") || img.parentElement;
    host.classList.add("tpm9-cv-host");
    if ((getComputedStyle(host).maskImage || "none") !== "none") change.classList.add("is-centred"); // A shaped photo would cut off its corner.
    host.append(change);
    img.addEventListener("click", (e) => {
      e.preventDefault();
      change.click();
    });
  }
  images.forEach(addPhotoButton);

  /* Header and footer --------------------------------------------------- */

  /** A window with Done and Cancel; done() runs only for Done. */
  function openForm(name, kids, done) {
    const form = el("form", { method: "dialog" }, el("h2", { textContent: name }), ...kids);
    const dialog = el("dialog", { className: "tpm9-cv-dialog" }, form);
    if (done) {
      form.addEventListener("submit", () => {
        done();
        changed();
      });
      form.append(el("div", { className: "tpm9-cv-actions" }, el("button", { className: "is-main", textContent: t.done }), button(ts.cancel, () => dialog.close())));
    } else {
      form.append(el("div", { className: "tpm9-cv-actions" }, button(t.close, () => dialog.close())));
    }
    dialog.addEventListener("close", () => dialog.remove());
    q("#tp-drawer")?.close?.(); // The phone menu would stay on top of the photo library.
    document.body.append(dialog);
    dialog.showModal();
    return dialog;
  }
  const siteField = (key) => {
    const input = el("input", { type: "text", value: site[key] });
    return { key, input, node: el("label", {}, cfg.site.labels[key], input) };
  };
  const keep = (fields) => fields.forEach(({ key, input }) => (site[key] = input.value.trim()));

  function openLogo() {
    const fields = [siteField("blogname"), siteField("blogdescription")];
    const show = el("input", { type: "checkbox", checked: !!site.mde_show_site_title });
    const done = () => {
      keep(fields);
      site.mde_show_site_title = show.checked ? 1 : 0;
      qa(".tp-brand__name").forEach((node) => (node.textContent = site.blogname));
      qa(".tp-brand__tagline").forEach((node) => (node.textContent = site.blogdescription));
      qa(".tp-brand > :is(.tp-brand__name, .tp-brand__text)").forEach((node) => (node.hidden = !show.checked));
    };
    const choose = (use) => () => {
      done();
      dialog.close();
      changed();
      pickPhoto(use);
    };
    const logo = q(".tp-brand__logo");
    const photos = cfg.site.images ? [
      ...(logo ? [el("img", { className: "tpm9-cv-logo", src: logo.currentSrc || logo.src, alt: "" })] : []),
      el("p", { className: "tpm9-cv-actions" }, el("strong", { textContent: cfg.site.labels.custom_logo }),
        button(ts.pick, choose((photo) => {
          site.custom_logo = photo.id;
          qa(".tp-brand").forEach((brand) => {
            const img = q(".tp-brand__logo", brand) || el("img", { className: "tp-brand__logo" });
            qa("source, .tp-brand__mark", brand).forEach((node) => node.remove());
            if (!img.isConnected) brand.prepend(img);
            ["width", "height"].forEach((name) => img.removeAttribute(name));
            swap(img, photo);
            img.alt = "";
          });
          changed();
        }))),
      el("p", { className: "tpm9-cv-actions" }, el("strong", { textContent: cfg.site.labels.mde_logo_small }),
        button(ts.pick, choose((photo) => {
          site.mde_logo_small = photo.id;
          changed(ts.later);
        })),
        ...(site.mde_logo_small ? [button(ts.noPhone, () => {
          site.mde_logo_small = 0;
          done();
          dialog.close();
          changed(ts.later);
        })] : [])),
    ] : [];
    const dialog = openForm(ts.logo, [...photos, ...fields.map((f) => f.node), el("p", { textContent: ts.nameNote }),
      el("label", { className: "tpm9-cv-check" }, show, cfg.site.labels.mde_show_site_title)], done);
  }

  function openSocial() {
    const fields = ["mde_facebook", "mde_instagram", "mde_youtube", "mde_tripadvisor"].map(siteField);
    openForm(ts.social, [el("p", { textContent: ts.socialNote }), ...fields.map((f) => f.node)], () => {
      keep(fields);
      setTimeout(() => changed(ts.later)); // After the form's own message.
    });
  }

  /** "Label|address" lines; "- " before a label puts it in the dropdown above. */
  const readLine = (raw) => {
    const [, dash, label, url] = raw.match(/^\s*(-?)\s*([^|]*)\|?(.*)$/);
    return { raw, label: label.trim(), url: url.trim(), sub: !!dash };
  };
  function writeLine(row) {
    const was = readLine(row.raw || "");
    if (row.raw && ["label", "url", "sub"].every((name) => was[name] === row[name])) return row.raw;
    return (row.sub ? "- " : "") + row.label.replace(/\|/g, "/") + "|" + row.url;
  }
  function showLinks(key, links) {
    const isMenu = key === "mde_menu_fallback";
    const item = (row) => el("li", { className: isMenu ? "menu-item" : "" }, el("a", { href: "#", textContent: row.label }));
    const targets = isMenu ? qa(".tp-menu") : [q("ul", q(`[data-tpm9-site="${titleOf(key)}"]`)?.closest("nav") || el("i"))].filter(Boolean);
    targets.forEach((list) => {
      list.replaceChildren();
      links.forEach((row) => {
        const parent = row.sub && list.lastElementChild;
        if (!parent) return list.append(item(row));
        if (!q("ul", parent)) {
          parent.classList.add("menu-item-has-children");
          parent.append(el("ul", { className: "sub-menu" }));
        }
        q("ul", parent).append(item(row));
      });
    });
  }
  const titleOf = (key) => (key === "mde_footer_links_links" ? "mde_footer_info_title" : key.replace("_links", "_title"));

  function openLinks(key) {
    const isMenu = key === "mde_menu_fallback";
    const title = q(`[data-tpm9-site="${titleOf(key)}"]`);
    const name = isMenu ? ts.menu : ts.links + ": " + (title ? plain(title) : site[titleOf(key)]);
    const book = isMenu ? [siteField("mde_book_label")] : [];
    const saveBook = () => {
      keep(book);
      if (isMenu) qa(".tp-header__book > span, .tp-drawer__cta .tp-btn > span").forEach((node) => (node.textContent = site.mde_book_label));
    };
    if (cfg.site.lists[key]) {
      const link = el("a", { href: cfg.site.lists[key], target: "_blank", textContent: ts.elsewhere });
      openForm(name, [el("p", {}, link), ...book.map((f) => f.node)], isMenu ? saveBook : null);
      return;
    }
    let links = site[key].split("\n").filter((line) => line.trim()).map(readLine);
    const list = el("div", { className: "tpm9-cv-links" });
    /** A menu link moves together with its dropdown. */
    const group = (i) => {
      let end = i + 1;
      while (!links[i].sub && links[end]?.sub) end++;
      return [i, end];
    };
    const shift = (row, by) => {
      const [from, to] = group(links.indexOf(row));
      const moved = links.slice(from, to);
      let at = by > 0 ? to : from - 1;
      if (at < 0 || at >= links.length) return;
      if (!row.sub) {
        if (by > 0) at = group(at)[1] - moved.length;
        else while (links[at].sub && at > 0) at--;
      }
      links.splice(from, moved.length);
      links.splice(at, 0, ...moved);
      if (links[0].sub) links[0].sub = false;
      draw(row, by > 0 ? t.down : t.up);
    };
    const draw = (focus, on) => {
      list.replaceChildren(...links.map((row, i) => {
        const input = (field) => {
          const node = el("input", { type: "text", value: row[field], placeholder: ts[field] });
          node.setAttribute("aria-label", ts[field] + " " + (i + 1));
          node.addEventListener("input", () => (row[field] = field === "label" ? node.value.replace(/\s+/g, " ").trim() : node.value.trim()));
          if (field === "url") node.setAttribute("list", "tpm9-cv-places");
          return node;
        };
        const up = icon(t.up, "↑", () => shift(row, -1));
        const down = icon(t.down, "↓", () => shift(row, 1));
        up.disabled = i === 0;
        down.disabled = group(i)[1] >= links.length;
        const level = icon(row.sub ? ts.main : ts.sub, row.sub ? "←" : "→", () => {
          row.sub = !row.sub;
          draw(row, row.sub ? ts.main : ts.sub);
        });
        level.disabled = i === 0;
        const off = icon(t.remove, "×", () => {
          links = links.filter((x) => x !== row);
          if (links[0]?.sub) links[0].sub = false;
          draw(links[Math.min(i, links.length - 1)], t.remove);
        });
        off.disabled = links.length === 1;
        const line = el("div", { className: "tpm9-cv-link" + (row.sub ? " is-sub" : "") }, input("label"), input("url"), up, down, ...(isMenu ? [level] : []), off);
        if (row === focus) setTimeout(() => (on ? qa("button", line).find((b) => b.title === on && !b.disabled) || q("input", line) : q("input", line)).focus());
        return line;
      }));
    };
    draw();
    const places = el("datalist", { id: "tpm9-cv-places" }, ...Object.entries(cfg.site.places).map(([value, label]) => el("option", { value, label })));
    openForm(name, [el("p", { textContent: ts.linkNote }), list, places,
      button("+ " + ts.addLink, () => {
        links.push({ raw: "", label: "", url: "", sub: false });
        draw(links[links.length - 1]);
      }), ...book.map((f) => f.node)], () => {
      links = links.filter((row) => row.label || row.url);
      if (!links.length) return;
      const next = links.map(writeLine).join("\n");
      if (next !== site[key].split("\n").filter((line) => line.trim()).join("\n")) {
        site[key] = next;
        showLinks(key, links);
      }
      saveBook();
    }).classList.add("is-wide");
  }

  function openSite() {
    const choices = el("div", { className: "tpm9-cv-choices" });
    const choice = (name, run) => choices.append(button(name, () => {
      dialog.close();
      run();
    }));
    choice(ts.logo, openLogo);
    choice(ts.menu, () => openLinks("mde_menu_fallback"));
    ["mde_footer_tours_links", "mde_footer_trips_links", "mde_footer_links_links"].forEach((key) => {
      const title = q(`[data-tpm9-site="${titleOf(key)}"]`);
      choice(ts.links + ": " + (title ? plain(title) : site[titleOf(key)]), () => openLinks(key));
    });
    choice(ts.social, openSocial);
    if (siteTexts.length) {
      choice(ts.texts, () => {
        siteTexts[0].scrollIntoView({ block: "center", behavior: "instant" });
        siteTexts[0].focus({ preventScroll: true });
      });
    }
    const dialog = openForm(ts.open, [el("p", { textContent: ts.note }), choices]);
  }

  // Clicking the logo, a menu link or a footer link edits it instead of leaving the page.
  if (site) {
    document.addEventListener("click", (e) => {
      const link = e.target.closest?.(".tp-header a, .tp-drawer a, .tp-footer a");
      if (!link || link.closest(".tp-lang")) return;
      const column = link.closest(".tp-footer__links") && q("[data-tpm9-site]", link.closest("nav") || link);
      const run = link.matches(".tp-brand") ? openLogo
        : link.closest(".tp-menu, .tp-header__book, .tp-drawer__cta") ? () => openLinks("mde_menu_fallback")
        : link.closest(".tp-footer__social") ? openSocial
        : column ? () => openLinks(Object.keys(cfg.site.lists).find((key) => titleOf(key) === column.dataset.tpm9Site)) : null;
      if (!run && !q("[data-tpm9-site]", link) && !link.closest("[data-tpm9-site]")) return;
      e.preventDefault();
      e.stopImmediatePropagation();
      run?.();
    }, true);
  }

  /* Sections of a page -------------------------------------------------- */

  const shownRows = () => rows.filter(rowElement);
  const rowName = (row) => {
    const node = rowElement(row);
    const from = q("h1, h2, h3", node) || (node.matches("[data-tpm9-edit]") ? node : q("[data-tpm9-edit]", node));
    const text = from ? plain(from).slice(0, 40) : "";
    return t.section + (text ? ": " + text : "");
  };
  function putNodes(row, index) {
    const next = rows.slice(index + 1).find((other) => other.nodes.length);
    row.nodes.forEach((node) => sectionEnd.parentNode.insertBefore(node, next ? next.nodes[0] : sectionEnd));
  }
  /** The box that carries a row's colours: never a live section's wrapper, which may have no box. */
  const lookElement = (row) => {
    const node = rowElement(row);
    return node.matches(".tpm9-section-block") ? node.firstElementChild : node;
  };
  let nextLook = 1;
  function showLook(row) {
    row.sheet?.remove();
    if (!Object.keys(row.look).length) return;
    const node = lookElement(row);
    node.dataset.tpm9Look = row.mark = row.mark || String(nextLook++);
    row.sheet = el("style", {
      textContent: Object.entries(row.look).map(([name, value]) =>
        page.look.rules[name].replaceAll("{s}", `body [data-tpm9-look="${row.mark}"]:not(#_)`).replaceAll("{v}", value)).join(""),
    });
    document.head.append(row.sheet);
  }
  rows.filter(rowElement).forEach(showLook);
  function addRowHandle(row) {
    const node = rowElement(row);
    if (!node || isBare(row) || node.matches("img, hr")) return;
    node.classList.add("tpm9-cv-host");
    node.append(button(t.section, () => openRow(row), "tpm9-cv-handle is-section"));
  }
  rows.forEach(addRowHandle);

  function openRow(row) {
    closePanel();
    tools.hidden = true;
    const node = rowElement(row);
    node.classList.add("is-tpm9-styling");
    const styled = lookElement(row);
    // The slideshow's photos cover its background.
    const { nodes } = styleControls(styled, styled.matches(".tp-hero") ? ["color", "size", "pad"] : ["bg", "color", "size", "pad"], () => row.look, (next) => {
      row.look = next;
      showLook(row);
    });
    const shift = (by) => {
      const shown = shownRows();
      const other = shown[shown.indexOf(row) + by];
      if (!other) return;
      rows = rows.filter((x) => x !== row);
      const index = rows.indexOf(other) + (by > 0 ? 1 : 0);
      rows.splice(index, 0, row);
      putNodes(row, index);
      moves();
      node.scrollIntoView({ block: "start", behavior: "instant" });
      changed();
    };
    const up = button("↑ " + t.up, () => shift(-1));
    const down = button("↓ " + t.down, () => shift(1));
    const moves = () => {
      const shown = shownRows();
      up.disabled = shown[0] === row;
      down.disabled = shown[shown.length - 1] === row;
    };
    moves();
    const close = button(t.close, () => {
      closePanel();
      (q(".tpm9-cv-handle.is-section", node) || q("[data-tpm9-edit]", node.parentNode))?.focus({ preventScroll: true });
    });
    panel = el("div", { className: "tpm9-cv-panel" },
      el("div", { className: "tpm9-cv-panel__head" }, el("h2", { textContent: rowName(row) }), close),
      el("div", { className: "tpm9-cv-moves" }, up, down),
      ...nodes,
      button(st.reset, () => {
        row.look = {};
        showLook(row);
        changed();
        openRow(row);
      }),
      button(t.addBelow, () => openAdd(row)),
      ...(row.copy ? [button(t.copy, () => copyRow(row))] : []),
      button(t.removeAll, () => removeRow(row)));
    panel.setAttribute("role", "dialog");
    panel.setAttribute("aria-label", rowName(row));
    panel.addEventListener("keydown", (e) => e.key === "Escape" && close.click());
    document.body.append(panel);
    close.focus({ preventScroll: true });
  }

  const removed = [];
  function removeRow(row) {
    const index = rows.indexOf(row);
    removed.push(() => {
      rows.splice(index, 0, row);
      putNodes(row, index);
      return rowElement(row);
    });
    rows = rows.filter((x) => x !== row);
    row.nodes.forEach((node) => node.remove());
    closePanel();
    backButton.hidden = false;
    changed(t.removed);
    backButton.focus();
  }
  function putBack() {
    const node = removed.pop()();
    backButton.hidden = !removed.length;
    changed();
    node.scrollIntoView({ block: "center", behavior: "instant" });
  }

  let nextKey = 1;
  /** Gives the parts of a copy their own keys. Returns new key => the key it was copied from. */
  function rekey(roots, id, own) {
    const sources = {};
    const bare = (key) => key.replace(/^[ci]\d+_/, "");
    const all = roots.flatMap((root) => [root, ...qa("*", root)]);
    all.forEach((node) => node !== own && node.dataset?.tpm9Added && (node.dataset.tpm9Added = "i" + nextKey++));
    const name = (from, inside) => {
      const key = (inside?.closest("[data-tpm9-added]")?.dataset.tpm9Added || id) + "_" + bare(from);
      sources[key] = from;
      return key;
    };
    all.forEach((node) => {
      node.classList.remove("is-tpm9-styling");
      node.removeAttribute("data-tpm9-look");
      node.removeAttribute("id");
      ["tpm9Block", "tpm9Image", "tpm9Link"].forEach((part) => {
        if (node.dataset[part] !== undefined) node.dataset[part] = name(node.dataset[part], node);
      });
      if (node.dataset.tpm9Item) {
        const [list, n] = node.dataset.tpm9Item.split(":");
        node.dataset.tpm9Item = name(list, node.parentElement) + ":" + n;
      }
    });
    return sources;
  }
  /** Parts that are new here count as changed when they differ from what they were copied from. */
  function remember(sources = {}) {
    Object.entries(read()).forEach(([key, value]) => {
      const [group, name] = key.split(".");
      if (!(key in original)) original[key] = original[group + "." + sources[name]] ?? JSON.stringify(value);
    });
  }
  /** Shows a new row below another. */
  function insertRow(row, below, raw, sources) {
    const index = below ? rows.indexOf(below) + 1 : rows.length;
    rows.splice(index, 0, row);
    putNodes(row, index);
    row.nodes.forEach((node) => node.nodeType === 1 && setup(node, raw).forEach(addPhotoButton));
    showLook(row);
    addRowHandle(row);
    remember(sources);
    changed(t.added);
    openRow(row);
    rowElement(row).scrollIntoView({ block: "center", behavior: "instant" });
  }
  function copyRow(row) {
    const id = "c" + nextKey++;
    const nodes = row.nodes.map((node) => node.cloneNode(true));
    const roots = nodes.filter((node) => node.nodeType === 1);
    roots.forEach((root) => qa(".tpm9-cv-handle", root).forEach((x) => x.remove()));
    const sources = rekey(roots, id);
    const { entry } = row;
    const copy = entry.new ? { new: entry.new, id } : { copy: entry.n ?? entry.copy, id };
    insertRow({ entry: copy, copy: true, nodes, look: row.look, saved: row.saved }, row, null, sources);
  }

  function openAdd(below) {
    const status = el("p", {});
    status.setAttribute("role", "status");
    const dialog = el("dialog", { className: "tpm9-cv-dialog" },
      el("div", { className: "tpm9-cv-panel__head" }, el("h2", { textContent: t.addTitle }), button(t.close, () => dialog.close())),
      status);
    const list = el("div", { className: "tpm9-cv-choices" });
    Object.entries(page.add).forEach(([type, [name, about]]) => {
      if (type.startsWith("home-") && rows.some((row) => row.entry.new === type)) return; // Live sections: one per page.
      const choice = button("", async () => {
        qa("button", list).forEach((b) => (b.disabled = true));
        status.textContent = t.adding;
        const id = "c" + nextKey++;
        let result = null;
        try {
          const response = await fetch(cfg.url + "/section", {
            method: "POST",
            credentials: "same-origin",
            headers: { "Content-Type": "application/json", "X-WP-Nonce": cfg.nonce },
            body: JSON.stringify({ type, key: id }),
          });
          if (response.ok) result = await response.json();
        } catch (e) {} // Told below.
        const holder = el("div", { innerHTML: result?.html || "" });
        const row = { entry: { new: type, id }, copy: !type.startsWith("home-"), nodes: Array.from(holder.childNodes), look: {}, saved: {} };
        if (!rowElement(row)) {
          status.textContent = result ? t.nothing : t.addFailed;
          qa("button", list).forEach((b) => (b.disabled = false));
          return;
        }
        dialog.close();
        insertRow(row, below, result.raw);
      });
      choice.append(el("strong", { textContent: name }), el("span", { textContent: about }));
      list.append(choice);
    });
    dialog.append(list);
    dialog.addEventListener("close", () => dialog.remove());
    document.body.append(dialog);
    dialog.showModal();
  }

  // WordPress's own gallery window: add, remove and drag to reorder. The first photo is the cover.
  function openPhotos() {
    const frame = wp.media.gallery.edit(`[gallery ids="${photos.join(",") || 0}"]`);
    frame.state("gallery-edit").on("update", (selection) => {
      photos = selection.pluck("id").map(Number);
      changed(t.photosSet);
    });
  }
})();
