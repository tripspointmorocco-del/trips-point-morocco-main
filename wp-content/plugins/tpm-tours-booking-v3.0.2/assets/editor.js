/* global wp */
(function () {
    'use strict';

    function initializeEditor(row) {
        const field = row.querySelector('[data-tpm-rich]');
        const defaults = wp.editor.getDefaultSettings?.();
        if (!defaults || field.dataset.editorInitialized) return;
        wp.editor.initialize(field.id, {
            tinymce: Boolean(window.tinymce && Object.keys(defaults.tinymce || {}).length),
            quicktags: true,
            mediaButtons: Boolean(wp.media?.gallery)
        });
        field.dataset.editorInitialized = 'true';
    }

    function removeEditor(row) {
        const field = row.querySelector('[data-tpm-rich]');
        if (field.dataset.editorInitialized) {
            wp.editor.remove(field.id);
            delete field.dataset.editorInitialized;
        }
    }

    function updateRowButtons(list) {
        const rows = Array.from(list.children);
        rows.forEach((row, index) => {
            row.querySelector('[data-tpm-row-actions]').hidden = false;
            row.querySelector('[data-tpm-up]').disabled = index === 0;
            row.querySelector('[data-tpm-down]').disabled = index === rows.length - 1;
        });
    }

    function setupRows(group) {
        const list = group.querySelector('[data-tpm-row-list]');
        const add = group.querySelector('[data-tpm-add-row]');
        const template = group.querySelector('template');
        let nextIndex = list.children.length;

        add.hidden = false;
        updateRowButtons(list);
        group.addEventListener('toggle', (event) => {
            const row = event.target;
            if (row.matches('[data-tpm-row]') && row.open) initializeEditor(row);
        }, true);

        group.addEventListener('input', (event) => {
            if (!event.target.matches('[data-tpm-row-title]')) return;
            const label = event.target.closest('[data-tpm-row]').querySelector('[data-tpm-row-label]');
            label.textContent = event.target.value.trim() || label.dataset.empty;
        });

        add.addEventListener('click', () => {
            const row = template.content.firstElementChild.cloneNode(true);
            row.querySelectorAll('[id], [name], [for]').forEach((element) => {
                for (const name of ['id', 'name', 'for']) {
                    const value = element.getAttribute(name);
                    if (value) element.setAttribute(name, value.replace('__INDEX__', String(nextIndex)));
                }
            });
            nextIndex += 1;
            list.append(row);
            row.open = true;
            updateRowButtons(list);
            row.querySelector('[data-tpm-row-title]').focus();
        });

        list.addEventListener('click', (event) => {
            const button = event.target.closest('[data-tpm-up], [data-tpm-down], [data-tpm-remove]');
            if (!button) return;
            const row = button.closest('[data-tpm-row]');
            const previous = row.previousElementSibling;
            const next = row.nextElementSibling;
            removeEditor(row);

            if (button.matches('[data-tpm-remove]')) {
                row.remove();
                (next?.querySelector('summary') || previous?.querySelector('summary') || add).focus();
            } else {
                list.insertBefore(row, button.matches('[data-tpm-up]') ? previous : next.nextElementSibling);
                if (row.open) initializeEditor(row);
                row.querySelector('summary').focus();
            }
            updateRowButtons(list);
        });
    }

    function setupGallery(gallery) {
        const field = gallery.querySelector('[data-tpm-gallery-ids]');
        const open = gallery.querySelector('[data-tpm-gallery-open]');
        const clear = gallery.querySelector('[data-tpm-gallery-clear]');
        const preview = gallery.querySelector('[data-tpm-gallery-preview]');
        if (!field || !wp.media?.model?.Selection) return;
        let photos = JSON.parse(gallery.dataset.tpmPhotos || '[]');

        function update(selection) {
            photos = selection;
            field.value = photos.map((photo) => photo.id).join(',');
            gallery.querySelector('[data-tpm-gallery-changed]').value = '1';
            clear.hidden = !field.value;
            preview.replaceChildren(...photos.map((photo) => {
                const item = document.createElement('li');
                const image = document.createElement('img');
                image.src = photo.sizes?.thumbnail?.url || photo.url;
                image.alt = photo.alt || '';
                item.append(image);
                return item;
            }));
        }

        open.hidden = false;
        clear.hidden = !field.value;
        clear.addEventListener('click', () => {
            update([]);
            open.focus();
        });
        let frame;
        open.addEventListener('click', () => {
            if (frame) frame.dispose();
            const selection = new wp.media.model.Selection(photos.map((photo) => wp.media.attachment(photo.id).set(photo)), {
                multiple: true,
                props: { type: 'image', query: false }
            });
            frame = wp.media({ frame: 'post', state: photos.length ? 'gallery-edit' : 'gallery', editing: Boolean(photos.length), selection, multiple: true });
            const editState = frame.state('gallery-edit');
            editState.set('displaySettings', false);
            editState.on('update', (library) => update(library.toJSON()));
            frame.open();
        });
    }

    function start() {
        document.querySelectorAll('[data-tpm-rows]').forEach(setupRows);
        document.querySelectorAll('[data-tpm-gallery]').forEach(setupGallery);
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
}());
