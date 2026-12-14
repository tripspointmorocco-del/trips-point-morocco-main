/**
 * Editor side of the server-rendered tpm/* blocks (see inc/blocks.php).
 *
 * Attributes, titles and descriptions come from the PHP registration; this
 * file only supplies the edit/save functions. Most blocks preview through
 * ServerSideRender with sidebar controls generated from their attributes.
 * The hero and the conditional section hold editable inner blocks.
 */
(function (wp) {
  "use strict";

  const { registerBlockType, getBlockType } = wp.blocks;
  const { InnerBlocks, InspectorControls, MediaUpload, MediaUploadCheck, useBlockProps, useInnerBlocksProps } = wp.blockEditor;
  const { PanelBody, ToggleControl, TextControl, RangeControl, SelectControl, Button, Placeholder } = wp.components;
  const { createElement: el, Fragment } = wp.element;
  const { __ } = wp.i18n;
  const ServerSideRender = wp.serverSideRender;
  const { useSelect } = wp.data;

  const choices = {
    view: [
      ["tour-single", __("Single tour", "mde")],
      ["tour-archive", __("Tour archive", "mde")],
      ["guide-landing", __("Travel guide (page)", "mde")],
      ["guide-landing-main", __("Travel guide (posts page)", "mde")],
    ],
    context: [
      ["header", __("Header (globe menu)", "mde")],
      ["footer", __("Footer (codes)", "mde")],
      ["drawer", __("Mobile menu (names)", "mde")],
    ],
    format: [
      ["badge", __("Stars and count", "mde")],
      ["trust", __("Trust strip item", "mde")],
    ],
    requires: [
      ["none", __("Always show", "mde")],
      ["reviews", __("Approved tour reviews exist", "mde")],
      ["faq", __("Published FAQs exist", "mde")],
      ["posts", __("Published posts exist", "mde")],
      ["tours", __("Published tours exist", "mde")],
      ["whatsapp", __("A WhatsApp number is set", "mde")],
    ],
    heading: [["h2", "H2"], ["h3", "H3"], ["h4", "H4"]],
    part: [
      ["head", __("Title, breadcrumbs and rating", "mde")],
      ["gallery", __("Photo gallery", "mde")],
      ["facts", __("Key facts", "mde")],
      ["tabs", __("Section tabs", "mde")],
      ["overview", __("Overview", "mde")],
      ["itinerary", __("Itinerary", "mde")],
      ["included", __("What’s included", "mde")],
      ["info", __("Good to know", "mde")],
      ["faq", __("Tour FAQ", "mde")],
      ["reviews", __("Reviews", "mde")],
      ["booking", __("Booking card", "mde")],
      ["related", __("Related tours", "mde")],
      ["mobile-book", __("Mobile booking bar", "mde")],
      ["lightbox", __("Photo lightbox", "mde")],
    ],
  };

  const labels = {
    perTab: __("Tours per tab (0 = site setting)", "mde"),
    maxTabs: __("Maximum tabs", "mde"),
    count: __("Number of items (0 = site setting)", "mde"),
    showActions: __("Show the buttons under the cards", "mde"),
    discoverLabel: __("“See all” label (blank = automatic)", "mde"),
    requestLabel: __("Second button label (blank = site setting)", "mde"),
    requestUrl: __("Second button link (blank = WhatsApp)", "mde"),
    fallbackTitle: __("Title when there are no reviews", "mde"),
    fallbackText: __("Text when there are no reviews", "mde"),
    withHeading: __("Show the “Language” heading", "mde"),
    showExcerpt: __("Show the hand-written excerpt", "mde"),
    name: __("Icon name", "mde"),
    part: __("Part", "mde"),
    hero: __("Show the built-in page header (off when the template has its own hero)", "mde"),
    title: __("Heading (blank = site setting)", "mde"),
    kicker: __("Kicker (blank = site setting)", "mde"),
    size: __("Icon size", "mde"),
  };

  /** Sidebar controls generated from the block's attribute schema. */
  function autoControls(name, attributes, setAttributes, skip) {
    const type = getBlockType(name);
    const controls = Object.keys(type.attributes || {})
      .filter((key) => !["className", "lock", "metadata", "align", "anchor", "style"].includes(key) && !(skip || []).includes(key))
      .map((key) => {
        const def = type.attributes[key];
        const label = labels[key] || key;
        const set = (value) => setAttributes({ [key]: value });
        if (choices[key]) {
          return el(SelectControl, { key, label, value: attributes[key], options: choices[key].map(([value, l]) => ({ value, label: l })), onChange: set, __nextHasNoMarginBottom: true });
        }
        if (def.type === "boolean") {
          return el(ToggleControl, { key, label, checked: !!attributes[key], onChange: set, __nextHasNoMarginBottom: true });
        }
        if (def.type === "number") {
          return el(RangeControl, { key, label, value: attributes[key], min: 0, max: key === "size" ? 64 : 12, onChange: (v) => set(v || 0), __nextHasNoMarginBottom: true });
        }
        if (def.type === "string") {
          return el(TextControl, { key, label, value: attributes[key] || "", onChange: set, __nextHasNoMarginBottom: true });
        }
        return null;
      })
      .filter(Boolean);
    return controls.length ? el(InspectorControls, null, el(PanelBody, { title: __("Settings", "mde") }, controls)) : null;
  }

  /**
   * Query args for previews: the post in context, plus the template (or the
   * synced pattern) being edited, so blocks such as Breadcrumbs can show a
   * representative result in the Site Editor.
   */
  function previewArgs(context) {
    const args = {};
    if (context && context.postId) {
      args.post_id = context.postId;
    }
    const editor = wp.data.select("core/editor");
    const type = editor && editor.getCurrentPostType ? editor.getCurrentPostType() : "";
    const id = editor && editor.getCurrentPostId ? editor.getCurrentPostId() : "";
    if (type === "wp_template" || type === "wp_template_part") {
      args.tpm_template = String(id);
    } else if (type === "wp_block") {
      args.tpm_pattern = id;
    } else if (!args.post_id && id) {
      args.post_id = id;
    }
    return args;
  }

  const emptyPreview = (title) => () => el(Placeholder, { label: title, instructions: __("Nothing to show here yet: this block fills in from the site’s tours, reviews or settings, or on the page it is meant for.", "mde") });

  /** Server-rendered blocks without inner content. */
  [
    "icon",
    "rating-summary",
    "tour-explorer",
    "tour-reviews",
    "faq",
    "tour-count",
    "language-switcher",
    "contact-details",
    "floating-actions",
    "breadcrumbs",
    "article-meta",
    "related-posts",
    "card",
    "legacy",
    "tour-part",
    "guide-categories",
  ].forEach((slug) => {
    const name = "tpm/" + slug;
    registerBlockType(name, {
      edit({ attributes, setAttributes, context }) {
        const props = useBlockProps();
        return el(
          "div",
          props,
          autoControls(name, attributes, setAttributes),
          el(ServerSideRender, {
            block: name,
            attributes,
            urlQueryArgs: previewArgs(context),
            EmptyResponsePlaceholder: emptyPreview(getBlockType(name).title),
          }),
        );
      },
      save: () => null,
    });
  });

  /** Conditional section: inner blocks shown only when the source has entries. */
  {
    registerBlockType("tpm/section", {
      edit({ attributes, setAttributes }) {
        const props = useInnerBlocksProps(useBlockProps({ className: "tpm-section-editor" }), { templateLock: false });
        return el(Fragment, null, autoControls("tpm/section", attributes, setAttributes), el("div", props));
      },
      save: () => el(InnerBlocks.Content),
    });
  }

  /** Hero: choose slides from the Media Library; the copy is inner blocks. */
  {
    registerBlockType("tpm/hero", {
      edit({ attributes, setAttributes }) {
        const ids = attributes.ids || [];
        const media = useSelect((select) => ids.map((id) => select("core").getMedia(id)).filter(Boolean), [ids.join(",")]);
        const first = media[0];
        const src = (first && (first.media_details && first.media_details.sizes && first.media_details.sizes.large ? first.media_details.sizes.large.source_url : first.source_url)) || (!ids.length && window.tpmBlocks && window.tpmBlocks.heroFallback) || "";
        const blockProps = useBlockProps({ className: "tp-hero tpm-hero-editor" });
        const inner = useInnerBlocksProps(
          { className: "tp-container tp-hero__content" },
          {
            template: [
              ["core/paragraph", { className: "tp-hero__kicker", placeholder: __("Kicker", "mde") }],
              ["core/heading", { level: 1, className: "tp-hero__title", placeholder: __("Headline", "mde") }],
              ["core/paragraph", { className: "tp-hero__lead", placeholder: __("Lead paragraph", "mde") }],
              ["core/buttons", { className: "tp-hero__actions" }],
            ],
          },
        );
        const picker = el(
          MediaUploadCheck,
          null,
          el(MediaUpload, {
            allowedTypes: ["image"],
            multiple: "add",
            gallery: false,
            value: ids,
            onSelect: (items) => setAttributes({ ids: (Array.isArray(items) ? items : [items]).map((m) => m.id) }),
            render: ({ open }) => el(Button, { variant: "secondary", onClick: open }, ids.length ? __("Change slides", "mde") : __("Choose hero images", "mde")),
          }),
        );
        return el(
          Fragment,
          null,
          el(
            InspectorControls,
            null,
            el(
              PanelBody,
              { title: __("Slides", "mde") },
              el("p", null, ids.length ? ids.length + " " + __("image(s); the first one loads first.", "mde") : __("No image chosen: the first tour photo is used.", "mde")),
              picker,
              ids.length ? el(Button, { variant: "link", isDestructive: true, onClick: () => setAttributes({ ids: [] }) }, __("Remove all", "mde")) : null,
            ),
            el(
              PanelBody,
              { title: __("Behaviour", "mde") },
              el(ToggleControl, { label: __("Play the slideshow automatically", "mde"), checked: !!attributes.autoplay, onChange: (v) => setAttributes({ autoplay: v }), __nextHasNoMarginBottom: true }),
              el(RangeControl, { label: __("Seconds per slide", "mde"), value: Math.round((attributes.interval || 6500) / 100) / 10, min: 3.5, max: 12, step: 0.5, onChange: (v) => setAttributes({ interval: Math.round((v || 6.5) * 1000) }), __nextHasNoMarginBottom: true }),
              el(ToggleControl, { label: __("Show the site rating", "mde"), checked: !!attributes.showRating, onChange: (v) => setAttributes({ showRating: v }), __nextHasNoMarginBottom: true }),
              el(ToggleControl, { label: __("Show the tour finder", "mde"), checked: !!attributes.finder, onChange: (v) => setAttributes({ finder: v }), __nextHasNoMarginBottom: true }),
              el(TextControl, { label: __("Scroll link label (blank hides it)", "mde"), value: attributes.scrollLabel || "", onChange: (v) => setAttributes({ scrollLabel: v }), __nextHasNoMarginBottom: true }),
              el(TextControl, { label: __("Scroll link target", "mde"), value: attributes.scrollTo || "#tours", onChange: (v) => setAttributes({ scrollTo: v }), __nextHasNoMarginBottom: true }),
            ),
          ),
          el(
            "section",
            blockProps,
            el("div", { className: "tp-hero__slides" }, src ? el("div", { className: "tp-hero__slide is-active" }, el("img", { className: "tp-hero__img", src, alt: "" })) : null),
            el("div", inner),
            el("div", { className: "tpm-hero-editor__picker" }, picker),
          ),
        );
      },
      save: () => el(InnerBlocks.Content),
    });
  }
})(window.wp);
