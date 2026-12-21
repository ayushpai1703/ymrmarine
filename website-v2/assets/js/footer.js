(() => {
  const footer = document.querySelector('.ymr-port-footer');
  if (!footer) return;
  const dial = footer.querySelector('.ymr-port-compass__dial');
  const links = dial?.querySelectorAll('[data-angle]') || [];
  links.forEach(link => {
    const point = () => dial.style.setProperty('--compass-angle', `${Number(link.dataset.angle) || 0}deg`);
    link.addEventListener('mouseenter', point);
    link.addEventListener('focus', point);
  });
  footer.querySelector('[data-back-to-top]')?.addEventListener('click', event => {
    event.preventDefault();
    window.scrollTo({top: 0, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth'});
  });
})();
