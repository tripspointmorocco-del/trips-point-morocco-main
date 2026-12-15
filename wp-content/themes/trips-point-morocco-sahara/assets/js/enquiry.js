/**
 * [tpm_enquiry]: put every field into one WhatsApp draft, then open WhatsApp.
 * Without JavaScript the form still submits the message field on its own.
 */
document.querySelectorAll("[data-tpm-enquiry]").forEach(form => {
    form.addEventListener("submit", event => {
        event.preventDefault();
        const lines = Array.from(form.querySelectorAll("[data-field]"), field => `${field.dataset.field}: ${field.value.trim()}`);
        lines.push(form.elements.text.value.trim());
        const url = new URL(form.action);
        url.searchParams.set("text", lines.join("\n"));
        window.location.assign(url.href);
    });
});
