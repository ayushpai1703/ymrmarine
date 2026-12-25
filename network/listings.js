(() => {
    const byId = id => document.getElementById(id);

    const list = byId('jobList');
    const type = byId('surveyType');
    const country = byId('country');
    const mapType = byId('mapType');
    const portSearch = byId('portSearch');
    const status = byId('listingStatus');
    const filters = document.querySelector('.filters');

    let listings = [];
    let catalog = {types: [], ports: []};
    let previous = null;
    let loading = false;
    let mapCodes = null;

    const sorted = values =>
        [...new Set(values)].sort((a, b) => a.localeCompare(b));


    /* =========================================
       HELPER FUNCTIONS
    ========================================= */

    function add(parent, tag, cls, value) {

        const node = document.createElement(tag);

        node.className = cls;
        node.textContent = value;

        parent.append(node);

        return node;
    }


    function checks(name) {

        return [...filters.querySelectorAll('input:checked')]
            .filter(e => e.name === name)
            .map(e => e.value);
    }


    /* =========================================
       DYNAMIC FILTER OPTIONS
    ========================================= */

    function options(name, values, select, first) {

        const selected = checks(name);
        const current = select.value;

        select.replaceChildren(new Option(first, ''));

        const group = byId(name + 'Options');

        group.replaceChildren();

        for (const value of values) {

            select.add(new Option(value, value));

            const label = add(
                group,
                'label',
                'filter-option',
                ''
            );

            const input = document.createElement('input');

            input.type = 'checkbox';
            input.name = name;
            input.value = value;
            input.checked = selected.includes(value);

            label.append(
                input,
                document.createTextNode(' ' + value)
            );
        }

        if (values.includes(current)) {
            select.value = current;
        }
        updateFilterUI();
    }


    /* =========================================
       RENDER ASSIGNMENT CARDS
    ========================================= */

    function render() {
        updateFilterUI();

        const types = checks('type');
        const locations = checks('location');

        const matches = listings.filter(job =>

            (!types.length ||
                job.types.some(t => types.includes(t))) &&

            (!locations.length ||
                locations.includes(job.country)) &&

            (!portSearch.value.trim() ||
                [job.port, job.country, job.reference]
                    .join(' ')
                    .toLowerCase()
                    .includes(
                        portSearch.value.trim().toLowerCase()
                    ))
        );


        /* SORT ASSIGNMENTS */

        const sort = byId('sortJobs').value;

        if (sort === 'az') {

            matches.sort((a, b) =>
                a.types.join().localeCompare(b.types.join())
            );

        } else if (sort === 'location') {

            matches.sort((a, b) =>
                a.country.localeCompare(b.country) ||
                a.port.localeCompare(b.port)
            );

        } else {

            matches.sort((a, b) => b.id - a.id);

        }


        /* CLEAR EXISTING LISTINGS */

        list.replaceChildren();


        /* CREATE ASSIGNMENT CARDS */

        for (const job of matches) {

            const card = add(
                list,
                'article',
                'job-card',
                ''
            );

            card.id = 'assignment-' + job.id;


            /* CARD HEADER */

            const top = add(
                card,
                'div',
                'job-top',
                ''
            );

            const heading = add(
                top,
                'div',
                'job-title-group',
                ''
            );

            const copy = add(
                heading,
                'div',
                '',
                ''
            );


            /* SURVEY TYPE */

            add(
                copy,
                'h3',
                '',
                job.types.join(' + ')
            );


            /* LOCATION */

            add(
                copy,
                'p',
                'job-location',
                [job.port, job.country].join(' · ')
            );


            /* BIDDING STATUS */

            add(
                top,
                'span',
                'job-badge',
                'Open for bidding'
            );


            /* EXPECTED ATTENDANCE */

            add(
                card,
                'p',
                'job-description',
                'Expected attendance: ' + job.attendance
            );


            /* BIDDING DEADLINE */

            add(
                card,
                'p',
                'job-description deadline',
                'Bidding deadline: ' + job.deadline
            );


            /* CARD FOOTER */

            const bottom = add(
                card,
                'div',
                'job-bottom',
                ''
            );


            /* ASSIGNMENT REFERENCE */

            add(
                bottom,
                'span',
                'job-reference',
                job.reference
            );


            /* VIEW ASSIGNMENT BUTTON */

            const link = add(
                bottom,
                'a',
                'job-action',
                'View assignment →'
            );

            link.href =
                'network/job.php?job=' +
                encodeURIComponent(job.id);
        }


        /* UPDATE ASSIGNMENT COUNT */

        byId('jobCount').textContent = matches.length;

        byId('emptyState').hidden = matches.length > 0;

        byId('emptyState')
            .querySelector('h3')
            .textContent = listings.length
                ? 'No matching assignments'
                : 'No open public assignments';
    }
    /* =========================================
   COMPACT FILTER INTERFACE
========================================= */

function updateFilterUI() {

    const selectedTypes = checks('type');
    const selectedLocations = checks('location');

    byId('typeFilterLabel').textContent =
        selectedTypes.length === 0
            ? 'All survey types'
            : selectedTypes.length === 1
                ? selectedTypes[0]
                : selectedTypes.length + ' survey types selected';

    byId('locationFilterLabel').textContent =
        selectedLocations.length === 0
            ? 'All countries'
            : selectedLocations.length === 1
                ? selectedLocations[0]
                : selectedLocations.length + ' countries selected';

    const container = byId('selectedFilters');

    container.replaceChildren();

    const selected = [
        ...selectedTypes.map(value => ({
            name: 'type',
            value
        })),

        ...selectedLocations.map(value => ({
            name: 'location',
            value
        }))
    ];

    container.hidden = selected.length === 0;

    if (selected.length) {

        add(
            container,
            'span',
            'selected-filter-label',
            'Selected filters:'
        );
    }

    for (const item of selected) {

        const button = add(
            container,
            'button',
            'selected-filter-chip',
            item.value + ' ×'
        );

        button.type = 'button';

        button.setAttribute(
            'aria-label',
            'Remove filter: ' + item.value
        );

        button.addEventListener('click', () => {

            const checkbox = [
                ...filters.querySelectorAll('input[type="checkbox"]')
            ].find(input =>
                input.name === item.name &&
                input.value === item.value
            );

            if (checkbox) {

                checkbox.checked = false;

                checkbox.dispatchEvent(
                    new Event('change', { bubbles: true })
                );
            }
        });
    }

    document.querySelectorAll('.filter-search')
        .forEach(input => searchFilterOptions(input));
}


/* SEARCH WITHIN DROPDOWNS */

function searchFilterOptions(input) {

    const query = input.value.trim().toLowerCase();

    const panel = input.closest('.filter-dropdown-panel');

    panel.querySelectorAll('.filter-option')
        .forEach(option => {

            option.hidden =
                !option.textContent.toLowerCase().includes(query);
        });
}

document.querySelectorAll('.filter-search')
    .forEach(input => {

        input.addEventListener('input', () => {
            searchFilterOptions(input);
        });
    });


/* ONLY ONE DROPDOWN OPEN AT A TIME */

const filterDropdowns =
    document.querySelectorAll('.filter-dropdown');

filterDropdowns.forEach(dropdown => {

    dropdown.addEventListener('toggle', () => {

        if (!dropdown.open) return;

        filterDropdowns.forEach(other => {

            if (other !== dropdown) {
                other.open = false;
            }
        });
    });
});


/* CLOSE WHEN CLICKING OUTSIDE */

document.addEventListener('click', event => {

    filterDropdowns.forEach(dropdown => {

        if (!dropdown.contains(event.target)) {
            dropdown.open = false;
        }
    });
});


/* CLOSE WITH ESCAPE */

document.addEventListener('keydown', event => {

    if (event.key === 'Escape') {

        filterDropdowns.forEach(dropdown => {

            if (dropdown.open) {

                dropdown.open = false;

                dropdown.querySelector('summary').focus();
            }
        });
    }
});


/* CLEAR DROPDOWN SEARCHES ON RESET */

byId('resetFilters').addEventListener('click', () => {

    document.querySelectorAll('.filter-search')
        .forEach(input => {

            input.value = '';

            searchFilterOptions(input);
        });

    filterDropdowns.forEach(dropdown => {
        dropdown.open = false;
    });
});


    /* =========================================
       HERO SEARCH FUNCTIONALITY
    ========================================= */

    function applyHero() {

        for (const input of filters.querySelectorAll('input[type="checkbox"]')) {

            input.checked =
                input.value === (
                    input.name === 'type'
                        ? type.value
                        : country.value
                );
        }

        render();

        byId('opportunities').scrollIntoView();
    }


    /* =========================================
       INTERACTIVE WORLD MAP
    ========================================= */

    function updateMap() {

        const codes = sorted(

            listings
                .filter(job =>
                    !mapType.value ||
                    job.types.includes(mapType.value)
                )
                .map(job =>
                    String(job.code || '').toUpperCase()
                )
                .filter(Boolean)
        );

        if (mapCodes !== codes.join()) {

            mapCodes = codes.join();

            loadWorldMap(new Set(codes));
        }
    }


    /* =========================================
       EVENT LISTENERS
    ========================================= */

    mapType.addEventListener(
        'change',
        updateMap
    );

    portSearch.addEventListener(
        'input',
        render
    );

    filters.addEventListener(
        'change',
        render
    );

    byId('sortJobs').addEventListener(
        'change',
        render
    );

    byId('heroSearch').addEventListener(
        'submit',
        event => {

            event.preventDefault();

            applyHero();
        }
    );


    /* RESET FILTERS */

    byId('resetFilters').addEventListener(
        'click',
        () => {

            type.value = '';
            country.value = '';
            portSearch.value = '';

            applyHero();
        }
    );


    /* =========================================
       FETCH LIVE ASSIGNMENTS
    ========================================= */

    function updateCatalogOptions() {
        options('type', sorted([...catalog.types, ...listings.flatMap(job => job.types)]), type, 'All Survey Types');
        options('location', sorted([...catalog.ports.map(port => port.country), ...listings.map(job => job.country)]),
            country, 'All Locations');

        updatePortOptions();
    }

    function updatePortOptions() {
        const countries = new Set(checks('location'));
        if (country.value) countries.add(country.value);
        const ports = catalog.ports.filter(port => !countries.size || countries.has(port.country));
        byId('portOptions').replaceChildren(...ports.map(port => new Option(port.country, port.name)));
    }

    async function loadCatalog() {
        try {
            const response = await fetch('network/catalog.php');
            if (!response.ok) return;
            const data = await response.json();
            if (!Array.isArray(data.types) || !Array.isArray(data.ports)) return;
            catalog = data;
            updateCatalogOptions();
        } catch (error) {
            console.warn('Unable to load the survey catalog', error);
        }
    }

    country.addEventListener('change', updatePortOptions);
    filters.addEventListener('change', updatePortOptions);
    byId('resetFilters').addEventListener('click', updatePortOptions);
    byId('heroSearch').addEventListener('submit', updatePortOptions);
    loadCatalog();

    async function refresh() {

        if (loading || document.hidden) {
            return;
        }

        loading = true;

        try {

            const response = await fetch(
                'network/feed.php',
                {
                    cache: 'no-store'
                }
            );

            if (!response.ok) {
                throw new Error();
            }

            const data = await response.json();

            if (!Array.isArray(data)) {
                throw new Error();
            }

            const signature = JSON.stringify(data);


            /* UPDATE ONLY WHEN DATA CHANGES */

            if (previous !== signature) {

                listings = data;


                updateCatalogOptions();

                /* POPULAR SEARCHES */

                const chips = document.querySelector(
                    '.popular-searches'
                );

                chips.replaceChildren();

                for (const name of sorted(
                    data.flatMap(job => job.types)
                ).slice(0, 4)) {

                    const button = add(
                        chips,
                        'button',
                        'search-chip',
                        name
                    );

                    button.onclick = () => {

                        type.value = name;
                        country.value = '';

                        applyHero();
                    };
                }


                /* RENDER LIVE ASSIGNMENTS */

                render();


                /* UPDATE MAP SURVEY FILTER */

                const oldMapType = mapType.value;

                mapType.replaceChildren(
                    new Option('All survey types', '')
                );

                for (const name of sorted(
                    data.flatMap(job => job.types)
                )) {

                    mapType.add(
                        new Option(name, name)
                    );
                }

                if (
                    [...mapType.options].some(
                        option => option.value === oldMapType
                    )
                ) {

                    mapType.value = oldMapType;
                }


                /* =========================================
                   DYNAMIC NETWORK STATISTICS
                ========================================= */


                /* ACTIVE COUNTRIES */

                byId('statCountries').textContent =
                    new Set(
                        data
                            .map(job => job.country)
                            .filter(Boolean)
                    ).size;


                /* OPEN ASSIGNMENTS */

                byId('statJobs').textContent =
                    data.length;


                /* ACTIVE PORTS */

                byId('statPorts').textContent =
                    new Set(
                        data
                            .filter(job => job.port)
                            .map(job =>
                                JSON.stringify([
                                    job.country,
                                    job.port
                                ])
                            )
                    ).size;


                /* UPDATE WORLD MAP */

                updateMap();


                /* DIRECT ASSIGNMENT LINKS */

                if (
                    previous === null &&
                    /^#assignment-[0-9]+$/.test(location.hash)
                ) {

                    byId(location.hash.slice(1))
                        ?.scrollIntoView();
                }

                previous = signature;
            }


            /* UPDATE LISTING STATUS */

            status.textContent =
                'Open assignments · Updated every 30 seconds';
            
            status.classList.add('is-live');

        } catch (error) {
            status.classList.remove('is-live');
            console.error("YGSN Feed Error:", error);

            previous = null;
            mapCodes = null;
            listings = [];

            ++mapRequest;


            /* RESET STATISTICS */

            for (const id of [
                'statCountries',
                'statJobs',
                'statPorts'
            ]) {

                byId(id).textContent = '—';
            }


            /* CLEAR UNAVAILABLE LISTINGS */

            list.replaceChildren();

            byId('jobCount').textContent = '—';

            byId('emptyState').hidden = true;


            /* MAP ERROR STATE */

            byId('worldMapCanvas').textContent =
                'Opportunity map unavailable.';


            /* LISTING ERROR STATE */

            status.textContent =
                'Unable to load current assignments. ' +
                'Retrying in 30 seconds.';


        } finally {

            loading = false;

        }
    }


    /* =========================================
       INITIALISATION
    ========================================= */

    byId('year').textContent =
        new Date().getFullYear();


    /* INITIAL LOAD */

    refresh();


    /* AUTOMATIC REFRESH EVERY 30 SECONDS */

    setInterval(refresh, 30000);


    /* REFRESH WHEN USER RETURNS TO THE PAGE */

    document.addEventListener(
        'visibilitychange',
        refresh
    );
    
})();
