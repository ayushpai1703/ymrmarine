(() => {
    const reset = document.querySelector('[data-reset-form]');
    if (reset && /^[a-f0-9]{64}$/.test(location.hash.slice(1))) {
        reset.elements.token.value = location.hash.slice(1);
        history.replaceState(null, '', location.pathname + location.search);
    }
    document.addEventListener('click', event => {
        const guarded = event.target.closest('[data-confirm]');
        if (guarded && !window.confirm(guarded.dataset.confirm)) event.preventDefault();
        const copy = event.target.closest('[data-copy]');
        if (copy) {
            const url = new URL(copy.dataset.copy, location.href).href;
            if (!navigator.clipboard) window.prompt('Copy link', url);
            else navigator.clipboard.writeText(url).then(() => { copy.textContent = 'Copied'; })
                .catch(() => { window.prompt('Copy link', url); });
        }
    });
    document.querySelectorAll('[data-select-all]').forEach(button => {
        button.addEventListener('change', () => button.form.querySelectorAll('[name="selected[]"]').forEach(item => {
            item.checked = button.checked;
        }));
    });

    function upload(files, token, url, progress) {
        return new Promise((resolve, reject) => {
            const request = new XMLHttpRequest();
            const body = new FormData();
            body.append('csrf', token);
            body.append('action', 'upload');
            body.append('json', '1');
            Array.from(files).forEach(file => body.append('images[]', file));
            request.open('POST', url);
            request.responseType = 'json';
            request.upload.addEventListener('progress', e => {
                if (e.lengthComputable) progress(Math.round(100 * e.loaded / e.total));
            });
            request.addEventListener('load', () => request.response?.message
                ? resolve(request.response)
                : reject(new Error('Upload failed. Check the server limits or sign in again.')));
            request.addEventListener('error', () => reject(new Error('Unable to upload images.')));
            request.send(body);
        });
    }
    window.cmsUploadImages = upload;

    const form = document.querySelector('[data-upload-form]');
    if (!form) return;
    const input = form.querySelector('[type="file"]');
    const status = form.querySelector('[data-upload-result]');
    const meter = form.querySelector('progress');
    const submit = form.querySelector('button');
    let busy = false;
    async function send(files) {
        if (busy || !files.length) return;
        busy = true;
        submit.disabled = true;
        meter.hidden = false;
        meter.value = 0;
        status.textContent = 'Uploading…';
        try {
            const result = await upload(files, form.elements.csrf.value, form.action, value => { meter.value = value; });
            status.textContent = result.message;
            if (result.ids.length) {
                const resultLink = document.createElement('a');
                resultLink.href = 'media.php?id=' + encodeURIComponent(result.ids.at(-1));
                resultLink.textContent = 'View uploaded image';
                status.append(' ', resultLink);
            }
            input.value = '';
        } catch (error) {
            status.textContent = error.message;
        } finally {
            meter.hidden = true;
            submit.disabled = false;
            busy = false;
        }
    }
    form.addEventListener('submit', event => { event.preventDefault(); send(input.files); });
    for (const type of ['dragover', 'dragleave', 'drop']) form.addEventListener(type, event => {
        event.preventDefault();
        form.classList.toggle('is-dragging', type === 'dragover');
        if (type === 'drop') send(event.dataTransfer.files);
    });
})();
