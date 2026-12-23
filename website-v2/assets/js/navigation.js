(() => {
  const nav = document.querySelector('#main-nav');
  const toggle = document.querySelector('.mobile-toggle');
  if (!nav || !toggle) return;
  const header = nav.closest('.site-header');
  if (header && document.querySelector('#news-hero')) {
    const updateHeader = () => header.classList.toggle('is-scrolled', window.scrollY > 24);
    updateHeader();
    window.addEventListener('scroll', updateHeader, {passive:true});
  }
  const triggers = [...nav.querySelectorAll('.nav-trigger')];
  function setMenu(trigger, open) {
    trigger.setAttribute('aria-expanded', String(open));
    document.getElementById(trigger.getAttribute('aria-controls')).hidden = !open;
  }
  function closeMenus(except) { triggers.forEach(t => { if (t !== except) setMenu(t, false); }); }
  triggers.forEach(t => t.addEventListener('click', () => {
    const open = t.getAttribute('aria-expanded') !== 'true';
    closeMenus(t); setMenu(t, open);
  }));
  function closeMobile() { nav.classList.remove('is-open'); toggle.setAttribute('aria-expanded','false'); closeMenus(); }
  toggle.addEventListener('click', () => {
    if (nav.classList.contains('is-open')) closeMobile();
    else { nav.classList.add('is-open'); toggle.setAttribute('aria-expanded','true'); }
  });
  nav.addEventListener('click', e => {
    if (e.target.closest('.service-menu .nav-sub-link') && !e.metaKey && !e.ctrlKey && !e.shiftKey && !e.altKey) closeMobile();
  });
  document.addEventListener('click', e => { if (!e.target.closest('.site-header')) closeMobile(); });
  document.addEventListener('keydown', e => {
    if (e.key !== 'Escape') return;
    const open = triggers.find(t => t.getAttribute('aria-expanded') === 'true');
    if (open) { setMenu(open, false); open.focus(); }
    else if (nav.classList.contains('is-open')) { closeMobile(); toggle.focus(); }
  });
  window.matchMedia('(min-width: 1221px)').addEventListener('change', closeMobile);

  const aboutLinks = [...nav.querySelectorAll('[data-about-section]')];
  const aboutPage = document.getElementById('discover');
  const aboutSections = aboutLinks.map(link => ({
    link,
    section: aboutPage?.querySelector(link.hash)
  })).filter(({section}) => section);
  let scrollPadding = 0;
  let activeLink;

  function updateActiveSection() {
    let currentLink = aboutSections[0].link;
    for (const {link, section} of aboutSections) {
      if (section.getBoundingClientRect().top > scrollPadding + 1) break;
      currentLink = link;
    }
    if (activeLink === currentLink) return;
    activeLink?.removeAttribute('aria-current');
    currentLink.setAttribute('aria-current', 'location');
    activeLink = currentLink;
  }

  function updateAboutOffset() {
    if (nav.classList.contains('is-open')) return;
    const root = document.documentElement;
    root.style.setProperty('--ymr-about-header-height', `${header.offsetHeight}px`);
    scrollPadding = parseFloat(getComputedStyle(root).scrollPaddingTop);
    updateActiveSection();
  }

  aboutLinks.forEach(link => link.addEventListener('click', event => {
    closeMobile();
    const section = aboutPage?.querySelector(link.hash);
    if (!section || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

    event.preventDefault();
    if (location.hash !== link.hash) history.pushState(null, '', link.hash);
    requestAnimationFrame(() => {
      updateAboutOffset();
      section.setAttribute('tabindex', '-1');
      section.focus({preventScroll:true});
      section.scrollIntoView({block:'start'});
    });
  }));
  if (header && aboutSections.length) {
    updateAboutOffset();
    new ResizeObserver(updateAboutOffset).observe(header);
    window.addEventListener('scroll', updateActiveSection, {passive:true});
  }
})();
