(() => {
    const form = document.querySelector('[data-homepage-form]');
    if (!form) return;

    const list = form.querySelector('[data-homepage-list]');
    const picker = form.querySelector('[data-homepage-picker]');
    const add = form.querySelector('[data-homepage-add]');
    const cancel = form.querySelector('[data-homepage-cancel]');
    const selection = form.elements.article_order;
    const empty = form.querySelector('[data-homepage-empty]');
    const notice = form.querySelector('[data-homepage-status]');
    const template = document.getElementById('homepage-row-template');
    const original = selection.value;
    let replacement = null;
    let dragged = null;
    let touch = null;
    let submitting = false;

    function refresh() {
        const rows = [...list.children];
        const ids = new Set(rows.map(row => row.dataset.articleId));
        selection.value = JSON.stringify([...ids].map(Number));
        empty.hidden = rows.length !== 0;
        for (const option of picker.options) {
            option.disabled = ids.has(option.value);
        }
        rows.forEach((row, index) => {
            row.querySelector('[data-homepage-action="up"]').disabled = index === 0;
            row.querySelector('[data-homepage-action="down"]').disabled = index === rows.length - 1;
        });
        add.disabled = !picker.value || picker.selectedOptions[0]?.disabled;
    }

    function stopReplacing() {
        replacement?.classList.remove('is-selected');
        replacement = null;
        add.textContent = 'Add article';
        cancel.hidden = true;
    }

    function move(draggedRow, targetRow, after) {
        if (!targetRow || targetRow === draggedRow || targetRow.parentElement !== list) return;
        list.insertBefore(draggedRow, after ? targetRow.nextElementSibling : targetRow);
        refresh();
        notice.textContent = 'Order updated. Save the section to apply it.';
    }

    add.addEventListener('click', () => {
        const option = picker.selectedOptions[0];
        if (!option?.value || option.disabled) return;
        const row = template.content.firstElementChild.cloneNode(true);
        row.dataset.articleId = option.value;
        row.querySelector('img').src = '../' + option.dataset.image;
        row.querySelector('[data-homepage-title]').textContent = option.dataset.title;
        row.querySelector('[data-homepage-meta]').textContent = option.dataset.meta;
        row.querySelector('[data-homepage-preview]').href = 'article-preview.php?id=' + encodeURIComponent(option.value);
        if (replacement) replacement.replaceWith(row);
        else list.append(row);
        notice.textContent = replacement ? 'Article replaced.' : 'Article added.';
        stopReplacing();
        picker.value = '';
        refresh();
        row.querySelector('[data-homepage-preview]').focus();
    });
    cancel.addEventListener('click', () => {
        const button = replacement?.querySelector('[data-homepage-action="replace"]');
        stopReplacing();
        button?.focus();
    });
    picker.addEventListener('change', refresh);
    list.addEventListener('click', event => {
        const button = event.target.closest('[data-homepage-action]');
        if (!button) return;
        const row = button.closest('[data-article-id]');
        const action = button.dataset.homepageAction;
        if (action === 'replace') {
            stopReplacing();
            replacement = row;
            row.classList.add('is-selected');
            add.textContent = 'Replace article';
            cancel.hidden = false;
            picker.focus();
        } else if (action === 'remove') {
            if (replacement === row) stopReplacing();
            const focus = (row.nextElementSibling || row.previousElementSibling)?.querySelector('[data-homepage-preview]');
            row.remove();
            refresh();
            notice.textContent = 'Article removed from this selection.';
            (focus || picker).focus();
        } else {
            const down = action === 'down';
            move(row, down ? row.nextElementSibling : row.previousElementSibling, down);
            (button.disabled ? row.querySelector('[data-homepage-action="replace"]') : button).focus();
        }
    });

    list.addEventListener('dragstart', event => {
        const handle = event.target.closest('[data-drag-handle]');
        if (!handle) return;
        dragged = handle.closest('[data-article-id]');
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', dragged.dataset.articleId);
        dragged.classList.add('is-dragging');
    });
    list.addEventListener('dragover', event => {
        if (!dragged) return;
        event.preventDefault();
        event.dataTransfer.dropEffect = 'move';
    });
    list.addEventListener('drop', event => {
        if (!dragged) return;
        event.preventDefault();
        const target = event.target.closest('[data-article-id]');
        if (!target) return;
        const bounds = target.getBoundingClientRect();
        move(dragged, target, event.clientY > bounds.top + bounds.height / 2);
    });
    list.addEventListener('dragend', () => {
        dragged?.classList.remove('is-dragging');
        dragged = null;
    });

    list.addEventListener('pointerdown', event => {
        const handle = event.target.closest('[data-drag-handle]');
        if (event.pointerType !== 'touch' || !handle) return;
        event.preventDefault();
        handle.setPointerCapture(event.pointerId);
        touch = handle.closest('[data-article-id]');
        touch.classList.add('is-dragging');
    });
    list.addEventListener('pointerup', event => {
        if (!touch) return;
        const row = touch;
        touch = null;
        row.classList.remove('is-dragging');
        const target = document.elementFromPoint(event.clientX, event.clientY)?.closest('[data-article-id]');
        if (!target) return;
        const bounds = target.getBoundingClientRect();
        move(row, target, event.clientY > bounds.top + bounds.height / 2);
    });
    list.addEventListener('pointercancel', () => {
        touch?.classList.remove('is-dragging');
        touch = null;
    });

    form.addEventListener('submit', () => { submitting = true; });
    window.addEventListener('beforeunload', event => {
        if (!submitting && selection.value !== original) {
            event.preventDefault();
            event.returnValue = '';
        }
    });
    refresh();
})();
