/* Staff editing of a tour's camp upgrade and activities. */
document.querySelectorAll("[data-extras-editor]").forEach((box) => {
  const status = box.querySelector("[data-status]");
  const save = box.querySelector("[data-save]");

  async function send() {
    // The server drops half-filled rows, so say so instead of losing what was typed.
    const half = [...box.querySelectorAll("[data-row]")].find(
      (row) => !row.querySelector("[data-name]").value.trim() !== !(row.querySelector("[data-price]").value > 0),
    );
    if (half) {
      status.textContent = status.dataset.incomplete;
      half.querySelector("input").focus();
      return;
    }
    const data = new FormData();
    data.set("action", "tpm9_save_extras");
    data.set("nonce", box.dataset.nonce);
    data.set("tour_id", box.dataset.tour);
    data.set("camp", box.querySelector("[data-camp]").value);
    box.querySelectorAll("[data-row]").forEach((row) => {
      data.append("names[]", row.querySelector("[data-name]").value);
      data.append("prices[]", row.querySelector("[data-price]").value);
    });
    save.disabled = true;
    status.textContent = status.dataset.saving;
    try {
      const res = await fetch(box.dataset.url, { method: "POST", body: data, credentials: "same-origin" });
      if (!(await res.json()).success) throw new Error();
      if (!("stay" in box.dataset)) return location.reload();
      status.textContent = status.dataset.saved;
      save.disabled = false;
    } catch (e) {
      status.textContent = status.dataset.failed;
      save.disabled = false;
    }
  }

  save.addEventListener("click", send);
  box.addEventListener("click", (e) => {
    const rows = box.querySelectorAll("[data-row]");
    if (e.target.closest("[data-add]")) {
      const row = rows[rows.length - 1].cloneNode(true);
      row.querySelectorAll("input").forEach((input) => (input.value = ""));
      rows[rows.length - 1].after(row);
      row.querySelector("input").focus();
    } else if (e.target.closest("[data-remove]")) {
      const row = e.target.closest("[data-row]");
      // The last row stays as the template for the next one.
      if (rows.length > 1) row.remove();
      else row.querySelectorAll("input").forEach((input) => (input.value = ""));
    }
  });
  // Enter in a field saves the tour.
  box.addEventListener("keydown", (e) => {
    if (e.key === "Enter" && e.target.matches("input")) {
      e.preventDefault();
      send();
    }
  });
});
