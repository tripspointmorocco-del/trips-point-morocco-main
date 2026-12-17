/* Guest reviews box: add another review to the tour editor. */
(() => {
  const root = document.querySelector("[data-review-slots]");
  if (!root) return;
  const list = root.querySelector("[data-review-list]");
  const template = root.querySelector("[data-review-template]");
  const add = root.querySelector("[data-review-add]");
  const max = parseInt(root.dataset.max, 10) || 50;
  let next = parseInt(root.dataset.next, 10) || 5;

  add.addEventListener("click", () => {
    if (next > max) {
      add.disabled = true;
      return;
    }
    const index = String(next++);
    const fragment = template.content.cloneNode(true);
    // The template uses __INDEX__ in every name, id and label target.
    fragment.querySelectorAll("[name],[id],[for]").forEach((node) => {
      ["name", "id", "for"].forEach((attr) => {
        if (node.hasAttribute(attr)) node.setAttribute(attr, node.getAttribute(attr).replace("__INDEX__", index));
      });
    });
    const legend = fragment.querySelector("legend");
    if (legend) legend.textContent = legend.textContent.trim() + " " + index;
    list.appendChild(fragment);
    list.lastElementChild.querySelector("input").focus();
    if (next > max) add.disabled = true;
  });
})();
