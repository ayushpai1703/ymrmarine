(() => {
  function init() {
    const section = document.querySelector('[data-ymr-reviews]');
    if (!section) {
      document.querySelectorAll('a[href="#client-reviews"]').forEach(link => link.hidden = true);
      return;
    }
    if (section.hasAttribute('data-ready')) return;
    const slides = [...section.querySelectorAll('.yr-track figure')];
    const controls = section.querySelector('.yr-controls');
    if (slides.length < 2) return;
    let index = 0;
    function display(step) {
      index = (index + step + slides.length) % slides.length;
      slides.forEach((slide,i) => slide.setAttribute('aria-hidden',String(i !== index)));
    }
    display(0);
    section.setAttribute('data-ready','');
    controls.hidden = false;
    controls.querySelectorAll('button').forEach((button,i) => {
      button.addEventListener('click', () => display(i ? 1 : -1));
    });
  }
  if (document.readyState === 'complete') init();
  else document.addEventListener('DOMContentLoaded', () => setTimeout(init,0), {once:true});
})();
