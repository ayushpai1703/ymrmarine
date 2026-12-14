(() => {
    const navbar = document.getElementById('navbar');
    const menu = document.getElementById('mobile-menu');
    if (!navbar) return;

    const mobile = window.matchMedia('(max-width: 1050px)');
    let lastY = window.scrollY;

    const updateHeader = () => {
        const currentY = window.scrollY;
        if (!mobile.matches || currentY < 70 || (menu && menu.classList.contains('open'))) {
            navbar.classList.remove('nav-hidden');
        } else if (currentY > lastY + 4) {
            navbar.classList.add('nav-hidden');
        } else if (currentY < lastY - 4) {
            navbar.classList.remove('nav-hidden');
        }
        if (Math.abs(currentY - lastY) > 4) lastY = currentY;
    };

    window.addEventListener('scroll', updateHeader, { passive: true });
    window.addEventListener('resize', updateHeader);
    updateHeader();
})();