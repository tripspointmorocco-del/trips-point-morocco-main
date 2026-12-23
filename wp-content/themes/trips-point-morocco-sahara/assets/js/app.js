/**
 * Trips Point front-end behaviour (no dependencies, loaded with `defer`).
 *
 * Modules: header state, mobile drawer, disclosure menus, hero slider,
 * homepage tour tabs, accordions, card reveal, back-to-top, review helpful
 * votes and auto-submitting selects. Each module is a no-op when its markup
 * is absent. Strings come from window.TPM9App (inc/assets.php).
 */
(() => {
  "use strict";

  const cfg = window.TPM9App || {};
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)");

  /* Header: solid background and compact height once the page scrolls. ---- */
  const header = $("[data-header]");
  const backTop = $("[data-backtop]");
  if (header || backTop) {
    if (backTop) backTop.hidden = false;
    let ticking = false;
    const sync = () => {
      ticking = false;
      // Read once before either control changes layout.
      const y = window.scrollY;
      header?.classList.toggle("is-scrolled", y > 12);
      backTop?.classList.toggle("is-visible", y > 640);
    };
    const schedule = () => {
      if (ticking) return;
      ticking = true;
      requestAnimationFrame(sync);
    };
    window.addEventListener("scroll", schedule, { passive: true });
    window.addEventListener("pageshow", schedule);
    if (document.readyState === "complete") schedule();
  }

  /* Guide contents and sticky-header offset. ---------------------------- */
  const guideToc = $("[data-guide-toc]");
  if (guideToc) {
    if (header) {
      const measureHeader = () => {
        document.documentElement.style.setProperty("--tp-measured-header-h", `${header.offsetHeight}px`);
      };
      new ResizeObserver(measureHeader).observe(header);
      measureHeader();
    }

    const article = guideToc.closest(".tp-article");
    const headings = $$(".tp-article__content h2", article).filter((heading) => heading.textContent.trim());
    // A contents list helps on a long guide; a short one is read in a minute without it.
    const guideWords = ($(".tp-article__content", article)?.textContent.trim().split(/\s+/).length) || 0;
    if (headings.length > 1 && guideWords >= 250) {
      const contents = $("ol", guideToc);
      const desktop = window.matchMedia("(min-width: 1200px)");
      const disclosure = $("details", guideToc);
      const ids = new Set();
      const updateDisclosure = () => { disclosure.open = desktop.matches; };
      updateDisclosure();
      desktop.addEventListener("change", updateDisclosure);
      headings.forEach((heading) => {
        const label = heading.textContent.trim();
        if (!heading.id) {
          const base = label.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "")
            .replace(/[^a-z0-9]+/g, "-").replace(/^-|-$/g, "") || "section";
          let id = base;
          for (let suffix = 2; document.getElementById(id); suffix++) id = `${base}-${suffix}`;
          heading.id = id;
        }
        if (ids.has(heading.id)) return;
        ids.add(heading.id);
        const item = document.createElement("li");
        const link = document.createElement("a");
        link.href = `#${encodeURIComponent(heading.id)}`;
        link.textContent = label;
        item.append(link);
        contents.append(item);
      });
      if (contents.childElementCount > 1) {
        guideToc.hidden = false;
        article.classList.add("has-guide-toc");
        $$(".tp-guide-toc-fallback", article).forEach((fallback) => { fallback.hidden = true; });
      }
    }
  }

  /* Make overflowing article tables reachable by keyboard. -------------- */
  $$(".tp-article__body table, .tp-article__content table, .is-style-scrollable-table table").forEach((table) => {
    let scroller = table.closest(".wp-block-table, .tp-article__table-wrap");
    if (!scroller) {
      scroller = document.createElement("div");
      scroller.className = "tp-article__table-wrap";
      table.before(scroller);
      scroller.append(table);
    }

    const hint = document.documentElement.matches(":lang(en)") ? document.createElement("p") : null;
    if (hint) {
      hint.className = "tp-table-scroll-hint";
      hint.textContent = cfg.scrollTableHint || "Scroll horizontally to see more columns.";
      hint.hidden = true;
      scroller.before(hint);
    }
    const sync = () => {
      const overflow = scroller.scrollWidth > scroller.clientWidth;
      if (hint) hint.hidden = !overflow;
      if (overflow) {
        const caption = table.caption || $("figcaption", scroller);
        scroller.tabIndex = 0;
        scroller.setAttribute("role", "region");
        scroller.setAttribute("aria-label", caption?.textContent.trim() || cfg.scrollableTable || "Scrollable table");
      } else {
        scroller.removeAttribute("tabindex");
        scroller.removeAttribute("role");
        scroller.removeAttribute("aria-label");
      }
    };
    const observer = new ResizeObserver(sync);
    observer.observe(scroller);
    observer.observe(table);
    sync();
  });

  /* Mobile drawer (<dialog>). -------------------------------------------- */
  const drawer = $("[data-drawer]");
  const toggle = $("[data-menu-toggle]");
  if (drawer && toggle) {
    const panel = $(".tp-drawer__panel", drawer);
    const submenuStack = [];
    const open = () => {
      if (drawer.open) return;
      if (typeof drawer.showModal === "function") drawer.showModal();
      else drawer.setAttribute("open", "");
      // Focusing the close button must not scroll the panel into view early.
      drawer.scrollLeft = 0;
      // Let the off-screen position take effect before starting the slide.
      if (panel) void panel.offsetWidth;
      drawer.classList.add("is-entered");
      toggle.setAttribute("aria-expanded", "true");
      document.documentElement.classList.add("has-modal");
    };
    const cleanup = () => {
      if (drawer.open) return;
      drawer.classList.remove("is-entered");
      toggle.setAttribute("aria-expanded", "false");
      document.documentElement.classList.remove("has-modal");
      while (submenuStack.length) submenuStack.at(-1)(false);
      panel?.classList.remove("is-settled");
    };
    const finishClose = () => {
      if (!drawer.open) return;
      if (typeof drawer.close === "function") drawer.close();
      else {
        drawer.removeAttribute("open");
        cleanup();
        toggle.focus();
      }
    };
    const close = () => {
      if (!drawer.open || !drawer.classList.contains("is-entered")) return;
      drawer.classList.remove("is-entered");
      const slide = !reduceMotion.matches && panel?.getAnimations?.().find((animation) => animation.transitionProperty === "transform");
      const finishSlide = () => {
        if (!drawer.classList.contains("is-entered")) finishClose();
      };
      if (slide) slide.finished.then(finishSlide, finishSlide);
      else finishClose();
    };
    drawer.addEventListener("close", cleanup);
    const dismiss = () => {
      if (!drawer.classList.contains("is-entered")) return;
      const submenu = submenuStack.at(-1);
      if (submenu) submenu(false, true);
      else close();
    };
    drawer.addEventListener("keydown", (e) => {
      if (e.key !== "Escape") return;
      e.preventDefault();
      // An open language menu closes first; the next Esc closes the drawer.
      const menu = $("details[data-dismissable][open]", drawer);
      if (menu) {
        menu.open = false;
        $("summary", menu)?.focus();
        return;
      }
      dismiss();
    });
    drawer.addEventListener("cancel", (e) => {
      if (!e.cancelable) return;
      e.preventDefault();
      dismiss();
    });
    toggle.addEventListener("click", open);
    $$("[data-menu-close]", drawer).forEach((b) => b.addEventListener("click", close));
    // Click on the backdrop (outside the panel) closes.
    drawer.addEventListener("click", (e) => {
      if (e.target === drawer) close();
    });
    // Same-page anchors close the drawer so the target is visible.
    drawer.addEventListener("click", (e) => {
      const link = e.target.closest("a[href*='#']");
      if (!link || link.pathname !== location.pathname) return;
      close();
      // A closing dialog hands focus back to the menu button: move it to the target instead
      // (only targets that opt in with tabindex, such as the booking card; no field is focused).
      const target = link.hash.length > 1 && document.getElementById(decodeURIComponent(link.hash.slice(1)));
      if (target && target.hasAttribute("tabindex")) {
        drawer.addEventListener("close", () => target.focus({ preventScroll: true }), { once: true });
      }
    });
    window.matchMedia("(min-width: 1100px)").addEventListener("change", (mq) => {
      if (mq.matches) finishClose();
    });

    // Submenus slide in over the drawer as their own panel, with a back row
    // naming the parent. Everything behind the open panel is made inert so
    // keyboard and screen-reader users stay inside it.
    const drawerActions = $$(".tp-drawer__panel > :not(.tp-drawer__head, .tp-drawer__nav)", drawer);
    const behind = (item) => [
      ...[...item.parentElement.children].filter((li) => li !== item),
      ...$$(":scope > a, :scope > .tp-submenu-toggle", item),
    ];
    $$(".menu-item-has-children", drawer).forEach((item, i) => {
      const sub = $(":scope > .sub-menu", item);
      const link = $(":scope > a", item);
      if (!sub || !link) return;
      const name = link.textContent.trim();
      sub.id = sub.id || `tp-sub-${i}`;
      sub.inert = true;
      const btn = document.createElement("button");
      btn.type = "button";
      btn.className = "tp-submenu-toggle";
      btn.setAttribute("aria-controls", sub.id);
      btn.setAttribute("aria-expanded", "false");
      btn.setAttribute("aria-label", `${cfg.openSubmenu || "Open submenu"}: ${name}`);
      btn.innerHTML =
        '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>';
      link.after(btn);

      const backItem = document.createElement("li");
      backItem.className = "tp-submenu-back";
      const back = document.createElement("button");
      back.type = "button";
      back.setAttribute("aria-label", `${cfg.closeSubmenu || "Close submenu"}: ${name}`);
      back.innerHTML =
        '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5m6-6-6 6 6 6"/></svg>';
      back.append(document.createTextNode(name));
      backItem.append(back);
      sub.prepend(backItem);

      const set = (on, returnFocus) => {
        item.classList.toggle("is-open", on);
        btn.setAttribute("aria-expanded", String(on));
        if (on) submenuStack.push(set);
        else submenuStack.pop();
        sub.inert = !on;
        behind(item).forEach((el) => (el.inert = on));
        const hasSubmenu = submenuStack.length > 0;
        drawerActions.forEach((el) => (el.inert = hasSubmenu));
        panel?.classList.toggle("has-open-submenu", hasSubmenu);
        if (on) panel?.classList.add("is-settled");
        if (on) {
          const scroller = item.closest(".sub-menu") || panel;
          if (scroller) scroller.scrollTop = 0;
          sub.scrollTop = 0;
          // Move focus into the panel at once: the toggle that had it is now inert. If the
          // panel cannot take focus yet (styles not updated), try again for a few frames.
          let tries = 0;
          const focusBack = () => {
            if (!drawer.classList.contains("is-entered") || !item.classList.contains("is-open")) return;
            back.focus({ preventScroll: true });
            if (document.activeElement !== back && ++tries < 10) requestAnimationFrame(focusBack);
          };
          focusBack();
        } else if (returnFocus) {
          btn.focus({ preventScroll: true });
        }
      };
      btn.addEventListener("click", () => set(true));
      back.addEventListener("click", () => set(false, true));
    });
  }

  /* Desktop submenus: Esc closes and returns focus. ----------------------- */
  $$(".tp-menu--desktop > .menu-item-has-children").forEach((item) => {
    const link = $(":scope > a", item);
    if (!link) return;
    link.setAttribute("aria-haspopup", "true");
    item.addEventListener("keydown", (e) => {
      if (e.key === "Escape" && item.contains(document.activeElement)) {
        link.focus();
        item.classList.add("is-dismissed");
      }
    });
    item.addEventListener("mouseleave", () => item.classList.remove("is-dismissed"));
    link.addEventListener("focus", () => item.classList.remove("is-dismissed"));
  });

  /* <details> menus (language switcher): close on outside click / Esc. ---- */
  const dismissables = $$("details[data-dismissable]");
  if (dismissables.length) {
    document.addEventListener("click", (e) => {
      dismissables.forEach((d) => {
        if (d.open && !d.contains(e.target)) d.open = false;
      });
    });
    document.addEventListener("keydown", (e) => {
      if (e.key !== "Escape") return;
      dismissables.forEach((d) => {
        if (d.open) {
          d.open = false;
          $("summary", d)?.focus();
        }
      });
    });
  }

  /* Hero slider: autoplay with pause, prev/next, keys and swipe. ---------- */
  $$("[data-hero-slider]").forEach((slider) => {
    const slides = $$("[data-hero-slide]", slider);
    if (slides.length < 2) return;
    const autoplay = slider.dataset.autoplay === "1";
    const interval = Math.max(3500, parseInt(slider.dataset.interval || "6500", 10));
    const controls = $("[data-hero-controls]", slider);
    const playBtn = $("[data-hero-play]", slider);
    const status = $("[data-hero-status]", slider);
    let index = 0;
    let timer = 0;
    let startX = null;
    let pointerPaused = false;
    let focusPaused = slider.contains(document.activeElement);
    let userPaused = false;

    const announce = () => {
      if (status)
        status.textContent = (cfg.slideStatus || "Slide %1$d of %2$d")
          .replace("%1$d", String(index + 1))
          .replace("%2$d", String(slides.length));
    };
    const show = (i, notify) => {
      index = (i + slides.length) % slides.length;
      slides.forEach((s, n) => {
        const on = n === index;
        s.classList.toggle("is-active", on);
        if (on) s.removeAttribute("aria-hidden");
        else s.setAttribute("aria-hidden", "true");
        // Lazy slides: load the next one ahead of time.
        if (n === (index + 1) % slides.length) $("img", s)?.setAttribute("loading", "eager");
      });
      if (notify) announce();
    };
    const stop = () => {
      window.clearInterval(timer);
      timer = 0;
    };
    const start = () => {
      stop();
      if (autoplay && !reduceMotion.matches && !document.hidden && !pointerPaused && !focusPaused && !userPaused) {
        timer = window.setInterval(() => show(index + 1, false), interval);
      }
    };
    const updatePlay = () => {
      if (!playBtn) return;
      playBtn.hidden = !autoplay || reduceMotion.matches;
      const label = userPaused ? cfg.play || "Play slideshow" : cfg.pause || "Pause slideshow";
      playBtn.setAttribute("aria-pressed", String(userPaused));
      playBtn.setAttribute("aria-label", label);
      playBtn.classList.toggle("is-paused", userPaused);
    };

    if (controls) controls.hidden = false;
    if (playBtn) {
      playBtn.addEventListener("click", () => {
        userPaused = !userPaused;
        updatePlay();
        start();
      });
    }
    $("[data-hero-prev]", slider)?.addEventListener("click", () => {
      show(index - 1, true);
      start();
    });
    $("[data-hero-next]", slider)?.addEventListener("click", () => {
      show(index + 1, true);
      start();
    });
    slider.addEventListener("pointerenter", (e) => {
      if (e.pointerType === "mouse") {
        pointerPaused = true;
        stop();
      }
    });
    slider.addEventListener("pointerleave", () => {
      pointerPaused = false;
      start();
    });
    slider.addEventListener("focusin", () => {
      focusPaused = true;
      stop();
    });
    slider.addEventListener("focusout", (e) => {
      if (!slider.contains(e.relatedTarget)) {
        focusPaused = false;
        start();
      }
    });
    controls?.addEventListener("keydown", (e) => {
      if (e.key === "ArrowLeft" || e.key === "ArrowRight") {
        e.preventDefault();
        show(index + (e.key === "ArrowRight" ? 1 : -1), true);
      }
    });
    slider.addEventListener("touchstart", (e) => (startX = e.touches[0]?.clientX ?? null), { passive: true });
    slider.addEventListener(
      "touchend",
      (e) => {
        if (startX === null || e.target.closest("form, a, button")) return (startX = null);
        const dx = (e.changedTouches[0]?.clientX ?? startX) - startX;
        if (Math.abs(dx) > 45) show(index + (dx < 0 ? 1 : -1), true);
        startX = null;
        start();
      },
      { passive: true },
    );
    document.addEventListener("visibilitychange", start);
    reduceMotion.addEventListener("change", () => {
      updatePlay();
      start();
    });
    updatePlay();
    show(0, false);
    start();
  });

  /* Homepage tour tabs: filter pre-rendered cards by tour type. ----------- */
  $$("[data-tour-filter]").forEach((group) => {
    const section = group.closest("section");
    const grid = section && $("[data-tour-grid]", section);
    if (!grid) return;
    const discover = $("[data-tour-discover]", section);
    const tabs = $$("button[data-filter]", group);
    const cards = $$(":scope > [data-types]", grid);
    const perTab = Math.max(1, parseInt(grid.dataset.perTab || "3", 10));

    const apply = (tab) => {
      tabs.forEach((b) => b.setAttribute("aria-pressed", String(b === tab)));
      let visible = 0;
      cards.forEach((card) => {
        const match = card.dataset.types.split(" ").includes(tab.dataset.filter);
        card.hidden = !match || visible >= perTab;
        if (!card.hidden) visible++;
      });
      if (discover) {
        discover.href = tab.dataset.archiveUrl;
        const label = $("span", discover);
        if (label) label.textContent = tab.dataset.archiveLabel;
      }
    };
    const select = (tab) => {
      if (document.startViewTransition && !reduceMotion.matches) {
        grid.style.viewTransitionName = "tp-tour-grid";
        document.startViewTransition(() => apply(tab)).finished.finally(() => (grid.style.viewTransitionName = ""));
      } else apply(tab);
    };
    tabs.forEach((tab) => tab.addEventListener("click", () => select(tab)));
    // Arrow keys move between tabs.
    group.addEventListener("keydown", (e) => {
      if (e.key !== "ArrowRight" && e.key !== "ArrowLeft") return;
      const i = tabs.indexOf(document.activeElement);
      if (i < 0) return;
      e.preventDefault();
      const next = tabs[(i + (e.key === "ArrowRight" ? 1 : -1) + tabs.length) % tabs.length];
      next.focus();
      select(next);
    });
    const active = tabs.find((b) => b.getAttribute("aria-pressed") === "true") || tabs[0];
    if (active) apply(active);
  });

  /* Accordions: one open at a time where <details name> is unsupported. -- */
  if (!("name" in HTMLDetailsElement.prototype)) {
    $$("details[name]").forEach((d) =>
      d.addEventListener("toggle", () => {
        if (!d.open) return;
        $$(`details[name="${d.getAttribute("name")}"][open]`).forEach((o) => {
          if (o !== d) o.open = false;
        });
      }),
    );
  }

  /* Card groups fade in, staggered, as they enter the viewport. ---------- */
  // A group is revealed once its top passes 92% of the viewport height, or it
  // is already above the viewport (fast scroll, anchor jump, End key), so
  // cards can never be left hidden. Groups that start on screen are skipped.
  // Story rows made of editor blocks cannot carry the attribute, so they get it here.
  $$(".tp-ourstory__row:not([data-reveal-group])").forEach((row) => row.setAttribute("data-reveal-group", ""));
  let pending = $$("[data-reveal-group]");
  if (pending.length && !reduceMotion.matches) {
    const reveal = (g) => {
      g.classList.add("is-revealed");
      // Hand transitions back to the cards (hover) once the entrance ends.
      setTimeout(() => g.classList.remove("is-pending", "is-revealed"), 600 + Math.min(g.children.length, 9) * 70 + 200);
    };
    const below = (g) => g.getBoundingClientRect().top > window.innerHeight * 0.92;
    pending = pending.filter(below);
    pending.forEach((g) => {
      [...g.children].forEach((child, i) => child.style.setProperty("--tp-i", String(Math.min(i, 8))));
      g.classList.add("is-pending");
      // Keyboard focus can reach a card before scrolling does: show the group at once.
      g.addEventListener(
        "focusin",
        () => {
          if (!pending.includes(g)) return;
          pending = pending.filter((x) => x !== g);
          reveal(g);
        },
        { once: true },
      );
    });
    let frame = 0;
    const check = () => {
      frame = 0;
      pending = pending.filter((g) => (below(g) ? true : (reveal(g), false)));
      if (!pending.length) {
        window.removeEventListener("scroll", queue);
        window.removeEventListener("resize", queue);
      }
    };
    const queue = () => {
      if (!frame) frame = requestAnimationFrame(check);
    };
    if (pending.length) {
      window.addEventListener("scroll", queue, { passive: true });
      window.addEventListener("resize", queue, { passive: true });
    }
  }

  /* Back to top. ------------------------------------------------------- */
  if (backTop) {
    backTop.addEventListener("click", () => {
      window.scrollTo({ top: 0, behavior: reduceMotion.matches ? "auto" : "smooth" });
      $("#primary")?.focus({ preventScroll: true });
    });
  }

  /* Selects that apply immediately (review sort). ----------------------- */
  $$("select[data-autosubmit]").forEach((s) => s.addEventListener("change", () => s.form?.requestSubmit()));

  /* Tour reviews: show the first four, then the rest on request. ----- */
  $$("[data-review-list]").forEach((list) => {
    const limit = Number(list.dataset.reviewList) || 4;
    const items = [...list.children].filter((li) => li.matches("li"));
    const more = list.parentElement?.querySelector(".tp-reviews__more");
    const btn = more?.querySelector("[data-review-more]");
    if (!btn || items.length <= limit) return;
    items.slice(limit).forEach((li) => { li.hidden = true; });
    more.hidden = false;
    btn.addEventListener("click", () => {
      items.forEach((li) => { li.hidden = false; });
      more.hidden = true;
      const first = items[limit].querySelector("article") || items[limit];
      first.setAttribute("tabindex", "-1");
      first.focus({ preventScroll: true });
    });
  });

  /* Review "helpful" votes, with one retry on an expired cached nonce. --- */
  document.addEventListener("click", async (e) => {
    const btn = e.target.closest("[data-helpful]");
    if (!btn || btn.disabled) return;
    const data = new FormData();
    data.set("action", "tpm9_review_helpful");
    data.set("comment_id", btn.dataset.helpful || "");
    btn.disabled = true;
    const send = () => {
      data.set("nonce", cfg.nonce || "");
      return fetch(cfg.ajaxUrl, { method: "POST", credentials: "same-origin", body: data });
    };
    try {
      let r = await send();
      if (r.status === 403) {
        const n = new FormData();
        n.set("action", "tpm9_fresh_nonces");
        const fresh = await (await fetch(cfg.ajaxUrl, { method: "POST", credentials: "same-origin", body: n })).json();
        if (fresh.success && fresh.data?.helpful) {
          cfg.nonce = fresh.data.helpful;
          r = await send();
        }
      }
      const j = await r.json();
      if (!j.success) throw new Error("vote failed");
      const count = $("[data-helpful-count]", btn);
      if (count) count.textContent = String(j.data?.count ?? btn.dataset.count ?? "0");
      const label = $("span", btn);
      if (label) label.textContent = cfg.messages?.helpfulThanks || "Thanks for your feedback";
      btn.classList.add("is-voted");
    } catch (_e) {
      btn.hidden = true;
    }
  });
  /* Announcement bar and popup (Visual editing layouts). ------------------ */
  const remembered = (key) => {
    try { return localStorage.getItem(key); } catch (_e) { return null; }
  };
  const remember = (key, value) => {
    try { localStorage.setItem(key, value); } catch (_e) { /* private mode */ }
  };

  $$("[data-announce]").forEach((bar) => {
    $("[data-announce-close]", bar)?.addEventListener("click", () => {
      bar.hidden = true;
      remember(bar.dataset.key, "1");
    });
  });

  const popup = $("[data-popup]");
  if (popup && typeof popup.showModal === "function") {
    const days = Number(popup.dataset.days) || 0;
    const seen = Number(remembered(popup.dataset.key)) || 0;
    const due = !seen || (days > 0 && Date.now() - seen > days * 864e5);
    // The corner card leaves the page usable: no backdrop, scroll lock or focus move.
    const corner = popup.classList.contains("tp-popup--corner");
    const seenNow = () => remember(popup.dataset.key, String(Date.now()));
    const close = () => {
      if (popup.open) popup.close();
    };
    popup.addEventListener("close", () => {
      if (!corner) document.documentElement.classList.remove("has-modal");
      seenNow();
    });
    $("[data-popup-close]", popup)?.addEventListener("click", close);
    popup.addEventListener("click", (e) => {
      // Following a link in the popup counts as seen, so it does not reopen on the next page.
      if (e.target.closest("a[href]")) seenNow();
      else if (!corner && e.target === popup) close();
    });
    if (corner) {
      // A non-modal dialog gets no Escape of its own. A menu or viewer on top takes it first.
      document.addEventListener("keydown", (e) => {
        if (e.key === "Escape" && popup.open && !$("dialog[open]:not([data-popup])")) close();
      });
    }
    if (due) {
      window.setTimeout(() => {
        // Never open over the mobile menu or the tour photo viewer.
        if ($("dialog[open]")) return;
        if (!corner) {
          popup.showModal();
          document.documentElement.classList.add("has-modal");
          return;
        }
        const focused = document.activeElement;
        popup.show();
        // show() focuses the close button; give focus back so typing is not interrupted.
        if (popup.contains(document.activeElement)) {
          document.activeElement.blur();
          focused?.focus({ preventScroll: true });
        }
      }, Math.max(0, Number(popup.dataset.delay) || 0) * 1000);
    }
  }

})();

// Floating buttons ride above the footer's bottom bar, so they never cover its links.
(() => {
  const bar = document.querySelector(".tp-footer__bottom");
  const floating = document.querySelector(".tp-floating");
  if (!bar || !floating) return;
  let queued = false;
  const place = () => {
    queued = false;
    floating.style.bottom = "";
    const rest = parseFloat(getComputedStyle(floating).bottom) || 0;
    const needed = window.innerHeight - bar.getBoundingClientRect().top + 8;
    if (needed > rest) floating.style.bottom = needed + "px";
  };
  const queue = () => {
    if (!queued) {
      queued = true;
      requestAnimationFrame(place);
    }
  };
  window.addEventListener("scroll", queue, { passive: true });
  window.addEventListener("resize", queue);
  window.addEventListener("load", queue);
  place();
})();
