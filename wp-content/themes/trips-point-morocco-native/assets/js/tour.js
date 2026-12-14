/**
 * Tour gallery, section navigation and estimated inquiry total.
 */
(() => {
  "use strict";
  const cfg = window.TPM92Tour || {};
  const q = (selector, root = document) => root.querySelector(selector);
  const qa = (selector, root = document) => [...root.querySelectorAll(selector)];
  const card = q("#book");
  if (card && "IntersectionObserver" in window) {
    new IntersectionObserver(([entry]) => {
      document.body.classList.toggle("tpm92-booking-action-in-view", entry.isIntersecting);
    }, { rootMargin: "0px 0px -72px" }).observe(card);
  }
  const travellers = q("#tpm-inquiry-travellers");
  const estimate = q("[data-inquiry-total]");
  if (travellers && estimate && cfg.adultPrice > 0) {
    const currency = new Intl.NumberFormat(document.documentElement.lang || "en", {
      style: "currency", currency: cfg.currency || "EUR",
    });
    travellers.addEventListener("input", () => {
      estimate.textContent = currency.format(travellers.valueAsNumber * cfg.adultPrice || cfg.adultPrice);
    });
  }
  q("[data-itinerary-toggle]")?.addEventListener("click", (e) => {
    const ds = qa(".tpm92-day"),
      open = ds.some((d) => !d.open);
    ds.forEach((d) => (d.open = open));
    e.currentTarget.textContent = open
      ? cfg.messages?.collapseAll || "Collapse all"
      : cfg.messages?.expandAll || "Expand all";
  });
  qa(".tpm92-faq details").forEach((d) =>
    d.addEventListener("toggle", () => {
      if (!d.open) return;
      qa("details[open]", d.parentElement).forEach((x) => {
        if (x !== d) x.open = false;
      });
    }),
  );
  const share = q("[data-tpm92-share]");
  share?.addEventListener("click", async () => {
    try {
      if (navigator.share) {
        await navigator.share({ title: document.title, url: location.href });
        return;
      }
      await navigator.clipboard.writeText(location.href);
      const label = q("[data-share-label]", share);
      if (!label) return;
      const original = label.dataset.original || label.textContent;
      label.dataset.original = original;
      label.textContent = cfg.messages?.linkCopied || "Link copied";
      share.classList.add("is-done");
      setTimeout(() => {
        label.textContent = original;
        share.classList.remove("is-done");
      }, 2200);
    } catch (_e) {}
  });
  const save = q("[data-tpm92-save]");
  if (save) {
    const key = "tpm92_saved_tours";
    let arr = [];
    try {
      arr = JSON.parse(localStorage.getItem(key) || "[]");
    } catch (_e) {}
    const id = String(save.dataset.tour || "");
    const setSaved = (saved) => {
      save.classList.toggle("is-saved", saved);
      save.setAttribute("aria-pressed", String(saved));
    };
    setSaved(arr.includes(id));
    save.addEventListener("click", () => {
      let a = [];
      try {
        a = JSON.parse(localStorage.getItem(key) || "[]");
      } catch (_e) {}
      const i = a.indexOf(id);
      if (i >= 0) a.splice(i, 1);
      else a.push(id);
      setSaved(i < 0);
      localStorage.setItem(key, JSON.stringify(a));
    });
  }
  const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
  const galleryMain = q("[data-gallery-main]");
  const galleryThumbs = qa("[data-gallery-index]");
  if (galleryThumbs.length) {
    const rail = q(".tpm92-gallery-side");
    const slides = [
      q("img", galleryMain),
      ...qa("[data-gallery-slide]").map((template) =>
        q("img", template.content),
      ),
    ];
    let currentSlide = 0;

    const showSlide = (index) => {
      if (index === currentSlide) return;
      const next = slides[index];
      next.classList.remove("is-entering");
      galleryMain.replaceChildren(next);
      if (!reduceMotion.matches) {
        void next.offsetWidth;
        next.classList.add("is-entering");
      }
      galleryThumbs[currentSlide].setAttribute("aria-pressed", "false");
      const selected = galleryThumbs[index];
      selected.setAttribute("aria-pressed", "true");
      currentSlide = index;

      const railBounds = rail.getBoundingClientRect(),
        thumbBounds = selected.getBoundingClientRect();
      const left =
        Math.min(0, thumbBounds.left - railBounds.left) +
        Math.max(0, thumbBounds.right - railBounds.right);
      const top =
        Math.min(0, thumbBounds.top - railBounds.top) +
        Math.max(0, thumbBounds.bottom - railBounds.bottom);
      rail.scrollBy(left, top);
    };

    galleryThumbs.forEach((thumb, index) =>
      thumb.addEventListener("click", () => showSlide(index)),
    );
    qa("[data-gallery-step]").forEach((button) =>
      button.addEventListener("click", () => {
        const step = Number(button.dataset.galleryStep);
        showSlide((currentSlide + step + slides.length) % slides.length);
      }),
    );
  }
  const modal = q("[data-gallery-modal]");
  const openLightbox = () => {
    if (!modal || modal.open) return;
    if (typeof modal.showModal === "function") modal.showModal();
    else modal.setAttribute("open", "");
    document.documentElement.classList.add("has-modal");
  };
  const closeLightbox = () => {
    if (!modal) return;
    if (typeof modal.close === "function") modal.close();
    else modal.removeAttribute("open");
  };
  modal?.addEventListener("close", () => document.documentElement.classList.remove("has-modal"));
  q("[data-gallery-open]")?.addEventListener("click", openLightbox);
  galleryMain?.addEventListener("click", openLightbox);
  q("[data-gallery-close]")?.addEventListener("click", closeLightbox);
  modal?.addEventListener("click", (e) => {
    if (e.target === modal) closeLightbox();
  });

  // Section tabs: highlight the section in view.
  const navLinks = qa("[data-section-nav] a[href^='#']");
  if (navLinks.length && "IntersectionObserver" in window) {
    const byId = new Map(navLinks.map((a) => [a.getAttribute("href").slice(1), a]));
    const visible = new Set();
    const spy = new IntersectionObserver(
      (entries) => {
        entries.forEach((en) => (en.isIntersecting ? visible.add(en.target.id) : visible.delete(en.target.id)));
        const current = [...byId.keys()].find((id) => visible.has(id));
        navLinks.forEach((a) => a.removeAttribute("aria-current"));
        if (current) byId.get(current).setAttribute("aria-current", "true");
      },
      { rootMargin: "-30% 0px -60% 0px" },
    );
    byId.forEach((_a, id) => {
      const el = document.getElementById(id);
      if (el) spy.observe(el);
    });
  }
})();
