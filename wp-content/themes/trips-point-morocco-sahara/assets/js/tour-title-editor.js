/* global wp */
(() => {
  const { registerBlockType } = wp.blocks;
  const { AlignmentControl, BlockControls, InspectorControls, RichText, useBlockProps } = wp.blockEditor;
  const { Button, PanelBody } = wp.components;
  const { useSelect } = wp.data;
  const { createElement: h, Fragment } = wp.element;
  const { decodeEntities } = wp.htmlEntities;
  const { __ } = wp.i18n;

  registerBlockType("tpm/tour-title", {
    apiVersion: 3,
    title: __("Tour Title", "mde"),
    category: "theme",
    icon: "heading",
    attributes: {
      text: { type: "string", default: "" },
      textAlign: { type: "string", enum: ["", "left", "center", "right"], default: "" },
    },
    supports: { html: false, multiple: false, inserter: false, customClassName: false },
    edit({ attributes, setAttributes }) {
      const postTitle = useSelect((select) => select("core/editor")?.getEditedPostAttribute("title"), []);
      const fallback = typeof postTitle === "string" ? decodeEntities(postTitle) : __("Tour name", "mde");
      const alignClass = attributes.textAlign ? ` has-text-align-${attributes.textAlign}` : "";
      const props = useBlockProps({ className: `tpm92-title${alignClass}` });

      return h(Fragment, null,
        h(BlockControls, null, h(AlignmentControl, {
          value: attributes.textAlign,
          onChange: (textAlign) => setAttributes({ textAlign: textAlign || "" }),
        })),
        h(InspectorControls, null, h(PanelBody, { title: __("Tour Title", "mde") },
          h("p", null, __("Edit the heading on the tour page. Clearing this field uses the tour name.", "mde")),
          h(Button, {
            variant: "secondary",
            disabled: !attributes.text,
            onClick: () => setAttributes({ text: "" }),
          }, __("Use tour name", "mde"))
        )),
        h(RichText, {
          ...props,
          tagName: "h1",
          value: attributes.text,
          placeholder: fallback || __("Tour name", "mde"),
          allowedFormats: [],
          onChange: (text) => setAttributes({ text }),
        })
      );
    },
    save: () => null,
  });
})();
