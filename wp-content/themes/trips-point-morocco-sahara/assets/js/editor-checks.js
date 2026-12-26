/* global wp */
/* "Page check" in the editor sidebar: photos without a description and buttons without a link. */
(() => {
  const { registerPlugin } = wp.plugins;
  const Panel = wp.editor && wp.editor.PluginDocumentSettingPanel;
  if (!Panel) return;
  const { useSelect, useDispatch } = wp.data;
  const { createElement: h } = wp.element;
  const { __ } = wp.i18n;

  const problem = (block) => {
    const a = block.attributes;
    if (block.name === "core/image" && a.url && !String(a.alt || "").trim()) return __("Photo without a description", "mde");
    if (block.name === "core/media-text" && a.mediaUrl && !String(a.mediaAlt || "").trim()) return __("Photo without a description", "mde");
    if (block.name === "core/button" && ["", "#"].includes(String(a.url || "").trim())) return __("Button without a link", "mde");
    return "";
  };
  const find = (blocks, found = []) => {
    blocks.forEach((block) => {
      const text = problem(block);
      if (text) found.push({ id: block.clientId, text });
      find(block.innerBlocks, found);
    });
    return found;
  };

  registerPlugin("tpm9-page-check", {
    render: () => {
      const blocks = useSelect((select) => select("core/block-editor").getBlocks(), []);
      const { selectBlock } = useDispatch("core/block-editor");
      const found = find(blocks);
      return h(Panel, { name: "tpm9-page-check", title: found.length ? `${__("Page check", "mde")} (${found.length})` : __("Page check", "mde") },
        found.length
          ? h("ul", null, found.map((item) => h("li", { key: item.id },
            h("button", { type: "button", className: "components-button is-link", onClick: () => selectBlock(item.id) }, item.text))))
          : h("p", null, __("No missing photo descriptions or button links.", "mde")));
    },
  });
})();
