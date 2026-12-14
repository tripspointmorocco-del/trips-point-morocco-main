(() => {
  const fields = document.querySelectorAll('[data-tpm9-gallery]');
  if (!fields.length || !window.wp?.media?.gallery) {
    return;
  }

  const { choose, choosePhoto, clear } = window.TPM9GalleryEditor;
  function createButton(label) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'button';
    button.textContent = label;
    return button;
  }

  for (const field of fields) {
    const single = field.hasAttribute('data-tpm9-single');
    const actions = document.createElement('div');
    actions.className = 'tpd-gallery-actions';
    const chooseButton = createButton(single ? choosePhoto : choose);
    const clearButton = createButton(clear);
    actions.append(chooseButton, ' ', clearButton);
    field.after(actions);

    function syncButtons() {
      clearButton.disabled = !field.value.trim();
    }

    function updateField(value) {
      field.value = value;
      field.dispatchEvent(new Event('change', { bubbles: true }));
      syncButtons();
    }

    field.addEventListener('input', syncButtons);
    clearButton.addEventListener('click', () => updateField(''));
    chooseButton.addEventListener('click', () => {
      const ids = field.value.split(/[\s,]+/).filter((id) => /^[1-9]\d*$/.test(id));
      const media = window.wp.media;
      if (single) {
        const photo = media({ title: choosePhoto, library: { type: 'image' }, multiple: false });
        photo.on('select', () => updateField(String(photo.state().get('selection').first().id)));
        photo.open();
        return;
      }
      const frame = ids.length
        ? media.gallery.edit(`[gallery ids="${ids.join(',')}"]`)
        : media({ frame: 'post', state: 'gallery', title: choose, multiple: true });
      frame.state('gallery-edit').on('update', (selection) => {
        updateField(selection.pluck('id').join(','));
      });
      if (!ids.length) {
        frame.open();
      }
    });
    syncButtons();
  }
})();
