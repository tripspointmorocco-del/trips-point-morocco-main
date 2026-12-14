/* global wp */
(() => {
  const { registerBlockType } = wp.blocks;
  const { AlignmentControl, BlockControls, InspectorControls, MediaUpload, MediaUploadCheck, RichText, useBlockProps } = wp.blockEditor;
  const { Button, PanelBody, SelectControl } = wp.components;
  const { useSelect } = wp.data;
  const { createElement: h, Fragment } = wp.element;
  const { decodeEntities } = wp.htmlEntities;
  const { __ } = wp.i18n;

  registerBlockType("tpm/page-header", {
    apiVersion: 3,
    title: __("Page Header", "mde"),
    category: "theme",
    icon: "format-image",
    attributes: {
      text: { type: "string", default: "" },
      textAlign: { type: "string", enum: ["", "left", "center", "right"], default: "" },
      background: { type: "string", enum: ["", "sand", "paper", "night"], default: "" },
      backgroundImage: { type: "integer", default: 0 },
    },
    supports: { html: false, multiple: false, inserter: false, customClassName: false },
    edit({ attributes, setAttributes }) {
      const { background, backgroundImage, text, textAlign } = attributes;
      const { postTitle, image } = useSelect((select) => ({
        postTitle: select("core/editor")?.getEditedPostAttribute("title"),
        image: backgroundImage ? select("core").getMedia(backgroundImage) : null,
      }), [backgroundImage]);
      const fallback = typeof postTitle === "string" ? decodeEntities(postTitle) : "";
      const imageUrl = image?.media_details?.sizes?.large?.source_url || image?.source_url;
      const classes = `tp-page-header tp-page-header--${background || "sand"}${background === "night" ? " tp-page-header--dark" : ""}${imageUrl ? " tp-page-header--image" : ""}`;
      const props = useBlockProps({ className: classes });

      return h(Fragment, null,
        h(BlockControls, null, h(AlignmentControl, {
          value: textAlign,
          onChange: (value) => setAttributes({ textAlign: value || "" }),
        })),
        h(InspectorControls, null, h(PanelBody, { title: __("Background", "mde") },
          h(SelectControl, {
            label: __("Background color", "mde"),
            value: background,
            options: [
              { label: __("Theme default", "mde"), value: "" },
              { label: __("Sand", "mde"), value: "sand" },
              { label: __("Paper", "mde"), value: "paper" },
              { label: __("Night", "mde"), value: "night" },
            ],
            onChange: (value) => setAttributes({ background: value }),
          }),
          h(MediaUploadCheck, null, h(MediaUpload, {
            allowedTypes: ["image"],
            value: backgroundImage || undefined,
            onSelect: (media) => setAttributes({ backgroundImage: media.id }),
            render: ({ open }) => h(Button, { variant: "secondary", onClick: open },
              backgroundImage ? __("Replace background image", "mde") : __("Choose background image", "mde")),
          })),
          !!backgroundImage && h(Button, { variant: "tertiary", onClick: () => setAttributes({ backgroundImage: 0 }) },
            __("Remove background image", "mde"))
        )),
        h("div", props,
          imageUrl && h("img", { className: "tp-page-header__background", src: imageUrl, alt: "" }),
          h("div", { className: "tp-container" }, h(RichText, {
            className: `tp-page-header__title${textAlign ? ` has-text-align-${textAlign}` : ""}`,
            tagName: "h1",
            value: text,
            placeholder: fallback || __("Page title", "mde"),
            allowedFormats: [],
            onChange: (value) => setAttributes({ text: value }),
          }))
        )
      );
    },
    save: () => null,
  });
})();
