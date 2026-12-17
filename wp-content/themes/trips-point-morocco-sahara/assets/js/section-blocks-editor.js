/* global wp, TPM9SectionBlocks */
/*
 * Registers the theme's section blocks. Each one previews the real section from the
 * server; its text and photos are edited in the Homepage panel / Customizer.
 */
(() => {
  const { registerBlockType, getBlockType } = wp.blocks;
  const { InspectorControls, useBlockProps } = wp.blockEditor;
  const { Button, PanelBody, Notice } = wp.components;
  const { createElement: h, Fragment } = wp.element;
  const { dispatch } = wp.data;
  const { useState } = wp.element;
  const { __ } = wp.i18n;
  const Preview = wp.serverSideRender.ServerSideRender || wp.serverSideRender.default || wp.serverSideRender;

  const openPanel = () => {
    try { dispatch("core/edit-post").openGeneralSidebar(TPM9SectionBlocks.panelSlot); } catch (e) { /* panel not on this screen */ }
  };

  // Turns a section into ordinary blocks (headings, paragraphs, images, links) you can type into.
  const ConvertButton = ({ clientId, section }) => {
    const [state, setState] = useState({ busy: false, error: "" });
    const convert = () => {
      setState({ busy: true, error: "" });
      wp.apiFetch({ path: "/tpm9/v1/editable/" + section })
        .then((res) => {
          const blocks = wp.blocks.parse(res.markup || "");
          if (!blocks.length || blocks.some((b) => b.isValid === false)) throw new Error(__("The section could not be converted.", "mde"));
          dispatch("core/block-editor").replaceBlocks(clientId, blocks);
        })
        .catch((e) => setState({ busy: false, error: (e && e.message) || __("The section could not be converted.", "mde") }));
    };
    return h(Fragment, null,
      h("p", null, __("Want to type straight into the page? Convert this section to ordinary blocks. The look stays the same; Ctrl+Z undoes it. Afterwards its text is edited here, not in the Homepage panel.", "mde")),
      h(Button, { variant: "primary", isBusy: state.busy, disabled: state.busy, onClick: convert }, __("Convert to editable blocks", "mde")),
      state.error ? h(Notice, { status: "error", isDismissible: false }, state.error) : null);
  };

  // Sample tour used to preview the Single tour layout. Remembered in this browser only.
  const SAMPLE_KEY = "tpm9TourSample";
  const samples = TPM9SectionBlocks.tourSamples || [];
  const validSample = (id) => samples.some((s) => s.id === id);
  let storedSample = 0;
  try { storedSample = parseInt(window.localStorage.getItem(SAMPLE_KEY), 10) || 0; } catch (e) { /* storage blocked */ }
  const initialSample = validSample(storedSample) ? storedSample : (TPM9SectionBlocks.tourDefault || 0);
  if (!wp.data.select("tpm9/tour-sample")) {
    wp.data.register(wp.data.createReduxStore("tpm9/tour-sample", {
      reducer: (state = { id: initialSample }, action) => (action.type === "SET" ? { id: action.id } : state),
      actions: {
        setSample: (id) => {
          try { window.localStorage.setItem(SAMPLE_KEY, String(id)); } catch (e) { /* storage blocked */ }
          return { type: "SET", id };
        },
      },
      selectors: { getSample: (state) => state.id },
    }));
  }

  // One tour section rendered from the chosen sample tour through the real template part.
  const TourPreview = ({ name, settings }) => {
    const id = wp.data.useSelect((select) => select("tpm9/tour-sample").getSample(), []);
    const [state, setState] = useState({ loading: true, html: "", error: "" });
    wp.element.useEffect(() => {
      if (!id) { setState({ loading: false, html: "", error: "" }); return undefined; }
      let live = true;
      setState((prev) => ({ ...prev, loading: true, error: "" }));
      wp.apiFetch({ path: "/tpm9/v1/tour-preview?tour=" + id + "&section=" + encodeURIComponent(name.replace("tpm/", "")) })
        .then((res) => { if (live) setState({ loading: false, html: res.html || "", error: "" }); })
        .catch((e) => { if (live) setState({ loading: false, html: "", error: (e && e.message) || __("The preview could not be loaded.", "mde") }); });
      return () => { live = false; };
    }, [id, name]);
    const sample = samples.find((s) => s.id === id);
    if (!sample) {
      return h("div", { className: "tpm9-section-block__placeholder" },
        h("strong", null, settings.title),
        h("span", null, samples.length ? settings.description : __("No tour is available to preview yet.", "mde")));
    }
    if (state.error) return h(Notice, { status: "warning", isDismissible: false }, state.error);
    if (!state.loading && !state.html) {
      return h("p", { className: "tpm9-section-block__empty" }, __("This section has nothing to show for the chosen tour.", "mde"));
    }
    // inert: nothing in a preview can be clicked, submitted or focused.
    return h("div", { className: "tpm9-tour-preview" + (state.loading ? " is-loading" : ""), inert: "", "aria-busy": state.loading ? "true" : "false", dangerouslySetInnerHTML: { __html: state.html } });
  };

  // What the editor can do from a selected tour section, and where each choice saves.
  const TourActions = ({ name }) => {
    const id = wp.data.useSelect((select) => select("tpm9/tour-sample").getSample(), []);
    const sample = samples.find((s) => s.id === id);
    const layoutId = wp.data.select("core/editor").getCurrentPostId();
    const contentUrl = sample
      ? sample.edit + (sample.edit.indexOf("?") === -1 ? "?" : "&") + "tpm9_return=" + layoutId + "&tpm9_select=" + encodeURIComponent(name)
      : "";
    return h(Fragment, null,
      h("p", null, h("strong", null, __("Edit content", "mde")), " — ", __("this tour only. Text, photos and prices change just the tour you open.", "mde")),
      sample ? h(Button, { variant: "secondary", href: contentUrl }, __("Edit content of", "mde") + " " + sample.title) : null,
      h("p", null, h("strong", null, __("Edit layout", "mde")), " — ", __("all tours. Move or remove this section here, then publish the layout.", "mde")),
      h("p", null, h("strong", null, __("Edit global style", "mde")), " — ", __("the entire site. Colors, fonts and labels.", "mde")),
      TPM9SectionBlocks.customizeUrl
        ? h(Button, { variant: "secondary", href: TPM9SectionBlocks.customizeUrl }, __("Open site style", "mde"))
        : h("p", { className: "description" }, __("Site style is managed by an administrator.", "mde")));
  };

  Object.entries(TPM9SectionBlocks.blocks).forEach(([name, settings]) => {
    if (getBlockType(name)) return;
    registerBlockType(name, {
      ...settings,
      apiVersion: settings.api_version,
      icon: "layout",
      edit: ({ clientId }) => h(Fragment, null,
        h(InspectorControls, null, h(PanelBody, { title: settings.title },
          h("p", null, settings.description),
          h("p", null, settings.group === "tour" ? __("Shared by all tours. The preview shows the tour chosen under Preview with a tour in the document settings; each tour's own text is edited in that tour.", "mde") : settings.group !== "home" ? __("Drag the block to move it, or delete it to remove it. Its text comes from the Customizer (blog settings) and your posts.", "mde") : __("Its text and photos are edited in the Homepage panel. Drag the block to move it, or delete it to remove the section.", "mde")),
          settings.group === "tour" ? h(TourActions, { name }) : null,
          settings.group !== "home" ? null : h(Button, { variant: "secondary", onClick: openPanel }, __("Open Homepage panel", "mde")),
          (TPM9SectionBlocks.editable || {})[name] ? h(ConvertButton, { clientId, section: TPM9SectionBlocks.editable[name] }) : null)),
        h("div", useBlockProps({ className: "tpm9-section-block" }),
          settings.group === "tour" ? h(TourPreview, { name, settings }) : settings.group !== "home"
            ? h("div", { className: "tpm9-section-block__placeholder" },
              h("strong", null, settings.title), h("span", null, settings.description))
            : h(Preview, { block: name, EmptyResponsePlaceholder: () => h("p", { className: "tpm9-section-block__empty" }, __("This section has nothing to show yet.", "mde")) }))),
      save: () => null,
    });
  });
})();
