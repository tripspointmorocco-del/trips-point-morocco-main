/* global wp, TPM9HomePanel */
/*
 * Homepage panel: edits the homepage sections from the front page's editor sidebar.
 * Values are read from and saved to /tpm9/v1/home, which uses the same theme settings
 * as the Customizer, so nothing changes on the public site except what is edited here.
 */
(() => {
  const { registerPlugin } = wp.plugins;
  const { PluginSidebar, PluginSidebarMoreMenuItem } = wp.editor || wp.editPost;
  const { Button, PanelBody, TextControl, TextareaControl, ToggleControl, Notice, Spinner, SelectControl, ComboboxControl, FocalPointPicker } = wp.components;
  const { MediaUpload, MediaUploadCheck } = wp.blockEditor;
  const { useState, useEffect, createElement: h, Fragment } = wp.element;
  const { useSelect, dispatch } = wp.data;
  const apiFetch = wp.apiFetch;
  const { __ } = wp.i18n;

  const NAME = "tpm9-home-panel";
  const SIDEBAR = `${NAME}/home`;

  function ImageField({ label, value, onChange }) {
    const media = useSelect((select) => (value ? select("core").getMedia(value) : null), [value]);
    const url = media?.media_details?.sizes?.medium?.source_url || media?.source_url;
    return h("div", { className: "tpm9-hp__image" },
      h("div", { className: "tpm9-hp__label" }, label),
      h(MediaUploadCheck, null, h(MediaUpload, {
        allowedTypes: ["image"],
        value,
        onSelect: (item) => onChange(item.id),
        render: ({ open }) => h(Fragment, null,
          url
            ? h("button", { type: "button", className: "tpm9-hp__thumb", onClick: open, "aria-label": __("Change photo", "mde") },
              h("img", { src: url, alt: "" }))
            : null,
          h("div", { className: "tpm9-hp__row" },
            h(Button, { variant: "secondary", size: "compact", onClick: open }, value ? __("Change photo", "mde") : __("Choose photo", "mde")),
            value ? h(Button, { variant: "tertiary", size: "compact", isDestructive: true, onClick: () => onChange(0) }, __("Remove", "mde")) : null)),
      })));
  }

  // "Booking form" is supported by the link system but has no target on the homepage, so it is not offered here.
  const LINK_TYPES = [
    ["page", __("Page", "mde")], ["tour", __("Tour", "mde")], ["category", __("Category", "mde")],
    ["section", __("Section of this page", "mde")], ["whatsapp", __("WhatsApp", "mde")],
    ["email", __("Email", "mde")], ["phone", __("Phone", "mde")], ["url", __("Web address", "mde")],
  ];
  const SECTIONS = [["tours", __("Tours", "mde")], ["photo-gallery", __("Photo gallery", "mde")]];

  /* A button's destination: chosen by name, saved by ID, so it survives a changed web address. */
  function LinkField({ field, value, onChange }) {
    const ref = value || null;
    const [resolved, setResolved] = useState(null);
    const [options, setOptions] = useState([]);
    const [search, setSearch] = useState("");

    useEffect(() => {
      if (!ref) { setResolved(null); return undefined; }
      let live = true;
      apiFetch({ path: "/tpm9/v1/link-resolve", method: "POST", data: { ref } })
        .then((res) => { if (live) setResolved(res); })
        .catch(() => { if (live) setResolved(null); });
      return () => { live = false; };
    }, [JSON.stringify(ref)]);

    const searchable = ref && ["page", "tour", "category"].includes(ref.type);
    useEffect(() => {
      if (!searchable) return undefined;
      let live = true;
      const timer = setTimeout(() => {
        apiFetch({ path: `/tpm9/v1/link-search?type=${ref.type}&q=${encodeURIComponent(search)}` })
          .then((res) => { if (live) setOptions(res.map((item) => ({ value: item.tax ? `${item.tax}:${item.id}` : String(item.id), label: item.title }))); })
          .catch(() => { if (live) setOptions([]); });
      }, 250);
      return () => { live = false; clearTimeout(timer); };
    }, [ref && ref.type, search]);

    const setType = (type) => {
      if (!type) { onChange(null); return; }
      if (type === "booking" || type === "whatsapp") onChange({ type });
      else if (type === "section") onChange({ type, value: SECTIONS[0][0] });
      else onChange({ type, ...(["email", "phone", "url"].includes(type) ? { value: "" } : { id: 0 }) });
      setSearch("");
    };

    let picker = null;
    if (searchable) {
      const current = ref.type === "category" ? `${ref.tax || ""}:${ref.id || ""}` : String(ref.id || "");
      picker = h(ComboboxControl, {
        label: __("Choose by name", "mde"),
        value: ref.id ? current : null,
        options,
        onFilterValueChange: setSearch,
        onChange: (val) => {
          if (!val) return;
          if (ref.type === "category") { const [tax, id] = String(val).split(":"); onChange({ type: "category", tax, id: parseInt(id, 10) }); }
          else onChange({ type: ref.type, id: parseInt(val, 10) });
        },
        __nextHasNoMarginBottom: true,
      });
    } else if (ref && ref.type === "section") {
      picker = h(SelectControl, { label: __("Section", "mde"), value: ref.value, options: SECTIONS.map(([value, label]) => ({ value, label })), onChange: (val) => onChange({ type: "section", value: val }), __nextHasNoMarginBottom: true });
    } else if (ref && ["email", "phone", "url"].includes(ref.type)) {
      picker = h(TextControl, { label: ref.type === "email" ? __("Email address", "mde") : ref.type === "phone" ? __("Phone number", "mde") : __("Web address", "mde"), value: ref.value || "", type: ref.type === "url" ? "url" : "text", onChange: (val) => onChange({ type: ref.type, value: val }), __nextHasNoMarginBottom: true });
    }

    return h("div", { className: "tpm9-hp__link" },
      h("div", { className: "tpm9-hp__label" }, field.label),
      h("p", { className: "tpm9-hp__note", style: { marginBottom: 8 } }, ref
        ? __("Override: this button goes where you choose below.", "mde")
        : (field.legacy
          ? __("Default: uses the address saved earlier in the Customizer", "mde") + " (" + field.legacy + ")."
          : __("Default: ", "mde") + field.built_in + "."),
      ),
      h(SelectControl, {
        label: __("Send visitors to", "mde"), value: ref ? ref.type : "",
        options: [{ value: "", label: __("Default destination", "mde") }, ...LINK_TYPES.map(([value, label]) => ({ value, label }))],
        onChange: setType, __nextHasNoMarginBottom: true,
      }),
      picker ? h("div", { style: { marginTop: 8 } }, picker) : null,
      ref && resolved ? (resolved.status === "ok"
        ? h("p", { className: "tpm9-hp__note", style: { marginTop: 8 } }, __("Goes to: ", "mde"), h("strong", null, resolved.label || resolved.url), resolved.url ? h("span", { style: { display: "block", wordBreak: "break-all" } }, resolved.url) : null)
        : resolved.status === "missing"
          ? h(Notice, { status: "warning", isDismissible: false }, resolved.label + " " + __("The button uses its default destination until you fix this.", "mde"))
          : h("p", { className: "tpm9-hp__note", style: { marginTop: 8 } }, __("Choose a destination.", "mde"))) : null,
      ref ? h(Button, { variant: "tertiary", size: "compact", onClick: () => onChange(null), style: { marginTop: 8 } }, __("Reset to default", "mde")) : null);
  }

  /* Focal point: the part of the photo that stays in view when it is cropped (wide screens or phones). */
  function FocusField({ field, value, onChange, imageId }) {
    const media = useSelect((select) => (imageId ? select("core").getMedia(imageId) : null), [imageId]);
    const url = media?.media_details?.sizes?.large?.source_url || media?.source_url;
    const [x, y] = value ? value.split(",").map((n) => parseInt(n, 10) / 100) : [0.5, 0.5];
    return h("div", { className: "tpm9-hp__focus" },
      h("div", { className: "tpm9-hp__label" }, field.label),
      !url
        ? h("p", { className: "tpm9-hp__note" }, __("Choose the photo first.", "mde"))
        : h(Fragment, null,
          h(FocalPointPicker, {
            url, value: { x, y },
            onChange: (point) => onChange(`${Math.round(point.x * 100)},${Math.round(point.y * 100)}`),
            __nextHasNoMarginBottom: true,
          }),
          h("p", { className: "tpm9-hp__note", style: { margin: "8px 0" } }, value
            ? __("Set.", "mde") + (field.mobile ? " " + __("Phones use this point.", "mde") : "")
            : (field.mobile ? __("Not set: phones use the point above.", "mde") : __("Not set: the photo is centred as before.", "mde"))),
          value ? h(Button, { variant: "tertiary", size: "compact", onClick: () => onChange("") }, __("Reset", "mde")) : null));
  }

  function Field({ field, value, onChange, values }) {
    const common = { label: field.label, value: value ?? "", onChange, __nextHasNoMarginBottom: true };
    switch (field.type) {
      case "textarea":
        return h(TextareaControl, { ...common, rows: 3 });
      case "toggle":
        return h(ToggleControl, { label: field.label, checked: !!value, onChange, __nextHasNoMarginBottom: true });
      case "number":
        return h(TextControl, { ...common, type: "number", min: 1, max: 12, onChange: (v) => onChange(parseInt(v, 10) || 0) });
      case "url":
        return h(TextControl, { ...common, type: "url" });
      case "image":
        return h(ImageField, { label: field.label, value, onChange });
      case "link":
        return h(LinkField, { field, value, onChange });
      case "focus":
        return h(FocusField, { field, value, onChange, imageId: values && values[field.image_field] });
      default:
        return h(TextControl, common);
    }
  }

  // Runs of consecutive "details" fields (a photo's focal point, phone photo, description) share one collapsed box.
  function groupFields(fields) {
    const items = [];
    fields.forEach((field) => {
      const last = items[items.length - 1];
      if (field.details && last && last.details) last.details.push(field);
      else items.push(field.details ? { details: [field] } : { field });
    });
    return items;
  }

  function OrderList({ order, sections, onChange }) {
    const move = (index, step) => {
      const next = order.slice();
      const target = index + step;
      if (target < 0 || target >= next.length) return;
      [next[index], next[target]] = [next[target], next[index]];
      onChange(next);
    };
    return h("ol", { className: "tpm9-hp__order" }, order.map((slug, i) =>
      h("li", { key: slug },
        h("span", null, sections[slug] || slug),
        h("span", { className: "tpm9-hp__row" },
          h(Button, { icon: "arrow-up-alt2", size: "small", disabled: i === 0, label: __("Move up", "mde"), onClick: () => move(i, -1) }),
          h(Button, { icon: "arrow-down-alt2", size: "small", disabled: i === order.length - 1, label: __("Move down", "mde"), onClick: () => move(i, 1) })))));
  }

  function HomePanel() {
    const [data, setData] = useState(null);
    const [values, setValues] = useState({});
    const [order, setOrder] = useState([]);
    const [changed, setChanged] = useState({});
    const [orderChanged, setOrderChanged] = useState(false);
    const [status, setStatus] = useState({ type: "", text: "" });
    const [saving, setSaving] = useState(false);
    const [confirming, setConfirming] = useState("");
    const [switching, setSwitching] = useState(false);

    useEffect(() => {
      apiFetch({ path: "/tpm9/v1/home" })
        .then((res) => { setData(res); setValues(res.values); setOrder(res.order); })
        .catch(() => setStatus({ type: "error", text: __("The homepage settings could not be loaded. Reload the page and try again.", "mde") }));
    }, []);

    const dirty = orderChanged || Object.keys(changed).length > 0;

    useEffect(() => {
      if (!dirty) return undefined;
      const warn = (event) => { event.preventDefault(); event.returnValue = ""; };
      window.addEventListener("beforeunload", warn);
      return () => window.removeEventListener("beforeunload", warn);
    }, [dirty]);

    const setValue = (id, value) => {
      setValues((current) => ({ ...current, [id]: value }));
      setChanged((current) => ({ ...current, [id]: true }));
      setStatus({ type: "", text: "" });
    };

    const save = () => {
      setSaving(true);
      const payload = {};
      Object.keys(changed).forEach((id) => { payload[id] = values[id]; });
      apiFetch({ path: "/tpm9/v1/home", method: "POST", data: { values: payload, ...(orderChanged ? { order } : {}) } })
        .then((res) => {
          setValues(res.values); setOrder(res.order); setChanged({}); setOrderChanged(false);
          setStatus({ type: "success", text: __("Saved. The homepage is updated.", "mde") });
          dispatch("core/notices").createSuccessNotice(__("Homepage saved.", "mde"), { type: "snackbar" });
        })
        .catch((error) => setStatus({ type: "error", text: error?.message || __("Saving failed. Nothing was changed.", "mde") }))
        .finally(() => setSaving(false));
    };

    const switchLayout = (action) => {
      setSwitching(true);
      apiFetch({ path: "/tpm9/v1/home/layout", method: "POST", data: { action } })
        .then(() => window.location.reload())
        .catch((error) => { setSwitching(false); setConfirming(""); setStatus({ type: "error", text: error?.message || __("The layout could not be changed. Nothing was changed.", "mde") }); });
    };

    const blocksMode = data?.mode === "blocks";
    const layoutBox = data ? h(PanelBody, { key: "layout-mode", title: __("Page layout", "mde"), initialOpen: true },
      h("p", { className: "tpm9-hp__note" }, blocksMode
        ? __("This page is built from blocks. Click the + button to add a section, drag blocks to reorder them, and delete a block to remove its section. Use the sections below to edit their text and photos.", "mde")
        : __("The homepage uses the classic layout: its order and show/hide switches are set below. Build it from blocks to add, remove and reorder sections right on the page.", "mde")),
      confirming
        ? h(Fragment, null,
          h("p", { className: "tpm9-hp__note" }, confirming === "build"
            ? __("This replaces this page's content with one block per current homepage section. The look stays the same, and the old content is kept as a backup and in revisions.", "mde")
            : __("This removes the section blocks and returns to the classic layout.", "mde")),
          h("div", { className: "tpm9-hp__row" },
            h(Button, { variant: "primary", isBusy: switching, disabled: switching, onClick: () => switchLayout(confirming) }, __("Confirm", "mde")),
            h(Button, { variant: "tertiary", disabled: switching, onClick: () => setConfirming("") }, __("Cancel", "mde"))))
        : h(Button, { variant: "secondary", disabled: dirty, onClick: () => setConfirming(blocksMode ? "reset" : "build") },
          blocksMode ? __("Return to classic layout", "mde") : __("Build from current homepage", "mde")),
      dirty && !confirming ? h("p", { className: "tpm9-hp__note" }, __("Save your changes first.", "mde")) : null) : null;

    const header = h("div", { className: "tpm9-hp__bar" },
      h(Button, { variant: "primary", onClick: save, disabled: !dirty || saving, isBusy: saving }, saving ? __("Saving…", "mde") : __("Save homepage", "mde")),
      h(Button, { variant: "tertiary", href: TPM9HomePanel.homeUrl, target: "_blank", rel: "noopener" }, __("View homepage", "mde")),
      dirty ? h("span", { className: "tpm9-hp__dirty" }, __("Unsaved changes", "mde")) : null);

    return h(Fragment, null,
      h("style", null, `
        .tpm9-hp__bar{position:sticky;top:0;z-index:2;display:flex;flex-wrap:wrap;align-items:center;gap:8px;padding:12px 16px;background:#fff;border-bottom:1px solid #ddd}
        .tpm9-hp__dirty{font-size:12px;color:#8a4b00}
        .tpm9-hp__field{margin-bottom:16px}
        .tpm9-hp__label{font-size:11px;font-weight:500;text-transform:uppercase;margin-bottom:8px}
        .tpm9-hp__row{display:flex;gap:8px;align-items:center}
        .tpm9-hp__thumb{display:block;width:100%;padding:0;border:1px solid #ddd;background:none;cursor:pointer;margin-bottom:8px}
        .tpm9-hp__thumb img{display:block;width:100%;height:120px;object-fit:cover}
        .tpm9-hp__order{margin:0;padding:0;list-style:none}
        .tpm9-hp__order li{display:flex;justify-content:space-between;align-items:center;padding:4px 0;border-bottom:1px solid #eee}
        .tpm9-hp__note{margin:0 0 16px;font-size:12px;color:#50575e}
        .tpm9-hp__details{margin:0 0 16px;padding:8px 12px;border:1px solid #ddd;border-radius:2px}
        .tpm9-hp__details>summary{cursor:pointer;font-size:12px;font-weight:500}
        .tpm9-hp__details .tpm9-hp__field{margin-top:12px}
      `),
      header,
      status.text ? h("div", { style: { padding: "12px 16px 0" } }, h(Notice, { status: status.type, isDismissible: false }, status.text)) : null,
      !data && !status.text ? h("div", { style: { padding: 24, textAlign: "center" } }, h(Spinner)) : null,
      data ? h(Fragment, null,
        h("p", { className: "tpm9-hp__note", style: { padding: "12px 16px 0" } },
          __("These are the same settings as Appearance → Customize, so either place works. Colours, fonts, menu and footer are still in the Customizer.", "mde")),
        layoutBox,
        data.schema.map((group, index) => h(PanelBody, { key: group.id, title: group.title, initialOpen: false },
          group.id === "layout" && !blocksMode ? h(Fragment, null,
            h("div", { className: "tpm9-hp__label" }, __("Order below the hero", "mde")),
            h(OrderList, { order, sections: data.sections, onChange: (next) => { setOrder(next); setOrderChanged(true); } }),
            h("div", { style: { height: 16 } })) : null,
          groupFields(group.fields.filter((field) => !(blocksMode && group.id === "layout" && field.id.startsWith("mde_show_")))).map((item) => item.details
            ? h("details", { key: item.details[0].id, className: "tpm9-hp__details" },
              h("summary", null, __("Photo details: focal point, phone photo, description", "mde")),
              item.details.map((field) => h("div", { key: field.id, className: "tpm9-hp__field" },
                h(Field, { field, value: values[field.id], values, onChange: (value) => setValue(field.id, value) }))))
            : h("div", { key: item.field.id, className: "tpm9-hp__field" },
              h(Field, { field: item.field, value: values[item.field.id], values, onChange: (value) => setValue(item.field.id, value) })))))) : null);
  }

  registerPlugin(NAME, {
    icon: "admin-home",
    render: () => h(Fragment, null,
      h(PluginSidebarMoreMenuItem, { target: "home" }, __("Homepage panel", "mde")),
      h(PluginSidebar, { name: "home", title: __("Homepage panel", "mde"), icon: "admin-home" }, h(HomePanel))),
  });

  // Open the panel once when the front page is edited, so the owner finds it.
  wp.domReady(() => {
    try {
      if (!sessionStorage.getItem(`${NAME}-opened`)) {
        sessionStorage.setItem(`${NAME}-opened`, "1");
        dispatch("core/edit-post").openGeneralSidebar(SIDEBAR);
      }
    } catch (e) { /* storage blocked: the sidebar is still in the toolbar */ }
  });
})();
