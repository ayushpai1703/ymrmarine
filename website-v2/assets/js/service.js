(() => {
    const form = document.querySelector('#ys-checkform');
    const status = document.querySelector('.ys-check-status');
    if (!form || !status) return;
    const checks = [...form.querySelectorAll('input[type=checkbox]')];
    const update = () => {
        status.hidden = false;
        status.textContent = checks.filter(c => c.checked).length + ' of ' + checks.length + ' items prepared';
    };
    form.addEventListener('change', update);
    form.addEventListener('reset', () => requestAnimationFrame(update));
    update();
})();

(() => {
    const searchBox = document.querySelector('[data-ys-search]');
    const input = document.querySelector('#ys-search-input');
    const status = document.querySelector('[data-ys-status]');
    if (!searchBox || !input || !status) return;
    const groups = [...document.querySelectorAll('[data-ys-group]')];
    searchBox.hidden = false;
    const total = document.querySelectorAll('[data-ys-service]').length;
    const update = () => {
        const terms = input.value.toLowerCase().trim().split(/\s+/).filter(Boolean);
        let matches = 0;
        groups.forEach(group => {
            let count = 0;
            group.querySelectorAll('[data-ys-service]').forEach(link => {
                const haystack = link.dataset.search.toLowerCase();
                const visible = terms.every(term => haystack.includes(term));
                link.hidden = !visible;
                if (visible) count++;
            });
            group.hidden = count === 0;
            const categoryLink = document.querySelector('.ys-directory-nav a[href="#' + group.id + '"]');
            if (categoryLink) categoryLink.style.display = count === 0 ? 'none' : '';
            matches += count;
        });
        status.hidden = false;
        status.textContent = matches ? matches + ' of ' + total + ' services' : 'No matching services. Try another search.';
    };
    input.addEventListener('input', update);
    document.querySelectorAll('.service-menu .nav-sub-link[href*="#ys-group-"]').forEach(link => {
        link.addEventListener('click', event => {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            if (link.pathname !== location.pathname || link.search !== location.search) return;
            const group = document.getElementById(link.hash.slice(1));
            if (!group?.querySelector('[data-ys-service][hidden]')) return;
            input.value = '';
            update();
        });
    });
    update();
})();

// Illustrative exposure calculator, kept local to the browser.
(() => {
    const root = document.querySelector('[data-ys-calculator]');
    if (!root) return;
    const order = root.querySelector('#ys-ordered');
    const measured = root.querySelector('#ys-measured');
    const price = root.querySelector('#ys-price');
    const fields = [order, measured, price];
    const fmt = new Intl.NumberFormat('en-US', { maximumFractionDigits: 2 });
    const moneyFmt = new Intl.NumberFormat('en-US', { maximumFractionDigits: 2 });
    const set = (selector, value) => { root.querySelector(selector).textContent = value; };
    const update = () => {
        if (fields.some(input => !input.value.trim() || !input.validity.valid || !Number.isFinite(input.valueAsNumber))) {
            set('[data-ys-gap-label]', 'Enter valid non-negative values');
            set('[data-ys-gap]', '—');
            set('[data-ys-money]', '—');
            set('[data-ys-ordered-display]', '—');
            set('[data-ys-measured-display]', '—');
            root.querySelector('[data-ys-order-bar]').style.width = '0%';
            root.querySelector('[data-ys-measured-bar]').style.width = '0%';
            return;
        }
        const [a,b,p] = fields.map(input => input.valueAsNumber);
        const difference = a-b;
        const max = Math.max(a,b,1);
        set('[data-ys-ordered-display]', fmt.format(a) + ' MT');
        set('[data-ys-measured-display]', fmt.format(b) + ' MT');
        root.querySelector('[data-ys-order-bar]').style.width = (a/max*100) + '%';
        root.querySelector('[data-ys-measured-bar]').style.width = (b/max*100) + '%';
        set('[data-ys-gap-label]', difference>0 ? 'Quantity below order' : difference<0 ? 'Quantity above order' : 'Quantity difference');
        set('[data-ys-gap]', fmt.format(Math.abs(difference)) + ' MT');
        set('[data-ys-money]', 'USD ' + moneyFmt.format(Math.abs(difference)*p));
    };
    root.querySelector('[data-ys-calc-fields]').hidden = false;
    const reset = root.querySelector('[data-ys-calc-reset]');
    reset.hidden = false;
    fields.forEach(input => input.addEventListener('input',update));
    reset.addEventListener('click',()=>{fields.forEach(input=>{input.value=input.defaultValue;});update();});
    update();
})();
(() => {
    const workflow = document.querySelector('.ys-workflow');

    if (!workflow) return;

    const steps = workflow.querySelectorAll('[data-workflow-step]');
    const panels = workflow.querySelectorAll('[data-workflow-panel]');
    const navigation = workflow.querySelector('.ys-workflow-steps');

    if (!steps.length || !panels.length) return;

    function activate(index) {
        steps.forEach(step => {
            step.setAttribute(
                'aria-pressed',
                String(step.dataset.workflowStep === index)
            );
        });

        panels.forEach(panel => {
            panel.hidden = panel.dataset.workflowPanel !== index;
        });
    }

    steps.forEach(step => {
        step.addEventListener('click', () => {
            activate(step.dataset.workflowStep);
        });
    });

    activate('0');
    navigation.hidden = false;
})();

(() => {
    const carousel = document.getElementById('client-reviews');
    if (!carousel) return;

    const slides = Array.from(carousel.querySelectorAll('figure'));
    if (slides.length < 2) return;

    const controls = carousel.querySelector('.yr-controls');
    const [previous, next] = controls.querySelectorAll('button');
    let current = 0;

    function showSlide(index) {
        current = (index + slides.length) % slides.length;
        slides.forEach((slide, position) => {
            slide.setAttribute('aria-hidden', String(position !== current));
        });
    }

    previous.addEventListener('click', () => showSlide(current - 1));
    next.addEventListener('click', () => showSlide(current + 1));
    controls.addEventListener('keydown', (event) => {
        if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
        event.preventDefault();
        showSlide(current + (event.key === 'ArrowLeft' ? -1 : 1));
    });

    showSlide(0);
    carousel.dataset.ready = '';
    carousel.setAttribute('aria-roledescription', 'carousel');
    controls.hidden = false;
})();
