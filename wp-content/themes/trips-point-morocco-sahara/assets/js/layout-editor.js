/* global wp, TPM9LayoutEditor */
/* A short note in a page layout's editor: what publishing does and how to go back. */
wp.domReady(() => {
  const { __ } = wp.i18n;
  wp.data.dispatch("core/notices").createInfoNotice(
    __("This layout is shared by every page of this type. It goes live when you publish it. To go back to the built-in layout, use \"Use built-in layout\" in the Trips Point dashboard (Visual editing).", "mde"),
    {
      isDismissible: true,
      actions: [{ label: __("Open Visual editing", "mde"), url: TPM9LayoutEditor.dashboard }],
    }
  );
});
