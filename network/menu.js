async function refreshAccountMenu() {
    const response = await fetch('network/menu.php', {cache:'no-store'});
    if (!response.ok) return;
    if (response.status === 204) {
        if (document.querySelector('.member-menu')) location.reload();
        return;
    }
    const template = document.createElement('template');
    template.innerHTML = await response.text();
    for (const area of document.querySelectorAll('.nav-actions,.mobile-member')) {
        area.replaceChildren(template.content.cloneNode(true));
    }
    document.querySelectorAll('.hero-register,.join-section,.mobile-menu a[href="network/login.php"],.mobile-menu a[href="network/signup.php"],a.text-link[href="network/login.php"]').forEach(node => node.remove());
}
window.addEventListener('pageshow', () => refreshAccountMenu().catch(console.error));
document.addEventListener('click', event => {
    for (const menu of document.querySelectorAll('.member-menu[open]')) {
        if (!menu.contains(event.target)) menu.open = false;
    }
});
