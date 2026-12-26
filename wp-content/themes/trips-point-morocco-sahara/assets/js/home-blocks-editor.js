/* global wp, TPM9HomeBlocks */
(() => {
  const { registerBlockType, getBlockType } = wp.blocks;
  const { InnerBlocks, InspectorControls, MediaUpload, MediaUploadCheck, useBlockProps } = wp.blockEditor;
  const { Button, PanelBody, RangeControl, SelectControl, TextControl, TextareaControl, ToggleControl } = wp.components;
  const { createElement: h, Fragment } = wp.element;
  const { __ } = wp.i18n;
  const ServerPreview = wp.serverSideRender.ServerSideRender || wp.serverSideRender.default || wp.serverSideRender;

  const options = (values) => values.map((value) => ({ label: value, value }));
  const fields = {
    name: [SelectControl, __("Icon", "mde"), { options: options(TPM9HomeBlocks.icons) }],
    size: [RangeControl, __("Icon size", "mde"), { min: 1, max: 128 }],
    perTab: [RangeControl, __("Tours per tab", "mde"), { min: 1, max: 12 }],
    count: [RangeControl, __("Items to show", "mde"), { min: 1, max: 12 }],
    light: [ToggleControl, __("Light logo (for dark backgrounds)", "mde")],
    interval: [RangeControl, __("Slide interval (ms)", "mde"), { min: 3500, max: 12000, step: 500 }],
    autoplay: [ToggleControl, __("Autoplay slideshow", "mde")],
    finder: [ToggleControl, __("Show the tour finder", "mde")],
    scrollLabel: [TextControl, __("Scroll label", "mde")],
    format: [SelectControl, __("Rating format", "mde"), { options: options(["badge", "trust"]) }],
    fallbackTitle: [TextControl, __("Fallback title", "mde")],
    fallbackText: [TextControl, __("Fallback text", "mde")],
    links: [TextareaControl, __("Menu links", "mde"), { rows: 12, help: __("One link per line: Label|address. Start a line with - to put it in the dropdown of the line above. The address can be a page name (about, contact), tours, or a full link. Leave empty to use the menu from Appearance → Menus.", "mde") }],
    location: [SelectControl, __("Which menu", "mde"), { options: options(["footer_tours", "footer_trips", "footer_links"]) }],
    requires: [SelectControl, __("Show when this content exists", "mde"), { options: options(["reviews", "faq", "posts"]) }],
  };

  function editBlock({ name, attributes, setAttributes }) {
    const blockProps = useBlockProps();
    const hasChildren = name === "tpm/hero" || name === "tpm/section";
    const controls = Object.entries(fields).filter(([key]) => key in attributes).map(([key, [Control, label, props]]) => {
      const valueProp = Control === ToggleControl ? "checked" : "value";
      return h(Control, { key, label, [valueProp]: attributes[key], ...props, onChange: (value) => setAttributes({ [key]: value }) });
    });
    if (name === "tpm/hero") {
      const ids = attributes.ids || [];
      controls.unshift(h(MediaUploadCheck, { key: "slides" }, h(MediaUpload, {
        allowedTypes: ["image"],
        multiple: true,
        gallery: true,
        value: ids,
        onSelect: (images) => setAttributes({ ids: images.map((image) => image.id) }),
        render: ({ open }) => h(Button, { variant: "secondary", onClick: open }, ids.length ? __("Edit slideshow images", "mde") : __("Choose slideshow images", "mde")),
      })));
    }

    if (name === "tpm/primary-menu" && TPM9HomeBlocks.menuLines) {
      controls.push(h(Button, { key: "fill", variant: "secondary", onClick: () => setAttributes({ links: TPM9HomeBlocks.menuLines }) }, __("Start from the current menu", "mde")));
    }

    return h(Fragment, null,
      !!controls.length && h(InspectorControls, null, h(PanelBody, { title: __("Block settings", "mde") }, controls)),
      h("div", blockProps, hasChildren ? h(InnerBlocks) : h(ServerPreview, { block: name, attributes }))
    );
  }

  Object.entries(TPM9HomeBlocks.blocks).forEach(([name, settings]) => {
    if (getBlockType(name)) return;
    const hasChildren = name === "tpm/hero" || name === "tpm/section";
    registerBlockType(name, {
      ...settings,
      apiVersion: settings.api_version,
      edit: editBlock,
      save: () => hasChildren ? h(InnerBlocks.Content) : null,
    });
  });
})();
