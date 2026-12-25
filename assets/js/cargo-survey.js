(() => {
    const root = document.querySelector('.ycargo');
    if (!root) return;
    const route = root.querySelector('.yc-route');
    const buttons = [...route.querySelectorAll('button')];
    const articles = buttons.map(b => document.getElementById(b.getAttribute('aria-controls')));
    if (buttons.length && articles.every(Boolean)) {
        function select(index) {
            articles.forEach((article, i) => {
                article.hidden = index !== i;
                buttons[i].setAttribute('aria-pressed',String(index === i));
                buttons[i].classList.toggle('yc-past', i < index);
            });
        }
        buttons.forEach((button, i) => {
            button.addEventListener('click', () => select(i));
            button.addEventListener('keydown', event => {
                const keys = {
                    ArrowLeft: (i + buttons.length - 1) % buttons.length,
                    ArrowRight: (i + 1) % buttons.length,
                    Home: 0, End: buttons.length - 1
                };
                if (!Object.hasOwn(keys, event.key)) return;
                event.preventDefault();
                buttons[keys[event.key]].focus({preventScroll:true});
                select(keys[event.key]);
            });
        });
        select(0);
        root.classList.add('yc-ready');
        route.hidden = false;
    }
    const fields = [...root.querySelectorAll('.yc-fields input')];
    const reset = root.querySelector('.yc-reset');
    const error = root.querySelector('.yc-error');
    const results = root.querySelector('.yc-results');
    const action = root.querySelector('.yc-action');
    const format = value => value.toLocaleString('en-US');
    function compare() {
        const counts = fields.map(f => /^\d{1,9}$/.test(f.value.trim()) ? Number(f.value) : NaN);
        const [loaded, landed, damaged] = counts;
        const invalid = counts.some(Number.isNaN);
        const tooMany = !invalid && damaged > landed;
        fields.forEach((f,i) => f.setAttribute('aria-invalid', String(Number.isNaN(counts[i]) || (tooMany && i === 2))));
        error.hidden = !(invalid || tooMany);
        results.hidden = action.hidden = !error.hidden;
        if (!error.hidden) {
            error.textContent = invalid ? 'Enter a whole number of crates, zero or more, in each field.' :
                'Crates with damaged packaging cannot exceed the number discharged.';
            return;
        }
        const difference = landed - loaded;
        root.querySelector('#yc-delta-label').textContent = difference < 0 ? 'Fewer discharged' : difference > 0 ? 'Extra discharged' : 'Tallies match';
        root.querySelector('#yc-delta').textContent = format(Math.abs(difference));
        root.querySelector('#yc-count').textContent = format(damaged);
        root.querySelector("#yc-count").classList.toggle("yc-long",damaged >= 10000);
        root.querySelector("#yc-delta").classList.toggle("yc-long",Math.abs(difference) >= 10000);
        const advice = difference < 0 ? 'Compare the loading tally with terminal receipts and the final discharge record.' :
            difference > 0 ? 'Check package marks, duplicate entries and the counting unit on each tally.' :
            loaded ? 'Both records show the same number of crates.' : 'Neither record shows any crates.';
        action.textContent = advice + (damaged === 1 ? ' Check the affected crate separately.' :
            damaged ? ' Check the '+format(damaged)+' affected crates separately.' : '');
    }
    fields.forEach(f => {
        f.readOnly = false;
        f.addEventListener('input', compare);
    });
    reset.addEventListener('click', () => {
        fields.forEach(f => f.value = f.defaultValue);
        compare();
    });
    reset.hidden = false;
    compare();
})();
