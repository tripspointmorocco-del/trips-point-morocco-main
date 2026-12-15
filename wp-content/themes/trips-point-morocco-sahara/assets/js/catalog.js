/**
 * Photo heroes: italic accent on the last word of plain page titles, and tour titles
 * sized to fill their line. Moved from the Trips Point Catalog Display plugin.
 */
document.querySelectorAll(".tp-page-header__title").forEach(title => {
    if (title.children.length) return;
    const words = title.textContent.trim().split(/\s+/);
    const accent = document.createElement("em");
    accent.textContent = words.pop();
    title.replaceChildren(words.length ? words.join(" ") + " " : "", accent);
});

document.querySelectorAll(".tpm92-head .tpm92-title").forEach(title => {
    const text = document.createRange();
    text.selectNodeContents(title);
    const fit = () => {
        const width = title.clientWidth;
        if (!width || !title.textContent.trim()) return;
        title.dataset.fit = "";
        // Measure without transitions: the reduced-motion rule gives every property a
        // 0.01ms transition, so a font-size change would not show up in the next read.
        title.style.transition = "none";
        title.style.fontSize = "48px";
        const measured = text.getBoundingClientRect().width;
        if (!measured) return;
        title.style.fontSize = Math.min(72, 48 * (width - 2) / measured) + "px";
        const actual = text.getBoundingClientRect().width;
        if (actual > width - 1) {
            title.style.fontSize = parseFloat(title.style.fontSize) * (width - 2) / actual + "px";
        }
    };
    fit();
    document.fonts.ready.then(fit);
    if ("ResizeObserver" in window) {
        let previous = 0;
        new ResizeObserver(([entry]) => {
            if (entry.contentRect.width !== previous) {
                previous = entry.contentRect.width;
                fit();
            }
        }).observe(title);
    } else {
        window.addEventListener("resize", fit);
    }
});
