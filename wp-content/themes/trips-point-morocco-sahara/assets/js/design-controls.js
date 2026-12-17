/* global wp, TPM9DesignControls */
/* Contrast warnings under the footer colour controls. They never block a change. */
(() => {
  const cfg = TPM9DesignControls;
  const lum = (hex) => {
    let h = hex.replace("#", "");
    if (h.length === 3) h = h.split("").map((c) => c + c).join("");
    const [r, g, b] = [0, 2, 4].map((i) => {
      const c = parseInt(h.substr(i, 2), 16) / 255;
      return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
    });
    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
  };
  const ratio = (a, b) => {
    const [x, y] = [lum(a), lum(b)];
    return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05);
  };
  wp.customize.bind("ready", () => {
    const api = wp.customize;
    const note = (id) => {
      const control = api.control(id);
      if (!control) return null;
      let el = control.container.find(".tpm9-contrast-warning");
      if (!el.length) {
        el = jQuery('<p class="tpm9-contrast-warning" role="status" style="color:#8a1f11;font-weight:600;margin:.5em 0 0"></p>');
        control.container.append(el);
      }
      return el;
    };
    const update = () => {
      const bg = api("mde_footer_bg")() || cfg.defaults.bg;
      const accent = api("mde_footer_accent")() || cfg.defaults.accent;
      const bgNote = note("mde_footer_bg");
      const accNote = note("mde_footer_accent");
      if (bgNote) bgNote.text(ratio("#ffffff", bg) < 4.5 ? cfg.text.textLow : "");
      if (accNote) accNote.text(ratio(accent, bg) < 4.5 ? cfg.text.accentLow : "");
    };
    ["mde_footer_bg", "mde_footer_accent"].forEach((id) => api(id, (setting) => setting.bind(update)));
    update();

    // Component colours are ignored when they would be hard to read, so say so as it happens.
    (cfg.componentColors || []).forEach((id) => {
      const el = note(id);
      const check = () => {
        const value = api(id)();
        const bgs = [api("mde_color_cream")() || cfg.defaults.cream, api("mde_color_sand")() || cfg.defaults.sand, "#ffffff"];
        const low = value && bgs.some((bg) => ratio(value, bg) < 4.5);
        if (el) el.text(low ? cfg.text.componentLow : "");
      };
      api(id, (setting) => setting.bind(check));
      ["mde_color_cream", "mde_color_sand"].forEach((dep) => api(dep, (setting) => setting.bind(check)));
      check();
    });

    // Font weight warnings under the body and heading font controls.
    const fw = window.TPM9FontWarnings;
    if (fw) {
      fw.controls.forEach((id) => {
        const control = api.control(id);
        if (!control) return;
        const el = jQuery('<p class="tpm9-font-warning" role="status" style="color:#8a1f11;font-weight:600;margin:.5em 0 0"></p>');
        control.container.append(el);
        const show = () => el.text(fw.warnings[api(id)()] || "");
        api(id, (setting) => setting.bind(show));
        show();
      });
    }

    // One button puts every tablet and phone value back to "same as larger screens".
    const last = api.control(cfg.overrides[cfg.overrides.length - 1]);
    if (last) {
      const wrap = jQuery('<li class="customize-control"><button type="button" class="button"></button><p class="description" role="status" style="margin:.5em 0 0"></p></li>');
      wrap.find("button").text(cfg.resetLabel).on("click", () => {
        cfg.overrides.forEach((id) => { if (api(id)) api(id).set("inherit"); });
        wrap.find(".description").text(cfg.resetDone);
      });
      last.container.after(wrap);
    }
  });
})();
