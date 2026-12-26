/* global wp, TPM9SectionBlocks */
/*
 * Registers the theme's section blocks. Each one previews the real section from the
 * server; its text and photos are edited in the Homepage panel / Customizer.
 */
(() => {
  const { registerBlockType, getBlockType } = wp.blocks;
  const { InspectorControls, useBlockProps } = wp.blockEditor;
  const { Button, PanelBody, Notice, SelectControl, ToggleControl } = wp.components;
  const { createElement: h, Fragment } = wp.element;
  const { dispatch } = wp.data;
  const { useState } = wp.element;
  const { __ } = wp.i18n;
  const Preview = wp.serverSideRender.ServerSideRender || wp.serverSideRender.default || wp.serverSideRender;

  // Icon before or after a button's label; PHP (tpm9_button_icons) draws it on the live page.
  const iconOptions = [{ label: __("No icon", "mde"), value: "" }, ...(TPM9SectionBlocks.icons || []).map((n) => ({ label: n, value: n }))];
  wp.hooks.addFilter("blocks.registerBlockType", "tpm9/button-icons", (settings, name) => name !== "core/button" ? settings
    : { ...settings, attributes: { ...settings.attributes, tpmIcon: { type: "string", default: "" }, tpmIconAfter: { type: "string", default: "" } } });
  wp.hooks.addFilter("editor.BlockEdit", "tpm9/button-icons", wp.compose.createHigherOrderComponent((BlockEdit) => (props) => {
    if (props.name !== "core/button") return h(BlockEdit, props);
    const pick = (key, label) => h(SelectControl, { label, value: props.attributes[key] || "", options: iconOptions, onChange: (v) => props.setAttributes({ [key]: v }) });
    return h(Fragment, null, h(BlockEdit, props),
      h(InspectorControls, null, h(PanelBody, { title: __("Button icon", "mde"), initialOpen: false },
        pick("tpmIcon", __("Icon before the text", "mde")), pick("tpmIconAfter", __("Icon after the text", "mde")),
        h("p", null, __("The icon shows on the live page, not here in the editor.", "mde")))));
  }, "tpm9ButtonIcons"));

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
          h(PanelBody, { title: __("Text size", "mde"), initialOpen: false },
            h(SelectControl, { label: __("Text size in this section", "mde"), value: attributes.textSize || "", onChange: (v) => setAttributes({ textSize: v }),
              options: [{ label: __("Normal", "mde"), value: "" }, { label: __("Small", "mde"), value: "small" }, { label: __("Large", "mde"), value: "large" }, { label: __("Extra large", "mde"), value: "xlarge" }] }),
            [["textSizeTablet", __("Different size on tablets", "mde")], ["textSizeMobile", __("Different size on phones", "mde")]].map(([key, label]) =>
              h(SelectControl, { key, label, value: attributes[key] || "", onChange: (v) => setAttributes({ [key]: v }),
                options: [{ label: __("Same as above", "mde"), value: "" }, { label: __("Normal", "mde"), value: "normal" }, { label: __("Small", "mde"), value: "small" }, { label: __("Large", "mde"), value: "large" }, { label: __("Extra large", "mde"), value: "xlarge" }] }))),
          h(PanelBody, { title: __("Animation", "mde"), initialOpen: false },
            h(ToggleControl, { label: __("Fade in when scrolled to", "mde"), checked: !!attributes.animate, onChange: (v) => setAttributes({ animate: v }) })),
          h(PanelBody, { title: __("Visibility", "mde"), initialOpen: false },
            h(ToggleControl, { label: __("Hide on phones", "mde"), checked: !!attributes.hideMobile, onChange: (v) => setAttributes({ hideMobile: v }) }),
            h(ToggleControl, { label: __("Hide on tablets", "mde"), checked: !!attributes.hideTablet, onChange: (v) => setAttributes({ hideTablet: v }) }),
            h(ToggleControl, { label: __("Hide on tablets and desktop", "mde"), checked: !!attributes.hideDesktop, onChange: (v) => setAttributes({ hideDesktop: v }) }),
            (attributes.hideMobile || attributes.hideTablet || attributes.hideDesktop) ? h(Notice, { status: "info", isDismissible: false }, __("This section is hidden on the chosen screens on the live site. It always shows here in the editor.", "mde")) : null),
          h(PanelBody, { title: settings.title },
          h("p", null, settings.description),
          h("p", null, settings.group === "archive" ? __("Drag the block to move it. Its content comes from your tours, tour types and destinations.", "mde") : settings.group !== "home" ? __("Drag the block to move it, or delete it to remove it. Its text comes from the Customizer (blog settings) and your posts.", "mde") : __("Its text and photos are edited in the Homepage panel. Drag the block to move it, or delete it to remove the section.", "mde")),
          settings.group !== "home" ? null : h(Button, { variant: "secondary", onClick: openPanel }, __("Open Homepage panel", "mde")),
          (TPM9SectionBlocks.editable || {})[name] ? h(ConvertButton, { clientId, section: TPM9SectionBlocks.editable[name] }) : null)),
        h("div", useBlockProps({ className: "tpm9-section-block" + (attributes.backgroundColor || attributes.textColor || attributes.style ? " tpm9-section-block--styled" : "") + (attributes.hideMobile || attributes.hideTablet || attributes.hideDesktop ? " is-partly-hidden" : "") + (attributes.textSize ? " tpm9-text-" + attributes.textSize : "") }),
          settings.group !== "home"
            ? h("div", { className: "tpm9-section-block__placeholder" },
              h("strong", null, settings.title), h("span", null, settings.description))
            : h(Preview, { block: name, EmptyResponsePlaceholder: () => h("p", { className: "tpm9-section-block__empty" }, __("This section has nothing to show yet.", "mde")) }))),
      save: () => null,
    });
  });
})();
