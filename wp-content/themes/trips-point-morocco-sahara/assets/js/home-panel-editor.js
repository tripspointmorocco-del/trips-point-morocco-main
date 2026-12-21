/* global wp, TPM9HomePanel */
/*
 * Homepage panel: edits the homepage sections from the front page's editor sidebar.
 * Values are read from and saved to /tpm9/v1/home, which uses the same theme settings
 * as the Customizer, so nothing changes on the public site except what is edited here.
 */
(() => {
  const { registerPlugin } = wp.plugins;
  const { PluginSidebar, PluginSidebarMoreMenuItem } = wp.editor || wp.editPost;
  const { Button, PanelBody, TextControl, TextareaControl, ToggleControl, Notice, Spinner } = wp.components;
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

  function Field({ field, value, onChange }) {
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
      default:
        return h(TextControl, common);
    }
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
      apiFetch({ path: "/tpm9/v1/home?post=" + TPM9HomePanel.frontPageId })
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
      apiFetch({ path: "/tpm9/v1/home/layout", method: "POST", data: { action, post: TPM9HomePanel.frontPageId } })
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
      `),
      header,
      status.text ? h("div", { style: { padding: "12px 16px 0" } }, h(Notice, { status: status.type, isDismissible: false }, status.text)) : null,
      !data && !status.text ? h("div", { style: { padding: 24, textAlign: "center" } }, h(Spinner)) : null,
      data ? h(Fragment, null,
        h("p", { className: "tpm9-hp__note", style: { padding: "12px 16px 0" } },
          __("These are the same settings as Appearance → Customize, so either place works. Colours, fonts, menu and footer are still in the Customizer.", "mde")),
        TPM9HomePanel.isTranslation ? h("p", { className: "tpm9-hp__note", style: { padding: "0 16px" } },
          __("This is another language's homepage. The text fields below are shared by every language. To translate this page: build it from blocks, press Convert to editable blocks on each section, then edit the text here.", "mde")) : null,
        layoutBox,
        data.schema.map((group, index) => h(PanelBody, { key: group.id, title: group.title, initialOpen: false },
          group.id === "layout" && !blocksMode ? h(Fragment, null,
            h("div", { className: "tpm9-hp__label" }, __("Order below the hero", "mde")),
            h(OrderList, { order, sections: data.sections, onChange: (next) => { setOrder(next); setOrderChanged(true); } }),
            h("div", { style: { height: 16 } })) : null,
          group.fields.filter((field) => !(blocksMode && group.id === "layout" && field.id.startsWith("mde_show_"))).map((field) => h("div", { key: field.id, className: "tpm9-hp__field" },
            h(Field, { field, value: values[field.id], onChange: (value) => setValue(field.id, value) })))))) : null);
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
