/**
 * Single tour page: gallery, lightbox, section navigation and the booking
 * form (price, availability). Talks to the TPM Tours & Booking
 * plugin through admin-ajax; configuration comes from window.TPM92Tour.
 */
(() => {
  "use strict";
  const cfg = window.TPM92Tour || {};
  const bookingActive = Number(cfg.bookingActive) === 1;
  const form = document.getElementById("tpm92-booking-form");
  const q = (s, r = document) => r.querySelector(s),
    qa = (s, r = document) => [...r.querySelectorAll(s)];
  // Hide the mobile "Check availability" bar while any part of the booking
  // card is on screen: it would cover the form and repeat its action.
  const bookingAction = form?.querySelector(".tpm92-submit");
  const bookingCol = document.getElementById("book") || form;
  if (bookingCol && "IntersectionObserver" in window) {
    new IntersectionObserver(([entry]) => {
      document.body.classList.toggle("tpm92-booking-action-in-view", entry.isIntersecting);
    }, { rootMargin: "0px 0px -72px" }).observe(bookingCol);
  }
  const money = (v) => {
    try {
      return new Intl.NumberFormat(document.documentElement.lang || "en", {
        style: "currency",
        currency: cfg.currency || "EUR",
        maximumFractionDigits: 2,
      }).format(Number(v) || 0);
    } catch (_e) {
      return `${cfg.currency || "EUR"} ${Number(v || 0).toFixed(2)}`;
    }
  };
  // The page may come from a full-page cache with an expired nonce. On a 403,
  // fetch a fresh nonce from the uncached endpoint and retry once.
  let nonce = cfg.nonce || "";
  let nonceRefreshed = false;
  const refreshNonce = async () => {
    const d = new FormData();
    d.set("action", "tpm9_fresh_nonces");
    const r = await fetch(cfg.ajaxUrl, { method: "POST", credentials: "same-origin", body: d });
    const j = await r.json();
    if (j.success && j.data?.booking) nonce = j.data.booking;
    nonceRefreshed = true;
  };
  const post = async (data) => {
    const send = () => {
      data.set("nonce", nonce);
      return fetch(cfg.ajaxUrl, { method: "POST", credentials: "same-origin", body: data });
    };
    let r = await send();
    if (r.status === 403 && !nonceRefreshed) {
      await refreshNonce();
      r = await send();
    }
    return r.json();
  };
  const state = { adults: 1 };
  // Paid choices, per person.
  const chosen = () => qa("[data-extra-price]:checked", form || document);
  function sync() {
    qa('[data-counter-value="adults"]').forEach((x) => (x.textContent = state.adults));
    qa('[data-hidden-counter="adults"]').forEach((x) => (x.value = state.adults));
    const unit = +(cfg.adultPrices || {})[state.adults] || +cfg.adultPrice || 0,
      sub = state.adults * unit,
      extra = state.adults * chosen().reduce((sum, x) => sum + +x.dataset.extraPrice, 0),
      tot = sub + extra;
    const er = q("[data-extras-row]");
    if (er) er.hidden = !(extra > 0);
    const ev = q("[data-summary-extras]");
    if (ev) ev.textContent = money(extra);
    const lab = q("[data-summary-label]");
    if (lab) {
      const g = cfg.guests || {};
      const adult = state.adults === 1 ? (g.adultSingular || "adult") : (g.adultPlural || "adults");
      lab.textContent = `${state.adults} ${adult}`;
    }
    // Private tours charge by group size: the headline rate follows the price table.
    const pp = q(".tpm92-counter-row__price");
    if (pp) pp.textContent = money(unit);
    const se = q("[data-summary-subtotal]");
    if (se) se.textContent = money(sub);
    const st = q("[data-summary-total]");
    if (st) st.textContent = money(tot);
    const mb = q(".tpm92-mobile-book__price strong");
    if (mb) {
      if (!mb.dataset.price) mb.dataset.price = mb.textContent;
      mb.textContent = state.adults > 1 || extra > 0 ? money(tot) : mb.dataset.price;
    }
  }
  qa('[data-counter="adults"][data-action]').forEach((b) =>
    b.addEventListener("click", () => {
      const max = +cfg.capacity || 20,
        inc = b.dataset.action === "inc";
      if (inc && state.adults >= max) return;
      state.adults = Math.max(1, state.adults + (inc ? 1 : -1));
      sync();
    }),
  );
  qa('[name="camp"], [name="activities[]"]', form || document).forEach((x) => x.addEventListener("change", sync));
  const date = form?.querySelector('[name="date"]');
  if (date) {
    date.addEventListener("change", () => checkAvailability(true));
  }
  q("[data-itinerary-toggle]")?.addEventListener("click", (e) => {
    const ds = qa(".tpm92-day"),
      open = ds.some((d) => !d.open);
    ds.forEach((d) => (d.open = open));
    e.currentTarget.textContent = open
      ? cfg.messages?.collapseAll || "Collapse all"
      : cfg.messages?.expandAll || "Expand all";
  });
  // Keep the main itinerary stops visible whilst folding away secondary steps.
  // The toggle above the list opens or closes every group; each "start" step
  // opens or closes the secondary steps that follow it, up to the next start.
  qa("[data-timeline-toggle]").forEach((toggle, listIndex) => {
    const list = document.getElementById(toggle.getAttribute("aria-controls"));
    if (!list) return;
    const steps = qa(".tpm92-timeline__step", list);
    const isSecondary = (step) => step.hasAttribute("data-timeline-secondary");
    const secondaryCount = steps.filter(isSecondary).length;
    if (!secondaryCount || secondaryCount === steps.length) return;

    // Every point (start, main stop, end) owns the secondary steps that follow it,
    // up to the next point, and opens and closes only those.
    let current = { head: null, steps: [], expanded: false };
    const groups = [current];
    steps.forEach((step) => {
      if (!isSecondary(step)) {
        current = { head: step, steps: [], expanded: false };
        groups.push(current);
      }
      current.steps.push(step);
    });
    const controlled = groups.filter((g) => g.steps.some(isSecondary));

    controlled.forEach((group, g) => {
      const title = group.head && q(".tpm92-timeline__text > strong", group.head);
      if (!title) return;
      const ids = group.steps.filter(isSecondary).map((step, n) => (step.id = step.id || `tpm92-tl-${listIndex}-${g}-${n}`));
      const button = document.createElement("button");
      button.type = "button";
      button.className = "tpm92-timeline__toggle";
      button.setAttribute("aria-controls", ids.join(" "));
      title.replaceWith(button);
      button.append(title);
      button.insertAdjacentHTML(
        "beforeend",
        '<svg class="tpm92-timeline__chevron" viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false"><path d="M5 7.5l5 5 5-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
      );
      group.button = button;
      button.addEventListener("click", () => {
        group.expanded = !group.expanded;
        render();
      });
    });

    function render() {
      let visibleDay = "", lastVisible = null;
      groups.forEach((group) => {
        group.steps.forEach((step) => {
          step.hidden = !group.expanded && isSecondary(step);
          step.classList.remove("is-last");
          if (step.hidden) return;
          const day = q("[data-timeline-day]", step);
          if (day) {
            day.hidden = day.dataset.timelineDay === visibleDay;
            visibleDay = day.dataset.timelineDay;
          }
          lastVisible = step;
        });
        group.button?.setAttribute("aria-expanded", String(group.expanded));
      });
      lastVisible?.classList.add("is-last");
      toggle.setAttribute("aria-expanded", String(controlled.every((g) => g.expanded)));
    }

    render();
    toggle.hidden = false;
    toggle.addEventListener("click", () => {
      const open = !controlled.every((g) => g.expanded);
      controlled.forEach((g) => (g.expanded = open));
      render();
    });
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
  const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
  const galleryMain = q("[data-gallery-main]");
  const galleryThumbs = qa("[data-gallery-index]");
  let ignoreGalleryClick = false;
  if (galleryThumbs.length) {
    const rail = q(".tpm92-gallery-side");
    const counter = q("[data-gallery-current]");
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
      if (counter) counter.textContent = String(index + 1);

      if (!rail.clientWidth) return;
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
    const stepSlide = (step) => showSlide((currentSlide + step + slides.length) % slides.length);
    qa("[data-gallery-step]").forEach((button) =>
      button.addEventListener("click", () => stepSlide(Number(button.dataset.galleryStep))),
    );
    galleryMain.addEventListener("keydown", (event) => {
      if (event.key !== "ArrowLeft" && event.key !== "ArrowRight") return;
      event.preventDefault();
      stepSlide(event.key === "ArrowRight" ? 1 : -1);
    });

    const mobileGallery = window.matchMedia("(max-width: 719px)");
    let swipeStart;
    galleryMain.addEventListener("pointerdown", (event) => {
      ignoreGalleryClick = false;
      if (!mobileGallery.matches || event.pointerType !== "touch" || !event.isPrimary) return;
      swipeStart = { id: event.pointerId, x: event.clientX, y: event.clientY };
    });
    galleryMain.addEventListener("pointercancel", () => { swipeStart = null; });
    galleryMain.addEventListener("pointerup", (event) => {
      if (!swipeStart || swipeStart.id !== event.pointerId) return;
      const horizontal = event.clientX - swipeStart.x;
      const vertical = event.clientY - swipeStart.y;
      swipeStart = null;
      if (Math.abs(horizontal) < 40 || Math.abs(horizontal) <= Math.abs(vertical)) return;
      ignoreGalleryClick = true;
      stepSlide(horizontal < 0 ? 1 : -1);
    });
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
  qa("[data-gallery-open]").forEach((button) => button.addEventListener("click", openLightbox));
  galleryMain?.addEventListener("click", (event) => {
    if (ignoreGalleryClick && event.detail !== 0) {
      ignoreGalleryClick = false;
      return;
    }
    openLightbox();
  });
  q("[data-gallery-close]")?.addEventListener("click", closeLightbox);
  modal?.addEventListener("click", (e) => {
    if (e.target === modal) closeLightbox();
  });

  // Section tabs: highlight the section in view, and keep the active tab
  // visible when the tab row scrolls sideways (narrow screens).
  const navLinks = qa("[data-section-nav] a[href^='#']");
  const revealTab = (tab) => {
    const list = tab.closest("ul");
    if (!list || list.scrollWidth <= list.clientWidth) return;
    const listBox = list.getBoundingClientRect();
    const tabBox = tab.getBoundingClientRect();
    const distance = tabBox.left + tabBox.width / 2 - (listBox.left + list.clientLeft + list.clientWidth / 2);
    // Horizontal only: scrollIntoView would also move the page.
    if (Math.abs(distance) >= 1) list.scrollBy({ left: distance, behavior: reduceMotion.matches ? "instant" : "smooth" });
  };
  if (navLinks.length && "IntersectionObserver" in window) {
    const byId = new Map(navLinks.map((a) => [a.getAttribute("href").slice(1), a]));
    const visible = new Set();
    const spy = new IntersectionObserver(
      (entries) => {
        entries.forEach((en) => (en.isIntersecting ? visible.add(en.target.id) : visible.delete(en.target.id)));
        const current = [...byId.keys()].find((id) => visible.has(id));
        if (!current) return;
        navLinks.forEach((a) => {
          if (a === byId.get(current)) {
            if (!a.hasAttribute("aria-current")) {
              a.setAttribute("aria-current", "true");
              revealTab(a);
            }
          } else {
            a.removeAttribute("aria-current");
          }
        });
      },
      { rootMargin: "-30% 0px -60% 0px" },
    );
    window.addEventListener(
      "resize",
      () => {
        const active = navLinks.find((a) => a.hasAttribute("aria-current"));
        if (active) revealTab(active);
      },
      { passive: true },
    );
    byId.forEach((_a, id) => {
      const el = document.getElementById(id);
      if (el) spy.observe(el);
    });
  }
  let availabilityRequest = 0;
  async function checkAvailability(show) {
    const request = ++availabilityRequest;
    if (!form || !bookingActive) return;
    const box = q("[data-availability]", form);
    if (!date?.value || !date.validity.valid) {
      if (box) {
        box.className = "tpm92-availability";
        box.textContent = "";
      }
      return;
    }
    if (show && box) {
      box.className = "tpm92-availability is-checking";
      box.textContent = cfg.messages?.checking || "Checking…";
    }
    const data = new FormData();
    data.set("action", "tpmtours3_check_availability");
    data.set("tour_id", cfg.tourId || "");
    data.set("date", date.value);
    data.set("guests", state.adults);
    try {
      const j = await post(data);
      if (request !== availabilityRequest) return;
      if (box) {
        box.className = `tpm92-availability ${j.success ? "is-ok" : "is-error"}`;
        box.textContent =
          j.data?.message ||
          j.message ||
          (j.success ? (cfg.messages?.available || "Available") : (cfg.messages?.unavailable || "Unavailable"));
      }
    } catch (_e) {
      if (show && box && request === availabilityRequest) {
        box.className = "tpm92-availability is-error";
        box.textContent = cfg.messages?.couldNotCheck || "Could not check availability";
      }
    }
  }
  // The form is a plain GET to the booking request page; only stop it without a usable date.
  form?.addEventListener("submit", (e) => {
    if (!bookingActive || (date && !date.reportValidity())) e.preventDefault();
  });
  if (bookingActive && bookingAction instanceof HTMLButtonElement) {
    bookingAction.disabled = false;
  }
  sync();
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
