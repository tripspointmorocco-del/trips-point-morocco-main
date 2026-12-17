/* Itinerary timeline editor: add, remove and reorder steps in the tour editor. */
(() => {
  const root = document.querySelector("[data-tpm9-timeline]");
  if (!root) return;
  const list = root.querySelector("[data-tl-list]");
  const template = root.querySelector("[data-tl-template]");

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
    if (button.hasAttribute("data-tl-remove")) {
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
