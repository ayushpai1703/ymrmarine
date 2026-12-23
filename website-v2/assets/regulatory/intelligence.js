(() => {
    const dashboard = document.querySelector('.ri-page');
    const form = dashboard?.querySelector('.ri-filters');
    if (!form) return;

    const search = form.elements.namedItem('q');
    const month = form.elements.namedItem('month');
    const filters = [...form.querySelectorAll('select')];
    const cards = [...dashboard.querySelectorAll('[data-ri-search]')];
    const count = dashboard.querySelector('[data-ri-count]');
    const empty = dashboard.querySelector('[data-ri-empty]');
    const dialog = dashboard.querySelector('.ri-dialog');
    let monthRequest;

    function updateFilters() {
        const words = search.value.trim().toLowerCase().split(/\s+/).filter(Boolean);
        let visible = 0;
        cards.forEach(card => {
            const matches = filters.every(field => !field.value || card.getAttribute('data-' + field.name.replace('_', '-')) === field.value);
            card.hidden = !matches || !words.every(word => card.dataset.riSearch.includes(word));
            if (!card.hidden) visible++;
        });
        count.textContent = visible + ' of ' + cards.length + ' regulations';
        empty.hidden = visible > 0;
    }

    function carryFilters(url) {
        [search, ...filters].forEach(field => {
            const value = field.value.trim();
            if (value) url.searchParams.set(field.name, value);
            else url.searchParams.delete(field.name);
        });
        return url;
    }

    search.addEventListener('input', updateFilters);
    filters.forEach(field => field.addEventListener('change', updateFilters));
    form.addEventListener('submit', event => {
        event.preventDefault();
        updateFilters();
        const url = carryFilters(new URL(location.href));
        history.replaceState(null, '', url);
    });
    form.querySelector('[data-ri-reset]').addEventListener('click', event => {
        if (!plainClick(event)) return;
        event.preventDefault();
        [search, ...filters].forEach(field => { field.value = ''; });
        updateFilters();
        history.replaceState(null, '', carryFilters(new URL(location.href)));
        search.focus();
    });

    function plainClick(event) {
        return event.button === 0 && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey;
    }

    dashboard.addEventListener('click', async event => {
        if (!plainClick(event)) return;
        const link = event.target.closest('a');
        if (!link) return;
        if (link.dataset.riRegulation && typeof dialog.showModal === 'function') {
            const template = document.getElementById('ri-detail-' + link.dataset.riRegulation);
            if (!template) return;
            event.preventDefault();
            dialog.querySelector('[data-ri-detail]').replaceChildren(template.content.cloneNode(true));
            dialog.scrollTop = 0;
            dialog.showModal();
            return;
        }
        if (!link.hasAttribute('data-ri-month')) return;

        event.preventDefault();
        const calendar = dashboard.querySelector('[data-ri-calendar]');
        const nextUrl = carryFilters(new URL(link.href));
        monthRequest?.abort();
        const request = new AbortController();
        monthRequest = request;
        calendar.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(nextUrl, { signal: request.signal });
            if (!response.ok) throw new Error('Calendar unavailable');
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const nextCalendar = page.querySelector('[data-ri-calendar]');
            if (!nextCalendar) throw new Error('Calendar missing');
            calendar.replaceWith(nextCalendar);
            month.value = nextUrl.searchParams.get('month') || '';
            history.replaceState(null, '', carryFilters(nextUrl));
            const nextControl = nextCalendar.querySelector('[data-ri-month="' + link.dataset.riMonth + '"]');
            (nextControl || nextCalendar.querySelector('[data-ri-month-label]')).focus({ preventScroll: true });
        } catch (error) {
            if (error.name !== 'AbortError') location.assign(nextUrl);
        } finally {
            if (monthRequest === request) {
                monthRequest = null;
                calendar.removeAttribute('aria-busy');
            }
        }
    });
})();
