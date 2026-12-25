/* Booking request page: pickup field, coupon and sending. The booking plugin validates everything. */
(() => {
  const form = document.querySelector("[data-request-form]");
  if (!form) return;
  const message = form.querySelector("[data-message]");
  const submit = form.querySelector('[type="submit"]');
  const money = (v) =>
    new Intl.NumberFormat(document.documentElement.lang || "en", { style: "currency", currency: form.dataset.currency }).format(v);
  const say = (text, type) => {
    message.className = `tpm92-message is-${type}`;
    message.textContent = text;
  };
  const post = async (action) => {
    const data = new FormData(form);
    data.set("action", action);
    const r = await fetch(form.dataset.url, { method: "POST", credentials: "same-origin", body: data });
    return r.json();
  };

  const pickup = form.querySelector("[data-pickup-toggle]");
  pickup.addEventListener("change", () => {
    form.querySelector("[data-pickup-extra]").hidden = !pickup.checked;
  });

  const showDiscount = (amount) => {
    const row = document.querySelector("[data-discount-row]");
    row.hidden = !(amount > 0);
    row.querySelector("[data-discount]").textContent = `−${money(amount)}`;
    document.querySelector("[data-total]").textContent = money(Math.max(0, form.dataset.total - amount));
  };
  form.querySelector('[name="coupon"]')?.addEventListener("input", () => showDiscount(0));
  form.querySelector("[data-coupon-check]")?.addEventListener("click", async () => {
    try {
      const j = await post("tpmtours3_validate_coupon");
      showDiscount(j.success ? +j.data.discount : 0);
      say(j.data?.message || message.dataset.couponFailed, j.success ? "success" : "error");
    } catch (_e) {
      say(message.dataset.couponFailed, "error");
    }
  });

  form.addEventListener("submit", async (e) => {
    e.preventDefault();
    if (submit.disabled) return;
    submit.disabled = true;
    say(message.dataset.sending, "info");
    try {
      const j = await post("tpmtours3_submit_booking");
      if (j.success) {
        // The booking plugin's message says what happens next.
        say(`${j.data.message} ${message.dataset.reference} ${j.data.reference}`, "success");
        form.classList.add("is-sent");
        // Sent once: keep the confirmation on screen and hide what would send it again.
        form.querySelectorAll(":scope > :not([data-message])").forEach((el) => (el.hidden = true));
        message.tabIndex = -1;
        message.focus();
        return;
      }
      say(j.data?.message || message.dataset.failed, "error");
    } catch (_e) {
      // No readable answer: the booking may or may not have been saved.
      say(message.dataset.unknown, "error");
    }
    submit.disabled = false;
  });
})();

// Booking terms popup: a native <dialog> (focus trap and Escape come with it).
(() => {
  const dialog = document.getElementById("tpm92-terms");
  if (!dialog || typeof dialog.showModal !== "function") return;
  document.querySelectorAll("[data-terms-open]").forEach((b) => b.addEventListener("click", () => dialog.showModal()));
  dialog.querySelectorAll("[data-terms-close]").forEach((b) => b.addEventListener("click", () => dialog.close()));
  // A click on the dimmed backdrop (outside the panel) closes it.
  dialog.addEventListener("click", (e) => { if (e.target === dialog) dialog.close(); });
})();
