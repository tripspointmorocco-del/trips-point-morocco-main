/* Tour canvas: makes the marked parts of a tour page editable. Server side: inc/canvas.php. */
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
  const html = (node) => (plain(node) || q("img", node) ? node.innerHTML.trim() : "");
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

  const lists = {};
  qa("[data-tpm9-list]").forEach((list) => {
    const key = list.dataset.tpm9List;
    lists[key] = list;
    if (key === "faq") {
      // Questions stay open while editing; this also stops tour.js closing the others.
      list.addEventListener("toggle", (e) => {
        e.stopImmediatePropagation();
        if (!e.target.open) e.target.open = true;
      }, true);
      list.addEventListener("click", (e) => e.target.closest("summary") && e.preventDefault());
    }
    Array.from(list.children).forEach((item) => setupItem(item, key));
  });
  const title = q(".tpm92-title");
  editable(title, "plain");
  const texts = qa("[data-tpm9-text]");
  texts.forEach((node) => editable(node, "plain"));
  const blocks = qa("[data-tpm9-block]");
  blocks.forEach((node) => editable(node, node.dataset.tpm9Block === "all" ? "body" : "rich"));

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

  /** Everything on the page, by part, so only edited parts are sent. */
  function read() {
    const parts = { price, photos };
    if (title) parts.title = plain(title);
    texts.forEach((node) => (parts["text." + node.dataset.tpm9Text] = plain(node)));
    blocks.forEach((node) => (parts["blocks." + node.dataset.tpm9Block] = html(node)));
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
  const bar = el("div", { className: "tpm9-cv-bar" }, status, button(t.price, () => openPrice()));
  if (cfg.photos) bar.append(button(t.photos, () => openPhotos()));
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
    if (isDirty()) send(changes(), t.saved);
  }

  /* Tools beside the text being edited ---------------------------------- */

  let active = null;
  const itemOf = (node) => {
    const list = node?.closest("[data-tpm9-list]");
    if (!list) return null;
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
  const textTools = el("span", {},
    icon(t.bold, "B", format("bold")),
    icon(t.italic, "I", format("italic")),
    button(t.link, () => {
      const selection = getSelection();
      const range = selection.rangeCount ? selection.getRangeAt(0).cloneRange() : null;
      const current = selection.anchorNode?.parentElement?.closest("a");
      const url = prompt(t.linkAsk, current ? current.getAttribute("href") : "https://");
      if (url === null || !range) return;
      active.focus();
      selection.removeAllRanges();
      selection.addRange(range);
      if (current && selection.isCollapsed) selection.selectAllChildren(current);
      if (url.trim() && url.trim() !== "https://") document.execCommand("createLink", false, url.trim());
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
  const itemTools = el("span", {},
    icon(t.up, "↑", () => move(-1)),
    icon(t.down, "↓", () => move(1)),
    icon(t.add, "+", () => add()),
    icon(t.remove, "×", () => remove()));
  const tools = el("div", { className: "tpm9-cv-tools", hidden: true }, textTools, stepTools, itemTools);
  // Keep the text selected while a tool button is pressed.
  tools.addEventListener("mousedown", (e) => e.target.closest("button") && e.preventDefault());
  document.body.append(tools);

  function placeTools() {
    if (!active || tools.hidden) return;
    const box = active.getBoundingClientRect();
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
    const found = itemOf(node);
    textTools.hidden = node.dataset.tpm9Edit === "plain";
    itemTools.hidden = !found;
    stepTools.hidden = found?.key !== "timeline";
    if (found?.key === "timeline") {
      typeSelect.value = found.item.tpm9Step.type;
      daySelect.value = found.item.tpm9Step.day;
    }
    tools.hidden = textTools.hidden && itemTools.hidden;
    placeTools();
  });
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
    (item.matches("[data-tpm9-edit]") ? item : q("[data-tpm9-edit]", item)).focus();
    changed();
  }
  function move(by) {
    const { item, key } = itemOf(active);
    const other = by < 0 ? item.previousElementSibling : item.nextElementSibling;
    if (!other) return;
    if (by < 0) other.before(item);
    else other.after(item);
    afterMove(item, key);
  }
  function add() {
    const { item, key } = itemOf(active);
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
  function remove() {
    const { list, item, key } = itemOf(active);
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
      if (node.dataset.tpm9Block !== undefined) document.execCommand("insertLineBreak");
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

  /* Photos -------------------------------------------------------------- */

  // WordPress's own gallery window: add, remove and drag to reorder. The first photo is the cover.
  function openPhotos() {
    const frame = wp.media.gallery.edit(`[gallery ids="${photos.join(",") || 0}"]`);
    frame.state("gallery-edit").on("update", (selection) => {
      photos = selection.pluck("id").map(Number);
      changed(t.photosSet);
    });
  }
})();
