(() => {
    const imageDialog = document.getElementById('municipality-image-dialog');
    const imageTitle = document.getElementById('municipality-image-title');
    const imagePreview = imageDialog?.querySelector('.municipality-image-preview');
    let activePicture;
    imageDialog?.addEventListener('close', () => {
        activePicture = null;
        imagePreview.replaceChildren();
    });
    document.querySelectorAll('.municipality-images img').forEach(image => {
        const fallback = () => image.closest('a')?.replaceWith(document.createTextNode('No image available'));
        image.addEventListener('error', fallback, { once: true });
        if (image.complete && image.naturalWidth === 0) fallback();
    });
    if (typeof imageDialog?.showModal === 'function') {
        document.querySelectorAll('[data-municipality-image]').forEach(link => {
            link.setAttribute('aria-haspopup', 'dialog');
            link.addEventListener('click', event => {
                if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                event.preventDefault();
                const picture = activePicture = new Image();
                picture.alt = link.querySelector('img').alt;
                imageTitle.textContent = picture.alt;
                imagePreview.textContent = 'Loading image…';
                picture.onload = () => {
                    if (picture === activePicture) imagePreview.replaceChildren(picture);
                };
                picture.onerror = () => {
                    if (picture === activePicture) imagePreview.textContent = 'No image available';
                };
                imageDialog.showModal();
                picture.src = link.href;
            });
        });
    }
    const mode = document.getElementById('municipality-import-mode');
    if (!mode) return;
    const options = document.querySelectorAll('#municipality-upload [data-mode]');
    const note = document.querySelector('#municipality-upload .municipality-mode-note');
    const descriptions = {
        merge: 'Merge inserts new records, updates matched records, and keeps records missing from this upload.',
        replace_selected: 'Only checked municipalities can lose records missing from their replacement worksheets.',
        replace_all: 'The entire active municipality dataset can lose records missing from this finalized workbook.'
    };
    const update = () => {
        options.forEach((element) => {
            element.hidden = element.dataset.mode !== mode.value;
            element.querySelectorAll('input').forEach((input) => { input.disabled = element.hidden; });
        });
        if (note) note.textContent = descriptions[mode.value] || descriptions.merge;
    };
    mode.addEventListener('change', update);
    update();
})();

(() => {
    const form = document.querySelector('#municipality-upload form');
    if (!form) return;
    const input = form.elements.namedItem('workbook');
    const status = document.createElement('p');
    status.setAttribute('role', 'status');
    status.hidden = true;
    input.closest('label').after(status);
    let uploading = false;

    form.addEventListener('submit', async event => {
        const file = input.files[0];
        if (uploading) {
            event.preventDefault();
            return;
        }
        if (!file || file.size <= 7 * 1024 * 1024) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        const button = event.submitter || form.querySelector('[type="submit"]');
        status.hidden = false;
        if (file.size > 48 * 1024 * 1024) {
            status.textContent = 'Choose an Excel workbook no larger than 48 MB.';
            return;
        }

        uploading = true;
        button.disabled = true;
        status.textContent = 'Uploading workbook…';
        try {
            const partSize = 2 * 1024 * 1024;
            let token = '';
            for (let offset = 0; offset < file.size;) {
                const end = Math.min(file.size, offset + partSize);
                const data = new FormData();
                data.set('csrf', form.elements.namedItem('csrf').value);
                data.set('filename', file.name);
                data.set('total', file.size);
                data.set('offset', offset);
                data.set('token', token);
                data.set('part', file.slice(offset, end), 'workbook-part');
                const response = await fetch('municipality_upload_part.php', { method: 'POST', body: data });
                const result = await response.json();
                if (!response.ok || result.offset !== end || typeof result.token !== 'string') {
                    throw new Error(result.error || 'The upload was interrupted. Try again.');
                }
                token = result.token;
                offset = end;
                status.textContent = 'Uploading workbook… ' + Math.floor(offset * 100 / file.size) + '%';
            }
            for (const [name, value] of [['upload_token', token], ['action', 'upload']]) {
                const field = document.createElement('input');
                field.type = 'hidden';
                field.name = name;
                field.value = value;
                form.append(field);
            }
            input.disabled = true;
            status.textContent = 'Upload complete. Validating workbook…';
            HTMLFormElement.prototype.submit.call(form);
        } catch (error) {
            status.textContent = error instanceof SyntaxError ? 'Unable to upload the workbook. Reload the page and try again.' : error.message;
            uploading = false;
            button.disabled = false;
        }
    }, { capture: true });
})();
