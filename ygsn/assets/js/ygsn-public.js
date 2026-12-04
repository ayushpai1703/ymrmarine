(() => {
    const networkRoot = new URL('../../', document.currentScript.src);
    const byId = id => document.getElementById(id);
    const list = byId('jobList');
    const type = byId('surveyType'), country = byId('country');
    const status = byId('listingStatus');
    const filters = document.querySelector('.filters');
    let listings = [], previous = null, loading = false, mapCodes = null;
    const sorted = values => [...new Set(values)].sort((a,b) => a.localeCompare(b));
    function add(parent, tag, cls, value) {
        const node = document.createElement(tag);
        node.className = cls;
        node.textContent = value;
        parent.append(node);
        return node;
    }
    function checks(name) {
        return [...filters.querySelectorAll('input:checked')].filter(e => e.name === name).map(e => e.value);
    }
    function options(name, values, select, first) {
        const selected = checks(name), current = select.value;
        select.replaceChildren(new Option(first, ''));
        const group = byId(name + 'Options');
        group.replaceChildren();
        for (const value of values) {
            select.add(new Option(value, value));
            const label = add(group, 'label', 'filter-option', '');
            const input = document.createElement('input');
            input.type = 'checkbox'; input.name = name; input.value = value;
            input.checked = selected.includes(value);
            label.append(input, document.createTextNode(' ' + value));
        }
        if (values.includes(current)) select.value = current;
    }
    function render() {
        const types = checks('type'), locations = checks('location');
        const matches = listings.filter(job =>
            (!types.length || job.types.some(t => types.includes(t))) &&
            (!locations.length || locations.includes(job.country)));
        const sort = byId('sortJobs').value;
        if (sort === 'az') matches.sort((a,b) => a.types.join().localeCompare(b.types.join()));
        else if (sort === 'location') matches.sort((a,b) => a.country.localeCompare(b.country) || a.port.localeCompare(b.port));
        else matches.sort((a,b) => b.id - a.id);
        list.replaceChildren();
        for (const job of matches) {
            const card = add(list, 'article', 'job-card', '');
            const top = add(card, 'div', 'job-top', '');
            const heading = add(top, 'div', 'job-title-group', '');
            const copy = add(heading, 'div', '', '');
            add(copy, 'h3', '', job.types.join(' + '));
            add(copy, 'p', 'job-location', [job.port, job.country].join(' · '));
            add(top, 'span', 'job-badge', 'Open for bidding');
            add(card, 'p', 'job-description', 'Expected attendance: ' + job.attendance);
            add(card, 'p', 'job-description', 'Bidding deadline: ' + job.deadline);
            const bottom = add(card, 'div', 'job-bottom', '');
            add(bottom, 'span', 'job-reference', job.reference);
            const link = add(bottom, 'a', 'job-action', 'View assignment →');
            link.href = new URL('login.php?job=' + encodeURIComponent(job.id), networkRoot).href;
        }
        byId('jobCount').textContent = matches.length;
        byId('emptyState').hidden = matches.length > 0;
        byId('emptyState').querySelector('h3').textContent = listings.length ? 'No matching assignments' : 'No open public assignments';
    }
    function applyHero() {
        for (const input of filters.querySelectorAll('input')) input.checked = input.value === (input.name === 'type' ? type.value : country.value);
        render();
        byId('opportunities').scrollIntoView();
    }
    filters.addEventListener('change',render);
    byId('sortJobs').addEventListener('change',render);
    byId('heroSearch').addEventListener('submit',e => {e.preventDefault(); applyHero();});
    byId('resetFilters').addEventListener('click',() => {type.value = country.value = ''; applyHero();});
    async function refresh() {
        if (loading || document.hidden) return;
        loading = true;
        try {
            const response = await fetch(new URL('public-opportunities.php', networkRoot), {cache:'no-store'});
            if (!response.ok) throw new Error();
            const data = await response.json();
            if (!Array.isArray(data)) throw new Error();
            const signature = JSON.stringify(data);
            if (previous !== signature) {
                listings = data;
                options('type', sorted(data.flatMap(j => j.types)),type,'All Survey Types');
                options('location', sorted(data.map(j => j.country)),country,'All Locations');
                const chips = document.querySelector('.popular-searches');
                chips.replaceChildren();
                for (const name of sorted(data.flatMap(j => j.types)).slice(0,4)) {
                    const btn = add(chips,'button','search-chip',name);
                    btn.onclick = () => {type.value = name; country.value = ''; applyHero();};
                }
                render();
                const codes = sorted(data.map(j => j.code));
                if (mapCodes !== codes.join()) {mapCodes = codes.join(); loadWorldMap(new Set(codes));}
                previous = signature;
            }
            status.textContent = 'Open assignments for registered surveyors. Sign in to see opportunities available to your account.';
        } catch {
            previous = null; mapCodes = null; listings = []; list.replaceChildren();
            byId('jobCount').textContent = '—'; byId('emptyState').hidden = true;
            byId('worldMapCanvas').textContent = 'Opportunity map unavailable.';
            status.textContent = 'Unable to load current assignments. Retrying in 30 seconds.';
        } finally {loading = false;}
    }
    byId('year').textContent = new Date().getFullYear();
    refresh(); setInterval(refresh,30000); document.addEventListener('visibilitychange',refresh);
})();
