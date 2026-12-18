(() => {
    const passwordToggle = document.querySelector('[data-password-toggle]');
    if (passwordToggle) {
        const password = document.getElementById(passwordToggle.getAttribute('aria-controls'));
        passwordToggle.hidden = false;
        passwordToggle.addEventListener('click', () => {
            const show = password.type === 'password';
            password.type = show ? 'text' : 'password';
            passwordToggle.textContent = show ? 'Hide' : 'Show';
            passwordToggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
    }

    const toggle = document.querySelector('[data-nav-toggle]');
    const sidebar = document.getElementById('cms-sidebar');
    if (toggle && sidebar) {
        const mobile = window.matchMedia('(max-width: 760px)');
        let desktopOpen = true;
        let mobileOpen = false;
        const updateMenu = () => {
            const open = mobile.matches ? mobileOpen : desktopOpen;
            sidebar.hidden = !open;
            toggle.setAttribute('aria-expanded', String(open));
        };
        document.body.classList.add('cms-nav-enhanced');
        toggle.hidden = false;
        toggle.addEventListener('click', () => {
            if (mobile.matches) mobileOpen = !mobileOpen;
            else desktopOpen = !desktopOpen;
            updateMenu();
        });
        mobile.addEventListener('change', () => {
            mobileOpen = false;
            if (mobile.matches && sidebar.contains(document.activeElement)) toggle.focus();
            updateMenu();
        });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && mobile.matches && mobileOpen) {
                mobileOpen = false;
                updateMenu();
                toggle.focus();
            }
        });
        updateMenu();
    }

    const chart = document.querySelector('[data-chart]');
    if (chart) {
        const summary = chart.querySelector('[data-chart-summary]');
        const buttons = [...chart.querySelectorAll('[data-chart-category]')];
        const allCategories = summary.textContent;
        buttons.forEach(button => button.addEventListener('click', () => {
            const selecting = button.getAttribute('aria-pressed') !== 'true';
            buttons.forEach(item => item.setAttribute('aria-pressed', String(selecting && item === button)));
            const count = Number(button.dataset.chartCount);
            summary.textContent = selecting
                ? `${button.dataset.chartCategory} · ${count} ${count === 1 ? 'article' : 'articles'}`
                : allCategories;
        }));
    }
})();
