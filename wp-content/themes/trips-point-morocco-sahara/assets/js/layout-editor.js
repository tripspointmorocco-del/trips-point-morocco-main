/* global wp, TPM9LayoutEditor */
/*
 * A page layout's editor: a note about what publishing does, a scope label, and, for the
 * Single tour layout, a picker for the sample tour the section blocks preview.
 */
wp.domReady(() => {
  const { __ } = wp.i18n;
  const cfg = TPM9LayoutEditor;
  const scope = cfg.scope || "";

  wp.data.dispatch("core/notices").createInfoNotice(
    (scope ? scope + " " : "") + __("This layout is shared by every page of this type. It goes live when you publish it. To go back to the built-in layout, use \"Use built-in layout\" in the Trips Point dashboard (Visual editing).", "mde"),
    {
      isDismissible: true,
      actions: [{ label: __("Open Visual editing", "mde"), url: cfg.dashboard }],
    }
  );

  // Coming back from editing a tour's content: select the section that was selected before.
  const wanted = new URLSearchParams(window.location.search).get("tpm9_select");
  if (wanted) {
    const unsubscribe = wp.data.subscribe(() => {
      const found = wp.data.select("core/block-editor").getBlocks().find((b) => b.name === wanted);
      if (found) {
        unsubscribe();
        wp.data.dispatch("core/block-editor").selectBlock(found.clientId);
      }
    });
    window.setTimeout(unsubscribe, 15000);
  }

  if (cfg.type !== "tour" || !wp.plugins || !(wp.editor || wp.editPost)) return;
  const Panel = (wp.editor && wp.editor.PluginDocumentSettingPanel) || wp.editPost.PluginDocumentSettingPanel;
  if (!Panel) return;
  const { createElement: h } = wp.element;
  const { SelectControl, ExternalLink } = wp.components;
  const samples = cfg.samples || [];

  const SamplePanel = () => {
    const id = wp.data.useSelect((select) => (select("tpm9/tour-sample") ? select("tpm9/tour-sample").getSample() : 0), []);
    const sample = samples.find((s) => s.id === id);
    const statusNote = sample && sample.status !== "publish" ? " (" + sample.status + ")" : "";
    return h(Panel, { name: "tpm9-tour-sample", title: __("Preview with a tour", "mde") },
      h("p", null, __("Every tour shares this layout. Pick a real tour to see how the sections look with its content. Nothing is saved or booked from the preview.", "mde")),
      samples.length
        ? h(SelectControl, {
          label: __("Sample tour", "mde"),
          value: String(id || ""),
          options: samples.map((s) => ({ value: String(s.id), label: s.title + (s.status !== "publish" ? " (" + s.status + ")" : "") })),
          onChange: (value) => wp.data.dispatch("tpm9/tour-sample").setSample(parseInt(value, 10)),
          __nextHasNoMarginBottom: true,
        })
        : h("p", null, __("No tour is available to preview yet.", "mde")),
      sample ? h("p", null,
        h(ExternalLink, { href: sample.edit }, __("Edit this tour's content", "mde" ) + statusNote),
        h("br"),
        h(ExternalLink, { href: sample.url }, __("Open it on the website", "mde"))) : null);
  };
  const PrePublish = () => {
    const { PluginPrePublishPanel } = wp.editor || wp.editPost;
    return PluginPrePublishPanel ? h(PluginPrePublishPanel, { title: __("Who this changes", "mde"), initialOpen: true },
      h("p", null, h("strong", null, __("All tours", "mde")), " — ", __("publishing changes the layout of every tour page. Each tour's own text, photos and prices stay as they are.", "mde"))) : null;
  };
  wp.plugins.registerPlugin("tpm9-tour-sample", { render: () => h(wp.element.Fragment, null, h(SamplePanel), h(PrePublish)) });
});
