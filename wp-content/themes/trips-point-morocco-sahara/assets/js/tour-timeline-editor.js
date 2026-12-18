/* Itinerary timeline editor: add, remove and reorder steps and their links. */
(() => {
  const root = document.querySelector("[data-tpm9-timeline]");
  if (!root) return;
  const list = root.querySelector("[data-tl-list]");
  const template = root.querySelector("[data-tl-template]");
  const linkTemplate = root.querySelector("[data-tl-link-template]");

  function syncLinks(row) {
    const links = Array.from(row.querySelectorAll("[data-tl-link]"), (link) => ({
      icon: link.querySelector('[data-tl-link-field="icon"]').value,
      label: link.querySelector('[data-tl-link-field="label"]').value,
      url: link.querySelector('[data-tl-link-field="url"]').value,
    }));
    row.querySelector("[data-tl-links-value]").value = JSON.stringify(links);
  }

  function syncEditedLink(event) {
    if (event.target.matches("[data-tl-link-field]")) {
      syncLinks(event.target.closest("[data-tl-row]"));
    }
  }

  root.addEventListener("input", syncEditedLink);
  root.addEventListener("change", syncEditedLink);
  root.closest("form")?.addEventListener("submit", () => {
    list.querySelectorAll("[data-tl-row]").forEach(syncLinks);
  });

  root.addEventListener("click", (event) => {
    const button = event.target.closest("button");
    if (!button || !root.contains(button)) return;
    if (button.hasAttribute("data-tl-add")) {
      list.appendChild(template.content.cloneNode(true));
      const rows = list.querySelectorAll("[data-tl-row]");
      rows[rows.length - 1].querySelector("input").focus();
      return;
    }
    const row = button.closest("[data-tl-row]");
    if (!row) return;
    if (button.hasAttribute("data-tl-link-add")) {
      const links = row.querySelector("[data-tl-links-list]");
      links.appendChild(linkTemplate.content.cloneNode(true));
      syncLinks(row);
      links.lastElementChild.querySelector('[data-tl-link-field="label"]').focus();
    } else if (button.hasAttribute("data-tl-link-remove")) {
      const link = button.closest("[data-tl-link]");
      const next = link.nextElementSibling || link.previousElementSibling;
      link.remove();
      syncLinks(row);
      (next?.querySelector('[data-tl-link-field="label"]') || row.querySelector("[data-tl-link-add]")).focus();
    } else if (button.hasAttribute("data-tl-remove")) {
      row.remove();
    } else if (button.hasAttribute("data-tl-up") && row.previousElementSibling) {
      list.insertBefore(row, row.previousElementSibling);
      button.focus();
    } else if (button.hasAttribute("data-tl-down") && row.nextElementSibling) {
      list.insertBefore(row.nextElementSibling, row);
      button.focus();
    }
  });
})();
