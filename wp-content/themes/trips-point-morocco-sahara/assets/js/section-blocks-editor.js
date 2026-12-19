/* global wp, TPM9SectionBlocks */
/*
 * Registers the theme's section blocks. Each one previews the real section from the
 * server; its text and photos are edited in the Homepage panel / Customizer.
 */
(() => {
  const { registerBlockType, getBlockType } = wp.blocks;
  const { InspectorControls, useBlockProps } = wp.blockEditor;
  const { Button, PanelBody, Notice, ToggleControl } = wp.components;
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

  Object.entries(TPM9SectionBlocks.blocks).forEach(([name, settings]) => {
    if (getBlockType(name)) return;
    registerBlockType(name, {
      ...settings,
      apiVersion: settings.api_version,
      icon: "layout",
      edit: ({ clientId, attributes, setAttributes }) => h(Fragment, null,
        h(InspectorControls, null,
          h(PanelBody, { title: __("Visibility", "mde"), initialOpen: false },
            h(ToggleControl, { label: __("Hide on phones and tablets", "mde"), checked: !!attributes.hideMobile, onChange: (v) => setAttributes({ hideMobile: v }) }),
            h(ToggleControl, { label: __("Hide on desktop", "mde"), checked: !!attributes.hideDesktop, onChange: (v) => setAttributes({ hideDesktop: v }) }),
            (attributes.hideMobile || attributes.hideDesktop) ? h(Notice, { status: "info", isDismissible: false }, __("This section is hidden on the chosen screens on the live site. It always shows here in the editor.", "mde")) : null),
          h(PanelBody, { title: settings.title },
          h("p", null, settings.description),
          h("p", null, settings.group !== "home" ? __("Drag the block to move it, or delete it to remove it. Its text comes from the Customizer (blog settings) and your posts.", "mde") : __("Its text and photos are edited in the Homepage panel. Drag the block to move it, or delete it to remove the section.", "mde")),
          settings.group !== "home" ? null : h(Button, { variant: "secondary", onClick: openPanel }, __("Open Homepage panel", "mde")),
          (TPM9SectionBlocks.editable || {})[name] ? h(ConvertButton, { clientId, section: TPM9SectionBlocks.editable[name] }) : null)),
        h("div", useBlockProps({ className: "tpm9-section-block" + (attributes.backgroundColor || attributes.textColor || attributes.style ? " tpm9-section-block--styled" : "") + (attributes.hideMobile || attributes.hideDesktop ? " is-partly-hidden" : "") }),
          settings.group !== "home"
            ? h("div", { className: "tpm9-section-block__placeholder" },
              h("strong", null, settings.title), h("span", null, settings.description))
            : h(Preview, { block: name, EmptyResponsePlaceholder: () => h("p", { className: "tpm9-section-block__empty" }, __("This section has nothing to show yet.", "mde")) }))),
      save: () => null,
    });
  });
})();
