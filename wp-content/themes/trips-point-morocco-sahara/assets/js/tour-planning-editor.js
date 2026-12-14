/* global wp */
(() => {
  const { registerBlockType } = wp.blocks;
  const { useBlockProps } = wp.blockEditor;
  const { TextareaControl } = wp.components;
  const { createElement: el } = wp.element;
  const { __ } = wp.i18n;

  registerBlockType("tpm/tour-planning", {
    edit({ attributes, setAttributes }) {
      return el("div", useBlockProps(),
        el("h3", null, __("Tour Planning", "mde")),
        el(TextareaControl, {
          label: __("Who this tour suits", "mde"),
          value: attributes.fit,
          onChange: (fit) => setAttributes({ fit }),
        }),
        el(TextareaControl, {
          label: __("Route map stops", "mde"),
          help: __("Enter 2 to 5 stops in travel order, one per line: place | latitude | longitude. For a round trip, repeat the start at the end.", "mde"),
          placeholder: "Marrakech | 31.6295 | -7.9811",
          rows: 5,
          value: attributes.stops,
          onChange: (stops) => setAttributes({ stops }),
        })
      );
    },
    save: () => null,
  });
})();
