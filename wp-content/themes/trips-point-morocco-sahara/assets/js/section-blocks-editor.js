/* global wp, TPM9SectionBlocks */
/*
 * Registers the theme's section blocks. Each one previews the real section from the
 * server; its text and photos are edited in the Homepage panel / Customizer.
 */
(() => {
  const { registerBlockType, getBlockType } = wp.blocks;
  const { InspectorControls, useBlockProps } = wp.blockEditor;
  const { Button, PanelBody } = wp.components;
  const { createElement: h, Fragment } = wp.element;
  const { dispatch } = wp.data;
  const { __ } = wp.i18n;
  const Preview = wp.serverSideRender.ServerSideRender || wp.serverSideRender.default || wp.serverSideRender;

  const openPanel = () => {
    try { dispatch("core/edit-post").openGeneralSidebar(TPM9SectionBlocks.panelSlot); } catch (e) { /* panel not on this screen */ }
  };

  Object.entries(TPM9SectionBlocks.blocks).forEach(([name, settings]) => {
    if (getBlockType(name)) return;
    registerBlockType(name, {
      ...settings,
      apiVersion: settings.api_version,
      icon: "layout",
      edit: () => h(Fragment, null,
        h(InspectorControls, null, h(PanelBody, { title: settings.title },
          h("p", null, settings.description),
          h("p", null, settings.group !== "home" ? __("Drag the block to move it, or delete it to remove it. Its text comes from the Customizer (blog settings) and your posts.", "mde") : __("Its text and photos are edited in the Homepage panel. Drag the block to move it, or delete it to remove the section.", "mde")),
          settings.group !== "home" ? null : h(Button, { variant: "secondary", onClick: openPanel }, __("Open Homepage panel", "mde")))),
        h("div", useBlockProps({ className: "tpm9-section-block" }),
          settings.group !== "home"
            ? h("div", { className: "tpm9-section-block__placeholder" },
              h("strong", null, settings.title), h("span", null, settings.description))
            : h(Preview, { block: name, EmptyResponsePlaceholder: () => h("p", { className: "tpm9-section-block__empty" }, __("This section has nothing to show yet.", "mde")) }))),
      save: () => null,
    });
  });
})();
