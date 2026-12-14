(() => {
  const fields = document.querySelectorAll('[data-tpm9-gallery], [data-tpm9-route-maps], textarea[name="tpmtours3_gallery_ids"]');
  if (!fields.length || !window.wp?.media?.gallery) {
    return;
  }

  const { choose, clear, chooseMaps, clearMaps } = window.TPM9GalleryEditor;
  function createButton(label) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'button';
    button.textContent = label;
    return button;
  }

  for (const field of fields) {
    const maps = field.hasAttribute('data-tpm9-route-maps');
    const chooseLabel = maps ? chooseMaps : choose;
    const actions = document.createElement('div');
    actions.className = 'tpd-gallery-actions';
    const chooseButton = createButton(chooseLabel);
    const clearButton = createButton(maps ? clearMaps : clear);
    actions.append(chooseButton, ' ', clearButton);
    (maps ? field.parentElement : field).after(actions);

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
      const frame = ids.length
        ? media.gallery.edit(`[gallery ids="${ids.join(',')}"]`)
        : media({ frame: 'post', state: 'gallery', title: chooseLabel, multiple: true });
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
