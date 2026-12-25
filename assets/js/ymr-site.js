(() => {
    const color = document.currentScript.dataset.accent;
    if (!/^#[0-9a-f]{6}$/i.test(color)) return;
    document.documentElement.style.setProperty('--ymr-site-accent', color);
})();
