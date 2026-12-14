document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-tpm-media-choose], [data-tpm-media-clear]');
    if (!button) {
        return;
    }
    const wrapper = button.closest('[data-tpm-media]');
    const input = wrapper.querySelector('input');
    const preview = wrapper.querySelector('[data-tpm-media-preview]');
    if (button.hasAttribute('data-tpm-media-clear')) {
        input.value = '';
        preview.replaceChildren();
        return;
    }
    const gallery = wrapper.dataset.tpmMedia === 'gallery';
    const picker = wp.media({
        title: tpmClassicMedia.title,
        button: { text: tpmClassicMedia.select },
        multiple: gallery,
        library: { type: 'image' }
    });
    picker.on('open', () => {
        const selection = picker.state().get('selection');
        input.value.split(',').filter(Boolean).forEach((id) => {
            const attachment = wp.media.attachment(Number(id));
            attachment.fetch();
            selection.add(attachment);
        });
    });
    picker.on('select', () => {
        const photos = picker.state().get('selection').toJSON().slice(0, gallery ? 50 : 1);
        input.value = photos.map((photo) => photo.id).join(',');
        preview.replaceChildren(...photos.map((photo) => {
            const image = document.createElement('img');
            image.src = photo.sizes?.thumbnail?.url || photo.url;
            image.alt = photo.alt || '';
            image.width = 72;
            image.height = 72;
            image.style.objectFit = 'cover';
            return image;
        }));
    });
    picker.open();
});
