/**
 * [tpm_enquiry]: put every field into one WhatsApp draft, then open WhatsApp.
 * Without JavaScript the form still submits the message field on its own.
 */
document.querySelectorAll("[data-tpm-enquiry]").forEach(form => {
    // The tour the visitor came from can be dropped without losing what they have typed.
    form.querySelector("[data-tour-remove]")?.addEventListener("click", event => {
        event.preventDefault();
        form.querySelector("[data-tour-context]").remove();
        const url = new URL(window.location.href);
        url.searchParams.delete("tour_id");
        window.history.replaceState(null, "", url);
        form.querySelector("input, textarea")?.focus();
    });
    form.addEventListener("submit", event => {
        event.preventDefault();
        const lines = Array.from(form.querySelectorAll("[data-field]"), field => `${field.dataset.field}: ${field.value.trim()}`)
            .filter(line => !line.endsWith(": ")); // optional fields left empty
        const note = form.elements.text;
        const text = note ? note.value.trim() : ""; // the owner can hide this box
        if (text) lines.push(note.dataset.draft ? `${note.dataset.draft}: ${text}` : text);
        const url = new URL(form.action);
        url.searchParams.set("text", lines.join("\n"));
        window.location.assign(url.href);
    });
});
