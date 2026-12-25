(() => {
    const form = document.querySelector('[data-article-form]');
    if (!form) return;
    const fields = form.elements;
    const editor = form.querySelector('[data-quill]');
    let quill;
    let changed = 0;
    let synced = 0;
    let submitting = false;
    let pending;
    const summary = form.querySelector('[data-summary-count]');
    const autosaveStatus = form.querySelector('[data-autosave-status]');
    const refreshSummary = () => { summary.textContent = fields.summary.value.length + ' / 500'; };
    const markChanged = () => { changed++; };
    if (window.Quill) {
        editor.hidden = false;
        fields.content.hidden = true;
        quill = new Quill(editor, {
            theme: 'snow',
            formats: ['header','bold','italic','underline','list','link','blockquote','image'],
            modules: {toolbar: [[{header:[2,3,false]}],['bold','italic','underline'],
                [{list:'bullet'},{list:'ordered'}],['link','blockquote','clean']],history:{userOnly:true}}
        });
        quill.root.setAttribute('aria-label', 'Article content');
        quill.root.setAttribute('role', 'textbox');
        quill.root.setAttribute('aria-multiline', 'true');
        const toolbar = quill.getModule('toolbar').container;
        for (const [label, action] of [['Undo','undo'],['Redo','redo']]) {
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = label;
            button.className = 'work-edit-history';
            button.addEventListener('click', () => quill.history[action]());
            toolbar.append(button);
        }
        quill.on('text-change', markChanged);
    }
    const synchronize = () => { if (quill) fields.content.value = quill.getSemanticHTML(); };
    let manualSlug = !!fields.slug.value;
    fields.slug.addEventListener('input', () => { manualSlug = !!fields.slug.value; });
    fields.title.addEventListener('input', () => {
        if (!manualSlug) fields.slug.value = fields.title.value.toLowerCase().replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'').slice(0,170);
    });
    fields.summary.addEventListener('input', refreshSummary);
    refreshSummary();
    form.addEventListener('input', markChanged);
    form.addEventListener('change', markChanged);
    form.addEventListener('submit', event => {
        if (pending) {
            event.preventDefault();
            const button = event.submitter;
            pending.finally(() => form.requestSubmit(button));
            return;
        }
        synchronize();
        submitting = true;
    });
    window.addEventListener('beforeunload', event => {
        if (changed && !submitting) { event.preventDefault(); event.returnValue = ''; }
    });
    const interval = Number(form.dataset.autosave) || 30;
    setInterval(() => {
        if (pending || submitting || changed === synced || !fields.title.value.trim() || !fields.category_id.value) return;
        synchronize();
        const data = new FormData(form);
        data.set('intent','autosave');
        const revision = changed;
        autosaveStatus.textContent = 'Saving draft copy…';
        pending = fetch(form.action, {method:'POST',body:data}).then(async response => {
            const result = await response.json();
            if (!response.ok) throw new Error(result.error || 'Autosave failed.');
            if (!fields.id.value || fields.id.value === '0') {
                const url = new URL(location.href);
                url.searchParams.set('id', result.id);
                history.replaceState(null, '', url);
            }
            fields.id.value = result.id;
            fields.version.value = result.version;
            synced = revision;
            autosaveStatus.textContent = 'Draft copy saved.';
        }).catch(error => { autosaveStatus.textContent = error.message; })
            .finally(() => { pending = null; });
    }, interval * 1000);

    const dialog = document.querySelector('[data-media-dialog]');
    const items = dialog.querySelector('[data-media-items]');
    const search = dialog.querySelector('[data-media-search]');
    const message = dialog.querySelector('[data-media-message]');
    const previous = dialog.querySelector('[data-media-prev]');
    const next = dialog.querySelector('[data-media-next]');
    const featured = form.querySelector('[data-featured-preview]');
    let mode;
    let range;
    let page = 1;
    let requestId = 0;
    function select(item) {
        if (!item.path) return;
        if (mode === 'featured') {
            fields.featured_image_id.value = item.id;
            featured.src = '../' + item.thumb;
            featured.hidden = false;
        } else if (quill) {
            const position = range?.index ?? Math.max(0, quill.getLength() - 1);
            quill.insertEmbed(position, 'image', '../' + item.path, 'user');
        } else {
            const image = document.createElement('img');
            image.src = '../' + item.path;
            image.alt = item.alt;
            fields.content.value += image.outerHTML;
        }
        markChanged();
        dialog.close();
    }
    async function load() {
        const id = ++requestId;
        message.textContent = 'Loading images…';
        const query = new URLSearchParams({picker:'1',q:search.value,page});
        try {
            const response = await fetch('media.php?' + query);
            if (!response.ok) throw new Error('Images are temporarily unavailable.');
            const result = await response.json();
            if (id !== requestId) return;
            items.replaceChildren();
            message.textContent = result.items.length ? '' : 'No images found.';
            page = result.page;
            previous.disabled = page <= 1;
            next.disabled = page >= result.pages;
            for (const item of result.items) {
                const button = document.createElement('button');
                const image = document.createElement('img');
                const label = document.createElement('span');
                button.type = 'button';
                button.className = 'work-media-item';
                button.disabled = !item.path;
                image.src = '../' + item.thumb;
                image.alt = '';
                image.loading = 'lazy';
                label.textContent = item.name;
                button.append(image, label);
                button.addEventListener('click', () => select(item));
                items.append(button);
            }
        } catch (error) {
            if (id === requestId) message.textContent = error.message;
        }
    }
    form.querySelectorAll('[data-media-open]').forEach(button => {
        button.addEventListener('click', () => {
            range = quill?.getSelection();
            mode = button.dataset.mediaOpen;
            page = 1;
            dialog.showModal();
            load();
        });
    });
    dialog.querySelector('[data-media-close]').addEventListener('click', () => dialog.close());
    dialog.querySelector('[data-media-upload]').addEventListener('change', async event => {
        if (!event.target.files.length) return;
        try {
            const result = await window.cmsUploadImages(event.target.files, fields.csrf.value, 'media.php?picker=1',
                value => { message.textContent = 'Uploading… ' + value + '%'; });
            if (result.ids.length) { search.value = ''; page = 1; await load(); }
            message.textContent = result.message;
        } catch (error) {
            message.textContent = error.message;
        }
        event.target.value = '';
    });
    search.addEventListener('input', () => { page = 1; load(); });
    previous.addEventListener('click', () => { page--; load(); });
    next.addEventListener('click', () => { page++; load(); });
    form.querySelector('[data-featured-remove]').addEventListener('click', () => {
        fields.featured_image_id.value = '';
        featured.hidden = true;
        markChanged();
    });
})();
